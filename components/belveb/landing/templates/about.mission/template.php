<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$text = \Belveb\Landing\Values::html($data['text'] ?? '');
$cards = [];
$index = 0;
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 6) as $row) {
    $index++;
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 80);
    $cardText = \Belveb\Landing\Values::text($row['text'] ?? '', 2000);
    $button = \Belveb\Landing\Values::text($row['button'] ?? '', 80);
    $link = \Belveb\Landing\Values::link($row['link'] ?? '');
    $sort = \Belveb\Landing\Values::text($row['sort'] ?? '', 8);
    if ($name === '' && $cardText === '') {
        continue;
    }
    if ($button === '' || $link === '') {
        $button = '';
        $link = '';
    }
    $cards[] = [
        'SORT' => preg_match('/^\d+$/', $sort) === 1 ? (int) $sort : PHP_INT_MAX,
        'INDEX' => $index,
        'NAME' => $name,
        'TEXT' => $cardText,
        'BUTTON' => $button,
        'LINK' => $link,
        'STYLE' => \Belveb\Landing\Values::vars([
            '--item-bg' => $row['bg'] ?? '',
            '--name-color' => $row['name_color'] ?? '',
            '--text-color' => $row['text_color'] ?? '',
        ]),
        'BUTTON_STYLE' => \Belveb\Landing\Values::vars([
            '--btn-bg' => $row['button_bg'] ?? '',
            '--btn-color' => $row['button_color'] ?? '',
        ]),
    ];
}
usort(
    $cards,
    static fn (array $left, array $right): int => $left['SORT'] <=> $right['SORT'] ?: $left['INDEX'] <=> $right['INDEX']
);
if ($title === '' && $text === '' && $cards === []) {
    return;
}
?>
<section class="about-mission">
    <?php if ($title !== '') { ?>
        <h2 class="about-mission__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($text !== '') { ?>
        <div class="about-mission__lead"><?= $text ?></div>
    <?php } ?>
    <?php if ($cards !== []) { ?>
        <div class="about-mission__grid">
            <?php foreach ($cards as $card) { ?>
                <article class="about-mission__card"<?= $card['STYLE'] ?>>
                    <?php if ($card['NAME'] !== '') { ?>
                        <h3><?= htmlspecialcharsbx($card['NAME']) ?></h3>
                    <?php } ?>
                    <?php if ($card['TEXT'] !== '') { ?>
                        <p><?= nl2br(htmlspecialcharsbx($card['TEXT']), false) ?></p>
                    <?php } ?>
                    <?php if ($card['BUTTON'] !== '') {
                        $external = preg_match('~^https?://~i', $card['LINK']) === 1;
                        ?>
                        <a class="about-mission__button" href="<?= htmlspecialcharsbx($card['LINK']) ?>"<?= $card['BUTTON_STYLE'] ?><?php if ($external) { ?> target="_blank" rel="noopener noreferrer"<?php } ?>><?= htmlspecialcharsbx($card['BUTTON']) ?></a>
                    <?php } ?>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
