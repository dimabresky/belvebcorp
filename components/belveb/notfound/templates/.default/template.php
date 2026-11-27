<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
?>
<section class="belveb-404">
    <p class="belveb-404__watermark" aria-hidden="true"><?= htmlspecialcharsbx($arResult['CODE']) ?></p>
    <div class="belveb-404__body">
        <h1 class="belveb-404__title">
            <span class="belveb-404__code"><?= htmlspecialcharsbx($arResult['CODE']) ?></span>
            <span class="belveb-404__rule" aria-hidden="true"></span>
            <span class="belveb-404__name"><?= htmlspecialcharsbx($arResult['TITLE']) ?></span>
        </h1>
        <?php if ($arResult['TEXT'] !== '') { ?>
            <p class="belveb-404__text"><?= htmlspecialcharsbx($arResult['TEXT']) ?></p>
        <?php } ?>
        <?php if ($arResult['BUTTON_TEXT'] !== '' && $arResult['BUTTON_LINK'] !== '') { ?>
            <a class="belveb-404__button" href="<?= htmlspecialcharsbx($arResult['BUTTON_LINK']) ?>"><?= htmlspecialcharsbx($arResult['BUTTON_TEXT']) ?></a>
        <?php } ?>
    </div>
</section>
