<?php

namespace Belveb;

use Belveb\News\ViewTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;
use Bitrix\Main\Type\DateTime;
use RuntimeException;

Loc::loadMessages(__FILE__);

/**
 * Fills news categories and sample stories. A second run skips an existing XML_ID.
 */
final class NewsCatalogSeeder
{
    /**
     * @return array{created: int, skipped: int, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = $this->iblockId();
        $sections = $this->sections($iblockId);
        $authorId = $this->authorId();
        $created = 0;
        $skipped = 0;

        foreach ($this->stories() as $story) {
            $elementId = $this->elementId($iblockId, $story['xmlId']);
            if ($elementId > 0) {
                $this->writeCounter($elementId, (int) $story['views'], true);
                $this->attachPicture($elementId);
                $skipped++;
                continue;
            }

            $preview = $this->pictureFile();
            $detail = $this->pictureFile();
            $element = new \CIBlockElement();
            $id = $element->Add([
                'IBLOCK_ID' => $iblockId,
                'IBLOCK_SECTION_ID' => $sections[$story['section']],
                'NAME' => $story['name'],
                'CODE' => $story['code'],
                'XML_ID' => $story['xmlId'],
                'ACTIVE' => 'Y',
                'ACTIVE_FROM' => $story['from'],
                'PREVIEW_PICTURE' => $preview,
                'DETAIL_PICTURE' => $detail,
                'PREVIEW_TEXT' => $story['lead'],
                'PREVIEW_TEXT_TYPE' => 'text',
                'DETAIL_TEXT' => $story['html'],
                'DETAIL_TEXT_TYPE' => 'html',
                'PROPERTY_VALUES' => [
                    NewsIblockInstaller::AUTHOR_CODE => $authorId,
                ],
            ]);
            if (!$id) {
                throw new RuntimeException(
                    (string) Loc::getMessage('BELVEB_NEWS_SEED_NOT_ADDED') . ': ' . $story['xmlId'] . '. ' . $element->LAST_ERROR
                );
            }
            $elementId = (int) $id;
            $this->writeCounter($elementId, (int) $story['views'], false);
            if ($story['recent'] > 0) {
                ViewTable::add([
                    'ELEMENT_ID' => $elementId,
                    'VIEW_DATE' => new Date(),
                    'CNT' => $story['recent'],
                ]);
            }
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'message' => (string) Loc::getMessage('BELVEB_NEWS_SEED_DONE'),
        ];
    }

    private function iblockId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => NewsIblockInstaller::TYPE_ID,
            'CODE' => NewsIblockInstaller::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            throw new RuntimeException((string) Loc::getMessage('BELVEB_NEWS_SEED_NO_IBLOCK'));
        }

        return (int) $found['ID'];
    }

    private function writeCounter(int $elementId, int $views, bool $onlyEmpty): void
    {
        if ($elementId <= 0 || $views < 0) {
            return;
        }
        if ($onlyEmpty) {
            $row = ElementTable::getRow([
                'filter' => ['=ID' => $elementId],
                'select' => ['SHOW_COUNTER'],
            ]);
            if (!is_array($row) || (int) ($row['SHOW_COUNTER'] ?? 0) > 0) {
                return;
            }
        }

        Application::getConnection()->queryExecute(
            'UPDATE b_iblock_element SET SHOW_COUNTER = ' . $views . ' WHERE ID = ' . $elementId
        );
    }

    private function attachPicture(int $elementId): void
    {
        $row = ElementTable::getRow([
            'filter' => ['=ID' => $elementId],
            'select' => ['PREVIEW_PICTURE'],
        ]);
        if (!is_array($row) || (int) $row['PREVIEW_PICTURE'] > 0) {
            return;
        }
        $preview = $this->pictureFile();
        $detail = $this->pictureFile();
        if ($preview === false || $detail === false) {
            return;
        }
        $element = new \CIBlockElement();
        $updated = $element->Update($elementId, [
            'PREVIEW_PICTURE' => $preview,
            'DETAIL_PICTURE' => $detail,
        ]);
        if (!$updated) {
            throw new RuntimeException((string) $element->LAST_ERROR);
        }
    }

    /**
     * @return array<string, mixed>|false
     */
    private function pictureFile(): array|false
    {
        $root = rtrim((string) Application::getDocumentRoot(), '/');
        $images = realpath($root . '/local/templates/belvebcorp/images');
        $file = realpath($root . '/local/templates/belvebcorp/images/news.png');
        if ($images === false || $file === false || !is_file($file)) {
            return false;
        }
        if ($file !== $images . DIRECTORY_SEPARATOR . 'news.png') {
            return false;
        }
        $picture = \CFile::MakeFileArray($file);
        if (!is_array($picture)) {
            return false;
        }
        $picture['MODULE_ID'] = 'iblock';

        return $picture;
    }

    /**
     * @return array<string, int>
     */
    private function sections(int $iblockId): array
    {
        $names = [
            'bank' => 'Новости банка',
            'products' => 'Продукты и сервисы',
            'staff' => 'Сотрудникам',
            'team' => 'Жизнь команды',
            'security' => 'Безопасность',
        ];
        $ids = [];
        $sort = 100;
        foreach ($names as $code => $name) {
            $found = \CIBlockSection::GetList([], [
                'IBLOCK_ID' => $iblockId,
                'CODE' => $code,
                'CHECK_PERMISSIONS' => 'N',
            ], false, ['ID'])->Fetch();
            if (is_array($found)) {
                $ids[$code] = (int) $found['ID'];
                $sort += 100;
                continue;
            }
            $section = new \CIBlockSection();
            $id = $section->Add([
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'NAME' => $name,
                'CODE' => $code,
                'SORT' => $sort,
            ]);
            if (!$id) {
                throw new RuntimeException((string) Loc::getMessage('BELVEB_NEWS_SEED_NOT_ADDED') . ': ' . $code);
            }
            $ids[$code] = (int) $id;
            $sort += 100;
        }

        return $ids;
    }

    private function authorId(): int
    {
        $by = 'ID';
        $order = 'ASC';
        $user = \CUser::GetList($by, $order, ['ACTIVE' => 'Y'], ['FIELDS' => ['ID']])->Fetch();
        if (!is_array($user)) {
            return 0;
        }

        return (int) $user['ID'];
    }

    private function elementId(int $iblockId, string $xmlId): int
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'XML_ID' => $xmlId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (!is_array($found)) {
            return 0;
        }

        return (int) $found['ID'];
    }

    /**
     * @return list<array{xmlId: string, code: string, section: string, name: string, from: DateTime, lead: string, html: string, views: int, recent: int}>
     */
    private function stories(): array
    {
        $lead = 'Найти нужный документ, связаться с коллегой или узнать о событиях компании теперь можно за несколько кликов.';
        $short = '<p>' . $lead . '</p>';

        return [
            $this->story('news-portal', 'obnovlenie-portala', 'security', 'Обновление корпоративного портала: что нового?', '-120 days', $lead, $this->article(), 127, 40),
            $this->story('news-session', 'itogi-sessii', 'bank', 'Итоги стратегической сессии по развитию бренда', '-130 days', $lead, $short, 96, 30),
            $this->story('news-remote', 'udalennaya-rabota', 'staff', 'Изменения в политике удаленной работы', '-3 days', $lead, $short, 84, 22),
            $this->story('news-remote-2', 'udalennaya-rabota-2', 'staff', 'Изменения в политике удаленной работы', '-2 days', $lead, $short, 71, 16),
            $this->story('news-remote-3', 'udalennaya-rabota-3', 'staff', 'Изменения в политике удаленной работы', '-1 days', $lead, $short, 64, 11),
            $this->story('news-today', 'novost-dnya', 'products', 'Изменения в политике удаленной работы', 'today', $lead, $short, 18, 4),
            $this->story('news-month', 'novost-mesyaca', 'team', 'Изменения в политике удаленной работы', '-20 days', $lead, $short, 12, 0),
            $this->story('news-year', 'novost-goda', 'bank', 'Изменения в политике удаленной работы', '-200 days', $lead, $short, 9, 0),
        ];
    }

    /**
     * @return array{xmlId: string, code: string, section: string, name: string, from: DateTime, lead: string, html: string, views: int, recent: int}
     */
    private function story(
        string $xmlId,
        string $code,
        string $section,
        string $name,
        string $when,
        string $lead,
        string $html,
        int $views,
        int $recent
    ): array {
        $from = new \DateTimeImmutable($when === 'today' ? 'today' : $when);
        $from = $from->setTime(10, 0);

        return [
            'xmlId' => $xmlId,
            'code' => $code,
            'section' => $section,
            'name' => $name,
            'from' => DateTime::createFromPhp(\DateTime::createFromImmutable($from)),
            'lead' => $lead,
            'html' => $html,
            'views' => $views,
            'recent' => $recent,
        ];
    }

    private function article(): string
    {
        return '<p>Мы обновили корпоративный портал, чтобы ежедневные задачи занимали меньше времени. Найти нужный документ, связаться с коллегой или узнать о событиях компании теперь можно за несколько кликов. Рассказываем об основных изменениях.</p>'
            . '<h2>Всё важное на главной странице</h2>'
            . '<p>Главная страница стала удобнее: мы пересмотрели расположение блоков и выделили информацию, которая нужна сотрудникам чаще всего. Новости компании, ближайшие мероприятия и быстрые ссылки на рабочие сервисы теперь собраны в одном месте.</p>'
            . '<p>Вы можете настроить часть блоков под себя, чтобы полезные инструменты всегда были под рукой.</p>'
            . '<h2>Более удобная навигация</h2>'
            . '<p>Мы обновили структуру разделов и упростили поиск. Теперь портал помогает быстрее находить:</p>'
            . '<ul><li>документы, шаблоны и внутренние инструкции;</li><li>контакты сотрудников и информацию об отделах;</li><li>корпоративные сервисы и формы заявок;</li><li>новости, объявления и материалы прошедших мероприятий.</li></ul>'
            . '<p>В результатах поиска отображаются подсказки и категории. Это особенно удобно, если вы помните тему документа, но забыли его точное название.</p>';
    }
}
