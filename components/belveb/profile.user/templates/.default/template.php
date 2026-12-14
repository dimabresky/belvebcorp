<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */
/** @global CMain $APPLICATION */

$subjectId = (int) ($arResult['SUBJECT_USER_ID'] ?? 0);
?>
<div class="mt-[30px] w-full min-w-0">
<?php
$APPLICATION->IncludeComponent(
    'belveb:profile.header',
    '',
    [
        'SUBJECT_USER_ID' => $subjectId,
    ],
    $component,
    ['HIDE_ICONS' => 'Y']
);
?>
</div>