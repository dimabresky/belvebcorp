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
<section class="mt-10" data-time-schedule>
    <?php if ($title !== '' || $showTabs) { ?>
        <div class="belveb-time__head">
    <?php } ?>
    <?php if ($title !== '') { ?>
        <h2 class="break-words text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:text-[35px]"><?= htmlspecialcharsbx($title) ?></h2>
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
                <div class="<?= $title !== '' || $showTabs ? 'mt-14' : '' ?> hidden items-end gap-x-[clamp(32px,12vw,146px)] md:grid md:grid-cols-[285px_minmax(0,1fr)]">
                    <p class="text-right text-[30px] font-bold leading-none text-[#0d0c54]"><?= htmlspecialcharsbx($headTime) ?></p>
                    <p class="text-[30px] font-bold leading-none text-[#0d0c54]"><?= htmlspecialcharsbx($headTheme) ?></p>
                </div>
                <div class="mt-6 flex flex-col gap-[15px]">
                    <?php foreach ($tab['ROWS'] as $row) { ?>
                        <div class="belveb-time__row">
                        <div class="belveb-time__line flex flex-col gap-2 md:flex-row md:items-center md:gap-[clamp(32px,12vw,146px)]">
                            <div class="flex items-center justify-between gap-4 md:w-[285px] md:shrink-0">
                                <?php if ($row['NUMBER'] !== '') { ?>
                                    <span class="text-[24px] font-bold leading-[1.1] tracking-[-0.8px] text-[#0d0c54] md:text-[30px]"><?= htmlspecialcharsbx($row['NUMBER']) ?></span>
                                <?php } ?>
                                <?php if ($row['DATES'] !== '') { ?>
                                    <span class="text-[18px] leading-[18px] whitespace-nowrap text-[#333740] md:text-[25px]"><?= htmlspecialcharsbx($row['DATES']) ?></span>
                                <?php } ?>
                            </div>
                            <?php if ($row['THEME'] !== '') { ?>
                                <p class="min-w-0 flex-1 text-[18px] leading-7 whitespace-pre-line text-[#333740] md:text-[25px] md:leading-7"><?= htmlspecialcharsbx($row['THEME']) ?></p>
                            <?php } ?>
                        </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>
