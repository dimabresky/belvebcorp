<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($script === '' || realpath($script) !== realpath(__FILE__)) {
    fwrite(STDERR, "Run this file directly.\n");
    exit(1);
}

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;
use Belveb\Profile\CoverThemeTable;

fwrite(STDOUT, "=== Распределение выбора пользователей ===" . PHP_EOL . PHP_EOL);

$connection = Bitrix\Main\Application::getConnection();
$sql = "
    SELECT 
        COALESCE(NULLIF(UF_COVER_THEME, ''), '(пусто)') AS theme,
        COUNT(*) AS users
    FROM b_uts_user
    GROUP BY theme
    ORDER BY users DESC
";
$result = $connection->query($sql);
while ($row = $result->fetch()) {
    fwrite(STDOUT, sprintf("%-20s %d\n", $row['theme'], (int) $row['users']));
}

fwrite(STDOUT, PHP_EOL . "=== Custom без файла (отображаются как cover.png) ===" . PHP_EOL . PHP_EOL);
$sql = "
    SELECT COUNT(*) as cnt
    FROM b_uts_user
    WHERE UF_COVER_THEME = 'custom' 
      AND (UF_COVER_FILE IS NULL OR UF_COVER_FILE = 0)
";
$result = $connection->query($sql);
$row = $result->fetch();
fwrite(STDOUT, (int) $row['cnt'] . PHP_EOL . PHP_EOL);

if (!Loader::includeModule('highloadblock')) {
    fwrite(STDOUT, "=== HL-блок недоступен ===" . PHP_EOL);
    exit(0);
}

fwrite(STDOUT, "=== Текущие строки в HL BelvebProfileCoverTheme ===" . PHP_EOL . PHP_EOL);

try {
    $rows = CoverThemeTable::getList([
        'select' => ['ID', 'UF_CODE', 'UF_NAME', 'UF_TYPE', 'UF_SORT', 'UF_ACTIVE', 'UF_IMAGE'],
        'order' => ['UF_SORT' => 'ASC', 'ID' => 'ASC'],
    ])->fetchAll();

    if (empty($rows)) {
        fwrite(STDOUT, "Строк нет." . PHP_EOL);
        exit(0);
    }

    $typeMap = [];
    $list = \CUserFieldEnum::GetList([], ['USER_FIELD_NAME' => 'UF_TYPE']);
    while ($enum = $list->Fetch()) {
        $typeMap[(int) $enum['ID']] = (string) $enum['XML_ID'];
    }

    foreach ($rows as $row) {
        $typeXml = $typeMap[(int) ($row['UF_TYPE'] ?? 0)] ?? '?';
        fwrite(STDOUT, sprintf(
            "ID=%-3d CODE=%-15s NAME=%-20s TYPE=%-8s SORT=%-4d ACTIVE=%d IMAGE=%d\n",
            (int) $row['ID'],
            $row['UF_CODE'] ?? '',
            $row['UF_NAME'] ?? '',
            $typeXml,
            (int) ($row['UF_SORT'] ?? 0),
            (int) ($row['UF_ACTIVE'] ?? 0),
            (int) ($row['UF_IMAGE'] ?? 0)
        ));
    }
} catch (Exception $e) {
    fwrite(STDERR, "Ошибка чтения HL: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
