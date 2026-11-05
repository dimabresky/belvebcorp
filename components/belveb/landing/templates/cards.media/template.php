<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 160);
$cards = [];
foreach (\Belveb\Landing\Values::rows($arResult['DATA']['items'] ?? [], 8) as $row) {
    $cardTitle = \Belveb\Landing\Values::text($row['title'] ?? '', 160);
    $subtitle = \Belveb\Landing\Values::text($row['subtitle'] ?? '', 400);
    $image = \Belveb\Landing\Values::file($row['image'] ?? '');
    $marker = \Belveb\Landing\Values::text($row['marker'] ?? '', 40);
    $markerColor = \Belveb\Landing\Values::color($row['marker_color'] ?? '');
    $link = \Belveb\Landing\Values::link($row['link'] ?? '');
    $newTab = in_array($row['new_tab'] ?? false, [true, 1, '1', 'Y'], true);
    if ($cardTitle === '' && $subtitle === '' && $image === '') {
        continue;
    }
    if ($marker !== '' && $markerColor === '') {
        $markerColor = '#6177F3';
    }
    $cards[] = [
        'TITLE' => $cardTitle,
        'SUBTITLE' => $subtitle,
        'IMAGE' => $image,
        'MARKER' => $marker,
        'MARKER_COLOR' => $markerColor,
        'LINK' => $link,
        'NEW_TAB' => $newTab && $link !== '',
    ];
}
if ($title === '' && $cards === []) {
    return;
}
?>
<section data-belveb-cards>
    <?php if ($title !== '') { ?>
        <h2><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($cards !== []) { ?>
        <div class="belveb-cards">
            <?php foreach ($cards as $card) {
                $tag = $card['LINK'] !== '' ? 'a' : 'article';
                ?>
                <<?= $tag ?> class="belveb-cards__item"<?php if ($card['LINK'] !== '') { ?> href="<?= htmlspecialcharsbx($card['LINK']) ?>"<?php if ($card['NEW_TAB']) { ?> target="_blank" rel="noopener noreferrer"<?php } ?><?php } ?>>
                    <?php if ($card['IMAGE'] !== '') { ?>
                        <div class="belveb-cards__media">
                            <img src="<?= htmlspecialcharsbx($card['IMAGE']) ?>" alt="" width="490" height="300">
                            <?php if ($card['MARKER'] !== '') { ?>
                                <span class="belveb-cards__marker">
                                    <span class="belveb-cards__dot" style="background-color:<?= htmlspecialcharsbx($card['MARKER_COLOR']) ?>"></span>
                                    <?= htmlspecialcharsbx($card['MARKER']) ?>
                                </span>
                            <?php } ?>
                        </div>
                    <?php } ?>
                    <?php if ($card['TITLE'] !== '') { ?>
                        <h3><?= htmlspecialcharsbx($card['TITLE']) ?></h3>
                    <?php } ?>
                    <?php if ($card['SUBTITLE'] !== '') { ?>
                        <p><?= htmlspecialcharsbx($card['SUBTITLE']) ?></p>
                    <?php } ?>
                </<?= $tag ?>>
            <?php } ?>
        </div>
    <?php } ?>
</section>
