<?php

// Access: CLI only. Checks the validation of the media list filter. No Bitrix needed.
// php tools/media_query_selftest.php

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

require dirname(__DIR__) . '/php_interface/include/classes/Media/MediaException.php';
require dirname(__DIR__) . '/php_interface/include/classes/Media/Query.php';

use Belveb\Media\MediaException;
use Belveb\Media\Query;

$today = new DateTimeImmutable('2026-11-18');
$fail = 0;
$check = static function (string $name, bool $ok) use (&$fail): void {
    fwrite(STDOUT, ($ok ? 'OK ' : 'FAIL ') . $name . PHP_EOL);
    $fail += $ok ? 0 : 1;
};
$error = static function (array $input) use ($today): string {
    try {
        Query::fromInput($input, '', $today);
    } catch (MediaException $exception) {
        return $exception->error;
    }

    return '';
};

$q = Query::fromInput(['q' => '  E2E «Тест» ', 'from' => '2026-01-12', 'to' => '2026-01-18', 'type' => 'x', 'page' => '3'], 'folder', $today);
$check('valid filter', $q->search === 'E2E «Тест»' && $q->from === '2026-01-12' && $q->to === '2026-01-18' && $q->type === 'x' && $q->page === 3 && $q->folder === 'folder');
$check('filtered', $q->isFiltered() && !(new Query())->isFiltered());
$check('search %%% refused', $error(['q' => '%%%']) === 'query');
$check('search 101 chars refused', $error(['q' => str_repeat('a', 101)]) === 'query');
$check('search with a letter first is fine', $error(['q' => 'a-1']) === '');
$check('impossible date', $error(['from' => '2026-13-01']) === 'date');
$check('future date', $error(['from' => '2026-11-19']) === 'date');
$check('reversed period', $error(['from' => '2026-02-02', 'to' => '2026-02-01']) === 'date');
$check('from only is one day', Query::fromInput(['from' => '2026-02-02'], '', $today)->to === '2026-02-02');
$check('to only is one day', Query::fromInput(['to' => '2026-02-02'], '', $today)->from === '2026-02-02');
$check('today is allowed', $error(['from' => '2026-11-18']) === '');
$check('page below 1 is 1', Query::fromInput(['page' => '-4'], '', $today)->page === 1);
$check('array input is ignored', Query::fromInput(['q' => ['a']], '', $today)->search === '');

exit($fail === 0 ? 0 : 1);
