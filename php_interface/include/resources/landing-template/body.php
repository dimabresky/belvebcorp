<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

$belvebResourceCode = '__CODE__';
?>
<?php
$APPLICATION->IncludeComponent(
    'belveb:resource.promo',
    '',
    [
        'THEME' => 'hero',
        'BADGE' => 'Регистрация открыта',
        'REGISTRATION_OPEN' => 'Y',
        'REGISTRATION_CLOSED' => 'Регистрация закрыта',
        'TITLE' => 'ЭВЕРЕСТ',
        'ACCENT' => '4.0',
        'TEXT' => 'Покоряем вершину вместе — шаг за шагом.',
        'BUTTON_VARIANT' => 'default',
        'BUTTON_TEXT' => 'Как принять участие',
        'BUTTON_LINK' => '#everest-steps',
        'IMAGE' => '/resources/__CODE__/images/everest/banner.svg',
        'FILL' => 'cover',
    ],
    false
);
$APPLICATION->IncludeComponent(
    'belveb:resource.promo',
    '',
    [
        'THEME' => 'hero',
        'FILL' => 'gradient',
        'IMAGE' => '/resources/__CODE__/images/belvebvolna/logo.png',
        'IMAGE_ALT' => 'БелВЭБ Волна, тимбилдинг-фестиваль',
        'TITLE_COLOR' => '#FFF',
        'TEXT_COLOR' => '#FFF',
        'BUTTON_VARIANT' => 'white',
        'BADGE' => 'Регистрация открыта',
        'REGISTRATION_OPEN' => 'Y',
        'REGISTRATION_CLOSED' => 'Регистрация закрыта',
        'TITLE' => 'Лови волну! БелВЭБволну!',
        'BUTTON_TEXT' => 'Принять участие',
        'BUTTON_LINK' => '#belvebvolna-steps',
    ],
    false
);
?>
<div data-resource-tabs>
    <?php
    $belvebResourceTabs = $APPLICATION->IncludeComponent(
        'belveb:resource.tabs',
        '',
        [
            'TABS_DIR' => $_SERVER['DOCUMENT_ROOT'] . '/resources/' . $belvebResourceCode . '/tabs',
            'TAB_NAME' => [
                'Эверест: о марафоне',
                'Эверест: программа недель',
                'Эверест: условия и документы',
                'Эверест: FAQ',
                'Волна: описание',
                'Волна: тайминг',
                'Волна: команды',
                'Волна: питание',
                'Волна: мероприятия',
                'Волна: Pitch Day',
                'Волна: игра',
                'Волна: документы',
                'Волна: FAQ',
            ],
            'INCLUDE_PANELS' => 'N',
        ],
        false,
        [],
        true
    );
    $belvebResourcePanels = is_array($belvebResourceTabs['TABS'] ?? null) ? $belvebResourceTabs['TABS'] : [];
    foreach ($belvebResourcePanels as $belvebResourceIndex => $belvebResourceTab) {
        if (!is_array($belvebResourceTab) || !class_exists('BelvebResourceTabs')) {
            continue;
        }
        $belvebResourceFile = BelvebResourceTabs::panelFile((string) ($belvebResourceTab['PATH'] ?? ''));
        if ($belvebResourceFile === null) {
            continue;
        }
        ?>
        <div role="tabpanel" data-resource-panel="<?= (int) $belvebResourceIndex ?>"<?= (int) $belvebResourceIndex === 0 ? '' : ' class="hidden"' ?>>
            <?php
            $APPLICATION->IncludeComponent(
                'bitrix:main.include',
                '',
                [
                    'AREA_FILE_SHOW' => 'file',
                    'AREA_FILE_SUFFIX' => '',
                    'EDIT_TEMPLATE' => '',
                    'PATH' => (string) ($belvebResourceTab['PATH'] ?? ''),
                ],
                false
            );
            ?>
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
        'TITLE' => 'Спешите зарегистрироваться: количество лицензий ограничено!',
        'TEXT' => 'Скачайте приложение, чтобы погрузиться в мир well-being',
        'VALUE' => 'Код проекта 0474',
        'QR' => '/resources/__CODE__/images/everest/qr.png',
        'IMAGE' => '/resources/__CODE__/images/everest/qr-bg.png',
    ],
    false
);
?>
<section class="text-[20px] leading-[23px] text-[#333740]">
    <h2 class="mb-4 break-words text-[28px] font-bold leading-[1.1] tracking-[-0.8px] text-[#333740] sm:text-[35px]">Обращаем внимание!</h2>
    <div class="min-w-0 space-y-4 [&_a]:text-[#6177F3] [&_a]:underline">
        <p>В целях обеспечения прозрачности обработки персональных данных участников марафона «Эверест» при выполнении входа в приложение Stayfitt необходимо ознакомиться с <a href="https://legal.stayfitt.ru/mob/user_agreement_2024_11.html" target="_blank" rel="noopener noreferrer">Пользовательским соглашением</a> и <a href="https://legal.stayfitt.ru/mob/privacy_policy_2024_11.html" target="_blank" rel="noopener noreferrer">Политикой конфиденциальности</a>.</p>
        <p>При участии в марафоне «Эверест» осуществляется трансграничная передача персональных данных участников на территорию Российской Федерации (иностранного государства, обеспечивающего надлежащий уровень защиты прав субъектов персональных данных).</p>
    </div>
</section>
