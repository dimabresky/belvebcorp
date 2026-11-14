<?php

namespace Belveb\Booking;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Bookings report as an .xlsx file (phpoffice/phpspreadsheet from local/vendor).
 */
final class ReportXlsx
{
    public const MAX_ROWS = 1000;

    public const MAX_CELL_LENGTH = 1000;

    /**
     * Builds the workbook and returns its binary content. The temporary file is always removed.
     *
     * @param list<string> $header
     * @param list<list<string>> $rows
     * @throws RuntimeException when the library or a temporary file is unavailable
     */
    public static function render(array $header, array $rows): string
    {
        $autoload = dirname(__DIR__, 4) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('Composer dependencies are not installed');
        }
        require_once $autoload;

        $sheet = new Spreadsheet();
        $active = $sheet->getActiveSheet();
        $lines = array_merge([$header], array_slice($rows, 0, self::MAX_ROWS));
        foreach ($lines as $y => $line) {
            foreach (array_values($line) as $x => $value) {
                // Explicit strings: a value like "=1+1" must never become a formula.
                $active->setCellValueExplicit([$x + 1, $y + 1], self::cell($value), DataType::TYPE_STRING);
            }
        }

        $last = count($header);
        for ($x = 1; $x <= $last; $x++) {
            $active->getColumnDimensionByColumn($x)->setAutoSize(true);
        }
        $active->getStyle([1, 1, $last, 1])->getFont()->setBold(true);
        $active->getStyle([1, 1, $last, count($lines)])->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $active->freezePane('A2');

        $path = tempnam(sys_get_temp_dir(), 'booking_');
        if ($path === false) {
            throw new RuntimeException('Cannot create a temporary file');
        }

        try {
            (new Xlsx($sheet))->save($path);
            $content = file_get_contents($path);
        } finally {
            unlink($path);
        }
        if ($content === false) {
            throw new RuntimeException('Cannot read the generated file');
        }

        return $content;
    }

    private static function cell(mixed $value): string
    {
        return mb_substr(is_scalar($value) ? (string) $value : '', 0, self::MAX_CELL_LENGTH);
    }
}
