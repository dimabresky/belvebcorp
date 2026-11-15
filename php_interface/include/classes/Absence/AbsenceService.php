<?php

namespace Belveb\Absence;

use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

Loc::loadMessages(__FILE__);

/**
 * Own sick leave in belveb_absence. Vacation and trip rows are read-only here.
 */
final class AbsenceService
{
    private const NUM_MAX = 20;

    /** @var list<string> */
    private const STAFF_GROUPS = ['employer', 'boss'];

    /** @var array{byXml: array<string, array<string, int>>, byId: array<int, array{xml: string, value: string}>}|null */
    private static ?array $enums = null;

    /**
     * @return array{items: list<array<string, mixed>>, today: string}
     */
    public static function listFor(int $userId): array
    {
        self::guardUser($userId);

        return self::payload($userId);
    }

    /**
     * @return array{items: list<array<string, mixed>>, today: string, item: array<string, mixed>}
     */
    public static function create(
        int $userId,
        string $start,
        string $end,
        bool $open,
        string $num,
        int $substitute,
        bool $notify,
    ): array {
        self::guardUser($userId);
        $fields = self::fields($userId, 0, $start, $end, $open, $num, $substitute, $notify);
        $fields['UF_USER_ID'] = $userId;
        $fields['UF_TYPE'] = self::enumId('UF_TYPE', 'sick');
        $fields['UF_SOURCE'] = self::enumId('UF_SOURCE', 'self');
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
        string $start,
        string $end,
        bool $open,
        string $num,
        int $substitute,
        bool $notify,
    ): array {
        self::ownSick($userId, $id);
        $fields = self::fields($userId, $id, $start, $end, $open, $num, $substitute, $notify);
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
        self::ownSick($userId, $id);
        self::remove($id);

        return self::payload($userId) + ['deleted' => true, 'id' => $id];
    }

    /**
     * Close an ongoing sick leave, or drop one that has not started.
     *
     * @return array{items: list<array<string, mixed>>, today: string, deleted?: true, id?: int, item?: array<string, mixed>}
     */
    public static function markReturned(int $userId, int $id): array
    {
        $row = self::ownSick($userId, $id);
        $start = self::asDate($row['UF_DATE_FROM'] ?? null);
        if ($start === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SAVE'));
        }

        $today = self::today();
        if (self::status($start, self::asDate($row['UF_DATE_TO'] ?? null), $today) === 'done') {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_LOCKED'));
        }

        if ($start->getTimestamp() >= $today->getTimestamp()) {
            self::remove($id);

            return self::payload($userId) + ['deleted' => true, 'id' => $id];
        }

        self::write($id, [
            'UF_DATE_TO' => self::yesterday(),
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
        string $start,
        string $end,
        bool $open,
        string $num,
        int $substitute,
        bool $notify,
    ): array {
        $from = self::parseDate($start);
        if ($from === null) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_START'));
        }
        if ($from->getTimestamp() > self::today()->getTimestamp()) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_FUTURE'));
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
        }

        $sheet = trim($num);
        if (mb_strlen($sheet) > self::NUM_MAX) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_NUM'));
        }

        self::assertClear($userId, $ignoreId, $from, $to);

        return [
            'UF_DATE_FROM' => $from,
            'UF_DATE_TO' => $to,
            'UF_NUM' => $sheet,
            'UF_SUBSTITUTE' => self::substitute($userId, $substitute),
            'UF_NOTIFY' => $notify ? 1 : 0,
        ];
    }

    private static function guardUser(int $userId): void
    {
        if ($userId < 1) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_LOCKED'));
        }
        self::enumId('UF_TYPE', 'sick');
    }

    /**
     * @return array<string, mixed>
     */
    private static function ownSick(int $userId, int $id): array
    {
        self::guardUser($userId);
        $row = self::row($id);
        if ($row === null || (int) ($row['UF_USER_ID'] ?? 0) !== $userId) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_NOT_FOUND'));
        }

        $type = self::xml((int) ($row['UF_TYPE'] ?? 0));
        $source = self::xml((int) ($row['UF_SOURCE'] ?? 0));
        if ($type !== 'sick' || $source !== 'self') {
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
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'));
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

    private static function substitute(int $ownerId, int $substituteId): ?int
    {
        if ($substituteId < 1) {
            return null;
        }
        if ($substituteId === $ownerId) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SUBSTITUTE'));
        }

        $row = UserTable::getList([
            'filter' => [
                '=ID' => $substituteId,
                '=ACTIVE' => 'Y',
                '@GROUPS.GROUP.STRING_ID' => self::STAFF_GROUPS,
            ],
            'select' => ['ID'],
            'limit' => 1,
            'data_doubling' => false,
        ])->fetch();
        if (!is_array($row)) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_SUBSTITUTE'));
        }

        return $substituteId;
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
            if (!self::overlaps($from, $to, $otherFrom, $otherTo)) {
                continue;
            }

            $source = self::xml((int) ($row['UF_SOURCE'] ?? 0));
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_OVERLAP', [
                '#TYPE#' => self::typeLabel((int) ($row['UF_TYPE'] ?? 0)),
                '#DATES#' => self::period($otherFrom, $otherTo),
                '#HR#' => $source === 'hr' ? self::phrase('BELVEB_ABSENCE_ERR_HR') : '',
            ]));
        }
    }

    private static function overlaps(Date $from, ?Date $to, Date $otherFrom, ?Date $otherTo): bool
    {
        $beforeOtherEnd = $otherTo === null || $from->getTimestamp() <= $otherTo->getTimestamp();
        $otherBeforeEnd = $to === null || $otherFrom->getTimestamp() <= $to->getTimestamp();

        return $beforeOtherEnd && $otherBeforeEnd;
    }

    /**
     * @return array{items: list<array<string, mixed>>, today: string}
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
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'));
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
        $type = self::xml($typeId);
        $source = self::xml($sourceId);
        $status = $from === null ? 'now' : self::status($from, $to, $today);
        $ownSick = $type === 'sick' && $source === 'self';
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
            'typeLabel' => self::typeLabel($typeId),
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
            'canEdit' => $ownSick,
            'canDelete' => $ownSick,
            'canReturn' => $ownSick && $status === 'now',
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

    private static function enumId(string $field, string $xmlId): int
    {
        $id = self::enums()['byXml'][$field][$xmlId] ?? 0;
        if ($id < 1) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'));
        }

        return $id;
    }

    private static function xml(int $id): string
    {
        return self::enums()['byId'][$id]['xml'] ?? '';
    }

    private static function typeLabel(int $id): string
    {
        $label = self::enums()['byId'][$id]['value'] ?? '';

        return $label !== '' ? $label : self::phrase('BELVEB_ABSENCE_ERR_STORAGE');
    }

    /**
     * @return array{byXml: array<string, array<string, int>>, byId: array<int, array{xml: string, value: string}>}
     */
    private static function enums(): array
    {
        if (self::$enums !== null) {
            return self::$enums;
        }

        if (!Loader::includeModule('highloadblock')) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'));
        }

        $block = HighloadBlockTable::getList([
            'filter' => ['=TABLE_NAME' => AbsenceTable::getTableName()],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        $blockId = is_array($block) ? (int) $block['ID'] : 0;
        if ($blockId < 1) {
            throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'));
        }

        $byXml = [];
        $byId = [];
        $userField = new \CUserTypeEntity();
        foreach (['UF_TYPE', 'UF_SOURCE'] as $name) {
            $field = $userField->GetList([], [
                'ENTITY_ID' => 'HLBLOCK_' . $blockId,
                'FIELD_NAME' => $name,
            ])->Fetch();
            if (!is_array($field)) {
                throw new AbsenceException(self::phrase('BELVEB_ABSENCE_ERR_STORAGE'));
            }
            $list = \CUserFieldEnum::GetList([], ['USER_FIELD_ID' => (int) $field['ID']]);
            while ($row = $list->Fetch()) {
                $xml = (string) $row['XML_ID'];
                $id = (int) $row['ID'];
                $byXml[$name][$xml] = $id;
                $byId[$id] = ['xml' => $xml, 'value' => (string) $row['VALUE']];
            }
        }

        self::$enums = ['byXml' => $byXml, 'byId' => $byId];

        return self::$enums;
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

    /**
     * @param array<string, string> $replace
     */
    private static function phrase(string $code, array $replace = []): string
    {
        $message = Loc::getMessage($code, $replace);

        return is_string($message) && $message !== '' ? $message : $code;
    }
}
