<?php

// Access: CLI only. Creates /profile/user/index.php and urlrewrite for /profile/{id}/.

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

$apply = in_array('--apply', $argv, true);
$dryRun = in_array('--dry-run', $argv, true) || !$apply;

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

$targetDir = $documentRoot . '/profile/user';
$targetFile = $targetDir . '/index.php';
$pageSource = $documentRoot . '/local/templates/belvebcorp/pages/profile-colleague.php';
if (!is_file($pageSource)) {
    fwrite(STDERR, "Missing page source: {$pageSource}\n");
    exit(1);
}

$stub = <<<'PHP'
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Профиль');
require $_SERVER['DOCUMENT_ROOT'] . '/local/templates/belvebcorp/pages/profile-colleague.php';
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
PHP;

$rewrite = [
    'CONDITION' => '#^/profile/([0-9]+)/?$#',
    'RULE' => 'USER_ID=$1',
    'ID' => 'belveb_profile_user',
    'PATH' => '/profile/user/index.php',
    'SORT' => 110,
];

$lines = [];
$lines[] = $dryRun ? 'DRY-RUN' : 'APPLY';
$lines[] = 'Target: ' . $targetFile;
$lines[] = 'Urlrewrite: ' . $rewrite['CONDITION'] . ' -> ' . $rewrite['PATH'];

if (!$dryRun) {
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        fwrite(STDERR, "Cannot create {$targetDir}\n");
        exit(1);
    }
    if (file_put_contents($targetFile, $stub . "\n") === false) {
        fwrite(STDERR, "Cannot write {$targetFile}\n");
        exit(1);
    }

    if (!\Bitrix\Main\Loader::includeModule('main')) {
        fwrite(STDERR, "main module missing\n");
        exit(1);
    }

    $existing = [];
    if (class_exists(\CUrlRewriter::class)) {
        $list = \CUrlRewriter::GetList(SITE_ID, ['ID' => $rewrite['ID']]);
        while (is_array($list) && ($row = $list->Fetch())) {
            $existing[] = $row;
        }
    }

    if ($existing === [] && class_exists(\CUrlRewriter::class)) {
        \CUrlRewriter::Add([
            'SITE_ID' => SITE_ID,
            'CONDITION' => $rewrite['CONDITION'],
            'RULE' => $rewrite['RULE'],
            'ID' => $rewrite['ID'],
            'PATH' => $rewrite['PATH'],
            'SORT' => $rewrite['SORT'],
        ]);
        $lines[] = 'Urlrewrite rule added.';
    } else {
        $lines[] = 'Urlrewrite rule already present or CUrlRewriter unavailable.';
    }
}

fwrite(STDOUT, implode(PHP_EOL, $lines) . PHP_EOL);
exit(0);