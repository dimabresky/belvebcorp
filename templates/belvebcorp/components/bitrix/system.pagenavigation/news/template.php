<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if ((int) $arResult['NavPageCount'] < 2) {
    return;
}

$current = (int) $arResult['NavPageNomer'];
$count = (int) $arResult['NavPageCount'];
$path = (string) $arResult['sUrlPath'];
$query = (string) $arResult['NavQueryString'];
$query = (string) preg_replace('/(?:^|&(?:amp;)?)belveb_news_ajax(?:=[^&]*)?/', '', $query);
$query = (string) preg_replace('/^(?:&(?:amp;)?)+/', '', $query);
$nav = 'PAGEN_' . (int) $arResult['NavNum'];

$pageUrl = static function (int $page) use ($path, $query, $nav, $arResult): string {
    $save = ($arResult['bSavePage'] ?? false) == true;
    if ($page <= 1 && !$save) {
        return $path . ($query !== '' ? '?' . $query : '');
    }

    return $path . '?' . ($query !== '' ? $query . '&amp;' : '') . $nav . '=' . $page;
};

$pages = [1, $count, $current - 1, $current, $current + 1];
$pages = array_values(array_unique(array_filter($pages, static function (int $page) use ($count): bool {
    return $page >= 1 && $page <= $count;
})));
sort($pages);
?>
<nav class="belveb-news-pager" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_NEWS_PAGER')) ?>">
    <?php if ($current > 1) { ?>
        <a data-news-nav href="<?= $pageUrl($current - 1) ?>" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_NEWS_PAGER_PREV')) ?>">&lsaquo;</a>
    <?php } ?>
    <?php
    $previous = 0;
    foreach ($pages as $page) {
        if ($previous > 0 && $page - $previous > 1) {
            echo '<span>…</span>';
        }
        if ($page === $current) {
            echo '<span class="is-current">' . $page . '</span>';
        } else {
            echo '<a data-news-nav href="' . $pageUrl($page) . '">' . $page . '</a>';
        }
        $previous = $page;
    }
    ?>
    <?php if ($current < $count) { ?>
        <a data-news-nav href="<?= $pageUrl($current + 1) ?>" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_NEWS_PAGER_NEXT')) ?>">&rsaquo;</a>
    <?php } ?>
</nav>
