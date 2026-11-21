<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$date = (string) ($arResult['DISPLAY_ACTIVE_FROM'] ?? '');
?>
<article class="belveb-news-detail">
    <div class="belveb-news-detail__meta">
        <?php if (($arResult['NEWS_SECTION'] ?? '') !== '') { ?>
            <span class="belveb-news-detail__badge"><?= htmlspecialcharsbx($arResult['NEWS_SECTION']) ?></span>
        <?php } ?>
        <?php if ($date !== '') { ?>
            <time class="belveb-news-detail__date">
                <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><rect x="2.2" y="3.2" width="13.6" height="12.2" rx="2" fill="none" stroke="currentColor" stroke-width="1.4"/><path d="M2.2 7.2h13.6M6 2.2v2.4M12 2.2v2.4" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                <?= htmlspecialcharsbx($date) ?> <?= GetMessage('BELVEB_NEWS_YEAR_SUFFIX') ?>
            </time>
        <?php } ?>
        <span class="belveb-news-detail__views">
            <svg width="18" height="18" viewBox="0 0 20 20" aria-hidden="true"><path d="M1.8 10S4.6 4.6 10 4.6 18.2 10 18.2 10 15.4 15.4 10 15.4 1.8 10 1.8 10Z" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="10" cy="10" r="2.1" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
            <?= (int) ($arResult['NEWS_VIEWS'] ?? 0) ?>
        </span>
    </div>
    <?php if (($arResult['NEWS_AUTHOR'] ?? '') !== '') { ?>
        <p class="belveb-news-detail__author">
            <?php if (($arResult['NEWS_PHOTO'] ?? '') !== '') { ?>
                <img src="<?= htmlspecialcharsbx($arResult['NEWS_PHOTO']) ?>" alt="" width="25" height="25">
            <?php } else { ?>
                <span><?= htmlspecialcharsbx(mb_substr((string) $arResult['NEWS_AUTHOR'], 0, 1)) ?></span>
            <?php } ?>
            <?= htmlspecialcharsbx($arResult['NEWS_AUTHOR']) ?>
        </p>
    <?php } ?>
    <h2><?= htmlspecialcharsbx((string) ($arResult['NEWS_NAME'] ?? '')) ?></h2>
    <?php if (($arResult['NEWS_PICTURE'] ?? '') !== '') { ?>
        <img class="belveb-news-detail__photo" src="<?= htmlspecialcharsbx($arResult['NEWS_PICTURE']) ?>" alt="">
    <?php } ?>
    <div class="belveb-news-detail__text belveb-editor"><?= $arResult['NEWS_HTML'] ?></div>
</article>
