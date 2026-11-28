<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Shop\Catalog;

class BelvebShopHomeComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        $catalog = new Catalog();
        $iblockId = $catalog->productsId();
        if ($iblockId > 0 && defined('BX_COMP_MANAGED_CACHE')) {
            global $CACHE_MANAGER;
            $CACHE_MANAGER->RegisterTag('iblock_id_' . $iblockId);
        }
        $sections = $catalog->sections();
        $groups = ['' => $catalog->products('', 'popular', 4)];
        foreach ($sections as $section) {
            $groups[(string) $section['CODE']] = $catalog->products((string) $section['CODE'], 'popular', 4);
        }
        $this->arResult = [
            'SECTIONS' => $sections,
            'GROUPS' => $groups,
        ];
        $this->includeComponentTemplate();
    }
}
