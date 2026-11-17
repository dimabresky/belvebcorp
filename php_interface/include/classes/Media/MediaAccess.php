<?php

namespace Belveb\Media;

use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/**
 * Who may change a media album. Extended rights use the element, otherwise the iblock write right.
 */
final class MediaAccess
{
    public static function canEdit(int $elementId, ?int $userId = null): bool
    {
        $iblockId = MediaIblock::id();
        if ($elementId <= 0 || $iblockId <= 0 || !Loader::includeModule('iblock')) {
            return false;
        }

        $element = ElementTable::getRow([
            'filter' => ['=ID' => $elementId, '=IBLOCK_ID' => $iblockId],
            'select' => ['ID'],
        ]);
        if (!is_array($element)) {
            return false;
        }

        $userId = self::userId($userId);
        if ($userId <= 0) {
            return false;
        }
        if (self::isAdmin($userId)) {
            return true;
        }

        $iblock = IblockTable::getRow([
            'filter' => ['=ID' => $iblockId],
            'select' => ['ID', 'RIGHTS_MODE'],
        ]);
        if (is_array($iblock) && (string) ($iblock['RIGHTS_MODE'] ?? '') === 'E') {
            return \CIBlockElementRights::UserHasRightTo($iblockId, $elementId, 'element_edit', $userId);
        }

        return \CIBlock::GetPermission($iblockId, $userId) >= 'W';
    }

    public static function assertEdit(int $elementId): void
    {
        if (!self::canEdit($elementId)) {
            throw new MediaException('access');
        }
    }

    private static function userId(?int $userId): int
    {
        if ($userId !== null) {
            return $userId;
        }

        global $USER;

        return is_object($USER) ? (int) $USER->GetID() : 0;
    }

    private static function isAdmin(int $userId): bool
    {
        global $USER;
        if (is_object($USER) && (int) $USER->GetID() === $userId) {
            return (bool) $USER->IsAdmin();
        }

        return in_array(1, array_map('intval', \CUser::GetUserGroup($userId)), true);
    }
}
