<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$sections = is_array($arResult['DISCOUNT_SECTIONS'] ?? null) ? $arResult['DISCOUNT_SECTIONS'] : [];
$current = (string) ($arResult['DISCOUNT_SECTION'] ?? '');
$sort = (string) ($arResult['DISCOUNT_SORT'] ?? 'new');
$folder = $this->GetFolder();

ob_start();
?>
<div class="belveb-discount__grid" data-discount-grid>
    <?php if ($items === []) { ?>
        <p class="belveb-discount__empty"><?= GetMessage('BELVEB_DISCOUNT_EMPTY') ?></p>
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
                ['CONFIRM' => GetMessage('BELVEB_DISCOUNT_DELETE_CONFIRM')]
            );
            $card = is_array($item['DISCOUNT_CARD'] ?? null) ? $item['DISCOUNT_CARD'] : [];
            $url = (string) ($item['~DETAIL_PAGE_URL'] ?? '');
            ?>
            <article class="belveb-discount__card" id="<?= $this->GetEditAreaId($item['ID']) ?>">
                <a class="belveb-discount__media" href="<?= htmlspecialcharsbx($url) ?>">
                    <?php if (($card['PHOTO'] ?? '') !== '') { ?>
                        <img class="belveb-discount__photo" src="<?= htmlspecialcharsbx($card['PHOTO']) ?>" alt="">
                    <?php } ?>
                    <?php if (($card['LOGO'] ?? '') !== '') { ?>
                        <span class="belveb-discount__logo">
                            <img src="<?= htmlspecialcharsbx($card['LOGO']) ?>" alt="">
                        </span>
                    <?php } ?>
                </a>
                <div class="belveb-discount__body">
                    <p class="belveb-discount__meta">
                        <?php if (($card['UNTIL'] ?? '') !== '') { ?>
                            <span><?= htmlspecialcharsbx($card['UNTIL']) ?></span>
                        <?php } ?>
                        <?php if (($card['UNTIL'] ?? '') !== '' && ($card['SECTION_NAME'] ?? '') !== '') { ?>
                            <span class="belveb-discount__dot" aria-hidden="true"></span>
                        <?php } ?>
                        <?php if (($card['SECTION_NAME'] ?? '') !== '') { ?>
                            <span><?= htmlspecialcharsbx($card['SECTION_NAME']) ?></span>
                        <?php } ?>
                    </p>
                    <a class="belveb-discount__name"
                        href="<?= htmlspecialcharsbx($url) ?>"><?= htmlspecialcharsbx((string) ($item['~NAME'] ?? '')) ?></a>
                    <a class="belveb-discount__button"
                        href="<?= htmlspecialcharsbx($url) ?>"><?= GetMessage('BELVEB_DISCOUNT_MORE') ?></a>
                </div>
            </article>
        <?php } ?>
    <?php } ?>
    <?= $arResult['NAV_STRING'] ?? '' ?>
</div>
<?php
$grid = ob_get_clean();
$sortLabel = $sort === 'old' ? GetMessage('BELVEB_DISCOUNT_SORT_OLD') : GetMessage('BELVEB_DISCOUNT_SORT_NEW');
$sectionLabel = GetMessage('BELVEB_DISCOUNT_ALL');
foreach ($sections as $section) {
    if ($section['CODE'] === $current) {
        $sectionLabel = $section['NAME'];
    }
}
?>
<div class="belveb-discount" data-discount-board data-discount-sort="<?= htmlspecialcharsbx($sort) ?>"
    data-discount-section="<?= htmlspecialcharsbx($current) ?>">
    <div class="belveb-discount__filters">
        <div class="belveb-discount__filter" data-discount-menu="sort">
            <button class="belveb-discount__toggle" type="button" aria-expanded="false">
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-sort.svg') ?>" width="20" height="20" alt="">
                <span class="belveb-discount__filter-copy">
                    <span class="belveb-discount__filter-label"><?= GetMessage('BELVEB_DISCOUNT_SORT') ?></span>
                    <span class="belveb-discount__filter-value" data-discount-current><?= $sortLabel ?></span>
                </span>
                <img class="belveb-discount__chevron"
                    src="<?= htmlspecialcharsbx($folder . '/images/icon-chevron.svg') ?>" width="24" height="24" alt="">
            </button>
            <div class="belveb-discount__menu">
                <button class="belveb-discount__option" type="button"
                    data-discount-sort="new"><?= GetMessage('BELVEB_DISCOUNT_SORT_NEW') ?></button>
                <button class="belveb-discount__option" type="button"
                    data-discount-sort="old"><?= GetMessage('BELVEB_DISCOUNT_SORT_OLD') ?></button>
            </div>
        </div>
        <div class="belveb-discount__filter belveb-discount__filter--category" data-discount-menu="section">
            <button class="belveb-discount__toggle" type="button" aria-expanded="false">
                <span class="belveb-discount__filter-copy">
                    <span class="belveb-discount__filter-label"><?= GetMessage('BELVEB_DISCOUNT_CATEGORY') ?></span>
                    <span class="belveb-discount__filter-value"
                        data-discount-current><?= htmlspecialcharsbx($sectionLabel) ?></span>
                </span>
                <img class="belveb-discount__chevron"
                    src="<?= htmlspecialcharsbx($folder . '/images/icon-chevron.svg') ?>" width="24" height="24" alt="">
            </button>
            <div class="belveb-discount__menu">
                <button class="belveb-discount__option" type="button"
                    data-discount-section=""><?= GetMessage('BELVEB_DISCOUNT_ALL') ?></button>
                <?php foreach ($sections as $section) { ?>
                    <button class="belveb-discount__option" type="button"
                        data-discount-section="<?= htmlspecialcharsbx($section['CODE']) ?>"><?= htmlspecialcharsbx($section['NAME']) ?></button>
                <?php } ?>
            </div>
        </div>
    </div>
    <?= $grid ?>
</div>