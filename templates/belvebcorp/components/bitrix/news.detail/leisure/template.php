<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */

$card = is_array($arResult['LEISURE'] ?? null) ? $arResult['LEISURE'] : [];
$folder = $this->GetFolder();
$this->AddEditAction(
    $arResult['ID'],
    $arResult['EDIT_LINK'] ?? '',
    CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_EDIT')
);
$this->AddDeleteAction(
    $arResult['ID'],
    $arResult['DELETE_LINK'] ?? '',
    CIBlock::GetArrayByID((int) $arParams['IBLOCK_ID'], 'ELEMENT_DELETE'),
    ['CONFIRM' => GetMessage('BELVEB_LEISURE_DELETE_CONFIRM')]
);
?>
<article class="belveb-leisure-detail" id="<?= $this->GetEditAreaId($arResult['ID']) ?>">
    <div class="belveb-leisure-detail__media">
        <div class="belveb-leisure-detail__photo">
            <?php if (($card['PHOTO'] ?? '') !== '') { ?>
                <img src="<?= htmlspecialcharsbx($card['PHOTO']) ?>" alt="">
            <?php } ?>
            <?php if (($card['SECTION'] ?? '') !== '') { ?>
                <span class="belveb-leisure-detail__badge"><?= htmlspecialcharsbx($card['SECTION']) ?></span>
            <?php } ?>
        </div>
        <?php if (($card['PLACE'] ?? '') !== '') { ?>
            <div class="belveb-leisure-detail__place">
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-pin.svg') ?>" width="25" height="25" alt="">
                <span>
                    <span class="belveb-leisure-detail__place-label"><?= GetMessage('BELVEB_LEISURE_PLACE') ?></span>
                    <span class="belveb-leisure-detail__place-value"><?= htmlspecialcharsbx($card['PLACE']) ?></span>
                </span>
            </div>
        <?php } ?>
    </div>
    <div class="belveb-leisure-detail__main">
        <div class="belveb-leisure-detail__heading">
            <h2 class="belveb-leisure-detail__title"><?= htmlspecialcharsbx((string) ($arResult['~NAME'] ?? '')) ?></h2>
            <span class="belveb-leisure-detail__age"><?= htmlspecialcharsbx((string) ($card['AGE'] ?? '0+')) ?></span>
        </div>
        <div class="belveb-leisure-detail__facts">
            <?php if (($card['WHEN'] ?? '') !== '') { ?>
                <p class="belveb-leisure-detail__fact">
                    <img src="<?= htmlspecialcharsbx($folder . '/images/icon-calendar.svg') ?>" width="25" height="25" alt="">
                    <span><?= htmlspecialcharsbx($card['WHEN']) ?></span>
                </p>
            <?php } ?>
            <?php if (($card['PRICE'] ?? '') !== '') { ?>
                <p class="belveb-leisure-detail__fact">
                    <img src="<?= htmlspecialcharsbx($folder . '/images/icon-ticket.svg') ?>" width="25" height="25" alt="">
                    <span><?= htmlspecialcharsbx($card['PRICE']) ?></span>
                </p>
            <?php } ?>
        </div>
        <?php if (($card['HTML'] ?? '') !== '' || ($card['BLOCKS'] ?? []) !== []) { ?>
            <div class="belveb-leisure-detail__text belveb-editor" data-leisure-text>
                <?php if (($card['HTML'] ?? '') !== '') { ?>
                    <?= $card['HTML'] ?>
                <?php } else { ?>
                    <?php foreach ($card['BLOCKS'] as $block) { ?>
                        <p><?= htmlspecialcharsbx($block) ?></p>
                    <?php } ?>
                <?php } ?>
            </div>
            <button class="belveb-leisure-detail__expand" type="button" data-leisure-expand data-expand="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LEISURE_EXPAND')) ?>" data-collapse="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_LEISURE_COLLAPSE')) ?>" hidden>
                <span data-leisure-expand-label><?= GetMessage('BELVEB_LEISURE_EXPAND') ?></span>
                <img src="<?= htmlspecialcharsbx($folder . '/images/icon-expand.svg') ?>" width="20" height="20" alt="">
            </button>
        <?php } ?>
        <?php if (($card['URL'] ?? '') !== '') { ?>
            <a
                class="belveb-leisure-detail__go"
                href="<?= htmlspecialcharsbx($card['URL']) ?>"
                <?= !empty($card['EXTERNAL']) ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
            >
                <span><?= GetMessage('BELVEB_LEISURE_GO') ?></span>
                <?php if (!empty($card['EXTERNAL'])) { ?>
                    <svg width="15" height="15" viewBox="0 0 15 15" fill="none" aria-hidden="true">
                        <path d="M9.375 1.875H13.125V5.625" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
                        <path d="M6.25 8.75L13.125 1.875" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
                        <path d="M11.25 8.125V11.875C11.25 12.2065 11.1183 12.5245 10.8839 12.7589C10.6495 12.9933 10.3315 13.125 10 13.125H3.125C2.79348 13.125 2.47554 12.9933 2.24112 12.7589C2.0067 12.5245 1.875 12.2065 1.875 11.875V5C1.875 4.66848 2.0067 4.35054 2.24112 4.11612C2.47554 3.8817 2.79348 3.75 3.125 3.75H6.875" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor"/>
                    </svg>
                <?php } ?>
            </a>
        <?php } ?>
    </div>
</article>
<script>
(function () {
    var root = document.querySelector('.belveb-leisure-detail');
    if (!root || root.getAttribute('data-leisure-bound') === 'Y') {
        return;
    }
    root.setAttribute('data-leisure-bound', 'Y');
    var text = root.querySelector('[data-leisure-text]');
    var button = root.querySelector('[data-leisure-expand]');
    var label = root.querySelector('[data-leisure-expand-label]');
    if (!text || !button) {
        return;
    }
    var line = parseFloat(window.getComputedStyle(text).lineHeight);
    var collapsed = Math.round((line || 25) * 6);
    if (text.scrollHeight <= collapsed + 1) {
        return;
    }
    text.style.maxHeight = collapsed + 'px';
    button.hidden = false;
    var expand = button.getAttribute('data-expand') || (label ? label.textContent : '');
    var collapse = button.getAttribute('data-collapse') || expand;
    button.addEventListener('click', function () {
        var open = !button.classList.contains('is-open');
        button.classList.toggle('is-open', open);
        if (label) {
            label.textContent = open ? collapse : expand;
        }
        if (open) {
            text.style.maxHeight = text.scrollHeight + 'px';
            var duration = window.getComputedStyle(text).transitionDuration;
            if (duration === '0s' || duration === '0ms') {
                text.style.maxHeight = 'none';
            }
            return;
        }
        text.style.maxHeight = text.scrollHeight + 'px';
        text.offsetHeight;
        text.style.maxHeight = collapsed + 'px';
    });
    text.addEventListener('transitionend', function (event) {
        if (event.propertyName === 'max-height' && button.classList.contains('is-open')) {
            text.style.maxHeight = 'none';
        }
    });
})();
</script>
