<?php

// Access: CLI only. Adds urlrewrite /profile/{id}/ -> /profile/user/index.php (idempotent).
// Does not create or modify /profile/user/index.php — deploy that file manually.
// Default: dry-run plan. Use --apply to add the urlrewrite rule.

use Belveb\User\ProfilePage;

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

$indexFile = $documentRoot . '/profile/user/index.php';
$indexExample = ProfilePage::recommendedColleagueIndexPhp();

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
$indexExists = is_file($indexFile);
$indexBody = $indexExists && is_readable($indexFile) ? (string) file_get_contents($indexFile) : '';
$legacyIndex = $indexBody !== '' && ProfilePage::colleagueIndexReferencesLegacyPage($indexBody);

$lines = [];
$lines[] = $apply ? 'APPLY' : 'DRY-RUN';
$lines[] = 'Site: ' . $siteId;
$lines[] = 'Index: ' . $indexFile . ($indexExists ? ' (present)' : ' (missing — create manually)');
$lines[] = 'Urlrewrite: ' . $rewrite['CONDITION'] . ' -> ' . $rewrite['PATH'];
$lines[] = 'Rule ID: ' . $rewrite['ID'] . ' (' . ($existing === [] ? 'missing' : 'present, ' . count($existing) . ' row(s)') . ')';

$appendIndexGuidance = static function () use (&$lines, $indexExample): void {
    $lines[] = 'Replace /profile/user/index.php with:';
    $lines[] = '---';
    $lines[] = $indexExample;
    $lines[] = '---';
};

if (!$indexExists) {
    $lines[] = 'WARNING: index.php is missing; urlrewrite alone is not enough.';
    $appendIndexGuidance();
}

if ($legacyIndex) {
    $lines[] = '*** ERROR: index.php still requires removed templates/belvebcorp/pages/profile-colleague.php.';
    $lines[] = 'Update index.php manually before colleague profiles will work (installer will not overwrite it).';
    $appendIndexGuidance();
}

$wouldAddRule = $existing === [];

if ($apply) {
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
    if ($wouldAddRule) {
        $lines[] = 'Would add urlrewrite rule.';
    } else {
        $lines[] = 'Urlrewrite rule already present.';
    }
    $lines[] = 'Re-run with --apply to add the rule.';
}

fwrite(STDOUT, implode(PHP_EOL, $lines) . PHP_EOL);

if ($apply && $legacyIndex) {
    exit(2);
}

exit(0);