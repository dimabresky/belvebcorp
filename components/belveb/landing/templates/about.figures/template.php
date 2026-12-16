<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::html($data['title'] ?? '');
$button = \Belveb\Landing\Values::text($data['button'] ?? '', 120);
$link = \Belveb\Landing\Values::link($data['link'] ?? '');
$buttonStyle = \Belveb\Landing\Values::vars([
    '--btn-bg' => $data['button_bg'] ?? '',
    '--btn-color' => $data['button_color'] ?? '',
]);
if ($button === '' || $link === '') {
    $button = '';
    $link = '';
}
$items = [];
$index = 0;
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 12) as $row) {
    $index++;
    $value = \Belveb\Landing\Values::text($row['value'] ?? '', 40);
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 180);
    $icon = \Belveb\Landing\Values::file($row['icon'] ?? '');
    $iconHover = \Belveb\Landing\Values::file($row['icon_hover'] ?? '');
    $sort = \Belveb\Landing\Values::text($row['sort'] ?? '', 8);
    if ($value === '' && $name === '') {
        continue;
    }
    $items[] = [
        'SORT' => preg_match('/^\d+$/', $sort) === 1 ? (int) $sort : PHP_INT_MAX,
        'INDEX' => $index,
        'VALUE' => $value,
        'NAME' => $name,
        'ICON' => $icon,
        'ICON_HOVER' => $iconHover,
        'STYLE' => \Belveb\Landing\Values::vars([
            '--item-bg' => $row['bg'] ?? '',
            '--value-color' => $row['value_color'] ?? '',
            '--name-color' => $row['name_color'] ?? '',
        ]),
    ];
}
usort(
    $items,
    static fn (array $left, array $right): int => $left['SORT'] <=> $right['SORT'] ?: $left['INDEX'] <=> $right['INDEX']
);
if ($title === '' && $items === [] && $button === '') {
    return;
}
?>
<section class="about-figures">
    <?php if ($title !== '') { ?>
        <h2 class="about-figures__title"><?= $title ?></h2>
    <?php } ?>
    <?php if ($items !== []) { ?>
        <div class="about-figures__grid">
            <?php foreach ($items as $item) { ?>
                <article class="about-figures__card"<?= $item['STYLE'] ?>>
                    <?php if ($item['ICON'] !== '') { ?>
                        <span class="about-figures__icon">
                            <img class="about-figures__icon-default" src="<?= htmlspecialcharsbx($item['ICON']) ?>" alt="" width="35" height="35">
                            <?php if ($item['ICON_HOVER'] !== '') { ?>
                                <img class="about-figures__icon-hover" src="<?= htmlspecialcharsbx($item['ICON_HOVER']) ?>" alt="" width="35" height="35">
                            <?php } ?>
                        </span>
                    <?php } ?>
                    <?php if ($item['VALUE'] !== '') { ?>
                        <p class="about-figures__value"><?= htmlspecialcharsbx($item['VALUE']) ?></p>
                    <?php } ?>
                    <?php if ($item['NAME'] !== '') { ?>
                        <p class="about-figures__name"><?= htmlspecialcharsbx($item['NAME']) ?></p>
                    <?php } ?>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if ($button !== '') {
        $external = preg_match('~^https?://~i', $link) === 1;
        ?>
        <a class="about-figures__report" href="<?= htmlspecialcharsbx($link) ?>"<?= $buttonStyle ?><?php if ($external) { ?> target="_blank" rel="noopener noreferrer"<?php } ?>><?= htmlspecialcharsbx($button) ?><svg width="15" height="15" viewBox="0 0 15 15" fill="none" aria-hidden="true"><path d="M2.5 7.5H12.5M8.75 3.75L12.5 7.5L8.75 11.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
    <?php } ?>
</section>
