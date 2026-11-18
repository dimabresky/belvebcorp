<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Media\AlbumPage;
use Belveb\Media\ArchiveNames;
use Belveb\Media\Catalog;
use Belveb\Media\FileGuard;
use Belveb\Media\MediaFileRepository;
use Bitrix\Iblock\Component\Tools;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\Response\File;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class MediaAlbumComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    /**
     * Core filters stay: sign-in, GET and POST, sessid. A guest gets 401.
     */
    public function configureActions(): array
    {
        return [];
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
     * One page of ready photos of the album.
     *
     * @return array{photos: list<array<string, mixed>>, page: int, pages: int, total: int}|null
     */
    public function pageAction(int $elementId = 0, int $page = 1): ?array
    {
        if (Catalog::albumById($elementId) === null) {
            return $this->fail('forbidden');
        }

        return AlbumPage::slice($elementId, $page);
    }

    /**
     * The original of one ready photo of the album, as a download.
     */
    public function fileAction(int $elementId = 0, int $id = 0): ?File
    {
        if (Catalog::albumById($elementId) === null) {
            $this->fail('forbidden');

            return null;
        }

        $items = MediaFileRepository::forDownload($elementId, [$id]);
        $path = count($items) === 1 ? FileGuard::localPath($elementId, $items[0]['fileId']) : null;
        if ($path === null) {
            $this->fail('file');

            return null;
        }

        $response = new File($path, ArchiveNames::single($items[0]), $items[0]['mime'] !== '' ? $items[0]['mime'] : null);
        $response->addHeader('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    public function executeComponent(): void
    {
        $album = Catalog::album((string) ($this->arParams['ELEMENT_CODE'] ?? ''));
        if ($album === null) {
            Tools::process404('', true, true, true);

            return;
        }

        $header = AlbumPage::header($album);
        $header['photosText'] = $header['photos'] > 0
            ? (string) Loc::getMessage('BELVEB_MEDIA_ALBUM_PHOTOS', ['#COUNT#' => $header['photos']])
            : '';
        $this->arResult = [
            'COMPONENT' => $this->getName(),
            'SIGNED' => $this->getSignedParameters(),
            'HEADER' => $header,
            'VIEW' => AlbumPage::slice((int) $album['id'], (int) $this->request['page']),
            'MAX_SELECT' => AlbumPage::maxSelect(),
        ];
        $this->includeComponentTemplate();
    }

    private function fail(string $code): ?array
    {
        $this->errors->setError(new Error((string) Loc::getMessage('BELVEB_MEDIA_ALBUM_ERR_' . strtoupper($code)), $code));

        return null;
    }
}
