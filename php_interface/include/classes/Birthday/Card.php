<?php

namespace Belveb\Birthday;

use Belveb\User\Avatar;
use Bitrix\Main\Type\Date;

/**
 * One person card for a birthday list. Pages add their own state on top.
 */
final class Card
{
    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $avatarView
     * @return array{id: int, name: string, first: string, position: string, department: string, avatar: array<string, mixed>, date: string, dateLabel: string}
     */
    public static function fromRow(array $row, ?array $avatarView, int $avatarSize = 80): array
    {
        $id = (int) ($row['ID'] ?? 0);
        $name = self::fullName($row);
        $celebrated = $row['CELEBRATED'] ?? null;
        $date = $celebrated instanceof Date ? $celebrated->format('Y-m-d') : '';

        return [
            'id' => $id,
            'name' => $name,
            'first' => trim((string) ($row['NAME'] ?? '')),
            'position' => trim((string) ($row['WORK_POSITION'] ?? '')),
            'department' => trim((string) ($row['WORK_DEPARTMENT'] ?? '')),
            'avatar' => $avatarView ?? Avatar::unnamed($id, $name, $avatarSize),
            'date' => $date,
            'dateLabel' => $celebrated instanceof Date ? FormatDate('j F', $celebrated->getTimestamp()) : '',
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fullName(array $row): string
    {
        $parts = array_filter([
            trim((string) ($row['LAST_NAME'] ?? '')),
            trim((string) ($row['NAME'] ?? '')),
            trim((string) ($row['SECOND_NAME'] ?? '')),
        ], static fn (string $part): bool => $part !== '');

        return implode(' ', $parts);
    }
}
