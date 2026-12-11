<?php

namespace Belveb\Motivation;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Offices directory and stored campaign requests.
 * A second run adds only missing iblocks, sections and sample offices.
 */
final class CatalogInstaller
{
    public const TYPE_ID = 'belveb_resources';

    public const OFFICES_CODE = 'motivation_offices';

    public const REQUESTS_CODE = 'motivation_requests';

    private const OFFICES_API = 'MotivationOffices';

    private const REQUESTS_API = 'MotivationRequests';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{offices: int, requests: int}
     */
    public function install(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        return [
            'offices' => $this->ensureIblock(self::OFFICES_CODE, self::OFFICES_API, 'BELVEB_MOTIVATION_OFFICES_NAME', 310, ['2' => 'R', '1' => 'X']),
            'requests' => $this->ensureRequests(),
        ];
    }

    public function seed(): void
    {
        $ids = $this->install();
        foreach ($this->tree() as $region) {
            $regionId = $this->ensureSection($ids['offices'], $region['code'], $region['name'], 0, 100);
            foreach ($region['cities'] as $city) {
                $cityId = $this->ensureSection(
                    $ids['offices'],
                    $city['code'],
                    $city['name'],
                    $regionId,
                    (int) $city['sort']
                );
                if ((int) $city['sort'] === 10) {
                    $this->ensureOffice($ids['offices'], $cityId, $city['code'], $city['name']);
                }
            }
        }
        $this->dropEmptyRegion($ids['offices'], 'minsk-city');
    }

    private function ensureRequests(): int
    {
        $id = $this->ensureIblock(self::REQUESTS_CODE, self::REQUESTS_API, 'BELVEB_MOTIVATION_REQUESTS_NAME', 320, ['1' => 'X', '2' => 'D']);
        $sort = 100;
        foreach ([
            'EMPLOYEE_NAME',
            'EMPLOYEE_NUMBER',
            'EMPLOYEE_DEPARTMENT',
            'EMPLOYEE_POSITION',
            'CLIENT_UNP',
            'CLIENT_CITY',
            'CLIENT_SEGMENT',
            'CONTACT_PERSON',
            'CONTACT_PHONE',
            'PRODUCT',
            'OFFICE',
            'MANAGER_NAME',
        ] as $code) {
            $this->ensureProperty($id, $code, $sort);
            $sort += 10;
        }

        return $id;
    }

    /**
     * @param array<string, string> $groups
     */
    private function ensureIblock(string $code, string $api, string $namePhrase, int $sort, array $groups): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (is_array($found)) {
            $id = (int) $found['ID'];
            \CIBlock::SetPermission($id, $groups);

            return $id;
        }

        $iblock = new \CIBlock();
        $sites = $this->sites();
        $id = $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase($namePhrase),
            'CODE' => $code,
            'API_CODE' => $api,
            'XML_ID' => $code,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => $sort,
            'GROUP_ID' => $groups,
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'SECTIONS' => 'Y',
        ]);
        if (!$id) {
            throw new RuntimeException($code . ' was not created. ' . $iblock->LAST_ERROR);
        }

        return (int) $id;
    }

    private function ensureSection(int $iblockId, string $code, string $name, int $parentId, int $sort): int
    {
        $filter = [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ];
        $found = \CIBlockSection::GetList([], $filter, false, ['ID', 'SORT', 'IBLOCK_SECTION_ID'])->Fetch();
        $section = new \CIBlockSection();
        if (is_array($found)) {
            $id = (int) $found['ID'];
            $parent = (int) ($found['IBLOCK_SECTION_ID'] ?? 0);
            if ($parent !== $parentId || (int) $found['SORT'] !== $sort) {
                $section->Update($id, [
                    'SORT' => $sort,
                    'IBLOCK_SECTION_ID' => $parentId > 0 ? $parentId : false,
                ]);
            }

            return $id;
        }

        $id = $section->Add([
            'IBLOCK_ID' => $iblockId,
            'IBLOCK_SECTION_ID' => $parentId > 0 ? $parentId : false,
            'ACTIVE' => 'Y',
            'NAME' => $name,
            'CODE' => $code,
            'SORT' => $sort,
        ]);
        if (!$id) {
            throw new RuntimeException($code . ' was not created. ' . $section->LAST_ERROR);
        }

        return (int) $id;
    }

    private function dropEmptyRegion(int $iblockId, string $code): void
    {
        $found = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();
        if (!is_array($found)) {
            return;
        }
        $id = (int) $found['ID'];
        $child = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'SECTION_ID' => $id,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();
        if (is_array($child)) {
            return;
        }
        $element = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'SECTION_ID' => $id,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (is_array($element)) {
            return;
        }
        \CIBlockSection::Delete($id);
    }

    private function ensureOffice(int $iblockId, int $cityId, string $cityCode, string $cityName): void
    {
        $code = 'office-' . $cityCode;
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => $code,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (is_array($found)) {
            return;
        }

        $element = new \CIBlockElement();
        $id = $element->Add([
            'IBLOCK_ID' => $iblockId,
            'IBLOCK_SECTION_ID' => $cityId,
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase('BELVEB_MOTIVATION_SAMPLE_OFFICE') . ', ' . $cityName,
            'CODE' => $code,
            'XML_ID' => $code,
            'SORT' => 100,
        ]);
        if (!$id) {
            throw new RuntimeException($code . ' was not created. ' . $element->LAST_ERROR);
        }
    }

    private function ensureProperty(int $iblockId, string $code, int $sort): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => $code,
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $property = new \CIBlockProperty();
        $id = $property->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => $code,
            'CODE' => $code,
            'PROPERTY_TYPE' => 'S',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'SORT' => $sort,
        ]);
        if (!$id) {
            throw new RuntimeException($code . ' was not created. ' . $property->LAST_ERROR);
        }
    }

    /**
     * Oblast centers use sort 10. Every other settlement uses 100.
     *
     * @return list<array{code: string, name: string, cities: list<array{code: string, name: string, sort: int}>}>
     */
    private function tree(): array
    {
        $city = static function (string $code, string $name, bool $center): array {
            return ['code' => $code, 'name' => $name, 'sort' => $center ? 10 : 100];
        };

        return [
            [
                'code' => 'brest-region',
                'name' => 'Брестская область',
                'cities' => [
                    $city('brest', 'Брест', true),
                    $city('baranovichi', 'Барановичи', false),
                    $city('bereza', 'Берёза', false),
                    $city('drogichin', 'Дрогичин', false),
                    $city('gantsevichi', 'Ганцевичи', false),
                    $city('ivanovo', 'Иваново', false),
                    $city('ivacevichi', 'Ивацевичи', false),
                    $city('kamenets', 'Каменец', false),
                    $city('kobrin', 'Кобрин', false),
                    $city('luninets', 'Лунинец', false),
                    $city('lyakhovichi', 'Ляховичи', false),
                    $city('malorita', 'Малорита', false),
                    $city('pinsk', 'Пинск', false),
                    $city('pruzhany', 'Пружаны', false),
                    $city('stolin', 'Столин', false),
                    $city('zhabinka', 'Жабинка', false),
                ],
            ],
            [
                'code' => 'vitebsk-region',
                'name' => 'Витебская область',
                'cities' => [
                    $city('vitebsk', 'Витебск', true),
                    $city('braslav', 'Браслав', false),
                    $city('chashniki', 'Чашники', false),
                    $city('dokshitsy', 'Докшицы', false),
                    $city('dubrovno', 'Дубровно', false),
                    $city('glubokoye', 'Глубокое', false),
                    $city('gorodok', 'Городок', false),
                    $city('lepel', 'Лепель', false),
                    $city('miory', 'Миоры', false),
                    $city('novolukoml', 'Новолукомль', false),
                    $city('novopolotsk', 'Новополоцк', false),
                    $city('orsha', 'Орша', false),
                    $city('polotsk', 'Полоцк', false),
                    $city('postavy', 'Поставы', false),
                    $city('senno', 'Сенно', false),
                    $city('tolochin', 'Толочин', false),
                ],
            ],
            [
                'code' => 'gomel-region',
                'name' => 'Гомельская область',
                'cities' => [
                    $city('gomel', 'Гомель', true),
                    $city('buda-koshelevo', 'Буда-Кошелёво', false),
                    $city('chechersk', 'Чечерск', false),
                    $city('dobrush', 'Добруш', false),
                    $city('elsk', 'Ельск', false),
                    $city('kalinkovichi', 'Калинковичи', false),
                    $city('khoiniki', 'Хойники', false),
                    $city('mozyr', 'Мозырь', false),
                    $city('narovlya', 'Наровля', false),
                    $city('petrikov', 'Петриков', false),
                    $city('rechitsa', 'Речица', false),
                    $city('rogachev', 'Рогачёв', false),
                    $city('svetlogorsk', 'Светлогорск', false),
                    $city('vetka', 'Ветка', false),
                    $city('zhlobin', 'Жлобин', false),
                    $city('zhinkovichi', 'Житковичи', false),
                ],
            ],
            [
                'code' => 'grodno-region',
                'name' => 'Гродненская область',
                'cities' => [
                    $city('grodno', 'Гродно', true),
                    $city('berestovitsa', 'Большая Берестовица', false),
                    $city('dyatlovo', 'Дятлово', false),
                    $city('ivye', 'Ивье', false),
                    $city('korelichi', 'Кореличи', false),
                    $city('lida', 'Лида', false),
                    $city('mosty', 'Мосты', false),
                    $city('novogrudok', 'Новогрудок', false),
                    $city('oshmyany', 'Ошмяны', false),
                    $city('ostrovets', 'Островец', false),
                    $city('shchuchin', 'Щучин', false),
                    $city('slonim', 'Слоним', false),
                    $city('smorgon', 'Сморгонь', false),
                    $city('svisloch', 'Свислочь', false),
                    $city('volkovysk', 'Волковыск', false),
                    $city('voronovo', 'Вороново', false),
                    $city('zelva', 'Зельва', false),
                ],
            ],
            [
                'code' => 'minsk-region',
                'name' => 'Минская область',
                'cities' => [
                    $city('minsk', 'Минск', true),
                    $city('berezino', 'Березино', false),
                    $city('borisov', 'Борисов', false),
                    $city('cherven', 'Червень', false),
                    $city('dzerzhinsk', 'Дзержинск', false),
                    $city('fanipol', 'Фаниполь', false),
                    $city('kletsk', 'Клецк', false),
                    $city('kopyl', 'Копыль', false),
                    $city('krupki', 'Крупки', false),
                    $city('logoysk', 'Логойск', false),
                    $city('lyuban', 'Любань', false),
                    $city('marina-gorka', 'Марьина Горка', false),
                    $city('molodechno', 'Молодечно', false),
                    $city('myadel', 'Мядель', false),
                    $city('nesvizh', 'Несвиж', false),
                    $city('slutsk', 'Слуцк', false),
                    $city('smolevichi', 'Смолевичи', false),
                    $city('soligorsk', 'Солигорск', false),
                    $city('starye-dorogi', 'Старые Дороги', false),
                    $city('stolbtsy', 'Столбцы', false),
                    $city('uzda', 'Узда', false),
                    $city('vileyka', 'Вилейка', false),
                    $city('volozhin', 'Воложин', false),
                    $city('zaslavl', 'Заславль', false),
                    $city('zhodino', 'Жодино', false),
                ],
            ],
            [
                'code' => 'mogilev-region',
                'name' => 'Могилёвская область',
                'cities' => [
                    $city('mogilev', 'Могилёв', true),
                    $city('bobruisk', 'Бобруйск', false),
                    $city('bykhov', 'Быхов', false),
                    $city('chausy', 'Чаусы', false),
                    $city('cherikov', 'Чериков', false),
                    $city('gorki', 'Горки', false),
                    $city('klimovichi', 'Климовичи', false),
                    $city('klichev', 'Кличев', false),
                    $city('kirovsk', 'Кировск', false),
                    $city('kostyukovichi', 'Костюковичи', false),
                    $city('krichev', 'Кричев', false),
                    $city('krugloye', 'Круглое', false),
                    $city('mstislavl', 'Мстиславль', false),
                    $city('osipovichi', 'Осиповичи', false),
                    $city('shklov', 'Шклов', false),
                    $city('slavgorod', 'Славгород', false),
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function sites(): array
    {
        $sites = [];
        $by = 'SORT';
        $order = 'ASC';
        $result = \CSite::GetList($by, $order, ['ACTIVE' => 'Y']);
        while ($site = $result->Fetch()) {
            if (!empty($site['LID'])) {
                $sites[] = (string) $site['LID'];
            }
        }
        if ($sites === []) {
            throw new RuntimeException($this->phrase('BELVEB_MOTIVATION_NO_SITE'));
        }

        return $sites;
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
