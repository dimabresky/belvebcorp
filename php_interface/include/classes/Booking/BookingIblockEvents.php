<?php

namespace Belveb\Booking;

use Belveb\Notify\BookingNotifier;
use Bitrix\Main\Engine\CurrentUser;

/**
 * Booking iblock saves from the admin UI and ORM (public UI) — notifications on update/delete.
 * {@see BookingService} suppresses handlers for automatic booked→completed updates.
 */
final class BookingIblockEvents
{
    private static int $suppress = 0;

    /** @var array<int, array<string, mixed>> */
    private static array $before = [];

    public static function suppress(): void
    {
        self::$suppress++;
    }

    public static function resume(): void
    {
        if (self::$suppress > 0) {
            self::$suppress--;
        }
    }

    /**
     * @param callable(): mixed $action
     * @return mixed
     */
    public static function withoutNotifications(callable $action): mixed
    {
        self::suppress();
        try {
            return $action();
        } finally {
            self::resume();
        }
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUpdate(array &$fields): void
    {
        if (self::$suppress > 0 || !self::isBookingsIblock($fields)) {
            return;
        }
        $id = (int) ($fields['ID'] ?? 0);
        if ($id < 1) {
            return;
        }
        $snapshot = BookingService::notificationSnapshot($id);
        if ($snapshot !== null) {
            self::$before[$id] = $snapshot;
        }
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterUpdate(array &$fields): void
    {
        if (self::$suppress > 0 || !self::isBookingsIblock($fields)) {
            return;
        }
        $id = (int) ($fields['ID'] ?? 0);
        if ($id < 1 || !array_key_exists($id, self::$before)) {
            return;
        }
        $before = self::$before[$id];
        unset(self::$before[$id]);

        $after = BookingService::notificationSnapshot($id);
        if ($after === null) {
            return;
        }

        self::dispatch($before, $after, self::actorId($fields));
    }

    public static function onBeforeDelete(int|string $id): bool
    {
        if (self::$suppress > 0 || !self::bookingsIblockConfigured()) {
            return true;
        }
        $id = (int) $id;
        if ($id < 1) {
            return true;
        }
        $snapshot = BookingService::notificationSnapshot($id);
        if ($snapshot !== null && ($snapshot['status'] ?? '') === 'booked') {
            self::$before[$id] = $snapshot;
        }

        return true;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterDelete(array $fields): void
    {
        if (self::$suppress > 0 || !self::isBookingsIblock($fields)) {
            return;
        }
        $id = (int) ($fields['ID'] ?? 0);
        if ($id < 1 || !array_key_exists($id, self::$before)) {
            return;
        }
        $before = self::$before[$id];
        unset(self::$before[$id]);
        if (($before['status'] ?? '') !== 'booked') {
            return;
        }
        $actorId = self::actorId($fields);
        try {
            BookingNotifier::notifyCancelled(
                $before,
                self::recipients($before, [], $actorId),
                $actorId,
            );
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }
    }

    /**
     * @param array<string, mixed> $before
     * @param array<string, mixed> $after
     */
    public static function dispatch(array $before, array $after, int $actorId): void
    {
        try {
            $diff = BookingChangeDetector::diff($before, $after);
            if ($diff['becameCompleted']) {
                return;
            }
            if ($diff['becameCancelled']) {
                BookingNotifier::notifyCancelled(
                    $after,
                    self::recipients($before, [], $actorId),
                    $actorId,
                );

                return;
            }
            if (($after['status'] ?? '') !== 'booked') {
                return;
            }

            if ($diff['newParticipantIds'] !== []) {
                BookingNotifier::inviteAdded($after, $diff['newParticipantIds'], $actorId);
            }

            if ($diff['changeFields'] === []) {
                return;
            }

            $existing = self::recipients($before, $diff['newParticipantIds'], $actorId);
            if ($existing === []) {
                return;
            }

            BookingNotifier::notifyChanged(
                $after,
                $existing,
                $diff['changeFields'],
                $diff['changeSummary'],
                $actorId,
            );
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.notify');
        }
    }

    /**
     * @param array<string, mixed> $snapshot
     * @param list<int> $excludeIds
     * @return list<int>
     */
    private static function recipients(array $snapshot, array $excludeIds, int $actorId): array
    {
        $exclude = [];
        foreach ($excludeIds as $id) {
            $exclude[(int) $id] = true;
        }
        if ($actorId > 0) {
            $exclude[$actorId] = true;
        }

        $ids = [];
        foreach ((array) ($snapshot['participantIds'] ?? []) as $value) {
            $id = (int) $value;
            if ($id < 1 || isset($exclude[$id])) {
                continue;
            }
            $ids[$id] = $id;
        }
        $organizerId = (int) ($snapshot['organizerId'] ?? 0);
        if ($organizerId > 0 && !isset($exclude[$organizerId]) && !isset($ids[$organizerId])) {
            $ids[$organizerId] = $organizerId;
        }

        return array_values($ids);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function bookingsIblockConfigured(): bool
    {
        return defined('BELVEB_BOOKINGS_IBLOCK_ID') && (int) BELVEB_BOOKINGS_IBLOCK_ID > 0;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function isBookingsIblock(array $fields): bool
    {
        if (!self::bookingsIblockConfigured()) {
            return false;
        }

        return (int) ($fields['IBLOCK_ID'] ?? 0) === (int) BELVEB_BOOKINGS_IBLOCK_ID;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function actorId(array $fields): int
    {
        $fromFields = (int) ($fields['MODIFIED_BY'] ?? 0);
        if ($fromFields > 0) {
            return $fromFields;
        }
        $user = CurrentUser::get();

        return (int) $user->getId();
    }
}