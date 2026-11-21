<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$active = (string) ($arResult['ACTIVE'] ?? 'committees');
?>
<section
    class="belveb-supervisors"
    data-supervisors
    data-loading="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SUPERVISORS_LOADING')) ?>"
    data-error="<?= htmlspecialcharsbx((string) GetMessage('BELVEB_SUPERVISORS_ERROR')) ?>"
>
    <div class="belveb-supervisors__tabs" role="tablist">
        <button class="belveb-supervisors__tab<?= $active === 'committees' ? ' is-active' : '' ?>" type="button" role="tab" id="supervisors-tab-committees" aria-controls="supervisors-panel" aria-selected="<?= $active === 'committees' ? 'true' : 'false' ?>" data-supervisors-tab="committees">
            <?= htmlspecialcharsbx((string) GetMessage('BELVEB_SUPERVISORS_COMMITTEES')) ?>
        </button>
        <button class="belveb-supervisors__tab<?= $active === 'council' ? ' is-active' : '' ?>" type="button" role="tab" id="supervisors-tab-council" aria-controls="supervisors-panel" aria-selected="<?= $active === 'council' ? 'true' : 'false' ?>" data-supervisors-tab="council">
            <?= htmlspecialcharsbx((string) GetMessage('BELVEB_SUPERVISORS_COUNCIL')) ?>
        </button>
    </div>
    <div class="belveb-supervisors__panel" id="supervisors-panel" role="tabpanel" data-supervisors-panel>
        <?= $arResult['HTML'] ?? '' ?>
    </div>
</section>
