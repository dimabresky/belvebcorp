<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if ($arResult['TABS'] === []) {
    return;
}

$tabOn = 'shrink-0 cursor-pointer whitespace-nowrap text-[15px] font-medium leading-[18px] text-[#6177F3]';
$tabOff = 'shrink-0 cursor-pointer whitespace-nowrap text-[15px] font-normal leading-[18px] text-[#060610]';
$includePanels = (string) ($arParams['INCLUDE_PANELS'] ?? 'Y') !== 'N';
?>
<?php if ($includePanels) { ?>
<div data-resource-tabs>
<?php } ?>
    <div class="belveb-tabs" data-belveb-tabs-bar>
    <div class="belveb-tabs__scroller" role="tablist" data-belveb-tabs-scroller>
        <?php foreach ($arResult['TABS'] as $index => $tab) { ?>
            <button type="button" class="<?= $index === 0 ? $tabOn : $tabOff ?>" role="tab"
                data-resource-tab="<?= (int) $index ?>" data-class-on="<?= htmlspecialcharsbx($tabOn) ?>"
                data-class-off="<?= htmlspecialcharsbx($tabOff) ?>"
                aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"><?= htmlspecialcharsbx($tab['NAME']) ?></button>
        <?php } ?>
    </div>
    </div>
    <?php if ($includePanels) {
        foreach ($arResult['TABS'] as $index => $tab) {
            if (!is_array($tab)) {
                continue;
            }
            $file = BelvebResourceTabs::panelFile((string) ($tab['PATH'] ?? ''));
            if ($file === null) {
                continue;
            }
            ?>
            <div role="tabpanel" data-resource-panel="<?= (int) $index ?>"<?= (int) $index === 0 ? '' : ' class="hidden"' ?>>
                <?php include $file; ?>
            </div>
        <?php }
    } ?>
<?php if ($includePanels) { ?>
</div>
<?php } ?>
