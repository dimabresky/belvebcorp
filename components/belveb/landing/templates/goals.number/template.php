<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$items = [];
$index = 0;
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 24) as $row) {
    $index++;
    $number = \Belveb\Landing\Values::text($row['number'] ?? '', 8);
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 180);
    $text = \Belveb\Landing\Values::text($row['text'] ?? '', 2000);
    $background = rtrim(\Belveb\Landing\Values::text($row['background'] ?? '', 180), " \t;");
    if (preg_match('/^linear-gradient\(135deg,\s*#[0-9A-Fa-f]{6}\s+0%,\s*#[0-9A-Fa-f]{6}\s+100%\)$/', $background) !== 1) {
        $background = '';
    }
    $sort = \Belveb\Landing\Values::text($row['sort'] ?? '', 8);
    if ($name === '' && $text === '' && $number === '') {
        continue;
    }
    $items[] = [
        'SORT' => preg_match('/^\d+$/', $sort) === 1 ? (int) $sort : PHP_INT_MAX,
        'INDEX' => $index,
        'NUMBER' => $number,
        'NAME' => $name,
        'TEXT' => $text,
        'BACKGROUND' => $background,
    ];
}
usort(
    $items,
    static fn (array $left, array $right): int => $left['SORT'] <=> $right['SORT'] ?: $left['INDEX'] <=> $right['INDEX']
);
if ($title === '' && $items === []) {
    return;
}
?>
<section class="belveb-goals">
    <?php if ($title !== '') { ?>
        <h2 class="belveb-goals__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($items !== []) { ?>
        <div class="belveb-goals__list">
            <?php foreach ($items as $item) { ?>
                <article class="belveb-goals__item">
                    <?php if ($item['NUMBER'] !== '' || $item['BACKGROUND'] !== '') { ?>
                        <span class="belveb-goals__mark"<?php if ($item['BACKGROUND'] !== '') { ?> style="background-image: <?= htmlspecialcharsbx($item['BACKGROUND']) ?>"<?php } ?>><?= htmlspecialcharsbx($item['NUMBER']) ?></span>
                    <?php } ?>
                    <div class="belveb-goals__body">
                        <?php if ($item['NAME'] !== '') { ?>
                            <h3><?= htmlspecialcharsbx($item['NAME']) ?></h3>
                        <?php } ?>
                        <?php if ($item['TEXT'] !== '') { ?>
                            <p><?= nl2br(htmlspecialcharsbx($item['TEXT']), false) ?></p>
                        <?php } ?>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
