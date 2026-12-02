<?php

namespace Belveb\Access;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/**
 * Applies iblock_rights from the matrix for simple (S) and extended (E) RIGHTS_MODE.
 */
final class IblockRightsApplier
{
    public static function rightsMode(int $iblockId): string
    {
        if ($iblockId < 1 || !Loader::includeModule('iblock')) {
            return 'S';
        }

        $row = IblockTable::getRow([
            'filter' => ['=ID' => $iblockId],
            'select' => ['RIGHTS_MODE'],
            'cache' => ['ttl' => 0],
        ]);
        if (!is_array($row)) {
            return 'S';
        }

        $mode = trim((string) ($row['RIGHTS_MODE'] ?? 'S'));

        return $mode !== '' ? $mode : 'S';
    }

    /**
     * @param array<int, string> $additions numeric group id => letter
     * @return array{
     *   changed: bool,
     *   mode: string,
     *   before: string,
     *   after: string
     * }
     */
    public static function apply(int $iblockId, array $additions, bool $doApply): array
    {
        if ($iblockId < 1 || $additions === []) {
            return ['changed' => false, 'mode' => 'S', 'before' => '—', 'after' => '—'];
        }

        $mode = self::rightsMode($iblockId);
        if ($mode === 'E') {
            return self::applyExtended($iblockId, $additions, $doApply, $mode);
        }

        return self::applySimple($iblockId, $additions, $doApply, $mode);
    }

    /**
     * @param array<int, string> $additions
     * @return array{changed: bool, mode: string, before: string, after: string}
     */
    private static function applySimple(int $iblockId, array $additions, bool $doApply, string $mode): array
    {
        $current = \CIBlock::GetGroupPermissions($iblockId);
        if (!is_array($current)) {
            $current = [];
        }

        $merged = AccessMatrix::mergeIblockPermissions($current, $additions);

        if ($merged['changed'] && $doApply) {
            \CIBlock::SetPermission($iblockId, $merged['merged']);
        }

        return [
            'changed' => $merged['changed'],
            'mode' => $mode,
            'before' => self::formatSimpleMap($current, array_keys($additions)),
            'after' => self::formatSimpleMap($merged['merged'], array_keys($additions)),
        ];
    }

    /**
     * @param array<int, string> $additions
     * @return array{changed: bool, mode: string, before: string, after: string}
     */
    private static function applyExtended(int $iblockId, array $additions, bool $doApply, string $mode): array
    {
        $ob = new \CIBlockRights($iblockId);
        $arRights = $ob->GetRights();
        if (!is_array($arRights)) {
            $arRights = [];
        }

        $groupIds = array_map('intval', array_keys($additions));
        $beforeLetters = self::extendedLettersForGroups($iblockId, $arRights, $groupIds);
        $changed = false;

        foreach ($additions as $groupId => $letter) {
            $gid = (int) $groupId;
            if ($gid < 1) {
                continue;
            }
            $incoming = AccessMatrix::normalizeLetter((string) $letter);
            if ($incoming === '' || $incoming === 'D') {
                continue;
            }

            $needTask = (int) \CIBlockRights::LetterToTask($incoming, $iblockId);
            if ($needTask < 1) {
                continue;
            }

            $groupCode = 'G' . $gid;
            $found = false;
            foreach ($arRights as $rightId => $arRight) {
                if (!is_array($arRight)) {
                    continue;
                }
                if ((string) ($arRight['GROUP_CODE'] ?? '') !== $groupCode) {
                    continue;
                }
                $found = true;
                $currentTask = (int) ($arRight['TASK_ID'] ?? 0);
                if ($needTask > $currentTask) {
                    $arRights[$rightId]['TASK_ID'] = $needTask;
                    $changed = true;
                }
                break;
            }

            if (!$found) {
                $newId = self::nextExtendedRightId($arRights);
                $arRights[$newId] = [
                    'GROUP_CODE' => $groupCode,
                    'TASK_ID' => $needTask,
                ];
                $changed = true;
            }
        }

        if ($changed && $doApply) {
            $ob->SetRights($arRights);
        }

        $afterLetters = $changed && $doApply
            ? self::extendedLettersForGroups($iblockId, $arRights, $groupIds)
            : ($changed
                ? self::projectExtendedLetters($iblockId, $beforeLetters, $additions)
                : $beforeLetters);

        return [
            'changed' => $changed,
            'mode' => $mode,
            'before' => self::formatLetterMap($beforeLetters),
            'after' => self::formatLetterMap($afterLetters),
        ];
    }

    /**
     * @param array<int, string> $before
     * @param array<int, string> $additions
     * @return array<int, string>
     */
    private static function projectExtendedLetters(int $iblockId, array $before, array $additions): array
    {
        unset($iblockId);

        return AccessMatrix::mergeIblockPermissions($before, $additions)['merged'];
    }

    /**
     * @param array<string, array<string, mixed>> $arRights
     * @param list<int> $groupIds
     * @return array<int, string>
     */
    public static function extendedLettersForGroups(int $iblockId, array $arRights, array $groupIds): array
    {
        $want = array_fill_keys($groupIds, true);
        $out = [];
        foreach ($arRights as $arRight) {
            if (!is_array($arRight)) {
                continue;
            }
            $code = (string) ($arRight['GROUP_CODE'] ?? '');
            if (!preg_match('/^G(\d+)$/i', $code, $m)) {
                continue;
            }
            $gid = (int) $m[1];
            if (!isset($want[$gid])) {
                continue;
            }
            $taskId = (int) ($arRight['TASK_ID'] ?? 0);
            $letter = $taskId > 0 ? (string) \CIBlockRights::TaskToLetter($taskId, $iblockId) : 'D';
            $out[$gid] = AccessMatrix::normalizeLetter($letter !== '' ? $letter : 'D');
        }

        foreach ($groupIds as $gid) {
            if (!isset($out[$gid])) {
                $out[$gid] = 'D';
            }
        }

        ksort($out);

        return $out;
    }

    /**
     * @param array<string, array<string, mixed>> $arRights
     */
    private static function nextExtendedRightId(array $arRights): string
    {
        $index = count($arRights);
        do {
            $candidate = 'n' . $index;
            $index++;
        } while (isset($arRights[$candidate]));

        return $candidate;
    }

    /**
     * @param array<int|string, string> $map
     * @param list<int> $highlight
     */
    private static function formatSimpleMap(array $map, array $highlight): string
    {
        $parts = [];
        $highlightSet = array_fill_keys($highlight, true);
        foreach ($map as $gid => $letter) {
            $id = (int) $gid;
            if ($id < 1 || !isset($highlightSet[$id])) {
                continue;
            }
            $parts[] = $id . '=' . AccessMatrix::normalizeLetter((string) $letter);
        }
        if ($parts === []) {
            return '—';
        }

        return implode(',', $parts);
    }

    /**
     * @param array<int, string> $map
     */
    private static function formatLetterMap(array $map): string
    {
        if ($map === []) {
            return '—';
        }
        $parts = [];
        foreach ($map as $gid => $letter) {
            $parts[] = (int) $gid . '=' . AccessMatrix::normalizeLetter((string) $letter);
        }

        return implode(',', $parts);
    }
}