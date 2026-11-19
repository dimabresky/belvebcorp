<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills the supervisory board from the same screen as the board. Photos live next to the template.
 * A second run keeps an existing biography and replaces a photo only when the file changed.
 */
final class SupervisoryCatalogSeeder
{
    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{created: int, skipped: int, photos: int, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = $this->iblockId();
        $created = 0;
        $skipped = 0;
        $photos = 0;

        foreach ($this->people() as $person) {
            $row = $this->element($iblockId, $person['xmlId']);
            if ($row === null) {
                $this->create($iblockId, $person);
                $created++;
                $photos++;
                continue;
            }

            $this->fillEmpty($iblockId, $row, $person);
            if ($this->ensurePhoto((int) $row['ID'], (int) $row['PREVIEW_PICTURE'], $person['photo'])) {
                $photos++;
            }
            $skipped++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'photos' => $photos,
            'message' => $this->phrase('BELVEB_SUPERVISORY_SEED_DONE'),
        ];
    }

    /**
     * @param array{ID: string, PREVIEW_PICTURE: string, DETAIL_TEXT: string, PROPERTY_POST_VALUE: string} $row
     * @param array{xmlId: string, name: string, post: string, sort: int, photo: string, detail: string} $person
     */
    private function fillEmpty(int $iblockId, array $row, array $person): void
    {
        $update = [];
        if (trim((string) ($row['DETAIL_TEXT'] ?? '')) === '' && $person['detail'] !== '') {
            $update['DETAIL_TEXT'] = $person['detail'];
            $update['DETAIL_TEXT_TYPE'] = 'html';
        }
        if ($update !== []) {
            $element = new \CIBlockElement();
            if (!$element->Update((int) $row['ID'], $update)) {
                throw new RuntimeException($this->phrase('BELVEB_SUPERVISORY_SEED_NOT_ADDED') . ': ' . $person['xmlId'] . '. ' . $element->LAST_ERROR);
            }
        }
        if (trim((string) ($row['PROPERTY_POST_VALUE'] ?? '')) === '' && $person['post'] !== '') {
            \CIBlockElement::SetPropertyValuesEx((int) $row['ID'], $iblockId, ['POST' => $person['post']]);
        }
    }

    /**
     * @param array{xmlId: string, name: string, post: string, sort: int, photo: string, detail: string} $person
     */
    private function create(int $iblockId, array $person): void
    {
        $element = new \CIBlockElement();
        $id = $element->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => $person['name'],
            'CODE' => $person['xmlId'],
            'XML_ID' => $person['xmlId'],
            'ACTIVE' => 'Y',
            'SORT' => $person['sort'],
            'DETAIL_TEXT' => $person['detail'],
            'DETAIL_TEXT_TYPE' => 'html',
            'PREVIEW_PICTURE' => $this->photoFile($person['photo']),
            'PROPERTY_VALUES' => [
                'POST' => $person['post'],
            ],
        ]);
        if (!$id) {
            throw new RuntimeException($this->phrase('BELVEB_SUPERVISORY_SEED_NOT_ADDED') . ': ' . $person['xmlId'] . '. ' . $element->LAST_ERROR);
        }
    }

    private function ensurePhoto(int $elementId, int $pictureId, string $fileName): bool
    {
        $source = $this->photoPath($fileName);
        if ($pictureId > 0 && $this->sameFile($pictureId, $source)) {
            return false;
        }

        $picture = $this->photoFile($fileName);
        if ($pictureId > 0) {
            $picture['del'] = 'Y';
            $picture['old_file'] = $pictureId;
        }
        $element = new \CIBlockElement();
        if (!$element->Update($elementId, ['PREVIEW_PICTURE' => $picture])) {
            throw new RuntimeException($this->phrase('BELVEB_SUPERVISORY_SEED_PHOTO_NOT_FOUND') . ': ' . $fileName . '. ' . $element->LAST_ERROR);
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

    /**
     * @return array<string, mixed>
     */
    private function photoFile(string $fileName): array
    {
        $file = \CFile::MakeFileArray($this->photoPath($fileName));
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_SUPERVISORY_SEED_PHOTO_NOT_FOUND') . ': ' . $fileName);
        }
        $file['MODULE_ID'] = 'iblock';

        return $file;
    }

    private function photoPath(string $fileName): string
    {
        if (preg_match('/^[a-z]+\.png$/', $fileName) !== 1) {
            throw new RuntimeException($this->phrase('BELVEB_SUPERVISORY_SEED_PHOTO_NOT_FOUND') . ': ' . $fileName);
        }

        $directory = dirname(__DIR__, 3) . '/templates/belvebcorp/images/about/supervisory';
        $realDirectory = realpath($directory);
        $realPath = realpath($directory . '/' . $fileName);
        if (
            $realDirectory === false
            || $realPath === false
            || !str_starts_with($realPath, $realDirectory . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException($this->phrase('BELVEB_SUPERVISORY_SEED_PHOTO_NOT_FOUND') . ': ' . $fileName);
        }

        return $realPath;
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => SupervisoryIblockInstaller::TYPE_ID,
            'CODE' => SupervisoryIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_SUPERVISORY_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    /**
     * @return array{ID: string, PREVIEW_PICTURE: string, DETAIL_TEXT: string, PROPERTY_POST_VALUE: string}|null
     */
    private function element(int $iblockId, string $xmlId): ?array
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => $xmlId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'PREVIEW_PICTURE', 'DETAIL_TEXT', 'PROPERTY_POST'])->Fetch();
        if (!is_array($found)) {
            return null;
        }

        return $found;
    }

    /**
     * @return list<array{xmlId: string, name: string, post: string, sort: int, photo: string, detail: string}>
     */
    private function people(): array
    {
        $deputy = 'Заместитель Председателя Правления';

        return [
            [
                'xmlId' => 'matyushevsky',
                'name' => 'Матюшевский Василий Станиславович',
                'post' => 'Председатель Правления',
                'sort' => 100,
                'photo' => 'matyushevsky.png',
                'detail' => '',
            ],
            [
                'xmlId' => 'golukhov',
                'name' => 'Голухов Дмитрий Владимирович',
                'post' => $deputy,
                'sort' => 200,
                'photo' => 'golukhov.png',
                'detail' => $this->golukhov(),
            ],
            [
                'xmlId' => 'gruzd',
                'name' => 'Грузд Андрей Михайлович',
                'post' => $deputy,
                'sort' => 300,
                'photo' => 'gruzd.png',
                'detail' => '',
            ],
            [
                'xmlId' => 'apanasik',
                'name' => 'Апанасик Виктор Константинович',
                'post' => $deputy,
                'sort' => 400,
                'photo' => 'apanasik.png',
                'detail' => '',
            ],
            [
                'xmlId' => 'perepelitsa',
                'name' => 'Перепелица Виктор Александрович',
                'post' => $deputy,
                'sort' => 500,
                'photo' => 'perepelitsa.png',
                'detail' => '',
            ],
            [
                'xmlId' => 'mozzhukhin',
                'name' => 'Мозжухин Алексей Александрович',
                'post' => $deputy,
                'sort' => 600,
                'photo' => 'mozzhukhin.png',
                'detail' => '',
            ],
            [
                'xmlId' => 'borisevich',
                'name' => 'Борисевич Анатолий Викторович',
                'post' => $deputy,
                'sort' => 700,
                'photo' => 'borisevich.png',
                'detail' => '',
            ],
        ];
    }

    private function golukhov(): string
    {
        return '<p><strong>Координирует и направляет деятельность:</strong></p>'
            . '<ul>'
            . '<li>исполнительного директора Басалыги П.В.,</li>'
            . '<li>финансово-экономического департамента,</li>'
            . '<li>офиса данных,</li>'
            . '<li>казначейства,</li>'
            . '<li>департамента операций на финансовых рынках.</li>'
            . '</ul>'
            . '<p><strong>Образование: высшее.</strong></p>'
            . '<p><strong>Окончил:</strong></p>'
            . '<p>в 1997 г. – Белорусский государственный экономический университет. Специальность по диплому: финансы и кредит. Квалификация: бакалавр экономических наук, экономист.</p>'
            . '<p>С 15.08.2024 по настоящее время – заместитель Председателя Правления ОАО «Банк БелВЭБ».</p>'
            . '<p><strong>Работа на руководящих должностях:</strong></p>'
            . '<ul>'
            . '<li><strong>08.12.1999 - 01.12.2002</strong> начальник отдела мониторинга ликвидности банковской системы управления кредитно-экономического регулирования Национального банка Республики Беларусь;</li>'
            . '<li><strong>02.12.2002 - 13.08.2003</strong> заместитель начальника управления реализации монетарной политики департамента монетарных операций Национального банка Республики Беларусь;</li>'
            . '<li><strong>14.08.2003 - 29.02.2004</strong> начальник управления реализации монетарной политики департамента монетарных операций Национального банка Республики Беларусь;</li>'
            . '<li><strong>01.03.2004 - 24.06.2010</strong> начальник управления реализации монетарной политики главного управления монетарных операций Национального банка Республики Беларусь;</li>'
            . '<li><strong>25.06.2010 - 25.07.2014</strong> заместитель Министра экономики Республики Беларусь Министерства экономики Республики Беларусь;</li>'
            . '<li><strong>28.07.2014 - 19.09.2016</strong> директор департамента стратегического менеджмента и казначейства ОАО «БПС-Сбербанк»;</li>'
            . '<li><strong>20.09.2016 - 31.05.2017</strong> исполнительный директор-руководитель Штаба блока Корпоративный бизнес ОАО «БПС-Сбербанк»;</li>'
            . '<li><strong>01.06.2017 - 15.03.2019</strong> исполнительный директор-директор департамента развития и координации корпоративного бизнеса ОАО «БПС-Сбербанк»;</li>'
            . '<li><strong>18.03.2019 - 16.08.2022</strong> исполнительный директор финансово-экономического департамента ОАО «Банк БелВЭБ»;</li>'
            . '<li><strong>17.08.2022 - 14.08.2024</strong> исполнительный директор ОАО «Банк БелВЭБ».</li>'
            . '</ul>';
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
