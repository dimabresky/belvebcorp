<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills associations from the portal content sheet. A second run refreshes texts and leaves an existing icon.
 */
final class AssociationsCatalogSeeder
{
    private const JOIN_TEXT = 'Напишите председателю — он пришлёт заявление и расскажет о следующих шагах.';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{created: int, updated: int, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = $this->iblockId();
        $created = 0;
        $updated = 0;

        foreach ($this->cards() as $card) {
            $elementId = $this->elementId($iblockId, $card['xmlId']);
            if ($elementId > 0) {
                $this->save($iblockId, $elementId, $card, false);
                $updated++;
                continue;
            }

            $this->save($iblockId, 0, $card, true);
            $created++;
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'message' => $this->phrase('BELVEB_ASSOCIATIONS_SEED_DONE'),
        ];
    }

    /**
     * @param array<string, string|int> $card
     */
    private function save(int $iblockId, int $elementId, array $card, bool $create): void
    {
        $fields = [
            'NAME' => $card['name'],
            'CODE' => $card['code'],
            'ACTIVE' => 'Y',
            'SORT' => $card['sort'],
            'PREVIEW_TEXT' => $card['preview'],
            'PREVIEW_TEXT_TYPE' => 'html',
            'DETAIL_TEXT' => $card['detail'],
            'DETAIL_TEXT_TYPE' => 'html',
        ];
        $properties = [
            'SHORT_NAME' => $card['shortName'],
            'BADGE_BG' => $card['badgeBg'],
            'CHAIR_NAME' => $card['chairName'],
            'CHAIR_POSITION' => $card['chairPosition'],
            'CHAIR_PHONE' => $card['chairPhone'],
            'CHAIR_EMAIL' => $card['chairEmail'],
            'CHAIR_ABOUT' => $card['chairAbout'],
            'JOIN_TEXT' => self::JOIN_TEXT,
            'APPLY_EMAIL' => $card['email'],
            'DEPUTY_NAME' => $card['deputyName'],
            'DEPUTY_POSITION' => $card['deputyPosition'],
            'DEPUTY_PHONE' => $card['deputyPhone'],
            'DEPUTY_EMAIL' => $card['deputyEmail'],
        ];
        if ((string) $card['xmlId'] === 'association-profsoyuz') {
            $properties['GROUPS'] = $this->profsoyuzGroups($elementId);
        }

        $element = new \CIBlockElement();
        if ($create) {
            $fields['IBLOCK_ID'] = $iblockId;
            $fields['XML_ID'] = $card['xmlId'];
            if ((string) $card['icon'] !== '') {
                $properties['ICON'] = $this->sampleFile((string) $card['icon']);
            }
            if ((string) $card['xmlId'] === 'association-profsoyuz') {
                $properties['CHAIR_PHOTO'] = $this->sampleFile('kolos.png');
            }
            $properties['JOIN_FILE'] = $this->sampleFile('join-application.pdf');
            $properties['APPLY_URL'] = $this->sampleFile('join-application.pdf');
            $fields['PROPERTY_VALUES'] = $properties;
            $id = $element->Add($fields);
            if (!$id) {
                throw new RuntimeException(
                    $this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR
                );
            }

            return;
        }

        if (!$element->Update($elementId, $fields)) {
            throw new RuntimeException(
                $this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR
            );
        }
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, $properties);
        if ((string) $card['icon'] === '') {
            $this->dropInheritedIcon($iblockId, $elementId);
        } else {
            $this->fillIcon($iblockId, $elementId, (string) $card['icon']);
        }
        if ((string) $card['xmlId'] === 'association-profsoyuz') {
            $this->fillFile($iblockId, $elementId, 'CHAIR_PHOTO', 'kolos.png');
        }
        $this->fillFile($iblockId, $elementId, 'JOIN_FILE', 'join-application.pdf');
        $this->fillFile($iblockId, $elementId, 'APPLY_URL', 'join-application.pdf');
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => AssociationsIblockInstaller::TYPE_ID,
            'CODE' => AssociationsIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    private function elementId(int $iblockId, string $xmlId): int
    {
        $found = \CIBlockElement::GetList(
            [],
            [
                'IBLOCK_ID' => $iblockId,
                '=XML_ID' => $xmlId,
                'CHECK_PERMISSIONS' => 'N',
            ],
            false,
            ['nTopCount' => 1],
            ['ID']
        )->Fetch();
        if (!is_array($found)) {
            return 0;
        }

        return (int) $found['ID'];
    }

    private function dropInheritedIcon(int $iblockId, int $elementId): void
    {
        $fileId = (int) $this->propertyValue($iblockId, $elementId, 'ICON');
        if ($fileId <= 0) {
            return;
        }
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file) || (string) ($file['ORIGINAL_NAME'] ?? '') !== 'boov.png') {
            return;
        }

        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, ['ICON' => ['del' => 'Y']]);
    }

    private function fillIcon(int $iblockId, int $elementId, string $name): void
    {
        if ($this->propertyValue($iblockId, $elementId, 'ICON') !== '') {
            return;
        }

        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, [
            'ICON' => $this->sampleFile($name),
        ]);
    }

    private function fillFile(int $iblockId, int $elementId, string $code, string $name): void
    {
        if ((int) $this->propertyValue($iblockId, $elementId, $code) > 0) {
            return;
        }

        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, [
            $code => $this->sampleFile($name),
        ]);
    }

    private function propertyValue(int $iblockId, int $elementId, string $code): string
    {
        $row = \CIBlockElement::GetProperty($iblockId, $elementId, [], ['CODE' => $code])->Fetch();
        if (!is_array($row)) {
            return '';
        }

        return trim((string) ($row['VALUE'] ?? ''));
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleFile(string $name): array
    {
        if (preg_match('/^(profsoyuz\.svg|brsm\.png|belaya-rus\.png|bszh\.png|boov\.png|kolos\.png|join-application\.pdf)$/', $name) !== 1) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED'));
        }

        $root = realpath(dirname(__DIR__, 3) . '/templates/belvebcorp/images/associations');
        $real = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . $name);
        if ($real === false || $root === false || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED') . ': ' . $name);
        }

        $file = \CFile::MakeFileArray($real);
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_ASSOCIATIONS_SEED_NOT_ADDED') . ': ' . $name);
        }

        return $file;
    }

    /**
     * Texts follow the portal content sheet. Icons stay with the existing emblems.
     *
     * @return list<array<string, int|string>>
     */
    private function cards(): array
    {
        $empty = [
            'email' => '',
            'chairEmail' => '',
            'chairAbout' => '',
            'deputyName' => '',
            'deputyPosition' => '',
            'deputyPhone' => '',
            'deputyEmail' => '',
        ];

        return [
            array_merge($empty, [
                'xmlId' => 'association-profsoyuz',
                'code' => 'profsoyuz',
                'sort' => 100,
                'name' => 'Первичная профсоюзная организация ОАО «Банк БелВЭБ»',
                'preview' => 'Защищает трудовые и социально-экономические права сотрудников, участвует в коллективном договоре, организует оздоровление, материальную помощь и праздники.',
                'detail' => <<<'TEXT'
В ОАО «Банк БелВЭБ» действует первичная профсоюзная организация. Избран профсоюзный комитет, который координирует действия всех подразделений, включая вопросы финансирования, проведения культурно-массовой и физкультурно-оздоровительной работы, организационно-методической работы, учебы профсоюзного актива. Регулярно проводятся профсоюзные конференции по обсуждению итогов выполнения коллективного договора, работы первичной профсоюзной организации, происходит обмен опытом работы.

Первичная профсоюзная организация банка по состоянию на 01.01.2026 насчитывает в своих рядах 1640 членов профсоюза (из них 449 неработающих пенсионеров), что составляет более 100 % общей численности работников банка (1220 человек).

Профсоюзная организация банка входит в состав Белорусского профессионального союза банковских и финансовых работников Федерации профсоюзов Беларуси (ФПБ), который насчитывает в своих рядах свыше 55 тысяч человек. Председатель профсоюзной организации банка избран членом президиума республиканского профсоюзного комитета Белорусского профессионального союза банковских и финансовых работников, членом Совета ФПБ.

Членство в профсоюзной организации позволяет работникам банка получать квалифицированную помощь и защиту своих трудовых интересов, развивать социальное партнерство на основе уважения интересов и мнений каждой из сторон для достижения общего положительного результата.

Профсоюзный комитет банка ведет активную работу по учету интересов и мнений работников. В ППО создано 26 профсоюзных групп, где через профгрупоргов доводится необходимая информация и осуществляется обратная связь.

На своих заседаниях профсоюзный комитет ОАО «Банк БелВЭБ» регулярно рассматривает вопросы, касающиеся социальной защищенности работников. Члены профсоюза могут обращаться в профсоюзные органы устно, письменно или по электронной почте. Письменные обращения в основном содержали просьбы о материальной помощи, компенсациях и льготах. При наличии оснований и подтверждающих документов обращения удовлетворялись в порядке, установленном профсоюзным комитетом.
TEXT,
                'shortName' => 'Профсоюз',
                'badgeBg' => '#EEF2FF',
                'chairName' => 'Колос Андрей Иванович',
                'chairPosition' => 'Председатель профкома Банка',
                'chairPhone' => '3096391',
                'chairEmail' => 'a.kolos@example.com',
                'chairAbout' => 'Отвечу на вопросы о льготах, материальной помощи, путёвках и защите трудовых прав.',
                'deputyName' => 'Лашук Сергей Михайлович',
                'deputyPosition' => 'Заместитель председателя',
                'deputyPhone' => '3096352',
                'icon' => 'profsoyuz.svg',
            ]),
            array_merge($empty, [
                'xmlId' => 'association-brsm',
                'code' => 'brsm',
                'sort' => 200,
                'name' => 'Первичная организация ОО «БРСМ» ОАО «Банк БелВЭБ»',
                'preview' => 'Молодёжное объединение банка: помощь с идеями, мероприятия, поездки и поддержка активных сотрудников.',
                'detail' => <<<'TEXT'
БРСМ — молодёжная общественная организация в Республике Беларусь. Является самым крупным молодёжным объединением страны.

Секретарь ПО ОО «БРСМ» Банка БелВЭБ — Кулакевич Екатерина Вячеславовна.

Если тебе нравится быть впереди, если ты любишь творить и участвовать в различных мероприятиях, ты всегда активен со своими идеями и планами и стремишься к лучшему будущему, то тебе к нам.

Бонусы, которые ты получишь, если вступишь в БРСМ Банка БелВЭБ:

1. У тебя появилась идея — мы поможем её реализовать. Мы даем каждому возможность проявить себя.
2. ЗОЖ. Мероприятия, соревнования, турпоходы и поездки помогают стать здоровее и расширить кругозор.
3. Материальное и нематериальное вознаграждение за активное участие в мероприятиях, проектах и соревнованиях.
4. Экскурсионные поездки по Беларуси.
5. Держатели членских билетов могут стать участниками программы лояльности организаций-партнеров AUTOHELP на территории Республики Беларусь.

Мы — молодые и энергичные. Мы делаем добрые дела, хотим жить активно и интересно и добьёмся успеха, потому что мы вместе. Если тебе интересно, присоединяйся.
TEXT,
                'shortName' => 'БРСМ',
                'badgeBg' => '#FFF1F2',
                'chairName' => 'Кулакевич Екатерина Вячеславовна',
                'chairPosition' => 'Секретарь ПО ОО «БРСМ»',
                'chairPhone' => '',
                'chairAbout' => 'Расскажу, как вступить в первичную организацию и какие мероприятия сейчас открыты.',
                'icon' => 'brsm.png',
            ]),
            array_merge($empty, [
                'xmlId' => 'association-belaya-rus',
                'code' => 'belaya-rus',
                'sort' => 300,
                'name' => 'Первичная организация РОО «Белая Русь» ОАО «Банк БелВЭБ»',
                'preview' => 'Консолидирует сотрудников и конструктивные силы, ориентированные на сотрудничество и созидательный труд.',
                'detail' => <<<'TEXT'
Первичная организация Республиканского общественного объединения «Белая Русь» Центральной районной организации г. Минска ОАО «Банк БелВЭБ».

Председатель ПО РОО «Белая Русь» ОАО «Банк БелВЭБ» — Лашук Сергей Михайлович.

Своей основной задачей объединение считает консолидацию общества и всех конструктивных сил, ориентированных на сотрудничество с властью и ее поддержку на всех уровнях, для достижения высокого качества жизни в созидательном труде. «Белая Русь», являясь общественным объединением, не фокусируется вокруг борьбы за власть, что дает возможность воспринимать процессы глазами простого человека и анализировать их с государственных позиций.

С момента образования «Белая Русь» вовлечена в политическую жизнь страны. Объединение участвовало в кампаниях по выборам в местные Советы депутатов, депутатов Палаты представителей Национального собрания, Президента. Общественные приемные «Белой Руси» в такие периоды становятся предвыборными штабами поддерживаемых объединением кандидатов.

РОО «Белая Русь» пользуется поддержкой и имеет широкий круг контактов. В составе объединения — видные политики, ученые, представители искусства, бизнесмены, общественные деятели.
TEXT,
                'shortName' => 'Белая Русь',
                'badgeBg' => '#ECFDF5',
                'chairName' => 'Лашук Сергей Михайлович',
                'chairPosition' => 'Председатель ПО РОО «Белая Русь»',
                'chairPhone' => '',
                'chairAbout' => 'Отвечу на вопросы об участии в первичной организации и текущих инициативах.',
                'icon' => 'belaya-rus.png',
            ]),
            array_merge($empty, [
                'xmlId' => 'association-bszh',
                'code' => 'bszh',
                'sort' => 400,
                'name' => 'Первичная организация ОО «Белорусский союз женщин» ОАО «Банк БелВЭБ»',
                'preview' => 'Вовлекает женщин в управление и экономику, поддерживает семьи, материнство и профессиональное развитие.',
                'detail' => <<<'TEXT'
В 2015 году создана Первичная организация ОО «Белорусский союз женщин» ОАО «Банк БелВЭБ».

Председатель ПО ОО «Белорусский союз женщин» ОАО «Банк БелВЭБ» — Слинченкова Юлия Анатольевна.

Задачи:
активное вовлечение женщин в государственное управление, экономику и социальную сферу;
продвижение женщин на уровень принятия решений, внедрение и реализация принципов гендерного равенства;
содействие укреплению семьи, признанию значимости материнства и эффективного родительства, защите прав детей, укреплению здоровья женщин;
участие в формировании гражданского общества;
содействие развитию нравственных и духовных ценностей, сохранению культурных традиций;
содействие профессиональной подготовке, переподготовке и повышению квалификации женщин, их социальной защищенности и реализации права на труд;
развитие международного сотрудничества с организациями, которые занимаются проблемами женщин, семьи и детей;
благотворительная и гуманитарная деятельность, помощь нуждающимся женщинам, семьям и детям.
TEXT,
                'shortName' => 'БСЖ',
                'badgeBg' => '#FFFBEB',
                'chairName' => 'Слинченкова Юлия Анатольевна',
                'chairPosition' => 'Председатель ПО ОО «Белорусский союз женщин»',
                'chairPhone' => '',
                'chairAbout' => 'Расскажу о поддержке семей, материнства и профессионального развития.',
                'icon' => 'bszh.png',
            ]),
            array_merge($empty, [
                'xmlId' => 'association-boov',
                'code' => 'veterany',
                'sort' => 500,
                'name' => 'Белорусское общественное объединение ветеранов',
                'preview' => 'Совет ветеранов банка поддерживает бывших работников со стажем в банке более 10 лет.',
                'detail' => <<<'TEXT'
С целью социальной поддержки бывших работников банка при профсоюзной организации создан и работает Совет ветеранов ОАО «Банк БелВЭБ». Он объединяет порядка 300 бывших работников банка, имеющих стаж работы в банке более 10 лет.

Руководство совета:
Председатель — Филипович Людмила Васильевна.
Заместитель председателя, ответственный секретарь — Маненок Иосиф Петрович, тел. +375 (29) 361-06-23.
Заместитель председателя — Бондарев Анатолий Валерианович.

В Совете ветеранов создано девять секций по интересам: садоводов-огородников и пчеловодов; культурно-массовых мероприятий; массовых игр; книголюбов и театралов; здорового образа жизни; компьютерных знаний; любителей цветов и охраны окружающей среды; любителей домашних животных; конкурсов на лучшие достижения по выращиванию экологически чистой продукции и новых видов растений.

Совет продолжает работу над сборником воспоминаний работников банка и акционеров о становлении и развитии банка и собирает материалы для истории банка.
TEXT,
                'shortName' => 'Ветераны',
                'badgeBg' => '#F0F9FF',
                'chairName' => 'Филипович Людмила Васильевна',
                'chairPosition' => 'Председатель Совета ветеранов',
                'chairPhone' => '',
                'chairAbout' => 'Расскажу, как Совет ветеранов поддерживает бывших работников банка.',
                'deputyName' => 'Маненок Иосиф Петрович',
                'deputyPosition' => 'Заместитель председателя, ответственный секретарь',
                'deputyPhone' => '+375 (29) 361-06-23',
                'icon' => '',
            ]),
        ];
    }

    /**
     * @return list<array{VALUE: array{title: string, people: list<array<string, int|string>>}}>
     */
    private function profsoyuzGroups(int $elementId): array
    {
        $job = 'Должность';
        $department = 'Наименование департамента';
        $mail = 'demo@example.com';
        $photos = $this->photosByName($elementId);
        $member = function (string $name, string $phone, string $role = '') use ($job, $department, $mail, &$photos): array {
            $person = [
                'name' => $name,
                'role' => $role,
                'position' => $job,
                'department' => $department,
                'phone' => $phone,
                'email' => $mail,
            ];
            if (($photos[$name] ?? 0) > 0) {
                $person['photo'] = $photos[$name];
            }

            return $person;
        };
        $chair = 'Колос Андрей Иванович';
        if (($photos[$chair] ?? 0) <= 0) {
            $saved = $this->saveMemberPhoto('kolos.png');
            if ($saved > 0) {
                $photos[$chair] = $saved;
            }
        }
        $groups = [
            [
                'title' => 'Руководство организации:',
                'people' => [
                    $member($chair, '3096391', 'Председатель профкома банка'),
                    $member('Лашук Сергей Михайлович', '3096352', 'Заместитель председателя'),
                ],
            ],
            [
                'title' => 'Члены профкома:',
                'people' => [
                    $member('Борзенкова Лариса Валериевна', '2186879', 'Казначей'),
                    $member('Гурова Вероника Игоревна', '3096168'),
                    $member('Мартынова Галина Александровна', '3096015'),
                    $member('Черкасская Вероника Анатольевна', '3096061'),
                    $member('Черлин Сергей Альбертович', '2186635'),
                    $member('Филанович Валерий Андреевич', '(0162) 235-815'),
                    $member('Кулакевич Екатерина Вячеславовна', '+375 (44) 794-46-65'),
                ],
            ],
            [
                'title' => 'Ревизионная комиссия первичной профсоюзной организации ОАО «Банк БелВЭБ»',
                'people' => [
                    $member('Климович Любовь Юрьевна', '218-66-30', 'Председатель'),
                ],
            ],
            [
                'title' => 'Члены ревизионной комиссии:',
                'people' => [
                    $member('Сушинская Светлана Геннадьевна', ''),
                    $member('Апанасевич Анна Фёдоровна', ''),
                ],
            ],
            [
                'title' => 'Учет членов профсоюза:',
                'people' => [
                    $member('Апанасевич Анна Фёдоровна', '309-62-61'),
                ],
            ],
        ];
        $values = [];
        foreach ($groups as $group) {
            $values[] = ['VALUE' => $group];
        }

        return $values;
    }

    /**
     * @return array<string, int>
     */
    private function photosByName(int $elementId): array
    {
        if ($elementId <= 0) {
            return [];
        }
        $photos = [];
        $rows = \CIBlockElement::GetProperty($this->iblockId(), $elementId, ['ID' => 'ASC'], ['CODE' => 'GROUPS']);
        while ($row = $rows->Fetch()) {
            $value = $row['VALUE'] ?? '';
            if (is_string($value) && $value !== '') {
                $decoded = json_decode($value, true);
                $value = is_array($decoded) ? $decoded : [];
            }
            if (!is_array($value) || !is_array($value['people'] ?? null)) {
                continue;
            }
            foreach ($value['people'] as $person) {
                if (!is_array($person)) {
                    continue;
                }
                $name = trim((string) ($person['name'] ?? ''));
                $fileId = (int) ($person['photo'] ?? 0);
                if ($name === '' || $fileId <= 0 || !is_array(\CFile::GetFileArray($fileId))) {
                    continue;
                }
                $photos[$name] = $fileId;
            }
        }

        return $photos;
    }

    private function saveMemberPhoto(string $name): int
    {
        $file = $this->sampleFile($name);
        $file['MODULE_ID'] = 'iblock';
        $saved = (int) \CFile::SaveFile($file, 'associations/people');
        if ($saved > 0) {
            \Belveb\Associations\GroupPropertyType::trustFile($saved);
        }

        return $saved > 0 ? $saved : 0;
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
