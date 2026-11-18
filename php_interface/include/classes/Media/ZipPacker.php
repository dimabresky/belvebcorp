<?php

namespace Belveb\Media;

use ZipStream\CompressionMethod;
use ZipStream\OperationMode;
use ZipStream\ZipStream;

/**
 * The ZipStream settings of the site and the way files go into the archive. No Bitrix inside,
 * so tools/media_zip_selftest.php can run it alone.
 */
final class ZipPacker
{
    public const MISSING_NAME = '_не_скачано.txt';

    /**
     * Photos are already compressed: STORE, flat list, ZIP64 for archives past 4 GiB. Each file
     * is read twice (CRC first, then the data), so every entry has a plain header and any unzip
     * tool opens the result; it also gives exact sizes for Content-Length.
     *
     * @param resource $output
     */
    public static function create($output, bool $simulate): ZipStream
    {
        require_once dirname(__DIR__, 4) . '/vendor/autoload.php';

        return new ZipStream(
            operationMode: $simulate ? OperationMode::SIMULATE_STRICT : OperationMode::NORMAL,
            outputStream: $output,
            defaultCompressionMethod: CompressionMethod::STORE,
            enableZip64: true,
            defaultEnableZeroHeader: false,
            sendHttpHeaders: false,
        );
    }

    /**
     * @param list<array{name: string, path: string, size: int}> $files
     * @param string $missingText the list of photos left out; empty adds no list
     */
    public static function fill(ZipStream $zip, array $files, string $missingText): void
    {
        foreach ($files as $file) {
            $zip->addFileFromPath($file['name'], $file['path'], exactSize: $file['size']);
        }
        if ($missingText !== '') {
            $zip->addFile(self::MISSING_NAME, $missingText, exactSize: strlen($missingText));
        }
    }
}
