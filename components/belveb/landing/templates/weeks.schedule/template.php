<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$title = \Belveb\Landing\Values::text($data['title'] ?? '', 160);
$weeks = [];
foreach (\Belveb\Landing\Values::rows($data['weeks'] ?? [], 16) as $row) {
    $number = \Belveb\Landing\Values::text($row['number'] ?? '', 8);
    if (preg_match('/^\d{1,2}$/', $number) === 1) {
        $number = sprintf('%02d.', (int) $number);
    }
    $dates = \Belveb\Landing\Values::text($row['dates'] ?? '', 40);
    $theme = \Belveb\Landing\Values::text($row['theme'] ?? '', 1000);
    if ($number === '' && $dates === '' && $theme === '') {
        continue;
    }
    $weeks[] = ['NUMBER' => $number, 'DATES' => $dates, 'THEME' => $theme];
}
if ($title === '' && $weeks === []) {
    return;
}
?>
<section class="mt-10">
    <?php if ($title !== '') { ?>
        <h2 class="break-words text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:text-[35px]"><?= htmlspecialcharsbx($title) ?></h2>
    <?php } ?>
    <?php if ($weeks !== []) { ?>
        <div class="<?= $title !== '' ? 'mt-14' : '' ?> hidden items-end gap-x-[clamp(32px,12vw,146px)] md:grid md:grid-cols-[285px_minmax(0,1fr)]">
            <p class="text-right text-[30px] font-bold leading-none text-[#0d0c54]"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_WEEKS_HEAD_DATES')) ?></p>
            <p class="text-[30px] font-bold leading-none text-[#0d0c54]"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_WEEKS_HEAD_THEME')) ?></p>
        </div>
        <div class="mt-6 flex flex-col gap-[15px]">
            <?php foreach ($weeks as $week) { ?>
                <div class="flex flex-col gap-2 border-b-2 border-[#E7E7F0] pb-6 md:flex-row md:items-center md:gap-[clamp(32px,12vw,146px)]">
                    <div class="flex items-center justify-between gap-4 md:w-[285px] md:shrink-0">
                        <?php if ($week['NUMBER'] !== '') { ?>
                            <span class="text-[24px] font-bold leading-[1.1] tracking-[-0.8px] text-[#0d0c54] md:text-[30px]"><?= htmlspecialcharsbx($week['NUMBER']) ?></span>
                        <?php } ?>
                        <?php if ($week['DATES'] !== '') { ?>
                            <span class="text-[18px] leading-[18px] whitespace-nowrap text-[#333740] md:text-[25px]"><?= htmlspecialcharsbx($week['DATES']) ?></span>
                        <?php } ?>
                    </div>
                    <?php if ($week['THEME'] !== '') { ?>
                        <p class="min-w-0 flex-1 text-[18px] leading-7 whitespace-pre-line text-[#333740] md:text-[25px] md:leading-7"><?= htmlspecialcharsbx($week['THEME']) ?></p>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>
