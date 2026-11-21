<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$sections = is_array($arResult['LEISURE_SECTIONS'] ?? null) ? $arResult['LEISURE_SECTIONS'] : [];
$current = (string) ($arResult['LEISURE_SECTION'] ?? '');
$from = (string) ($arResult['LEISURE_FROM'] ?? '');
$to = (string) ($arResult['LEISURE_TO'] ?? '');
$folder = $this->GetFolder();
if ($from !== '' && $to !== '') {
    $dateLabel = date('d.m.Y', strtotime($from)) . ' - ' . date('d.m.Y', strtotime($to));
} elseif ($from !== '' || $to !== '') {
    $dateLabel = date('d.m.Y', strtotime($from !== '' ? $from : $to));
} else {
    $dateLabel = GetMessage('BELVEB_LEISURE_ALL_DATES');
}

ob_start();
?>
<div class="belveb-leisure__grid" data-leisure-grid>
    <?php if ($items === []) { ?>
        <p class="belveb-leisure__empty"><?= GetMessage('BELVEB_LEISURE_EMPTY') ?></p>
    <?php } else { ?>
        <?php foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $this->AddEditAction(
                $item['ID'],
                $item['EDIT_LINK'] ?? '',
                CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_EDIT')
            );
            $this->AddDeleteAction(
                $item['ID'],
                $item['DELETE_LINK'] ?? '',
                CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_DELETE'),
                ['CONFIRM' => GetMessage('BELVEB_LEISURE_DELETE_CONFIRM')]
            );
            $card = is_array($item['LEISURE_CARD'] ?? null) ? $item['LEISURE_CARD'] : [];
            $url = (string) ($item['~DETAIL_PAGE_URL'] ?? '');
            ?>
            <article class="belveb-leisure__card" id="<?= $this->GetEditAreaId($item['ID']) ?>">
                <a class="belveb-leisure__media" href="<?= htmlspecialcharsbx($url) ?>">
                    <?php if (($card['PHOTO'] ?? '') !== '') { ?>
                        <img class="belveb-leisure__photo" src="<?= htmlspecialcharsbx($card['PHOTO']) ?>" alt="">
                    <?php } ?>
                    <?php if (($card['SECTION_NAME'] ?? '') !== '') { ?>
                        <span class="belveb-leisure__badge"><?= htmlspecialcharsbx($card['SECTION_NAME']) ?></span>
                    <?php } ?>
                </a>
                <div class="belveb-leisure__body">
                    <a class="belveb-leisure__name" href="<?= htmlspecialcharsbx($url) ?>"><?= htmlspecialcharsbx((string) ($item['~NAME'] ?? '')) ?></a>
                    <div class="belveb-leisure__meta">
                        <?php if (($card['WHEN'] ?? '') !== '') { ?>
                            <p class="belveb-leisure__when">
                                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-date.svg') ?>" width="15" height="15" alt="">
                                <span><?= htmlspecialcharsbx($card['WHEN']) ?></span>
                            </p>
                        <?php } ?>
                        <?php if (($card['PLACE'] ?? '') !== '') { ?>
                            <p class="belveb-leisure__place">
                                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-pin.svg') ?>" width="16" height="13" alt="">
                                <span><?= htmlspecialcharsbx($card['PLACE']) ?></span>
                            </p>
                        <?php } ?>
                    </div>
                    <a class="belveb-leisure__button" href="<?= htmlspecialcharsbx($url) ?>"><?= GetMessage('BELVEB_LEISURE_MORE') ?></a>
                </div>
            </article>
        <?php } ?>
    <?php } ?>
    <?= $arResult['NAV_STRING'] ?? '' ?>
</div>
<?php
$grid = ob_get_clean();
$sectionLabel = GetMessage('BELVEB_LEISURE_ALL');
foreach ($sections as $section) {
    if ($section['CODE'] === $current) {
        $sectionLabel = $section['NAME'];
    }
}
?>
<div
    class="belveb-leisure"
    data-leisure-board
    data-leisure-from="<?= htmlspecialcharsbx($from) ?>"
    data-leisure-to="<?= htmlspecialcharsbx($to) ?>"
    data-leisure-section="<?= htmlspecialcharsbx($current) ?>"
>
    <div class="belveb-leisure__filters">
        <div class="belveb-leisure__filter belveb-leisure__filter--date" data-leisure-menu="date">
            <button class="belveb-leisure__toggle" type="button" aria-expanded="false">
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-calendar.svg') ?>" width="25" height="25" alt="">
                <span class="belveb-leisure__filter-copy">
                    <span class="belveb-leisure__filter-label"><?= GetMessage('BELVEB_LEISURE_DATE') ?></span>
                    <span class="belveb-leisure__filter-value" data-leisure-date-label data-leisure-all="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LEISURE_ALL_DATES')) ?>"><?= htmlspecialcharsbx((string) $dateLabel) ?></span>
                </span>
            </button>
            <div class="belveb-leisure__menu belveb-leisure__menu--range">
                <label class="belveb-leisure__range">
                    <span><?= GetMessage('BELVEB_LEISURE_DATE_FROM') ?></span>
                    <input type="date" value="<?= htmlspecialcharsbx($from) ?>" data-leisure-date-from aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LEISURE_DATE_FROM')) ?>">
                </label>
                <label class="belveb-leisure__range">
                    <span><?= GetMessage('BELVEB_LEISURE_DATE_TO') ?></span>
                    <input type="date" value="<?= htmlspecialcharsbx($to) ?>" data-leisure-date-to aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LEISURE_DATE_TO')) ?>">
                </label>
                <button class="belveb-leisure__range-reset" type="button" data-leisure-date-reset><?= GetMessage('BELVEB_LEISURE_ALL_DATES') ?></button>
            </div>
        </div>
        <div class="belveb-leisure__filter" data-leisure-menu="section">
            <button class="belveb-leisure__toggle" type="button" aria-expanded="false">
                <span class="belveb-leisure__filter-copy">
                    <span class="belveb-leisure__filter-label"><?= GetMessage('BELVEB_LEISURE_CATEGORY') ?></span>
                    <span class="belveb-leisure__filter-value" data-leisure-current><?= htmlspecialcharsbx($sectionLabel) ?></span>
                </span>
                <img class="belveb-leisure__chevron" src="<?= htmlspecialcharsbx($folder . '/images/icon-chevron.svg') ?>" width="24" height="24" alt="">
            </button>
            <div class="belveb-leisure__menu">
                <button class="belveb-leisure__option" type="button" data-leisure-section=""><?= GetMessage('BELVEB_LEISURE_ALL') ?></button>
                <?php foreach ($sections as $section) { ?>
                    <button class="belveb-leisure__option" type="button" data-leisure-section="<?= htmlspecialcharsbx($section['CODE']) ?>"><?= htmlspecialcharsbx($section['NAME']) ?></button>
                <?php } ?>
            </div>
        </div>
    </div>
    <?= $grid ?>
</div>
