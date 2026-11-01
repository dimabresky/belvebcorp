<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if ($arResult['bDescPageNumbering'] === true) {
    return;
}

$pageCount = (int) ($arResult['NavPageCount'] ?? 0);
$current = (int) ($arResult['NavPageNomer'] ?? 0);
if ($pageCount < 2 || $current < 1) {
    return;
}

$navNum = (int) ($arResult['NavNum'] ?? 1);
$start = (int) ($arResult['nStartPage'] ?? 1);
$end = (int) ($arResult['nEndPage'] ?? $pageCount);
$path = htmlspecialcharsbx((string) ($arResult['sUrlPath'] ?? ''));
$query = (string) ($arResult['NavQueryString'] ?? '');
$savePage = (bool) ($arResult['bSavePage'] ?? false);
if ($start < 1) {
    $start = 1;
}
if ($end > $pageCount) {
    $end = $pageCount;
}

$href = static function (int $page) use ($path, $query, $navNum, $savePage): string {
    if ($page <= 1 && !$savePage) {
        return $query === '' ? $path : $path . '?' . $query;
    }
    $prefix = $query === '' ? '' : $query . '&amp;';

    return $path . '?' . $prefix . 'PAGEN_' . $navNum . '=' . $page;
};
?>
<nav class="mt-5 flex flex-wrap items-center gap-2" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_CHARITY_PAGES')) ?>">
    <?php for ($page = $start; $page <= $end; $page++) {
        if ($page === $current) { ?>
            <span class="inline-flex h-[35px] items-center justify-center rounded-full bg-[#6177f3] px-3 text-[15px] font-medium text-white" aria-current="page"><?= $page ?></span>
        <?php } else { ?>
            <a class="inline-flex h-[35px] items-center justify-center rounded-full px-3 text-[15px] text-[#333740]" href="<?= $href($page) ?>"><?= $page ?></a>
        <?php }
    } ?>
</nav>
