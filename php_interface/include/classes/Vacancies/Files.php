<?php

namespace Belveb\Vacancies;

/**
 * Resume storage and the checks for vacancy documents.
 */
final class Files
{
    public const MODULE_ID = 'belveb.vacancies';

    public const RESUME_SUBDIR = 'belveb_vacancy_resume';

    /** @var list<string> */
    public const RESUME_EXT = ['pdf', 'doc', 'docx'];

    /** @var list<string> */
    public const DOCUMENT_EXT = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

    public const MAX_BYTES = 10485760;

    public const DOCUMENTS_MAX = 10;

    private const PDF = '%PDF';

    private const OLE = "\xD0\xCF\x11\xE0";

    private const ZIP = "PK\x03\x04";

    /**
     * @param array<string, mixed> $file
     */
    public static function checkResume(array $file): void
    {
        self::check($file, self::RESUME_EXT);
    }

    /**
     * @param array<string, mixed> $file
     */
    public static function checkDocument(array $file): void
    {
        self::check($file, self::DOCUMENT_EXT);
    }

    /**
     * @param array<string, mixed> $file
     */
    public static function saveResume(array $file): int
    {
        self::checkResume($file);
        $prepared = $file;
        $prepared['MODULE_ID'] = self::MODULE_ID;
        $id = (int) \CFile::SaveFile($prepared, self::RESUME_SUBDIR);
        if ($id < 1) {
            throw new VacanciesException('file_upload');
        }

        return $id;
    }

    public static function delete(?int $id): void
    {
        if ($id === null || $id < 1) {
            return;
        }
        \CFile::Delete($id);
    }

    /**
     * @return array{id: int, name: string, ext: string, size: int, sizeText: string, src: string}|null
     */
    public static function describe(int $id, string $title = ''): ?array
    {
        if ($id < 1) {
            return null;
        }
        $row = \CFile::GetFileArray($id);
        if (!is_array($row)) {
            return null;
        }
        $name = trim($title);
        if ($name === '') {
            $name = trim((string) ($row['ORIGINAL_NAME'] ?? ''));
        }
        if ($name === '') {
            $name = trim((string) ($row['FILE_NAME'] ?? ''));
        }
        $size = (int) ($row['FILE_SIZE'] ?? 0);
        $src = $row['SRC'] ?? \CFile::GetPath($id);

        return [
            'id' => $id,
            'name' => $name,
            'ext' => strtolower(pathinfo($name, PATHINFO_EXTENSION)),
            'size' => $size,
            'sizeText' => (string) \CFile::FormatSize($size),
            'src' => is_string($src) ? $src : '',
        ];
    }

    /**
     * @param array<string, mixed> $file
     * @param list<string> $extensions
     */
    private static function check(array $file, array $extensions): void
    {
        $error = $file['error'] ?? UPLOAD_ERR_OK;
        if ((int) $error !== UPLOAD_ERR_OK) {
            throw new VacanciesException('file_upload');
        }

        $name = basename(str_replace('\\', '/', (string) ($file['name'] ?? '')));
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($name === '' || $tmp === '' || !is_file($tmp)) {
            throw new VacanciesException('file_required');
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($extension, $extensions, true) || !self::signatureMatches($extension, $tmp)) {
            throw new VacanciesException('file_type');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size < 1) {
            $size = (int) filesize($tmp);
        }
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new VacanciesException('file_size');
        }
    }

    private static function signatureMatches(string $extension, string $path): bool
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new VacanciesException('file_upload');
        }
        $bytes = fread($handle, 8);
        fclose($handle);
        if (!is_string($bytes) || $bytes === '') {
            return false;
        }
        if ($extension === 'pdf') {
            return str_starts_with($bytes, self::PDF);
        }
        if ($extension === 'doc' || $extension === 'xls') {
            return str_starts_with($bytes, self::OLE);
        }
        if ($extension === 'docx' || $extension === 'xlsx') {
            return str_starts_with($bytes, self::ZIP);
        }

        return false;
    }
}
