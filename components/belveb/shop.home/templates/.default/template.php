<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array<string, mixed> $arResult */

$sections = is_array($arResult['SECTIONS'] ?? null) ? $arResult['SECTIONS'] : [];
$groups = is_array($arResult['GROUPS'] ?? null) ? $arResult['GROUPS'] : ['' => []];
if ($sections === [] && ($groups[''] ?? []) === []) {
    return;
}
?>
<section class="card belveb-home-shop" aria-labelledby="shop-title">
    <div class="belveb-home-shop__head">
        <div class="belveb-home-shop__intro">
            <div class="belveb-home-shop__brand">
                <span class="section-icon"><img src="<?= belvebTemplateImage('icon-bag.svg') ?>" width="24" height="24" alt=""></span>
                <h2 id="shop-title" class="section-title min-w-0"><?= GetMessage('BELVEB_HOME_SHOP') ?></h2>
            </div>
            <div class="belveb-home-shop__filters">
                <button type="button" class="belveb-home-shop__chip is-active" data-home-shop-section="" aria-pressed="true"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_HOME_ALL')) ?></button>
                <?php foreach ($sections as $section) { ?>
                    <button type="button" class="belveb-home-shop__chip" data-home-shop-section="<?= htmlspecialcharsbx((string) $section['CODE']) ?>" aria-pressed="false"><?= htmlspecialcharsbx((string) $section['NAME']) ?></button>
                <?php } ?>
            </div>
        </div>
        <a class="belveb-home-shop__all" href="/shop/"><?= GetMessage('BELVEB_HOME_SHOP_LINK') ?></a>
    </div>
    <?php foreach ($groups as $code => $cards) { ?>
        <div class="belveb-home-shop__cards<?= $code === '' ? '' : ' is-hidden' ?>" data-home-shop-panel="<?= htmlspecialcharsbx((string) $code) ?>"<?= $code === '' ? '' : ' hidden' ?>>
            <?php if ($cards === []) { ?>
                <p class="belveb-home-shop__empty"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_HOME_EMPTY')) ?></p>
            <?php } else { ?>
                <?php foreach ($cards as $item) { ?>
                    <a class="belveb-home-shop__card" href="<?= htmlspecialcharsbx((string) $item['URL']) ?>">
                        <?php if ($item['IMAGE'] !== '') { ?>
                            <img class="belveb-home-shop__photo" src="<?= htmlspecialcharsbx((string) $item['IMAGE']) ?>" width="82" height="82" alt="">
                        <?php } ?>
                        <?php
                        $price = (int) $item['PRICE'];
                        $sale = \Belveb\Shop\Catalog::sale($price, (int) $item['DISCOUNT']);
                        ?>
                        <span class="belveb-home-shop__copy">
                            <span class="belveb-home-shop__name"><?= htmlspecialcharsbx((string) $item['NAME']) ?></span>
                            <span class="belveb-home-shop__prices">
                                <?php if ($sale < $price) { ?>
                                    <span class="belveb-home-shop__price-old"><?= htmlspecialcharsbx(\Belveb\Shop\Catalog::money($price, (string) $item['CURRENCY'])) ?></span>
                                <?php } ?>
                                <span class="belveb-home-shop__price"><?= htmlspecialcharsbx(\Belveb\Shop\Catalog::money($sale, (string) $item['CURRENCY'])) ?></span>
                            </span>
                        </span>
                    </a>
                <?php } ?>
            <?php } ?>
        </div>
    <?php } ?>
</section>
