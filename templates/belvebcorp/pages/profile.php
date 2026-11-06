<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$contactRows = [
    [
        'icon' => 'profile/icon-mail.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_MAIL'),
        'value' => GetMessage('BELVEB_PROFILE_MAIL_VALUE'),
        'href' => 'mailto:' . GetMessage('BELVEB_PROFILE_MAIL_VALUE'),
    ],
    [
        'icon' => 'profile/icon-phone.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_PHONE'),
        'value' => GetMessage('BELVEB_PROFILE_PHONE_VALUE'),
        'href' => 'tel:+375291156789',
    ],
    [
        'icon' => 'profile/icon-phone.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_EXTENSION'),
        'value' => GetMessage('BELVEB_PROFILE_EXTENSION_VALUE'),
        'href' => '',
    ],
];

$workplaceRows = [
    [
        'icon' => 'profile/icon-org.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_DEPARTMENT'),
        'value' => GetMessage('BELVEB_PROFILE_DEPARTMENT_VALUE'),
    ],
    [
        'icon' => 'profile/icon-briefcase.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_POSITION'),
        'value' => GetMessage('BELVEB_PROFILE_POSITION_VALUE'),
    ],
    [
        'icon' => 'profile/icon-office.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_OFFICE'),
        'value' => GetMessage('BELVEB_PROFILE_OFFICE_VALUE'),
    ],
];

$managerRows = [
    [
        'icon' => 'profile/icon-mail.svg',
        'width' => '17',
        'height' => '17',
        'labelClass' => 'text-[13px]',
        'label' => GetMessage('BELVEB_PROFILE_MANAGER_MAIL'),
        'value' => GetMessage('BELVEB_PROFILE_MANAGER_MAIL_VALUE'),
        'href' => 'mailto:' . GetMessage('BELVEB_PROFILE_MANAGER_MAIL_VALUE'),
    ],
    [
        'icon' => 'profile/icon-phone.svg',
        'width' => '17',
        'height' => '17',
        'labelClass' => 'text-[13px]',
        'label' => GetMessage('BELVEB_PROFILE_MANAGER_PHONE'),
        'value' => GetMessage('BELVEB_PROFILE_MANAGER_PHONE_VALUE'),
        'href' => 'tel:+375291122333',
    ],
];

$tabs = [
    ['label' => GetMessage('BELVEB_PROFILE_TAB_DOCUMENTS'), 'current' => false],
    ['label' => GetMessage('BELVEB_PROFILE_TAB_BOOKINGS'), 'current' => false],
    ['label' => GetMessage('BELVEB_PROFILE_TAB_NOTIFICATIONS'), 'current' => true],
    ['label' => GetMessage('BELVEB_PROFILE_TAB_AWARDS'), 'current' => false],
];

$renderRows = static function (array $rows): void {
    foreach ($rows as $row) {
        $value = (string) $row['value'];
        $href = (string) ($row['href'] ?? '');
        $labelClass = (string) ($row['labelClass'] ?? 'text-[15px]');
        ?>
        <div class="flex flex-col">
            <p class="flex items-center gap-[6px] <?= htmlspecialcharsbx($labelClass) ?> font-medium leading-[18px] text-primary">
                <img src="<?= belvebTemplateImage($row['icon']) ?>" width="<?= htmlspecialcharsbx($row['width']) ?>" height="<?= htmlspecialcharsbx($row['height']) ?>" alt="">
                <?= $row['label'] ?>
            </p>
            <?php if ($href !== '') { ?>
                <a class="pt-1 text-[15px] font-medium leading-[15px] text-foreground" href="<?= htmlspecialcharsbx($href) ?>"><?= $value ?></a>
            <?php } else { ?>
                <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground"><?= $value ?></p>
            <?php } ?>
        </div>
        <?php
    }
};
?>
<div class="flex w-full flex-col gap-6">
    <?php
    echo $APPLICATION->GetNavChain(
        false,
        0,
        SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php',
        true,
        false
    );
    ?>

    <section class="overflow-hidden rounded-[16px] border border-[#e7e7f0] bg-white" aria-labelledby="profile-name">
        <div class="relative min-h-[170px] overflow-hidden bg-[#333740] text-white">
            <img class="profile-cover absolute inset-0 h-full w-full max-w-none object-cover" src="<?= belvebTemplateImage('profile/cover.png') ?>" alt="">
            <button
                type="button"
                class="icon-button absolute top-[11px] right-[11px] bg-white/20 backdrop-blur"
                aria-label="<?= GetMessage('BELVEB_PROFILE_EDIT_PHOTO') ?>"
            >
                <img src="<?= belvebTemplateImage('profile/icon-edit.svg') ?>" width="24" height="24" alt="">
            </button>
            <div class="relative flex flex-col gap-4 py-4 pl-4 pr-16 sm:flex-row sm:items-center sm:gap-8 sm:py-[18px] sm:pl-8">
                <img
                    class="size-[110px] shrink-0 rounded-full border-2 border-white object-cover xl:size-[130px]"
                    src="<?= belvebTemplateImage('profile/avatar.png') ?>"
                    width="130"
                    height="130"
                    alt="<?= GetMessage('BELVEB_PROFILE_NAME') ?>"
                >
                <div class="flex min-w-0 flex-1 flex-col gap-[5px]">
                    <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <h1 id="profile-name" class="text-[24px] font-medium leading-[28px] text-white xl:text-[30px]"><?= GetMessage('BELVEB_PROFILE_NAME') ?></h1>
                            <p class="mt-[5px] text-[18px] leading-[18px] text-white xl:text-[20px]"><?= GetMessage('BELVEB_PROFILE_ROLE') ?></p>
                        </div>
                        <div class="flex w-full shrink-0 flex-col gap-[10px] sm:w-[227px]">
                            <a class="btn h-10 gap-[6px] rounded-[24px] bg-white px-4 text-[15px] font-medium leading-[15px] text-heading" href="#">
                                <img src="<?= belvebTemplateImage('profile/icon-edit-dark.svg') ?>" width="13" height="13" alt="">
                                <?= GetMessage('BELVEB_PROFILE_EDIT') ?>
                            </a>
                            <a class="btn h-10 rounded-[24px] border border-white bg-transparent px-4 text-[15px] font-medium leading-[15px] text-white" href="#"><?= GetMessage('BELVEB_PROFILE_PAYSLIP') ?></a>
                        </div>
                    </div>
                    <p class="text-[15px] leading-[18px] text-white/80"><?= GetMessage('BELVEB_PROFILE_NUMBER') ?></p>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-1 gap-6 px-4 py-6 xl:grid-cols-3 xl:gap-[50px] xl:px-8 xl:py-[34px]">
            <div class="flex flex-col gap-3">
                <h2 class="flex items-center gap-[15px] text-[20px] font-bold leading-7 text-heading">
                    <span class="inline-flex size-[35px] items-center justify-center rounded-full bg-tint">
                        <img src="<?= belvebTemplateImage('profile/icon-contacts.svg') ?>" width="16.7506" height="16.75" alt="">
                    </span>
                    <?= GetMessage('BELVEB_PROFILE_CONTACTS') ?>
                </h2>
                <div class="flex flex-col gap-[15px]">
                    <?php $renderRows($contactRows); ?>
                </div>
            </div>
            <div class="flex flex-col gap-3 xl:border-l xl:border-[#e7e7f0] xl:pl-[25px]">
                <h2 class="flex items-center gap-[15px] text-[20px] font-bold leading-7 text-heading">
                    <span class="inline-flex size-[35px] items-center justify-center rounded-full bg-tint">
                        <img src="<?= belvebTemplateImage('profile/icon-pin.svg') ?>" width="17" height="17" alt="">
                    </span>
                    <?= GetMessage('BELVEB_PROFILE_WORKPLACE') ?>
                </h2>
                <div class="flex flex-col gap-[15px]">
                    <?php $renderRows($workplaceRows); ?>
                </div>
            </div>
            <div class="flex flex-col gap-[15px] xl:border-l xl:border-[#e7e7f0] xl:pl-[25px]">
                <h2 class="flex items-center gap-[15px] text-[20px] font-bold leading-7 text-heading">
                    <span class="inline-flex size-[35px] items-center justify-center rounded-full bg-tint">
                        <img src="<?= belvebTemplateImage('profile/icon-person.svg') ?>" width="15.2812" height="16.5938" alt="">
                    </span>
                    <?= GetMessage('BELVEB_PROFILE_MANAGER') ?>
                </h2>
                <div class="flex items-start gap-5">
                    <img
                        class="size-[60px] shrink-0 rounded-full object-cover"
                        src="<?= belvebTemplateImage('profile/manager.png') ?>"
                        width="60"
                        height="60"
                        alt=""
                    >
                    <div class="min-w-0">
                        <p class="text-[18px] font-bold leading-[22px] text-foreground"><?= GetMessage('BELVEB_PROFILE_MANAGER_NAME') ?></p>
                        <p class="mt-[5px] text-[13px] leading-[15px] text-muted"><?= GetMessage('BELVEB_PROFILE_MANAGER_ROLE') ?></p>
                        <div class="mt-[9px] flex flex-col gap-[5px]">
                            <?php $renderRows($managerRows); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-[16px] border border-[#e7e7f0] bg-white px-[13px] py-[30px] shadow-[0_1px_1px_rgba(0,0,0,0.05)]" aria-labelledby="profile-duties">
        <div class="flex flex-col gap-[19px]">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="inline-flex size-[35px] shrink-0 items-center justify-center rounded-full bg-[#eef2ff]">
                        <img src="<?= belvebTemplateImage('profile/icon-duties.svg') ?>" width="21" height="21" alt="">
                    </span>
                    <div>
                        <h2 id="profile-duties" class="text-[20px] font-medium leading-5 text-[#1f2937]"><?= GetMessage('BELVEB_PROFILE_DUTIES') ?></h2>
                        <p class="mt-[2px] flex items-center gap-1 text-[15px] leading-5 text-[#9ca3af]">
                            <img src="<?= belvebTemplateImage('profile/icon-info.svg') ?>" width="15" height="15" alt="">
                            <?= GetMessage('BELVEB_PROFILE_DUTIES_META') ?>
                        </p>
                    </div>
                </div>
                <a class="btn h-10 shrink-0 gap-1 rounded-[10px] bg-[#6366f1] px-3 text-[15px] font-medium leading-4 text-white" href="#">
                    <img src="<?= belvebTemplateImage('profile/icon-instruction.svg') ?>" width="18" height="18" alt="">
                    <?= GetMessage('BELVEB_PROFILE_INSTRUCTION') ?>
                </a>
            </div>
            <p class="rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]"><?= GetMessage('BELVEB_PROFILE_DUTIES_TEXT') ?></p>
        </div>
    </section>

    <nav class="flex min-h-[60px] flex-wrap items-center justify-center gap-[35px] rounded-[24px] bg-[#e7e7f0] px-[15px] py-2 shadow-[0px_1px_1.5px_rgba(5,8,17,0.3)]" aria-label="<?= GetMessage('BELVEB_PROFILE_TABS_LABEL') ?>">
        <?php foreach ($tabs as $tab) { ?>
            <a
                class="<?= $tab['current']
                    ? 'inline-flex h-10 items-center justify-center rounded-[24px] bg-white px-3 text-[20px] font-medium leading-[15px] text-primary'
                    : 'inline-flex h-10 items-center justify-center rounded-[24px] px-3 text-[20px] font-medium leading-[15px] text-foreground' ?>"
                href="#"
                <?= $tab['current'] ? 'aria-current="page"' : '' ?>
            ><?= $tab['label'] ?></a>
        <?php } ?>
    </nav>
</div>
