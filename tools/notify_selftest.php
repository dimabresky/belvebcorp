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

use Belveb\Notify\Access;
use Belveb\Notify\Audience;
use Belveb\Notify\CleanupAgent;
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
    $check('send once', $sent->messageId > 0 && $sent->recipients === 2 && $sent->duplicate === false);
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
    $check('employees_bosses unique', $group->recipients === $staffCount && $group->recipients > 0);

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

    $old = NotificationService::send(new Draft(
        type: 'urgent',
        audience: Audience::users([$third]),
        body: '<p>old</p>',
        notifyAuthor: true,
    ));
    $oldAt = new DateTime();
    $oldAt->add('-400 days');
    MessageTable::update($old->messageId, ['CREATED_AT' => $oldAt]);
    $agent = CleanupAgent::run();
    $gone = NotificationService::message($old->messageId);
    $check('agent string', $agent === '\\Belveb\\Notify\\CleanupAgent::run();');
    $check('agent deletes old', $gone === null);
    $fresh = NotificationService::message($sent->messageId);
    $check('agent keeps fresh', is_array($fresh));

    NotificationService::delete($sent->messageId);
    $check('delete', NotificationService::message($sent->messageId) === null);
} catch (\Throwable $exception) {
    $check('storage checks threw ' . $exception::class . ' ' . $exception->getMessage(), false);
} finally {
    $connection->rollbackTransaction();
}

$check(
    'table unchanged',
    (int) MessageTable::getCount() === $beforeMessages
    && (int) RecipientTable::getCount() === $beforeRecipients
);

exit($failed ? 1 : 0);
