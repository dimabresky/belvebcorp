<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$subtitle = \Belveb\Landing\Values::text($data['subtitle'] ?? '', 240);
$text = \Belveb\Landing\Values::text($data['text'] ?? '', 2000);
$items = [];
$index = 0;
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 8) as $row) {
    $index++;
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 160);
    $sort = \Belveb\Landing\Values::text($row['sort'] ?? '', 8);
    if ($name === '') {
        continue;
    }
    $items[] = [
        'SORT' => preg_match('/^\d+$/', $sort) === 1 ? (int) $sort : PHP_INT_MAX,
        'INDEX' => $index,
        'NAME' => $name,
        'STYLE' => \Belveb\Landing\Values::vars([
            '--item-bg' => $row['bg'] ?? '',
            '--name-color' => $row['name_color'] ?? '',
        ]),
    ];
}
usort(
    $items,
    static fn (array $left, array $right): int => $left['SORT'] <=> $right['SORT'] ?: $left['INDEX'] <=> $right['INDEX']
);
if ($title === '' && $subtitle === '' && $text === '' && $items === []) {
    return;
}
?>
<section class="about-position">
    <div class="about-position__layout">
        <?php if ($title !== '' || $subtitle !== '' || $text !== '') { ?>
            <div class="about-position__content">
                <?php if ($title !== '') { ?>
                    <h2 class="about-position__title"><?= htmlspecialcharsbx($title) ?></h2>
                <?php } ?>
                <?php if ($subtitle !== '') { ?>
                    <p class="about-position__subtitle"><?= htmlspecialcharsbx($subtitle) ?></p>
                <?php } ?>
                <?php if ($text !== '') { ?>
                    <p class="about-position__text"><?= nl2br(htmlspecialcharsbx($text), false) ?></p>
                <?php } ?>
            </div>
        <?php } ?>
        <?php if ($items !== []) { ?>
            <div class="about-position__list">
                <?php foreach ($items as $item) { ?>
                    <p class="about-position__item"<?= $item['STYLE'] ?>><?= htmlspecialcharsbx($item['NAME']) ?></p>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</section>
