<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arParams */
/** @var array $arResult */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$detailPage = ($arParams['DETAIL'] ?? '') === 'Y';
if ($items === []) {
    echo '<p class="text-[15px] text-[#9799b1]">' . GetMessage('BELVEB_ASSOCIATIONS_EMPTY') . '</p>';
    return;
}
?>
<div class="flex flex-col gap-5">
<?php foreach ($items as $item) {
    if (!is_array($item['ASSOCIATION'] ?? null)) {
        continue;
    }
    $this->AddEditAction(
        $item['ID'],
        $item['EDIT_LINK'] ?? '',
        CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_EDIT')
    );
    $this->AddDeleteAction(
        $item['ID'],
        $item['DELETE_LINK'] ?? '',
        CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_DELETE'),
        ['CONFIRM' => GetMessage('BELVEB_ASSOCIATIONS_DELETE_CONFIRM')]
    );
    $card = $item['ASSOCIATION'];
    $phoneClip = 'association-phone-' . (int) ($item['ID'] ?? 0);
    $icon = is_array($card['ICON'] ?? null) ? $card['ICON'] : ['src' => '', 'width' => 0, 'height' => 0];
    $photo = is_array($card['CHAIR_PHOTO'] ?? null) ? $card['CHAIR_PHOTO'] : ['src' => '', 'width' => 0, 'height' => 0];
    ?>
    <article class="belveb-association overflow-hidden rounded-[16px] border border-[#f1f5f9] bg-white shadow-[0px_1px_2px_rgba(0,0,0,0.05)]" id="<?= $this->GetEditAreaId($item['ID']) ?>">
        <div class="flex items-start gap-4 p-5 ">
            <div class="flex size-[55px] shrink-0 items-center justify-center rounded-[12px] bg-[#f7f8fc]">
                <?php if ($icon['src'] !== '') { ?>
                    <img
                        src="<?= htmlspecialcharsbx($icon['src']) ?>"
                        <?php if ($icon['width'] > 0 && $icon['height'] > 0) { ?>
                            width="<?= (int) $icon['width'] ?>"
                            height="<?= (int) $icon['height'] ?>"
                        <?php } ?>
                        class="h-auto w-auto max-h-[47px] max-w-[51px]"
                        alt=""
                    >
                <?php } ?>
            </div>
            <div class="min-w-0">
                <?php if ($card['SHORT_NAME'] !== '') { ?>
                    <span
                        class="inline-flex rounded-full px-2 py-1 text-[13px] leading-4"
                        style="background-color: <?= htmlspecialcharsbx($card['BADGE_BG']) ?>; color: <?= htmlspecialcharsbx($card['BADGE_TEXT']) ?>"
                    ><?= htmlspecialcharsbx($card['SHORT_NAME']) ?></span>
                <?php } ?>
                <h2 class="mt-1.5 break-words text-[20px] font-medium leading-[22px] text-[#333740]"><?= htmlspecialcharsbx($card['NAME']) ?></h2>
                <?php if (($card['PREVIEW_HTML'] ?? '') !== '') { ?>
                    <div class="belveb-association-html belveb-editor mt-1.5 text-[15px] leading-[18px] text-[#9799b1]"><?= $card['PREVIEW_HTML'] ?></div>
                <?php } elseif ($card['PREVIEW'] !== '') { ?>
                    <p class="mt-1.5 text-[15px] leading-[18px] text-[#9799b1]"><?= nl2br(htmlspecialcharsbx($card['PREVIEW'])) ?></p>
                <?php } ?>
            </div>
        </div>
        <div class="grid gap-3 px-5 pb-5 pt-5 sm:grid-cols-2">
            <?php if ($detailPage && ($card['CHAIR_NAME'] !== '' || $photo['src'] !== '')) {
                $icons = $this->GetFolder() . '/images/';
                ?>
                <div class="belveb-association-chair">
                    <?php if ($photo['src'] !== '') { ?>
                        <img class="belveb-association-chair__photo" src="<?= htmlspecialcharsbx($photo['src']) ?>" width="220" height="202" alt="">
                    <?php } elseif ($card['CHAIR_INITIALS'] !== '') { ?>
                        <span class="belveb-association-chair__initials"><?= htmlspecialcharsbx($card['CHAIR_INITIALS']) ?></span>
                    <?php } ?>
                    <div class="belveb-association-chair__info">
                        <?php if ($card['CHAIR_POSITION'] !== '') { ?>
                            <p class="belveb-association-chair__position"><?= htmlspecialcharsbx($card['CHAIR_POSITION']) ?></p>
                        <?php } ?>
                        <?php if ($card['CHAIR_NAME'] !== '') { ?>
                            <p class="belveb-association-chair__name"><?= htmlspecialcharsbx($card['CHAIR_NAME']) ?></p>
                        <?php } ?>
                        <?php if ($card['CHAIR_ABOUT'] !== '') { ?>
                            <p class="belveb-association-chair__about"><?= htmlspecialcharsbx($card['CHAIR_ABOUT']) ?></p>
                        <?php } ?>
                        <?php if ($card['CHAIR_TEL'] !== '' || $card['CHAIR_EMAIL'] !== '') { ?>
                            <div class="belveb-association-chair__contacts">
                                <?php if ($card['CHAIR_TEL'] !== '') { ?>
                                    <a href="<?= htmlspecialcharsbx('tel:' . $card['CHAIR_TEL']) ?>">
                                        <img src="<?= htmlspecialcharsbx($icons) ?>phone.svg" alt="" width="25" height="25">
                                        <?= htmlspecialcharsbx($card['CHAIR_PHONE']) ?>
                                    </a>
                                <?php } ?>
                                <?php if ($card['CHAIR_EMAIL'] !== '') { ?>
                                    <a href="<?= htmlspecialcharsbx('mailto:' . $card['CHAIR_EMAIL']) ?>">
                                        <img src="<?= htmlspecialcharsbx($icons) ?>mail.svg" alt="" width="25" height="25">
                                        <?= htmlspecialcharsbx($card['CHAIR_EMAIL']) ?>
                                    </a>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            <?php } else { ?>
            <div class="rounded-[12px] bg-[#f7f8fc] p-4">
                <p class="text-[12px] font-medium uppercase leading-4 tracking-[0.3px] text-[#9799b1]"><?= GetMessage('BELVEB_ASSOCIATIONS_CHAIR') ?></p>
                <div class="mt-2 flex items-center gap-3">
                    <?php if ($photo['src'] !== '') { ?>
                        <img
                            class="size-[55px] shrink-0 rounded-full object-cover"
                            src="<?= htmlspecialcharsbx($photo['src']) ?>"
                            width="55"
                            height="55"
                            alt=""
                        >
                    <?php } elseif ($card['CHAIR_INITIALS'] !== '') { ?>
                        <span class="flex size-[55px] shrink-0 items-center justify-center rounded-full bg-[#e0e7ff] text-[20px] font-bold leading-5 text-[#6177F3]"><?= htmlspecialcharsbx($card['CHAIR_INITIALS']) ?></span>
                    <?php } ?>
                    <div class="min-w-0">
                        <?php if ($card['CHAIR_NAME'] !== '') { ?>
                            <p class="text-[15px] font-medium leading-5 text-[#333740]"><?= htmlspecialcharsbx($card['CHAIR_NAME']) ?></p>
                        <?php } ?>
                        <?php if ($card['CHAIR_POSITION'] !== '') { ?>
                            <p class="text-[13px] leading-4 text-[#9799b1]"><?= htmlspecialcharsbx($card['CHAIR_POSITION']) ?></p>
                        <?php } ?>
                        <?php if ($card['CHAIR_TEL'] !== '') { ?>
                            <a class="mt-1 inline-flex items-center gap-1 text-[13px] leading-none text-[#333740]" href="<?= htmlspecialcharsbx('tel:' . $card['CHAIR_TEL']) ?>">
                                <svg class="shrink-0" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 17 17" fill="none" aria-hidden="true">
                                    <g clip-path="url(#<?= htmlspecialcharsbx($phoneClip) ?>)">
                                        <path d="M5.87633 2.60836C5.03483 1.90197 3.77971 2.00391 3.14206 2.89755C2.9714 3.13577 2.76873 3.42021 2.41909 3.85756C1.83533 4.59396 1.51825 5.50638 1.51954 6.44609C1.52083 7.3858 1.84042 8.29737 2.42621 9.03216C3.31748 10.1368 4.25142 11.252 5.29677 12.2962C6.34212 13.3415 7.45739 14.2755 8.562 15.1679C9.29693 15.7535 10.2086 16.0729 11.1483 16.074C12.088 16.0751 13.0004 15.7578 13.7366 15.1738C14.2024 14.8017 14.4939 14.599 14.7404 14.4224C15.6033 13.8062 15.7242 12.5973 15.0498 11.7795C14.5176 11.1311 13.9238 10.5148 13.3526 9.91157C12.8975 9.43156 12.1366 9.40075 11.6186 9.8132C11.48 9.92461 11.3069 10.0704 10.9573 10.3987C9.23875 9.37823 8.19695 8.32458 7.19428 6.63686C7.40065 6.42238 7.59796 6.19936 7.78569 5.96841C8.19814 5.45165 8.16732 4.69313 7.68495 4.24157C7.0959 3.69163 6.49738 3.12747 5.87633 2.60836Z" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="#6177F3"/>
                                    </g>
                                    <defs>
                                        <clipPath id="<?= htmlspecialcharsbx($phoneClip) ?>">
                                            <rect width="17" height="17" fill="white"/>
                                        </clipPath>
                                    </defs>
                                </svg>
                                <span style="padding-top: 3px"><?= htmlspecialcharsbx($card['CHAIR_PHONE']) ?></span>
                            </a>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php } ?>
            <?php if (!$detailPage) { ?>
                <div class="rounded-[12px] border border-[#e7e7f0] bg-[rgba(238,242,255,0.5)] p-4">
                    <p class="text-[13px] font-medium uppercase leading-4 tracking-[0.3px] text-[#6177F3]"><?= GetMessage('BELVEB_ASSOCIATIONS_JOIN') ?></p>
                    <?php if ($card['JOIN_TEXT'] !== '') { ?>
                        <p class="mt-2 text-[15px] leading-[18px] text-[#333740]"><?= nl2br(htmlspecialcharsbx($card['JOIN_TEXT'])) ?></p>
                    <?php } ?>
                    <?php if ($card['EMAIL'] !== '') { ?>
                        <a class="mt-3 inline-flex items-center gap-1.5 rounded-[8px] border border-[#e7e7f0] bg-white px-3 py-2 text-[13px] leading-4 text-[#333740]" href="<?= htmlspecialcharsbx('mailto:' . $card['EMAIL']) ?>">
                            <svg class="shrink-0" xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 23 23" fill="none" aria-hidden="true">
                                <path d="M4.56306 2.55554C3.69163 2.55554 2.8559 2.91352 2.23971 3.55071C1.62352 4.18791 1.27734 5.05214 1.27734 5.95327V15.7689C1.27734 16.6701 1.62352 17.5343 2.23971 18.1715C2.8559 18.8087 3.69163 19.1667 4.56306 19.1667H18.4361C19.3075 19.1667 20.1432 18.8087 20.7594 18.1715C21.3756 17.5343 21.7218 16.6701 21.7218 15.7689V5.95327C21.7218 5.05214 21.3756 4.18791 20.7594 3.55071C20.1432 2.91352 19.3075 2.55554 18.4361 2.55554H4.56306ZM20.2615 6.63508L11.4996 11.5135L2.73766 6.63508V5.95327C2.73766 5.45264 2.92998 4.97251 3.27231 4.61852C3.61464 4.26452 4.07893 4.06564 4.56306 4.06564H18.4361C18.9202 4.06564 19.3845 4.26452 19.7268 4.61852C20.0692 4.97251 20.2615 5.45264 20.2615 5.95327V6.63508ZM2.73766 8.3498L11.1535 13.0364C11.2598 13.0956 11.3788 13.1266 11.4996 13.1266C11.6204 13.1266 11.7393 13.0956 11.8457 13.0364L20.2615 8.3498V15.7689C20.2615 16.2696 20.0692 16.7497 19.7268 17.1037C19.3845 17.4577 18.9202 17.6566 18.4361 17.6566H4.56306C4.07893 17.6566 3.61464 17.4577 3.27231 17.1037C2.92998 16.7497 2.73766 16.2696 2.73766 15.7689V8.3498Z" fill="#6177F3"/>
                            </svg>
                            <?= htmlspecialcharsbx($card['EMAIL']) ?>
                        </a>
                    <?php } ?>
                    <?php if ($card['APPLY_URL'] !== '') { ?>
                        <a class="mt-3 inline-flex items-center gap-1 text-[15px] font-medium leading-[18px] text-[#6177F3]" href="<?= htmlspecialcharsbx($card['APPLY_URL']) ?>" target="_blank" rel="noopener noreferrer">
                            <?= GetMessage('BELVEB_ASSOCIATIONS_APPLY') ?>
                        </a>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <?php if ($detailPage) { ?>
            <?php if (($card['DETAIL_HTML'] ?? '') !== '') { ?>
                <div class="belveb-association-html belveb-editor border-t border-[#f1f5f9] px-5 py-5 text-[20px] leading-[23px] text-[#333740]"><?= $card['DETAIL_HTML'] ?></div>
            <?php } elseif ($card['DETAIL'] !== '') { ?>
                <div class="border-t border-[#f1f5f9] px-5 py-5 whitespace-pre-line text-[20px] leading-[23px] text-[#333740]"><?= htmlspecialcharsbx($card['DETAIL']) ?></div>
            <?php } ?>
            <?php if ($card['JOIN_FILE'] !== '') { ?>
                <div class="border-t border-[#f1f5f9] px-5 py-5">
                    <a class="belveb-association-file" href="<?= htmlspecialcharsbx($card['JOIN_FILE']) ?>" target="_blank" rel="noopener noreferrer">
                        <img src="<?= htmlspecialcharsbx($this->GetFolder()) ?>/images/file.svg" alt="" width="22" height="25">
                        <?= GetMessage('BELVEB_ASSOCIATIONS_JOIN_FILE') ?>
                    </a>
                </div>
            <?php } ?>
        <?php } elseif ($card['DETAIL_URL'] !== '') { ?>
            <div class="border-t border-[#f1f5f9] px-5 py-3">
                <a class="inline-flex items-center gap-1 text-[15px] font-medium leading-[18px] text-[#6177F3]" href="<?= htmlspecialcharsbx($card['DETAIL_URL']) ?>">
                    <?= GetMessage('BELVEB_ASSOCIATIONS_MORE') ?>
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M3 8h10M9 4l4 4-4 4" stroke="#6177F3" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>
        <?php } ?>
    </article>
    <?php if ($detailPage && is_array($card['GROUPS'] ?? null) && $card['GROUPS'] !== []) {
        $icons = $this->GetFolder() . '/images/';
        foreach ($card['GROUPS'] as $group) {
            if (!is_array($group) || !is_array($group['PEOPLE'] ?? null) || $group['PEOPLE'] === []) {
                continue;
            }
            ?>
            <section class="belveb-association-group">
                <?php if (($group['TITLE'] ?? '') !== '') { ?>
                    <h3 class="belveb-association-group__title"><?= htmlspecialcharsbx($group['TITLE']) ?></h3>
                <?php } ?>
                <div class="belveb-association-group__people">
                    <?php foreach ($group['PEOPLE'] as $person) {
                        if (!is_array($person)) {
                            continue;
                        }
                        ?>
                        <div class="belveb-association-person">
                            <?php if (($person['ROLE'] ?? '') !== '') { ?>
                                <p class="belveb-association-person__role"><?= htmlspecialcharsbx($person['ROLE']) ?></p>
                            <?php } ?>
                            <div class="belveb-association-person__body">
                                <?php if (($person['PHOTO'] ?? '') !== '') { ?>
                                    <img class="belveb-association-person__photo" src="<?= htmlspecialcharsbx($person['PHOTO']) ?>" width="85" height="85" alt="">
                                <?php } else { ?>
                                    <span class="belveb-association-person__initials" style="background-color: <?= htmlspecialcharsbx($person['COLOR'] ?? '#6177f3') ?>"><?= htmlspecialcharsbx($person['INITIALS'] ?? '') ?></span>
                                <?php } ?>
                                <div class="belveb-association-person__text">
                                    <div class="belveb-association-person__about">
                                        <p class="belveb-association-person__name"><?= htmlspecialcharsbx($person['NAME'] ?? '') ?></p>
                                        <?php if (($person['POSITION'] ?? '') !== '') { ?>
                                            <p class="belveb-association-person__position"><?= htmlspecialcharsbx($person['POSITION']) ?></p>
                                        <?php } ?>
                                        <?php if (($person['DEPARTMENT'] ?? '') !== '') { ?>
                                            <p class="belveb-association-person__department"><?= htmlspecialcharsbx($person['DEPARTMENT']) ?></p>
                                        <?php } ?>
                                    </div>
                                    <?php if (($person['TEL'] ?? '') !== '' || ($person['EMAIL'] ?? '') !== '') { ?>
                                        <div class="belveb-association-person__contacts">
                                            <?php if (($person['TEL'] ?? '') !== '') { ?>
                                                <a href="<?= htmlspecialcharsbx('tel:' . $person['TEL']) ?>">
                                                    <img src="<?= htmlspecialcharsbx($icons) ?>phone.svg" alt="" width="17" height="17">
                                                    <?= htmlspecialcharsbx($person['PHONE']) ?>
                                                </a>
                                            <?php } ?>
                                            <?php if (($person['EMAIL'] ?? '') !== '') { ?>
                                                <a href="<?= htmlspecialcharsbx('mailto:' . $person['EMAIL']) ?>">
                                                    <img src="<?= htmlspecialcharsbx($icons) ?>mail.svg" alt="" width="17" height="17">
                                                    <?= htmlspecialcharsbx($person['EMAIL']) ?>
                                                </a>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </section>
            <?php
        }
    } ?>
<?php } ?>
</div>
