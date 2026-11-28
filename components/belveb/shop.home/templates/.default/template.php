<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array<string, mixed> $arResult */

if ($arResult['ITEMS'] === []) {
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
                <a class="belveb-home-shop__chip is-active" href="/shop/"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_HOME_ALL')) ?></a>
                <?php foreach ($arResult['SECTIONS'] as $section) { ?>
                    <a class="belveb-home-shop__chip" href="/shop/?section=<?= rawurlencode((string) $section['CODE']) ?>"><?= htmlspecialcharsbx((string) $section['NAME']) ?></a>
                <?php } ?>
            </div>
        </div>
        <a class="belveb-home-shop__all" href="/shop/"><?= GetMessage('BELVEB_HOME_SHOP_LINK') ?></a>
    </div>
    <div class="belveb-home-shop__cards">
        <?php foreach ($arResult['ITEMS'] as $item) { ?>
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
    </div>
</section>
