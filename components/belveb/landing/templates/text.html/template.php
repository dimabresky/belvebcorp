<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */

$html = \Belveb\Landing\Values::html($arResult['DATA']['html'] ?? '');
if ($html === '') {
    return;
}
?>
<section class="text-[20px] leading-[23px] text-[#333740]">
    <div class="min-w-0 space-y-4 [&_a]:text-[#6177F3] [&_a]:underline"><?= $html ?></div>
</section>
