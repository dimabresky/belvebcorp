<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 160);
$headTime = \Belveb\Landing\Values::text($data['head_time'] ?? '', 40);
$headTheme = \Belveb\Landing\Values::text($data['head_theme'] ?? '', 40);
if ($headTime === '') {
    $headTime = (string) GetMessage('BELVEB_LANDING_TIME_HEAD_DATES');
}
if ($headTheme === '') {
    $headTheme = (string) GetMessage('BELVEB_LANDING_TIME_HEAD_THEME');
}

$readRows = static function (mixed $value): array {
    $rows = [];
    foreach (\Belveb\Landing\Values::rows($value, 30) as $row) {
        $number = \Belveb\Landing\Values::text($row['number'] ?? '', 8);
        if (preg_match('/^\d{1,2}$/', $number) === 1) {
            $number = sprintf('%02d.', (int) $number);
        }
        $dates = \Belveb\Landing\Values::text($row['dates'] ?? '', 40);
        $theme = \Belveb\Landing\Values::text($row['theme'] ?? '', 1000);
        if ($number === '' && $dates === '' && $theme === '') {
            continue;
        }
        $rows[] = ['NUMBER' => $number, 'DATES' => $dates, 'THEME' => $theme];
    }

    return $rows;
};

$tabs = [];
foreach (\Belveb\Landing\Values::rows($data['tabs'] ?? [], 8) as $tab) {
    $name = \Belveb\Landing\Values::text($tab['name'] ?? '', 40);
    $rows = $readRows($tab['rows'] ?? []);
    if ($name === '' && $rows === []) {
        continue;
    }
    $tabs[] = ['NAME' => $name, 'ROWS' => $rows];
}
if ($tabs === []) {
    $rows = $readRows($data['weeks'] ?? []);
    if ($rows !== []) {
        $tabs[] = ['NAME' => '', 'ROWS' => $rows];
    }
}
if ($title === '' && $tabs === []) {
    return;
}
$showTabs = count($tabs) > 1;
?>
<section data-time-schedule>
    <?php if ($title !== '' || $showTabs) { ?>
        <div class="belveb-time__head">
    <?php } ?>
    <?php if ($title !== '') { ?>
        <h2 class="belveb-time__title"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($showTabs) { ?>
        <div class="belveb-time__tabs" role="tablist">
            <?php foreach ($tabs as $index => $tab) { ?>
                <button type="button" role="tab" data-time-tab="<?= (int) $index ?>" aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"><?= htmlspecialcharsbx($tab['NAME']) ?></button>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if ($title !== '' || $showTabs) { ?>
        </div>
    <?php } ?>
    <?php foreach ($tabs as $index => $tab) { ?>
        <div data-time-panel="<?= (int) $index ?>"<?= $index === 0 ? '' : ' class="hidden"' ?>>
            <?php if ($tab['ROWS'] !== []) { ?>
                <div class="belveb-time__table<?= ($title !== '' || $showTabs) ? '' : ' belveb-time__table--flush' ?>">
                    <div class="belveb-time__columns">
                        <span aria-hidden="true"></span>
                        <p><?= htmlspecialcharsbx($headTime) ?></p>
                        <p><?= htmlspecialcharsbx($headTheme) ?></p>
                    </div>
                    <?php foreach ($tab['ROWS'] as $row) { ?>
                        <div class="belveb-time__row">
                            <span class="belveb-time__number"><?= htmlspecialcharsbx($row['NUMBER']) ?></span>
                            <span class="belveb-time__dates"><?= htmlspecialcharsbx($row['DATES']) ?></span>
                            <p class="belveb-time__theme"><?= htmlspecialcharsbx($row['THEME']) ?></p>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>
