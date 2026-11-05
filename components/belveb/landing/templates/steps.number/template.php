<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];

$flag = static function (mixed $value): bool {
    return $value === true || $value === 1 || $value === '1' || $value === 'Y';
};

$expand = static function (string $color): string {
    if (preg_match('/^#([0-9A-Fa-f]{3})$/', $color, $match) === 1) {
        $hex = $match[1];

        return '#' . $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }

    return $color;
};

$average = static function (string $colorA, string $colorB): string {
    $red = (int) round((hexdec(substr($colorA, 1, 2)) + hexdec(substr($colorB, 1, 2))) / 2);
    $green = (int) round((hexdec(substr($colorA, 3, 2)) + hexdec(substr($colorB, 3, 2))) / 2);
    $blue = (int) round((hexdec(substr($colorA, 5, 2)) + hexdec(substr($colorB, 5, 2))) / 2);

    return sprintf('#%02X%02X%02X', $red, $green, $blue);
};

$title = \Belveb\Landing\Values::text($data['title'] ?? '', 200);
$subtitle = \Belveb\Landing\Values::html($data['subtitle'] ?? '');
$desc = \Belveb\Landing\Values::html($data['desc'] ?? '');
$anchor = \Belveb\Landing\Values::anchor($data['anchor'] ?? '');
$start = $expand(\Belveb\Landing\Values::color($data['gradient_start'] ?? ''));
$end = $expand(\Belveb\Landing\Values::color($data['gradient_end'] ?? ''));
$radial = $flag($data['gradient_radial'] ?? false);

$rows = \Belveb\Landing\Values::rows($data['items'] ?? [], 12);
if ($rows === []) {
    $rows = \Belveb\Landing\Values::rows($data['steps'] ?? [], 12);
}
$items = [];
foreach ($rows as $row) {
    $name = \Belveb\Landing\Values::text($row['name'] ?? ($row['title'] ?? ''), 160);
    $note = \Belveb\Landing\Values::text($row['subtitle'] ?? ($row['text'] ?? ''), 400);
    $number = \Belveb\Landing\Values::text($row['number'] ?? '', 8);
    if ($name === '' && $note === '' && $number === '') {
        continue;
    }
    $items[] = ['NAME' => $name, 'NOTE' => $note, 'NUMBER' => $number];
}

$buttons = [];
foreach ([
    ['text' => 'button_text', 'link' => 'button_link', 'tab' => 'new_tab', 'black' => 'button_black'],
    ['text' => 'button_text_2', 'link' => 'button_link_2', 'tab' => 'new_tab_2', 'black' => 'button_black_2'],
] as $button) {
    $label = \Belveb\Landing\Values::text($data[$button['text']] ?? '', 80);
    $link = \Belveb\Landing\Values::link($data[$button['link']] ?? '');
    if ($label === '' || $link === '') {
        continue;
    }
    $buttons[] = [
        'TEXT' => $label,
        'LINK' => $link,
        'TAB' => $flag($data[$button['tab']] ?? false),
        'BLACK' => $flag($data[$button['black']] ?? false),
    ];
}

if ($title === '' && $subtitle === '' && $desc === '' && $items === [] && $buttons === []) {
    return;
}

$circle = static function (string $from, string $to) use ($radial): string {
    if ($radial) {
        return 'radial-gradient(circle, ' . $from . ' 0%, ' . $to . ' 100%)';
    }

    return 'linear-gradient(180deg, ' . $from . ' 0%, ' . $to . ' 100%)';
};

$style = '';
if ($start !== '' && $end !== '') {
    $line = $average($start, $end);
    $style = '--belveb-steps-gradient:' . $circle($start, $end) . ';'
        . '--belveb-steps-gradient-text:linear-gradient(141deg, ' . $start . ' 13.38%, ' . $end . ' 96.85%);'
        . '--belveb-steps-gradient-border:linear-gradient(149deg, ' . $start . ' 19.28%, ' . $end . ' 119.47%);'
        . '--belveb-steps-line:' . $line . ';';
} elseif ($start !== '' || $end !== '') {
    $solid = $start !== '' ? $start : $end;
    $style = '--belveb-steps-gradient:' . $solid . ';'
        . '--belveb-steps-gradient-text:' . $solid . ';'
        . '--belveb-steps-gradient-border:' . $solid . ';'
        . '--belveb-steps-line:' . $solid . ';';
}
?>
<section class="belveb-steps<?= $radial ? ' is-radial' : '' ?>" data-belveb-steps<?= $anchor !== '' ? ' id="' . htmlspecialcharsbx($anchor) . '"' : '' ?><?= $style !== '' ? ' style="' . htmlspecialcharsbx($style) . '"' : '' ?>>
    <?php if ($title !== '') { ?>
        <h2 class="belveb-steps-title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($subtitle !== '') { ?>
        <div class="belveb-steps-subtitle"><?= $subtitle ?></div>
    <?php } ?>
    <?php if ($items !== []) { ?>
        <div class="belveb-steps-items" data-belveb-steps-items>
            <?php foreach ($items as $index => $item) { ?>
                <div class="belveb-steps-item" data-belveb-steps-item>
                    <span class="belveb-steps-number" data-belveb-steps-number>
                        <span><?= htmlspecialcharsbx($item['NUMBER'] !== '' ? $item['NUMBER'] : (string) ($index + 1)) ?></span>
                    </span>
                    <?php if ($item['NAME'] !== '' || $item['NOTE'] !== '') { ?>
                        <div class="belveb-steps-body">
                            <?php if ($item['NAME'] !== '') { ?>
                                <span class="belveb-steps-name"><?= htmlspecialcharsbx($item['NAME']) ?></span>
                            <?php } ?>
                            <?php if ($item['NOTE'] !== '') { ?>
                                <p class="belveb-steps-note"><?= htmlspecialcharsbx($item['NOTE']) ?></p>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if ($desc !== '') { ?>
        <div class="belveb-steps-desc"><?= $desc ?></div>
    <?php } ?>
    <?php if ($buttons !== []) { ?>
        <div class="belveb-steps-actions">
            <?php foreach ($buttons as $button) { ?>
                <a class="belveb-steps-btn<?= $button['BLACK'] ? ' is-black' : '' ?>" href="<?= htmlspecialcharsbx($button['LINK']) ?>"<?= $button['TAB'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= htmlspecialcharsbx($button['TEXT']) ?></a>
            <?php } ?>
        </div>
    <?php } ?>
</section>
