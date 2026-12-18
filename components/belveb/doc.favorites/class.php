<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Doc\LibraryService;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\Response\File;
use Bitrix\Main\Engine\UrlManager;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class DocFavoritesComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        $default = [
            'prefilters' => [
                new ActionFilter\Authentication(),
                new ActionFilter\HttpMethod([
                    ActionFilter\HttpMethod::METHOD_GET,
                    ActionFilter\HttpMethod::METHOD_POST,
                ]),
                new ActionFilter\Csrf(),
            ],
        ];
        $actions = [];
        foreach ([
            'addFolder', 'renameFolder', 'renameFile', 'upload', 'delete', 'deleteFolder', 'download',
        ] as $name) {
            $actions[$name] = $default;
        }

        return $actions;
    }

    /**
     * @return list<Error>
     */
    public function getErrors(): array
    {
        return $this->errors->toArray();
    }

    public function getErrorByCode($code): ?Error
    {
        return $this->errors->getErrorByCode($code);
    }

    /**
     * @return list<string>
     */
    protected function listKeysSignedParameters(): array
    {
        return [];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    public function addFolderAction(): ?array
    {
        $result = LibraryService::createFolder(LibraryService::userId());
        if (isset($result['error'])) {
            $this->fail((string) $result['error']);

            return null;
        }

        return $result;
    }

    /**
     * @return array{id: int, name: string}|null
     */
    public function renameFolderAction(): ?array
    {
        $id = $this->recordId();
        $raw = $this->request['name'] ?? null;
        if ($id === null || !is_string($raw)) {
            $this->fail('invalid');

            return null;
        }

        $result = LibraryService::renameFolder(LibraryService::userId(), $id, $raw);
        if (isset($result['error'])) {
            $this->fail((string) $result['error']);

            return null;
        }

        return $result;
    }

    /**
     * @return array{id: int, name: string}|null
     */
    public function renameFileAction(): ?array
    {
        $id = $this->recordId();
        $raw = $this->request['name'] ?? null;
        if ($id === null || !is_string($raw)) {
            $this->fail('invalid');

            return null;
        }

        $result = LibraryService::renameFile(LibraryService::userId(), $id, $raw);
        if (isset($result['error'])) {
            $this->fail((string) $result['error']);

            return null;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function uploadAction(): ?array
    {
        $folderId = $this->folderId();
        if ($folderId === null) {
            $this->fail('invalid');

            return null;
        }

        $file = $this->request->getFile('file');
        if (!is_array($file)) {
            $this->fail('empty');

            return null;
        }

        $result = LibraryService::upload(LibraryService::userId(), $folderId, $file);
        if (isset($result['error'])) {
            $this->fail((string) $result['error']);

            return null;
        }

        return $result;
    }

    /**
     * @return array{id: int}|null
     */
    public function deleteAction(): ?array
    {
        $id = $this->recordId();
        if ($id === null) {
            $this->fail('file');

            return null;
        }

        $result = LibraryService::deleteFile(LibraryService::userId(), $id);
        if ($result !== 'deleted') {
            $this->fail($result === 'missing' ? 'file' : $result);

            return null;
        }

        return ['id' => $id];
    }

    /**
     * @return array{id: int}|null
     */
    public function deleteFolderAction(): ?array
    {
        $id = $this->recordId();
        if ($id === null) {
            $this->fail('missing');

            return null;
        }

        $result = LibraryService::deleteFolder(LibraryService::userId(), $id);
        if ($result !== 'deleted') {
            $this->fail($result);

            return null;
        }

        return ['id' => $id];
    }

    public function downloadAction(): ?File
    {
        $id = $this->recordId();
        if ($id === null) {
            $this->fail('file');

            return null;
        }

        $file = LibraryService::download(LibraryService::userId(), $id);
        if ($file === null) {
            $this->fail('file');

            return null;
        }

        $response = new File($file['path'], $file['name'], $file['type']);
        $response->addHeader('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $screen = LibraryService::screen((int) $USER->GetID());
        $folder = 0;
        $raw = $this->request['folder'] ?? null;
        if (is_scalar($raw) && preg_match('/^[1-9][0-9]{0,9}$/', (string) $raw) === 1) {
            $candidate = (int) $raw;
            foreach ($screen['folders'] as $item) {
                if ($item['id'] === $candidate) {
                    $folder = $candidate;
                    break;
                }
            }
        }

        $urls = UrlManager::getInstance();
        $this->arResult = [
            'FOLDERS' => $screen['folders'],
            'FILES' => $screen['files'],
            'FOLDER' => $folder,
            'ERROR' => $screen['error'],
            'MAX_BYTES' => LibraryService::MAX_BYTES,
            'COMPONENT' => $this->getName(),
            'SIGNED_PARAMETERS' => $this->getSignedParameters(),
            'UPLOAD_URL' => (string) $urls->createByBitrixComponent($this, 'upload'),
            'DOWNLOAD_URL' => (string) $urls->createByBitrixComponent($this, 'download'),
            'PAGE_SIZE' => $this->pageSize(),
        ];
        $this->includeComponentTemplate();
    }

    private function pageSize(): int
    {
        $size = (int) ($this->arParams['PAGE_SIZE'] ?? 0);

        return $size > 0 ? $size : 6;
    }

    private function folderId(): ?int
    {
        $raw = $this->request['folder'] ?? null;
        if ($raw === null || $raw === '' || $raw === '0' || $raw === 0) {
            return 0;
        }
        if (!is_scalar($raw) || preg_match('/^[1-9][0-9]{0,9}$/', (string) $raw) !== 1) {
            return null;
        }

        return (int) $raw;
    }

    private function recordId(): ?int
    {
        $raw = $this->request['id'] ?? null;
        if (!is_scalar($raw) || preg_match('/^[1-9][0-9]{0,9}$/', (string) $raw) !== 1) {
            return null;
        }

        return (int) $raw;
    }

    private function fail(string $code): void
    {
        $key = match ($code) {
            'type', 'size', 'empty', 'missing', 'unavailable', 'file', 'forbidden' => 'BELVEB_DOC_ERROR_' . strtoupper($code),
            'blank' => 'BELVEB_DOC_FOLDER_EMPTY',
            'duplicate' => 'BELVEB_DOC_FOLDER_DUPLICATE',
            default => 'BELVEB_DOC_ERROR',
        };
        $message = Loc::getMessage($key);
        if (!is_string($message) || $message === '') {
            $message = (string) Loc::getMessage('BELVEB_DOC_ERROR');
        }
        $this->errors->setError(new Error($message, $code));
    }
}

