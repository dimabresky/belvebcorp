<?php

// Access: CLI only. Creates /profile/user/index.php and urlrewrite for /profile/{id}/.
// Default: dry-run plan. Use --apply to write.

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

/**
 * @return list<array<string, mixed>>
 */
function profileColleagueUrlRewriteRows(string $siteId, string $ruleId): array
{
    if (!class_exists(\CUrlRewriter::class)) {
        return [];
    }

    $rows = \CUrlRewriter::GetList([
        'SITE_ID' => $siteId,
        'ID' => $ruleId,
    ]);
    if (!is_array($rows)) {
        return [];
    }

    return array_values(array_filter($rows, static fn ($row): bool => is_array($row)));
}

$siteId = defined('SITE_ID') ? (string) SITE_ID : 's1';
$existing = profileColleagueUrlRewriteRows($siteId, $rewrite['ID']);
$indexExists = is_file($targetFile);

$lines = [];
$lines[] = $apply ? 'APPLY' : 'DRY-RUN';
$lines[] = 'Site: ' . $siteId;
$lines[] = 'Target: ' . $targetFile . ($indexExists ? ' (exists)' : ' (missing)');
$lines[] = 'Urlrewrite: ' . $rewrite['CONDITION'] . ' -> ' . $rewrite['PATH'];
$lines[] = 'Rule ID: ' . $rewrite['ID'] . ' (' . ($existing === [] ? 'missing' : 'present, ' . count($existing) . ' row(s)') . ')';

$wouldWriteIndex = !$indexExists || (is_readable($targetFile) && trim((string) file_get_contents($targetFile)) !== trim($stub));
$wouldAddRule = $existing === [];

if ($apply) {
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        fwrite(STDERR, "Cannot create {$targetDir}\n");
        exit(1);
    }
    if ($wouldWriteIndex) {
        if (file_put_contents($targetFile, $stub . "\n") === false) {
            fwrite(STDERR, "Cannot write {$targetFile}\n");
            exit(1);
        }
        $lines[] = 'Wrote ' . $targetFile;
    } else {
        $lines[] = 'Index unchanged.';
    }

    if (!\Bitrix\Main\Loader::includeModule('main')) {
        fwrite(STDERR, "main module missing\n");
        exit(1);
    }

    if ($wouldAddRule) {
        \CUrlRewriter::Add([
            'SITE_ID' => $siteId,
            'CONDITION' => $rewrite['CONDITION'],
            'RULE' => $rewrite['RULE'],
            'ID' => $rewrite['ID'],
            'PATH' => $rewrite['PATH'],
            'SORT' => $rewrite['SORT'],
        ]);
        $lines[] = 'Urlrewrite rule added.';
    } else {
        $lines[] = 'Urlrewrite rule already present.';
    }
} else {
    if ($wouldWriteIndex) {
        $lines[] = 'Would write ' . $targetFile;
    } else {
        $lines[] = 'Index already up to date.';
    }
    if ($wouldAddRule) {
        $lines[] = 'Would add urlrewrite rule.';
    } else {
        $lines[] = 'Urlrewrite rule already present.';
    }
    $lines[] = 'Re-run with --apply to execute.';
}

fwrite(STDOUT, implode(PHP_EOL, $lines) . PHP_EOL);
exit(0);