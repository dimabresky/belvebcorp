<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$sections = is_array($arResult['SECTIONS'] ?? null) ? $arResult['SECTIONS'] : [];
$groups = is_array($arResult['GROUPS'] ?? null) ? $arResult['GROUPS'] : ['' => []];
$folder = $this->GetFolder();
?>
<section class="belveb-home-discount" aria-labelledby="belveb-home-discount-title">
    <div class="belveb-home-discount__head">
        <div class="belveb-home-discount__intro">
            <span class="belveb-home-discount__icon"><img src="<?= htmlspecialcharsbx($folder . '/images/icon-sale.svg') ?>" width="24" height="24" alt=""></span>
            <h2 id="belveb-home-discount-title" class="belveb-home-discount__title"><?= GetMessage('BELVEB_DISCOUNT_HOME_TITLE') ?></h2>
            <div class="belveb-home-discount__filters">
                <button type="button" class="belveb-home-discount__chip is-active" data-home-discount-section="" aria-pressed="true"><?= GetMessage('BELVEB_DISCOUNT_HOME_ALL') ?></button>
                <?php foreach ($sections as $section) { ?>
                    <button type="button" class="belveb-home-discount__chip" data-home-discount-section="<?= htmlspecialcharsbx($section['CODE']) ?>" aria-pressed="false"><?= htmlspecialcharsbx($section['NAME']) ?></button>
                <?php } ?>
            </div>
        </div>
        <a class="belveb-home-discount__all" href="/discount/"><?= GetMessage('BELVEB_DISCOUNT_HOME_ALL_LINK') ?></a>
    </div>
    <?php foreach ($groups as $code => $cards) { ?>
        <div class="belveb-home-discount__cards<?= $code === '' ? '' : ' is-hidden' ?>" data-home-discount-panel="<?= htmlspecialcharsbx((string) $code) ?>"<?= $code === '' ? '' : ' hidden' ?>>
            <?php if ($cards === []) { ?>
                <p class="belveb-home-discount__empty"><?= GetMessage('BELVEB_DISCOUNT_HOME_EMPTY') ?></p>
            <?php } else { ?>
                <?php foreach ($cards as $card) { ?>
                    <a class="belveb-home-discount__card" href="<?= htmlspecialcharsbx($card['URL']) ?>">
                        <?php if ($card['LOGO'] !== '') { ?>
                            <img class="belveb-home-discount__logo" src="<?= htmlspecialcharsbx($card['LOGO']) ?>" width="60" height="60" alt="">
                        <?php } else { ?>
                            <span class="belveb-home-discount__logo"></span>
                        <?php } ?>
                        <span class="belveb-home-discount__copy">
                            <span class="belveb-home-discount__name"><?= htmlspecialcharsbx($card['ORGANIZATION']) ?></span>
                            <span class="belveb-home-discount__offer"><?= htmlspecialcharsbx($card['DISCOUNT']) ?></span>
                            <span class="belveb-home-discount__until"><?= htmlspecialcharsbx($card['UNTIL']) ?></span>
                        </span>
                    </a>
                <?php } ?>
            <?php } ?>
        </div>
    <?php } ?>
</section>
