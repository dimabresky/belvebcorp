<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
?>
<nav class="site-footer-menu" aria-label="<?= GetMessage('BELVEB_FOOTER_MENU') ?>">
    <?php foreach (is_array($arResult) ? $arResult : [] as $item) {
        if (!is_array($item) || (int) ($item['DEPTH_LEVEL'] ?? 1) > 1) {
            continue;
        }
        $text = trim((string) ($item['TEXT'] ?? ''));
        $link = trim((string) ($item['LINK'] ?? ''));
        if ($text === '' || $link === '') {
            continue;
        }
        ?>
        <a href="<?= htmlspecialcharsbx($link) ?>"><?= htmlspecialcharsbx($text) ?></a>
    <?php } ?>
</nav>
