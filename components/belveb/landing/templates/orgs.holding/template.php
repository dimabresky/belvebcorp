<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$data = is_array($arResult['DATA'] ?? null) ? $arResult['DATA'] : [];
$orgs = [];
foreach (\Belveb\Landing\Values::rows($data['items'] ?? [], 24) as $row) {
    $name = \Belveb\Landing\Values::text($row['name'] ?? '', 180);
    $activity = \Belveb\Landing\Values::text($row['activity'] ?? '', 160);
    $goals = \Belveb\Landing\Values::text($row['goals'] ?? '', 2000);
    $director = \Belveb\Landing\Values::text($row['director'] ?? '', 180);
    $address = \Belveb\Landing\Values::text($row['address'] ?? '', 300);
    $email = \Belveb\Landing\Values::text($row['email'] ?? '', 180);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $email = '';
    }
    $phoneRows = \Belveb\Landing\Values::rows($row['phones'] ?? [], 8);
    if ($phoneRows === [] && is_string($row['phone'] ?? null) && $row['phone'] !== '') {
        $phoneRows = [['label' => '', 'number' => $row['phone']]];
    }
    $phones = [];
    foreach ($phoneRows as $phoneRow) {
        $number = \Belveb\Landing\Values::text($phoneRow['number'] ?? '', 40);
        if (preg_match('/^\+?[0-9][0-9\s().-]{5,30}$/', $number) !== 1) {
            continue;
        }
        $phones[] = [
            'LABEL' => \Belveb\Landing\Values::text($phoneRow['label'] ?? '', 80),
            'TEXT' => $number,
            'HREF' => 'tel:' . preg_replace('/[^\d+]/', '', $number),
        ];
    }
    $site = \Belveb\Landing\Values::text($row['site'] ?? '', 180);
    $siteHref = '';
    $siteLabel = '';
    if (preg_match('#^https?://#i', $site) === 1) {
        $siteHref = \Belveb\Landing\Values::link($site);
        $siteLabel = rtrim((string) preg_replace('#^https?://#i', '', $siteHref), '/');
    } elseif (preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i', $site) === 1) {
        $siteHref = 'https://' . $site;
        $siteLabel = $site;
    }
    if ($name === '' && $activity === '') {
        continue;
    }
    $orgs[] = [
        'NAME' => $name,
        'ACTIVITY' => $activity,
        'GOALS' => $goals,
        'DIRECTOR' => $director,
        'EMAIL' => $email,
        'SITE_HREF' => $siteHref,
        'SITE_LABEL' => $siteLabel,
        'PHONES' => $phones,
        'ADDRESS' => $address,
    ];
}
if ($orgs === []) {
    return;
}
$uid = 'holding-' . substr(md5(serialize(array_column($orgs, 'NAME'))), 0, 8);
$icons = SITE_TEMPLATE_PATH . '/images/about/holding/';
?>
<section class="belveb-holding" data-belveb-holding>
    <div class="belveb-holding__nav" role="tablist" aria-label="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_HOLDING_LIST')) ?>">
        <p class="belveb-holding__caption"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_HOLDING_LIST')) ?></p>
        <?php foreach ($orgs as $index => $org) {
            $active = $index === 0;
            ?>
            <button class="belveb-holding__tab<?= $active ? ' is-active' : '' ?>" type="button" role="tab" id="<?= $uid ?>-tab-<?= $index ?>" aria-controls="<?= $uid ?>-panel-<?= $index ?>" aria-selected="<?= $active ? 'true' : 'false' ?>" data-holding-tab="<?= $index ?>">
                <?php if ($org['NAME'] !== '') { ?>
                    <span class="belveb-holding__tab-name"><?= htmlspecialcharsbx($org['NAME']) ?></span>
                <?php } ?>
                <?php if ($org['ACTIVITY'] !== '') { ?>
                    <span class="belveb-holding__tab-activity"><?= htmlspecialcharsbx($org['ACTIVITY']) ?></span>
                <?php } ?>
            </button>
        <?php } ?>
    </div>
    <div class="belveb-holding__detail">
        <?php foreach ($orgs as $index => $org) {
            $contacts = [];
            if ($org['DIRECTOR'] !== '') {
                $contacts[] = ['ICON' => 'director.svg', 'LABEL' => 'BELVEB_LANDING_HOLDING_DIRECTOR', 'TEXT' => $org['DIRECTOR'], 'WIDE' => false];
            }
            if ($org['EMAIL'] !== '') {
                $contacts[] = ['ICON' => 'mail.svg', 'LABEL' => 'BELVEB_LANDING_HOLDING_EMAIL', 'TEXT' => $org['EMAIL'], 'HREF' => 'mailto:' . $org['EMAIL'], 'WIDE' => false];
            }
            if ($org['SITE_LABEL'] !== '') {
                $contacts[] = ['ICON' => 'site.svg', 'LABEL' => 'BELVEB_LANDING_HOLDING_SITE', 'TEXT' => $org['SITE_LABEL'], 'HREF' => $org['SITE_HREF'], 'EXTERNAL' => true, 'WIDE' => false];
            }
            foreach ($org['PHONES'] as $phone) {
                $contacts[] = [
                    'ICON' => 'phone.svg',
                    'LABEL' => 'BELVEB_LANDING_HOLDING_PHONE',
                    'LABEL_TEXT' => $phone['LABEL'],
                    'TEXT' => $phone['TEXT'],
                    'HREF' => $phone['HREF'],
                    'WIDE' => false,
                ];
            }
            if ($org['ADDRESS'] !== '') {
                $contacts[] = ['ICON' => 'pin.svg', 'LABEL' => 'BELVEB_LANDING_HOLDING_ADDRESS', 'TEXT' => $org['ADDRESS'], 'WIDE' => true];
            }
            ?>
            <article class="belveb-holding__card" role="tabpanel" id="<?= $uid ?>-panel-<?= $index ?>" aria-labelledby="<?= $uid ?>-tab-<?= $index ?>" data-holding-panel="<?= $index ?>"<?= $index === 0 ? '' : ' hidden' ?>>
                <?php if ($org['NAME'] !== '') { ?>
                    <h2 class="belveb-holding__title"><?= htmlspecialcharsbx($org['NAME']) ?></h2>
                <?php } ?>
                <?php if ($org['GOALS'] !== '' || $contacts !== []) { ?>
                    <div class="belveb-holding__body">
                        <?php if ($org['GOALS'] !== '') { ?>
                            <p class="belveb-holding__label"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_HOLDING_GOALS')) ?></p>
                            <p class="belveb-holding__goals"><?= nl2br(htmlspecialcharsbx($org['GOALS']), false) ?></p>
                        <?php } ?>
                        <?php if ($contacts !== []) { ?>
                            <p class="belveb-holding__label<?= $org['GOALS'] !== '' ? ' belveb-holding__label--next' : '' ?>"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_LANDING_HOLDING_CONTACTS')) ?></p>
                            <div class="belveb-holding__contacts">
                                <?php foreach ($contacts as $contact) { ?>
                                    <div class="belveb-holding__contact<?= $contact['WIDE'] ? ' belveb-holding__contact--wide' : '' ?>">
                                        <span class="belveb-holding__icon">
                                            <img src="<?= htmlspecialcharsbx($icons . $contact['ICON']) ?>" alt="" width="18" height="18">
                                        </span>
                                        <span class="belveb-holding__contact-copy">
                                            <?php
                                            $contactLabel = trim((string) ($contact['LABEL_TEXT'] ?? ''));
                                            if ($contactLabel === '') {
                                                $contactLabel = (string) GetMessage($contact['LABEL']);
                                            }
                                            ?>
                                            <span class="belveb-holding__contact-label"><?= htmlspecialcharsbx($contactLabel) ?></span>
                                            <?php if (($contact['HREF'] ?? '') !== '') { ?>
                                                <a href="<?= htmlspecialcharsbx($contact['HREF']) ?>"<?= !empty($contact['EXTERNAL']) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= htmlspecialcharsbx($contact['TEXT']) ?></a>
                                            <?php } else { ?>
                                                <span class="belveb-holding__contact-value"><?= htmlspecialcharsbx($contact['TEXT']) ?></span>
                                            <?php } ?>
                                        </span>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </article>
        <?php } ?>
    </div>
</section>
