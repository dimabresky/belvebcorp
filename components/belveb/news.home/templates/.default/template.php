<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$guest = !empty($arResult['GUEST']);
$listUrl = (string) ($arResult['LIST_URL'] ?? '/news/');
$authUrl = (string) ($arResult['AUTH_URL'] ?? '/auth/?backurl=' . rawurlencode('/'));
$lockIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-lock.svg';
$enterIcon = '/local/components/belveb/home.employees/templates/.default/images/icon-enter.svg';

if ($guest) {
    ?>
<section class="belveb-home-news is-guest" aria-labelledby="belveb-home-news-title" data-home-news-guest>
    <div class="belveb-home-news__main">
        <div class="belveb-home-news__head">
            <h2 id="belveb-home-news-title" class="belveb-home-news__heading"><?= GetMessage('BELVEB_NEWS_HOME_TITLE') ?></h2>
            <div class="belveb-home-news__filters is-off" aria-hidden="true">
                <button type="button" class="belveb-home-news__chip is-active" disabled><?= GetMessage('BELVEB_NEWS_HOME_ALL') ?></button>
            </div>
        </div>
        <div class="belveb-home-news__plate">
            <span class="belveb-home-news__lock"><img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="22" height="22" alt=""></span>
            <span class="belveb-home-news__plate-copy">
                <span class="belveb-home-news__plate-title"><?= GetMessage('BELVEB_NEWS_HOME_DENIED_TITLE') ?></span>
                <span class="belveb-home-news__plate-text"><?= GetMessage('BELVEB_NEWS_HOME_DENIED_TEXT') ?></span>
            </span>
            <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" href="<?= htmlspecialcharsbx($authUrl) ?>">
                <img src="<?= htmlspecialcharsbx($enterIcon) ?>" width="25" height="25" alt="">
                <?= GetMessage('BELVEB_NEWS_HOME_LOGIN') ?>
            </a>
        </div>
        <div class="belveb-home-news__cards is-inert" aria-hidden="true">
            <?php for ($n = 0; $n < 2; $n++) { ?>
                <div class="belveb-home-news__card is-ghost">
                    <span class="belveb-home-news__bar is-photo"></span>
                    <span class="belveb-home-news__bar is-line"></span>
                    <span class="belveb-home-news__bar is-line is-short"></span>
                </div>
            <?php } ?>
        </div>
    </div>
    <aside class="belveb-home-news__popular is-inert" aria-hidden="true">
        <h3 class="belveb-home-news__popular-title"><?= GetMessage('BELVEB_NEWS_HOME_POPULAR') ?></h3>
        <div class="belveb-home-news__popular-list">
            <?php for ($n = 0; $n < 3; $n++) { ?>
                <div class="belveb-home-news__popular-item is-ghost">
                    <span class="belveb-home-news__bar is-popular"></span>
                    <span class="belveb-home-news__bar is-date"></span>
                </div>
            <?php } ?>
        </div>
        <button type="button" class="belveb-home-news__all is-locked" disabled>
            <img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="16" height="16" alt="">
            <?= GetMessage('BELVEB_NEWS_HOME_ALL') ?>
        </button>
    </aside>
</section>
    <?php
    return;
}

$sections = is_array($arResult['SECTIONS'] ?? null) ? $arResult['SECTIONS'] : [];
$groups = is_array($arResult['GROUPS'] ?? null) ? $arResult['GROUPS'] : [];
$popular = is_array($arResult['POPULAR'] ?? null) ? $arResult['POPULAR'] : [];
$year = GetMessage('BELVEB_NEWS_HOME_YEAR');
?>
<section class="belveb-home-news" aria-labelledby="belveb-home-news-title">
    <div class="belveb-home-news__main">
        <div class="belveb-home-news__head">
            <h2 id="belveb-home-news-title" class="belveb-home-news__heading"><?= GetMessage('BELVEB_NEWS_HOME_TITLE') ?></h2>
            <div class="belveb-home-news__filters">
                <button type="button" class="belveb-home-news__chip is-active" data-home-news-section="" aria-pressed="true"><?= GetMessage('BELVEB_NEWS_HOME_ALL') ?></button>
                <?php foreach ($sections as $section) { ?>
                    <button type="button" class="belveb-home-news__chip" data-home-news-section="<?= htmlspecialcharsbx($section['CODE']) ?>" aria-pressed="false"><?= htmlspecialcharsbx($section['NAME']) ?></button>
                <?php } ?>
            </div>
        </div>
        <?php foreach ($groups as $code => $cards) { ?>
            <div class="belveb-home-news__cards<?= $code !== '' ? ' is-hidden' : '' ?>" data-home-news-panel="<?= htmlspecialcharsbx((string) $code) ?>"<?= $code !== '' ? ' hidden' : '' ?>>
                <?php if ($cards === []) { ?>
                    <p class="belveb-home-news__empty"><?= GetMessage('BELVEB_NEWS_HOME_EMPTY') ?></p>
                <?php } ?>
                <?php foreach ($cards as $card) {
                    $url = (string) ($card['URL'] ?? '');
                    $tag = $url !== '' ? 'a' : 'div';
                    $author = (string) ($card['AUTHOR'] ?? '');
                    $initial = $author !== '' ? mb_substr($author, 0, 1) : '';
                    ?>
                    <<?= $tag ?> class="belveb-home-news__card"<?= $url !== '' ? ' href="' . htmlspecialcharsbx($url) . '"' : '' ?>>
                        <?php if (($card['PICTURE'] ?? '') !== '') { ?>
                            <img class="belveb-home-news__photo" src="<?= htmlspecialcharsbx($card['PICTURE']) ?>" alt="">
                        <?php } ?>
                        <?php if (($card['SECTION'] ?? '') !== '') { ?>
                            <span class="belveb-home-news__badge"><?= htmlspecialcharsbx($card['SECTION']) ?></span>
                        <?php } ?>
                        <span class="belveb-home-news__shade"></span>
                        <span class="belveb-home-news__copy">
                            <?php if (($card['DATE'] ?? '') !== '') { ?>
                                <span class="belveb-home-news__date"><?= htmlspecialcharsbx($card['DATE']) ?> <?= $year ?></span>
                            <?php } ?>
                            <span class="belveb-home-news__title"><?= htmlspecialcharsbx((string) ($card['NAME'] ?? '')) ?></span>
                            <span class="belveb-home-news__foot">
                                <?php if ($author !== '') { ?>
                                    <span class="belveb-home-news__author">
                                        <?php if (($card['PHOTO'] ?? '') !== '') { ?>
                                            <img src="<?= htmlspecialcharsbx($card['PHOTO']) ?>" width="25" height="25" alt="">
                                        <?php } else { ?>
                                            <span class="belveb-home-news__initial"><?= htmlspecialcharsbx($initial) ?></span>
                                        <?php } ?>
                                        <?= htmlspecialcharsbx($author) ?>
                                    </span>
                                <?php } ?>
                                <span class="belveb-home-news__views">
                                    <svg width="15" viewBox="0 0 13.0161 9.75" fill="none" aria-hidden="true"><path d="M12.294 5.52375C12.5902 5.13688 12.5902 4.61375 12.294 4.22625C11.3608 3.00812 9.12209 0.5 6.50834 0.5C3.89459 0.5 1.65584 3.00812 0.722711 4.22625C0.578371 4.4117 0.5 4.64 0.5 4.875C0.5 5.11 0.578371 5.3383 0.722711 5.52375C1.65584 6.74188 3.89459 9.25 6.50834 9.25C9.12209 9.25 11.3608 6.74188 12.294 5.52375Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.50781 6.75C7.54335 6.75 8.38281 5.91053 8.38281 4.875C8.38281 3.83947 7.54335 3 6.50781 3C5.47228 3 4.63281 3.83947 4.63281 4.875C4.63281 5.91053 5.47228 6.75 6.50781 6.75Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span class="belveb-home-news__count"><?= (int) ($card['VIEWS'] ?? 0) ?></span>
                                </span>
                            </span>
                        </span>
                    </<?= $tag ?>>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <aside class="belveb-home-news__popular">
        <h3 class="belveb-home-news__popular-title"><?= GetMessage('BELVEB_NEWS_HOME_POPULAR') ?></h3>
        <div class="belveb-home-news__popular-list">
            <?php foreach ($popular as $item) {
                $url = (string) ($item['URL'] ?? '');
                $tag = $url !== '' ? 'a' : 'div';
                ?>
                <<?= $tag ?> class="belveb-home-news__popular-item"<?= $url !== '' ? ' href="' . htmlspecialcharsbx($url) . '"' : '' ?>>
                    <span class="belveb-home-news__popular-name"><?= htmlspecialcharsbx((string) ($item['NAME'] ?? '')) ?></span>
                    <?php if (($item['DATE'] ?? '') !== '') { ?>
                        <span class="belveb-home-news__popular-date"><?= htmlspecialcharsbx($item['DATE']) ?> <?= $year ?></span>
                    <?php } ?>
                </<?= $tag ?>>
            <?php } ?>
        </div>
        <a class="belveb-home-news__all" href="<?= htmlspecialcharsbx($listUrl) ?>"><?= GetMessage('BELVEB_NEWS_HOME_ALL') ?></a>
    </aside>
</section>