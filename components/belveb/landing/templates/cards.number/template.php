<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$cards = [];
$index = 0;
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 24) as $row) {
    $index++;
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 160);
    $number = \Belveb\Landing\Values::text($row['number'] ?? '', 8);
    $text = \Belveb\Landing\Values::text($row['text'] ?? '', 2000);
    $icon = \Belveb\Landing\Values::file($row['icon'] ?? '');
    $background = rtrim(\Belveb\Landing\Values::text($row['background'] ?? '', 180), " \t;");
    if (preg_match('/^linear-gradient\(135deg,\s*#[0-9A-Fa-f]{6}\s+0%,\s*#[0-9A-Fa-f]{6}\s+100%\)$/', $background) !== 1) {
        $background = '';
    }
    $sort = \Belveb\Landing\Values::text($row['sort'] ?? '', 8);
    if ($name === '' && $text === '' && $icon === '') {
        continue;
    }
    $cards[] = [
        'SORT' => preg_match('/^\d+$/', $sort) === 1 ? (int) $sort : PHP_INT_MAX,
        'INDEX' => $index,
        'NAME' => $name,
        'NUMBER' => $number,
        'TEXT' => $text,
        'ICON' => $icon,
        'BACKGROUND' => $background,
    ];
}
usort(
    $cards,
    static fn (array $left, array $right): int => $left['SORT'] <=> $right['SORT'] ?: $left['INDEX'] <=> $right['INDEX']
);
if ($title === '' && $cards === []) {
    return;
}
?>
<section class="belveb-values">
    <?php if ($title !== '') { ?>
        <h2 class="belveb-values__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($cards !== []) { ?>
        <div class="belveb-values__grid">
            <?php foreach ($cards as $card) { ?>
                <article class="belveb-values__card">
                    <div class="belveb-values__head">
                        <?php if ($card['ICON'] !== '' || $card['BACKGROUND'] !== '') { ?>
                            <span class="belveb-values__icon"<?php if ($card['BACKGROUND'] !== '') { ?> style="background-image: <?= htmlspecialcharsbx($card['BACKGROUND']) ?>"<?php } ?>>
                                <?php if ($card['ICON'] !== '') { ?>
                                    <img src="<?= htmlspecialcharsbx($card['ICON']) ?>" alt="" width="25" height="25">
                                <?php } ?>
                            </span>
                        <?php } ?>
                        <?php if ($card['NUMBER'] !== '') { ?>
                            <span class="belveb-values__number"><?= htmlspecialcharsbx($card['NUMBER']) ?></span>
                        <?php } ?>
                    </div>
                    <?php if ($card['NAME'] !== '') { ?>
                        <h3><?= htmlspecialcharsbx($card['NAME']) ?></h3>
                    <?php } ?>
                    <?php if ($card['TEXT'] !== '') { ?>
                        <p><?= nl2br(htmlspecialcharsbx($card['TEXT']), false) ?></p>
                    <?php } ?>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
