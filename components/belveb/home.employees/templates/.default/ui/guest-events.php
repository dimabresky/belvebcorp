<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$icons = [
    ['file' => 'icon-birthday.svg', 'width' => '19', 'height' => '19', 'title' => GetMessage('BELVEB_HOME_EMPLOYEES_BIRTHDAYS')],
    ['file' => 'icon-person.svg', 'width' => '19', 'height' => '19', 'title' => GetMessage('BELVEB_HOME_EMPLOYEES_NEWCOMERS')],
    ['file' => 'icon-palm.svg', 'width' => '20', 'height' => '20', 'title' => GetMessage('BELVEB_HOME_EMPLOYEES_VACATION')],
];
?>
<section class="card flex h-full min-h-[382px] w-full min-w-0 flex-col pt-[26px] pr-[13px] pb-[21px] pl-[17px]" aria-labelledby="events-title">
    <div class="flex items-center gap-10 text-[25px] font-medium leading-[20px] tracking-[-0.8px] text-heading">
        <h2 id="events-title"><?= GetMessage('BELVEB_HOME_EMPLOYEES_TAB_EVENTS') ?></h2>
        <span class="employees-home-tab-idle"><?= GetMessage('BELVEB_HOME_EMPLOYEES_TAB_CALENDAR') ?></span>
    </div>
    <div class="mt-[9px] h-px bg-border">
        <span class="block h-0.5 w-[118px] bg-accent"></span>
    </div>
    <ul class="pointer-events-none mt-5 flex flex-col gap-5 blur-[4px]" aria-hidden="true" inert>
        <?php foreach ($icons as $row) { ?>
            <li class="flex items-center gap-[10px]">
                <span class="inline-flex size-[30px] shrink-0 items-center justify-center rounded-sm bg-border-soft">
                    <img src="<?= belvebTemplateImage($row['file']) ?>" width="<?= htmlspecialcharsbx($row['width']) ?>" height="<?= htmlspecialcharsbx($row['height']) ?>" alt="">
                </span>
                <span class="min-w-0 flex-1 text-[18px] font-medium leading-5 tracking-[-0.18px] text-heading"><?= $row['title'] ?></span>
                <span class="block h-3 w-[88px] shrink-0 rounded bg-border"></span>
            </li>
        <?php } ?>
    </ul>
</section>
