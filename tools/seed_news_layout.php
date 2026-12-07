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
if (!function_exists('imagecreatetruecolor')) {
    fwrite(STDERR, "PHP GD is required to draw the sample images.\n");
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

$samples = [
    ['w' => 160, 'h' => 100, 'rgb' => [91, 119, 251], 'label' => '160×100'],
    ['w' => 480, 'h' => 280, 'rgb' => [24, 25, 53], 'label' => '480×280'],
    ['w' => 920, 'h' => 220, 'rgb' => [97, 119, 243], 'label' => '920×220'],
    ['w' => 240, 'h' => 520, 'rgb' => [151, 153, 177], 'label' => '240×520'],
    ['w' => 360, 'h' => 360, 'rgb' => [51, 55, 64], 'label' => '360×360'],
];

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
}
$previous = array_values(array_unique(array_filter($previous)));
$files = [];
$fail = static function (string $message) use (&$files, $dropFiles): void {
    $dropFiles($files);
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
};
foreach ($samples as $index => $sample) {
    $path = tempnam(sys_get_temp_dir(), 'news-layout-');
    if ($path === false) {
        $fail('Cannot create a temporary image.');
    }
    $png = $path . '.png';
    if (!rename($path, $png)) {
        $fail('Cannot prepare a temporary image.');
    }
    $image = imagecreatetruecolor($sample['w'], $sample['h']);
    if ($image === false) {
        @unlink($png);
        $fail('Cannot draw a sample image.');
    }
    $fill = imagecolorallocate($image, $sample['rgb'][0], $sample['rgb'][1], $sample['rgb'][2]);
    $ink = imagecolorallocate($image, 255, 255, 255);
    imagefilledrectangle($image, 0, 0, $sample['w'], $sample['h'], $fill);
    imagestring($image, 5, 12, (int) ($sample['h'] / 2) - 8, $sample['label'], $ink);
    imagepng($image, $png);
    imagedestroy($image);
    $saved = \CFile::SaveFile([
        'name' => 'news-layout-' . ($index + 1) . '.png',
        'tmp_name' => $png,
        'type' => 'image/png',
        'size' => (int) filesize($png),
        'MODULE_ID' => 'iblock',
    ], 'iblock');
    @unlink($png);
    if ((int) $saved <= 0) {
        $fail('Cannot save a sample image.');
    }
    $files[] = (int) $saved;
}

$src = static function (int $fileId): string {
    $path = (string) \CFile::GetPath($fileId);
    if ($path === '') {
        throw new RuntimeException('Saved image has no public path.');
    }

    return $path;
};

try {
    $left = htmlspecialcharsbx($src($files[0]));
    $right = htmlspecialcharsbx($src($files[1]));
    $wide = htmlspecialcharsbx($src($files[2]));
    $tall = htmlspecialcharsbx($src($files[3]));
    $square = htmlspecialcharsbx($src($files[4]));
} catch (RuntimeException $exception) {
    $fail($exception->getMessage());
}

$html = <<<HTML
<p>Этот материал собран сидером, чтобы проверить оформление текста новости: абзацы, акценты, списки, таблицу и картинки разного размера.</p>
<h2>Заголовок второго уровня</h2>
<p>Обычный абзац. <strong>Полужирный фрагмент</strong> стоит рядом с <em>курсивом</em> и <u>подчёркиванием</u>. Ниже абзац с выравниванием по правому краю.</p>
<p style="text-align: right;">Этот абзац выровнен по правому краю и остаётся обычным текстом без картинки.</p>
<p style="text-align: center;">Этот абзац выровнен по центру.</p>
<h3>Заголовок третьего уровня</h3>
<p style="text-align: left;">Абзац снова по левому краю. Дальше нумерованный список.</p>
<ol>
<li>Первый пункт нумерованного списка.</li>
<li>Второй пункт, внутри него <strong>полужирное</strong> слово.</li>
<li>Третий пункт.</li>
</ol>
<ul>
<li>Маркер: короткая строка.</li>
<li>Маркер: строка подлиннее, чтобы было видно перенос.</li>
<li>Маркер: ещё один пункт.</li>
</ul>
<table>
<thead>
<tr><th>Колонка</th><th>Значение</th><th>Примечание</th></tr>
</thead>
<tbody>
<tr><td>Ширина</td><td>75%</td><td>Десктоп, если выравнивание не задано</td></tr>
<tr><td>Слева</td><td>160×100</td><td>Отдельная строка</td></tr>
<tr><td>Справа</td><td>480×280</td><td>Отдельная строка</td></tr>
</tbody>
</table>
<table width="480" style="margin-right: auto; margin-left: auto;">
<thead>
<tr><th>Отделение</th><th>Режим</th></tr>
</thead>
<tbody>
<tr><td>Центральное</td><td>09:00–18:00</td></tr>
<tr><td>На Немиге</td><td>10:00–19:00</td></tr>
</tbody>
</table>
<p style="text-align: center;">Таблица по центру</p>
<table width="420" style="margin-right: 0; margin-left: auto;">
<thead>
<tr><th>Услуга</th><th>Срок</th></tr>
</thead>
<tbody>
<tr><td>Справка</td><td>1 день</td></tr>
<tr><td>Карта</td><td>3 дня</td></tr>
</tbody>
</table>
<p style="text-align: right;">Таблица справа</p>
<p style="clear: both;">Каждая картинка стоит отдельной строкой, текст её не обтекает.</p>
<p><img src="{$left}" width="160" height="100" alt="Описание изображения 1" title="Заголовок изображения слева" align="left"></p>
<p style="clear: both;"></p>
<p><img src="{$right}" width="480" height="280" alt="Описание изображения 2" title="Заголовок изображения справа" align="right"></p>
<p style="clear: both;"></p>
<p style="text-align: center;"><img src="{$wide}" width="920" height="220" alt="Описание изображения 3" title="Заголовок широкого изображения" align="center"></p>
<p><img src="{$tall}" width="240" height="520" alt="Описание изображения 4" title="Заголовок высокой картинки" align="left"></p>
<p style="clear: both;"></p>
<p><img src="{$square}" width="360" height="360" alt="Описание изображения 5" title="Заголовок квадратного изображения"></p>
<p>Последний абзац без картинки. У квадратного изображения выравнивание не задано, поэтому оно и подпись стоят по центру.</p>
HTML;

$fields = [
    'IBLOCK_ID' => $iblockId,
    'IBLOCK_SECTION_ID' => (int) $section['ID'],
    'NAME' => 'Проверка оформления новости',
    'CODE' => BELVEB_NEWS_LAYOUT_CODE,
    'XML_ID' => BELVEB_NEWS_LAYOUT_XML,
    'ACTIVE' => 'Y',
    'PREVIEW_TEXT' => 'Тестовая новость со стилями текста, списками, таблицей и картинками слева, справа и по центру.',
    'PREVIEW_TEXT_TYPE' => 'text',
    'DETAIL_TEXT' => $html,
    'DETAIL_TEXT_TYPE' => 'html',
    'PREVIEW_PICTURE' => \CFile::MakeFileArray($files[2]),
    'DETAIL_PICTURE' => \CFile::MakeFileArray($files[2]),
];
if ($authorId > 0) {
    $fields['PROPERTY_VALUES'] = [
        NewsIblockInstaller::AUTHOR_CODE => $authorId,
    ];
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
