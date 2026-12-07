<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var CBitrixComponentTemplate $this */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$popular = is_array($arResult['POPULAR'] ?? null) ? $arResult['POPULAR'] : [];
$sections = is_array($arResult['SECTIONS'] ?? null) ? $arResult['SECTIONS'] : [];
$date = (string) ($arResult['FILTER_DATE'] ?? 'all');
$sectionCode = (string) ($arResult['FILTER_SECTION'] ?? '');
$folder = (string) ($arResult['NEWS_FOLDER'] ?? '/news/');
if (!str_starts_with($folder, '/news')) {
    $folder = '/news/';
}
$dateQuery = $date === 'all' ? '' : '?date=' . rawurlencode($date);
$dates = [
    'all' => (string) GetMessage('BELVEB_NEWS_DATE_ALL'),
    'today' => (string) GetMessage('BELVEB_NEWS_DATE_TODAY'),
    'week' => (string) GetMessage('BELVEB_NEWS_DATE_WEEK'),
    'month' => (string) GetMessage('BELVEB_NEWS_DATE_MONTH'),
    'year' => (string) GetMessage('BELVEB_NEWS_DATE_YEAR'),
];
$dateLabel = $dates[$date] ?? $dates['all'];
$sectionLabel = (string) GetMessage('BELVEB_NEWS_SECTION_ALL');
foreach ($sections as $section) {
    if (($section['CODE'] ?? '') === $sectionCode) {
        $sectionLabel = (string) $section['NAME'];
    }
}
$hero = $popular[0] ?? null;
$list = array_slice($popular, 1);

$link = static function (array $card): string {
    $url = (string) ($card['URL'] ?? '');
    if ($url === '' || str_contains($url, '..') || !str_starts_with($url, '/news/')) {
        return '';
    }

    return $url;
};

$stats = static function (array $card, int $size, string $extra = ''): void {
    $liked = !empty($card['LIKED']) ? ' is-liked' : '';
    $class = 'belveb-news__stats' . ($extra !== '' ? ' ' . $extra : '');
    ?>
    <span class="<?= $class ?>">
        <span class="belveb-news__stat<?= $liked ?>">
            <img src="<?= belvebTemplateImage(!empty($card['LIKED']) ? 'news/icon-like-active.svg' : 'news/icon-like.svg') ?>" width="<?= $size ?>" height="<?= $size ?>" alt="">
            <span><?= (int) ($card['LIKES'] ?? 0) ?></span>
        </span>
        <span class="belveb-news__stat">
            <img src="<?= belvebTemplateImage('news/icon-comment.svg') ?>" width="<?= $size ?>" height="<?= $size ?>" alt="">
            <span><?= (int) ($card['COMMENTS'] ?? 0) ?></span>
        </span>
        <span class="belveb-news__stat">
            <img src="<?= belvebTemplateImage('news/icon-eye.svg') ?>" width="<?= $size ?>" height="<?= $size ?>" alt="">
            <span><?= (int) ($card['VIEWS'] ?? 0) ?></span>
        </span>
    </span>
    <?php
};
?>
<div class="belveb-news">
    <?php if (is_array($hero)) { ?>
        <section class="belveb-news__popular">
            <?php $heroUrl = $link($hero); ?>
            <a class="belveb-news__hero"<?= $heroUrl !== '' ? ' href="' . htmlspecialcharsbx($heroUrl) . '"' : '' ?>>
                <?php if ($hero['PICTURE'] !== '') { ?>
                    <img class="belveb-news__hero-photo" src="<?= htmlspecialcharsbx($hero['PICTURE']) ?>" alt="">
                <?php } ?>
                <span class="belveb-news__hero-shade"></span>
                <?php if ($hero['SECTION'] !== '') { ?>
                    <span class="belveb-news__badge belveb-news__badge--hero"><?= htmlspecialcharsbx($hero['SECTION']) ?></span>
                <?php } ?>
                <span class="belveb-news__hero-copy">
                    <?php if ($hero['DATE'] !== '') { ?>
                        <span class="belveb-news__hero-date"><?= htmlspecialcharsbx($hero['DATE']) ?> <?= GetMessage('BELVEB_NEWS_YEAR_SUFFIX') ?></span>
                    <?php } ?>
                    <span class="belveb-news__hero-title"><?= htmlspecialcharsbx($hero['NAME']) ?></span>
                </span>
                <span class="belveb-news__hero-foot">
                    <?php if ($hero['AUTHOR'] !== '') { ?>
                        <span class="belveb-news__author belveb-news__author--light">
                            <?php if ($hero['PHOTO'] !== '') { ?>
                                <img src="<?= htmlspecialcharsbx($hero['PHOTO']) ?>" alt="" width="25" height="25">
                            <?php } else { ?>
                                <span class="belveb-news__avatar"><?= htmlspecialcharsbx(mb_substr($hero['AUTHOR'], 0, 1)) ?></span>
                            <?php } ?>
                            <span><?= htmlspecialcharsbx($hero['AUTHOR']) ?></span>
                        </span>
                    <?php } ?>
                    <?php $stats($hero, 18, 'belveb-news__stats--light'); ?>
                </span>
            </a>
            <div class="belveb-news__side">
                <h2 class="belveb-news__side-title"><?= GetMessage('BELVEB_NEWS_POPULAR') ?></h2>
                <ul class="belveb-news__side-list">
                    <?php foreach ($list as $card) {
                        $url = $link($card);
                        ?>
                        <li>
                            <a class="belveb-news__side-item"<?= $url !== '' ? ' href="' . htmlspecialcharsbx($url) . '"' : '' ?>>
                                <span class="belveb-news__thumb">
                                    <?php if ($card['PICTURE'] !== '') { ?>
                                        <img src="<?= htmlspecialcharsbx($card['PICTURE']) ?>" alt="" width="130" height="87">
                                    <?php } ?>
                                </span>
                                <span>
                                    <?php if ($card['DATE'] !== '') { ?>
                                        <span class="belveb-news__side-date"><?= htmlspecialcharsbx($card['DATE']) ?> <?= GetMessage('BELVEB_NEWS_YEAR_SUFFIX') ?></span>
                                    <?php } ?>
                                    <span class="belveb-news__side-name" title="<?= htmlspecialcharsbx($card['NAME']) ?>"><?= htmlspecialcharsbx($card['NAME']) ?></span>
                                    <?php $stats($card, 15, 'belveb-news__stats--side'); ?>
                                </span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </section>
    <?php } ?>

    <section class="belveb-news__all">
        <h2><?= GetMessage('BELVEB_NEWS_ALL') ?></h2>
        <div class="belveb-news__filters" data-news-filters>
            <div class="belveb-news__filter">
                <button type="button" class="belveb-news__filter-button" data-news-toggle aria-expanded="false">
                    <span class="belveb-news__filter-caption">
                        <span><?= GetMessage('BELVEB_NEWS_DATE') ?></span>
                        <strong data-news-date-label><?= htmlspecialcharsbx($dateLabel) ?></strong>
                    </span>
                    <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </button>
                <ul class="belveb-news__menu" data-news-menu>
                    <?php foreach ($dates as $code => $label) {
                        $href = $folder . ($sectionCode !== '' ? rawurlencode($sectionCode) . '/' : '') . ($code === 'all' ? '' : '?date=' . rawurlencode($code));
                        ?>
                        <li><a data-news-nav data-news-date="<?= htmlspecialcharsbx($code) ?>" href="<?= htmlspecialcharsbx($href) ?>"<?= $code === $date ? ' aria-current="true"' : '' ?>><?= htmlspecialcharsbx($label) ?></a></li>
                    <?php } ?>
                </ul>
            </div>
            <div class="belveb-news__filter">
                <button type="button" class="belveb-news__filter-button" data-news-toggle aria-expanded="false">
                    <span class="belveb-news__filter-caption">
                        <span><?= GetMessage('BELVEB_NEWS_SECTION') ?></span>
                        <strong data-news-section-label><?= htmlspecialcharsbx($sectionLabel) ?></strong>
                    </span>
                    <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </button>
                <ul class="belveb-news__menu" data-news-menu>
                    <li><a data-news-nav data-news-section="" href="<?= htmlspecialcharsbx($folder . $dateQuery) ?>"<?= $sectionCode === '' ? ' aria-current="true"' : '' ?>><?= GetMessage('BELVEB_NEWS_SECTION_ALL') ?></a></li>
                    <?php foreach ($sections as $section) {
                        $code = (string) $section['CODE'];
                        $href = $folder . rawurlencode($code) . '/' . $dateQuery;
                        ?>
                        <li><a data-news-nav data-news-section="<?= htmlspecialcharsbx($code) ?>" href="<?= htmlspecialcharsbx($href) ?>"<?= $code === $sectionCode ? ' aria-current="true"' : '' ?>><?= htmlspecialcharsbx((string) $section['NAME']) ?></a></li>
                    <?php } ?>
                </ul>
            </div>
        </div>

        <div
            class="belveb-news__results"
            data-news-results
            data-date="<?= htmlspecialcharsbx($date) ?>"
            data-section="<?= htmlspecialcharsbx($sectionCode) ?>"
            data-date-label="<?= htmlspecialcharsbx($dateLabel) ?>"
            data-section-label="<?= htmlspecialcharsbx($sectionLabel) ?>"
        >
        <?php if ($items === []) { ?>
            <p class="belveb-news__empty"><?= GetMessage('BELVEB_NEWS_EMPTY') ?></p>
        <?php } else { ?>
            <div class="belveb-news__grid">
                <?php foreach ($items as $card) {
                    $url = $link($card);
                    $editId = '';
                    if ((int) $card['ID'] > 0 && $card['EDIT_LINK'] !== '') {
                        $this->AddEditAction(
                            $card['ID'],
                            $card['EDIT_LINK'],
                            CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_EDIT')
                        );
                        $this->AddDeleteAction(
                            $card['ID'],
                            $card['DELETE_LINK'],
                            CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_DELETE'),
                            ['CONFIRM' => GetMessage('BELVEB_NEWS_DELETE_CONFIRM')]
                        );
                        $editId = $this->GetEditAreaId($card['ID']);
                    }
                    ?>
                    <article class="belveb-news__card"<?= $editId !== '' ? ' id="' . htmlspecialcharsbx($editId) . '"' : '' ?>>
                        <<?= $url !== '' ? 'a' : 'div' ?> class="belveb-news__card-link"<?= $url !== '' ? ' href="' . htmlspecialcharsbx($url) . '"' : '' ?>>
                            <span class="belveb-news__card-photo">
                                <?php if ($card['PICTURE'] !== '') { ?>
                                    <img src="<?= htmlspecialcharsbx($card['PICTURE']) ?>" alt="">
                                <?php } ?>
                                <?php if ($card['SECTION'] !== '') { ?>
                                    <span class="belveb-news__badge"><?= htmlspecialcharsbx($card['SECTION']) ?></span>
                                <?php } ?>
                            </span>
                            <span class="belveb-news__card-body">
                                <?php if ($card['DATE'] !== '') { ?>
                                    <span class="belveb-news__card-date"><?= htmlspecialcharsbx($card['DATE']) ?> <?= GetMessage('BELVEB_NEWS_YEAR_SUFFIX') ?></span>
                                <?php } ?>
                                <h3 class="belveb-news__card-title" title="<?= htmlspecialcharsbx($card['NAME']) ?>"><?= htmlspecialcharsbx($card['NAME']) ?></h3>
                                <?php $stats($card, 20); ?>
                                <?php if ($url !== '') { ?>
                                    <span class="belveb-news__more"><?= GetMessage('BELVEB_NEWS_MORE') ?></span>
                                <?php } ?>
                            </span>
                        </<?= $url !== '' ? 'a' : 'div' ?>>
                    </article>
                <?php } ?>
            </div>
            <?= $arResult['NAV_STRING'] ?>
        <?php } ?>
        </div>
    </section>
</div>
