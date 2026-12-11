<?php

/**
 * Creates the campaign office directory and the request iblock.
 * Oblast centers are sorted at 10, other settlements at 100.
 *
 * php /home/bitrix/www/local/tools/seed_motivation_offices.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from the command line.\n");
    exit(1);
}

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 2);
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('BX_NO_ACCELERATOR_RESET', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\Motivation\CatalogInstaller;

try {
    $installer = new CatalogInstaller();
    $ids = $installer->install();
    $installer->seed();
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

echo 'offices=' . $ids['offices'] . ' requests=' . $ids['requests'] . PHP_EOL;
