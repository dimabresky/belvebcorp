<?php

// Access: CLI only. Adds urlrewrite /profile/{id}/ -> /profile/user/index.php (idempotent).
// Does not create or modify /profile/user/index.php — deploy that file manually.
// Default: dry-run plan. Use --apply to add the urlrewrite rule.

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

$indexExample = <<<'PHP'
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Профиль');
$APPLICATION->IncludeComponent('belveb:profile.user', '', ['SEF_FOLDER' => '/profile/']);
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
$indexExists = is_file($indexFile);

$lines = [];
$lines[] = $apply ? 'APPLY' : 'DRY-RUN';
$lines[] = 'Site: ' . $siteId;
$lines[] = 'Index: ' . $indexFile . ($indexExists ? ' (present)' : ' (missing — create manually)');
$lines[] = 'Urlrewrite: ' . $rewrite['CONDITION'] . ' -> ' . $rewrite['PATH'];
$lines[] = 'Rule ID: ' . $rewrite['ID'] . ' (' . ($existing === [] ? 'missing' : 'present, ' . count($existing) . ' row(s)') . ')';

if (!$indexExists) {
    $lines[] = 'WARNING: index.php is missing; urlrewrite alone is not enough.';
    $lines[] = 'Suggested /profile/user/index.php:';
    $lines[] = '---';
    $lines[] = $indexExample;
    $lines[] = '---';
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
exit(0);