<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if ($arResult['TABS'] === []) {
    return;
}

$tabOn = 'cursor-pointer text-[15px] font-medium leading-[18px] text-[#6177F3]';
$tabOff = 'cursor-pointer text-[15px] font-normal leading-[18px] text-[#060610]';
$includePanels = (string) ($arParams['INCLUDE_PANELS'] ?? 'Y') !== 'N';
?>
<?php if ($includePanels) { ?>
<div data-resource-tabs>
<?php } ?>
    <div class="flex h-auto w-full flex-wrap items-center gap-4 rounded-[15px] border border-[#E7E7F0] bg-white px-4 py-4 sm:min-h-[72px] sm:flex-nowrap sm:gap-[45px] sm:overflow-x-auto sm:overflow-y-hidden sm:px-[30px] sm:py-[27px]"
        role="tablist">
        <?php foreach ($arResult['TABS'] as $index => $tab) { ?>
            <button type="button" class="<?= $index === 0 ? $tabOn : $tabOff ?>" role="tab"
                data-resource-tab="<?= (int) $index ?>" data-class-on="<?= htmlspecialcharsbx($tabOn) ?>"
                data-class-off="<?= htmlspecialcharsbx($tabOff) ?>"
                aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"><?= htmlspecialcharsbx($tab['NAME']) ?></button>
        <?php } ?>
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
