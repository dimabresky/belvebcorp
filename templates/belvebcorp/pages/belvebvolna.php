<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

// Title: $APPLICATION->SetTitle() in the public index.php. The Hermitage page dialog rewrites that string.
// Current crumb: $sSectionName in resources/belvebvolna/.section.php. The chain starts at / so that file is not added twice.
$volnaSectionName = '';
$volnaSectionFile = $_SERVER['DOCUMENT_ROOT'] . '/resources/belvebvolna/.section.php';
if (is_file($volnaSectionFile)) {
    $sSectionName = '';
    include $volnaSectionFile;
    $volnaSectionName = trim((string) $sSectionName);
}

$APPLICATION->AddChainItem((string) GetMessage('BELVEB_VOLNA_PARENT'), '/resources/');
if ($volnaSectionName !== '') {
    $APPLICATION->AddChainItem($volnaSectionName);
}
\Bitrix\Main\Page\Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/pages/belvebvolna.css');
?>
<div class="volna-page flex w-full flex-col gap-6">
    <div>
        <h1 class="break-words text-[28px] font-bold leading-8 text-foreground xl:text-[35px] xl:leading-[22.5px]">
            <?php $APPLICATION->ShowTitle(false); ?></h1>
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
        "belveb:resource.promo",
        ".default",
        [
            "THEME" => "hero",
            "FILL" => "gradient",
            "IMAGE" => SITE_TEMPLATE_PATH . "/images/belvebvolna/logo.png",
            "IMAGE_ALT" => "БелВЭБ Волна, тимбилдинг-фестиваль",
            "TITLE_COLOR" => "#FFF",
            "TEXT_COLOR" => "#FFF",
            "BUTTON_VARIANT" => "white",
            "COMPONENT_TEMPLATE" => ".default",
            "BADGE" => "Регистрация открыта",
            "REGISTRATION_OPEN" => "Y",
            "REGISTRATION_CLOSED" => "Регистрация закрыта",
            "TITLE" => "Лови волну! БелВЭБволну!",
            "ACCENT" => "",
            "TEXT" => "",
            "VALUE" => "",
            "ASIDE" => "",
            "BUTTON_TEXT" => "Принять участие",
            "BUTTON_LINK" => "#belvebvolna-steps",
            "ICON" => "",
            "ASIDE_ICON" => "",
            "QR" => ""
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
        $volnaTabs = $APPLICATION->IncludeComponent(
	"belveb:resource.tabs", 
	".default", 
	[
		"TABS_DIR" => $_SERVER["DOCUMENT_ROOT"]."/resources/belvebvolna/tabs",
		"TAB_NAME" => [
			0 => "Описание",
			1 => "Тайминг фестиваля",
			2 => "Капитаны и названия команд",
			3 => "Питание",
			4 => "Мероприятия",
			5 => "VEBTACH SUMMER PITCH DAY",
			6 => "Игра «Поймай волну удачи»",
			7 => "Документы",
			8 => "FAQ",
		],
		"INCLUDE_PANELS" => "N",
		"COMPONENT_TEMPLATE" => ".default"
	],
	false,
	[],
	true
);
        $volnaPanels = is_array($volnaTabs['TABS'] ?? null) ? $volnaTabs['TABS'] : [];
        foreach ($volnaPanels as $volnaIndex => $volnaTab) {
            if (!is_array($volnaTab) || !class_exists('BelvebResourceTabs')) {
                continue;
            }
            $volnaFile = BelvebResourceTabs::panelFile((string) ($volnaTab['PATH'] ?? ''));
            if ($volnaFile === null) {
                continue;
            }
            ?>
            <div role="tabpanel" data-resource-panel="<?= (int) $volnaIndex ?>" <?= (int) $volnaIndex === 0 ? '' : ' class="hidden"' ?>>
                <?php include $volnaFile; ?>
            </div>
            <?php
        }
        ?>
    </div>
</div>