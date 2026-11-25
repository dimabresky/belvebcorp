<?php

namespace Belveb;

use Belveb\Awards\Categories;
use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Adds the four award categories. An element that already has the XML_ID is left as the admin saved it.
 */
final class AwardCategoriesSeeder
{
    /** @var list<string> */
    private array $warnings = [];

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * @return array{created: int, skipped: int, warnings: list<string>, message: string}
     */
    public function seed(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $iblockId = Categories::iblockId();
        if ($iblockId === null) {
            throw new RuntimeException($this->phrase('BELVEB_AWARDS_SEED_NO_IBLOCK'));
        }

        $created = 0;
        $skipped = 0;
        foreach ($this->cards() as $card) {
            if ($this->elementId($iblockId, $card['xmlId']) > 0) {
                $skipped++;
                continue;
            }

            $fields = [
                'IBLOCK_ID' => $iblockId,
                'NAME' => $card['name'],
                'CODE' => $card['code'],
                'XML_ID' => $card['xmlId'],
                'ACTIVE' => 'Y',
                'SORT' => $card['sort'],
                'PREVIEW_TEXT' => '',
                'PREVIEW_TEXT_TYPE' => 'text',
                'DETAIL_TEXT' => $card['detail'],
                'DETAIL_TEXT_TYPE' => 'text',
                'PROPERTY_VALUES' => [
                    'LABEL_TITLE' => $card['label'],
                    'BANNER_TITLE' => $card['title'],
                    'BANNER_TIZER' => $card['tizer'],
                ],
            ];
            $banner = $this->file($card['code'] . '-banner.png');
            if ($banner !== null) {
                $fields['PROPERTY_VALUES']['BANNER_IMG'] = $banner;
            }
            $cardBg = $this->file($card['code'] . '-card.png');
            if ($cardBg !== null) {
                $fields['PROPERTY_VALUES']['CARD_IMG'] = $cardBg;
            }
            $badge = $this->file('badge-' . $card['code'] . '.svg');
            if ($badge !== null) {
                $fields['PROPERTY_VALUES']['LABEL_IMG'] = $badge;
            }

            $element = new \CIBlockElement();
            $id = $element->Add($fields);
            if (!$id) {
                throw new RuntimeException(
                    $this->phrase('BELVEB_AWARDS_SEED_NOT_ADDED') . ': ' . $card['xmlId'] . '. ' . $element->LAST_ERROR
                );
            }
            $created++;
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'warnings' => $this->warnings,
            'message' => $this->phrase('BELVEB_AWARDS_SEED_DONE'),
        ];
    }

    /**
     * @return list<array{code: string, xmlId: string, sort: int, name: string, label: string, title: string, tizer: string, detail: string}>
     */
    private function cards(): array
    {
        $cards = [];
        foreach (
            [
                'honor_board' => 100,
                'honor_diploma' => 200,
                'gratitude' => 300,
                'best_project' => 400,
            ] as $code => $sort
        ) {
            $key = 'BELVEB_AWARDS_SEED_' . strtoupper($code);
            $cards[] = [
                'code' => $code,
                'xmlId' => 'award-' . $code,
                'sort' => $sort,
                'name' => $this->phrase($key . '_NAME'),
                'label' => $this->phrase($key . '_LABEL_TITLE'),
                'title' => $this->phrase($key . '_BANNER_TITLE'),
                'tizer' => $this->phrase($key . '_BANNER_TIZER'),
                'detail' => $this->phrase($key . '_DETAIL_TEXT'),
            ];
        }

        return $cards;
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

    /**
     * @return array<string, mixed>|null
     */
    private function file(string $name): ?array
    {
        $path = Application::getDocumentRoot() . '/local/templates/belvebcorp/images/awards/' . $name;
        if (!is_file($path)) {
            $this->warnings[] = $this->phrase('BELVEB_AWARDS_SEED_NO_FILE', ['#FILE#' => $name]);

            return null;
        }

        $file = \CFile::MakeFileArray($path);
        if (!is_array($file) || (string) ($file['tmp_name'] ?? '') === '') {
            $this->warnings[] = $this->phrase('BELVEB_AWARDS_SEED_NO_FILE', ['#FILE#' => $name]);

            return null;
        }
        $file['MODULE_ID'] = 'iblock';

        return $file;
    }

    /**
     * @param array<string, string> $replace
     */
    private function phrase(string $code, array $replace = []): string
    {
        $message = Loc::getMessage($code, $replace);
        if (!is_string($message) || $message === '') {
            throw new RuntimeException('Missing phrase ' . $code);
        }

        return $message;
    }
}
