<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$text = \Belveb\Landing\Values::text($data['text'] ?? '', 2000);
$photo = \Belveb\Landing\Values::file($data['photo'] ?? '');
$photoAlt = \Belveb\Landing\Values::text($data['photo_alt'] ?? '', 160);
$items = [];
$index = 0;
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 8) as $row) {
    $index++;
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 80);
    $itemText = \Belveb\Landing\Values::text($row['text'] ?? '', 500);
    $icon = \Belveb\Landing\Values::file($row['icon'] ?? '');
    $sort = \Belveb\Landing\Values::text($row['sort'] ?? '', 8);
    if ($name === '' && $itemText === '') {
        continue;
    }
    $items[] = [
        'SORT' => preg_match('/^\d+$/', $sort) === 1 ? (int) $sort : PHP_INT_MAX,
        'INDEX' => $index,
        'NAME' => $name,
        'TEXT' => $itemText,
        'ICON' => $icon,
        'STYLE' => \Belveb\Landing\Values::vars([
            '--item-bg' => $row['bg'] ?? '',
            '--text-color' => $row['text_color'] ?? '',
        ]),
    ];
}
usort(
    $items,
    static fn (array $left, array $right): int => $left['SORT'] <=> $right['SORT'] ?: $left['INDEX'] <=> $right['INDEX']
);
if ($title === '' && $text === '' && $photo === '' && $items === []) {
    return;
}
?>
<section class="about-values">
    <div class="about-values__top">
        <?php if ($title !== '' || $text !== '') { ?>
            <div class="about-values__lead">
                <?php if ($title !== '') { ?>
                    <h2 class="about-values__title"><?= htmlspecialcharsbx($title) ?></h2>
                <?php } ?>
                <?php if ($text !== '') { ?>
                    <p><?= nl2br(htmlspecialcharsbx($text), false) ?></p>
                <?php } ?>
            </div>
        <?php } ?>
        <?php if ($photo !== '') { ?>
            <figure class="about-values__photo">
                <img src="<?= htmlspecialcharsbx($photo) ?>" alt="<?= htmlspecialcharsbx($photoAlt) ?>">
            </figure>
        <?php } ?>
    </div>
    <?php if ($items !== []) { ?>
        <ul class="about-values__list">
            <?php foreach ($items as $item) { ?>
                <li class="about-values__item"<?= $item['STYLE'] ?>>
                    <?php if ($item['ICON'] !== '') { ?>
                        <img class="about-values__icon" src="<?= htmlspecialcharsbx($item['ICON']) ?>" alt="" width="33" height="33">
                    <?php } ?>
                    <?php if ($item['NAME'] !== '') { ?>
                        <h3><?= htmlspecialcharsbx($item['NAME']) ?></h3>
                    <?php } ?>
                    <?php if ($item['TEXT'] !== '') { ?>
                        <p><?= nl2br(htmlspecialcharsbx($item['TEXT']), false) ?></p>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</section>
