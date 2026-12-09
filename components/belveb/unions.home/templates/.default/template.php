<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$guest = !empty($arResult['GUEST']);
$items = $guest ? [] : (is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : []);
$listUrl = (string) ($arResult['LIST_URL'] ?? '');
$authUrl = (string) ($arResult['AUTH_URL'] ?? '/auth/?backurl=' . rawurlencode('/'));
$folder = $this->GetFolder();
$lockIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-lock.svg';
$enterIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-enter.svg';
$placeholderCount = 5;
?>
<section class="card belveb-home-unions" aria-labelledby="belveb-home-unions-title">
    <div class="belveb-home-unions__head">
        <div class="belveb-home-unions__heading">
            <span class="belveb-home-unions__icon">
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-union.svg') ?>" width="24" height="24" alt="">
            </span>
            <h2 id="belveb-home-unions-title"><?= GetMessage('BELVEB_UNIONS_HOME_TITLE') ?></h2>
        </div>
        <?php if ($listUrl !== '') { ?>
            <?php if ($guest) { ?>
                <button type="button" class="belveb-home-unions__all is-locked" disabled>
                    <img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="16" height="16" alt="">
                    <?= GetMessage('BELVEB_UNIONS_HOME_JOIN') ?>
                </button>
            <?php } else { ?>
                <a class="belveb-home-unions__all" href="<?= htmlspecialcharsbx($listUrl) ?>"><?= GetMessage('BELVEB_UNIONS_HOME_JOIN') ?></a>
            <?php } ?>
        <?php } ?>
    </div>
    <?php if ($guest) { ?>
        <div class="belveb-home-unions__plate">
            <span class="belveb-home-unions__lock">
                <img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="22" height="22" alt="">
            </span>
            <span class="belveb-home-unions__plate-copy">
                <span class="belveb-home-unions__plate-title"><?= GetMessage('BELVEB_UNIONS_HOME_DENIED_TITLE') ?></span>
                <span class="belveb-home-unions__plate-text"><?= GetMessage('BELVEB_UNIONS_HOME_DENIED_TEXT') ?></span>
            </span>
            <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" href="<?= htmlspecialcharsbx($authUrl) ?>">
                <img src="<?= htmlspecialcharsbx($enterIcon) ?>" width="25" height="25" alt="">
                <?= GetMessage('BELVEB_UNIONS_HOME_LOGIN') ?>
            </a>
        </div>
        <div class="belveb-home-unions__grid is-inert" aria-hidden="true">
            <?php for ($n = 0; $n < $placeholderCount; $n++) { ?>
                <div class="belveb-home-unions__item is-ghost">
                    <span class="belveb-home-unions__bar is-mark"></span>
                    <span class="belveb-home-unions__bar is-name"></span>
                    <span class="belveb-home-unions__bar is-text"></span>
                    <span class="belveb-home-unions__bar is-more"></span>
                </div>
            <?php } ?>
        </div>
    <?php } else { ?>
        <?php if ($items === []) { ?>
            <p class="belveb-home-unions__empty"><?= GetMessage('BELVEB_UNIONS_HOME_EMPTY') ?></p>
        <?php } ?>
        <div class="belveb-home-unions__grid">
            <?php foreach ($items as $item) {
                $url = (string) ($item['URL'] ?? '');
                $tag = $url !== '' ? 'a' : 'div';
                $name = (string) ($item['NAME'] ?? '');
                $short = (string) ($item['SHORT'] ?? '');
                ?>
                <<?= $tag ?> class="belveb-home-unions__item"<?= $url !== '' ? ' href="' . htmlspecialcharsbx($url) . '"' : '' ?>>
                    <span class="belveb-home-unions__mark">
                        <?php if (($item['ICON'] ?? '') !== '') { ?>
                            <img src="<?= htmlspecialcharsbx((string) $item['ICON']) ?>" alt="">
                        <?php } ?>
                    </span>
                    <span class="belveb-home-unions__name"><?= htmlspecialcharsbx($short) ?></span>
                    <?php if ($name !== '' && $name !== $short) { ?>
                        <span class="belveb-home-unions__text"><?= htmlspecialcharsbx($name) ?></span>
                    <?php } ?>
                    <?php if ($url !== '') { ?>
                        <span class="belveb-home-unions__more">
                            <?= GetMessage('BELVEB_UNIONS_HOME_MORE') ?>
                            <img src="<?= htmlspecialcharsbx($folder . '/images/icon-more.svg') ?>" width="13" height="13" alt="">
                        </span>
                    <?php } ?>
                </<?= $tag ?>>
            <?php } ?>
        </div>
    <?php } ?>
</section>