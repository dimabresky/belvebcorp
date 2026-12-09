<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$guest = !empty($arResult['GUEST']);
$sections = $guest ? [] : (is_array($arResult['SECTIONS'] ?? null) ? $arResult['SECTIONS'] : []);
$groups = $guest ? [] : (is_array($arResult['GROUPS'] ?? null) ? $arResult['GROUPS'] : ['' => []]);
$authUrl = (string) ($arResult['AUTH_URL'] ?? '/auth/?backurl=' . rawurlencode('/'));
$folder = $this->GetFolder();
$lockIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-lock.svg';
$enterIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-enter.svg';
?>
<section class="belveb-home-discount<?= $guest ? ' is-guest' : '' ?>" aria-labelledby="belveb-home-discount-title"<?= $guest ? ' data-home-discount-guest="Y"' : '' ?>>
    <div class="belveb-home-discount__head">
        <div class="belveb-home-discount__intro">
            <span class="belveb-home-discount__icon"><img src="<?= htmlspecialcharsbx($folder . '/images/icon-sale.svg') ?>" width="24" height="24" alt=""></span>
            <h2 id="belveb-home-discount-title" class="belveb-home-discount__title"><?= GetMessage('BELVEB_DISCOUNT_HOME_TITLE') ?></h2>
            <div class="belveb-home-discount__filters<?= $guest ? ' is-off' : '' ?>">
                <button type="button" class="belveb-home-discount__chip is-active" data-home-discount-section="" aria-pressed="true" <?= $guest ? 'disabled' : '' ?>><?= GetMessage('BELVEB_DISCOUNT_HOME_ALL') ?></button>
                <?php foreach ($sections as $section) { ?>
                    <button type="button" class="belveb-home-discount__chip" data-home-discount-section="<?= htmlspecialcharsbx($section['CODE']) ?>" aria-pressed="false"><?= htmlspecialcharsbx($section['NAME']) ?></button>
                <?php } ?>
            </div>
        </div>
        <?php if ($guest) { ?>
            <button type="button" class="belveb-home-discount__all is-locked" disabled>
                <img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="16" height="16" alt="">
                <?= GetMessage('BELVEB_DISCOUNT_HOME_ALL_LINK') ?>
            </button>
        <?php } else { ?>
            <a class="belveb-home-discount__all" href="/discount/"><?= GetMessage('BELVEB_DISCOUNT_HOME_ALL_LINK') ?></a>
        <?php } ?>
    </div>
    <?php if ($guest) { ?>
        <div class="belveb-home-discount__plate">
            <span class="belveb-home-discount__lock"><img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="22" height="22" alt=""></span>
            <span class="belveb-home-discount__plate-copy">
                <span class="belveb-home-discount__plate-title"><?= GetMessage('BELVEB_DISCOUNT_HOME_DENIED_TITLE') ?></span>
                <span class="belveb-home-discount__plate-text"><?= GetMessage('BELVEB_DISCOUNT_HOME_DENIED_TEXT') ?></span>
            </span>
            <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" href="<?= htmlspecialcharsbx($authUrl) ?>">
                <img src="<?= htmlspecialcharsbx($enterIcon) ?>" width="25" height="25" alt="">
                <?= GetMessage('BELVEB_DISCOUNT_HOME_LOGIN') ?>
            </a>
        </div>
        <div class="belveb-home-discount__cards is-inert" aria-hidden="true">
            <?php for ($n = 0; $n < 4; $n++) { ?>
                <div class="belveb-home-discount__card is-ghost">
                    <span class="belveb-home-discount__bar is-logo"></span>
                    <span class="belveb-home-discount__copy">
                        <span class="belveb-home-discount__bar is-name"></span>
                        <span class="belveb-home-discount__bar is-offer"></span>
                        <span class="belveb-home-discount__bar is-until"></span>
                    </span>
                </div>
            <?php } ?>
        </div>
    <?php } else { ?>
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
    <?php } ?>
</section>