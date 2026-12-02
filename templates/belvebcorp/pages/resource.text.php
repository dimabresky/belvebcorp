<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Resources\LandingPage;
use Belveb\RichText;
use Bitrix\Iblock\Component\Tools;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;

Loc::loadMessages(__FILE__);

/** @global CMain $APPLICATION */

$code = trim((string) Application::getInstance()->getContext()->getRequest()['ELEMENT_CODE']);
if (LandingPage::code($code) !== true || !Loader::includeModule('iblock')) {
    Tools::process404('', true, true, true);

    return;
}

$iblock = IblockTable::getList([
    'filter' => ['=CODE' => 'belveb_resources'],
    'select' => ['ID'],
    'limit' => 1,
])->fetch();
$row = false;
if (is_array($iblock)) {
    $row = \CIBlockElement::GetList(
        [],
        [
            'IBLOCK_ID' => (int) $iblock['ID'],
            '=CODE' => $code,
            'ACTIVE' => 'Y',
            'ACTIVE_DATE' => 'Y',
            'CHECK_PERMISSIONS' => 'Y',
        ],
        false,
        ['nTopCount' => 1],
        ['ID', 'IBLOCK_SECTION_ID', 'NAME', 'DETAIL_TEXT', 'DETAIL_TEXT_TYPE']
    )->Fetch();
}
$kind = '';
if (is_array($row) && is_array($iblock)) {
    $property = \CIBlockElement::GetProperty((int) $iblock['ID'], (int) $row['ID'], [], ['CODE' => 'LANDING'])->Fetch();
    $kind = is_array($property) ? (string) ($property['VALUE_XML_ID'] ?? '') : '';
}
if (!is_array($row) || LandingPage::kind($kind) !== LandingPage::KIND_TEXT) {
    Tools::process404('', true, true, true);

    return;
}

$name = trim((string) ($row['NAME'] ?? ''));
$APPLICATION->SetTitle($name);
$APPLICATION->AddChainItem((string) GetMessage('BELVEB_RESOURCE_TEXT_PARENT'), '/resources/');
$APPLICATION->AddChainItem($name);

$detail = (string) ($row['~DETAIL_TEXT'] ?? $row['DETAIL_TEXT'] ?? '');
$type = strtolower(trim((string) ($row['DETAIL_TEXT_TYPE'] ?? 'text')));
$html = $type === 'html'
    ? RichText::clean($detail)
    : nl2br(htmlspecialcharsbx($detail), false);

$elementId = (int) $row['ID'];
$sectionId = (int) ($row['IBLOCK_SECTION_ID'] ?? 0);
$iblockId = (int) $iblock['ID'];
$buttons = \CIBlock::GetPanelButtons($iblockId, $elementId, $sectionId, ['SESSID' => false]);
\CIBlock::ShowPanel($iblockId, $elementId, $sectionId, 'belveb_resources');
$areaId = 'belveb-resource-text-' . $elementId;
$APPLICATION->SetEditArea($areaId, \CIBlock::GetComponentMenu('configure', $buttons));
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/pages/resource.text.css');
?>
<div class="flex w-full flex-col gap-6" id="<?= htmlspecialcharsbx($areaId) ?>">
    <div>
        <h1 class="break-words text-[28px] font-bold leading-8 text-foreground xl:text-[35px] xl:leading-[22.5px]"><?php $APPLICATION->ShowTitle(false); ?></h1>
        <?php
        echo $APPLICATION->GetNavChain(
            '/',
            0,
            SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php',
            true,
            false
        );
        ?>
    </div>
    <?php if ($html !== '') { ?>
        <div class="belveb-editor belveb-resource-text"><?= $html ?></div>
    <?php } ?>
</div>
