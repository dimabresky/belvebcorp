<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

class BelvebLanding extends CBitrixComponent
{
    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['ITEMS'] = \Belveb\Landing\Payload::decode($arParams['ITEMS'] ?? '');

        return $arParams;
    }

    public function executeComponent(): void
    {
        $payload = $this->arParams['ITEMS'] ?? [];
        $this->arResult['DATA'] = is_array($payload) ? \Belveb\Landing\Payload::fields($payload) : [];
        $this->includeComponentTemplate();
    }
}
