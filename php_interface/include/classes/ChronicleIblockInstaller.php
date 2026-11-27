<?php

namespace Belveb;

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use RuntimeException;

/**
 * Creates the bank chronicle iblock inside the About section. A second run adds only missing fields.
 */
final class ChronicleIblockInstaller
{
    public const TYPE_ID = 'belveb_about';

    public const IBLOCK_CODE = 'chronicle';

    public const ELEMENT_XML_ID = 'chronicle-document';

    private const API_CODE = 'Chronicle';

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    public static function id(): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => self::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }

    /**
     * @return array{id: int, created: bool, message: string}
     */
    public function install(): array
    {
        if (!Loader::includeModule('iblock')) {
            throw new RuntimeException('Module iblock is required');
        }

        $found = $this->findIblock();
        $created = false;
        if ($found === null) {
            $id = $this->createIblock();
            $created = true;
        } else {
            $id = $found;
        }

        $this->ensureProperty($id);
        $elementId = $this->ensureElement($id);
        $this->ensureSample($id, $elementId);

        return [
            'id' => $id,
            'created' => $created,
            'message' => $this->phrase($created ? 'BELVEB_CHRONICLE_CREATED' : 'BELVEB_CHRONICLE_EXISTS'),
        ];
    }

    private function findIblock(): ?int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => self::TYPE_ID,
            'CODE' => self::IBLOCK_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            return null;
        }

        return (int) $found['ID'];
    }

    private function createIblock(): int
    {
        $iblock = new \CIBlock();
        $sites = $this->sites();
        $id = $iblock->Add([
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase('BELVEB_CHRONICLE_IBLOCK_NAME'),
            'CODE' => self::IBLOCK_CODE,
            'API_CODE' => self::API_CODE,
            'XML_ID' => self::IBLOCK_CODE,
            'IBLOCK_TYPE_ID' => self::TYPE_ID,
            'LID' => $sites,
            'SITE_ID' => $sites,
            'SORT' => 500,
            'GROUP_ID' => ['2' => 'R', '1' => 'X'],
            'RIGHTS_MODE' => 'S',
            'VERSION' => 2,
            'INDEX_ELEMENT' => 'N',
            'INDEX_SECTION' => 'N',
            'WORKFLOW' => 'N',
            'BIZPROC' => 'N',
            'LIST_MODE' => \Bitrix\Iblock\IblockTable::LIST_MODE_COMBINED,
            'LIST_PAGE_URL' => '#SITE_DIR#about/chronicle/',
            'DETAIL_PAGE_URL' => '',
            'SECTION_PAGE_URL' => '',
        ]);
        if (!$id) {
            throw new RuntimeException('Iblock was not created. ' . $this->lastError($iblock->LAST_ERROR));
        }

        return (int) $id;
    }

    private function ensureProperty(int $iblockId): void
    {
        $found = \CIBlockProperty::GetList([], [
            'IBLOCK_ID' => $iblockId,
            'CODE' => 'DOCUMENT',
        ])->Fetch();
        if (is_array($found)) {
            return;
        }

        $property = new \CIBlockProperty();
        $id = $property->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => $this->phrase('BELVEB_CHRONICLE_PROP_DOCUMENT'),
            'CODE' => 'DOCUMENT',
            'HINT' => $this->phrase('BELVEB_CHRONICLE_PROP_DOCUMENT_HINT'),
            'PROPERTY_TYPE' => 'F',
            'FILE_TYPE' => 'pdf',
            'IS_REQUIRED' => 'N',
            'MULTIPLE' => 'N',
            'FILTRABLE' => 'N',
            'SORT' => 100,
        ]);
        if (!$id) {
            throw new RuntimeException('DOCUMENT was not created. ' . $property->LAST_ERROR);
        }
    }

    private function ensureElement(int $iblockId): int
    {
        $found = \CIBlockElement::GetList([], [
            'IBLOCK_ID' => $iblockId,
            '=XML_ID' => self::ELEMENT_XML_ID,
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['nTopCount' => 1], ['ID'])->Fetch();
        if (is_array($found)) {
            return (int) $found['ID'];
        }

        $element = new \CIBlockElement();
        $id = $element->Add([
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'NAME' => $this->phrase('BELVEB_CHRONICLE_ELEMENT_NAME'),
            'CODE' => 'chronicle',
            'XML_ID' => self::ELEMENT_XML_ID,
            'SORT' => 100,
        ]);
        if (!$id) {
            throw new RuntimeException('Chronicle element was not created. ' . $element->LAST_ERROR);
        }

        return (int) $id;
    }

    private function ensureSample(int $iblockId, int $elementId): void
    {
        $path = $this->samplePath();
        $this->writeSample($path);
        $property = \CIBlockElement::GetProperty($iblockId, $elementId, ['sort' => 'asc'], ['CODE' => 'DOCUMENT'])->Fetch();
        if (is_array($property) && (int) ($property['VALUE'] ?? 0) > 0) {
            return;
        }
        $file = \CFile::MakeFileArray($path);
        if (!is_array($file) || ($file['tmp_name'] ?? '') === '') {
            throw new RuntimeException('Chronicle sample was not read');
        }
        $file['MODULE_ID'] = 'iblock';
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, ['DOCUMENT' => $file]);
    }

    private function samplePath(): string
    {
        $root = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($root === '') {
            throw new RuntimeException('Document root is empty');
        }

        return $root . '/about/chronicle/letopis.pdf';
    }

    private function writeSample(string $path): void
    {
        if (is_file($path)) {
            return;
        }
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Chronicle directory was not created');
        }
        if (file_put_contents($path, $this->samplePdf()) === false) {
            throw new RuntimeException('Chronicle sample was not written');
        }
    }

    private function samplePdf(): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R 4 0 R 5 0 R] /Count 3 >>',
            9 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        foreach ([1 => 6, 2 => 7, 3 => 8] as $page => $contentId) {
            $text = 'Letopis banka. Stranica ' . $page;
            $stream = 'BT /F1 24 Tf 72 760 Td (' . $text . ') Tj ET';
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
            $objects[$page + 2] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents ' . $contentId . ' 0 R /Resources << /Font << /F1 9 0 R >> >> >>';
        }
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 10\n0000000000 65535 f \n";
        for ($id = 1; $id <= 9; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size 10 /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";

        return $pdf;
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
            throw new RuntimeException($this->phrase('BELVEB_CHRONICLE_NO_SITE'));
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

    private function lastError(string $error): string
    {
        global $APPLICATION;
        $exception = is_object($APPLICATION) ? $APPLICATION->GetException() : null;
        $extra = is_object($exception) ? $exception->GetString() : '';

        return trim($error . ' ' . $extra);
    }
}
