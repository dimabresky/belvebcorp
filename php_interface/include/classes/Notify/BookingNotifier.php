<?php

namespace Belveb\Notify;

use Belveb\People\Employees;
use Bitrix\Main\Event;
use Bitrix\Main\UserTable;

final class BookingNotifier
{
    public static function onCreated(Event $event): void
    {
        try {
            self::invite($event->getParameters());
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }
    }

    /**
     * @param array<string, mixed> $booking
     */
    public static function invite(array $booking): ?SendResult
    {
        $id = (int) ($booking['ID'] ?? 0);
        $organizerId = (int) ($booking['ORGANIZER_ID'] ?? 0);
        $date = trim((string) ($booking['DATE'] ?? ''));
        $timeFrom = trim((string) ($booking['TIME_FROM'] ?? ''));
        $timeTo = trim((string) ($booking['TIME_TO'] ?? ''));
        if ($id < 1 || $organizerId < 1 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new \InvalidArgumentException('booking');
        }
        if (
            preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $timeFrom) !== 1
            || preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $timeTo) !== 1
            || $timeTo <= $timeFrom
        ) {
            throw new \InvalidArgumentException('booking');
        }

        $wanted = [];
        foreach ((array) ($booking['PARTICIPANT_IDS'] ?? []) as $value) {
            $participantId = (int) $value;
            if ($participantId > 0 && $participantId !== $organizerId) {
                $wanted[$participantId] = $participantId;
            }
        }
        $ids = array_values($wanted);
        if ($ids === []) {
            return null;
        }

        $active = [];
        $rows = UserTable::getList([
            'filter' => array_merge(Employees::baseFilter(), ['@ID' => $ids]),
            'select' => ['ID'],
            'data_doubling' => false,
        ]);
        while ($row = $rows->fetch()) {
            $active[] = (int) $row['ID'];
        }
        if ($active === []) {
            return null;
        }

        $createdBy = (int) ($booking['CREATED_BY'] ?? 0);

        return NotificationService::send(new Draft(
            type: 'meeting',
            audience: Audience::users($active),
            title: (string) ($booking['TITLE'] ?? ''),
            payload: [
                'bookingId' => $id,
                'roomName' => (string) ($booking['ROOM_NAME'] ?? ''),
                'date' => $date,
                'timeFrom' => $timeFrom,
                'timeTo' => $timeTo,
                'participantsTotal' => (int) ($booking['PEOPLE_TOTAL'] ?? 0),
                'kind' => 'invite',
            ],
            authorId: $organizerId,
            createdBy: $createdBy > 0 ? $createdBy : null,
            sourceType: 'booking',
            sourceId: (string) $id,
            dedupKey: 'booking:' . $id . ':created',
            notifyAuthor: false,
            dispatch: count($active) > Dispatcher::NOW_MAX ? Draft::DISPATCH_AUTO : Draft::DISPATCH_NOW,
        ));
    }
}
