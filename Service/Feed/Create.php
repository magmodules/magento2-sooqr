<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Service\Feed;

use Magento\Framework\Filesystem\Io\File;
use XMLWriter;

/**
 * Writes the Sooqr feed one item at a time.
 *
 * The file is streamed with XMLWriter, so a run holds one batch of products in memory instead of the
 * whole catalog and a second copy of it as a document.
 */
class Create
{
    private const NAMESPACE_PREFIX = 'sqr';
    private const NAMESPACE_URL = 'http://base.sooqr.com/ns/1.0';
    private const DEFAULT_ENCODING = 'UTF-8';

    /**
     * How many items to write between progress reports. Reporting every item would turn a catalog
     * run into as many cache writes as there are products.
     */
    private const PROGRESS_INTERVAL = 100;

    public function __construct(
        private readonly File $file,
        private readonly Sanitizer $sanitizer
    ) {
    }

    /**
     * Write the feed and return the number of items in it.
     *
     * @param array<string, mixed> $config The header of the feed
     * @param iterable<array<string, mixed>> $items Products, followed by whatever else the feed carries
     * @param string $path
     * @param callable|null $onProgress Called with the running count, so the admin can show progress
     * @return int
     */
    public function execute(array $config, iterable $items, string $path, ?callable $onProgress = null): int
    {
        $fileInfo = $this->file->getPathInfo($path);
        $this->file->mkdir($fileInfo['dirname']);

        $writer = new XMLWriter();
        $writer->openUri($path);
        $writer->startDocument('1.0', self::DEFAULT_ENCODING);
        $writer->startElement('rss');
        $writer->writeAttributeNs('xmlns', self::NAMESPACE_PREFIX, null, self::NAMESPACE_URL);
        $writer->writeAttribute('version', '2.0');
        $writer->writeAttribute('encoding', self::DEFAULT_ENCODING);

        $writer->startElement('config');
        foreach ($config as $key => $value) {
            $this->writeValue($writer, (string)$key, $value);
        }
        $writer->endElement();

        $count = 0;
        $writer->startElement('product');
        foreach ($items as $item) {
            $this->writeItem($writer, $item);
            $count++;

            if ($count % self::PROGRESS_INTERVAL === 0) {
                // Hand the finished items to the file, so memory stays flat over a long run.
                $writer->flush();
                if ($onProgress !== null) {
                    $onProgress($count);
                }
            }
        }
        $writer->endElement();

        $writer->endElement();
        $writer->endDocument();
        $writer->flush();

        if ($onProgress !== null) {
            $onProgress($count);
        }

        return $count;
    }

    /**
     * @param XMLWriter $writer
     * @param array<string, mixed> $item
     * @return void
     */
    private function writeItem(XMLWriter $writer, array $item): void
    {
        $writer->startElement('item');
        foreach ($item as $key => $value) {
            if (is_array($value)) {
                $this->writeList($writer, (string)$key, $value);
                continue;
            }

            $this->writeValue($writer, $this->qualify((string)$key), $value);
        }
        $writer->endElement();
    }

    /**
     * A list is written the way Sooqr reads its category levels: the field without the namespace,
     * with one node per value.
     *
     * @param XMLWriter $writer
     * @param string $key
     * @param array<int|string, mixed> $values
     * @return void
     */
    private function writeList(XMLWriter $writer, string $key, array $values): void
    {
        $prefix = self::NAMESPACE_PREFIX . ':';
        $writer->startElement(str_starts_with($key, $prefix) ? substr($key, strlen($prefix)) : $key);
        foreach ($values as $value) {
            $this->writeValue($writer, 'node', $value);
        }
        $writer->endElement();
    }

    /**
     * @param XMLWriter $writer
     * @param string $name
     * @param mixed $value
     * @return void
     */
    private function writeValue(XMLWriter $writer, string $name, $value): void
    {
        $writer->startElement($name);
        if ($value !== null && $value !== '' && is_scalar($value)) {
            // XMLWriter::text() escapes the reserved characters itself.
            $writer->text($this->sanitizer->text(is_bool($value) ? (int)$value : $value));
        }
        $writer->endElement();
    }

    /**
     * Every field of an item lives in the Sooqr namespace, also the ones a caller names without it.
     *
     * @param string $key
     * @return string
     */
    private function qualify(string $key): string
    {
        return str_contains($key, ':') ? $key : self::NAMESPACE_PREFIX . ':' . $key;
    }
}
