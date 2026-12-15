/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { execSync } from 'child_process';
import { XMLParser } from 'fast-xml-parser';
import BaseApi from './BaseApi';
import { magentoRoot } from '../helpers/Shell';

/** The minimum a feed needs: the module and the feed enabled. Everything else is a default. */
const DEFAULT_FEED_CONFIG: Record<string, string> = {
  'sooqr_general/general/enable': '1',
  'sooqr_data/general/enable': '1',
};

/** One <item> of the feed, with the element names as they are written (sqr:id, category1, ...). */
export type FeedItem = Record<string, any>;

export interface Feed {
  xml: string;
  config: Record<string, string>;
  items: FeedItem[];
  /** The items with content_type "product", which is everything except the CMS pages. */
  products: FeedItem[];
}

export default class SooqrApi extends BaseApi {
  private root: string | null = null;

  /** Configuration paths (sooqr_general, sooqr_data, sooqr_search) and cron jobs all start with it. */
  protected modulePrefix(): string {
    return 'sooqr';
  }

  /**
   * Store config values exactly as given, an empty string included, and clean the config cache.
   *
   * setMagentoConfig() deletes the row for an empty value, which brings back the config.xml
   * default; for a product type setting the empty value is the admin's "No" and a choice of its own.
   */
  setRawConfig(configs: Record<string, string>): void {
    for (const [path, value] of Object.entries(configs)) {
      const b64Path = Buffer.from(path).toString('base64');
      const b64Value = Buffer.from(value).toString('base64');
      this.execInContainer(`
        $path = base64_decode('${b64Path}');
        $value = base64_decode('${b64Value}');
        $pdo->prepare("DELETE FROM core_config_data WHERE scope = 'default' AND scope_id = 0 AND path = ?")->execute([$path]);
        $pdo->prepare("INSERT INTO core_config_data (scope, scope_id, path, value) VALUES ('default', 0, ?, ?)")->execute([$path, $value]);
        echo 'ok';
      `);
    }
    this.cleanConfigCache();
  }

  /** Back to the shipped defaults, with the module and the feed enabled. */
  setDefaultFeedConfig(extra: Record<string, string> = {}): void {
    this.execInContainer(`
      $pdo->exec("DELETE FROM core_config_data WHERE path LIKE 'sooqr\\_%'");
      echo 'reset';
    `);
    this.setRawConfig({ ...DEFAULT_FEED_CONFIG, ...extra });
  }

  cleanConfigCache(): void {
    execSync(`docker exec ${this.container} bin/magento cache:clean config`, { stdio: 'pipe', timeout: 120000 });
  }

  /** What the module's own debug or error log gained since the given line count. */
  readModuleLogSince(kind: 'debug' | 'error', baseline: number): string {
    return this.readLogLinesSince(`sooqr-${kind}.log`, baseline).join('\n');
  }

  /** What one of Magento's own logs gained since the given line count. */
  readMagentoLogSince(file: 'system.log' | 'exception.log' | 'debug.log', baseline: number): string {
    return this.readLogLinesSince(file, baseline).join('\n');
  }

  /** Empties the feed grid, so a run can be judged on the rows it adds. */
  clearFeeds(): void {
    this.execInContainer(`$pdo->exec("DELETE FROM sooqr_feed"); echo 'ok';`);
  }

  /** The rows of the feed grid, newest first. */
  feedRows(): Array<Record<string, string | null>> {
    const json = this.execInContainer(`
      echo json_encode($pdo->query("SELECT * FROM sooqr_feed ORDER BY entity_id DESC")->fetchAll(PDO::FETCH_ASSOC));
    `).trim();

    // PDO hands integers back as numbers on some PHP versions and as strings on others.
    return (JSON.parse(json || '[]') as Array<Record<string, unknown>>).map((row) =>
      Object.fromEntries(Object.entries(row).map(([column, value]) => [column, value === null ? null : String(value)])),
    );
  }

  /** Generate the feed of a store view through the console command. */
  generateFeed(storeId = 1): { exitCode: number; output: string } {
    return this.runCliRaw(`sooqr:feed:create --store-id=${storeId}`);
  }

  /**
   * The published feed of a store view, read from the media directory.
   *
   * From the file, not over HTTP: the file is what the module writes, and a web server that
   * rewrites or caches /media is not what these specs are about.
   */
  readFeed(storeId = 1, fileName = 'sooqr'): Feed {
    const path = `${this.magentoRoot()}/pub/media/sooqr/${fileName}-${storeId}.xml`;
    const xml = execSync(`docker exec ${this.container} cat ${path}`, {
      stdio: 'pipe',
      maxBuffer: 256 * 1024 * 1024,
    }).toString();

    return this.parseFeed(xml);
  }

  /** Whether a file exists below pub/media/sooqr. */
  feedFileExists(relativePath: string): boolean {
    try {
      execSync(`docker exec ${this.container} test -f ${this.magentoRoot()}/pub/media/sooqr/${relativePath}`, { stdio: 'pipe' });
      return true;
    } catch {
      return false;
    }
  }

  parseFeed(xml: string): Feed {
    const parser = new XMLParser({
      ignoreAttributes: false,
      attributeNamePrefix: '@_',
      parseTagValue: false,
      trimValues: false,
      isArray: (name) => name === 'item' || name === 'node',
    });
    const parsed = parser.parse(xml);
    const items: FeedItem[] = parsed?.rss?.product?.item ?? [];

    return {
      xml,
      config: parsed?.rss?.config ?? {},
      items,
      products: items.filter((item) => item['sqr:content_type'] === 'product'),
    };
  }

  /**
   * One full cycle from a known configuration: the shipped defaults, the given values on top,
   * generate, read back.
   */
  runFeedCycle(configs: Record<string, string> = {}, storeId = 1): Feed {
    this.setDefaultFeedConfig(configs);
    const result = this.generateFeed(storeId);
    if (result.exitCode !== 0) {
      throw new Error(`sooqr:feed:create exited ${result.exitCode}\n${result.output}`);
    }

    return this.readFeed(storeId);
  }

  /**
   * A second store view in the default website, created once and found again after that.
   *
   * Called from global-setup, never from a spec: a store view added while the suite runs stays
   * invisible to requests that read the store list before it existed.
   *
   * Saved through Magento's own store model, not inserted as a row: saving is what creates the
   * tables a store view needs (catalog_category_product_index_store<id> among them). With a bare
   * row the storefront of every store view of the website broke on the first add to cart.
   */
  ensureStoreView(code: string, name: string): number {
    const existing = this.storeId(code);
    if (existing) {
      return existing;
    }

    const out = this.runMagentoPhp(`
      $manager = $om->get(\\Magento\\Store\\Model\\StoreManagerInterface::class);
      $website = $manager->getDefaultStoreView()->getWebsite();
      $store = $om->create(\\Magento\\Store\\Model\\Store::class);
      $store->setCode('${code}')->setName('${name}')->setWebsiteId($website->getId())
        ->setGroupId($website->getDefaultGroupId())->setSortOrder(10)->setIsActive(1);
      $om->get(\\Magento\\Store\\Model\\ResourceModel\\Store::class)->save($store);
      echo "ID=" . $store->getId();
    `);
    const id = Number(out.match(/ID=(\d+)/)?.[1]);
    if (!id) {
      throw new Error(`Could not create store view ${code}: ${out}`);
    }
    // The new store view starts with empty category indexes.
    this.runCli('indexer:reindex catalog_category_product catalog_product_category');

    return id;
  }

  /** The id of a store view by its code. */
  storeId(code: string): number {
    const out = this.execInContainer(`echo "ID=" . $pdo->query("SELECT store_id FROM store WHERE code = '${code}'")->fetchColumn();`);

    return Number(out.match(/ID=(\d+)/)?.[1]) || 0;
  }

  /** The ids of the active storefront store views. */
  storeIds(): number[] {
    const json = this.execInContainer(`
      echo json_encode($pdo->query("SELECT store_id FROM store WHERE store_id > 0 AND is_active = 1 ORDER BY store_id")->fetchAll(PDO::FETCH_COLUMN));
    `).trim();

    return (JSON.parse(json || '[]') as unknown[]).map((id) => Number(id));
  }

  /** Store a value for one store view only, as is, and clean the config cache. */
  setStoreConfig(storeId: number, path: string, value: string): void {
    const b64Value = Buffer.from(value).toString('base64');
    this.execInContainer(`
      $value = base64_decode('${b64Value}');
      $pdo->prepare("DELETE FROM core_config_data WHERE scope = 'stores' AND scope_id = ? AND path = ?")->execute([${storeId}, '${path}']);
      $pdo->prepare("INSERT INTO core_config_data (scope, scope_id, path, value) VALUES ('stores', ?, ?, ?)")->execute([${storeId}, '${path}', $value]);
      echo 'ok';
    `);
    this.cleanConfigCache();
  }

  /** Entity ids by SKU, for assertions that follow a product through the feed. */
  productIds(skus: string[]): Record<string, string> {
    const b64 = Buffer.from(JSON.stringify(skus)).toString('base64');
    const json = this.execInContainer(`
      $skus = json_decode(base64_decode('${b64}'), true);
      $in = implode(',', array_fill(0, count($skus), '?'));
      $stmt = $pdo->prepare("SELECT sku, entity_id FROM catalog_product_entity WHERE sku IN ($in)");
      $stmt->execute($skus);
      echo json_encode($stmt->fetchAll(PDO::FETCH_KEY_PAIR));
    `).trim();

    return Object.fromEntries(
      Object.entries(JSON.parse(json || '{}') as Record<string, unknown>).map(([sku, id]) => [sku, String(id)]),
    );
  }

  private magentoRoot(): string {
    if (this.root === null) {
      if (!this.container) {
        throw new Error('MAGENTO_CONTAINER env var is required');
      }
      this.root = magentoRoot(this.container);
    }

    return this.root;
  }
}
