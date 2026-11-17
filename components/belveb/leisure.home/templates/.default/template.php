<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$cards = is_array($arResult['CARDS'] ?? null) ? $arResult['CARDS'] : [];
$listUrl = (string) ($arResult['LIST_URL'] ?? '/leisure/');
$folder = $this->GetFolder();
?>
<section class="belveb-home-leisure" aria-labelledby="belveb-home-leisure-title">
    <div class="belveb-home-leisure__head">
        <div class="belveb-home-leisure__intro">
            <span class="belveb-home-leisure__icon"><img src="<?= htmlspecialcharsbx($folder . '/images/icon-mask.svg') ?>" width="21" height="22" alt=""></span>
            <h2 id="belveb-home-leisure-title" class="belveb-home-leisure__title"><?= GetMessage('BELVEB_LEISURE_HOME_TITLE') ?></h2>
        </div>
        <a class="belveb-home-leisure__all" href="<?= htmlspecialcharsbx($listUrl) ?>"><?= GetMessage('BELVEB_LEISURE_HOME_ALL') ?></a>
    </div>
    <?php if ($cards === []) { ?>
        <p class="belveb-home-leisure__empty"><?= GetMessage('BELVEB_LEISURE_HOME_EMPTY') ?></p>
    <?php } else { ?>
        <div class="belveb-home-leisure__cards">
            <?php foreach ($cards as $card) {
                if (!is_array($card)) {
                    continue;
                }
                $url = (string) ($card['URL'] ?? '');
                ?>
                <article class="belveb-home-leisure__card">
                    <?php if ($url !== '') { ?>
                        <a class="belveb-home-leisure__media" href="<?= htmlspecialcharsbx($url) ?>">
                    <?php } else { ?>
                        <div class="belveb-home-leisure__media">
                    <?php } ?>
                        <?php if (($card['PHOTO'] ?? '') !== '') { ?>
                            <img class="belveb-home-leisure__photo" src="<?= htmlspecialcharsbx($card['PHOTO']) ?>" alt="">
                        <?php } ?>
                        <?php if (($card['SECTION'] ?? '') !== '') { ?>
                            <span class="belveb-home-leisure__badge"><?= htmlspecialcharsbx($card['SECTION']) ?></span>
                        <?php } ?>
                    <?php if ($url !== '') { ?>
                        </a>
                    <?php } else { ?>
                        </div>
                    <?php } ?>
                    <div class="belveb-home-leisure__body">
                        <?php if ($url !== '') { ?>
                            <a class="belveb-home-leisure__name" href="<?= htmlspecialcharsbx($url) ?>"><?= htmlspecialcharsbx((string) ($card['NAME'] ?? '')) ?></a>
                        <?php } else { ?>
                            <h3 class="belveb-home-leisure__name"><?= htmlspecialcharsbx((string) ($card['NAME'] ?? '')) ?></h3>
                        <?php } ?>
                        <?php if (($card['WHEN'] ?? '') !== '') { ?>
                            <p class="belveb-home-leisure__when">
                                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-date.svg') ?>" width="15" height="15" alt="">
                                <span><?= htmlspecialcharsbx($card['WHEN']) ?></span>
                            </p>
                        <?php } ?>
                        <?php if (($card['PLACE'] ?? '') !== '') { ?>
                            <p class="belveb-home-leisure__place">
                                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-pin.svg') ?>" width="16" height="13" alt="">
                                <span><?= htmlspecialcharsbx($card['PLACE']) ?></span>
                            </p>
                        <?php } ?>
                        <?php if ($url !== '') { ?>
                            <a class="belveb-home-leisure__button" href="<?= htmlspecialcharsbx($url) ?>"><?= GetMessage('BELVEB_LEISURE_HOME_MORE') ?></a>
                        <?php } ?>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
