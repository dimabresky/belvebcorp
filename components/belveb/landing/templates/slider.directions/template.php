<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$label = \Belveb\Landing\Values::text($data['label'] ?? '', 80);
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 200);
$subtitle = \Belveb\Landing\Values::text($data['subtitle'] ?? '', 240);
$plain = in_array($data['plain'] ?? false, [true, 1, '1', 'Y'], true);
$items = [];
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 8) as $row) {
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 80);
    $text = \Belveb\Landing\Values::text($row['text'] ?? '', 160);
    $icon = \Belveb\Landing\Values::file($row['icon'] ?? '');
    $image = \Belveb\Landing\Values::file($row['image'] ?? '');
    $slide = \Belveb\Landing\Values::html($row['slide'] ?? '');
    $button = \Belveb\Landing\Values::text($row['button'] ?? '', 80);
    $variant = (string) ($row['button_variant'] ?? 'default');
    if (!in_array($variant, ['default', 'white', 'black', 'dark'], true)) {
        $variant = 'default';
    }
    $link = \Belveb\Landing\Values::link($row['link'] ?? '');
    $newTab = in_array($row['new_tab'] ?? false, [true, 1, '1', 'Y'], true) && $link !== '';
    if ($name === '' && $text === '' && $image === '' && $slide === '') {
        continue;
    }
    $note = '';
    if ($link !== '' && \Belveb\Landing\Values::file($link) === $link) {
        $size = \Belveb\Landing\Values::fileSize($link);
        $extension = strtoupper((string) pathinfo($link, PATHINFO_EXTENSION));
        if ($extension !== '' && $size !== '') {
            $note = $extension . ' · ' . $size;
        }
    }
    $items[] = [
        'NAME' => $name,
        'TEXT' => $text,
        'ICON' => $icon,
        'IMAGE' => $image,
        'SLIDE' => $slide,
        'BUTTON' => $button,
        'VARIANT' => $variant,
        'LINK' => $link,
        'NEW_TAB' => $newTab,
        'NOTE' => $note,
    ];
}
if ($label === '' && $title === '' && $subtitle === '' && $items === []) {
    return;
}
$count = count($items);
$button = static function (array $item): void {
    if ($item['BUTTON'] === '' || $item['LINK'] === '') {
        return;
    }
    $buttonClass = 'belveb-directions__button';
    if ($item['VARIANT'] !== 'default') {
        $buttonClass .= ' belveb-directions__button--' . $item['VARIANT'];
    }
    ?>
    <a class="<?= $buttonClass ?>" href="<?= htmlspecialcharsbx($item['LINK']) ?>"<?= $item['NEW_TAB'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= htmlspecialcharsbx($item['BUTTON']) ?></a>
    <?php
};
?>
<section class="belveb-directions<?= $plain ? ' belveb-directions--plain' : '' ?>" data-belveb-directions<?= $plain ? ' data-belveb-directions-plain' : '' ?>>
    <div class="belveb-directions__copy">
        <?php if ($label !== '') { ?>
            <p class="belveb-directions__label"><?= htmlspecialcharsbx($label) ?></p>
        <?php } ?>
        <?php if ($title !== '') { ?>
            <h2><?= htmlspecialcharsbx($title) ?></h2>
        <?php } ?>
        <?php if ($subtitle !== '') { ?>
            <p class="belveb-directions__subtitle"><?= htmlspecialcharsbx($subtitle) ?></p>
        <?php } ?>
        <?php if ($items !== []) { ?>
            <div class="belveb-directions__items"<?= $plain ? '' : ' role="tablist"' ?>>
                <?php foreach ($items as $index => $item) { ?>
                    <?php if ($plain) { ?>
                        <div class="belveb-directions__item">
                            <?php if ($item['ICON'] !== '') { ?>
                                <span class="belveb-directions__icon"><img src="<?= htmlspecialcharsbx($item['ICON']) ?>" width="30" height="30" alt=""></span>
                            <?php } ?>
                            <?php if ($item['NAME'] !== '') { ?>
                                <span class="belveb-directions__name"><?= htmlspecialcharsbx($item['NAME']) ?></span>
                            <?php } ?>
                            <?php if ($item['TEXT'] !== '') { ?>
                                <span class="belveb-directions__text"><?= htmlspecialcharsbx($item['TEXT']) ?></span>
                            <?php } ?>
                            <?php if (($item['BUTTON'] !== '' && $item['LINK'] !== '') || $item['NOTE'] !== '') { ?>
                                <div class="belveb-directions__action">
                                    <?php $button($item); ?>
                                    <?php if ($item['NOTE'] !== '') { ?>
                                        <span class="belveb-directions__note"><?= htmlspecialcharsbx($item['NOTE']) ?></span>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <button class="belveb-directions__item<?= $index === 0 ? ' is-active' : '' ?>" type="button" role="tab" data-belveb-directions-item aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">
                            <?php if ($item['ICON'] !== '') { ?>
                                <span class="belveb-directions__icon"><img src="<?= htmlspecialcharsbx($item['ICON']) ?>" width="30" height="30" alt=""></span>
                            <?php } ?>
                            <?php if ($item['NAME'] !== '') { ?>
                                <span class="belveb-directions__name"><?= htmlspecialcharsbx($item['NAME']) ?></span>
                            <?php } ?>
                            <?php if ($item['TEXT'] !== '') { ?>
                                <span class="belveb-directions__text"><?= htmlspecialcharsbx($item['TEXT']) ?></span>
                            <?php } ?>
                        </button>
                    <?php } ?>
                <?php } ?>
            </div>
            <?php if (!$plain) { ?>
            <div class="belveb-directions__actions">
                <?php foreach ($items as $index => $item) { ?>
                    <div class="belveb-directions__action<?= $index === 0 ? '' : ' is-hidden' ?>" data-belveb-directions-action>
                        <?php $button($item); ?>
                        <?php if ($item['NOTE'] !== '') { ?>
                            <span class="belveb-directions__note"><?= htmlspecialcharsbx($item['NOTE']) ?></span>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
            <?php } ?>
        <?php } ?>
    </div>
    <?php if (!$plain && $items !== []) { ?>
        <div class="belveb-directions__stage">
            <?php foreach ($items as $index => $item) { ?>
                <div class="belveb-directions__slide<?= $index === 0 ? '' : ' is-hidden' ?>" data-belveb-directions-slide>
                    <?php if ($item['IMAGE'] !== '') { ?>
                        <img src="<?= htmlspecialcharsbx($item['IMAGE']) ?>" alt="">
                    <?php } ?>
                    <div class="belveb-directions__shade"></div>
                    <?php if ($count > 1) { ?>
                        <p class="belveb-directions__counter"><span data-belveb-directions-current><?= $index + 1 ?></span> <span>/</span> <?= $count ?></p>
                    <?php } ?>
                    <div class="belveb-directions__card">
                        <?php if ($item['NAME'] !== '') { ?>
                            <h3><?= htmlspecialcharsbx($item['NAME']) ?></h3>
                        <?php } ?>
                        <?php if ($item['SLIDE'] !== '') { ?>
                            <div class="belveb-directions__body"><?= $item['SLIDE'] ?></div>
                        <?php } ?>
                        <?php if ($count > 1) { ?>
                            <div class="belveb-directions__nav">
                                <button class="belveb-directions__arrow" type="button" data-belveb-directions-prev aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_LANDING_DIRECTIONS_PREV')) ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3.33334L5.33333 8.00001L10 12.6667" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                                <button class="belveb-directions__arrow" type="button" data-belveb-directions-next aria-label="<?= htmlspecialcharsbx(GetMessage('BELVEB_LANDING_DIRECTIONS_NEXT')) ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3.33334L10.6667 8.00001L6 12.6667" stroke="currentColor" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>
