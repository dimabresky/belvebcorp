<?php

namespace Belveb\UpImport;

use Belveb\Absence\RecordService;
use Belveb\People\Search;

final class AbsenceSync
{
    /**
     * Sync absences from ZP_ALL or ZP_CHIEF.
     *
     * @param list<array<string, mixed>> $rows
     * @param bool $dryRun
     * @return array{created: list<int>, updated: list<int>, skipped: list<array{key: string, reason: string}>}
     */
    public static function sync(array $rows, bool $dryRun): array
    {
        $prepared = [];

        foreach ($rows as $row) {
            $input = self::prepareForUpsert($row);
            if ($input !== null) {
                $prepared[] = $input;
            }
        }

        if ($dryRun || $prepared === []) {
            return [
                'created' => [],
                'updated' => [],
                'skipped' => array_map(static fn($r) => [
                    'key' => ($r['tabNumber'] ?? '') . '|' . (($r['start'] ?? null)?->format('Y-m-d') ?? ''),
                    'reason' => 'dry-run',
                ], $prepared),
            ];
        }

        return RecordService::upsertFromUp($prepared);
    }

    /**
     * @param array<string, mixed> $parsed
     * @return array<string, mixed>|null
     */
    private static function prepareForUpsert(array $parsed): ?array
    {
        $tab = $parsed['tabNumber'] ?? '';
        if ($tab === '') {
            return null;
        }

        $start = $parsed['start'] ?? null;
        if (!$start instanceof \Bitrix\Main\Type\Date) {
            return null;
        }

        $end = $parsed['end'] ?? null;
        if ($end instanceof \Bitrix\Main\Type\Date && $end->getTimestamp() < $start->getTimestamp()) {
            return null;
        }

        $substituteId = 0;
        $substituteTab = $parsed['substituteTab'] ?? '';
        $substituteFio = $parsed['substituteFio'] ?? '';

        if ($substituteTab !== '') {
            $substituteId = self::findUserByTab($substituteTab);
        }

        if ($substituteId < 1 && $substituteFio !== '') {
            $substituteId = self::findUserByFio($substituteFio);
        }

        return [
            'tabNumber' => $tab,
            'typeCode' => $parsed['typeCode'] ?? 'other',
            'type' => $parsed['typeCode'] ?? 'other',
            'start' => $start,
            'end' => $end,
            'orderNum' => $parsed['orderNum'] ?? '',
            'orderDate' => $parsed['orderDate'] ?? null,
            'orderText' => $parsed['orderText'] ?? '',
            'externalId' => $parsed['externalId'] ?? '',
            'substitute' => $substituteId > 0 ? $substituteId : 0,
            'acting' => $substituteId > 0 ? 1 : 0,
            'typeTitle' => $parsed['typeName'] ?? '',
        ];
    }

    private static function findUserByTab(string $tab): int
    {
        $field = \Belveb\Awards\Employee::tabNumberField();
        if ($field === null || $tab === '') {
            return 0;
        }

        $row = \Bitrix\Main\UserTable::getList([
            'filter' => ['=' . $field => $tab, '=ACTIVE' => 'Y'],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        $id = is_array($row) ? (int) $row['ID'] : 0;
        if ($id < 1 || !Search::isStaff($id)) {
            return 0;
        }

        return $id;
    }

    private static function findUserByFio(string $fio): int
    {
        $name = Name::parse($fio);
        if ($name['LAST_NAME'] === '' || $name['NAME'] === '') {
            return 0;
        }

        $rows = \Bitrix\Main\UserTable::getList([
            'filter' => [
                '=ACTIVE' => 'Y',
                '=LAST_NAME' => $name['LAST_NAME'],
                '=NAME' => $name['NAME'],
            ],
            'select' => ['ID'],
        ])->fetchAll();

        if (count($rows) !== 1) {
            return 0;
        }

        $id = (int) $rows[0]['ID'];
        if (!Search::isStaff($id)) {
            return 0;
        }

        return $id;
    }
}
