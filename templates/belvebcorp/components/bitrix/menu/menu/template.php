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
        'chevron' => !empty($item['IS_PARENT']),
    ];
}
if ($items === []) {
    return;
}

$mobile = ($arParams['VIEW'] ?? '') === 'mobile';
$label = htmlspecialcharsbx(GetMessage('BELVEB_MENU_LABEL'));
?>
<?php if ($mobile) { ?>
<nav class="site-menu-nav" aria-label="<?= $label ?>">
    <?php foreach ($items as $item) { ?>
        <a class="site-menu-link text-nav" href="<?= htmlspecialcharsbx($item['link']) ?>">
            <span><?= htmlspecialcharsbx($item['text']) ?></span>
            <?php if ($item['chevron']) { ?>
                <img src="<?= belvebTemplateImage('icon-chevron-menu.svg') ?>" width="20" height="20" alt="">
            <?php } ?>
        </a>
    <?php } ?>
</nav>
<?php } else { ?>
<nav class="ml-0 hidden min-w-0 items-center gap-3 lg:ml-8 lg:flex lg:shrink-0 lg:gap-[30px]" aria-label="<?= $label ?>">
    <?php foreach ($items as $item) { ?>
        <a class="text-nav items-center gap-[5px] whitespace-nowrap text-white<?= $item['chevron'] ? ' inline-flex' : '' ?>" href="<?= htmlspecialcharsbx($item['link']) ?>">
            <?= htmlspecialcharsbx($item['text']) ?>
            <?php if ($item['chevron']) { ?>
                <img src="<?= belvebTemplateImage('icon-chevron.svg') ?>" width="20" height="20" alt="">
            <?php } ?>
        </a>
    <?php } ?>
</nav>
<?php } ?>
