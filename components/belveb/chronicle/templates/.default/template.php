<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

$title = (string) ($arResult['title'] ?? '');
$src = (string) ($arResult['src'] ?? '');
$area = '';
if (($arResult['edit'] ?? '') !== '') {
    $this->AddEditAction('document', (string) $arResult['edit'], (string) ($arResult['editTitle'] ?? ''));
    $area = ' id="' . $this->GetEditAreaId('document') . '"';
}
?>
<div class="belveb-chronicle"<?= $area ?>>
<?php if (($arResult['state'] ?? '') === 'ready' && $src !== '') { ?>
    <iframe class="belveb-chronicle__frame" src="<?= htmlspecialcharsbx($src) ?>" title="<?= htmlspecialcharsbx($title) ?>"></iframe>
<?php } else {
    $message = ($arResult['state'] ?? '') === 'error'
        ? GetMessage('BELVEB_CHRONICLE_UNAVAILABLE')
        : GetMessage('BELVEB_CHRONICLE_EMPTY');
    ?>
    <p class="belveb-chronicle__empty"><?= htmlspecialcharsbx((string) $message) ?></p>
<?php } ?>
</div>
