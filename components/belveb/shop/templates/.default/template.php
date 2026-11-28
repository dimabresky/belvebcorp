<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array<string, mixed> $arResult */

if (($arResult['MODE'] ?? '') === 'missing') {
    echo '<p class="belveb-shop__empty">' . htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_MISSING')) . '</p>';
    return;
}

$folder = $this->GetFolder();
$sorts = [
    'popular' => (string) GetMessage('BELVEB_SHOP_SORT_POPULAR'),
    'new' => (string) GetMessage('BELVEB_SHOP_SORT_NEW'),
    'az' => (string) GetMessage('BELVEB_SHOP_SORT_AZ'),
    'za' => (string) GetMessage('BELVEB_SHOP_SORT_ZA'),
];
$sort = (string) $arResult['SORT'];
$section = (string) $arResult['SECTION'];
$sectionLabel = (string) GetMessage('BELVEB_SHOP_ALL');
foreach ($arResult['SECTIONS'] as $item) {
    if ($item['CODE'] === $section) {
        $sectionLabel = (string) $item['NAME'];
    }
}

if (!empty($arResult['AJAX'])) {
    include __DIR__ . '/grid.php';
    return;
}

if ($arResult['MODE'] === 'list') {
    ?>
    <div class="belveb-shop" data-shop>
        <div class="belveb-shop__filters">
            <div class="belveb-shop__filter" data-shop-filter="sort">
                <button class="belveb-shop__toggle" type="button" aria-expanded="false">
                    <span class="belveb-shop__filter-copy">
                        <span class="belveb-shop__filter-label"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_SORT')) ?></span>
                        <span class="belveb-shop__filter-value" data-shop-sort-label><?= htmlspecialcharsbx($sorts[$sort] ?? $sorts['popular']) ?></span>
                    </span>
                    <img class="belveb-shop__chevron" src="<?= htmlspecialcharsbx($folder . '/images/icon-chevron.svg') ?>" width="24" height="24" alt="">
                </button>
                <div class="belveb-shop__menu">
                    <?php foreach ($sorts as $code => $label) { ?>
                        <button class="belveb-shop__option<?= $code === $sort ? ' is-current' : '' ?>" type="button" data-shop-sort="<?= htmlspecialcharsbx($code) ?>"><?= htmlspecialcharsbx($label) ?></button>
                    <?php } ?>
                </div>
            </div>
            <div class="belveb-shop__filter" data-shop-filter="section">
                <button class="belveb-shop__toggle" type="button" aria-expanded="false">
                    <span class="belveb-shop__filter-copy">
                        <span class="belveb-shop__filter-label"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_TYPE')) ?></span>
                        <span class="belveb-shop__filter-value" data-shop-section-label><?= htmlspecialcharsbx($sectionLabel) ?></span>
                    </span>
                    <img class="belveb-shop__chevron" src="<?= htmlspecialcharsbx($folder . '/images/icon-chevron.svg') ?>" width="24" height="24" alt="">
                </button>
                <div class="belveb-shop__menu">
                    <button class="belveb-shop__option<?= $section === '' ? ' is-current' : '' ?>" type="button" data-shop-section=""><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_ALL')) ?></button>
                    <?php foreach ($arResult['SECTIONS'] as $item) { ?>
                        <button class="belveb-shop__option<?= $item['CODE'] === $section ? ' is-current' : '' ?>" type="button" data-shop-section="<?= htmlspecialcharsbx((string) $item['CODE']) ?>"><?= htmlspecialcharsbx((string) $item['NAME']) ?></button>
                    <?php } ?>
                </div>
            </div>
        </div>
        <?php include __DIR__ . '/grid.php'; ?>
    </div>
    <?php
    return;
}

$product = $arResult['PRODUCT'];
$buyer = $arResult['BUYER'];
$detailArea = '';
if (!empty($product['EDIT_LINK']) && (int) $arResult['IBLOCK_ID'] > 0) {
    $this->AddEditAction(
        $product['ID'],
        (string) $product['EDIT_LINK'],
        \CIBlock::GetArrayByID((int) $arResult['IBLOCK_ID'], 'ELEMENT_EDIT')
    );
    $this->AddDeleteAction(
        $product['ID'],
        (string) ($product['DELETE_LINK'] ?? ''),
        \CIBlock::GetArrayByID((int) $arResult['IBLOCK_ID'], 'ELEMENT_DELETE'),
        ['CONFIRM' => GetMessage('BELVEB_SHOP_DELETE_CONFIRM')]
    );
    $detailArea = ' id="' . $this->GetEditAreaId($product['ID']) . '"';
}
?>
<div class="belveb-shop" data-shop-detail>
    <article class="belveb-shop__detail"<?= $detailArea ?>>
        <?php if ($product['IMAGE'] !== '') { ?>
            <button class="belveb-shop__detail-media" type="button" data-shop-zoom aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_ZOOM')) ?>">
                <img src="<?= htmlspecialcharsbx((string) $product['IMAGE']) ?>" width="480" height="330" alt="">
                <?php if ((int) $product['DISCOUNT'] > 0) { ?>
                    <span class="belveb-shop__discount">-<?= (int) $product['DISCOUNT'] ?>%</span>
                <?php } ?>
            </button>
        <?php } else { ?>
            <div class="belveb-shop__detail-media"></div>
        <?php } ?>
        <div class="belveb-shop__detail-copy">
            <?php if ($product['SECTION_NAME'] !== '') { ?>
                <span class="belveb-shop__badge"><?= htmlspecialcharsbx((string) $product['SECTION_NAME']) ?></span>
            <?php } ?>
            <h2 class="belveb-shop__detail-name"><?= htmlspecialcharsbx((string) $product['NAME']) ?></h2>
            <?php if ($product['MODEL'] !== '') { ?>
                <p class="belveb-shop__model"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_MODEL')) ?>: <?= htmlspecialcharsbx((string) $product['MODEL']) ?></p>
            <?php } ?>
            <?php
            $price = (int) $product['PRICE'];
            $sale = \Belveb\Shop\Catalog::sale($price, (int) $product['DISCOUNT']);
            ?>
            <p class="belveb-shop__prices">
                <?php if ($sale < $price) { ?>
                    <span class="belveb-shop__price-old"><?= htmlspecialcharsbx(\Belveb\Shop\Catalog::money($price, (string) $product['CURRENCY'])) ?></span>
                <?php } ?>
                <span class="belveb-shop__price"><?= htmlspecialcharsbx(\Belveb\Shop\Catalog::money($sale, (string) $product['CURRENCY'])) ?></span>
            </p>
            <?php
            $detailText = (string) ($product['DETAIL'] !== '' ? $product['DETAIL'] : $product['PREVIEW']);
            $detailType = (string) ($product['DETAIL'] !== '' ? ($product['DETAIL_TYPE'] ?? 'text') : ($product['PREVIEW_TYPE'] ?? 'text'));
            ?>
            <div class="belveb-shop__detail-text"><?= \Belveb\Shop\Catalog::rich($detailText, $detailType) ?></div>
            <button class="belveb-shop__order" type="button" data-shop-open><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_ORDER')) ?></button>
        </div>
    </article>
    <?php if ($arResult['RELATED'] !== []) { ?>
        <section class="belveb-shop__related">
            <h2 class="belveb-shop__related-title"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_RELATED')) ?></h2>
            <?php
            $arResult['ITEMS'] = $arResult['RELATED'];
            include __DIR__ . '/grid.php';
            ?>
        </section>
    <?php } ?>
    <?php if ($product['IMAGE'] !== '') { ?>
        <div class="belveb-shop__zoom" data-shop-zoom-view hidden>
            <button class="belveb-shop__zoom-close" type="button" data-shop-zoom-close aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_CLOSE')) ?>">&times;</button>
            <img src="<?= htmlspecialcharsbx((string) $product['IMAGE']) ?>" alt="<?= htmlspecialcharsbx((string) $product['NAME']) ?>">
        </div>
    <?php } ?>
    <div class="belveb-shop__popup" data-shop-popup hidden>
        <div class="belveb-shop__dialog" role="dialog" aria-modal="true" aria-labelledby="shop-order-title">
            <div class="belveb-shop__dialog-head">
                <div>
                    <p class="belveb-shop__dialog-title" id="shop-order-title"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_POPUP_TITLE')) ?></p>
                    <p class="belveb-shop__dialog-text"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_POPUP_TEXT')) ?></p>
                </div>
                <button class="belveb-shop__dialog-close" type="button" data-shop-close aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_CLOSE')) ?>">&times;</button>
            </div>
            <form class="belveb-shop__form" data-shop-form data-product="<?= (int) $product['ID'] ?>" data-required="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_REQUIRED')) ?>" data-email="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_EMAIL_ERROR')) ?>" data-failed="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_FAILED')) ?>" data-done="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_DONE')) ?>">
                <?= bitrix_sessid_post() ?>
                <label class="belveb-shop__field">
                    <span><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_FIO')) ?><span class="belveb-shop__star">*</span></span>
                    <input type="text" name="fio" value="<?= htmlspecialcharsbx((string) $buyer['FIO']) ?>" placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_FIO_PLACEHOLDER')) ?>" required>
                </label>
                <label class="belveb-shop__field">
                    <span><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_PHONE')) ?><span class="belveb-shop__star">*</span></span>
                    <input type="tel" name="phone" value="<?= htmlspecialcharsbx((string) $buyer['PHONE']) ?>" placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_PHONE_PLACEHOLDER')) ?>" required>
                </label>
                <label class="belveb-shop__field">
                    <span><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_EMAIL')) ?></span>
                    <input type="email" name="email" value="<?= htmlspecialcharsbx((string) $buyer['EMAIL']) ?>" placeholder="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_EMAIL_PLACEHOLDER')) ?>">
                </label>
                <p class="belveb-shop__form-error" data-shop-error hidden></p>
                <p class="belveb-shop__form-done" data-shop-done hidden></p>
                <div class="belveb-shop__dialog-actions">
                    <button class="belveb-shop__cancel" type="button" data-shop-close><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_CANCEL')) ?></button>
                    <button class="belveb-shop__submit" type="submit"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_ORDER')) ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
