<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var CBitrixComponent $component */
/** @var array $arResult */
/** @var array $arParams */

$guest = !empty($arResult['GUEST']);
$params = is_array($arResult['PARAMS'] ?? null) ? $arResult['PARAMS'] : [];
$grid = 'grid grid-cols-1 items-stretch gap-[17px] xl:grid-cols-[minmax(0,1fr)_310px]';
?>
<?php if ($guest) {
    $userIcon = SITE_TEMPLATE_PATH . '/images/icon-user.svg';
    $lockIcon = $templateFolder . '/images/icon-lock.svg';
    $enterIcon = $templateFolder . '/images/icon-enter.svg';
    $authUrl = (string) ($arResult['AUTH_URL'] ?? '/auth/?backurl=' . rawurlencode('/'));
    $guestPhotos = [];
    for ($i = 1; $i <= 4; $i++) {
        $guestPhotos[] = $templateFolder . '/images/guest-' . $i . '.png';
    }
    ?>
<div data-home-employees data-home-guest class="relative <?= $grid ?>">
    <?php
    include __DIR__ . '/ui/guest-employees.php';
    include __DIR__ . '/ui/guest-events.php';
    ?>
    <div data-home-guest-overlay class="absolute inset-0 z-10 flex items-center justify-center px-4">
        <div class="flex w-full max-w-[640px] items-center gap-5 rounded-[10px] border border-primary bg-tint px-5 py-3">
            <span class="employees-home-lock flex size-[45px] shrink-0 items-center justify-center rounded-[10px] bg-surface">
                <img src="<?= htmlspecialcharsbx($lockIcon) ?>" width="22" height="22" alt="">
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-[18px] font-medium leading-[22px] text-heading"><?= GetMessage('BELVEB_HOME_EMPLOYEES_LOCK_TITLE') ?></span>
                <span class="mt-1 block text-[16px] leading-[18px] text-foreground"><?= GetMessage('BELVEB_HOME_EMPLOYEES_LOCK_TEXT') ?></span>
            </span>
            <a class="btn btn-primary h-10 shrink-0 gap-1 rounded-[10px] px-3 text-[20px]" href="<?= htmlspecialcharsbx($authUrl) ?>">
                <img src="<?= htmlspecialcharsbx($enterIcon) ?>" width="25" height="25" alt="">
                <?= GetMessage('BELVEB_HOME_EMPLOYEES_LOGIN') ?>
            </a>
        </div>
    </div>
</div>
<?php } else { ?>
<div data-home-employees class="<?= $grid ?>">
    <?php
    $APPLICATION->IncludeComponent(
        'belveb:employees.birthdays.home',
        '',
        [
            'LIMIT' => (int) ($params['BIRTHDAYS_LIMIT'] ?? 4),
            'LIST_URL' => (string) ($params['BIRTHDAYS_URL'] ?? '/employers/birthdays/'),
        ],
        $component,
        ['HIDE_ICONS' => 'Y']
    );
    $APPLICATION->IncludeComponent(
        'belveb:home.events',
        '',
        [
            'BIRTHDAYS_URL' => (string) ($params['BIRTHDAYS_URL'] ?? '/employers/birthdays/'),
        ],
        $component,
        ['HIDE_ICONS' => 'Y']
    );
    ?>
</div>
<?php } ?>
