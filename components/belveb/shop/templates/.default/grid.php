<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array<string, mixed> $arResult */

$iblockId = (int) ($arResult['IBLOCK_ID'] ?? 0);
?>
<div class="belveb-shop__grid" data-shop-grid>
    <?php if ($arResult['ITEMS'] === []) { ?>
        <p class="belveb-shop__empty"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_EMPTY')) ?></p>
    <?php } ?>
    <?php foreach ($arResult['ITEMS'] as $item) {
        $area = '';
        if (!empty($item['EDIT_LINK']) && $iblockId > 0) {
            $this->AddEditAction(
                $item['ID'],
                (string) $item['EDIT_LINK'],
                \CIBlock::GetArrayByID($iblockId, 'ELEMENT_EDIT')
            );
            $this->AddDeleteAction(
                $item['ID'],
                (string) ($item['DELETE_LINK'] ?? ''),
                \CIBlock::GetArrayByID($iblockId, 'ELEMENT_DELETE'),
                ['CONFIRM' => GetMessage('BELVEB_SHOP_DELETE_CONFIRM')]
            );
            $area = ' id="' . $this->GetEditAreaId($item['ID']) . '"';
        }
        ?>
        <article class="belveb-shop__card"<?= $area ?>>
            <a class="belveb-shop__media" href="<?= htmlspecialcharsbx((string) $item['URL']) ?>">
                <?php if ($item['IMAGE'] !== '') { ?>
                    <img src="<?= htmlspecialcharsbx((string) $item['IMAGE']) ?>" width="258" height="170" alt="">
                <?php } ?>
                <?php if ((int) $item['DISCOUNT'] > 0) { ?>
                    <span class="belveb-shop__discount">-<?= (int) $item['DISCOUNT'] ?>%</span>
                <?php } ?>
            </a>
            <div class="belveb-shop__body">
                <?php if ($item['SECTION_NAME'] !== '') { ?>
                    <span class="belveb-shop__badge"><?= htmlspecialcharsbx((string) $item['SECTION_NAME']) ?></span>
                <?php } ?>
                <h2 class="belveb-shop__name"><a href="<?= htmlspecialcharsbx((string) $item['URL']) ?>"><?= htmlspecialcharsbx((string) $item['NAME']) ?></a></h2>
                <?php if ($item['MODEL'] !== '') { ?>
                    <p class="belveb-shop__model"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_MODEL')) ?>: <?= htmlspecialcharsbx((string) $item['MODEL']) ?></p>
                <?php } ?>
                <?php
                $preview = \Belveb\Shop\Catalog::plain((string) $item['PREVIEW']);
                if ($preview !== '') { ?>
                    <p class="belveb-shop__preview"><?= $preview ?></p>
                <?php } ?>
                <?php
                $price = (int) $item['PRICE'];
                $sale = \Belveb\Shop\Catalog::sale($price, (int) $item['DISCOUNT']);
                ?>
                <p class="belveb-shop__prices">
                    <?php if ($sale < $price) { ?>
                        <span class="belveb-shop__price-old"><?= htmlspecialcharsbx(\Belveb\Shop\Catalog::money($price, (string) $item['CURRENCY'])) ?></span>
                    <?php } ?>
                    <span class="belveb-shop__price"><?= htmlspecialcharsbx(\Belveb\Shop\Catalog::money($sale, (string) $item['CURRENCY'])) ?></span>
                </p>
                <a class="belveb-shop__more" href="<?= htmlspecialcharsbx((string) $item['URL']) ?>"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_SHOP_MORE')) ?></a>
            </div>
        </article>
    <?php } ?>
</div>
