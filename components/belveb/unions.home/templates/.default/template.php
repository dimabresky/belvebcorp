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
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-union.svg') ?>" width="24" height="24" alt="">
            </span>
            <h2 id="belveb-home-unions-title"><?= GetMessage('BELVEB_UNIONS_HOME_TITLE') ?></h2>
        </div>
        <?php if ($listUrl !== '') { ?>
            <a class="belveb-home-unions__all" href="<?= htmlspecialcharsbx($listUrl) ?>">
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-help.svg') ?>" width="15" height="15" alt="">
                <?= GetMessage('BELVEB_UNIONS_HOME_JOIN') ?>
            </a>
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
</section>
