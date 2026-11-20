<?php

namespace Belveb\Canteen;

use RuntimeException;
use ZipArchive;

/**
 * Reads and writes the canteen workbook. Cells are plain text, never formulas.
 */
final class Workbook
{
    /**
     * @param array<string, list<list<string>>> $sheets
     */
    public static function save(string $path, array $sheets): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot write the workbook');
        }

        $names = array_keys($sheets);
        $zip->addFromString('[Content_Types].xml', self::contentTypes(count($names)));
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook($names));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels(count($names)));
        $zip->addFromString('xl/styles.xml', self::styles());
        foreach (array_values($sheets) as $index => $rows) {
            $zip->addFromString('xl/worksheets/sheet' . ($index + 1) . '.xml', self::sheet($rows));
        }
        $zip->close();
    }

    /**
     * @return array<string, list<list<string>>>
     */
    public static function read(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The file is not an Excel workbook');
        }

        try {
            $shared = self::sharedStrings($zip);
            $workbook = self::xml($zip, 'xl/workbook.xml');
            $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
            $targets = [];
            foreach ($rels->Relationship as $relation) {
                $id = (string) $relation['Id'];
                $target = ltrim((string) $relation['Target'], '/');
                if ($id === '' || str_contains($target, '..')) {
                    continue;
                }
                if (!str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . $target;
                }
                $targets[$id] = $target;
            }

            $sheets = [];
            foreach ($workbook->sheets->sheet as $sheet) {
                $name = (string) $sheet['name'];
                $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                if ($name === '' || !isset($targets[$id])) {
                    continue;
                }
                $sheets[$name] = self::rows(self::xml($zip, $targets[$id]), $shared);
            }
        } finally {
            $zip->close();
        }

        return $sheets;
    }

    /**
     * @param list<list<string>> $rows
     */
    private static function sheet(array $rows): string
    {
        $body = '';
        foreach ($rows as $y => $row) {
            $cells = '';
            foreach (array_values($row) as $x => $value) {
                $ref = self::column($x) . ($y + 1);
                $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . $text . '</t></is></c>';
            }
            $body .= '<row r="' . ($y + 1) . '">' . $cells . '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . $body
            . '</sheetData></worksheet>';
    }

    /**
     * @param list<string> $shared
     * @return list<list<string>>
     */
    private static function rows(\SimpleXMLElement $sheet, array $shared): array
    {
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $line = [];
            $cursor = 0;
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $index = self::columnIndex($ref);
                while ($cursor < $index) {
                    $line[] = '';
                    $cursor++;
                }
                $line[] = self::value($cell, $shared);
                $cursor++;
            }
            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * @param list<string> $shared
     */
    private static function value(\SimpleXMLElement $cell, array $shared): string
    {
        $formula = trim((string) $cell->f);
        if ($formula !== '') {
            return str_starts_with($formula, '=') ? $formula : '=' . $formula;
        }
        $type = (string) $cell['t'];
        if ($type === 'inlineStr') {
            return trim((string) $cell->is->t);
        }
        if ($type === 's') {
            $index = (int) $cell->v;

            return $shared[$index] ?? '';
        }
        if ($type === '' || $type === 'n' || $type === 'str' || $type === 'b') {
            return trim((string) $cell->v);
        }

        return '';
    }

    /**
     * @return list<string>
     */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $tree = simplexml_load_string($xml);
        if (!$tree instanceof \SimpleXMLElement) {
            return [];
        }
        $strings = [];
        foreach ($tree->si as $item) {
            if (isset($item->t)) {
                $strings[] = trim((string) $item->t);
                continue;
            }
            $text = '';
            foreach ($item->r as $run) {
                $text .= (string) $run->t;
            }
            $strings[] = trim($text);
        }

        return $strings;
    }

    private static function xml(ZipArchive $zip, string $name): \SimpleXMLElement
    {
        $xml = $zip->getFromName($name);
        if ($xml === false) {
            throw new RuntimeException('The workbook is incomplete');
        }
        $tree = simplexml_load_string($xml);
        if (!$tree instanceof \SimpleXMLElement) {
            throw new RuntimeException('The workbook is incomplete');
        }

        return $tree;
    }

    private static function column(int $index): string
    {
        $name = '';
        $index++;
        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26);
        }

        return $name;
    }

    private static function columnIndex(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/', $ref, $match)) {
            return 0;
        }
        $index = 0;
        foreach (str_split($match[1]) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private static function contentTypes(int $sheets): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheets; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    /**
     * @param list<string> $names
     */
    private static function workbook(array $names): string
    {
        $sheets = '';
        foreach ($names as $index => $name) {
            $sheets .= '<sheet name="' . htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" sheetId="' . ($index + 1) . '" r:id="rId' . ($index + 1) . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheets . '</sheets></workbook>';
    }

    private static function workbookRels(int $sheets): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheets; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($sheets + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="1"><xf/></cellXfs>'
            . '</styleSheet>';
    }
}
