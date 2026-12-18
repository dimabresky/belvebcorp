<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Media\AlbumPage;
use Belveb\Media\ArchiveNames;
use Belveb\Media\Catalog;
use Belveb\Media\FileGuard;
use Belveb\Media\MediaFileRepository;
use Belveb\Media\NotFound;
use Belveb\Media\Selection;
use Belveb\Media\ZipArchiveService;
use Belveb\Media\ZipException;
use Belveb\Media\ZipResponse;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Engine\Response\File;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\HttpResponse;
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
        foreach (['page', 'file', 'archiveInfo', 'archive'] as $name) {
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

    /**
     * What the archive of the request would hold, before the download starts. Takes no locks.
     *
     * @return array{count: int, bytes: int, name: string, confirm: bool}|null
     */
    public function archiveInfoAction(int $elementId = 0): ?array
    {
        try {
            $plan = $this->archivePlan($elementId);
        } catch (ZipException $exception) {
            return $this->failZip($exception);
        }

        return ['count' => $plan['count'], 'bytes' => $plan['bytes'], 'name' => $plan['name'], 'confirm' => $plan['confirm']];
    }

    /**
     * The ZIP of the whole album (all = Y) or of the photos in ids[], written while it is built.
     * The request is checked again here, the client is not trusted.
     */
    public function archiveAction(int $elementId = 0): ?HttpResponse
    {
        $locks = [];
        try {
            $plan = $this->archivePlan($elementId);
            $locks = ZipArchiveService::acquire((int) CurrentUser::get()->getId());
            $resolved = ZipArchiveService::resolve($plan);
        } catch (ZipException $exception) {
            ZipArchiveService::release($locks);
            $this->failZip($exception);

            return null;
        } catch (\Throwable $throwable) {
            ZipArchiveService::release($locks);

            throw $throwable;
        }

        $token = (string) $this->request->getPost('token');
        $token = preg_match('/^[A-Za-z0-9_-]{8,64}$/', $token) === 1 ? $token : '';

        return new ZipResponse($plan, $resolved, $locks, (int) CurrentUser::get()->getId(), $token);
    }

    public function executeComponent(): void
    {
        $album = Catalog::album((string) ($this->arParams['ELEMENT_CODE'] ?? ''));
        if ($album === null) {
            NotFound::show((string) Loc::getMessage('BELVEB_MEDIA_ALBUM_NOT_FOUND'));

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

    /**
     * @param array<string, string> $replace
     */
    private function fail(string $code, array $replace = []): ?array
    {
        $this->errors->setError(new Error((string) Loc::getMessage('BELVEB_MEDIA_ALBUM_ERR_' . strtoupper($code), $replace), $code));

        return null;
    }

    private function failZip(ZipException $exception): ?array
    {
        $replace = match ($exception->reason) {
            'too_many' => ['#N#' => (string) $exception->limit],
            'too_big' => ['#SIZE#' => $this->gigabytes($exception->limit)],
            default => [],
        };

        return $this->fail($exception->reason, $replace);
    }

    private function gigabytes(int $bytes): string
    {
        $value = rtrim(rtrim(number_format($bytes / 1073741824, 1, ',', ''), '0'), ',');

        return $value . ' ' . Loc::getMessage('BELVEB_MEDIA_ALBUM_GB');
    }

    /**
     * @return array{albumId: int, code: string, name: string, all: bool, count: int, bytes: int, confirm: bool, items: list<array<string, mixed>>|null}
     * @throws ZipException
     */
    private function archivePlan(int $elementId): array
    {
        $album = Catalog::albumById($elementId);
        if ($album === null) {
            throw new ZipException('forbidden');
        }
        $input = ['all' => (string) $this->request->getPost('all'), 'ids' => $this->request->getPost('ids')];

        return ZipArchiveService::plan($album, Selection::fromInput($input));
    }
}
