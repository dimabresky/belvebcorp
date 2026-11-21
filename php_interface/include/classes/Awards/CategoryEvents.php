<?php

namespace Belveb\Awards;

use Belveb\AwardsInstaller;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class CategoryEvents
{
    public static function onBeforeDelete(int $id): bool
    {
        if ($id < 1 || !Loader::includeModule('iblock')) {
            return true;
        }

        $iblockId = Categories::iblockId();
        if ($iblockId === null || !AwardsInstaller::tableReady()) {
            return true;
        }

        $element = \CIBlockElement::GetList([], [
            'ID' => $id,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'IBLOCK_ID'])->Fetch();
        if (!is_array($element) || (int) $element['IBLOCK_ID'] !== $iblockId) {
            return true;
        }

        $award = AwardTable::getList([
            'filter' => ['=TYPE_ID' => $id],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (!is_array($award)) {
            return true;
        }

        global $APPLICATION;
        $APPLICATION->ThrowException((string) Loc::getMessage('BELVEB_AWARDS_CATEGORY_HAS_AWARDS'));

        return false;
    }
}
