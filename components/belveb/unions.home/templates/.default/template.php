<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$listUrl = (string) ($arResult['LIST_URL'] ?? '');
$folder = $this->GetFolder();
?>
<section class="card belveb-home-unions" aria-labelledby="belveb-home-unions-title">
    <div class="belveb-home-unions__head">
        <div class="belveb-home-unions__heading">
            <span class="belveb-home-unions__icon">
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-union.svg') ?>" width="21" height="21" alt="">
            </span>
            <h2 id="belveb-home-unions-title"><?= GetMessage('BELVEB_UNIONS_HOME_TITLE') ?></h2>
        </div>
        <?php if ($listUrl !== '') { ?>
            <a class="belveb-home-unions__all" href="<?= htmlspecialcharsbx($listUrl) ?>"><?= GetMessage('BELVEB_UNIONS_HOME_ALL') ?></a>
        <?php } ?>
    </div>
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
                <span class="belveb-home-unions__mark" style="background-color: <?= htmlspecialcharsbx((string) ($item['BG'] ?? '#EEF2FF')) ?>">
                    <?php if (($item['ICON'] ?? '') !== '') { ?>
                        <img src="<?= htmlspecialcharsbx((string) $item['ICON']) ?>" alt="">
                    <?php } ?>
                </span>
                <span class="belveb-home-unions__copy">
                    <span class="belveb-home-unions__name"><?= htmlspecialcharsbx($short) ?></span>
                    <?php if ($name !== '' && $name !== $short) { ?>
                        <span class="belveb-home-unions__text"><?= htmlspecialcharsbx($name) ?></span>
                    <?php } ?>
                </span>
                <svg class="belveb-home-unions__chevron" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M6 12L10 8L6 4" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </<?= $tag ?>>
        <?php } ?>
        <div class="belveb-home-unions__event">
            <span class="belveb-home-unions__event-icon">
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-calendar.svg') ?>" width="18" height="18" alt="">
            </span>
            <span class="belveb-home-unions__event-copy">
                <span class="belveb-home-unions__event-meta"><?= GetMessage('BELVEB_UNIONS_HOME_EVENT_META') ?></span>
                <span class="belveb-home-unions__event-title"><?= GetMessage('BELVEB_UNIONS_HOME_EVENT_TITLE') ?></span>
                <span class="belveb-home-unions__event-date"><?= GetMessage('BELVEB_UNIONS_HOME_EVENT_DATE') ?></span>
            </span>
            <span class="belveb-home-unions__event-more"><?= GetMessage('BELVEB_UNIONS_HOME_EVENT_MORE') ?></span>
        </div>
    </div>
</section>
