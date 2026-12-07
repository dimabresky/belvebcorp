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

        return self::sendInvite(
            $id,
            $organizerId,
            (string) ($booking['TITLE'] ?? ''),
            (string) ($booking['ROOM_NAME'] ?? ''),
            $date,
            $timeFrom,
            $timeTo,
            (int) ($booking['PEOPLE_TOTAL'] ?? 0),
            array_values($wanted),
            (int) ($booking['CREATED_BY'] ?? 0),
            'booking:' . $id . ':created',
        );
    }

    /**
     * Invite users added during an edit (per-user dedup).
     *
     * @param array<string, mixed> $snapshot
     * @param list<int> $participantIds
     */
    public static function inviteAdded(array $snapshot, array $participantIds, int $actorId): void
    {
        $booking = self::bookingFromSnapshot($snapshot);
        $organizerId = (int) $booking['organizerId'];
        $ids = [];
        foreach ($participantIds as $participantId) {
            $participantId = (int) $participantId;
            if ($participantId > 0 && $participantId !== $organizerId) {
                $ids[] = $participantId;
            }
        }
        if ($ids === []) {
            return;
        }

        $active = self::activeUserIds($ids);
        if ($active === []) {
            return;
        }

        foreach ($active as $userId) {
            self::sendInvite(
                $booking['id'],
                $organizerId,
                $booking['title'],
                $booking['roomName'],
                $booking['date'],
                $booking['timeFrom'],
                $booking['timeTo'],
                $booking['peopleTotal'],
                [$userId],
                $actorId > 0 ? $actorId : null,
                'booking:' . $booking['id'] . ':invite:' . $userId,
            );
        }
    }

    /**
     * @param array<string, mixed> $snapshot
     * @param list<int> $recipientIds
     * @param list<string> $changeFields
     */
    public static function notifyChanged(
        array $snapshot,
        array $recipientIds,
        array $changeFields,
        string $changeSummary,
        int $actorId,
    ): ?SendResult {
        if ($changeFields === [] || $changeSummary === '') {
            return null;
        }

        $booking = self::bookingFromSnapshot($snapshot);
        $active = self::activeUserIds($recipientIds);
        if ($active === []) {
            return null;
        }

        $scheduleOnly = $changeFields !== []
            && array_diff($changeFields, ['date', 'time', 'room']) === [];
        $kind = $scheduleOnly ? 'moved' : 'changed';

        return NotificationService::send(new Draft(
            type: 'meeting',
            audience: Audience::users($active),
            title: $booking['title'],
            payload: [
                'bookingId' => $booking['id'],
                'roomName' => $booking['roomName'],
                'date' => $booking['date'],
                'timeFrom' => $booking['timeFrom'],
                'timeTo' => $booking['timeTo'],
                'participantsTotal' => $booking['peopleTotal'],
                'kind' => $kind,
                'changes' => $changeFields,
                'changeSummary' => $changeSummary,
            ],
            authorId: self::noticeAuthorId($booking['organizerId'], $actorId),
            createdBy: $actorId > 0 ? $actorId : null,
            sourceType: 'booking',
            sourceId: (string) $booking['id'],
            dedupKey: null,
            notifyAuthor: false,
            dispatch: count($active) > Dispatcher::NOW_MAX ? Draft::DISPATCH_AUTO : Draft::DISPATCH_NOW,
        ));
    }

    /**
     * @param array<string, mixed> $snapshot
     * @param list<int> $recipientIds
     */
    public static function notifyCancelled(array $snapshot, array $recipientIds, int $actorId): ?SendResult
    {
        $booking = self::bookingFromSnapshot($snapshot);
        $active = self::activeUserIds($recipientIds);
        if ($active === []) {
            return null;
        }

        return NotificationService::send(new Draft(
            type: 'meeting',
            audience: Audience::users($active),
            title: $booking['title'],
            payload: [
                'bookingId' => $booking['id'],
                'roomName' => $booking['roomName'],
                'date' => $booking['date'],
                'timeFrom' => $booking['timeFrom'],
                'timeTo' => $booking['timeTo'],
                'participantsTotal' => $booking['peopleTotal'],
                'kind' => 'cancelled',
            ],
            authorId: self::noticeAuthorId($booking['organizerId'], $actorId),
            createdBy: $actorId > 0 ? $actorId : null,
            sourceType: 'booking',
            sourceId: (string) $booking['id'],
            dedupKey: null,
            notifyAuthor: false,
            dispatch: count($active) > Dispatcher::NOW_MAX ? Draft::DISPATCH_AUTO : Draft::DISPATCH_NOW,
        ));
    }

    private static function noticeAuthorId(int $organizerId, int $actorId): int
    {
        return $actorId > 0 ? $actorId : $organizerId;
    }

    /**
     * @param list<int> $ids
     */
    private static function activeUserIds(array $ids): array
    {
        $wanted = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $wanted[$id] = $id;
            }
        }
        $ids = array_values($wanted);
        if ($ids === []) {
            return [];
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

        return $active;
    }

    /**
     * @param list<int> $participantIds
     */
    private static function sendInvite(
        int $id,
        int $organizerId,
        string $title,
        string $roomName,
        string $date,
        string $timeFrom,
        string $timeTo,
        int $peopleTotal,
        array $participantIds,
        ?int $createdBy,
        string $dedupKey,
    ): ?SendResult {
        $active = self::activeUserIds($participantIds);
        if ($active === []) {
            return null;
        }

        return NotificationService::send(new Draft(
            type: 'meeting',
            audience: Audience::users($active),
            title: $title,
            payload: [
                'bookingId' => $id,
                'roomName' => $roomName,
                'date' => $date,
                'timeFrom' => $timeFrom,
                'timeTo' => $timeTo,
                'participantsTotal' => $peopleTotal,
                'kind' => 'invite',
            ],
            authorId: $organizerId,
            createdBy: $createdBy !== null && $createdBy > 0 ? $createdBy : null,
            sourceType: 'booking',
            sourceId: (string) $id,
            dedupKey: $dedupKey,
            notifyAuthor: false,
            dispatch: count($active) > Dispatcher::NOW_MAX ? Draft::DISPATCH_AUTO : Draft::DISPATCH_NOW,
        ));
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array{
     *   id: int,
     *   title: string,
     *   roomName: string,
     *   date: string,
     *   timeFrom: string,
     *   timeTo: string,
     *   peopleTotal: int,
     *   organizerId: int,
     * }
     */
    private static function bookingFromSnapshot(array $snapshot): array
    {
        $id = (int) ($snapshot['id'] ?? $snapshot['ID'] ?? 0);
        $organizerId = (int) ($snapshot['organizerId'] ?? $snapshot['ORGANIZER_ID'] ?? 0);
        $date = trim((string) ($snapshot['date'] ?? $snapshot['DATE'] ?? ''));
        $timeFrom = trim((string) ($snapshot['timeFrom'] ?? $snapshot['TIME_FROM'] ?? ''));
        $timeTo = trim((string) ($snapshot['timeTo'] ?? $snapshot['TIME_TO'] ?? ''));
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

        return [
            'id' => $id,
            'title' => (string) ($snapshot['title'] ?? $snapshot['TITLE'] ?? ''),
            'roomName' => (string) ($snapshot['roomName'] ?? $snapshot['ROOM_NAME'] ?? ''),
            'date' => $date,
            'timeFrom' => $timeFrom,
            'timeTo' => $timeTo,
            'peopleTotal' => (int) ($snapshot['peopleTotal'] ?? $snapshot['PEOPLE_TOTAL'] ?? 0),
            'organizerId' => $organizerId,
        ];
    }
}