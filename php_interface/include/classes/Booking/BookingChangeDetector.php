<?php

namespace Belveb\Booking;

/**
 * Pure diff helpers for booking notification snapshots.
 *
 * @phpstan-type NotifySnapshot array{
 *   id: int,
 *   title: string,
 *   description: string,
 *   date: string,
 *   timeFrom: string,
 *   timeTo: string,
 *   roomId: int,
 *   roomName: string,
 *   organizerId: int,
 *   participantIds: list<int>,
 *   peopleTotal: int,
 *   status: string,
 * }
 */
final class BookingChangeDetector
{
    /** @var array<string, string> */
    private const CHANGE_LABELS = [
        'title' => 'название',
        'description' => 'описание',
        'date' => 'дата',
        'time' => 'время',
        'room' => 'переговорная',
    ];

    /**
     * @param NotifySnapshot $before
     * @param NotifySnapshot $after
     * @return array{
     *   becameCancelled: bool,
     *   becameCompleted: bool,
     *   newParticipantIds: list<int>,
     *   changeFields: list<string>,
     *   changeSummary: string,
     * }
     */
    public static function diff(array $before, array $after): array
    {
        $becameCancelled = $before['status'] === 'booked' && $after['status'] === 'cancelled';
        $becameCompleted = $before['status'] === 'booked' && $after['status'] === 'completed';

        $beforeParticipants = self::participantSet($before);
        $afterParticipants = self::participantSet($after);
        $organizerId = (int) $after['organizerId'];
        $newParticipantIds = [];
        foreach ($afterParticipants as $participantId) {
            if ($participantId === $organizerId) {
                continue;
            }
            if (!isset($beforeParticipants[$participantId])) {
                $newParticipantIds[] = $participantId;
            }
        }
        sort($newParticipantIds);

        $changeFields = [];
        if ($before['title'] !== $after['title']) {
            $changeFields[] = 'title';
        }
        if ($before['description'] !== $after['description']) {
            $changeFields[] = 'description';
        }
        if ($before['date'] !== $after['date']) {
            $changeFields[] = 'date';
        }
        if ($before['timeFrom'] !== $after['timeFrom'] || $before['timeTo'] !== $after['timeTo']) {
            $changeFields[] = 'time';
        }
        if ($before['roomId'] !== $after['roomId']) {
            $changeFields[] = 'room';
        }

        return [
            'becameCancelled' => $becameCancelled,
            'becameCompleted' => $becameCompleted,
            'newParticipantIds' => $newParticipantIds,
            'changeFields' => $changeFields,
            'changeSummary' => self::changeSummary($changeFields),
        ];
    }

    /**
     * @param list<string> $fields
     */
    public static function changeSummary(array $fields): string
    {
        if ($fields === []) {
            return '';
        }
        $labels = [];
        foreach ($fields as $field) {
            $label = self::CHANGE_LABELS[$field] ?? null;
            if ($label !== null) {
                $labels[] = $label;
            }
        }
        if ($labels === []) {
            return '';
        }

        return 'Изменены: ' . implode(', ', $labels);
    }

    /**
     * @param NotifySnapshot $snapshot
     * @return array<int, int>
     */
    private static function participantSet(array $snapshot): array
    {
        $set = [];
        foreach ($snapshot['participantIds'] as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $set[$id] = $id;
            }
        }
        $organizerId = (int) $snapshot['organizerId'];
        if ($organizerId > 0) {
            $set[$organizerId] = $organizerId;
        }

        return $set;
    }
}