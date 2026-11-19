<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Fills committee sections and members. Photos and test documents live next to the template.
 * A second run fills only empty text and files.
 */
final class CommitteesCatalogSeeder
{
    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{sections: int, created: int, skipped: int, photos: int, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = $this->iblockId();
        $chair = $this->chairEnum($iblockId);
        $sections = 0;
        $created = 0;
        $skipped = 0;
        $photos = 0;
        $sectionIds = [];

        foreach ($this->sections() as $section) {
            $sectionIds[$section['xmlId']] = $this->ensureSection($iblockId, $section);
            $sections++;
        }

        foreach ($this->people() as $person) {
            $sectionId = $sectionIds[$person['section']] ?? 0;
            if ($sectionId <= 0) {
                throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_NO_SECTION') . ': ' . $person['section']);
            }
            $row = $this->element($iblockId, $person['xmlId']);
            if ($row === null) {
                $this->create($iblockId, $sectionId, $chair, $person);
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
            'sections' => $sections,
            'created' => $created,
            'skipped' => $skipped,
            'photos' => $photos,
            'message' => $this->phrase('BELVEB_COMMITTEES_SEED_DONE'),
        ];
    }

    /**
     * @param array{xmlId: string, name: string, sort: int, goals: string} $section
     */
    private function ensureSection(int $iblockId, array $section): int
    {
        $found = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => $section['xmlId'],
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID', 'DESCRIPTION', 'UF_REGULATION', 'UF_MINUTES', 'UF_SCHEDULE'])->Fetch();

        $files = [];
        foreach (['UF_REGULATION' => 'regulation.pdf', 'UF_MINUTES' => 'minutes.pdf', 'UF_SCHEDULE' => 'schedule.pdf'] as $field => $fileName) {
            $current = is_array($found) ? (int) ($found[$field] ?? 0) : 0;
            if ($current <= 0) {
                $files[$field] = $this->documentFile($fileName);
            }
        }

        if (!is_array($found)) {
            $fields = [
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'NAME' => $section['name'],
                'CODE' => $section['xmlId'],
                'XML_ID' => $section['xmlId'],
                'SORT' => $section['sort'],
                'DESCRIPTION' => $section['goals'],
                'DESCRIPTION_TYPE' => 'html',
            ] + $files;
            $id = (new \CIBlockSection())->Add($fields);
            if (!$id) {
                global $APPLICATION;
                $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;
                $extra = is_object($exception) ? $exception->GetString() : '';
                throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_NOT_ADDED') . ': ' . $section['xmlId'] . '. ' . $extra);
            }

            return (int) $id;
        }

        $update = $files;
        if (trim((string) ($found['DESCRIPTION'] ?? '')) === '') {
            $update['DESCRIPTION'] = $section['goals'];
            $update['DESCRIPTION_TYPE'] = 'html';
        }
        if ($update !== []) {
            if (!(new \CIBlockSection())->Update((int) $found['ID'], $update)) {
                throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_NOT_ADDED') . ': ' . $section['xmlId']);
            }
        }

        return (int) $found['ID'];
    }

    /**
     * @param array{ID: string, PREVIEW_PICTURE: string, PROPERTY_POST_VALUE?: string, PROPERTY_PHONE_VALUE?: string, PROPERTY_EMAIL_VALUE?: string} $row
     * @param array{xmlId: string, post: string, phone: string, email: string} $person
     */
    private function fillEmpty(int $iblockId, array $row, array $person): void
    {
        $values = [];
        if (trim((string) ($row['PROPERTY_POST_VALUE'] ?? '')) === '' && $person['post'] !== '') {
            $values['POST'] = $person['post'];
        }
        if (trim((string) ($row['PROPERTY_PHONE_VALUE'] ?? '')) === '' && $person['phone'] !== '') {
            $values['PHONE'] = $person['phone'];
        }
        if (trim((string) ($row['PROPERTY_EMAIL_VALUE'] ?? '')) === '' && $person['email'] !== '') {
            $values['EMAIL'] = $person['email'];
        }
        if ($values !== []) {
            \CIBlockElement::SetPropertyValuesEx((int) $row['ID'], $iblockId, $values);
        }
    }

    /**
     * @param array{xmlId: string, name: string, post: string, phone: string, email: string, chair: bool, sort: int, photo: string} $person
     */
    private function create(int $iblockId, int $sectionId, int $chair, array $person): void
    {
        $element = new \CIBlockElement();
        $id = $element->Add([
            'IBLOCK_ID' => $iblockId,
            'IBLOCK_SECTION_ID' => $sectionId,
            'NAME' => $person['name'],
            'CODE' => $person['xmlId'],
            'XML_ID' => $person['xmlId'],
            'ACTIVE' => 'Y',
            'SORT' => $person['sort'],
            'PREVIEW_PICTURE' => $this->photoFile($person['photo']),
            'PROPERTY_VALUES' => [
                'POST' => $person['post'],
                'PHONE' => $person['phone'],
                'EMAIL' => $person['email'],
                'CHAIRMAN' => $person['chair'] ? $chair : false,
            ],
        ]);
        if (!$id) {
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_NOT_ADDED') . ': ' . $person['xmlId'] . '. ' . $element->LAST_ERROR);
        }
    }

    private function chairEnum(int $iblockId): int
    {
        $found = \CIBlockPropertyEnum::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'CHAIRMAN',
            'XML_ID' => 'Y',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_NO_CHAIR'));
        }

        return (int) $found['ID'];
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
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_FILE_NOT_FOUND') . ': ' . $fileName . '. ' . $element->LAST_ERROR);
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
        return $this->upload($this->photoPath($fileName));
    }

    /**
     * @return array<string, mixed>
     */
    private function documentFile(string $fileName): array
    {
        return $this->upload($this->documentPath($fileName));
    }

    /**
     * @return array<string, mixed>
     */
    private function upload(string $path): array
    {
        $file = \CFile::MakeFileArray($path);
        if (!is_array($file)) {
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_FILE_NOT_FOUND') . ': ' . $path);
        }
        $file['MODULE_ID'] = 'iblock';

        return $file;
    }

    private function photoPath(string $fileName): string
    {
        return $this->storedFile($fileName, '/^[a-z]+\.png$/');
    }

    private function documentPath(string $fileName): string
    {
        return $this->storedFile($fileName, '/^[a-z]+\.pdf$/');
    }

    private function storedFile(string $fileName, string $pattern): string
    {
        if (preg_match($pattern, $fileName) !== 1) {
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_FILE_NOT_FOUND') . ': ' . $fileName);
        }
        $directory = dirname(__DIR__, 3) . '/templates/belvebcorp/images/about/committees';
        $realDirectory = realpath($directory);
        $realPath = realpath($directory . '/' . $fileName);
        if (
            $realDirectory === false
            || $realPath === false
            || !str_starts_with($realPath, $realDirectory . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_FILE_NOT_FOUND') . ': ' . $fileName);
        }

        return $realPath;
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => CommitteesIblockInstaller::TYPE_ID,
            'CODE' => CommitteesIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException($this->phrase('BELVEB_COMMITTEES_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function element(int $iblockId, string $xmlId): ?array
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => $xmlId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID', 'PREVIEW_PICTURE', 'PROPERTY_POST', 'PROPERTY_PHONE', 'PROPERTY_EMAIL'])->Fetch();

        return is_array($found) ? $found : null;
    }

    /**
     * @return list<array{xmlId: string, name: string, sort: int, goals: string}>
     */
    private function sections(): array
    {
        return [
            [
                'xmlId' => 'strategy',
                'name' => 'Комитет по стратегическому планированию',
                'sort' => 100,
                'goals' => $this->goals([
                    'Разработка и актуализация стратегии развития Банка на среднесрочную и долгосрочную перспективу.',
                    'Оценка эффективности реализации стратегических инициатив и подготовка рекомендаций Наблюдательному Совету.',
                    'Анализ рыночных тенденций и выработка предложений по адаптации бизнес-модели Банка к изменениям внешней среды.',
                ]),
            ],
            [
                'xmlId' => 'staff',
                'name' => 'Комитет по кадрам и вознаграждениям',
                'sort' => 200,
                'goals' => $this->goals([
                    'Формирование кадровой политики Банка и контроль её исполнения.',
                    'Рассмотрение вопросов вознаграждения членов Правления и ключевых руководителей.',
                    'Оценка системы мотивации и подготовка рекомендаций Наблюдательному Совету.',
                ]),
            ],
            [
                'xmlId' => 'audit',
                'name' => 'Аудиторский комитет',
                'sort' => 300,
                'goals' => $this->goals([
                    'Контроль достоверности финансовой отчётности Банка.',
                    'Надзор за деятельностью внутреннего аудита и внешнего аудитора.',
                    'Оценка эффективности системы внутреннего контроля.',
                ]),
            ],
            [
                'xmlId' => 'risk',
                'name' => 'Комитет по рискам',
                'sort' => 400,
                'goals' => $this->goals([
                    'Надзор за системой управления рисками Банка.',
                    'Рассмотрение риск-аппетита и лимитов.',
                    'Контроль исполнения мер по снижению существенных рисков.',
                ]),
            ],
        ];
    }

    /**
     * @param list<string> $items
     */
    private function goals(array $items): string
    {
        $html = '<ol>';
        foreach ($items as $item) {
            $html .= '<li>' . htmlspecialchars($item, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>';
        }

        return $html . '</ol>';
    }

    /**
     * @return list<array{xmlId: string, section: string, name: string, post: string, phone: string, email: string, chair: bool, sort: int, photo: string}>
     */
    private function people(): array
    {
        return [
            $this->person('strategy-sokolov', 'strategy', 'Соколов Владимир Александрович', 'Заместитель Председателя Правления, куратор стратегического развития', '+375 (29) 111-22-33', 'v.sokolov@example.com', true, 100, 'sokolov'),
            $this->person('strategy-lebedev', 'strategy', 'Лебедев Максим Викторович', 'Директор Департамента информационных технологий (CDO)', '+375 (29) 333-44-55', 'm.lebedev@example.com', false, 200, 'lebedev'),
            $this->person('strategy-lukashevich', 'strategy', 'Лукашевич Ольга Игоревна', 'Начальник Управления риск-менеджмента', '+375 (29) 444-55-66', 'o.lukashevich@example.com', false, 300, 'lukashevich'),
            $this->person('strategy-sergeev', 'strategy', 'Сергеев Дмитрий Олегович', 'Директор Департамента розничного бизнеса', '+375 (29) 555-66-77', 'd.sergeev@example.com', false, 400, 'sergeev'),
            $this->person('staff-orlov', 'staff', 'Орлова Наталья Сергеевна', 'Директор по персоналу', '+375 (29) 201-10-01', 'n.orlova@example.com', true, 100, 'lukashevich'),
            $this->person('staff-petrov', 'staff', 'Петров Игорь Алексеевич', 'Начальник управления вознаграждений', '+375 (29) 201-10-02', 'i.petrov@example.com', false, 200, 'lebedev'),
            $this->person('staff-novik', 'staff', 'Новик Елена Викторовна', 'Начальник отдела оценки персонала', '+375 (29) 201-10-03', 'e.novik@example.com', false, 300, 'sergeev'),
            $this->person('audit-novikov', 'audit', 'Новиков Павел Сергеевич', 'Директор департамента внутреннего аудита', '+375 (29) 301-20-01', 'p.novikov@example.com', true, 100, 'sokolov'),
            $this->person('audit-klimova', 'audit', 'Климова Анна Дмитриевна', 'Начальник управления отчётности', '+375 (29) 301-20-02', 'a.klimova@example.com', false, 200, 'lukashevich'),
            $this->person('audit-borisov', 'audit', 'Борисов Артём Игоревич', 'Главный аудитор', '+375 (29) 301-20-03', 'a.borisov@example.com', false, 300, 'lebedev'),
            $this->person('risk-orlov', 'risk', 'Орлов Андрей Николаевич', 'Директор департамента рисков', '+375 (29) 401-30-01', 'a.orlov@example.com', true, 100, 'sergeev'),
            $this->person('risk-savich', 'risk', 'Савич Марина Олеговна', 'Начальник управления кредитных рисков', '+375 (29) 401-30-02', 'm.savich@example.com', false, 200, 'lukashevich'),
            $this->person('risk-gromov', 'risk', 'Громов Кирилл Павлович', 'Начальник управления операционных рисков', '+375 (29) 401-30-03', 'k.gromov@example.com', false, 300, 'sokolov'),
        ];
    }

    /**
     * @return array{xmlId: string, section: string, name: string, post: string, phone: string, email: string, chair: bool, sort: int, photo: string}
     */
    private function person(
        string $xmlId,
        string $section,
        string $name,
        string $post,
        string $phone,
        string $email,
        bool $chair,
        int $sort,
        string $photo
    ): array {
        return [
            'xmlId' => $xmlId,
            'section' => $section,
            'name' => $name,
            'post' => $post,
            'phone' => $phone,
            'email' => $email,
            'chair' => $chair,
            'sort' => $sort,
            'photo' => $photo . '.png',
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
