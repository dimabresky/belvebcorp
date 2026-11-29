<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Shop\Catalog;
use Bitrix\Main\Localization\Loc;

class BelvebShopComponent extends CBitrixComponent
{
    public function executeComponent(): void
    {
        global $APPLICATION, $USER;

        Loc::loadMessages(__FILE__);
        if (!$USER->IsAuthorized()) {
            $APPLICATION->AuthForm(Loc::getMessage('BELVEB_SHOP_AUTH'));

            return;
        }

        $catalog = new Catalog();
        $code = (string) ($this->arParams['CODE'] ?? '');
        $post = $this->request->isPost() && (string) $this->request->getPost('shop_action') === 'order';
        if ($post && (string) $this->request->getPost('shop_ajax') === 'order') {
            $this->sendOrder($catalog, (int) $USER->GetID());

            return;
        }

        $product = $code !== '' ? $catalog->product($code) : null;
        if ($code !== '' && $product === null) {
            if (!defined('ERROR_404')) {
                define('ERROR_404', 'Y');
            }
            \CHTTP::SetStatus('404 Not Found');
            $this->arResult = ['MODE' => 'missing'];
            $this->includeComponentTemplate();

            return;
        }

        $section = (string) $this->request->get('section');
        $sort = (string) $this->request->get('sort');
        if (!in_array($sort, ['popular', 'new', 'az', 'za'], true)) {
            $sort = 'popular';
        }
        $sections = $catalog->sections();
        $known = array_column($sections, 'CODE');
        if (!in_array($section, $known, true)) {
            $section = '';
        }

        $items = $product === null ? $catalog->products($section, $sort) : [];
        $related = $product === null ? [] : $catalog->related($product);
        $iblockId = $catalog->productsId();
        $this->editLinks($iblockId, $items);
        $this->editLinks($iblockId, $related);
        if (is_array($product)) {
            $current = [$product];
            $this->editLinks($iblockId, $current);
            $product = $current[0];
        }

        $this->arResult = [
            'MODE' => $product === null ? 'list' : 'detail',
            'IBLOCK_ID' => $iblockId,
            'SECTIONS' => $sections,
            'SECTION' => $section,
            'SORT' => $sort,
            'ITEMS' => $items,
            'PRODUCT' => $product,
            'RELATED' => $related,
            'BUYER' => $catalog->buyer((int) $USER->GetID()),
            'AJAX' => (string) $this->request->get('shop_ajax') === 'Y' && $product === null,
        ];
        if ($this->arResult['AJAX']) {
            $this->restartBuffer();
        }
        $this->includeComponentTemplate();
        if ($this->arResult['AJAX']) {
            die();
        }
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function editLinks(int $iblockId, array &$items): void
    {
        global $APPLICATION;
        if ($iblockId < 1 || $items === [] || !is_object($APPLICATION) || !$APPLICATION->GetShowIncludeAreas()) {
            return;
        }
        foreach ($items as &$item) {
            $buttons = \CIBlock::GetPanelButtons(
                $iblockId,
                (int) $item['ID'],
                (int) ($item['SECTION_ID'] ?? 0),
                ['SECTION_BUTTONS' => false, 'SESSID' => false]
            );
            $item['EDIT_LINK'] = (string) ($buttons['edit']['edit_element']['ACTION_URL'] ?? '');
            $item['DELETE_LINK'] = (string) ($buttons['edit']['delete_element']['ACTION_URL'] ?? '');
        }
        unset($item);
    }

    private function sendOrder(Catalog $catalog, int $userId): void
    {
        $this->restartBuffer();
        header('Content-Type: application/json; charset=UTF-8');
        if (!check_bitrix_sessid()) {
            echo json_encode(['ok' => false, 'error' => 'failed'], JSON_UNESCAPED_UNICODE);
            die();
        }
        try {
            $catalog->placeOrder($userId, (int) $this->request->getPost('product'), [
                'fio' => (string) $this->request->getPost('fio'),
                'phone' => (string) $this->request->getPost('phone'),
                'email' => (string) $this->request->getPost('email'),
            ]);
            echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $exception) {
            $code = $exception->getMessage();
            if (!in_array($code, ['required', 'email', 'failed'], true)) {
                $code = 'failed';
            }
            echo json_encode(['ok' => false, 'error' => $code], JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    private function restartBuffer(): void
    {
        global $APPLICATION;
        $APPLICATION->RestartBuffer();
    }
}
