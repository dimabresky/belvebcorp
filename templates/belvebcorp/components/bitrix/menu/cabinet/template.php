<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$items = [];
foreach (is_array($arResult) ? $arResult : [] as $item) {
    if (!is_array($item)) {
        continue;
    }
    if ((int) ($item['DEPTH_LEVEL'] ?? 1) > 1) {
        continue;
    }
    $text = trim((string) ($item['TEXT'] ?? ''));
    $link = trim((string) ($item['LINK'] ?? ''));
    if ($text === '' || $link === '') {
        continue;
    }
    $items[] = [
        'text' => $text,
        'link' => $link,
        'current' => !empty($item['SELECTED']),
    ];
}
if ($items === []) {
    return;
}
?>
<nav class="flex min-h-[60px] flex-wrap items-center justify-center gap-[35px] rounded-[24px] bg-[#e7e7f0] px-[15px] py-2 shadow-[0px_1px_1.5px_rgba(5,8,17,0.3)]" aria-label="<?= GetMessage('BELVEB_PROFILE_TABS_LABEL') ?>">
    <?php foreach ($items as $item) { ?>
        <a
            class="<?= $item['current']
                ? 'inline-flex h-10 items-center justify-center rounded-[24px] bg-white px-3 text-[20px] font-medium leading-[15px] text-primary'
                : 'inline-flex h-10 items-center justify-center rounded-[24px] px-3 text-[20px] font-medium leading-[15px] text-foreground' ?>"
            href="<?= htmlspecialcharsbx($item['link']) ?>"
            <?= $item['current'] ? 'aria-current="page"' : '' ?>
        ><?= htmlspecialcharsbx($item['text']) ?></a>
    <?php } ?>
</nav>
