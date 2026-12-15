<?php

namespace Belveb\Absence;

use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

/**
 * Own manual absences (sick, trip, training) in belveb_absence. Vacation and HR/UP rows are read-only here.
 */
final class AbsenceService
{
    private const NUM_MAX = 20;

    /**
     * @return array{items: list<array<string, mixed>>, today: string}
     */
    public static function listFor(int $userId): array
    {
        if ($userId < 1) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_LOCKED'));
        }

        try {
            Enums::id('UF_TYPE', 'sick');

            return self::payload($userId);
        } catch (AbsenceException $exception) {
            if (!$exception->storage) {
                throw $exception;
            }

            return [
                'items' => [],
                'today' => self::iso(self::today()),
            ];
        }
    }

    /**
     * @return array{items: list<array<string, mixed>>, today: string, item: array<string, mixed>}
     */
    public static function create(
        int $userId,
        string $type,
        string $start,
        string $end,
        bool $open,
        string $num,
    ): array {
        self::guardUser($userId);
        $typeXml = self::manualType($type);
        $fields = self::fields($userId, 0, $typeXml, $start, $end, $open, $num, false);
        $fields['UF_USER_ID'] = $userId;
        $fields['UF_TYPE'] = Enums::id('UF_TYPE', $typeXml);
        $fields['UF_SOURCE'] = Enums::id('UF_SOURCE', 'self');
        $fields['UF_CREATED_BY'] = $userId;
        $fields['UF_DATE_CREATE'] = new DateTime();

        $result = AbsenceTable::add($fields);
        if (!$result->isSuccess()) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
        }

        return self::payload($userId, (int) $result->getId());
    }

    /**
     * @return array{items: list<array<string, mixed>>, today: string, item: array<string, mixed>}
     */
    public static function update(
        int $userId,
        int $id,
        string $type,
        string $start,
        string $end,
        bool $open,
        string $num,
    ): array {
        $existing = self::ownManual($userId, $id);
        self::assertEditable($existing);
        $existingType = Enums::xml((int) ($existing['UF_TYPE'] ?? 0));
        $typeXml = self::manualType($type, $existingType);
        $wasOpen = self::asDate($existing['UF_DATE_TO'] ?? null) === null;
        $fields = self::fields($userId, $id, $typeXml, $start, $end, $open, $num, $wasOpen);
        $fields['UF_TYPE'] = Enums::id('UF_TYPE', $typeXml);
        $fields['UF_UPDATED_BY'] = $userId;
        $fields['UF_DATE_UPDATE'] = new DateTime();
        self::write($id, $fields);

        return self::payload($userId, $id);
    }

    /**
     * @return array{items: list<array<string, mixed>>, today: string, deleted: true, id: int}
     */
    public static function delete(int $userId, int $id): array
    {
        self::ownManual($userId, $id);
        self::remove($id);

        return self::payload($userId) + ['deleted' => true, 'id' => $id];
    }

    /**
     * Close a manual absence that has started. One that starts later is dropped.
     * A leave that started today ends today: yesterday would be before the start.
     *
     * @return array{items: list<array<string, mixed>>, today: string, deleted?: true, id?: int, item?: array<string, mixed>}
     */
    public static function markReturned(int $userId, int $id): array
    {
        $row = self::ownManual($userId, $id);
        $start = self::asDate($row['UF_DATE_FROM'] ?? null);
        if ($start === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
        }

        $today = self::today();
        if (self::status($start, self::asDate($row['UF_DATE_TO'] ?? null), $today) === 'done') {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_FINISHED'));
        }

        if ($start->getTimestamp() > $today->getTimestamp()) {
            self::remove($id);

            return self::payload($userId) + ['deleted' => true, 'id' => $id];
        }

        $end = $start->getTimestamp() === $today->getTimestamp() ? $today : self::yesterday();
        self::write($id, [
            'UF_DATE_TO' => $end,
            'UF_UPDATED_BY' => $userId,
            'UF_DATE_UPDATE' => new DateTime(),
        ]);

        return self::payload($userId, $id);
    }

    /**
     * @return array<string, mixed>
     */
    private static function fields(
        int $userId,
        int $ignoreId,
        string $type,
        string $start,
        string $end,
        bool $open,
        string $num,
        bool $allowOpenEnd,
    ): array {
        $from = self::parseDate($start);
        if ($from === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_START'));
        }
        if (SelfPolicy::startNotAfterToday($type) && $from->getTimestamp() > self::today()->getTimestamp()) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_FUTURE'));
        }

        if ($ignoreId === 0) {
            if ($open || trim($end) === '') {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_END_REQUIRED'));
            }
        }

        $to = null;
        if (!$open) {
            $to = self::parseDate($end);
            if ($to === null) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_END'));
            }
            if ($to->getTimestamp() < $from->getTimestamp()) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_ORDER'));
            }
        } elseif (!$allowOpenEnd) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_END_REQUIRED'));
        }

        $result = [
            'UF_DATE_FROM' => $from,
            'UF_DATE_TO' => $to,
            'UF_SUBSTITUTE' => null,
            'UF_NOTIFY' => 0,
        ];

        if (SelfPolicy::storesSheetNumber($type)) {
            $sheet = trim($num);
            if (mb_strlen($sheet) > self::NUM_MAX) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_NUM'));
            }
            $result['UF_NUM'] = $sheet;
        } else {
            $result['UF_NUM'] = '';
        }

        self::assertClear($userId, $ignoreId, $from, $to);

        return $result;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function assertEditable(array $row): void
    {
        $from = self::asDate($row['UF_DATE_FROM'] ?? null);
        if ($from === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_LOCKED'));
        }
        if (self::status($from, self::asDate($row['UF_DATE_TO'] ?? null), self::today()) === 'done') {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_FINISHED'));
        }
    }

    private static function manualType(string $type, ?string $fallback = null): string
    {
        $type = trim($type);
        if ($type === '') {
            $type = $fallback ?? 'sick';
        }
        if (!SelfPolicy::isManualType($type)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_TYPE_PROFILE'));
        }

        return $type;
    }

    private static function guardUser(int $userId): void
    {
        if ($userId < 1) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_LOCKED'));
        }
        Enums::id('UF_TYPE', 'sick');
    }

    /**
     * @return array<string, mixed>
     */
    private static function ownManual(int $userId, int $id): array
    {
        self::guardUser($userId);
        $row = self::row($id);
        if ($row === null || (int) ($row['UF_USER_ID'] ?? 0) !== $userId) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_NOT_FOUND'));
        }

        $type = Enums::xml((int) ($row['UF_TYPE'] ?? 0));
        $source = Enums::xml((int) ($row['UF_SOURCE'] ?? 0));
        if (!SelfPolicy::isOwnEditable($type, $source)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_LOCKED'));
        }

        return $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function row(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }

        try {
            $row = AbsenceTable::getByPrimary($id)->fetch();
        } catch (SqlQueryException) {
            throw self::missing();
        }

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private static function write(int $id, array $fields): void
    {
        $result = AbsenceTable::update($id, $fields);
        if (!$result->isSuccess()) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
        }
    }

    private static function remove(int $id): void
    {
        $result = AbsenceTable::delete($id);
        if (!$result->isSuccess()) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
        }
    }

    private static function assertClear(int $userId, int $ignoreId, Date $from, ?Date $to): void
    {
        foreach (self::rows($userId) as $row) {
            if ((int) $row['ID'] === $ignoreId) {
                continue;
            }
            $otherFrom = self::asDate($row['UF_DATE_FROM'] ?? null);
            if ($otherFrom === null) {
                continue;
            }
            $otherTo = self::asDate($row['UF_DATE_TO'] ?? null);
            if (!Period::intersects($from, $to, $otherFrom, $otherTo)) {
                continue;
            }

            $source = Enums::xml((int) ($row['UF_SOURCE'] ?? 0));
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_OVERLAP', [
                '#TYPE#' => Enums::label((int) ($row['UF_TYPE'] ?? 0)),
                '#DATES#' => self::period($otherFrom, $otherTo),
                '#HR#' => $source === 'hr' ? self::phrase('BELVEB_ABSENCE_ERR_HR') : '',
            ]));
        }
    }

    /**
     * @return array{items: list<array<string, mixed>>, today: string, badge: array{type: string, label: string, icon: string|null}|null}
     */
    private static function payload(int $userId, ?int $focusId = null): array
    {
        $rows = self::rows($userId);
        $names = self::names($rows);
        $today = self::today();
        $items = [];
        foreach ($rows as $row) {
            $items[] = self::card($row, $names, $today);
        }

        $payload = [
            'items' => $items,
            'today' => self::iso($today),
            'badge' => Badge::forUser($userId),
        ];
        if ($focusId === null) {
            return $payload;
        }
        foreach ($items as $item) {
            if ((int) $item['id'] === $focusId) {
                $payload['item'] = $item;
                break;
            }
        }

        return $payload;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function rows(int $userId): array
    {
        try {
            return AbsenceTable::getList([
                'filter' => ['=UF_USER_ID' => $userId],
                'order' => ['UF_DATE_FROM' => 'DESC', 'ID' => 'DESC'],
            ])->fetchAll();
        } catch (SqlQueryException) {
            throw self::missing();
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<int, string>
     */
    private static function names(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $id = (int) ($row['UF_SUBSTITUTE'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }

        $found = UserTable::getList([
            'filter' => ['@ID' => $ids],
            'select' => ['ID', 'NAME', 'LAST_NAME', 'LOGIN'],
        ])->fetchAll();
        $names = [];
        foreach ($found as $row) {
            $names[(int) $row['ID']] = self::personName($row);
        }

        return $names;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, string> $names
     * @return array<string, mixed>
     */
    private static function card(array $row, array $names, Date $today): array
    {
        $from = self::asDate($row['UF_DATE_FROM'] ?? null);
        $to = self::asDate($row['UF_DATE_TO'] ?? null);
        $open = $to === null;
        $typeId = (int) ($row['UF_TYPE'] ?? 0);
        $sourceId = (int) ($row['UF_SOURCE'] ?? 0);
        $type = Enums::xml($typeId);
        $source = Enums::xml($sourceId);
        $status = $from === null ? 'now' : self::status($from, $to, $today);
        $ownManual = SelfPolicy::isOwnEditable($type, $source);
        $substituteId = (int) ($row['UF_SUBSTITUTE'] ?? 0);
        $substitute = null;
        if ($substituteId > 0) {
            $substitute = [
                'id' => $substituteId,
                'name' => $names[$substituteId] ?? (string) $substituteId,
            ];
        }

        return [
            'id' => (int) $row['ID'],
            'type' => $type,
            'typeLabel' => Enums::label($typeId),
            'source' => $source,
            'start' => $from === null ? '' : self::iso($from),
            'end' => $to === null ? '' : self::iso($to),
            'open' => $open,
            'num' => trim((string) ($row['UF_NUM'] ?? '')),
            'substitute' => $substitute,
            'notify' => (int) ($row['UF_NOTIFY'] ?? 0) === 1,
            'status' => $status,
            'statusLabel' => self::phrase(match ($status) {
                'plan' => 'BELVEB_ABSENCE_STATUS_PLAN',
                'done' => 'BELVEB_ABSENCE_STATUS_DONE',
                default => 'BELVEB_ABSENCE_STATUS_NOW',
            }),
            'days' => ($from === null || $to === null) ? null : self::calendarDays($from, $to),
            'canEdit' => $ownManual && $status !== 'done',
            'canDelete' => $ownManual,
            'canReturn' => SelfPolicy::canReturnEarly($type, $source) && $status === 'now',
        ];
    }

    private static function status(Date $from, ?Date $to, Date $today): string
    {
        $todayStamp = $today->getTimestamp();
        if ($to !== null && $to->getTimestamp() < $todayStamp) {
            return 'done';
        }
        if ($from->getTimestamp() > $todayStamp) {
            return 'plan';
        }

        return 'now';
    }

    private static function calendarDays(Date $from, Date $to): int
    {
        $start = new \DateTimeImmutable($from->format('Y-m-d'));
        $end = new \DateTimeImmutable($to->format('Y-m-d'));

        return (int) $start->diff($end)->days + 1;
    }

    private static function period(Date $from, ?Date $to): string
    {
        if ($to === null) {
            return self::phrase('BELVEB_ABSENCE_OPEN_PERIOD', ['#DATE#' => $from->format('d.m.Y')]);
        }

        return $from->format('d.m.Y') . ' — ' . $to->format('d.m.Y');
    }

    private static function parseDate(string $value): ?Date
    {
        $value = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors['warning_count'] ?? 0) > 0
            || ($errors['error_count'] ?? 0) > 0
        ) {
            return null;
        }

        return new Date($date->format('Y-m-d'), 'Y-m-d');
    }

    private static function asDate(mixed $value): ?Date
    {
        if ($value instanceof Date) {
            return new Date($value->format('Y-m-d'), 'Y-m-d');
        }
        if ($value instanceof \DateTimeInterface) {
            return new Date($value->format('Y-m-d'), 'Y-m-d');
        }
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $trimmed, $match) === 1) {
            return self::parseDate($match[1]);
        }
        if (preg_match('/^(\d{2}\.\d{2}\.\d{4})/', $trimmed, $match) === 1) {
            return self::parseSiteDate($match[1]);
        }

        return null;
    }

    private static function parseSiteDate(string $value): ?Date
    {
        $date = \DateTimeImmutable::createFromFormat('!d.m.Y', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors['warning_count'] ?? 0) > 0
            || ($errors['error_count'] ?? 0) > 0
        ) {
            return null;
        }

        return new Date($date->format('Y-m-d'), 'Y-m-d');
    }

    private static function today(): Date
    {
        return new Date();
    }

    private static function yesterday(): Date
    {
        return (new Date())->add('-1 day');
    }

    private static function iso(Date $date): string
    {
        return $date->format('Y-m-d');
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function personName(array $row): string
    {
        $name = trim((string) ($row['LAST_NAME'] ?? '') . ' ' . (string) ($row['NAME'] ?? ''));
        if ($name === '') {
            return (string) ($row['LOGIN'] ?? '');
        }

        return $name;
    }

    private static function missing(): AbsenceException
    {
        return new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'), true);
    }

    /**
     * @param array<string, string> $replace
     */
    private static function phrase(string $code, array $replace = []): string
    {
        $message = Loc::getMessage($code, $replace);

        return is_string($message) && $message !== '' ? $message : $code;
    }
}
