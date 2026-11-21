<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var string $userIcon */
/** @var list<string> $guestPhotos */

$userIcon = $userIcon ?? SITE_TEMPLATE_PATH . '/images/icon-user.svg';
$guestPhotos = $guestPhotos ?? [];
?>
<section class="card flex h-full min-h-[382px] min-w-0 flex-col pt-[14px] pr-4 pb-[27px] pl-8" aria-labelledby="employees-title">
    <div class="flex items-center gap-[25px]">
        <span class="section-icon rounded-sm"><img src="<?= htmlspecialcharsbx($userIcon) ?>" width="22" height="22" alt=""></span>
        <h2 id="employees-title" class="text-[25px] font-medium leading-[48px] tracking-[-0.8px] text-heading"><?= GetMessage('BELVEB_HOME_EMPLOYEES_TITLE') ?></h2>
    </div>
    <p class="mt-[6px] text-[20px] leading-[18px] tracking-[-0.8px] text-heading/70"><?= GetMessage('BELVEB_HOME_EMPLOYEES_NOTE') ?></p>
    <div class="pointer-events-none mt-4 grid flex-1 grid-cols-1 gap-x-[30px] gap-y-[26px] blur-[4px] lg:grid-cols-2" aria-hidden="true" inert>
        <?php foreach ($guestPhotos as $photo) { ?>
            <div class="flex items-center gap-[21px]">
                <img class="size-[110px] shrink-0 rounded-full object-cover" src="<?= htmlspecialcharsbx($photo) ?>" width="110" height="110" alt="">
                <span class="min-w-0 flex-1" aria-hidden="true">
                    <span class="block h-4 w-3/4 rounded bg-border"></span>
                    <span class="mt-2 block h-3 w-1/2 rounded bg-border"></span>
                    <span class="mt-3 block h-[30px] w-[105px] rounded-[5px] bg-tint"></span>
                </span>
            </div>
        <?php } ?>
    </div>
</section>
