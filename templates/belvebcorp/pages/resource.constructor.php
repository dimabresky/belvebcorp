<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

\Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

$code = '';
if (isset($belvebResourceLanding) && is_array($belvebResourceLanding)) {
    $code = trim((string) ($belvebResourceLanding['CODE'] ?? ''));
}
if (\Belveb\Resources\LandingPage::code($code) !== true) {
    return;
}

$sectionName = '';
$sectionFile = $_SERVER['DOCUMENT_ROOT'] . '/resources/' . $code . '/.section.php';
if (is_file($sectionFile)) {
    $sSectionName = '';
    include $sectionFile;
    $sectionName = trim((string) $sSectionName);
}

$APPLICATION->AddChainItem((string) GetMessage('BELVEB_RESOURCE_LANDING_PARENT'), '/resources/');
if ($sectionName !== '') {
    $APPLICATION->AddChainItem($sectionName);
}

$body = $_SERVER['DOCUMENT_ROOT'] . '/resources/' . $code . '/body.php';
$root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
$realBody = is_file($body) ? realpath($body) : false;
$prefix = $root === false ? '' : rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR . $code . DIRECTORY_SEPARATOR;
if ($realBody === false || $prefix === '' || !str_starts_with($realBody, $prefix)) {
    $body = '';
}
?>
<div class="flex w-full flex-col gap-6">
    <div>
        <h1 class="break-words text-[28px] font-bold leading-8 text-foreground xl:text-[35px] xl:leading-[22.5px]"><?php $APPLICATION->ShowTitle(false); ?></h1>
        <?php
        echo $APPLICATION->GetNavChain(
            '/',
            0,
            SITE_TEMPLATE_PATH . '/components/bitrix/breadcrumb/.default/template.php',
            true,
            false
        );
        ?>
    </div>
    <?php
    if ($body !== '') {
        include $body;
    }
    ?>
</div>
