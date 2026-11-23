<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// The default run does not write. --local checks greetings inside a transaction and rolls it back.
// Not part of the production rollout: do not pass --local on the shared dev stand.
// This script does not install the highload. Run tools/create_welcome_hlblock.php for that.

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

$local = in_array('--local', $argv ?? [], true);

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\Absence\Person as AbsencePerson;
use Belveb\Awards\Employee;
use Belveb\Notify\Type\TypeRegistry;
use Belveb\Notify\Type\WelcomeType;
use Belveb\People\Employees;
use Belveb\Welcome\Board;
use Belveb\Welcome\Period;
use Belveb\Welcome\Presets;
use Belveb\Welcome\WelcomeException;
use Belveb\Welcome\WelcomeService;
use Belveb\Welcome\WelcomeTable;
use Bitrix\Main\Application;
use Bitrix\Main\Event;
use Bitrix\Main\EventManager;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$day = static function (string $iso): Date {
    return new Date($iso, 'Y-m-d');
};

$today = $day('2026-11-23');
$week = Period::window($today, 'week');
$onlyToday = Period::window($today, 'today');
$check('week starts six days back', $week['from']->format('Y-m-d') === '2026-11-17' && $week['to']->format('Y-m-d') === '2026-11-23');
$check('today is a single day', $onlyToday['from']->format('Y-m-d') === '2026-11-23' && $onlyToday['to']->format('Y-m-d') === '2026-11-23');
$check('today is in both windows', Period::contains($today, $week['from'], $week['to']) && Period::contains($today, $onlyToday['from'], $onlyToday['to']));
$check('today-6 is only in the week', Period::contains(Period::shift($today, -6), $week['from'], $week['to']) && !Period::contains(Period::shift($today, -6), $onlyToday['from'], $onlyToday['to']));
$check('today-7 is outside', !Period::contains(Period::shift($today, -7), $week['from'], $week['to']) && !Period::contains(Period::shift($today, -7), $onlyToday['from'], $onlyToday['to']));
$check('future is outside', !Period::contains(Period::shift($today, 1), $week['from'], $week['to']));
$check('first day label', Period::label($today, $today) === 'Первый день сегодня');
$check('since label', Period::label($day('2026-09-16'), $today) === 'Работает с 16 сентября');

$presets = Presets::forClient();
$codes = array_column($presets, 'code');
$check('four presets', $codes === Presets::LIST && count($presets) === 4 && $presets[0]['text'] !== '');
$check('table name', WelcomeTable::getTableName() === 'belveb_welcome');
$check('welcome type', TypeRegistry::get('welcome') instanceof WelcomeType);

$guest = Board::forClient(0, []);
$check(
    'guest is empty',
    $guest['items'] === []
        && $guest['counts']['all'] === 0
        && $guest['counts']['ungreeted'] === 0
        && $guest['counts']['greeted'] === 0
);
$board = Board::forClient(1, ['period' => 'week']);
$check('board answers', is_array($board['items']) && isset($board['counts']['all'], $board['total']));

$wired = false;
foreach (EventManager::getInstance()->findEventHandlers('', 'OnBelvebEmployeeWelcomed') as $handler) {
    if (($handler['TO_CLASS'] ?? '') === 'Belveb\\Notify\\WelcomeNotifier' && ($handler['TO_METHOD'] ?? '') === 'onWelcomed') {
        $wired = true;
    }
}
$check('notifier is wired', $wired);

$userField = new CUserTypeEntity();
$hasStart = is_array($userField->GetList([], ['ENTITY_ID' => 'USER', 'FIELD_NAME' => 'UF_START_DATE'])->Fetch());
$hasDuties = is_array($userField->GetList([], ['ENTITY_ID' => 'USER', 'FIELD_NAME' => 'UF_DUTIES'])->Fetch());
if ($hasStart && $hasDuties) {
    $check('user fields', true);
} else {
    echo "skip user fields: run tools/create_welcome_hlblock.php\n";
}

if (!WelcomeService::storageReady()) {
    echo "skip storage: highload belveb_welcome is not installed\n";
    if ($local) {
        $check('storage for --local', false);
    }
    exit($failed ? 1 : 0);
}
$check('storage', true);

if (!$local) {
    exit($failed ? 1 : 0);
}

if (!$hasStart) {
    $check('start date field for --local', false);
    exit(1);
}

$select = ['ID', 'UF_START_DATE'];
$dismiss = Employee::dismissField();
$entity = UserTable::getEntity();
if ($dismiss !== null && $entity->hasField($dismiss)) {
    $select[] = $dismiss;
}
$staff = [];
$list = UserTable::getList([
    'filter' => Employees::baseFilter(),
    'select' => $select,
    'order' => ['ID' => 'ASC'],
    'limit' => 20,
    'data_doubling' => false,
]);
while ($row = $list->fetch()) {
    if (AbsencePerson::left($row)) {
        continue;
    }
    $staff[(int) $row['ID']] = $row;
    if (count($staff) === 2) {
        break;
    }
}
$check('two employees', count($staff) === 2);
if (count($staff) !== 2) {
    exit(1);
}

$ids = array_keys($staff);
$author = $ids[0];
$recipient = $ids[1];
$expect = static function (string $name, string $code, callable $call) use ($check): void {
    try {
        $call();
        $check($name, false);
    } catch (WelcomeException $exception) {
        $check($name, $exception->error === $code);
    }
};

$before = (int) WelcomeTable::getCount();
$connection = Application::getConnection();
$connection->startTransaction();
try {
    $fired = 0;
    $events = EventManager::getInstance();
    $countKey = $events->addEventHandler('', WelcomeService::EVENT, static function (Event $event) use (&$fired): void {
        $fired++;
    });

    $expect('empty', 'empty', static function () use ($author, $recipient): void {
        WelcomeService::send($author, $recipient, '   ');
    });
    $expect('too long', 'too_long', static function () use ($author, $recipient): void {
        WelcomeService::send($author, $recipient, str_repeat('а', 2501));
    });
    $expect('self', 'self', static function () use ($author): void {
        WelcomeService::send($author, $author, 'selftest welcome');
    });

    $now = Period::today();
    UserTable::update($recipient, ['UF_START_DATE' => Period::shift($now, -7)]);
    Board::forget();
    $expect('not new', 'not_new', static function () use ($author, $recipient): void {
        WelcomeService::send($author, $recipient, 'selftest welcome');
    });

    UserTable::update($recipient, ['UF_START_DATE' => $now]);
    UserTable::update($author, ['UF_START_DATE' => $now]);
    Board::forget();
    $idsOn = static function (int $viewerId, string $period): array {
        $found = [];
        $offset = 0;
        do {
            $page = Board::forClient($viewerId, ['period' => $period, 'offset' => $offset]);
            foreach ($page['items'] as $item) {
                $found[] = (int) ($item['id'] ?? 0);
            }
            $offset += (int) $page['limit'];
            $more = $page['items'] !== [] && $offset < (int) $page['total'];
        } while ($more);

        return $found;
    };
    $check('viewer is hidden', !in_array($author, $idsOn($author, 'today'), true));
    $check('newcomer is listed', in_array($author, $idsOn($recipient, 'today'), true));

    UserTable::update($recipient, ['UF_START_DATE' => Period::shift($now, 1)]);
    Board::forget();
    $check('future is hidden', !in_array($recipient, $idsOn($author, 'week'), true));
    $expect('future is not new', 'not_new', static function () use ($author, $recipient): void {
        WelcomeService::send($author, $recipient, 'selftest welcome');
    });

    if ($dismiss !== null && $entity->hasField($dismiss)) {
        UserTable::update($recipient, [
            'UF_START_DATE' => $now,
            $dismiss => Period::shift($now, -1),
        ]);
        Board::forget();
        $check('dismissed is hidden', !in_array($recipient, $idsOn($author, 'today'), true));
        $expect('dismissed is not new', 'not_new', static function () use ($author, $recipient): void {
            WelcomeService::send($author, $recipient, 'selftest welcome');
        });
    } else {
        echo "skip dismiss: field is missing\n";
    }

    UserTable::update($recipient, ['UF_START_DATE' => $now]);
    if ($dismiss !== null) {
        UserTable::update($recipient, [$dismiss => $staff[$recipient][$dismiss] ?? null]);
    }
    Board::forget();
    $saved = WelcomeService::send($author, $recipient, "<b>selftest welcome</b>\n\n\nline");
    $row = WelcomeTable::getList([
        'filter' => ['=ID' => $saved['id']],
        'select' => ['UF_MESSAGE', 'UF_START_DATE', 'UF_FROM', 'UF_TO'],
    ])->fetch();
    $storedStart = is_array($row) ? Period::fromMixed($row['UF_START_DATE'] ?? null) : null;
    $check(
        'saved once',
        $saved['ok'] === true
            && $saved['id'] > 0
            && $fired === 1
            && is_array($row)
            && ($row['UF_MESSAGE'] ?? '') === "selftest welcome\n\nline"
            && (int) ($row['UF_FROM'] ?? 0) === $author
            && (int) ($row['UF_TO'] ?? 0) === $recipient
            && $storedStart !== null
            && $storedStart->format('Y-m-d') === $now->format('Y-m-d')
    );
    $expect('already', 'already', static function () use ($author, $recipient): void {
        WelcomeService::send($author, $recipient, 'selftest welcome');
    });
    $check('event once', $fired === 1);
    $events->removeEventHandler('', WelcomeService::EVENT, $countKey);
} catch (\Throwable $exception) {
    $check('storage checks threw ' . $exception::class . ' ' . $exception->getMessage(), false);
} finally {
    $connection->rollbackTransaction();
}

foreach ($staff as $id => $row) {
    $restore = ['UF_START_DATE' => $row['UF_START_DATE'] ?? null];
    if ($dismiss !== null && $entity->hasField($dismiss)) {
        $restore[$dismiss] = $row[$dismiss] ?? null;
    }
    UserTable::update($id, $restore);
}
if (WelcomeService::storageReady()) {
    $left = WelcomeTable::getList([
        'filter' => ['%UF_MESSAGE' => 'selftest welcome'],
        'select' => ['ID'],
    ]);
    while ($row = $left->fetch()) {
        WelcomeTable::delete((int) $row['ID']);
    }
}
Board::forget();
$check('table unchanged', (int) WelcomeTable::getCount() === $before);

exit($failed ? 1 : 0);
