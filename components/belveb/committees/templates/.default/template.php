<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$items = is_array($arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [];
$iblockId = (int) ($arResult['IBLOCK_ID'] ?? 0);
$icons = $this->GetFolder() . '/images/';
$fileLabels = [
    'regulation' => 'BELVEB_COMMITTEES_REGULATION',
    'minutes' => 'BELVEB_COMMITTEES_MINUTES',
    'schedule' => 'BELVEB_COMMITTEES_SCHEDULE',
];
$fileIcons = [
    'regulation' => 'file-regulation.svg',
    'minutes' => 'file-minutes.svg',
    'schedule' => 'file-schedule.svg',
];
if ($items === []) {
    echo '<p class="belveb-committee__empty">' . htmlspecialcharsbx((string) GetMessage('BELVEB_COMMITTEES_EMPTY')) . '</p>';
    return;
}
?>
<div class="belveb-committees">
    <?php foreach ($items as $item) {
        $files = [];
        foreach ($item['FILES'] as $file) {
            if (($file['SRC'] ?? '') === '' || !isset($fileLabels[$file['CODE']])) {
                continue;
            }
            $files[] = $file;
        }
        $sectionArea = '';
        if (($item['EDIT'] ?? '') !== '') {
            $sectionArea = 'section' . (int) $item['ID'];
            $this->AddEditAction(
                $sectionArea,
                $item['EDIT'],
                \CIBlock::GetArrayByID($iblockId, 'SECTION_EDIT')
            );
            $this->AddDeleteAction(
                $sectionArea,
                $item['DELETE'],
                \CIBlock::GetArrayByID($iblockId, 'SECTION_DELETE'),
                ['CONFIRM' => GetMessage('BELVEB_COMMITTEES_SECTION_DELETE_CONFIRM')]
            );
        }
        ?>
        <details class="belveb-committee"<?= $sectionArea !== '' ? ' id="' . $this->GetEditAreaId($sectionArea) . '"' : '' ?>>
            <summary class="belveb-committee__summary">
                <span class="belveb-committee__number"><?= htmlspecialcharsbx($item['NUMBER']) ?></span>
                <span class="belveb-committee__title"><?= htmlspecialcharsbx($item['NAME']) ?></span>
                <img class="belveb-committee__chevron" src="<?= htmlspecialcharsbx($icons) ?>chevron.svg" alt="" width="40" height="40">
            </summary>
            <div class="belveb-committee__body">
                <div class="belveb-committee__body-inner">
                <?php if ($item['CHAIRS'] !== []) { ?>
                    <p class="belveb-committee__label"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_COMMITTEES_CHAIR')) ?></p>
                    <div class="belveb-committee__chairs">
                        <?php foreach ($item['CHAIRS'] as $person) {
                            include __DIR__ . '/person.php';
                        } ?>
                    </div>
                <?php } ?>
                <?php if ($item['MEMBERS'] !== []) { ?>
                    <p class="belveb-committee__label<?= $item['CHAIRS'] !== [] ? ' belveb-committee__label--next' : '' ?>"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_COMMITTEES_MEMBERS')) ?></p>
                    <div class="belveb-committee__members">
                        <?php foreach ($item['MEMBERS'] as $person) { ?>
                            <div class="belveb-committee__member">
                                <?php include __DIR__ . '/person.php'; ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
                <?php if ($item['DESCRIPTION'] !== '') { ?>
                    <div class="belveb-committee__goals">
                        <p class="belveb-committee__goals-label"><?= htmlspecialcharsbx((string) GetMessage('BELVEB_COMMITTEES_GOALS')) ?></p>
                        <?= $item['DESCRIPTION'] ?>
                    </div>
                <?php } ?>
                <?php if ($files !== []) { ?>
                    <div class="belveb-committee__files">
                        <?php foreach ($files as $file) { ?>
                            <a class="belveb-committee__file belveb-committee__file--<?= htmlspecialcharsbx($file['CODE']) ?>" href="<?= htmlspecialcharsbx($file['SRC']) ?>" target="_blank" rel="noopener noreferrer">
                                <img src="<?= htmlspecialcharsbx($icons . $fileIcons[$file['CODE']]) ?>" alt="" width="14" height="14">
                                <?= htmlspecialcharsbx((string) GetMessage($fileLabels[$file['CODE']])) ?>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
                </div>
            </div>
        </details>
    <?php } ?>
</div>
