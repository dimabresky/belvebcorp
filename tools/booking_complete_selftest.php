<?php

// Access: CLI only. Creates E2E-TEST-* bookings, runs CompleteAgent, cleans up in finally.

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

use Belveb\Booking\CompleteAgent;
use Belveb\BookingInstaller;
use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

$marker = 'E2E-TEST-BOOKING-COMPLETE-' . date('YmdHis');
$createdIds = [];
$dataClass = null;
$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

try {
    if (!Loader::includeModule('iblock') || !defined('BELVEB_BOOKINGS_IBLOCK_ID') || (int) BELVEB_BOOKINGS_IBLOCK_ID < 1) {
        throw new RuntimeException('Booking iblock is not configured');
    }

    $install = (new BookingInstaller())->install();
    $check('installer idempotent', is_array($install['created']));
    $secondInstall = (new BookingInstaller())->install();
    $check('installer stable interval', $secondInstall['created'] === []);
    $agent = \CAgent::GetList([], ['NAME' => CompleteAgent::getCall()])->Fetch();
    $check('agent registered', is_array($agent));
    $check('agent interval', is_array($agent) && (int) $agent['AGENT_INTERVAL'] === CompleteAgent::getInterval());

    $iblockId = (int) BELVEB_BOOKINGS_IBLOCK_ID;
    $dataClass = Iblock::wakeUp($iblockId)->getEntityDataClass();
    if (!is_string($dataClass) || $dataClass === '') {
        throw new RuntimeException('Booking entity is unavailable');
    }

    $enums = [];
    $rows = PropertyEnumerationTable::getList([
        'select' => ['ID', 'XML_ID', 'CODE' => 'PROPERTY.CODE'],
        'filter' => ['=PROPERTY.IBLOCK_ID' => $iblockId],
    ])->fetchAll();
    foreach ($rows as $row) {
        $enums[(string) $row['CODE']][(string) $row['XML_ID']] = (int) $row['ID'];
    }
    $statusBooked = $enums['STATUS']['booked'] ?? 0;
    $statusCompleted = $enums['STATUS']['completed'] ?? 0;
    $statusCancelled = $enums['STATUS']['cancelled'] ?? 0;
    $repeatNone = $enums['REPEAT']['none'] ?? 0;
    if ($statusBooked < 1 || $statusCompleted < 1 || $statusCancelled < 1 || $repeatNone < 1) {
        throw new RuntimeException('Booking enums are not installed');
    }

    $user = UserTable::getList([
        'filter' => ['=ACTIVE' => 'Y'],
        'select' => ['ID'],
        'order' => ['ID' => 'ASC'],
        'limit' => 1,
    ])->fetch();
    $userId = (int) ($user['ID'] ?? 0);
    if ($userId < 1) {
        throw new RuntimeException('No active user for test booking');
    }

    $roomId = 0;
    if (defined('BELVEB_BOOKING_ROOMS_IBLOCK_ID') && (int) BELVEB_BOOKING_ROOMS_IBLOCK_ID > 0) {
        $roomClass = Iblock::wakeUp((int) BELVEB_BOOKING_ROOMS_IBLOCK_ID)->getEntityDataClass();
        if (is_string($roomClass) && $roomClass !== '') {
            $room = $roomClass::getList([
                'filter' => ['=ACTIVE' => 'Y'],
                'select' => ['ID'],
                'order' => ['ID' => 'ASC'],
                'limit' => 1,
            ])->fetch();
            $roomId = (int) ($room['ID'] ?? 0);
        }
    }
    if ($roomId < 1) {
        throw new RuntimeException('No active booking room');
    }

    $now = new DateTime();
    $yesterday = clone $now;
    $yesterday->add('-1 day');
    $tomorrow = clone $now;
    $tomorrow->add('1 day');

    $make = static function (
        string $suffix,
        DateTime $day,
        string $from,
        string $to,
        int $statusId,
    ) use (
        $dataClass,
        $marker,
        $userId,
        $roomId,
        $repeatNone,
        &$createdIds,
    ): int {
        $object = $dataClass::createObject();
        $object->set('ACTIVE', 'Y');
        $object->set('NAME', $marker . '-' . $suffix);
        $object->set('ROOM', $roomId);
        $object->set('ORGANIZER', (string) $userId);
        $object->set('DATE_FROM', DateTime::createFromPhp(
            \DateTime::createFromFormat('!d.m.Y H:i', $day->format('d.m.Y') . ' ' . $from)
        )->toString());
        $object->set('DATE_TO', DateTime::createFromPhp(
            \DateTime::createFromFormat('!d.m.Y H:i', $day->format('d.m.Y') . ' ' . $to)
        )->toString());
        $object->set('STATUS', $statusId);
        $object->set('REPEAT', $repeatNone);
        $object->set('REPEAT_FROM', Date::createFromPhp(
            \DateTime::createFromFormat('!d.m.Y', $day->format('d.m.Y'))
        )->toString());
        $result = $object->save();
        if (!$result->isSuccess()) {
            throw new RuntimeException(implode(', ', $result->getErrorMessages()));
        }
        $id = (int) $object->getId();
        $createdIds[] = $id;

        return $id;
    };

    $pastBookedId = $make('past-booked', $yesterday, '10:00', '11:00', $statusBooked);
    $pastCancelledId = $make('past-cancelled', $yesterday, '12:00', '13:00', $statusCancelled);
    $futureBookedId = $make('future-booked', $tomorrow, '10:00', '11:00', $statusBooked);

    CompleteAgent::run();

    $fetchStatusId = static function (int $id) use ($dataClass): int {
        $object = $dataClass::getByPrimary($id, ['select' => ['ID', 'STATUS']])->fetchObject();
        if ($object === null) {
            return 0;
        }
        $value = $object->get('STATUS');
        if (is_object($value) && method_exists($value, 'getValue')) {
            return (int) $value->getValue();
        }

        return (int) $value;
    };

    $check('past booked completed', $fetchStatusId($pastBookedId) === $statusCompleted);
    $check('past cancelled untouched', $fetchStatusId($pastCancelledId) === $statusCancelled);
    $check('future booked untouched', $fetchStatusId($futureBookedId) === $statusBooked);
} catch (Throwable $exception) {
    $failed = true;
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
} finally {
    if ($createdIds !== [] && isset($dataClass)) {
        foreach ($createdIds as $id) {
            try {
                $dataClass::delete($id);
            } catch (Throwable) {
                // best-effort cleanup
            }
        }
    }
}

exit($failed ? 1 : 0);