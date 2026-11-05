<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$title = \Belveb\Landing\Values::text($arResult['DATA']['title'] ?? '', 160);
$cards = [];
foreach (\Belveb\Landing\Values::rows($arResult['DATA']['items'] ?? [], 8) as $row) {
    $cardTitle = \Belveb\Landing\Values::text($row['title'] ?? '', 160);
    $text = \Belveb\Landing\Values::text($row['text'] ?? '', 2000);
    $label = \Belveb\Landing\Values::text($row['label'] ?? '', 40);
    $image = \Belveb\Landing\Values::file($row['image'] ?? '');
    $link = \Belveb\Landing\Values::link($row['link'] ?? '');
    $newTab = in_array($row['new_tab'] ?? false, [true, 1, '1', 'Y'], true);
    if ($cardTitle === '' && $text === '' && $image === '') {
        continue;
    }
    $cards[] = [
        'TITLE' => $cardTitle,
        'TEXT' => $text,
        'LABEL' => $label,
        'IMAGE' => $image,
        'LINK' => $link,
        'NEW_TAB' => $newTab && $link !== '',
    ];
}
if ($title === '' && $cards === []) {
    return;
}
?>
<section data-belveb-stage>
    <?php if ($title !== '') { ?>
        <h2><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($cards !== []) { ?>
        <div class="belveb-stage">
            <?php foreach ($cards as $card) {
                $tag = $card['LINK'] !== '' ? 'a' : 'article';
                ?>
                <<?= $tag ?> class="belveb-stage__item"<?php if ($card['LINK'] !== '') { ?> href="<?= htmlspecialcharsbx($card['LINK']) ?>"<?php if ($card['NEW_TAB']) { ?> target="_blank" rel="noopener noreferrer"<?php } ?><?php } ?>>
                    <?php if ($card['IMAGE'] !== '') { ?>
                        <div class="belveb-stage__media">
                            <img src="<?= htmlspecialcharsbx($card['IMAGE']) ?>" alt="" width="258" height="255">
                        </div>
                    <?php } ?>
                    <div class="belveb-stage__body">
                        <?php if ($card['LABEL'] !== '') { ?>
                            <p class="belveb-stage__label"><?= htmlspecialcharsbx($card['LABEL']) ?></p>
                        <?php } ?>
                        <?php if ($card['TITLE'] !== '') { ?>
                            <h3><?= htmlspecialcharsbx($card['TITLE']) ?></h3>
                        <?php } ?>
                        <?php if ($card['TEXT'] !== '') { ?>
                            <p class="belveb-stage__text"><?= htmlspecialcharsbx($card['TEXT']) ?></p>
                        <?php } ?>
                    </div>
                </<?= $tag ?>>
            <?php } ?>
        </div>
    <?php } ?>
</section>
