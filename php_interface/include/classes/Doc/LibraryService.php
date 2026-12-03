<?php

namespace Belveb\Doc;

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\DateTime;

Loc::loadMessages(__FILE__);

/**
 * Personal folders and uploaded files in belveb_doc_folder / belveb_doc_file.
 * A row is visible only to its UF_USER_ID.
 */
final class LibraryService
{
    public const MAX_BYTES = 52428800;

    private const SOURCE_UPLOAD = 'upload';

    private const SOURCE_SITE = 'site';

    /**
     * @var array<string, array{0: string, 1: string}>
     */
    private const BADGES = [
        'pdf' => ['PDF', '#EB4254'],
        'docx' => ['DOC', '#3873FF'],
        'xlsx' => ['XLS', '#46BE87'],
    ];

    /**
     * @return array{folders: list<array{id: int, name: string}>, files: list<array<string, mixed>>, error: string}
     */
    public static function screen(int $userId): array
    {
        $empty = ['folders' => [], 'files' => [], 'error' => ''];
        if ($userId <= 0) {
            $empty['error'] = 'forbidden';

            return $empty;
        }

        try {
            self::forgetUploadFavorites();
            $folders = [];
            $folderRows = FolderTable::getList([
                'filter' => ['=UF_USER_ID' => $userId],
                'select' => ['ID', 'UF_NAME'],
                'order' => ['UF_DATE' => 'DESC', 'ID' => 'DESC'],
            ]);
            while ($row = $folderRows->fetch()) {
                $folders[] = [
                    'id' => (int) $row['ID'],
                    'name' => (string) $row['UF_NAME'],
                ];
            }

            $files = [];
            $ediLinks = [];
            $ediIblockId = self::ediIblockId();
            $fileRows = FileTable::getList([
                'filter' => ['=UF_USER_ID' => $userId],
                'select' => ['ID', 'UF_NAME', 'UF_FOLDER_ID', 'UF_FAVORITE', 'UF_SOURCE', 'UF_FILE_ID', 'UF_SRC_IBLOCK_ID', 'UF_SRC_ELEMENT_ID'],
                'order' => ['UF_DATE' => 'DESC', 'ID' => 'DESC'],
            ]);
            while ($row = $fileRows->fetch()) {
                $view = self::view($row);
                if ($view === null) {
                    continue;
                }
                $index = count($files);
                $files[] = $view;
                if (
                    $ediIblockId > 0
                    && (string) ($row['UF_SOURCE'] ?? '') === self::SOURCE_SITE
                    && (int) ($row['UF_SRC_IBLOCK_ID'] ?? 0) === $ediIblockId
                ) {
                    $fileId = (int) ($row['UF_FILE_ID'] ?? 0);
                    $elementId = (int) ($row['UF_SRC_ELEMENT_ID'] ?? 0);
                    if ($fileId > 0 && $elementId > 0) {
                        $ediLinks[$index] = [$fileId, $elementId];
                    }
                }
            }
            if ($ediLinks !== []) {
                $wanted = [];
                foreach ($ediLinks as [$fileId, $elementId]) {
                    $wanted[$fileId] = $elementId;
                }
                $titles = self::ediMaterialNames($ediIblockId, $wanted);
                foreach ($ediLinks as $index => [$fileId]) {
                    $title = $titles[$fileId] ?? '';
                    if ($title !== '') {
                        $files[$index]['name'] = $title;
                    }
                }
            }
        } catch (\Throwable) {
            $empty['error'] = 'unavailable';

            return $empty;
        }

        return ['folders' => $folders, 'files' => $files, 'error' => ''];
    }

    /**
     * Uploads saved before the star followed UF_FAVORITE were stored as favorites.
     * One pass clears those flags. A later real favorite is left alone.
     */
    private static function forgetUploadFavorites(): void
    {
        $option = 'belveb_doc_upload_favorite_cleared';
        if (Option::get('main', $option, 'N') === 'Y') {
            return;
        }

        Application::getConnection()->queryExecute(
            "UPDATE belveb_doc_file SET UF_FAVORITE = 0 WHERE UF_SOURCE = 'upload' AND UF_FAVORITE <> 0"
        );
        Option::set('main', $option, 'Y');
    }

    /**
     * @return array{id: int, name: string}|array{error: string}
     */
    public static function createFolder(int $userId): array
    {
        if ($userId <= 0) {
            return ['error' => 'forbidden'];
        }

        $name = Loc::getMessage('BELVEB_DOC_FOLDER_NEW');
        if (!is_string($name) || $name === '') {
            return ['error' => 'failed'];
        }

        try {
            $result = FolderTable::add([
                'UF_USER_ID' => $userId,
                'UF_NAME' => $name,
                'UF_SORT' => 100,
                'UF_DATE' => new DateTime(),
            ]);
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }

        if (!$result->isSuccess()) {
            return ['error' => 'failed'];
        }

        return ['id' => (int) $result->getId(), 'name' => $name];
    }

    /**
     * @return array{id: int, name: string}|array{error: string}
     */
    public static function renameFolder(int $userId, int $folderId, string $raw): array
    {
        if ($userId <= 0 || $folderId <= 0) {
            return ['error' => 'forbidden'];
        }

        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $raw) ?? '';
        $name = trim($name);
        if ($name === '') {
            return ['error' => 'blank'];
        }
        if (mb_strlen($name, 'UTF-8') > 255) {
            return ['error' => 'failed'];
        }

        // shortcut: two saves can both pass this scan, add a unique key on user+name only after existing duplicate names are gone
        try {
            $rows = FolderTable::getList([
                'filter' => ['=UF_USER_ID' => $userId],
                'select' => ['ID', 'UF_NAME'],
            ]);
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }

        $owns = false;
        $taken = false;
        $needle = mb_strtolower($name, 'UTF-8');
        while ($row = $rows->fetch()) {
            $rowId = (int) $row['ID'];
            if ($rowId === $folderId) {
                $owns = true;
                continue;
            }
            $other = mb_strtolower(trim((string) ($row['UF_NAME'] ?? '')), 'UTF-8');
            if ($other === $needle) {
                $taken = true;
            }
        }
        if (!$owns) {
            return ['error' => 'missing'];
        }
        if ($taken) {
            return ['error' => 'duplicate'];
        }

        try {
            $updated = FolderTable::update($folderId, ['UF_NAME' => $name]);
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }
        if (!$updated->isSuccess()) {
            return ['error' => 'failed'];
        }

        return ['id' => $folderId, 'name' => $name];
    }

    /**
     * Renames an uploaded file. The stored extension stays, so the badge and download type do not change.
     *
     * @return array{id: int, name: string}|array{error: string}
     */
    public static function renameFile(int $userId, int $fileId, string $raw): array
    {
        if ($userId <= 0 || $fileId <= 0) {
            return ['error' => 'forbidden'];
        }

        try {
            $owned = self::ownedFile($userId, $fileId);
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }
        if ($owned === null) {
            return ['error' => 'missing'];
        }
        if ((string) ($owned['UF_SOURCE'] ?? '') !== self::SOURCE_UPLOAD) {
            return ['error' => 'forbidden'];
        }

        $stored = (string) ($owned['UF_NAME'] ?? '');
        $extension = pathinfo($stored, PATHINFO_EXTENSION);
        $suffix = $extension !== '' ? '.' . $extension : '';
        $stem = preg_replace('/[\x00-\x1F\x7F]/u', '', $raw) ?? '';
        $stem = trim($stem);
        if ($suffix !== '' && str_ends_with(mb_strtolower($stem, 'UTF-8'), mb_strtolower($suffix, 'UTF-8'))) {
            $stem = trim(mb_substr($stem, 0, mb_strlen($stem, 'UTF-8') - mb_strlen($suffix, 'UTF-8'), 'UTF-8'));
        }
        if ($stem === '' || $stem === '.' || $stem === '..') {
            return ['error' => 'blank'];
        }

        $name = $stem . $suffix;
        if (mb_strlen($name, 'UTF-8') > 255) {
            return ['error' => 'failed'];
        }

        $folderId = (int) ($owned['UF_FOLDER_ID'] ?? 0);
        // shortcut: two saves can both pass this scan, add a unique key on user+folder+name only after existing duplicate names are gone
        try {
            $rows = FileTable::getList([
                'filter' => [
                    '=UF_USER_ID' => $userId,
                    '=UF_FOLDER_ID' => $folderId,
                ],
                'select' => ['ID', 'UF_NAME'],
            ]);
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }

        $needle = mb_strtolower($name, 'UTF-8');
        while ($row = $rows->fetch()) {
            if ((int) $row['ID'] === $fileId) {
                continue;
            }
            $other = mb_strtolower(trim((string) ($row['UF_NAME'] ?? '')), 'UTF-8');
            if ($other === $needle) {
                return ['error' => 'duplicate'];
            }
        }

        try {
            $updated = FileTable::update($fileId, ['UF_NAME' => $name]);
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }
        if (!$updated->isSuccess()) {
            return ['error' => 'failed'];
        }

        return ['id' => $fileId, 'name' => $name];
    }

    /**
     * @param array<string, mixed> $file A single entry from the request files
     * @return array<string, mixed>|array{error: string}
     */
    public static function upload(int $userId, int $folderId, array $file): array
    {
        if ($userId <= 0) {
            return ['error' => 'forbidden'];
        }
        if ($folderId < 0) {
            return ['error' => 'invalid'];
        }

        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            return ['error' => 'size'];
        }
        if ($uploadError !== UPLOAD_ERR_OK) {
            return ['error' => 'empty'];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp) || $size <= 0) {
            return ['error' => 'empty'];
        }
        if ($size > self::MAX_BYTES) {
            return ['error' => 'size'];
        }

        $name = self::fileName((string) ($file['name'] ?? ''));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($name === '' || !isset(self::BADGES[$extension])) {
            return ['error' => 'type'];
        }
        if (!self::mimeAllowed($extension, self::mime($tmp))) {
            return ['error' => 'type'];
        }

        try {
            if ($folderId > 0 && !self::ownsFolder($userId, $folderId)) {
                return ['error' => 'missing'];
            }
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }

        $saved = \CFile::SaveFile([
            'name' => $name,
            'size' => $size,
            'tmp_name' => $tmp,
            'type' => self::contentType($extension),
            'MODULE_ID' => 'main',
        ], 'belveb/doc');
        $fileId = (int) $saved;
        if ($fileId <= 0) {
            return ['error' => 'failed'];
        }

        try {
            $added = FileTable::add([
                'UF_USER_ID' => $userId,
                'UF_FOLDER_ID' => $folderId,
                'UF_NAME' => $name,
                'UF_SOURCE' => self::SOURCE_UPLOAD,
                'UF_FILE_ID' => $fileId,
                'UF_FAVORITE' => 0,
                'UF_SORT' => 100,
                'UF_DATE' => new DateTime(),
            ]);
        } catch (\Throwable) {
            \CFile::Delete($fileId);

            return ['error' => 'unavailable'];
        }

        if (!$added->isSuccess()) {
            \CFile::Delete($fileId);

            return ['error' => 'failed'];
        }

        $view = self::view([
            'ID' => (int) $added->getId(),
            'UF_NAME' => $name,
            'UF_FOLDER_ID' => $folderId,
            'UF_FAVORITE' => 0,
            'UF_SOURCE' => self::SOURCE_UPLOAD,
        ]);

        return $view ?? ['error' => 'failed'];
    }

    /**
     * @return 'deleted'|'missing'|'failed'|'unavailable'|'forbidden'
     */
    public static function deleteFile(int $userId, int $id): string
    {
        if ($userId <= 0 || $id <= 0) {
            return 'forbidden';
        }

        try {
            $row = self::ownedFile($userId, $id);
        } catch (\Throwable) {
            return 'unavailable';
        }
        if ($row === null) {
            return 'missing';
        }

        try {
            $deleted = FileTable::delete($id);
        } catch (\Throwable) {
            return 'unavailable';
        }
        if (!$deleted->isSuccess()) {
            return 'failed';
        }

        if ((string) ($row['UF_SOURCE'] ?? '') === self::SOURCE_UPLOAD) {
            $fileId = (int) ($row['UF_FILE_ID'] ?? 0);
            if ($fileId > 0) {
                \CFile::Delete($fileId);
            }
        }

        return 'deleted';
    }

    /**
     * @return 'deleted'|'missing'|'failed'|'unavailable'|'forbidden'
     */
    public static function deleteFolder(int $userId, int $folderId): string
    {
        if ($userId <= 0 || $folderId <= 0) {
            return 'forbidden';
        }

        $connection = Application::getConnection();
        $connection->startTransaction();
        $files = [];
        try {
            if (!self::ownsFolder($userId, $folderId)) {
                $connection->rollbackTransaction();

                return 'missing';
            }
            $rows = FileTable::getList([
                'filter' => [
                    '=UF_USER_ID' => $userId,
                    '=UF_FOLDER_ID' => $folderId,
                ],
                'select' => ['ID', 'UF_SOURCE', 'UF_FILE_ID'],
            ]);
            while ($row = $rows->fetch()) {
                $files[] = $row;
            }
            foreach ($files as $row) {
                $deleted = FileTable::delete((int) $row['ID']);
                if (!$deleted->isSuccess()) {
                    $connection->rollbackTransaction();

                    return 'failed';
                }
            }
            $deleted = FolderTable::delete($folderId);
            if (!$deleted->isSuccess()) {
                $connection->rollbackTransaction();

                return 'failed';
            }
            $connection->commitTransaction();
        } catch (\Throwable) {
            try {
                $connection->rollbackTransaction();
            } catch (\Throwable) {
                // The connection is already dead, and the rows were not committed.
            }

            return 'unavailable';
        }

        // Disk files follow the commit, so a rollback does not keep rows for missing files.
        foreach ($files as $row) {
            if ((string) ($row['UF_SOURCE'] ?? '') !== self::SOURCE_UPLOAD) {
                continue;
            }
            $fileId = (int) ($row['UF_FILE_ID'] ?? 0);
            if ($fileId > 0) {
                \CFile::Delete($fileId);
            }
        }

        return 'deleted';
    }

    /**
     * @return array{path: string, name: string, type: string}|null
     */
    public static function download(int $userId, int $id): ?array
    {
        if ($userId <= 0 || $id <= 0) {
            return null;
        }

        try {
            $row = self::ownedFile($userId, $id);
        } catch (\Throwable) {
            return null;
        }
        if ($row === null) {
            return null;
        }

        $info = \CFile::GetFileArray((int) ($row['UF_FILE_ID'] ?? 0));
        if (!is_array($info)) {
            return null;
        }

        $src = (string) ($info['SRC'] ?? '');
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($root === false || $src === '' || str_contains($src, '..')) {
            return null;
        }

        $full = realpath($root . $src);
        $upload = realpath($root . '/upload');
        if ($full === false || $upload === false || !is_file($full) || !str_starts_with($full, $upload . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $name = (string) ($row['UF_NAME'] ?? '');
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return [
            'path' => $full,
            'name' => $name !== '' ? $name : 'file',
            'type' => self::contentType($extension),
        ];
    }

    private static function ediIblockId(): int
    {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return 0;
        }

        $iblock = \Bitrix\Iblock\IblockTable::getList([
            'filter' => [
                '=CODE' => \Belveb\EdiIblockInstaller::IBLOCK_CODE,
                '=IBLOCK_TYPE_ID' => \Belveb\EdiIblockInstaller::TYPE_ID,
                '=ACTIVE' => 'Y',
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($iblock) ? (int) $iblock['ID'] : 0;
    }

    /**
     * The title shown on the EDI material card: the property description, or the file name without its extension.
     *
     * @param array<int, int> $fileToElement
     * @return array<int, string>
     */
    private static function ediMaterialNames(int $iblockId, array $fileToElement): array
    {
        $elements = [];
        foreach ($fileToElement as $fileId => $elementId) {
            $fileId = (int) $fileId;
            $elementId = (int) $elementId;
            if ($fileId > 0 && $elementId > 0) {
                $elements[$elementId] = $elementId;
            }
        }

        $names = [];
        foreach ($elements as $elementId) {
            $rows = \CIBlockElement::GetProperty($iblockId, $elementId, ['sort' => 'asc'], ['CODE' => 'DOCUMENTS']);
            while (is_object($rows) && ($row = $rows->Fetch())) {
                $fileId = (int) ($row['VALUE'] ?? 0);
                if ($fileId <= 0 || !isset($fileToElement[$fileId])) {
                    continue;
                }
                $description = trim((string) ($row['DESCRIPTION'] ?? ''));
                if ($description !== '') {
                    $names[$fileId] = mb_substr($description, 0, 200);
                    continue;
                }
                $info = \CFile::GetFileArray($fileId);
                $original = is_array($info) ? (string) ($info['ORIGINAL_NAME'] ?? $info['FILE_NAME'] ?? '') : '';
                $title = pathinfo($original, PATHINFO_FILENAME);
                if ($title !== '') {
                    $names[$fileId] = mb_substr($title, 0, 200);
                }
            }
        }

        return $names;
    }

    /**
     * Favorite a department file for this user. The iblock binary stays where it is.
     *
     * @return array{favorite: bool}|array{error: string}
     */
    public static function pinSite(int $userId, int $fileId, int $iblockId, int $elementId, bool $on): array
    {
        if ($userId <= 0 || $fileId <= 0 || $iblockId <= 0 || $elementId <= 0) {
            return ['error' => 'forbidden'];
        }

        try {
            $row = FileTable::getList([
                'filter' => [
                    '=UF_USER_ID' => $userId,
                    '=UF_FILE_ID' => $fileId,
                    '=UF_SOURCE' => self::SOURCE_SITE,
                    '=UF_SRC_ELEMENT_ID' => $elementId,
                ],
                'select' => ['ID', 'UF_FAVORITE'],
                'limit' => 1,
            ])->fetch();
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }

        $flag = $on ? 1 : 0;
        if (is_array($row)) {
            if ((int) ($row['UF_FAVORITE'] ?? 0) === $flag) {
                return ['favorite' => $on];
            }
            try {
                $updated = FileTable::update((int) $row['ID'], ['UF_FAVORITE' => $flag]);
            } catch (\Throwable) {
                return ['error' => 'unavailable'];
            }
            if (!$updated->isSuccess()) {
                return ['error' => 'failed'];
            }

            return ['favorite' => $on];
        }
        if (!$on) {
            return ['favorite' => false];
        }

        $info = \CFile::GetFileArray($fileId);
        if (!is_array($info)) {
            return ['error' => 'missing'];
        }
        $name = trim((string) ($info['ORIGINAL_NAME'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($info['FILE_NAME'] ?? ''));
        }
        if ($name === '') {
            return ['error' => 'missing'];
        }
        if (mb_strlen($name) > 255) {
            $name = mb_substr($name, 0, 255);
        }

        try {
            $added = FileTable::add([
                'UF_USER_ID' => $userId,
                'UF_FOLDER_ID' => 0,
                'UF_NAME' => $name,
                'UF_SOURCE' => self::SOURCE_SITE,
                'UF_FILE_ID' => $fileId,
                'UF_SRC_IBLOCK_ID' => $iblockId,
                'UF_SRC_ELEMENT_ID' => $elementId,
                'UF_FAVORITE' => 1,
                'UF_SORT' => 100,
                'UF_DATE' => new DateTime(),
            ]);
        } catch (\Throwable) {
            return ['error' => 'unavailable'];
        }
        if (!$added->isSuccess()) {
            return ['error' => 'failed'];
        }

        return ['favorite' => true];
    }

    /**
     * @param list<int> $fileIds
     * @return array<int, true>
     */
    public static function siteFavoriteIds(int $userId, array $fileIds): array
    {
        $ids = [];
        foreach ($fileIds as $fileId) {
            $fileId = (int) $fileId;
            if ($fileId > 0) {
                $ids[$fileId] = $fileId;
            }
        }
        if ($userId <= 0 || $ids === []) {
            return [];
        }

        try {
            $rows = FileTable::getList([
                'filter' => [
                    '=UF_USER_ID' => $userId,
                    '=UF_SOURCE' => self::SOURCE_SITE,
                    '=UF_FAVORITE' => 1,
                    '@UF_FILE_ID' => array_values($ids),
                ],
                'select' => ['UF_FILE_ID'],
            ]);
        } catch (\Throwable) {
            return [];
        }

        $found = [];
        while ($row = $rows->fetch()) {
            $fileId = (int) ($row['UF_FILE_ID'] ?? 0);
            if ($fileId > 0) {
                $found[$fileId] = true;
            }
        }

        return $found;
    }

    public static function userId(): int
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return 0;
        }

        return (int) $USER->GetID();
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: int, name: string, ext: string, label: string, color: string, folderId: int, favorite: bool, source: string}|null
     */
    private static function view(array $row): ?array
    {
        $id = (int) ($row['ID'] ?? 0);
        $name = trim((string) ($row['UF_NAME'] ?? ''));
        if ($id <= 0 || $name === '') {
            return null;
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $badge = self::BADGES[$extension] ?? [strtoupper(substr($extension, 0, 4)), '#9799B1'];

        return [
            'id' => $id,
            'name' => $name,
            'ext' => $extension,
            'label' => $badge[0],
            'color' => $badge[1],
            'folderId' => (int) ($row['UF_FOLDER_ID'] ?? 0),
            'favorite' => (int) ($row['UF_FAVORITE'] ?? 0) === 1,
            'source' => (string) ($row['UF_SOURCE'] ?? ''),
        ];
    }

    private static function fileName(string $raw): string
    {
        $base = basename(str_replace('\\', '/', $raw));
        $base = preg_replace('/[\x00-\x1F\x7F]/', '', $base) ?? '';
        $base = trim($base);
        if ($base === '' || $base === '.' || $base === '..') {
            return '';
        }
        if (mb_strlen($base) <= 255) {
            return $base;
        }

        $extension = pathinfo($base, PATHINFO_EXTENSION);
        $suffix = $extension !== '' ? '.' . $extension : '';
        $room = 255 - mb_strlen($suffix);
        if ($room < 1) {
            return '';
        }
        $stem = mb_substr(pathinfo($base, PATHINFO_FILENAME), 0, $room);

        return $stem . $suffix;
    }

    private static function mime(string $path): string
    {
        if (!function_exists('finfo_open')) {
            return '';
        }

        $info = finfo_open(FILEINFO_MIME_TYPE);
        if ($info === false) {
            return '';
        }

        $mime = finfo_file($info, $path);
        finfo_close($info);

        return is_string($mime) ? strtolower($mime) : '';
    }

    private static function mimeAllowed(string $extension, string $mime): bool
    {
        if ($extension === 'pdf') {
            return $mime === 'application/pdf';
        }

        if ($mime === '') {
            return true;
        }

        return !str_starts_with($mime, 'image/')
            && $mime !== 'text/html'
            && !str_contains($mime, 'php');
    }

    private static function contentType(string $extension): string
    {
        return match ($extension) {
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => 'application/octet-stream',
        };
    }

    /**
     * @throws \Throwable
     */
    private static function ownsFolder(int $userId, int $folderId): bool
    {
        $row = FolderTable::getList([
            'filter' => ['=ID' => $folderId, '=UF_USER_ID' => $userId],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row);
    }

    /**
     * @return array<string, mixed>|null
     * @throws \Throwable
     */
    private static function ownedFile(int $userId, int $id): ?array
    {
        $row = FileTable::getList([
            'filter' => ['=ID' => $id, '=UF_USER_ID' => $userId],
            'select' => ['ID', 'UF_NAME', 'UF_SOURCE', 'UF_FILE_ID', 'UF_FOLDER_ID'],
            'limit' => 1,
        ])->fetch();

        return is_array($row) ? $row : null;
    }
}
