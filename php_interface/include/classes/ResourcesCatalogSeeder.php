<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills the resources catalog from the landing screen. A second run skips existing XML_ID values.
 */
final class ResourcesCatalogSeeder
{
    private const IBLOCK_CODE = 'belveb_resources';

    private const SECTION_DIRS = [
        'Операционная деятельность' => 'operatsionnaya-deyatelnost',
        'Кредиты и клиенты' => 'kredity-i-klienty',
        'Финансы и аналитика' => 'finansy-i-analitika',
        'Совместная работа и поддержка' => 'sovmestnaya-rabota-i-podderzhka',
        'HR и корпоративная жизнь' => 'hr-i-korporativnaya-zhizn',
        'Прочее' => 'prochee',
    ];

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{created: int, skipped: int, icons: int, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = $this->iblockId();
        $sections = $this->sections($iblockId);
        $authValue = $this->authValue($iblockId);
        $created = 0;
        $skipped = 0;
        $icons = 0;
        $sort = [];

        foreach ($this->cards() as $card) {
            $sectionName = $card['section'];
            if (!isset($sections[$sectionName])) {
                throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_NO_SECTION') . ': ' . $sectionName);
            }

            $sort[$sectionName] = ($sort[$sectionName] ?? 0) + 100;
            if ($elementId = $this->elementId($iblockId, $card['xmlId'])) {
                $this->fillMarker($iblockId, $card['xmlId'], $card['marker']);
                $this->refreshName($elementId, $card['name']);
                if ($this->fillIcon($iblockId, $elementId, $sectionName, $card['xmlId'])) {
                    $icons++;
                }
                $skipped++;
                continue;
            }

            $fields = [
                'IBLOCK_ID' => $iblockId,
                'IBLOCK_SECTION_ID' => $sections[$sectionName],
                'NAME' => $card['name'],
                'XML_ID' => $card['xmlId'],
                'ACTIVE' => 'Y',
                'SORT' => $sort[$sectionName],
                'PREVIEW_TEXT' => $card['short'],
                'PREVIEW_TEXT_TYPE' => 'text',
                'DETAIL_TEXT_TYPE' => 'html',
                'PROPERTY_VALUES' => [],
            ];
            if ($card['code'] !== '') {
                $fields['CODE'] = $card['code'];
            }
            if ($card['external']) {
                $fields['PROPERTY_VALUES']['LINK'] = '#';
            } else {
                $fields['PROPERTY_VALUES']['LANDING'] = $this->pageValue($iblockId);
            }
            if ($card['auth']) {
                $fields['PROPERTY_VALUES']['AUTH_REQUIRED'] = $authValue;
            }
            if ($card['marker'] !== '') {
                $fields['PROPERTY_VALUES']['MARKER'] = $card['marker'];
            }

            $element = new \CIBlockElement();
            $id = $element->Add($fields);
            if (!$id) {
                throw new RuntimeException(
                    $this->phrase('BELVEB_RESOURCES_SEED_NOT_ADDED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR
                );
            }
            if ($this->fillIcon($iblockId, (int) $id, $sectionName, $card['xmlId'])) {
                $icons++;
            }
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'icons' => $icons,
            'message' => $this->phrase('BELVEB_RESOURCES_SEED_DONE'),
        ];
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'CODE' => self::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException('Iblock ' . self::IBLOCK_CODE . ' was not found');
        }

        return (int) $found['ID'];
    }

    /**
     * @return array<string, int>
     */
    private function sections(int $iblockId): array
    {
        $sections = [];
        $pictures = [];
        $result = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID', 'NAME', 'PICTURE']);
        while ($row = $result->Fetch()) {
            $name = (string) $row['NAME'];
            $sections[$name] = (int) $row['ID'];
            $pictures[$name] = (int) $row['PICTURE'];
        }

        foreach ($this->sectionPlan() as $plan) {
            $name = $plan['name'];
            if (!isset($sections[$name])) {
                $section = new \CIBlockSection();
                $id = $section->Add([
                    'IBLOCK_ID' => $iblockId,
                    'NAME' => $name,
                    'ACTIVE' => 'Y',
                    'SORT' => $plan['sort'],
                    'PICTURE' => $this->iconFile($plan['icon']),
                ]);
                if (!$id) {
                    throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_SECTION_NOT_ADDED') . ': ' . $name . '. ' . $section->LAST_ERROR);
                }
                $sections[$name] = (int) $id;
            } else {
                $this->ensureSectionIcon($sections[$name], $pictures[$name], $plan['icon']);
            }

            $this->ensureSectionColors($sections[$name], $plan['bg'], $plan['text']);
        }

        return $sections;
    }

    /**
     * @return list<array{name: string, icon: string, sort: int, bg: string, text: string}>
     */
    private function sectionPlan(): array
    {
        return [
            ['name' => 'Операционная деятельность', 'icon' => 'operatsionnaya-deyatelnost.webp', 'sort' => 10, 'bg' => '#D1FAE5', 'text' => '#055740'],
            ['name' => 'Кредиты и клиенты', 'icon' => 'kredity-i-klienty.webp', 'sort' => 20, 'bg' => '#E0F2FE', 'text' => '#0369A1'],
            ['name' => 'Финансы и аналитика', 'icon' => 'finansy-i-analitika.webp', 'sort' => 30, 'bg' => '#EDE9FE', 'text' => '#6D28D9'],
            ['name' => 'Совместная работа и поддержка', 'icon' => 'sovmestnaya-rabota-i-podderzhka.webp', 'sort' => 40, 'bg' => '#FFE4E6', 'text' => '#BE123C'],
            ['name' => 'HR и корпоративная жизнь', 'icon' => 'hr-i-korporativnaya-zhizn.webp', 'sort' => 50, 'bg' => '#FEF3C7', 'text' => '#B45309'],
            ['name' => 'Прочее', 'icon' => 'prochee.webp', 'sort' => 60, 'bg' => '#E0E7FF', 'text' => '#4338CA'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function iconFile(string $fileName): array
    {
        if (preg_match('/^[a-z0-9-]+\.webp$/', $fileName) !== 1) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_ICON_NOT_FOUND') . ': ' . $fileName);
        }

        $directory = dirname(__DIR__, 3) . '/templates/belvebcorp/images/resources';
        $realDirectory = realpath($directory);
        $realPath = realpath($directory . '/' . $fileName);
        if (
            $realDirectory === false
            || $realPath === false
            || !str_starts_with($realPath, $realDirectory . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_ICON_NOT_FOUND') . ': ' . $fileName);
        }

        $file = \CFile::MakeFileArray($realPath);
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_ICON_NOT_FOUND') . ': ' . $fileName);
        }
        $file['MODULE_ID'] = 'iblock';

        return $file;
    }

    private function ensureSectionIcon(int $sectionId, int $pictureId, string $icon): void
    {
        if ($pictureId > 0) {
            $current = \CFile::GetFileArray($pictureId);
            if (is_array($current) && (string) $current['ORIGINAL_NAME'] === $icon) {
                return;
            }
        }

        $picture = $this->iconFile($icon);
        if ($pictureId > 0) {
            $picture['del'] = 'Y';
            $picture['old_file'] = $pictureId;
        }

        $section = new \CIBlockSection();
        if (!$section->Update($sectionId, ['PICTURE' => $picture])) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_SECTION_NOT_ADDED') . ': ' . $icon . '. ' . $section->LAST_ERROR);
        }
    }

    private function ensureSectionColors(int $sectionId, string $bg, string $text): void
    {
        $row = \CIBlockSection::GetList([], [
            'ID' => $sectionId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID', 'UF_BADGE_BG', 'UF_BADGE_TEXT'])->Fetch();
        if (!is_array($row)) {
            return;
        }

        $fields = [];
        if (strtoupper((string) $row['UF_BADGE_BG']) !== strtoupper($bg)) {
            $fields['UF_BADGE_BG'] = $bg;
        }
        if (strtoupper((string) $row['UF_BADGE_TEXT']) !== strtoupper($text)) {
            $fields['UF_BADGE_TEXT'] = $text;
        }
        if ($fields === []) {
            return;
        }

        $section = new \CIBlockSection();
        if (!$section->Update($sectionId, $fields)) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_SECTION_NOT_ADDED') . '. ' . $section->LAST_ERROR);
        }
    }

    private function authValue(int $iblockId): int
    {
        $enum = \CIBlockPropertyEnum::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'AUTH_REQUIRED',
            'XML_ID' => 'Y',
        ])->Fetch();
        if (!is_array($enum)) {
            throw new RuntimeException('AUTH_REQUIRED value was not found');
        }

        return (int) $enum['ID'];
    }

    private function pageValue(int $iblockId): int
    {
        $enum = \CIBlockPropertyEnum::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'LANDING',
            'XML_ID' => 'page',
        ])->Fetch();
        if (!is_array($enum)) {
            throw new RuntimeException('LANDING page value was not found');
        }

        return (int) $enum['ID'];
    }

    private function elementId(int $iblockId, string $xmlId): int
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => $xmlId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }

    private function refreshName(int $elementId, string $name): void
    {
        $found = \CIBlockElement::GetByID($elementId)->Fetch();
        if (!is_array($found) || (string) $found['NAME'] === $name) {
            return;
        }

        $element = new \CIBlockElement();
        if (!$element->Update($elementId, ['NAME' => $name])) {
            throw new RuntimeException($element->LAST_ERROR);
        }
    }

    private function fillMarker(int $iblockId, string $xmlId, string $marker): void
    {
        if ($marker === '') {
            return;
        }

        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            '=XML_ID' => $xmlId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'PROPERTY_MARKER'])->Fetch();
        if (!is_array($found) || (string) ($found['PROPERTY_MARKER_VALUE'] ?? '') !== '') {
            return;
        }

        \CIBlockElement::SetPropertyValuesEx((int) $found['ID'], $iblockId, ['MARKER' => $marker]);
    }

    private function fillIcon(int $iblockId, int $elementId, string $section, string $xmlId): bool
    {
        $dir = self::SECTION_DIRS[$section] ?? '';
        $code = str_starts_with($xmlId, 'resource-') ? substr($xmlId, strlen('resource-')) : '';
        if ($dir === '' || preg_match('/^[a-z0-9-]{1,80}$/', $code) !== 1) {
            return false;
        }
        if (in_array($code, ['associations', 'album'], true)) {
            return false;
        }

        $source = $this->cardIconPath($dir, $code);
        $previous = (int) $this->propertyValue($iblockId, $elementId, 'ICON');
        if ($previous > 0 && $this->sameFile($previous, $source)) {
            return false;
        }

        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, [
            'ICON' => $this->cardIconFile($source),
        ]);
        $current = (int) $this->propertyValue($iblockId, $elementId, 'ICON');
        if ($current <= 0 || !$this->sameFile($current, $source)) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_ICON_NOT_FOUND') . ': ' . $dir . '/' . $code . '.svg');
        }
        if ($previous > 0 && $previous !== $current) {
            \CFile::Delete($previous);
        }

        return true;
    }

    private function sameFile(int $fileId, string $source): bool
    {
        $row = \CFile::GetFileArray($fileId);
        if (!is_array($row)) {
            return false;
        }
        $stored = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '') . (string) ($row['SRC'] ?? '');
        if ($stored === '' || !is_file($stored) || !is_file($source)) {
            return false;
        }

        return hash_file('sha256', $stored) === hash_file('sha256', $source);
    }

    private function propertyValue(int $iblockId, int $elementId, string $code): string
    {
        $row = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => $code])->Fetch();
        if (!is_array($row)) {
            return '';
        }

        return trim((string) ($row['VALUE'] ?? ''));
    }

    private function cardIconPath(string $dir, string $code): string
    {
        $name = ($code === 'everest' ? 'everest-3' : $code) . '.svg';
        $root = realpath(dirname(__DIR__, 3) . '/templates/belvebcorp/images/resources/icons/' . $dir);
        $real = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . $name);
        if ($real === false || $root === false || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_ICON_NOT_FOUND') . ': ' . $dir . '/' . $name);
        }

        return $real;
    }

    /**
     * @return array<string, mixed>
     */
    private function cardIconFile(string $real): array
    {
        $file = \CFile::MakeFileArray($real);
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_RESOURCES_SEED_ICON_NOT_FOUND') . ': ' . basename($real));
        }
        $file['MODULE_ID'] = 'iblock';
        $file['type'] = 'image/svg+xml';

        return $file;
    }

    /**
     * Cards from the resources landing frame 947:3120. Titles are the strings shown in the file.
     *
     * @return list<array{section: string, xmlId: string, short: string, name: string, external: bool, auth: bool, code: string}>
     */
    private function cards(): array
    {
        return [
            $this->card('Операционная деятельность', 'asuh', 'АСУХ', 'Автоматизированная система управления хозяйственной деятельностью'),
            $this->card('Операционная деятельность', 'asdh', 'АСДХ', 'Досье хозяйственной деятельности'),
            $this->card('Операционная деятельность', 'plit', 'ПЛИТ', 'Система ПЛИТО'),
            $this->card('Операционная деятельность', 'ais', 'АИС', 'Организационно-распорядительный документооборот', true),
            $this->card('Операционная деятельность', 'bpm', 'BPM', 'Автоматизированная система управления бизнес-процессами в ОАО «Банк БелВЭБ» (BPM-система)'),
            $this->card('Операционная деятельность', 'bpm-accounts', 'BPM', 'Онлайн открытие счетов (BPM-система версия 8)'),
            $this->card('Операционная деятельность', 'iso-20022', 'ISO', 'ISO 20022'),
            $this->card('Операционная деятельность', 'iss-bank', 'ИСС', 'ИСС Банк'),
            $this->card('Операционная деятельность', 'up-online', 'UP', 'UP Online', false, 'NEW'),
            $this->card('Кредиты и клиенты', 'pega', 'Pega', 'Pega Sales Automation'),
            $this->card('Кредиты и клиенты', 'askb', 'АСКБ', 'Автоматизированная система Кредитного бюро'),
            $this->card('Кредиты и клиенты', 'svk', 'СВК', 'Автоматизированная система согласования выдачи кредитов (промышленный)'),
            $this->card('Кредиты и клиенты', 'svk-2', 'СВК', 'Автоматизированная система согласования выдачи кредитов (архив АС СВК)'),
            $this->card('Кредиты и клиенты', 'eop', 'ЭОП', 'Автоматизированная система электронных образцов подписей (АС ЭОП)'),
            $this->card('Финансы и аналитика', 'asbf', 'АСБФ', 'Автоматизированная система бюджетирования и финансового планирования'),
            $this->card('Финансы и аналитика', 'kpe', 'КПЭ', 'Информационная система ключевых показателей эффективности (КПЭ) процессов'),
            $this->card('Финансы и аналитика', 'bi', 'BI', 'Корпоративное хранилище данных (BI-система)'),
            $this->card('Совместная работа и поддержка', 'confluence', 'Conf', 'Confluence'),
            $this->card('Совместная работа и поддержка', 'jira', 'Jira', 'Jira'),
            $this->card('Совместная работа и поддержка', 'mail', 'Mail', 'Почтовый сервер (WEB-интерфейс)'),
            $this->card('Совместная работа и поддержка', 'smax', 'SMAX', 'SMAX'),
            $this->card('Совместная работа и поддержка', 'archive', 'Архи', 'Электронный архив ОАО «Банк БелВЭБ»'),
            $this->card('Совместная работа и поддержка', 'ascud', 'АСЦУ', 'Управление доступом (АСЦУД)'),
            $this->card('Совместная работа и поддержка', 'cisco', 'Cisc', 'Инструкции к IP-телефонам Cisco'),
            $this->card('HR и корпоративная жизнь', 'forpeople', 'HR', 'HR-система ForPeople'),
            $this->card('HR и корпоративная жизнь', 'alter', 'Alte', 'Платформа психологической поддержки Alter'),
            $this->portal('HR и корпоративная жизнь', 'festival', 'Фест', 'Тимбилдинг фестиваль «ВСЕ ПО ДЕЛУ»', 'vse-po-delu'),
            $this->portal('HR и корпоративная жизнь', 'everest', 'Эв', 'Марафон «Эверест». Участвуй и выигрывай!', 'everest'),
            $this->portal('HR и корпоративная жизнь', 'everest-3', 'Эв3', 'ЭВЕРЕСТ 3.0: бережно к себе — бережно к жизни', 'everest-3'),
            $this->portal('HR и корпоративная жизнь', 'wellbeing', 'Благ', 'Программа «БелВЭБ.Благополучие»', 'blagopoluchie'),
            $this->portal('HR и корпоративная жизнь', 'motivation', 'Мот', 'Мотивационная кампания', 'motivatsionnaya-kampaniya'),
            $this->portal('HR и корпоративная жизнь', 'charity', 'Бл', 'Благотворительность', 'blagotvoritelnost'),
            $this->portal('HR и корпоративная жизнь', 'associations', 'ОО', 'Общественные объединения', 'obedineniya'),
            $this->portal('HR и корпоративная жизнь', 'art-guide', 'Art', '«Культурный гид» проекта ART&BUSINESS на январь–февраль', 'kulturnyj-gid'),
            $this->portal('Прочее', 'album', 'Альб', 'Альбом продуктов', 'albom-produktov'),
            $this->card('Прочее', 'old-site', 'Old', 'Старая версия сайта'),
        ];
    }

    /**
     * @return array{section: string, xmlId: string, short: string, name: string, external: bool, auth: bool, code: string, marker: string}
     */
    private function card(string $section, string $xmlId, string $short, string $name, bool $auth = false, string $marker = ''): array
    {
        return [
            'section' => $section,
            'xmlId' => 'resource-' . $xmlId,
            'short' => $short,
            'name' => $name,
            'external' => true,
            'auth' => $auth,
            'code' => '',
            'marker' => $marker,
        ];
    }

    /**
     * @return array{section: string, xmlId: string, short: string, name: string, external: bool, auth: bool, code: string, marker: string}
     */
    private function portal(string $section, string $xmlId, string $short, string $name, string $code): array
    {
        return [
            'section' => $section,
            'xmlId' => 'resource-' . $xmlId,
            'short' => $short,
            'name' => $name,
            'external' => false,
            'auth' => false,
            'code' => $code,
            'marker' => '',
        ];
    }

    private function phrase(string $code): string
    {
        $message = Loc::getMessage($code);
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }
}
