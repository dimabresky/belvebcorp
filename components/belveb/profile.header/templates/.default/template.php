<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$profile = is_array($arResult) ? $arResult : [];
$name = (string) ($profile['NAME'] ?? '');
$position = (string) ($profile['POSITION'] ?? '');
$tabel = (string) ($profile['TABEL'] ?? '');
$photo = (string) ($profile['PHOTO'] ?? '');

$contactRows = [];
$email = (string) ($profile['EMAIL'] ?? '');
if ($email !== '') {
    $contactRows[] = [
        'icon' => 'profile/icon-mail.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_MAIL'),
        'value' => $email,
        'href' => 'mailto:' . $email,
    ];
}
$phone = (string) ($profile['PHONE'] ?? '');
if ($phone !== '') {
    $contactRows[] = [
        'icon' => 'profile/icon-phone.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_PHONE'),
        'value' => $phone,
        'href' => (string) ($profile['PHONE_HREF'] ?? ''),
    ];
}
$innerPhone = (string) ($profile['INNER_PHONE'] ?? '');
if ($innerPhone !== '') {
    $contactRows[] = [
        'icon' => 'profile/icon-phone.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_EXTENSION'),
        'value' => $innerPhone,
        'href' => '',
    ];
}

$workplaceRows = [];
$department = (string) ($profile['DEPARTMENT'] ?? '');
if ($department !== '') {
    $workplaceRows[] = [
        'icon' => 'profile/icon-org.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_DEPARTMENT'),
        'value' => $department,
        'href' => '',
    ];
}
if ($position !== '') {
    $workplaceRows[] = [
        'icon' => 'profile/icon-briefcase.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_POSITION'),
        'value' => $position,
        'href' => '',
    ];
}
$address = (string) ($profile['ADDRESS'] ?? '');
if ($address !== '') {
    $workplaceRows[] = [
        'icon' => 'profile/icon-office.svg',
        'width' => '17',
        'height' => '17',
        'label' => GetMessage('BELVEB_PROFILE_OFFICE'),
        'value' => $address,
        'href' => '',
    ];
}

$manager = is_array($profile['MANAGER'] ?? null) ? $profile['MANAGER'] : null;
$managerRows = [];
if ($manager !== null) {
    $managerEmail = (string) ($manager['EMAIL'] ?? '');
    if ($managerEmail !== '') {
        $managerRows[] = [
            'icon' => 'profile/icon-mail.svg',
            'width' => '17',
            'height' => '17',
            'labelClass' => 'text-[13px]',
            'label' => GetMessage('BELVEB_PROFILE_MAIL'),
            'value' => $managerEmail,
            'href' => 'mailto:' . $managerEmail,
        ];
    }
    $managerPhone = (string) ($manager['PHONE'] ?? '');
    if ($managerPhone !== '') {
        $managerRows[] = [
            'icon' => 'profile/icon-phone.svg',
            'width' => '17',
            'height' => '17',
            'labelClass' => 'text-[13px]',
            'label' => GetMessage('BELVEB_PROFILE_PHONE'),
            'value' => $managerPhone,
            'href' => (string) ($manager['PHONE_HREF'] ?? ''),
        ];
    }
}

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
                <a class="pt-1 text-[15px] font-medium leading-[15px] text-foreground" href="<?= htmlspecialcharsbx($href) ?>"><?= htmlspecialcharsbx($value) ?></a>
            <?php } else { ?>
                <p class="pt-1 text-[15px] font-medium leading-[15px] text-foreground"><?= htmlspecialcharsbx($value) ?></p>
            <?php } ?>
        </div>
        <?php
    }
};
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
            <?php if ($photo !== '') { ?>
                <img
                    class="size-[110px] shrink-0 rounded-full border-2 border-white object-cover xl:size-[130px]"
                    src="<?= htmlspecialcharsbx($photo) ?>"
                    width="130"
                    height="130"
                    alt="<?= htmlspecialcharsbx($name) ?>"
                >
            <?php } else { ?>
                <span class="inline-flex size-[110px] shrink-0 rounded-full border-2 border-white bg-white/15 xl:size-[130px]" aria-hidden="true"></span>
            <?php } ?>
            <div class="flex min-w-0 flex-1 flex-col gap-[5px]">
                <div class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h1 id="profile-name" class="text-[24px] font-medium leading-[28px] text-white xl:text-[30px]"><?= htmlspecialcharsbx($name) ?></h1>
                        <?php if ($position !== '') { ?>
                            <p class="mt-[5px] text-[18px] leading-[18px] text-white xl:text-[20px]"><?= htmlspecialcharsbx($position) ?></p>
                        <?php } ?>
                    </div>
                    <div class="flex w-full shrink-0 flex-col gap-[10px] sm:w-[227px]">
                        <a class="btn h-10 gap-[6px] rounded-[24px] bg-white px-4 text-[15px] font-medium leading-[15px] text-heading" href="#">
                            <img src="<?= belvebTemplateImage('profile/icon-edit-dark.svg') ?>" width="13" height="13" alt="">
                            <?= GetMessage('BELVEB_PROFILE_EDIT') ?>
                        </a>
                        <a class="btn h-10 rounded-[24px] border border-white bg-transparent px-4 text-[15px] font-medium leading-[15px] text-white" href="#"><?= GetMessage('BELVEB_PROFILE_PAYSLIP') ?></a>
                    </div>
                </div>
                <?php if ($tabel !== '') { ?>
                    <p class="text-[15px] leading-[18px] text-white/80"><?= GetMessage('BELVEB_PROFILE_NUMBER') ?> <?= htmlspecialcharsbx($tabel) ?></p>
                <?php } ?>
            </div>
        </div>
    </div>
    <div class="grid grid-cols-1 gap-6 px-4 py-6 min-[30rem]:grid-cols-2 xl:grid-cols-3 xl:gap-[50px] xl:px-8 xl:py-[34px]">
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
        <div class="flex flex-col gap-3 min-[30rem]:border-l min-[30rem]:border-[#e7e7f0] min-[30rem]:pl-[25px]">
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
        <?php if ($manager !== null) { ?>
            <?php
            $managerName = (string) ($manager['NAME'] ?? '');
            $managerPosition = (string) ($manager['POSITION'] ?? '');
            $managerPhoto = (string) ($manager['PHOTO'] ?? '');
            ?>
            <div class="flex flex-col gap-[15px] min-[30rem]:border-l min-[30rem]:border-[#e7e7f0] min-[30rem]:pl-[25px]">
                <h2 class="flex items-center gap-[15px] text-[20px] font-bold leading-7 text-heading">
                    <span class="inline-flex size-[35px] items-center justify-center rounded-full bg-tint">
                        <img src="<?= belvebTemplateImage('profile/icon-person.svg') ?>" width="15.2812" height="16.5938" alt="">
                    </span>
                    <?= GetMessage('BELVEB_PROFILE_MANAGER') ?>
                </h2>
                <div class="flex items-start gap-5">
                    <?php if ($managerPhoto !== '') { ?>
                        <img
                            class="size-[60px] shrink-0 rounded-full object-cover"
                            src="<?= htmlspecialcharsbx($managerPhoto) ?>"
                            width="60"
                            height="60"
                            alt="<?= htmlspecialcharsbx($managerName) ?>"
                        >
                    <?php } else { ?>
                        <span class="inline-flex size-[60px] shrink-0 rounded-full bg-[#e7e7f0]" aria-hidden="true"></span>
                    <?php } ?>
                    <div class="min-w-0">
                        <?php if ($managerName !== '') { ?>
                            <p class="text-[18px] font-bold leading-[22px] text-foreground"><?= htmlspecialcharsbx($managerName) ?></p>
                        <?php } ?>
                        <?php if ($managerPosition !== '') { ?>
                            <p class="mt-[5px] text-[13px] leading-[15px] text-muted"><?= htmlspecialcharsbx($managerPosition) ?></p>
                        <?php } ?>
                        <div class="mt-[9px] flex flex-col gap-[5px]">
                            <?php $renderRows($managerRows); ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</section>

<section class="rounded-[16px] border border-[#e7e7f0] bg-white px-[13px] py-[30px] shadow-[0_1px_1px_rgba(0,0,0,0.05)]" aria-labelledby="profile-duties">
    <div class="flex flex-col gap-[19px]">
        <div class="flex items-start gap-3">
            <span class="inline-flex size-[35px] shrink-0 items-center justify-center rounded-full bg-[#eef2ff]">
                <img src="<?= belvebTemplateImage('profile/icon-duties.svg') ?>" width="21" height="21" alt="">
            </span>
            <h2 id="profile-duties" class="text-[20px] font-medium leading-5 text-[#1f2937]"><?= GetMessage('BELVEB_PROFILE_DUTIES') ?></h2>
        </div>
        <?php if (!empty($profile['DUTIES_EMPTY'])) { ?>
            <p class="rounded-[12px] bg-[#f9fafb] p-3 text-[15px] leading-[18px] text-[#4b5563]"><?= GetMessage('BELVEB_PROFILE_DUTIES_EMPTY') ?></p>
        <?php } ?>
    </div>
</section>
