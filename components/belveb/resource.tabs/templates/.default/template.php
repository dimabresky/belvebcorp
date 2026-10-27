<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

if ($arResult['TABS'] === []) {
    return;
}
?>
<div data-resource-tabs>
    <div class="mb-6 flex flex-wrap gap-6 border-b border-border" role="tablist">
        <?php foreach ($arResult['TABS'] as $index => $tab) { ?>
            <button
                type="button"
                class="<?= $index === 0
                    ? 'border-b-2 border-primary pb-3 text-[15px] font-medium text-primary'
                    : 'border-b-2 border-transparent pb-3 text-[15px] font-medium text-muted' ?>"
                role="tab"
                data-resource-tab="<?= (int) $index ?>"
                data-class-on="border-b-2 border-primary pb-3 text-[15px] font-medium text-primary"
                data-class-off="border-b-2 border-transparent pb-3 text-[15px] font-medium text-muted"
                aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"
            ><?= htmlspecialcharsbx($tab['NAME']) ?></button>
        <?php } ?>
    </div>
    <?php foreach ($arResult['TABS'] as $index => $tab) {
        // The path was checked in the component: tab_<digits>.php inside the page tabs directory.
        $file = (string) $tab['FILE'];
        ?>
        <div role="tabpanel" data-resource-panel="<?= (int) $index ?>"<?= $index === 0 ? '' : ' class="hidden"' ?>>
            <?php include $file; ?>
        </div>
    <?php } ?>
</div>
