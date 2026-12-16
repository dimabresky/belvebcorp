<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 180);
$text = \Belveb\Landing\Values::text($data['text'] ?? '', 600);
$image = \Belveb\Landing\Values::file($data['image'] ?? '');
$mark = \Belveb\Landing\Values::file($data['mark'] ?? '');
$buttons = [];
foreach (\Belveb\Landing\Values::rows($data['buttons'] ?? [], 4) as $row) {
    $label = \Belveb\Landing\Values::text($row['text'] ?? '', 80);
    $link = \Belveb\Landing\Values::link($row['link'] ?? '');
    if ($label === '' || $link === '') {
        continue;
    }
    $buttons[] = [
        'TEXT' => $label,
        'LINK' => $link,
        'STYLE' => \Belveb\Landing\Values::vars([
            '--btn-bg' => $row['bg'] ?? '',
            '--btn-color' => $row['color'] ?? '',
        ]),
    ];
}
if ($title === '' && $text === '' && $image === '' && $buttons === []) {
    return;
}
?>
<section class="about-hero">
    <?php if ($image !== '') { ?>
        <img class="about-hero__bg" src="<?= htmlspecialcharsbx($image) ?>" alt="">
    <?php } ?>
    <div class="about-hero__shade"></div>
    <div class="about-hero__copy">
        <?php if ($title !== '') { ?>
            <h2 class="about-hero__title"><?= htmlspecialcharsbx($title) ?></h2>
        <?php } ?>
        <?php if ($text !== '') { ?>
            <p class="about-hero__text"><?= nl2br(htmlspecialcharsbx($text), false) ?></p>
        <?php } ?>
        <?php if ($buttons !== []) { ?>
            <div class="about-hero__actions">
                <?php foreach ($buttons as $button) {
                    $external = preg_match('~^https?://~i', $button['LINK']) === 1;
                    ?>
                    <a class="about-hero__button" href="<?= htmlspecialcharsbx($button['LINK']) ?>"<?= $button['STYLE'] ?><?php if ($external) { ?> target="_blank" rel="noopener noreferrer"<?php } ?>><?= htmlspecialcharsbx($button['TEXT']) ?></a>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
    <?php if ($mark !== '') { ?>
        <img class="about-hero__mark" src="<?= htmlspecialcharsbx($mark) ?>" alt="">
    <?php } ?>
</section>
