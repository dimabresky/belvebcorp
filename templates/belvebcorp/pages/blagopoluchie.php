<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

\Bitrix\Main\Localization\Loc::loadMessages(__FILE__);

// Title: $APPLICATION->SetTitle() in the public index.php. The Hermitage page dialog rewrites that string.
// Current crumb: $sSectionName in resources/blagopoluchie/.section.php. The chain starts at / so that file is not added twice.
$sectionName = '';
$sectionFile = $_SERVER['DOCUMENT_ROOT'] . '/resources/blagopoluchie/.section.php';
if (is_file($sectionFile)) {
    $sSectionName = '';
    include $sectionFile;
    $sectionName = trim((string) $sSectionName);
}

$APPLICATION->AddChainItem((string) GetMessage('BELVEB_BLAGOPOLUCHIE_PARENT'), '/resources/');
if ($sectionName !== '') {
    $APPLICATION->AddChainItem($sectionName);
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
    $APPLICATION->IncludeComponent(
        'belveb:resource.promo',
        '',
        [
            'THEME' => 'hero',
            'FILL' => 'cover',
            'TITLE' => 'Комплексная программа «БелВЭБ.Благополучие»',
            'TITLE_COLOR' => '#FFF',
            'IMAGE' => SITE_TEMPLATE_PATH . '/images/blagopoluchie/banner.jpg',
            'LOGO' => SITE_TEMPLATE_PATH . '/images/blagopoluchie/mark.png',
        ],
        false
    );
    ?>
    <?php
    // Tab files are included here, not inside the component template.
    // A component drawn inside another component loses its own edit border.
    ?>
    <div data-resource-tabs>
        <?php
        $tabs = $APPLICATION->IncludeComponent(
            'belveb:resource.tabs',
            '',
            [
                'TABS_DIR' => $_SERVER['DOCUMENT_ROOT'] . '/resources/blagopoluchie/tabs',
                'TAB_NAME' => [
                    'Описание',
                    'Наши проекты',
                ],
                'INCLUDE_PANELS' => 'N',
            ],
            false,
            [],
            true
        );
        $panels = is_array($tabs['TABS'] ?? null) ? $tabs['TABS'] : [];
        foreach ($panels as $index => $tab) {
            if (!is_array($tab) || !class_exists('BelvebResourceTabs')) {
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
            <?php
        }
        ?>
    </div>
</div>
