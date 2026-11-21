<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Usage from the site root: php local/tools/seed_award_users.php --local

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

if (!in_array('--local', $argv ?? [], true)) {
    fwrite(STDERR, "Refusing to run without --local\n");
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

use Belveb\Awards\AwardInput;
use Belveb\Awards\AwardsException;
use Belveb\Awards\AwardService;
use Belveb\Awards\Categories;
use Bitrix\Main\Type\Date;

$actorId = 1;
$categories = Categories::all(true);
$category = null;
foreach ($categories as $row) {
    if (($row['code'] ?? '') === 'honor_board') {
        $category = $row;
        break;
    }
}
if ($category === null) {
    $category = $categories[0] ?? null;
}
if (!is_array($category) || (int) ($category['id'] ?? 0) < 1) {
    fwrite(STDERR, "No active award category. Set BELVEB_AWARDS_IBLOCK_ID and seed the categories.\n");
    exit(1);
}

try {
    $result = AwardService::create(
        new AwardInput(
            (int) $category['id'],
            range(1, 10),
            new Date(),
            'Тестовая награда',
            '',
            null,
            null,
            false,
            false,
        ),
        $actorId,
        true,
    );
} catch (AwardsException $exception) {
    fwrite(STDERR, $exception->error . PHP_EOL);
    exit(1);
} catch (RuntimeException $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'category=' . (int) $category['id'] . PHP_EOL);
fwrite(STDOUT, 'batch=' . (string) $result->batchId . PHP_EOL);
foreach ($result->created as $id) {
    fwrite(STDOUT, 'created=' . $id . PHP_EOL);
}
foreach ($result->skipped as $row) {
    fwrite(STDOUT, 'skipped=' . (int) ($row['userId'] ?? 0) . ' ' . (string) ($row['error'] ?? '') . PHP_EOL);
}

exit($result->created === [] ? 1 : 0);
