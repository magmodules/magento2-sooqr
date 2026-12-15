/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { type FullConfig } from '@playwright/test';
import { execSync } from 'child_process';
import SooqrApi from './support/services/SooqrApi';
import { SECOND_STORE } from './support/fixtures/test-data';

async function globalSetup(config: FullConfig) {
  process.env['NODE_TLS_REJECT_UNAUTHORIZED'] = '0';
  // Playwright's HTML reporter serves the report after a failed run and never exits, which hangs
  // a remote runner. The config already sets open: 'never'; this covers a CLI --reporter override.
  process.env['PW_TEST_HTML_REPORT_OPEN'] = process.env['PW_TEST_HTML_REPORT_OPEN'] || 'never';

  const baseURL = config.projects[0].use.baseURL;
  if (!baseURL) {
    throw new Error('No baseURL configured: set BASE_URL');
  }

  await getAdminToken(baseURL);
  await disableCachesThatCanGoStale(baseURL);
  prepareStore();
  recordModuleLogBaseline();
}

const getAdminToken = async (baseURL: string) => {
  const username = process.env.MAGENTO_ADMIN_USER || 'exampleuser';
  const password = process.env.MAGENTO_ADMIN_PASS || 'examplepassword123';

  console.log('Requesting admin token from "' + baseURL + '"...');

  const response = await fetch(baseURL + 'rest/all/V1/integration/admin/token', {
    method: 'POST',
    headers: {
      'accept': 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({ username, password }),
  });

  const token = await response.json();
  if (typeof token !== 'string') {
    throw new Error(`Admin token request failed: ${JSON.stringify(token)}`);
  }
  process.env.admin_token = token;
  console.log('Admin token acquired.');
};

/**
 * Turn off the full page cache and the module's own cache type(s) for the run.
 *
 * Every test writes config straight into the database and cleans the cache from the CLI. A request
 * that is still running from the previous test (the browser context is closed, the PHP process is
 * not) can rebuild a cache from what it read before that write and save it after the clean; the
 * storefront then renders the previous test's config. For the config cache that is covered by
 * cache:clean (lock-guarded, see BaseApi.setMagentoConfig); the page cache and a module cache have
 * no such lock, so they are off. The config cache itself stays on: without it the admin dashboard
 * takes longer than the login timeout.
 */
const disableCachesThatCanGoStale = async (baseURL: string) => {
  const container = process.env.MAGENTO_CONTAINER;
  if (!container) {
    return;
  }
  // Add the module's own cache type id(s) from etc/cache.xml here, if it has any.
  const types = 'full_page';
  execSync(`docker exec ${container} bin/magento cache:disable ${types}`, { encoding: 'utf-8', timeout: 120000 });
  execSync(`docker exec ${container} bin/magento cache:flush`, { encoding: 'utf-8', timeout: 120000 });
  console.log(`Cache types disabled for the run: ${types}`);

  // cache:disable writes env.php, and a php-fpm with opcache.revalidate_freq=60 (the VPS) keeps the
  // old file for up to a minute: the first tests then still ran against the page cache. The web tier
  // has picked the change up once the storefront answers twice in a row without the page cache header.
  const deadline = Date.now() + 120000;
  let quiet = 0;
  while (Date.now() < deadline) {
    const response = await fetch(baseURL, { redirect: 'manual' });
    await response.text();
    quiet = response.headers.get('x-magento-cache-debug') === null ? quiet + 1 : 0;
    if (quiet >= 2) {
      console.log('Web tier serves without the page cache.');
      return;
    }
    await new Promise((resolve) => setTimeout(resolve, 3000));
  }
  throw new Error('The web tier kept serving the page cache for two minutes after cache:disable full_page');
};

/**
 * Everything about the shop that must be true before the first request, including store views.
 *
 * Create extra store views here, never inside the spec that needs one. StoreResolver keeps the
 * store ids it accepts in a derived config-cache entry, and with the page cache off every view
 * reaches PHP while Magento's customer-data sections keep firing, so there is always a request in
 * flight holding the store list it read earlier and saving it back after a clean. A store view
 * added mid-run therefore stays invisible to the resolver: measured in richsnippets as ten flushes
 * in a row, each with the reader computing ["0","1","2"] fresh and StoresData still answering
 * ["0","1"], and Magento then serves the default store view under the new store's path with HTTP
 * 200 and no error, so the assertions fail as if the module were at fault.
 *
 * Created here it is in every store list from the first request on, with nothing stale to beat.
 */
const prepareStore = () => {
  if (!process.env.MAGENTO_CONTAINER) {
    return;
  }
  const api = new SooqrApi();
  // Secret keys in admin URLs and the admin captcha break the admin specs; the CI configure script
  // switches them off too, but a box that was provisioned differently gets the same treatment here.
  // Store codes in the URLs let a multistore spec address every store view by its own path.
  api.setBaseConfig({
    'web/url/use_store': 1,
    'admin/security/use_form_key': 0,
    'admin/captcha/enable': 0,
    // No mail transport on the box.
    'system/smtp/disable': 1,
  });
  // The second store view of feed/multi-store.spec.ts, here for the reason given above.
  api.ensureStoreView(SECOND_STORE.code, SECOND_STORE.name);
  api.flushAllCaches();
};

/**
 * Remember how long the module's error log is before the run, so the final project can assert
 * that nothing in between added to it.
 */
const recordModuleLogBaseline = () => {
  const container = process.env.MAGENTO_CONTAINER;
  if (!container) {
    return;
  }

  try {
    const count = execSync(
      `docker exec ${container} sh -c 'f=var/log/sooqr-error.log; [ -f "$f" ] && wc -l < "$f" || echo 0'`,
      { encoding: 'utf-8', timeout: 30000 }
    ).trim();
    process.env.SOOQR_ERROR_LOG_BASELINE = String(Number(count) || 0);
    console.log(`Module error log baseline: ${process.env.SOOQR_ERROR_LOG_BASELINE} line(s).`);

    // Magento's own logs: the final project asserts the run added nothing that mentions the module.
    const magentoLogs: Array<[string, string]> = [
      ['system.log', 'SOOQR_SYSTEM_LOG_BASELINE'],
      ['exception.log', 'SOOQR_EXCEPTION_LOG_BASELINE'],
      ['debug.log', 'SOOQR_DEBUG_LOG_BASELINE'],
    ];
    for (const [file, envVar] of magentoLogs) {
      const lines = execSync(
        `docker exec ${container} sh -c 'f=var/log/${file}; [ -f "$f" ] && wc -l < "$f" || echo 0'`,
        { encoding: 'utf-8', timeout: 30000 }
      ).trim();
      process.env[envVar] = String(Number(lines) || 0);
      console.log(`${file} baseline: ${process.env[envVar]} line(s).`);
    }
  } catch (error) {
    console.warn('Could not read the module error log baseline:', error);
  }
};

export default globalSetup;
