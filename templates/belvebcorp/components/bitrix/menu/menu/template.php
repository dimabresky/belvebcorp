<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
/** @var array $arParams */

$menuSelected = static function (array $item): bool {
    $flag = $item['SELECTED'] ?? false;

    return $flag === true || $flag === 'Y' || $flag === 1 || $flag === '1';
};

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
        'selected' => $menuSelected($item),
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
    <?php if (!$mobile) { ?><div class="site-nav-track"><?php } ?>
    <?php foreach ($items as $item) {
        $children = $item['children'];
        $selected = $item['selected'];
        foreach ($children as $child) {
            if (!empty($child['selected'])) {
                $selected = true;
                break;
            }
        }
        $itemClass = 'site-nav-item' . ($selected ? ' is-selected' : '');
        ?>
        <div class="<?= $itemClass ?>">
            <a class="site-nav-link text-nav items-center gap-[5px] whitespace-nowrap<?= $mobile ? ' site-menu-link' : '' ?><?= $children !== [] ? ' inline-flex' : '' ?>" href="<?= htmlspecialcharsbx($item['link']) ?>"<?= $children !== [] ? ' aria-expanded="false"' : '' ?>>
                <span><?= htmlspecialcharsbx($item['text']) ?></span>
                <?php if ($children !== []) { ?>
                    <?php if ($mobile) { ?>
                        <img src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
                    <?php } else { ?>
                        <svg class="site-nav-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M14.7619 7.5L10 12.5L5.2381 7.5" stroke="currentColor" stroke-width="1.42857" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    <?php } ?>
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
    <?php if (!$mobile) { ?>
    </div>
    <div class="site-nav-more" hidden>
        <button type="button" class="site-nav-more__button" aria-expanded="false" aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_MENU_MORE')) ?>">...</button>
        <div class="site-nav-more__drop"></div>
    </div>
    <?php } ?>
</nav>
