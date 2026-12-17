<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

// Title: $APPLICATION->SetTitle() in the public index.php. The Hermitage page dialog rewrites that string.
// Current crumb: $sSectionName in resources/everest/.section.php. The chain starts at / so that file is not added twice.
$everestSectionName = '';
$everestSectionFile = $_SERVER['DOCUMENT_ROOT'] . '/resources/everest/.section.php';
if (is_file($everestSectionFile)) {
    $sSectionName = '';
    include $everestSectionFile;
    $everestSectionName = trim((string) $sSectionName);
}

$APPLICATION->AddChainItem((string) GetMessage('BELVEB_EVEREST_PARENT'), '/resources/');
if ($everestSectionName !== '') {
    $APPLICATION->AddChainItem($everestSectionName);
}
\Bitrix\Main\Page\Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/pages/everest.css');
?>
<div class="everest-page flex w-full flex-col gap-6">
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
	"belveb:resource.promo", 
	".default", 
	[
		"THEME" => "hero",
		"BADGE" => "Регистрация открыта",
		"REGISTRATION_OPEN" => "Y",
		"REGISTRATION_CLOSED" => "Регистрация закрыта",
		"TITLE" => "ЭВЕРЕСТ",
		"ACCENT" => "4.0",
		"TEXT" => "Покоряем вершину вместе — шаг за шагом.",
		"BUTTON_VARIANT" => "default",
		"BUTTON_TEXT" => "Как принять участие",
		"BUTTON_LINK" => "#everest-steps",
		"IMAGE" => SITE_TEMPLATE_PATH."/images/everest/banner.svg",
		"COMPONENT_TEMPLATE" => ".default",
		"FILL" => "cover",
		"TITLE_COLOR" => "",
		"TEXT_COLOR" => "",
		"VALUE" => "",
		"ASIDE" => "",
		"IMAGE_ALT" => "",
		"LOGO" => "",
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
        $everestTabs = $APPLICATION->IncludeComponent(
            'belveb:resource.tabs',
            '',
            [
                'TABS_DIR' => $_SERVER['DOCUMENT_ROOT'] . '/resources/everest/tabs',
                'TAB_NAME' => [
                    'О марафоне',
                    'Программа недель',
                    'Условия и документы',
                    'FAQ',
                ],
                'INCLUDE_PANELS' => 'N',
            ],
            false,
            [],
            true
        );
        $everestPanels = is_array($everestTabs['TABS'] ?? null) ? $everestTabs['TABS'] : [];
        foreach ($everestPanels as $everestIndex => $everestTab) {
            if (!is_array($everestTab) || !class_exists('BelvebResourceTabs')) {
                continue;
            }
            $everestFile = BelvebResourceTabs::panelFile((string) ($everestTab['PATH'] ?? ''));
            if ($everestFile === null) {
                continue;
            }
            ?>
            <div role="tabpanel" data-resource-panel="<?= (int) $everestIndex ?>"<?= (int) $everestIndex === 0 ? '' : ' class="hidden"' ?>>
                <?php include $everestFile; ?>
            </div>
            <?php
        }
        ?>
    </div>
    <?php
    $APPLICATION->IncludeComponent(
        'belveb:resource.promo',
        '',
        [
            'THEME' => 'qr',
            'TITLE' => 'Скачайте приложение, чтобы погрузиться в мир well-being',
            'TEXT' => 'Код проекта 0474',
            'BACKGROUND' => 'linear-gradient(180deg, #8694b3 0%, #efb1b1 100%)',
            'BUTTON_TEXT' => 'Скачать',
            'BUTTON_LINK' => 'https://link.stayfitt.ru/download',
            'IMAGE' => SITE_TEMPLATE_PATH . '/images/everest/stayfitt.webp',
        ],
        false
    );
    ?>
    <section class="everest-note text-[20px] leading-[23px] text-[#333740]">
        <h2 class="mb-4 break-words text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:text-[35px]">Обращаем внимание!</h2>
        <div class="min-w-0 space-y-4 [&_a]:text-[#6177F3] [&_a]:underline">
            <p>В целях обеспечения прозрачности обработки персональных данных участников марафона «Эверест» при выполнении входа в приложение Stayfitt необходимо ознакомиться с <a href="https://legal.stayfitt.ru/mob/user_agreement_2024_11.html" target="_blank" rel="noopener noreferrer">Пользовательским соглашением</a> и <a href="https://legal.stayfitt.ru/mob/privacy_policy_2024_11.html" target="_blank" rel="noopener noreferrer">Политикой конфиденциальности</a>.</p>
            <p>При участии в марафоне «Эверест» осуществляется трансграничная передача персональных данных участников на территорию Российской Федерации (иностранного государства, обеспечивающего надлежащий уровень защиты прав субъектов персональных данных).</p>
        </div>
    </section>
</div>
