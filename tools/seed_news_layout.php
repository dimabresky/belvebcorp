<?php

// Access: CLI only. Creates or updates one news item with mixed text styles and images.
// On the test server, from the site root:
// php /home/bitrix/www/local/tools/seed_news_layout.php
// A second run updates the same element (XML_ID belveb-news-layout-demo) and does not add another.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($script === '' || realpath($script) !== realpath(__FILE__)) {
    fwrite(STDERR, "Run this file directly.\n");
    exit(1);
}

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

use Belveb\NewsIblockInstaller;
use Bitrix\Main\FileTable;
use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock')) {
    fwrite(STDERR, "Module iblock is required.\n");
    exit(1);
}
const BELVEB_NEWS_LAYOUT_XML = 'belveb-news-layout-demo';
const BELVEB_NEWS_LAYOUT_CODE = 'proverka-oformleniya-novosti';

$iblock = \CIBlock::GetList([], [
    'TYPE' => NewsIblockInstaller::TYPE_ID,
    'CODE' => NewsIblockInstaller::IBLOCK_CODE,
    'CHECK_PERMISSIONS' => 'N',
])->Fetch();
if (!is_array($iblock)) {
    fwrite(STDERR, "News iblock is missing. Run create_news_iblock.php first.\n");
    exit(1);
}
$iblockId = (int) $iblock['ID'];

$section = \CIBlockSection::GetList(['SORT' => 'ASC'], [
    'IBLOCK_ID' => $iblockId,
    'CODE' => 'bank',
    'CHECK_PERMISSIONS' => 'N',
], false, ['ID', 'CODE'])->Fetch();
if (!is_array($section)) {
    $section = \CIBlockSection::GetList(['SORT' => 'ASC'], [
        'IBLOCK_ID' => $iblockId,
        'CHECK_PERMISSIONS' => 'N',
    ], false, ['ID', 'CODE'])->Fetch();
}
if (!is_array($section)) {
    fwrite(STDERR, "News section is missing.\n");
    exit(1);
}

$by = 'ID';
$order = 'ASC';
$author = \CUser::GetList($by, $order, ['ACTIVE' => 'Y'], ['FIELDS' => ['ID']])->Fetch();
$authorId = is_array($author) ? (int) $author['ID'] : 0;

$dropFiles = static function (array $ids): void {
    foreach ($ids as $id) {
        if ((int) $id > 0) {
            \CFile::Delete((int) $id);
        }
    }
};
$found = \CIBlockElement::GetList([], [
    'IBLOCK_ID' => $iblockId,
    'XML_ID' => BELVEB_NEWS_LAYOUT_XML,
    'CHECK_PERMISSIONS' => 'N',
], false, ['nTopCount' => 1], ['ID', 'DETAIL_TEXT', 'PREVIEW_PICTURE', 'DETAIL_PICTURE'])->Fetch();
$previous = [];
if (is_array($found)) {
    $previous[] = (int) ($found['PREVIEW_PICTURE'] ?? 0);
    $previous[] = (int) ($found['DETAIL_PICTURE'] ?? 0);
    $detail = (string) ($found['DETAIL_TEXT'] ?? '');
    if (preg_match_all('#/upload/([^"\'?\s]+)#', $detail, $matches) > 0) {
        foreach ($matches[1] as $relative) {
            $relative = rawurldecode($relative);
            $slash = strrpos($relative, '/');
            if ($slash === false) {
                continue;
            }
            $row = FileTable::getRow([
                'filter' => [
                    '=SUBDIR' => substr($relative, 0, $slash),
                    '=FILE_NAME' => substr($relative, $slash + 1),
                ],
                'select' => ['ID'],
            ]);
            if (is_array($row)) {
                $previous[] = (int) $row['ID'];
            }
        }
    }
    $gallery = \CIBlockElement::GetProperty($iblockId, (int) $found['ID'], ['sort' => 'asc'], ['CODE' => 'GALLERY']);
    while ($row = $gallery->Fetch()) {
        $previous[] = (int) ($row['VALUE'] ?? 0);
    }
}
$previous = array_values(array_unique(array_filter($previous)));
$files = [];
$fail = static function (string $message) use (&$files, $dropFiles): void {
    $dropFiles($files);
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};
(new NewsIblockInstaller())->install();
$enumId = static function (int $iblockId, string $code, string $xmlId): int {
    $row = \CIBlockPropertyEnum::GetList([], [
        'IBLOCK_ID' => $iblockId,
        'CODE' => $code,
        'XML_ID' => $xmlId,
    ])->Fetch();
    if (!is_array($row)) {
        throw new RuntimeException('Missing property value ' . $code . '=' . $xmlId);
    }

    return (int) $row['ID'];
};
$galleryDir = __DIR__ . '/news-gallery';
$gallery = [];
foreach (['1.png', '2.png', '3.png', '4.png'] as $name) {
    $picture = \CFile::MakeFileArray($galleryDir . '/' . $name);
    if (!is_array($picture)) {
        $fail('Missing gallery photo ' . $name);
    }
    $picture['MODULE_ID'] = 'iblock';
    $gallery[] = $picture;
}
try {
    $perRow = $enumId($iblockId, NewsIblockInstaller::GALLERY_PER_ROW_CODE, '3');
    $below = $enumId($iblockId, NewsIblockInstaller::GALLERY_PLACE_CODE, 'below');
} catch (RuntimeException $exception) {
    $fail($exception->getMessage());
}

$html = <<<HTML
<p>Профгруппой Сервисного офиса №100 (г. Брест) первичной профсоюзной организации ОАО «Банк БелВЭБ» 26 сентября организована экскурсия и велопробег по ГПУ «Национальный парк «Беловежская пуща».</p>
<p>Во время экскурсии и велопробега познакомились, в первую очередь, с особенностями первобытного леса, его растительным и животным миром, любовались озерами и различными ландшафтами, увидели 600-летний дуб, 350-летнюю сосну, исторические памятники. Особый интерес вызывает рассказ о богатой истории пущи, происшествиях с охотниками, случаях из жизни живой природы. На «Царском тракте» – военно-стратегическом шоссе Пружаны – Беловежа – Гайновка, открытом в 1903 году, сохранились мостики, которые украшают восстановленные в 2005 году двуглавые орлы.</p>
<p>Маршрут пролегал по асфальтированным участкам, грунтовым дорогам и настоящим лесным тропам с разнообразным рельефом, что сделало его настоящим испытанием для выносливости и навыков. Участники мероприятия прониклись духом первобытного леса, насладились разнообразием пейзажей и открыли для себя скрытые чудеса природы.</p>
<p>Данное мероприятие стало возможным благодаря неустанной заботе профсоюза Банка БелВЭБ о работниках банка и членов их семей.</p>
HTML;

$fields = [
    'IBLOCK_ID' => $iblockId,
    'IBLOCK_SECTION_ID' => (int) $section['ID'],
    'NAME' => 'Велопробег по тропам Беловежской пущи',
    'CODE' => BELVEB_NEWS_LAYOUT_CODE,
    'XML_ID' => BELVEB_NEWS_LAYOUT_XML,
    'ACTIVE' => 'Y',
    'PREVIEW_TEXT' => 'Экскурсия и велопробег по Национальному парку «Беловежская пуща».',
    'PREVIEW_TEXT_TYPE' => 'text',
    'DETAIL_TEXT' => $html,
    'DETAIL_TEXT_TYPE' => 'html',
    'PREVIEW_PICTURE' => \CFile::MakeFileArray($galleryDir . '/1.png'),
    'DETAIL_PICTURE' => \CFile::MakeFileArray($galleryDir . '/1.png'),
    'PROPERTY_VALUES' => [
        NewsIblockInstaller::GALLERY_CODE => $gallery,
        NewsIblockInstaller::GALLERY_PER_ROW_CODE => $perRow,
        NewsIblockInstaller::GALLERY_PLACE_CODE => $below,
    ],
];
if ($authorId > 0) {
    $fields['PROPERTY_VALUES'][NewsIblockInstaller::AUTHOR_CODE] = $authorId;
}

$element = new \CIBlockElement();
if (is_array($found)) {
    $id = (int) $found['ID'];
    unset($fields['IBLOCK_ID'], $fields['XML_ID']);
    if (!$element->Update($id, $fields)) {
        $fail((string) $element->LAST_ERROR);
    }
    $action = 'updated';
} else {
    $id = (int) $element->Add($fields);
    if ($id <= 0) {
        $fail((string) $element->LAST_ERROR);
    }
    $action = 'created';
}
$dropFiles(array_diff($previous, $files));

$sectionCode = (string) ($section['CODE'] ?? '');
fwrite(STDOUT, $action . PHP_EOL);
fwrite(STDOUT, 'ID=' . $id . PHP_EOL);
fwrite(STDOUT, 'URL=/news/' . $sectionCode . '/' . BELVEB_NEWS_LAYOUT_CODE . '/' . PHP_EOL);
