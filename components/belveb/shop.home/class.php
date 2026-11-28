<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Shop\Catalog;
use Bitrix\Main\Application;

class BelvebShopHomeComponent extends CBitrixComponent
{
    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['CACHE_TIME'] = max(0, (int) ($arParams['CACHE_TIME'] ?? 3600));

        return $arParams;
    }

    public function executeComponent(): void
    {
        if (!$this->startResultCache()) {
            return;
        }

        $catalog = new Catalog();
        $iblockId = $catalog->productsId();
        $this->arResult = $catalog->homeGroups(4);
        if ($iblockId > 0 && defined('BX_COMP_MANAGED_CACHE')) {
            Application::getInstance()->getTaggedCache()->registerTag('iblock_id_' . $iblockId);
        }
        $this->includeComponentTemplate();
    }
}
