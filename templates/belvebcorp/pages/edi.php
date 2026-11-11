<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Loader;

/** @global CMain $APPLICATION */

\Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

$sectionName = '';
$sectionFile = $_SERVER['DOCUMENT_ROOT'] . '/resources/edi/.section.php';
if (is_file($sectionFile)) {
    $sSectionName = '';
    include $sectionFile;
    $sectionName = trim((string) $sSectionName);
}

$APPLICATION->AddChainItem((string) GetMessage('BELVEB_EDI_PARENT'), '/resources/');
if ($sectionName !== '') {
    $APPLICATION->AddChainItem($sectionName);
}
?>
<div class="flex w-full flex-col gap-6">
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
    <?php
    $APPLICATION->IncludeComponent(
        'belveb:resource.promo',
        '',
        [
            'THEME' => 'hero',
            'FILL' => 'cover',
            'TITLE' => "Единый день\nинформирования",
            'TITLE_COLOR' => '#FFF',
            'IMAGE' => SITE_TEMPLATE_PATH . '/images/edi/banner.jpg',
            'LOGO' => SITE_TEMPLATE_PATH . '/images/edi/map.png',
        ],
        false
    );

    $iblockId = 0;
    if (Loader::includeModule('iblock')) {
        $iblock = IblockTable::getList([
            'filter' => [
                '=CODE' => \Belveb\EdiIblockInstaller::IBLOCK_CODE,
                '=IBLOCK_TYPE_ID' => \Belveb\EdiIblockInstaller::TYPE_ID,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();
        if (is_array($iblock)) {
            $iblockId = (int) $iblock['ID'];
        }
    }

    if ($iblockId === 0) {
        echo '<p class="text-[15px] text-muted">' . GetMessage('BELVEB_EDI_UNAVAILABLE') . '</p>';
    } else {
        $APPLICATION->IncludeComponent(
            'bitrix:news.list',
            'edi',
            [
                'IBLOCK_TYPE' => 'belveb_resources',
                'IBLOCK_ID' => $iblockId,
                'NEWS_COUNT' => '20',
                'SORT_BY1' => 'SORT',
                'SORT_ORDER1' => 'ASC',
                'SORT_BY2' => 'ID',
                'SORT_ORDER2' => 'ASC',
                'FILTER_NAME' => '',
                'FIELD_CODE' => [],
                'PROPERTY_CODE' => ['DOCUMENTS'],
                'CHECK_DATES' => 'N',
                'DETAIL_URL' => '',
                'CACHE_TYPE' => 'A',
                'CACHE_TIME' => '3600',
                'CACHE_FILTER' => 'N',
                'CACHE_GROUPS' => 'Y',
                'PREVIEW_TRUNCATE_LEN' => '',
                'ACTIVE_DATE_FORMAT' => 'd.m.Y',
                'SET_TITLE' => 'N',
                'SET_BROWSER_TITLE' => 'N',
                'SET_META_KEYWORDS' => 'N',
                'SET_META_DESCRIPTION' => 'N',
                'SET_LAST_MODIFIED' => 'N',
                'INCLUDE_IBLOCK_INTO_CHAIN' => 'N',
                'ADD_SECTIONS_CHAIN' => 'N',
                'HIDE_LINK_WHEN_NO_DETAIL' => 'Y',
                'PARENT_SECTION' => '',
                'PARENT_SECTION_CODE' => '',
                'INCLUDE_SUBSECTIONS' => 'N',
                'DISPLAY_TOP_PAGER' => 'N',
                'DISPLAY_BOTTOM_PAGER' => 'N',
                'PAGER_SHOW_ALWAYS' => 'N',
                'PAGER_TEMPLATE' => '',
                'SET_STATUS_404' => 'N',
                'SHOW_404' => 'N',
                'MESSAGE_404' => '',
            ],
            false
        );
    }

    $APPLICATION->IncludeComponent(
        'belveb:landing',
        'files.list',
        [
            'ITEMS' => 'eyJkYXRhIjp7ImRhdGEiOnsidGl0bGUiOiLQlNC+0LrRg9C80LXQvdGC0YsiLCJmaWxlcyI6W3siZmlsZSI6Ii9sb2NhbC90ZW1wbGF0ZXMvYmVsdmViY29ycC9pbWFnZXMvZWRpL2RvY3VtZW50LnBkZiIsIm5hbWUiOiIxNSDQvNCw0YDRgtCwIC0g0JTQtdC90Ywg0JrQvtC90YHRgtC40YLRg9GG0LjQuCDQoNC10YHQv9GD0LHQu9C40LrQuCDQkdC10LvQsNGA0YPRgdGMIn0seyJmaWxlIjoiL2xvY2FsL3RlbXBsYXRlcy9iZWx2ZWJjb3JwL2ltYWdlcy9lZGkvZG9jdW1lbnQucGRmIiwibmFtZSI6ItCS0KvQkdCe0KDQqyDQlNCV0J/Qo9Ci0JDQotCe0JIgMjAyNDog0JDQoNCT0KPQnNCV0J3QotCrINCYINCk0JDQmtCi0KsifSx7ImZpbGUiOiIvbG9jYWwvdGVtcGxhdGVzL2JlbHZlYmNvcnAvaW1hZ2VzL2VkaS9kb2N1bWVudC5wZGYiLCJuYW1lIjoi0JPQvtC0INC60LDRh9C10YHRgtCy0LAg4oCTINC30LDQu9C+0LMg0YPRgdC/0LXRhdCwICDRgdC+0YbQuNCw0LvRjNC90L4t0Y3QutC+0L3QvtC80LjRh9C10YHQutC+0LPQviDRgNCw0LfQstC40YLQuNGPINGB0YLRgNCw0L3RiyJ9LHsiZmlsZSI6Ii9sb2NhbC90ZW1wbGF0ZXMvYmVsdmViY29ycC9pbWFnZXMvZWRpL2RvY3VtZW50LnBkZiIsIm5hbWUiOiLQrdC70LXQutGC0L7RgNCw0LvRjNC90YvQuSDRgdGD0LLQtdGA0LXQvdC40YLQtdGCOiDQt9Cw0YnQuNGC0LAg0LjQt9Cx0LjRgNCw0YLQtdC70YzQvdC+0LPQviDQv9GA0L7RhtC10YHRgdCwIn0seyJmaWxlIjoiL2xvY2FsL3RlbXBsYXRlcy9iZWx2ZWJjb3JwL2ltYWdlcy9lZGkvZG9jdW1lbnQucGRmIiwibmFtZSI6ItCh0L7RhtC40LDQu9GM0L3QsNGPINCx0LXQt9C+0L/QsNGB0L3QvtGB0YLRjC4g0J7RgdC90L7QstC90YvQtSDQv9GA0LjQvdGG0LjQv9GLINC4INC/0YDQuNC+0YDQuNGC0LXRgtGLIn0seyJmaWxlIjoiL2xvY2FsL3RlbXBsYXRlcy9iZWx2ZWJjb3JwL2ltYWdlcy9lZGkvZG9jdW1lbnQucGRmIiwibmFtZSI6ItCV0LTQuNC90YHRgtCy0L4g0LHQtdC70L7RgNGD0YHRgdC60L7Qs9C+INC90LDRgNC+0LTQsCDigJMg0L7RgdC90L7QstC+0L/QvtC70LDQs9Cw0Y7RidC40Lkg0YTQsNC60YLQvtGAINGB0L7RhdGA0LDQvdC10L3QuNGPINC4INGD0LrRgNC10L/Qu9C10L3QuNGPINGB0YPQstC10YDQtdC90LjRgtC10YLQsCJ9XX19fQ==',
        ],
        false
    );
    $APPLICATION->IncludeComponent(
        'belveb:landing',
        'video',
        [
            'ITEMS' => 'eyJkYXRhIjp7ImRhdGEiOnsidGl0bGUiOiLQktC40LTQtdC+IiwidmlkZW9zIjpbeyJuYW1lIjoi0JzQuNC90YHQutC40Lkg0LrRg9GA0YzQtdGALiDQntCx0LfQvtGAINGB0L7QsdGL0YLQuNC5INGB0YLQvtC70LjRhtGLINGBIDgg0L8iLCJwb3N0ZXIiOiIvbG9jYWwvdGVtcGxhdGVzL2JlbHZlYmNvcnAvaW1hZ2VzL2VkaS92aWRlby0xLnBuZyIsImZpbGUiOiIiLCJ1cmwiOiIifSx7Im5hbWUiOiLQnNC40L3RgdC60LjQuSDQutGD0YDRjNC10YAuINCe0LHQt9C+0YAg0YHQvtCx0YvRgtC40Lkg0YHRgtC+0LvQuNGG0Ysg0YEgMjkiLCJwb3N0ZXIiOiIvbG9jYWwvdGVtcGxhdGVzL2JlbHZlYmNvcnAvaW1hZ2VzL2VkaS92aWRlby0yLnBuZyIsImZpbGUiOiIiLCJ1cmwiOiIifV19fX0=',
        ],
        false
    );
    ?>
</div>
