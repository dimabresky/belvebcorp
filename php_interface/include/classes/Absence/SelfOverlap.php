<?php

namespace Belveb\Absence;

use Bitrix\Main\Type\Date;

/**
 * Pure helpers for UP import vs profile (self) rows. No storage access.
 */
final class SelfOverlap
{
    /**
     * Row ids whose period intersects the given window.
     * Pass only self-source rows; HR and UP ids must not be included.
     *
     * @param list<array<string, mixed>> $selfRows
     * @return list<int>
     */
    public static function overlappingIds(Date $from, ?Date $to, array $selfRows): array
    {
        $ids = [];
        foreach ($selfRows as $row) {
            $id = (int) ($row['ID'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $otherFrom = Period::fromMixed($row['UF_DATE_FROM'] ?? null);
            if ($otherFrom === null) {
                continue;
            }
            $otherTo = Period::fromMixed($row['UF_DATE_TO'] ?? null);
            if (!Period::intersects($from, $to, $otherFrom, $otherTo)) {
                continue;
            }
            $ids[] = $id;
        }

        return $ids;
    }
}