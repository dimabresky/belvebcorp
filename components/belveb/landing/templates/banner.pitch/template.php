<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$paint = static function (string $value): string {
    $value = trim($value);
    $color = \Belveb\Landing\Values::color($value);
    if ($color !== '') {
        return $color;
    }
    if ($value === '' || mb_strlen($value) > 240) {
        return '';
    }
    if (preg_match('/^linear-gradient\([#0-9A-Za-z%.,()\s-]+\)$/', $value) !== 1) {
        return '';
    }
    if (preg_match('/url|expression|\\\\|;|[{}\'"]/i', $value) === 1) {
        return '';
    }

    return $value;
};
$style = static function (string $property, string $value): string {
    if ($value === '') {
        return '';
    }

    return $property . ':' . htmlspecialcharsbx($value);
};

$title = \Belveb\Landing\Values::text($data['title'] ?? '', 240);
$subtitle = \Belveb\Landing\Values::text($data['subtitle'] ?? '', 120);
$text = \Belveb\Landing\Values::text($data['text'] ?? '', 1000);
$button = \Belveb\Landing\Values::text($data['button'] ?? '', 80);
$link = \Belveb\Landing\Values::link($data['link'] ?? '');
$newTab = in_array($data['new_tab'] ?? false, [true, 1, '1', 'Y'], true) && $link !== '';
$image = \Belveb\Landing\Values::file($data['image'] ?? '');
$mediaText = \Belveb\Landing\Values::html($data['media_text'] ?? '');
$titleColor = \Belveb\Landing\Values::color($data['title_color'] ?? '');
$subtitleColor = \Belveb\Landing\Values::color($data['subtitle_color'] ?? '');
$textColor = \Belveb\Landing\Values::color($data['text_color'] ?? '');
$background = $paint((string) ($data['background'] ?? ''));
$buttonColor = \Belveb\Landing\Values::color($data['button_color'] ?? '');
$buttonBg = \Belveb\Landing\Values::color($data['button_bg'] ?? '');
$imageBg = \Belveb\Landing\Values::color($data['image_bg'] ?? '');
if ($title === '' && $subtitle === '' && $text === '' && $image === '' && $mediaText === '') {
    return;
}
$buttonStyle = trim($style('color', $buttonColor) . ';' . $style('background-color', $buttonBg), ';');
$mediaStyle = $imageBg !== '' ? ' style="background-color:' . htmlspecialcharsbx($imageBg) . '"' : '';
?>
<section class="belveb-pitch" data-belveb-pitch>
    <div class="belveb-pitch__copy"<?= $background !== '' ? ' style="background:' . htmlspecialcharsbx($background) . '"' : '' ?>>
        <?php if ($title !== '' || $subtitle !== '') { ?>
            <div class="belveb-pitch__heading">
                <?php if ($title !== '') { ?>
                    <h2<?= $titleColor !== '' ? ' style="color:' . htmlspecialcharsbx($titleColor) . '"' : '' ?>><?= htmlspecialcharsbx($title) ?></h2>
                <?php } ?>
                <?php if ($subtitle !== '') { ?>
                    <p class="belveb-pitch__subtitle"<?= $subtitleColor !== '' ? ' style="color:' . htmlspecialcharsbx($subtitleColor) . '"' : '' ?>><?= htmlspecialcharsbx($subtitle) ?></p>
                <?php } ?>
            </div>
        <?php } ?>
        <?php if ($text !== '') { ?>
            <p class="belveb-pitch__text"<?= $textColor !== '' ? ' style="color:' . htmlspecialcharsbx($textColor) . '"' : '' ?>><?= htmlspecialcharsbx($text) ?></p>
        <?php } ?>
        <?php if ($button !== '') { ?>
            <?php if ($link !== '') { ?>
                <a class="belveb-pitch__button" href="<?= htmlspecialcharsbx($link) ?>"<?= $newTab ? ' target="_blank" rel="noopener noreferrer"' : '' ?><?= $buttonStyle !== '' ? ' style="' . $buttonStyle . '"' : '' ?>><?= htmlspecialcharsbx($button) ?></a>
            <?php } else { ?>
                <span class="belveb-pitch__button"<?= $buttonStyle !== '' ? ' style="' . $buttonStyle . '"' : '' ?>><?= htmlspecialcharsbx($button) ?></span>
            <?php } ?>
        <?php } ?>
    </div>
    <?php if ($image !== '') { ?>
        <div class="belveb-pitch__media"<?= $mediaStyle ?>>
            <img src="<?= htmlspecialcharsbx($image) ?>" alt="" width="297" height="230">
        </div>
    <?php } elseif ($mediaText !== '') { ?>
        <div class="belveb-pitch__media belveb-pitch__media--text"<?= $mediaStyle ?>>
            <?= $mediaText ?>
        </div>
    <?php } ?>
</section>
