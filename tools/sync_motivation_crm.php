<?php

/**
 * Loads enumeration lists of the campaign smart process from Bitrix24.
 * The webhook is not stored. Pass the component parameter value as the first argument.
 * php /home/bitrix/www/local/tools/sync_motivation_crm.php <webhook> [entityTypeId]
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

use Belveb\Motivation\CrmLists;

try {
    $result = CrmLists::sync((string) ($argv[1] ?? ''), (int) ($argv[2] ?? 0));
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

foreach ($result['counts'] as $code => $count) {
    echo $code . '=' . $count . PHP_EOL;
}
echo 'synced=' . $result['syncedAt'] . PHP_EOL;
