<?php

namespace Belveb\UpImport;

use Bitrix\Main\Type\Date;

final class AbsenceParser
{
    /**
     * Parse absence row from ZP_ALL or ZP_CHIEF.
     *
     * @param array<string, string> $row
     * @return array<string, mixed>|null null if row is invalid
     */
    public static function parse(array $row): ?array
    {
        $tab = EmployeeParser::normalizeTab($row['TabNumber'] ?? '');
        if ($tab === '') {
            return null;
        }

        $nameDay = trim($row['NameDayOff'] ?? '');
        if ($nameDay === '') {
            return null;
        }

        $start = Dates::parse($row['BeginDate'] ?? '');
        if ($start === null) {
            return null;
        }

        $end = Dates::parse($row['EndDate'] ?? '');
        $order = trim($row['Order'] ?? '');
        $fioFilling = trim($row['FIOFilling'] ?? '');
        $orderFilling = trim($row['OrderFilling'] ?? '');
        $beginFilling = Dates::parse($row['BeginDateFilling'] ?? '');
        $endFilling = Dates::parse($row['EndDateFilling'] ?? '');
        $postsFilling = trim($row['NamePostsFilling'] ?? '');

        $orderNum = '';
        $orderDate = null;
        if (preg_match('/^№?\s*(\d+)/', $order, $m)) {
            $orderNum = $m[1];
        }
        if (preg_match('/от\s+(\d{2}\.\d{2}\.\d{4})/', $order, $m)) {
            $orderDate = Dates::parse($m[1]);
        }

        $typeCode = self::mapType($nameDay);
        $externalId = $tab . '|' . $start->format('Y-m-d') . '|' . mb_strtolower($nameDay);

        $substitute = Name::parseFilling($fioFilling);

        return [
            'tabNumber' => $tab,
            'typeCode' => $typeCode,
            'typeName' => $nameDay,
            'start' => $start,
            'end' => $end,
            'order' => $order,
            'orderNum' => $orderNum,
            'orderDate' => $orderDate,
            'orderText' => $order,
            'externalId' => $externalId,
            'substituteTab' => $substitute['tab'],
            'substituteFio' => $substitute['fio'],
            'substitutePeriodStart' => $beginFilling,
            'substitutePeriodEnd' => $endFilling,
            'substitutePosition' => $postsFilling,
            'orderFilling' => $orderFilling,
        ];
    }

    /**
     * Map NameDayOff to type code (sick, vacation, trip, training, other).
     */
    public static function mapType(string $nameDayOff): string
    {
        $lower = mb_strtolower(trim($nameDayOff));

        if (str_contains($lower, 'больнич')) {
            return 'sick';
        }

        if (str_contains($lower, 'отпуск')) {
            return 'vacation';
        }

        if (str_contains($lower, 'командир')) {
            return 'trip';
        }

        if (str_contains($lower, 'обучен')) {
            return 'training';
        }

        return 'other';
    }
}
