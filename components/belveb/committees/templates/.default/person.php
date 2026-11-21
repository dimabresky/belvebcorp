<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array{ID?: int, EDIT?: string, DELETE?: string, NAME?: string, POST?: string, PHONE?: string, PHONE_HREF?: string, EMAIL?: string, PHOTO?: string} $person */
/** @var int $iblockId */
/** @var string $icons */

$personArea = '';
if (($person['EDIT'] ?? '') !== '') {
    $personArea = 'element' . (int) $person['ID'];
    $this->AddEditAction(
        $personArea,
        $person['EDIT'],
        \CIBlock::GetArrayByID($iblockId, 'ELEMENT_EDIT')
    );
    $this->AddDeleteAction(
        $personArea,
        $person['DELETE'],
        \CIBlock::GetArrayByID($iblockId, 'ELEMENT_DELETE'),
        ['CONFIRM' => GetMessage('BELVEB_COMMITTEES_ELEMENT_DELETE_CONFIRM')]
    );
}
?>
<div class="belveb-committee__person"<?= $personArea !== '' ? ' id="' . $this->GetEditAreaId($personArea) . '"' : '' ?>>
    <?php if (($person['PHOTO'] ?? '') !== '') { ?>
        <img class="belveb-committee__avatar" src="<?= htmlspecialcharsbx($person['PHOTO']) ?>" alt="" width="85" height="85">
    <?php } ?>
    <div class="belveb-committee__copy">
        <?php if (($person['NAME'] ?? '') !== '') { ?>
            <p class="belveb-committee__name"><?= htmlspecialcharsbx($person['NAME']) ?></p>
        <?php } ?>
        <?php if (($person['POST'] ?? '') !== '') { ?>
            <p class="belveb-committee__post"><?= htmlspecialcharsbx($person['POST']) ?></p>
        <?php } ?>
        <?php if (($person['PHONE'] ?? '') !== '' || ($person['EMAIL'] ?? '') !== '') { ?>
            <div class="belveb-committee__contacts">
                <?php if (($person['PHONE_HREF'] ?? '') !== '') { ?>
                    <a href="<?= htmlspecialcharsbx($person['PHONE_HREF']) ?>">
                        <img src="<?= htmlspecialcharsbx($icons) ?>phone.svg" alt="" width="17" height="17">
                        <?= htmlspecialcharsbx($person['PHONE']) ?>
                    </a>
                <?php } ?>
                <?php if (($person['EMAIL'] ?? '') !== '') { ?>
                    <a href="mailto:<?= htmlspecialcharsbx($person['EMAIL']) ?>">
                        <img src="<?= htmlspecialcharsbx($icons) ?>mail.svg" alt="" width="17" height="17">
                        <?= htmlspecialcharsbx($person['EMAIL']) ?>
                    </a>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>
