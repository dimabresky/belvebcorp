<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var array $arParams */

$items = [];
foreach (is_array($arResult) ? $arResult : [] as $item) {
    if (!is_array($item)) {
        continue;
    }
    $text = trim((string) ($item['TEXT'] ?? ''));
    $link = trim((string) ($item['LINK'] ?? ''));
    if ($text === '' || $link === '') {
        continue;
    }
    $entry = [
        'text' => $text,
        'link' => $link,
        'selected' => ($item['SELECTED'] ?? '') === 'Y',
    ];
    $level = (int) ($item['DEPTH_LEVEL'] ?? 1);
    if ($level > 2) {
        continue;
    }
    if ($level === 1) {
        $entry['children'] = [];
        $items[] = $entry;
        continue;
    }
    if ($items === []) {
        continue;
    }
    $items[count($items) - 1]['children'][] = $entry;
}
if ($items === []) {
    return;
}

$mobile = ($arParams['VIEW'] ?? '') === 'mobile';
$label = htmlspecialcharsbx(GetMessage('BELVEB_MENU_LABEL'));
$navClass = $mobile
    ? 'site-menu-nav'
    : 'site-nav ml-0 hidden min-w-0 items-center gap-3 lg:ml-8 lg:flex lg:shrink-0 lg:gap-[30px]';
?>
<nav class="<?= $navClass ?>" aria-label="<?= $label ?>">
    <?php foreach ($items as $item) {
        $children = $item['children'];
        $itemClass = 'site-nav-item' . ($item['selected'] ? ' is-selected' : '');
        ?>
        <div class="<?= $itemClass ?>">
            <a class="site-nav-link text-nav items-center gap-[5px] whitespace-nowrap<?= $mobile ? ' site-menu-link' : '' ?><?= $children !== [] ? ' inline-flex' : '' ?>" href="<?= htmlspecialcharsbx($item['link']) ?>"<?= $children !== [] ? ' aria-expanded="false"' : '' ?>>
                <span><?= htmlspecialcharsbx($item['text']) ?></span>
                <?php if ($children !== []) { ?>
                    <img src="<?= belvebTemplateImage($mobile ? 'icon-chevron-menu.svg' : 'icon-chevron.svg') ?>" width="20" height="20" alt="">
                <?php } ?>
            </a>
            <?php if ($children !== []) { ?>
                <div class="site-nav-drop">
                    <?php foreach ($children as $child) { ?>
                        <a class="<?= $child['selected'] ? 'is-selected' : '' ?>" href="<?= htmlspecialcharsbx($child['link']) ?>"><?= htmlspecialcharsbx($child['text']) ?></a>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</nav>
