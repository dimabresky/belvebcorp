<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @var array $arParams */

$card = is_array($arResult['DISCOUNT'] ?? null) ? $arResult['DISCOUNT'] : [];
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
    ['CONFIRM' => GetMessage('BELVEB_DISCOUNT_DELETE_CONFIRM')]
);
?>
<article class="belveb-discount-detail" id="<?= $this->GetEditAreaId($arResult['ID']) ?>">
    <div class="belveb-discount-detail__banner">
        <?php if (($card['PHOTO'] ?? '') !== '') { ?>
            <img class="belveb-discount-detail__photo" src="<?= htmlspecialcharsbx($card['PHOTO']) ?>" alt="">
        <?php } ?>
        <span class="belveb-discount-detail__shade"></span>
        <?php if (($card['LOGO'] ?? '') !== '') { ?>
            <span class="belveb-discount-detail__logo"><img src="<?= htmlspecialcharsbx($card['LOGO']) ?>" alt=""></span>
        <?php } ?>
        <div class="belveb-discount-detail__intro">
            <?php if (($card['SECTION'] ?? '') !== '') { ?>
                <span class="belveb-discount-detail__badge"><?= htmlspecialcharsbx($card['SECTION']) ?></span>
            <?php } ?>
            <h2 class="belveb-discount-detail__title"><?= htmlspecialcharsbx((string) ($arResult['~NAME'] ?? '')) ?></h2>
            <div class="belveb-discount-detail__facts">
                <?php if (($card['DISCOUNT'] ?? '') !== '') { ?>
                    <div class="belveb-discount-detail__fact">
                        <span class="belveb-discount-detail__icon"><img src="<?= htmlspecialcharsbx($folder . '/images/icon-sale.svg') ?>" width="20" height="20" alt=""></span>
                        <span>
                            <span class="belveb-discount-detail__fact-label"><?= GetMessage('BELVEB_DISCOUNT_VALUE') ?></span>
                            <span class="belveb-discount-detail__fact-value"><?= htmlspecialcharsbx($card['DISCOUNT']) ?></span>
                        </span>
                    </div>
                <?php } ?>
                <?php if (($card['UNTIL'] ?? '') !== '') { ?>
                    <div class="belveb-discount-detail__fact">
                        <span class="belveb-discount-detail__icon"><img src="<?= htmlspecialcharsbx($folder . '/images/icon-calendar.svg') ?>" width="20" height="20" alt=""></span>
                        <span>
                            <span class="belveb-discount-detail__fact-label"><?= GetMessage('BELVEB_DISCOUNT_UNTIL') ?></span>
                            <span class="belveb-discount-detail__fact-value"><?= htmlspecialcharsbx($card['UNTIL']) ?></span>
                        </span>
                    </div>
                <?php } ?>
                <?php if (($card['ADDRESS'] ?? '') !== '') { ?>
                    <div class="belveb-discount-detail__fact">
                        <span class="belveb-discount-detail__icon"><img src="<?= htmlspecialcharsbx($folder . '/images/icon-location.svg') ?>" width="20" height="20" alt=""></span>
                        <span>
                            <span class="belveb-discount-detail__fact-label"><?= GetMessage('BELVEB_DISCOUNT_ADDRESS') ?></span>
                            <span class="belveb-discount-detail__fact-value"><?= htmlspecialcharsbx($card['ADDRESS']) ?></span>
                        </span>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
    <?php if (($card['HTML'] ?? '') !== '' || ($card['BLOCKS'] ?? []) !== []) { ?>
        <div class="belveb-discount-detail__text belveb-editor">
            <?php if (($card['HTML'] ?? '') !== '') { ?>
                <?= $card['HTML'] ?>
            <?php } else { ?>
                <?php foreach ($card['BLOCKS'] as $block) {
                    if ($block['type'] === 'gap') { ?>
                        <div class="belveb-discount-detail__gap"></div>
                    <?php } elseif ($block['type'] === 'heading') { ?>
                        <h3 class="belveb-discount-detail__heading"><?= htmlspecialcharsbx($block['text']) ?></h3>
                    <?php } else { ?>
                        <p><?= htmlspecialcharsbx($block['text']) ?></p>
                    <?php }
                } ?>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if (($card['PROMO'] ?? '') !== '') { ?>
        <div class="belveb-discount-detail__promo">
            <div>
                <p class="belveb-discount-detail__promo-label">
                    <img src="<?= htmlspecialcharsbx($folder . '/images/icon-promo.svg') ?>" width="14" height="14" alt="">
                    <?= GetMessage('BELVEB_DISCOUNT_PROMO') ?>
                </p>
                <p class="belveb-discount-detail__promo-code" data-discount-promo><?= htmlspecialcharsbx($card['PROMO']) ?></p>
                <p class="belveb-discount-detail__promo-hint"><?= GetMessage('BELVEB_DISCOUNT_PROMO_HINT') ?></p>
            </div>
            <button class="belveb-discount-detail__copy" type="button" data-discount-copy data-copied="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_DISCOUNT_COPIED')) ?>">
                <svg width="25" height="25" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M7.5 5C7.5 4.33696 7.76339 3.70107 8.23223 3.23223C8.70107 2.76339 9.33696 2.5 10 2.5H14.4825C14.9796 2.50044 15.4562 2.69827 15.8075 3.05L20.7013 7.9425C21.0525 8.294 21.2499 8.77057 21.25 9.2675V17.5C21.25 18.163 20.9866 18.7989 20.5178 19.2678C20.0489 19.7366 19.413 20 18.75 20H10C9.33696 20 8.70107 19.7366 8.23223 19.2678C7.76339 18.7989 7.5 18.163 7.5 17.5V5ZM10 3.75C9.66848 3.75 9.35054 3.8817 9.11612 4.11612C8.8817 4.35054 8.75 4.66848 8.75 5V17.5C8.75 17.8315 8.8817 18.1495 9.11612 18.3839C9.35054 18.6183 9.66848 18.75 10 18.75H18.75C19.0815 18.75 19.3995 18.6183 19.6339 18.3839C19.8683 18.1495 20 17.8315 20 17.5V10H15.625C15.1277 10 14.6508 9.80246 14.2992 9.45083C13.9475 9.09919 13.75 8.62228 13.75 8.125V3.75H10ZM15 4.00875V8.125C15 8.29076 15.0658 8.44973 15.1831 8.56694C15.3003 8.68415 15.4592 8.75 15.625 8.75H19.7413L15 4.00875ZM5 6.25C5 5.91848 5.1317 5.60054 5.36612 5.36612C5.60054 5.1317 5.91848 5 6.25 5V17.5C6.25 18.4946 6.64509 19.4484 7.34835 20.1517C8.05161 20.8549 9.00544 21.25 10 21.25H18.75C18.75 21.5815 18.6183 21.8995 18.3839 22.1339C18.1495 22.3683 17.8315 22.5 17.5 22.5H9.925C8.61881 22.5 7.36612 21.9811 6.4425 21.0575C5.51888 20.1339 5 18.8812 5 17.575V6.25Z" fill="currentColor"/>
                </svg>
                <span><?= GetMessage('BELVEB_DISCOUNT_COPY') ?></span>
            </button>
        </div>
    <?php } ?>
</article>
<script>
(function () {
    function fallbackCopy(text) {
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = text;
            area.style.position = 'fixed';
            area.style.top = '0';
            area.style.left = '-9999px';
            document.body.appendChild(area);
            area.focus();
            area.select();
            area.setSelectionRange(0, area.value.length);
            var copied = false;
            try {
                copied = document.execCommand('copy');
            } catch (error) {
                copied = false;
            }
            document.body.removeChild(area);
            if (copied) {
                resolve();
                return;
            }
            reject(new Error('copy'));
        });
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () {
                return fallbackCopy(text);
            });
        }

        return fallbackCopy(text);
    }

    function boot() {
        document.querySelectorAll('[data-discount-copy]').forEach(function (button) {
            if (button.getAttribute('data-discount-bound') === 'Y') {
                return;
            }
            var root = button.closest('.belveb-discount-detail');
            var code = root && root.querySelector('[data-discount-promo]');
            if (!code) {
                return;
            }
            button.setAttribute('data-discount-bound', 'Y');
            var label = button.querySelector('span');
            var initial = label ? label.textContent : '';
            button.addEventListener('click', function () {
                copyText((code.textContent || '').trim()).then(function () {
                    if (!label) {
                        return;
                    }
                    label.textContent = button.getAttribute('data-copied') || initial;
                    window.setTimeout(function () {
                        label.textContent = initial;
                    }, 1600);
                }).catch(function () {});
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
</script>
