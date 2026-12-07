<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// Mutates notification rows. Refuse without --local so it is never run on dev.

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
    fwrite(STDERR, "Pass --local to run on a local stand only.\n");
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

use Belveb\Admin\AdminUiDateFilter;
use Belveb\Birthday\CongratTable;
use Belveb\Birthday\Stickers;
use Belveb\Notify\Access;
use Belveb\Notify\Audience;
use Belveb\Notify\BirthdayNotifier;
use Belveb\Notify\BookingNotifier;
use Belveb\Notify\CleanupAgent;
use Belveb\Notify\DispatchAgent;
use Belveb\Notify\Dispatcher;
use Belveb\Notify\DispatchSettings;
use Belveb\Notify\Draft;
use Belveb\Notify\Html;
use Belveb\Notify\MessageTable;
use Belveb\Notify\NotificationService;
use Belveb\Notify\NotifyException;
use Belveb\Notify\RecipientTable;
use Belveb\Notify\Retention;
use Belveb\Notify\Type\MeetingType;
use Belveb\Notify\Type\TypeRegistry;
use Belveb\NotifyInstaller;
use Belveb\People\Employees;
use Bitrix\Main\Application;
use Bitrix\Main\Event;
use Bitrix\Main\EventManager;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

$failed = false;

$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'OK' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$expect = static function (string $name, string $code, callable $call) use ($check): void {
    try {
        $call();
        $check($name, false);
    } catch (NotifyException $exception) {
        $check($name, $exception->error === $code);
    }
};

$createdBounds = AdminUiDateFilter::boundsAsDates([
    '>=CREATED_AT' => '07.12.2024',
    '<=CREATED_AT' => '2024-12-08',
], 'CREATED_AT');
$check(
    'admin ui list CREATED_AT bounds',
    $createdBounds['from']?->format('Y-m-d') === '2024-12-07'
    && $createdBounds['to']?->format('Y-m-d') === '2024-12-08'
);
$legacyCreated = AdminUiDateFilter::boundsAsDates([
    'CREATED_AT_from' => '2024-01-01',
    'CREATED_AT_to' => '01.01.2024',
], 'CREATED_AT');
$check(
    'admin ui list CREATED_AT legacy keys',
    $legacyCreated['from']?->format('Y-m-d') === '2024-01-01'
    && $legacyCreated['to']?->format('Y-m-d') === '2024-01-01'
);

$scriptClean = Html::clean('<p>ok</p><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">x</a>');
$check('html drops script and javascript', !str_contains($scriptClean, 'script') && !str_contains($scriptClean, 'javascript:') && !str_contains($scriptClean, '<img'));
$safe = Html::clean('<p>Hi <b>there</b></p><a href="https://example.com">out</a><a href="/inside">in</a>');
$check('html keeps tags', str_contains($safe, '<b>there</b>') && str_contains($safe, '<p>'));
$check('html external rel', str_contains($safe, 'rel="noopener noreferrer"') && str_contains($safe, 'target="_blank"'));
$check('html relative stays', str_contains($safe, 'href="/inside"'));
$check('html relative no blank', preg_match('#<a href="/inside"[^>]*target=#', $safe) !== 1);

$meeting = TypeRegistry::get('meeting');
$birthday = TypeRegistry::get('birthday');
$urgent = TypeRegistry::get('urgent');
$check('registry codes', $meeting !== null && $birthday !== null && $urgent !== null);

$payload = $meeting->normalizePayload([
    'bookingId' => 8,
    'roomName' => 'Минск',
    'date' => '2026-11-20',
    'timeFrom' => '14:00',
    'timeTo' => '15:30',
    'participantsTotal' => 5,
    'kind' => 'invite',
]);
$check('meeting whitelist', $payload['bookingId'] === 8 && $payload['kind'] === 'invite');
$expect('meeting extra key', 'payload', static function () use ($meeting): void {
    $meeting->normalizePayload([
        'bookingId' => 8,
        'roomName' => 'Минск',
        'date' => '2026-11-20',
        'timeFrom' => '14:00',
        'timeTo' => '15:30',
        'participantsTotal' => 5,
        'extra' => 'drop',
    ]);
});
$expect('meeting timeTo', 'payload', static function () use ($meeting): void {
    $meeting->normalizePayload([
        'bookingId' => 8,
        'roomName' => 'Минск',
        'date' => '2026-11-20',
        'timeFrom' => '14:00',
        'timeTo' => '14:00',
        'participantsTotal' => 1,
    ]);
});
$view = $meeting->view([
    'id' => 1,
    'title' => 'Планёрка',
    'body' => '',
    'payload' => $payload,
    'authorId' => null,
    'createdAt' => new DateTime(),
], []);
$check('othersCount', ($view['othersCount'] ?? null) === 4);
$check('dateText', ($view['dateText'] ?? '') === (string) FormatDate('j F', (new \Bitrix\Main\Type\Date('2026-11-20', 'Y-m-d'))->getTimestamp()));
$check('view has no link', !isset($view['url']) && !isset($view['link']));

$expect('birthday payload', 'payload', static function () use ($birthday): void {
    $birthday->normalizePayload(['congratId' => 0, 'sticker' => 'gift']);
});
$check('urgent payload empty', $urgent->normalizePayload([]) === []);
$expect('urgent extra key', 'payload', static function () use ($urgent): void {
    $urgent->normalizePayload(['x' => 1]);
});
$urgentHtml = $urgent->cleanBody('<p onclick="x">ok</p><script>bad</script>');
$check('urgent strips events', !str_contains($urgentHtml, 'onclick') && !str_contains($urgentHtml, 'script'));

$check('retention empty', Retention::days('') === 180);
$check('retention 30', Retention::days('30') === 30);
$check('retention 0', Retention::days('0') === 180);
$check('retention abc', Retention::days('abc') === 180);
$check('retention 99999', Retention::days('99999') === 180);
$check('sync empty', DispatchSettings::syncLimit('') === 50);
$check('sync ok', DispatchSettings::syncLimit('10') === 10);
$check('sync zero', DispatchSettings::syncLimit('0') === 0);
$check('sync range', DispatchSettings::syncLimit('999') === 50);
$check('sync abc', DispatchSettings::syncLimit('abc') === 50);
$check('batch empty', DispatchSettings::batch('') === 500);
$check('batch ok', DispatchSettings::batch('100') === 100);
$check('batch zero', DispatchSettings::batch('0') === 500);
$check('batch abc', DispatchSettings::batch('abc') === 500);
$check('seconds empty', DispatchSettings::seconds('') === 20);
$check('seconds ok', DispatchSettings::seconds('10') === 10);
$check('seconds range', DispatchSettings::seconds('99') === 20);
$check('seconds abc', DispatchSettings::seconds('abc') === 20);
$check('attempts empty', DispatchSettings::attempts('') === 3);
$check('attempts ok', DispatchSettings::attempts('2') === 2);
$check('attempts zero', DispatchSettings::attempts('0') === 3);
$check('attempts abc', DispatchSettings::attempts('abc') === 3);

$check('audience employees', Audience::fromCode('employees')->groups() === ['employer']);
$check('audience bosses', Audience::fromCode('bosses')->groups() === ['boss']);
$check('audience both', Audience::fromCode('employees_bosses')->groups() === ['employer', 'boss']);
$check('audience users', Audience::fromCode('users', [1, 2])->userIds() === [1, 2]);
$expect('audience unknown', 'audience', static function (): void {
    Audience::fromCode('nope');
});

if (!NotifyInstaller::tableReady()) {
    $check('storage is installed', false);
    exit(1);
}

$check('poll seconds', NotificationService::POLL_SECONDS === 30);

$forgetUserOptionCache = static function (int $userId): void {
    global $CACHE_MANAGER;
    if (isset($CACHE_MANAGER) && is_object($CACHE_MANAGER)) {
        $CACHE_MANAGER->clean('user_option:' . $userId . ':belveb.notify', 'user_option');
    }
    $property = new \ReflectionProperty(\CUserOptions::class, 'cache');
    $property->setAccessible(true);
    $cache = $property->getValue();
    if (is_array($cache)) {
        unset($cache[$userId]);
        $property->setValue(null, $cache);
    }
};

(new NotifyInstaller())->install();
$index = Application::getConnection()->query(
    'SHOW INDEX FROM ' . RecipientTable::getTableName()
    . " WHERE Key_name = 'ix_belveb_notify_rcpt_msg'"
)->fetch();
$check('stats index', is_array($index));

$staff = UserTable::getList([
    'filter' => Employees::baseFilter(),
    'select' => ['ID'],
    'limit' => 3,
    'data_doubling' => false,
])->fetchAll();
$check('three employees for the storage check', count($staff) === 3);
if (count($staff) !== 3) {
    exit($failed ? 1 : 0);
}

$first = (int) $staff[0]['ID'];
$second = (int) $staff[1]['ID'];
$third = (int) $staff[2]['ID'];

$inactive = UserTable::getList([
    'filter' => ['=ACTIVE' => 'N'],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
$badId = is_array($inactive) ? (int) $inactive['ID'] : 999999991;

$beforeMessages = (int) MessageTable::getCount();
$beforeRecipients = (int) RecipientTable::getCount();
$beforeCongrats = (int) CongratTable::getCount();

$connection = Application::getConnection();
$connection->startTransaction();
try {
    $key = 'selftest:' . uniqid('', true);
    $sent = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second, $third]),
        title: '',
        body: '<p>selftest</p>',
        payload: [],
        authorId: $first,
        dedupKey: $key,
    ));
    $sentRow = NotificationService::message($sent->messageId);
    $check(
        'send once',
        $sent->messageId > 0
        && $sent->recipients === 2
        && $sent->duplicate === false
        && $sent->queued === false
        && is_array($sentRow)
        && $sentRow['status'] === MessageTable::STATUS_SENT
        && $sentRow['sentAt'] instanceof DateTime
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $sent->messageId]) === 2
    );
    $dup = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second, $third]),
        title: '',
        body: '<p>selftest</p>',
        payload: [],
        authorId: $first,
        dedupKey: $key,
    ));
    $check('dedup', $dup->duplicate === true && $dup->recipients === 0 && $dup->messageId === $sent->messageId);

    $expect('inactive user', 'users', static function () use ($first, $badId): void {
        NotificationService::send(new Draft(
            type: 'urgent',
            audience: Audience::users([$first, $badId]),
            body: '<p>no</p>',
        ));
    });

    $group = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::employeesAndBosses(),
        body: '<p>all</p>',
        notifyAuthor: true,
    ));
    $staffCount = 0;
    $staffList = UserTable::getList([
        'filter' => array_merge(Employees::baseFilter(), [
            '@GROUPS.GROUP.STRING_ID' => ['employer', 'boss'],
        ]),
        'select' => ['ID'],
        'data_doubling' => false,
    ]);
    while ($staffList->fetch()) {
        $staffCount++;
    }
    $check(
        'employees_bosses queued',
        $group->queued === true
        && $group->recipients === 0
        && $group->expected === $staffCount
        && $staffCount > 0
    );

    $page = NotificationService::page($second, 0, 2);
    $check('page size', count($page->items) <= 2);
    $ids = array_map(static fn (array $item): int => $item['id'], $page->items);
    if ($page->nextCursor !== null) {
        $next = NotificationService::page($second, $page->nextCursor, 2);
        $nextIds = array_map(static fn (array $item): int => $item['id'], $next->items);
        $check('page cursor unique', array_intersect($ids, $nextIds) === []);
    } else {
        $check('page cursor unique', true);
    }

    $recipientOk = $page->items !== [];
    foreach ($page->items as $item) {
        if (!isset($item['recipientId'])) {
            $recipientOk = false;
            break;
        }
        $row = RecipientTable::getList([
            'filter' => ['=ID' => (int) $item['recipientId']],
            'select' => ['ID', 'MESSAGE_ID'],
            'limit' => 1,
        ])->fetch();
        if (
            !is_array($row)
            || (int) $row['ID'] !== (int) $item['recipientId']
            || (int) $row['MESSAGE_ID'] !== (int) $item['id']
        ) {
            $recipientOk = false;
            break;
        }
    }
    $check('page recipientId', $recipientOk);

    $owner = $third;
    $other = $first;
    $existingOwner = RecipientTable::getList([
        'filter' => ['=USER_ID' => $owner, '=IS_HIDDEN' => 'N'],
        'select' => ['MESSAGE_ID'],
    ])->fetchAll();
    $hideExisting = [];
    foreach ($existingOwner as $existingRow) {
        $hideExisting[] = (int) $existingRow['MESSAGE_ID'];
    }
    foreach (array_chunk($hideExisting, 100) as $chunk) {
        if ($chunk !== []) {
            NotificationService::hide($owner, $chunk);
        }
    }
    $createdIds = [];
    for ($n = 1; $n <= 25; $n++) {
        $title = $n <= 3 ? 'Планёрка' : 'SELFTEST-N-' . $n;
        $body = $n === 4 ? '<p>ремонт офиса</p>' : '<p>body ' . $n . '</p>';
        $created = NotificationService::send(new Draft(
            type: 'urgent',
            audience: Audience::users([$owner]),
            title: $title,
            body: $body,
            notifyAuthor: true,
        ));
        $createdIds[] = $created->messageId;
    }
    $check('numbered seed', count($createdIds) === 25);
    NotificationService::markRead($owner, array_slice($createdIds, 0, 5));
    NotificationService::hide($owner, [$createdIds[5]]);
    $foreignA = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$other]),
        title: 'Планёрка чужая',
        body: '<p>ремонт чужой</p>',
        notifyAuthor: true,
    ));
    $foreignB = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$other]),
        title: 'SELFTEST-FOREIGN',
        body: '<p>other</p>',
        notifyAuthor: true,
    ));
    $numbered1 = NotificationService::pageNumbered($owner, 1, 20, 'all', '');
    $check(
        'pageNumbered first',
        count($numbered1->items) === 20
        && $numbered1->total === 24
        && $numbered1->pages === 2
        && $numbered1->page === 1
    );
    $numbered2 = NotificationService::pageNumbered($owner, 2, 20, 'all', '');
    $ids1 = array_map(static fn (array $item): int => $item['id'], $numbered1->items);
    $ids2 = array_map(static fn (array $item): int => $item['id'], $numbered2->items);
    $check('pageNumbered second', count($numbered2->items) === 4 && array_intersect($ids1, $ids2) === []);
    $numberedClamp = NotificationService::pageNumbered($owner, 99, 20, 'all', '');
    $check('pageNumbered clamp', $numberedClamp->page === 2 && count($numberedClamp->items) === 4);
    $descOk = true;
    $lastRecipient = PHP_INT_MAX;
    foreach (array_merge($numbered1->items, $numbered2->items) as $item) {
        if ((int) $item['recipientId'] > $lastRecipient) {
            $descOk = false;
            break;
        }
        $lastRecipient = (int) $item['recipientId'];
    }
    $check('pageNumbered order', $descOk);
    $unreadPage = NotificationService::pageNumbered($owner, 1, 50, 'unread', '');
    $readPage = NotificationService::pageNumbered($owner, 1, 50, 'read', '');
    $unreadOk = $unreadPage->total === 19;
    foreach ($unreadPage->items as $item) {
        if ($item['isRead']) {
            $unreadOk = false;
            break;
        }
    }
    $readOk = $readPage->total === 5;
    foreach ($readPage->items as $item) {
        if (!$item['isRead']) {
            $readOk = false;
            break;
        }
    }
    $check('pageNumbered unread', $unreadOk);
    $check('pageNumbered read', $readOk);
    $searchTitle = NotificationService::pageNumbered($owner, 1, 20, 'all', 'Планёрка');
    $check('pageNumbered search title', $searchTitle->total === 3);
    $searchBody = NotificationService::pageNumbered($owner, 1, 20, 'all', 'ремонт');
    $check('pageNumbered search body', $searchBody->total === 1 && ($searchBody->items[0]['id'] ?? 0) === $createdIds[3]);
    $searchShort = NotificationService::pageNumbered($owner, 1, 20, 'all', 'пл');
    $check('pageNumbered search two chars', $searchShort->total === 3);
    $countsEmpty = NotificationService::counts($owner, '', 0);
    $check(
        'counts empty afterId',
        $countsEmpty['all'] === 24
        && $countsEmpty['unread'] === 19
        && $countsEmpty['read'] === 5
        && $countsEmpty['newer'] === 0
    );
    $twentiethId = (int) $numbered1->items[19]['recipientId'];
    $countsNewer = NotificationService::counts($owner, '', $twentiethId);
    $check('counts newer', $countsNewer['newer'] === 19);
    $countsSearch = NotificationService::counts($owner, 'Планёрка', 0);
    $check('counts search', $countsSearch['all'] === 3);
    $cursorSame = NotificationService::page($owner, 0, 20);
    $cursorIds = array_map(static fn (array $item): int => $item['id'], $cursorSame->items);
    $check('cursor unchanged', $cursorIds === $ids1);
    $foreignRead = NotificationService::markRead($owner, [$foreignA->messageId]);
    $foreignHide = NotificationService::hide($owner, [$foreignB->messageId]);
    $otherRow = RecipientTable::getList([
        'filter' => ['=MESSAGE_ID' => $foreignA->messageId, '=USER_ID' => $other],
        'select' => ['IS_READ', 'IS_HIDDEN'],
        'limit' => 1,
    ])->fetch();
    $otherHidden = RecipientTable::getList([
        'filter' => ['=MESSAGE_ID' => $foreignB->messageId, '=USER_ID' => $other],
        'select' => ['IS_HIDDEN'],
        'limit' => 1,
    ])->fetch();
    $check(
        'foreign read hide',
        $foreignRead === 0
        && $foreignHide === 0
        && is_array($otherRow)
        && ($otherRow['IS_READ'] ?? '') === 'N'
        && is_array($otherHidden)
        && ($otherHidden['IS_HIDDEN'] ?? '') === 'N'
    );
    \CBitrixComponent::includeComponentClass('belveb:notify');
    $listLimit = static function (...$args): bool {
        $component = new \NotifyComponent();
        $component->listAction(...$args);
        foreach ($component->getErrors() as $error) {
            if ($error->getCode() === 'BELVEB_NOTIFY_LIMIT') {
                return true;
            }
        }

        return false;
    };
    $check('list page 0', $listLimit(0, 20, 'all', 0));
    $check('list page abc', $listLimit(0, 20, 'all', 'abc'));
    $check('list page with cursor', $listLimit(5, 20, 'all', 2));
    $check('list q one', $listLimit(0, 20, 'all', null, 'a'));
    $check('list q long', $listLimit(0, 20, 'all', null, str_repeat('а', 101)));

    $check('seenId new user', NotificationService::seenId(999999990) === 0);
    $latestVisible = NotificationService::latestId($second);
    $marked = NotificationService::markSeen($second, $latestVisible);
    $check('markSeen latest', $marked === $latestVisible && NotificationService::seenId($second) === $latestVisible);
    $check('markSeen no decrease', NotificationService::markSeen($second, 0) === $latestVisible);
    $check('markSeen clamp', NotificationService::markSeen($second, $latestVisible + 1000000) === $latestVisible);
    $expect('markSeen negative', 'ids', static function () use ($second): void {
        NotificationService::markSeen($second, -1);
    });

    $unreadBefore = NotificationService::unreadCount($second);
    $changed = NotificationService::markRead($second, [$sent->messageId]);
    $check('markRead', $changed === 1 && NotificationService::unreadCount($second) === max(0, $unreadBefore - 1));
    $check('markRead repeat', NotificationService::markRead($second, [$sent->messageId]) === 0);
    $foreign = NotificationService::markRead($second, [$sent->messageId + 999999]);
    $check('foreign read', $foreign === 0);
    $hidden = NotificationService::hide($second, [$sent->messageId]);
    $check('hide', $hidden === 1);
    $allRead = NotificationService::markAllRead($third);
    $check('markAllRead', $allRead >= 0);

    $listed = NotificationService::messages(['type' => 'urgent', 'search' => ''], 0, 20);
    $check('messages total', $listed['total'] >= 1);
    $one = NotificationService::message($sent->messageId);
    $check('message payload', is_array($one) && $one['id'] === $sent->messageId);
    $stats = NotificationService::stats([$sent->messageId]);
    $check('stats', isset($stats[$sent->messageId]['total']) && $stats[$sent->messageId]['total'] === 2);

    $previewDraft = new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second]),
        body: '<p>preview</p>',
        notifyAuthor: true,
    );
    $countMessages = (int) MessageTable::getCount();
    $countRecipients = (int) RecipientTable::getCount();
    $preview = NotificationService::preview($previewDraft);
    $check(
        'preview silent',
        (int) MessageTable::getCount() === $countMessages
        && (int) RecipientTable::getCount() === $countRecipients
    );
    $previewSent = NotificationService::send($previewDraft);
    $check('preview recipients', $preview['recipients'] === $previewSent->recipients && $preview['recipients'] === 2);

    $expect('preview inactive', 'users', static function () use ($first, $badId): void {
        NotificationService::preview(new Draft(
            type: 'urgent',
            audience: Audience::users([$first, $badId]),
            body: '<p>no</p>',
            notifyAuthor: true,
        ));
    });
    $emptyPreview = null;
    try {
        NotificationService::preview(new Draft(
            type: 'urgent',
            audience: Audience::users([$first]),
            body: '',
            notifyAuthor: true,
        ));
    } catch (NotifyException $exception) {
        $emptyPreview = $exception->error;
    }
    $emptySend = null;
    try {
        NotificationService::send(new Draft(
            type: 'urgent',
            audience: Audience::users([$first]),
            body: '',
            notifyAuthor: true,
        ));
    } catch (NotifyException $exception) {
        $emptySend = $exception->error;
    }
    $check('empty body errors match', $emptyPreview === $emptySend);

    $adminTitle = 'ZXQ-SELFTEST-TITLE-UNIQUE';
    $adminMsg = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second, $third]),
        title: $adminTitle,
        body: '<p>admin list</p>',
        createdBy: $first,
        notifyAuthor: true,
    ));
    NotificationService::markRead($second, [$adminMsg->messageId]);
    NotificationService::hide($third, [$adminMsg->messageId]);
    RecipientTable::add([
        'MESSAGE_ID' => $adminMsg->messageId,
        'USER_ID' => 1999999991,
        'IS_READ' => 'N',
        'IS_HIDDEN' => 'N',
        'CREATED_AT' => new DateTime(),
    ]);
    $allRcpt = NotificationService::recipientList($adminMsg->messageId, ['status' => 'all'], 0, 20);
    $readRcpt = NotificationService::recipientList($adminMsg->messageId, ['status' => 'read'], 0, 20);
    $unreadRcpt = NotificationService::recipientList($adminMsg->messageId, ['status' => 'unread'], 0, 20);
    $hiddenRcpt = NotificationService::recipientList($adminMsg->messageId, ['status' => 'hidden'], 0, 20);
    $check('recipientList all', $allRcpt['total'] === 4);
    $check('recipientList read', $readRcpt['total'] === 1 && (int) ($readRcpt['items'][0]['userId'] ?? 0) === $second);
    $check(
        'recipientList unread',
        $unreadRcpt['total'] === 2
        && in_array($first, array_map(static fn (array $row): int => $row['userId'], $unreadRcpt['items']), true)
    );
    $check('recipientList hidden', $hiddenRcpt['total'] === 1 && (int) ($hiddenRcpt['items'][0]['userId'] ?? 0) === $third);
    $ghost = null;
    foreach ($allRcpt['items'] as $row) {
        if ((int) $row['userId'] === 1999999991) {
            $ghost = $row;
        }
    }
    $check('recipientList deleted user', is_array($ghost) && $ghost['exists'] === false);
    $pageA = NotificationService::recipientList($adminMsg->messageId, ['status' => 'all'], 0, 1);
    $pageB = NotificationService::recipientList($adminMsg->messageId, ['status' => 'all'], 1, 1);
    $check(
        'recipientList page',
        $pageA['total'] === 4
        && $pageB['total'] === 4
        && (int) ($pageA['items'][0]['userId'] ?? 0) !== (int) ($pageB['items'][0]['userId'] ?? 0)
    );

    $foundTitle = NotificationService::messages(['search' => 'SELFTEST-TITLE'], 0, 20);
    $titleIds = array_map(static fn (array $row): int => (int) $row['id'], $foundTitle['items']);
    $check('messages search', in_array($adminMsg->messageId, $titleIds, true));
    $foundCreated = NotificationService::messages(['createdBy' => $first], 0, 20);
    $createdIds = array_map(static fn (array $row): int => (int) $row['id'], $foundCreated['items']);
    $check('messages createdBy', in_array($adminMsg->messageId, $createdIds, true));

    $kept = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first]),
        body: '<p>keep</p>',
        notifyAuthor: true,
    ));
    $removed = NotificationService::deleteMany([$adminMsg->messageId, 1999999990]);
    $check('deleteMany count', $removed === 1 && NotificationService::message($adminMsg->messageId) === null);
    $check('deleteMany keeps other', NotificationService::message($kept->messageId) !== null);
    $expect('deleteMany too many', 'ids', static function (): void {
        NotificationService::deleteMany(range(1, 101));
    });

    $check('access admin', Access::canManage(1) === true);
    $regularId = null;
    $candidates = UserTable::getList([
        'filter' => ['=ACTIVE' => 'Y', '!=ID' => 1],
        'select' => ['ID'],
        'limit' => 30,
    ]);
    while ($row = $candidates->fetch()) {
        $uid = (int) $row['ID'];
        if (!in_array(1, array_map('intval', \CUser::GetUserGroup($uid)), true)) {
            $regularId = $uid;
            break;
        }
    }
    $check('access employee', $regularId !== null && Access::canManage($regularId) === false);

    $guard = 0;
    $groupStatus = '';
    do {
        $groupStatus = Dispatcher::process($group->messageId, 0, 30);
        $guard++;
    } while ($groupStatus === MessageTable::STATUS_SENDING && $guard < 20);
    $check(
        'employees_bosses dispatched',
        $groupStatus === MessageTable::STATUS_SENT
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $group->messageId]) === $group->expected
    );

    $queued = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second, $third]),
        body: '<p>queue</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    $queuedRow = NotificationService::message($queued->messageId);
    $visible = array_map(
        static fn (array $item): int => (int) $item['id'],
        NotificationService::page($second, 0, 20)->items
    );
    $check(
        'queue hides',
        $queued->queued === true
        && $queued->recipients === 0
        && $queued->expected === 3
        && is_array($queuedRow)
        && $queuedRow['status'] === MessageTable::STATUS_QUEUED
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $queued->messageId]) === 0
        && !in_array($queued->messageId, $visible, true)
    );
    $order = [$first, $second, $third];
    sort($order);
    $step = Dispatcher::process($queued->messageId, 1, null, 1);
    $queuedRow = NotificationService::message($queued->messageId);
    $check(
        'resume first',
        $step === MessageTable::STATUS_SENDING
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $queued->messageId]) === 1
        && is_array($queuedRow)
        && (int) $queuedRow['cursor'] === $order[0]
    );
    $step = Dispatcher::process($queued->messageId, 1, null, 1);
    $check(
        'resume second',
        $step === MessageTable::STATUS_SENDING
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $queued->messageId]) === 2
    );
    $step = Dispatcher::process($queued->messageId, 0, null, 1);
    $queuedRow = NotificationService::message($queued->messageId);
    $check(
        'resume done',
        $step === MessageTable::STATUS_SENT
        && is_array($queuedRow)
        && (int) $queuedRow['recipients'] === 3
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $queued->messageId]) === 3
    );
    $helper = $connection->getSqlHelper();
    $messages = $helper->quote(MessageTable::getTableName());
    $connection->queryExecute(
        'UPDATE ' . $messages
        . ' SET ' . $helper->quote('DISPATCH_CURSOR') . ' = 0'
        . ', ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENDING . "'"
        . ' WHERE ' . $helper->quote('ID') . ' = ' . $queued->messageId
    );
    Dispatcher::process($queued->messageId, 0, 10);
    $queuedRow = NotificationService::message($queued->messageId);
    $check(
        'resume no dupes',
        is_array($queuedRow)
        && (int) $queuedRow['recipients'] === 3
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $queued->messageId]) === 3
    );

    $future = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first]),
        body: '<p>future</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    $past = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$second]),
        body: '<p>past</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    $connection->queryExecute(
        'UPDATE ' . $messages
        . ' SET ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENDING . "'"
        . ', ' . $helper->quote('LOCK_TOKEN') . " = 'futuretoken000000000000000000'"
        . ', ' . $helper->quote('LOCKED_UNTIL') . ' = DATE_ADD(NOW(), INTERVAL 1 HOUR)'
        . ' WHERE ' . $helper->quote('ID') . ' = ' . $future->messageId
    );
    $connection->queryExecute(
        'UPDATE ' . $messages
        . ' SET ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_SENDING . "'"
        . ', ' . $helper->quote('LOCK_TOKEN') . " = 'pasttoken00000000000000000000'"
        . ', ' . $helper->quote('LOCKED_UNTIL') . ' = DATE_SUB(NOW(), INTERVAL 1 MINUTE)'
        . ' WHERE ' . $helper->quote('ID') . ' = ' . $past->messageId
    );
    Dispatcher::runQueue();
    $futureRow = NotificationService::message($future->messageId);
    $pastRow = NotificationService::message($past->messageId);
    $check(
        'lease future stays',
        is_array($futureRow)
        && $futureRow['status'] === MessageTable::STATUS_SENDING
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $future->messageId]) === 0
    );
    $check(
        'lease past taken',
        is_array($pastRow)
        && $pastRow['status'] === MessageTable::STATUS_SENT
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $past->messageId]) === 1
    );

    $cancelQueued = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second, $third]),
        body: '<p>cancel-q</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    $check('cancel queued', NotificationService::cancel($cancelQueued->messageId) === true);
    $cancelRow = NotificationService::message($cancelQueued->messageId);
    $check(
        'cancel queued empty',
        is_array($cancelRow)
        && $cancelRow['status'] === MessageTable::STATUS_CANCELLED
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $cancelQueued->messageId]) === 0
    );
    $check('cancel sent', NotificationService::cancel($sent->messageId) === false);
    $check('cancel twice', NotificationService::cancel($cancelQueued->messageId) === false);

    $live = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second, $third]),
        body: '<p>live</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    $receiver = $order[0];
    $unreadBeforeLive = NotificationService::unreadCount($receiver);
    Dispatcher::process($live->messageId, 1, null, 1);
    $liveRow = NotificationService::message($live->messageId);
    $liveCursor = is_array($liveRow) ? (int) $liveRow['cursor'] : 0;
    $check('cancel sending', NotificationService::cancel($live->messageId) === true);
    $liveRow = NotificationService::message($live->messageId);
    $liveVisible = array_map(
        static fn (array $item): int => (int) $item['id'],
        NotificationService::page($receiver, 0, 20)->items
    );
    $check(
        'cancel keeps delivered',
        is_array($liveRow)
        && $liveRow['status'] === MessageTable::STATUS_CANCELLED
        && (int) $liveRow['recipients'] === 1
        && (int) $liveRow['cursor'] === $liveCursor
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $live->messageId]) === 1
        && in_array($live->messageId, $liveVisible, true)
        && NotificationService::unreadCount($receiver) === $unreadBeforeLive + 1
    );
    Dispatcher::process($live->messageId);
    $check(
        'cancel blocks agent',
        (int) RecipientTable::getCount(['=MESSAGE_ID' => $live->messageId]) === 1
    );
    NotificationService::markRead($receiver, [$live->messageId]);
    $check('retry cancelled', NotificationService::retry($live->messageId) === true);
    $liveRow = NotificationService::message($live->messageId);
    $check(
        'retry queued',
        is_array($liveRow) && $liveRow['status'] === MessageTable::STATUS_QUEUED && (int) $liveRow['attempts'] === 0
    );
    $guard = 0;
    $liveStatus = '';
    do {
        $liveStatus = Dispatcher::process($live->messageId, 0, 10, 1);
        $guard++;
    } while ($liveStatus === MessageTable::STATUS_SENDING && $guard < 10);
    $keptRead = RecipientTable::getList([
        'filter' => ['=MESSAGE_ID' => $live->messageId, '=USER_ID' => $receiver],
        'select' => ['IS_READ'],
    ])->fetchAll();
    $readFlag = $keptRead[0]['IS_READ'] ?? 'N';
    $check(
        'retry no dupes',
        $liveStatus === MessageTable::STATUS_SENT
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $live->messageId]) === 3
        && count($keptRead) === 1
        && ($readFlag === 'Y' || $readFlag === true || $readFlag === 1 || $readFlag === '1')
    );

    $race = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second, $third]),
        body: '<p>race</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    Dispatcher::$afterInsert = static function (int $messageId) use ($connection, $helper, $messages): void {
        $connection->queryExecute(
            'UPDATE ' . $messages
            . ' SET ' . $helper->quote('STATUS') . " = '" . MessageTable::STATUS_CANCELLED . "'"
            . ', ' . $helper->quote('LOCK_TOKEN') . ' = NULL'
            . ', ' . $helper->quote('LOCKED_UNTIL') . ' = NULL'
            . ' WHERE ' . $helper->quote('ID') . ' = ' . $messageId
        );
    };
    try {
        Dispatcher::process($race->messageId, 1, null, 1);
    } finally {
        Dispatcher::$afterInsert = null;
    }
    $raceRow = NotificationService::message($race->messageId);
    $check(
        'race keeps batch',
        is_array($raceRow)
        && $raceRow['status'] === MessageTable::STATUS_CANCELLED
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $race->messageId]) === 1
    );
    Dispatcher::process($race->messageId, 0, 5, 1);
    $check('race stops', (int) RecipientTable::getCount(['=MESSAGE_ID' => $race->messageId]) === 1);

    $broken = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first]),
        body: '<p>broken</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    $connection->queryExecute(
        'UPDATE ' . $messages
        . ' SET ' . $helper->quote('AUDIENCE_USERS') . " = 'not json'"
        . ' WHERE ' . $helper->quote('ID') . ' = ' . $broken->messageId
    );
    $tries = DispatchSettings::attempts();
    for ($i = 0; $i < $tries; $i++) {
        Dispatcher::process($broken->messageId);
    }
    $brokenRow = NotificationService::message($broken->messageId);
    $check(
        'dispatch failed',
        is_array($brokenRow)
        && $brokenRow['status'] === MessageTable::STATUS_FAILED
        && (string) $brokenRow['error'] !== ''
    );
    $check('retry failed', NotificationService::retry($broken->messageId) === true);
    $brokenRow = NotificationService::message($broken->messageId);
    $check(
        'retry resets',
        is_array($brokenRow)
        && $brokenRow['status'] === MessageTable::STATUS_QUEUED
        && (int) $brokenRow['attempts'] === 0
    );
    $check('retry sent', NotificationService::retry($sent->messageId) === false);
    NotificationService::delete($broken->messageId);

    $dropping = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$first, $second]),
        body: '<p>drop</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    Dispatcher::process($dropping->messageId, 1, null, 1);
    NotificationService::delete($dropping->messageId);
    Dispatcher::process($dropping->messageId);
    $check(
        'delete sending',
        NotificationService::message($dropping->messageId) === null
        && (int) RecipientTable::getCount(['=MESSAGE_ID' => $dropping->messageId]) === 0
    );

    $check('dispatch agent', DispatchAgent::run() === '\\Belveb\\Notify\\DispatchAgent::run();');

    $old = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$third]),
        body: '<p>old</p>',
        notifyAuthor: true,
    ));
    $busy = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$third]),
        body: '<p>busy</p>',
        notifyAuthor: true,
        dispatch: Draft::DISPATCH_QUEUE,
    ));
    $oldAt = new DateTime();
    $oldAt->add('-400 days');
    MessageTable::update($busy->messageId, [
        'STATUS' => MessageTable::STATUS_SENDING,
        'CREATED_AT' => $oldAt,
    ]);
    MessageTable::update($old->messageId, ['CREATED_AT' => $oldAt]);
    $agent = CleanupAgent::run();
    $gone = NotificationService::message($old->messageId);
    $check('agent string', $agent === '\\Belveb\\Notify\\CleanupAgent::run();');
    $check('agent deletes old', $gone === null);
    $check('agent keeps sending', NotificationService::message($busy->messageId) !== null);
    $fresh = NotificationService::message($sent->messageId);
    $check('agent keeps fresh', is_array($fresh));

    NotificationService::delete($sent->messageId);
    $check('delete', NotificationService::message($sent->messageId) === null);

    $hasInactive = is_array($inactive);
    $bookingId = 900000001;
    $inviteBase = [
        'ID' => $bookingId,
        'DATE' => '2026-11-20',
        'TIME_FROM' => '14:00',
        'TIME_TO' => '15:00',
        'TITLE' => 'Selftest invite',
        'ROOM_NAME' => 'Минск',
        'ORGANIZER_ID' => $first,
        'PARTICIPANT_IDS' => [$second, $third],
        'PEOPLE_TOTAL' => 3,
        'REPEAT' => 'none',
        'CREATED_BY' => $first,
    ];
    $recipientUserIds = static function (int $messageId): array {
        $ids = [];
        $rows = RecipientTable::getList([
            'filter' => ['=MESSAGE_ID' => $messageId],
            'select' => ['USER_ID'],
        ]);
        while ($row = $rows->fetch()) {
            $ids[] = (int) $row['USER_ID'];
        }
        sort($ids);

        return $ids;
    };

    $messagesBeforeInvite = (int) MessageTable::getCount();
    $recipientsBeforeInvite = (int) RecipientTable::getCount();
    $invite = BookingNotifier::invite($inviteBase);
    $inviteRow = $invite !== null ? NotificationService::message($invite->messageId) : null;
    $expectedRecipients = [$second, $third];
    sort($expectedRecipients);
    $check(
        'invite send',
        $invite !== null
        && $invite->duplicate === false
        && $invite->recipients === 2
        && is_array($inviteRow)
        && $inviteRow['type'] === 'meeting'
        && $inviteRow['title'] === 'Selftest invite'
        && $inviteRow['authorId'] === $first
        && $inviteRow['sourceType'] === 'booking'
        && $inviteRow['sourceId'] === (string) $bookingId
        && $inviteRow['dedupKey'] === 'booking:' . $bookingId . ':created'
        && $inviteRow['payload'] === [
            'bookingId' => $bookingId,
            'roomName' => 'Минск',
            'date' => '2026-11-20',
            'timeFrom' => '14:00',
            'timeTo' => '15:00',
            'participantsTotal' => 3,
            'kind' => 'invite',
        ]
        && $recipientUserIds($invite->messageId) === $expectedRecipients
        && (int) MessageTable::getCount() === $messagesBeforeInvite + 1
    );

    $inviteDup = BookingNotifier::invite($inviteBase);
    $check(
        'invite duplicate',
        $invite !== null
        && $inviteDup !== null
        && $inviteDup->duplicate === true
        && $inviteDup->messageId === $invite->messageId
        && (int) MessageTable::getCount() === $messagesBeforeInvite + 1
        && (int) RecipientTable::getCount() === $recipientsBeforeInvite + 2
    );

    $inviteDupIds = BookingNotifier::invite(array_merge($inviteBase, [
        'ID' => 900000002,
        'PARTICIPANT_IDS' => [$second, $second, $first, $third],
    ]));
    $check(
        'invite strips organizer and dupes',
        $inviteDupIds !== null
        && $inviteDupIds->duplicate === false
        && $recipientUserIds($inviteDupIds->messageId) === $expectedRecipients
    );

    if ($hasInactive) {
        $inviteInactive = BookingNotifier::invite(array_merge($inviteBase, [
            'ID' => 900000003,
            'PARTICIPANT_IDS' => [$second, $badId, $third],
        ]));
        $check(
            'invite skips inactive',
            $inviteInactive !== null
            && $inviteInactive->duplicate === false
            && $recipientUserIds($inviteInactive->messageId) === $expectedRecipients
        );
    } else {
        echo 'SKIP invite skips inactive (no inactive user)' . PHP_EOL;
    }

    $solo = BookingNotifier::invite(array_merge($inviteBase, [
        'ID' => 900000004,
        'PARTICIPANT_IDS' => [],
        'PEOPLE_TOTAL' => 1,
    ]));
    $check(
        'invite organizer only',
        $solo === null
        && (int) MessageTable::getCount(['=DEDUP_KEY' => 'booking:900000004:created']) === 0
    );

    $badRange = array_merge($inviteBase, [
        'ID' => 900000005,
        'TIME_TO' => '14:00',
    ]);
    $inviteThrew = false;
    try {
        BookingNotifier::invite($badRange);
    } catch (\Throwable) {
        $inviteThrew = true;
    }
    $onCreatedThrew = false;
    try {
        BookingNotifier::onCreated(new Event('', 'OnBelvebBookingCreated', $badRange));
    } catch (\Throwable) {
        $onCreatedThrew = true;
    }
    $check('invite bad range throws', $inviteThrew);
    $check('onCreated swallows', !$onCreatedThrew);

    $inviteView = null;
    if ($invite !== null) {
        $page = NotificationService::page($second, 0, 50);
        foreach ($page->items as $item) {
            if ((int) $item['id'] === $invite->messageId) {
                $inviteView = $item['view'] ?? null;
                break;
            }
        }
    }
    $check(
        'invite view',
        is_array($inviteView)
        && ($inviteView['title'] ?? null) === 'Selftest invite'
        && ($inviteView['room'] ?? null) === 'Минск'
        && ($inviteView['time'] ?? null) === '14:00–15:00'
        && (int) ($inviteView['othersCount'] ?? -1) === 2
        && (int) (($inviteView['author']['id'] ?? 0)) === $first
    );

    $addCongrat = static function (int $fromId, int $toId, string $message, string $sticker, string $day) {
        $result = CongratTable::add([
            'UF_FROM_USER' => $fromId,
            'UF_TO_USER' => $toId,
            'UF_CELEBRATED' => new Date($day, 'Y-m-d'),
            'UF_MESSAGE' => $message,
            'UF_STICKER' => $sticker,
            'UF_PRESET' => '',
            'UF_CREATED' => new DateTime(),
            'UF_NOTIFY_STATUS' => 'pending',
        ]);

        return (int) $result->getId();
    };
    $congratByDedup = static function (int $congratId): ?array {
        $row = MessageTable::getList([
            'filter' => ['=DEDUP_KEY' => 'birthday_congrat:' . $congratId],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $row : null;
    };
    $sticker = 'gift';
    $stickerSrc = Stickers::src($sticker);
    $congratId = $addCongrat($first, $second, 'С днём рождения', $sticker, '1990-01-01');
    $messagesBeforeBirthday = (int) MessageTable::getCount();
    $birthdayStatus = BirthdayNotifier::notify([
        'ID' => $congratId,
        'FROM_USER_ID' => $first,
        'TO_USER_ID' => $second,
        'MESSAGE' => 'С днём рождения',
        'STICKER' => $sticker,
        'STICKER_SRC' => $stickerSrc,
    ]);
    $birthdayRow = $congratByDedup($congratId);
    $congratRow = CongratTable::getList([
        'filter' => ['=ID' => $congratId],
        'limit' => 1,
    ])->fetch();
    $check(
        'birthday send',
        $birthdayStatus === 'sent'
        && is_array($birthdayRow)
        && $birthdayRow['TYPE'] === 'birthday'
        && (int) $birthdayRow['AUTHOR_ID'] === $first
        && (string) $birthdayRow['BODY'] === 'С днём рождения'
        && (string) $birthdayRow['DEDUP_KEY'] === 'birthday_congrat:' . $congratId
        && is_array($birthdayRow['PAYLOAD'])
        && (int) ($birthdayRow['PAYLOAD']['congratId'] ?? 0) === $congratId
        && (string) ($birthdayRow['PAYLOAD']['sticker'] ?? '') === $sticker
        && (string) ($birthdayRow['PAYLOAD']['stickerSrc'] ?? '') === $stickerSrc
        && $recipientUserIds((int) $birthdayRow['ID']) === [$second]
        && is_array($congratRow)
        && (string) $congratRow['UF_NOTIFY_STATUS'] === 'sent'
        && $congratRow['UF_NOTIFIED_AT'] instanceof DateTime
        && (int) MessageTable::getCount() === $messagesBeforeBirthday + 1
    );

    $birthdayDup = BirthdayNotifier::notify([
        'ID' => $congratId,
        'FROM_USER_ID' => $first,
        'TO_USER_ID' => $second,
        'MESSAGE' => 'С днём рождения',
        'STICKER' => $sticker,
        'STICKER_SRC' => $stickerSrc,
    ]);
    $check(
        'birthday duplicate',
        $birthdayDup === 'sent'
        && (int) MessageTable::getCount() === $messagesBeforeBirthday + 1
        && (int) MessageTable::getCount(['=DEDUP_KEY' => 'birthday_congrat:' . $congratId]) === 1
    );

    $stickerOnlyId = $addCongrat($first, $second, '', 'cake', '1990-01-02');
    $stickerOnlyStatus = BirthdayNotifier::notify([
        'ID' => $stickerOnlyId,
        'FROM_USER_ID' => $first,
        'TO_USER_ID' => $second,
        'MESSAGE' => '',
        'STICKER' => 'cake',
        'STICKER_SRC' => Stickers::src('cake'),
    ]);
    $stickerOnlyRow = $congratByDedup($stickerOnlyId);
    $check(
        'birthday default body',
        $stickerOnlyStatus === 'sent'
        && is_array($stickerOnlyRow)
        && (string) $stickerOnlyRow['BODY'] === 'Поздравляю с днём рождения!'
    );

    if ($hasInactive) {
        $inactiveCongratId = $addCongrat($first, $badId, 'skip', $sticker, '1990-01-03');
        $skipped = BirthdayNotifier::notify([
            'ID' => $inactiveCongratId,
            'FROM_USER_ID' => $first,
            'TO_USER_ID' => $badId,
            'MESSAGE' => 'skip',
            'STICKER' => $sticker,
            'STICKER_SRC' => $stickerSrc,
        ]);
        $skippedRow = CongratTable::getList([
            'filter' => ['=ID' => $inactiveCongratId],
            'limit' => 1,
        ])->fetch();
        $check(
            'birthday skips inactive',
            $skipped === 'skipped'
            && is_array($skippedRow)
            && (string) $skippedRow['UF_NOTIFY_STATUS'] === 'skipped'
            && $congratByDedup($inactiveCongratId) === null
        );
    } else {
        echo 'SKIP birthday skips inactive (no inactive user)' . PHP_EOL;
    }

    $selfStatus = BirthdayNotifier::notify([
        'ID' => 900000006,
        'FROM_USER_ID' => $first,
        'TO_USER_ID' => $first,
        'MESSAGE' => 'self',
        'STICKER' => $sticker,
        'STICKER_SRC' => $stickerSrc,
    ]);
    $selfThrew = false;
    try {
        BirthdayNotifier::onCongratulated(new Event('', 'OnBelvebBirthdayCongratulated', [
            'ID' => 900000006,
            'FROM_USER_ID' => $first,
            'TO_USER_ID' => $first,
            'MESSAGE' => 'self',
            'STICKER' => $sticker,
            'STICKER_SRC' => $stickerSrc,
        ]));
    } catch (\Throwable) {
        $selfThrew = true;
    }
    $check(
        'birthday self failed',
        $selfStatus === 'failed'
        && !$selfThrew
        && (int) MessageTable::getCount(['=DEDUP_KEY' => 'birthday_congrat:900000006']) === 0
    );

    $handlerClass = static function (array $handler): string {
        if (isset($handler['TO_CLASS']) && is_string($handler['TO_CLASS'])) {
            return $handler['TO_CLASS'];
        }
        $callback = $handler['CALLBACK'] ?? null;
        if (is_array($callback) && isset($callback[0]) && is_string($callback[0])) {
            return $callback[0];
        }

        return '';
    };
    $notifyHandlerCount = static function (string $module, string $event) use ($handlerClass): int {
        $n = 0;
        foreach (EventManager::getInstance()->findEventHandlers($module, $event) as $handler) {
            if (str_starts_with($handlerClass($handler), 'Belveb\\Notify\\')) {
                $n++;
            }
        }

        return $n;
    };
    $check('no notify on iblock add', $notifyHandlerCount('iblock', 'OnAfterIBlockElementAdd') === 0);
    $check('booking created handler', $notifyHandlerCount('', 'OnBelvebBookingCreated') === 1);
    $check('birthday congrat handler', $notifyHandlerCount('', 'OnBelvebBirthdayCongratulated') === 1);
} catch (\Throwable $exception) {
    $check('storage checks threw ' . $exception::class . ' ' . $exception->getMessage(), false);
} finally {
    $connection->rollbackTransaction();
    $forgetUserOptionCache($second);
}

$check(
    'table unchanged',
    (int) MessageTable::getCount() === $beforeMessages
    && (int) RecipientTable::getCount() === $beforeRecipients
);
$check('congrat table unchanged', (int) CongratTable::getCount() === $beforeCongrats);

exit($failed ? 1 : 0);
