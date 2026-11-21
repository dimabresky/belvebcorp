<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$items = [];
foreach (is_array($arResult) ? $arResult : [] as $item) {
    if (!is_array($item) || (int) ($item['DEPTH_LEVEL'] ?? 1) > 1) {
        continue;
    }
    $text = trim((string) ($item['TEXT'] ?? ''));
    $link = trim((string) ($item['LINK'] ?? ''));
    if ($text === '' || $link === '') {
        continue;
    }
    $items[] = ['text' => $text, 'link' => $link];
}
if ($items === []) {
    return;
}
?>
<nav class="belveb-section-menu" aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_SECTION_MENU')) ?>">
    <?php foreach ($items as $item) { ?>
        <a class="belveb-section-menu__link" href="<?= htmlspecialcharsbx($item['link']) ?>"><?= htmlspecialcharsbx($item['text']) ?></a>
    <?php } ?>
</nav>
