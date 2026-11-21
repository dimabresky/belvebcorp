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
    $params = is_array($item['PARAMS'] ?? null) ? $item['PARAMS'] : [];
    $icon = trim((string) ($params['ICON'] ?? ''));
    $items[] = [
        'text' => $text,
        'link' => $link,
        'current' => !empty($item['SELECTED']),
        'icon' => $icon,
        'width' => trim((string) ($params['WIDTH'] ?? '16')),
        'height' => trim((string) ($params['HEIGHT'] ?? '16')),
    ];
}
if ($items === []) {
    return;
}
?>
<nav class="employers-menu mt-4" aria-label="<?= GetMessage('BELVEB_EMPLOYERS_TABS_LABEL') ?>">
    <div class="employers-menu__row" data-employers-menu>
    <?php foreach ($items as $item) { ?>
        <a
            class="<?= $item['current']
                ? 'inline-flex shrink-0 items-center justify-center gap-1 whitespace-nowrap border-b-[1.333px] border-[#1a68ff] p-3 text-[15px] font-medium leading-[18px] text-foreground'
                : 'inline-flex shrink-0 items-center justify-center gap-1 whitespace-nowrap border-b-[1.333px] border-heading p-3 text-[15px] font-medium leading-[18px] text-muted' ?>"
            href="<?= htmlspecialcharsbx($item['link']) ?>"
            <?= $item['current'] ? 'aria-current="page"' : '' ?>
        >
            <?php if ($item['icon'] !== '') { ?>
                <span class="inline-flex size-4 shrink-0 items-center justify-center">
                    <img src="<?= belvebTemplateImage($item['icon']) ?>" width="<?= htmlspecialcharsbx($item['width']) ?>" height="<?= htmlspecialcharsbx($item['height']) ?>" alt="">
                </span>
            <?php } ?>
            <?= htmlspecialcharsbx($item['text']) ?>
        </a>
    <?php } ?>
    </div>
</nav>
