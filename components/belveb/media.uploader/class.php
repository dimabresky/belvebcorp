<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Media\GalleryEditService;
use Belveb\Media\GalleryUploadService;
use Belveb\Media\MediaAccess;
use Belveb\Media\MediaException;
use Belveb\Media\MediaFileRepository;
use Bitrix\Main\Application;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;

Loc::loadMessages(__FILE__);

class MediaUploaderComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        $rules = [
            'prefilters' => [
                new ActionFilter\Authentication(),
                new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                new ActionFilter\Csrf(),
            ],
        ];
        $actions = [];
        foreach ([
            'state', 'startUpload', 'uploadChunk', 'uploadStatus', 'finishUpload', 'process', 'cancel', 'list',
            'rename', 'delete', 'deleteAll', 'move', 'sortAll', 'renameByTemplate', 'retry',
        ] as $name) {
            $actions[$name] = $rules;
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
        return ['ELEMENT_ID'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function stateAction(): ?array
    {
        return $this->run(static function (int $albumId): array {
            return GalleryUploadService::state($albumId);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function startUploadAction(): ?array
    {
        $kind = (string) $this->request['kind'];
        $files = $this->request['files'];
        $takeover = (string) $this->request['takeover'] === '1' || $this->request['takeover'] === true;

        return $this->run(static function (int $albumId) use ($kind, $files, $takeover): array {
            if (!is_array($files)) {
                throw new MediaException('invalid');
            }

            return GalleryUploadService::start($albumId, $kind, $files, $takeover);
        });
    }

    /**
     * @return array{received: int}|null
     */
    public function uploadChunkAction(): ?array
    {
        $jobId = (string) $this->request['jobId'];
        $uploadId = (string) $this->request['uploadId'];
        $offset = (int) $this->request['offset'];
        $file = $this->request->getFile('chunk');

        return $this->run(static function (int $albumId) use ($jobId, $uploadId, $offset, $file): array {
            $tmp = is_array($file) ? (string) ($file['tmp_name'] ?? '') : '';
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                throw new MediaException('invalid');
            }

            return [
                'received' => GalleryUploadService::chunk($albumId, $jobId, $uploadId, $offset, $tmp),
            ];
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function uploadStatusAction(): ?array
    {
        $jobId = (string) $this->request['jobId'];

        return $this->run(static function (int $albumId) use ($jobId): array {
            return GalleryUploadService::status($albumId, $jobId);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function finishUploadAction(): ?array
    {
        $jobId = (string) $this->request['jobId'];

        return $this->run(static function (int $albumId) use ($jobId): array {
            return GalleryUploadService::finish($albumId, $jobId);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function processAction(): ?array
    {
        $jobId = (string) $this->request['jobId'];

        return $this->run(static function (int $albumId) use ($jobId): array {
            return GalleryUploadService::step($albumId, $jobId);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function cancelAction(): ?array
    {
        $jobId = (string) $this->request['jobId'];
        $rollback = (string) $this->request['rollback'] === '1' || $this->request['rollback'] === true;

        return $this->run(static function (int $albumId) use ($jobId, $rollback): array {
            return GalleryUploadService::cancel($albumId, $jobId, $rollback);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function listAction(): ?array
    {
        $offset = max(0, (int) $this->request['offset']);
        $limit = (int) $this->request['limit'];
        if ($limit < 1) {
            $limit = 60;
        }
        $limit = min(120, $limit);
        $status = $this->request['status'];
        $status = is_string($status) && $status !== '' ? $status : null;

        return $this->run(static function (int $albumId) use ($offset, $limit, $status): array {
            return MediaFileRepository::listForAdmin($albumId, $offset, $limit, $status);
        }, false);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function renameAction(): ?array
    {
        $id = (int) $this->request['id'];
        $title = (string) $this->request['title'];

        return $this->run(static function (int $albumId) use ($id, $title): array {
            return GalleryEditService::rename($albumId, $id, $title);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function deleteAction(): ?array
    {
        $ids = $this->request['ids'];

        return $this->run(static function (int $albumId) use ($ids): array {
            if (!is_array($ids)) {
                throw new MediaException('invalid');
            }

            return GalleryEditService::delete($albumId, $ids);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function deleteAllAction(): ?array
    {
        return $this->run(static function (int $albumId): array {
            return GalleryEditService::deleteAll($albumId);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function moveAction(): ?array
    {
        $id = (int) $this->request['id'];
        $beforeId = (int) $this->request['beforeId'];
        $afterId = (int) $this->request['afterId'];
        $position = $this->request['position'];
        $place = (string) $this->request['place'];

        return $this->run(static function (int $albumId) use ($id, $beforeId, $afterId, $position, $place): array {
            $index = is_numeric($position) ? (int) $position : null;

            return GalleryEditService::move(
                $albumId,
                $id,
                $beforeId > 0 ? $beforeId : null,
                $afterId > 0 ? $afterId : null,
                $index,
                $place
            );
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function sortAllAction(): ?array
    {
        $by = (string) $this->request['by'];
        $direction = (string) $this->request['dir'];

        return $this->run(static function (int $albumId) use ($by, $direction): array {
            if ($by !== 'name' && $by !== 'created') {
                throw new MediaException('invalid');
            }

            return GalleryEditService::sortAll($albumId, $by, $direction);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function renameByTemplateAction(): ?array
    {
        $template = (string) $this->request['template'];
        $ids = $this->request['ids'];
        $all = (string) $this->request['all'] === '1' || $this->request['all'] === true;
        $start = (int) $this->request['start'];

        return $this->run(static function (int $albumId) use ($template, $ids, $all, $start): array {
            if (!$all && !is_array($ids)) {
                throw new MediaException('invalid');
            }

            return GalleryEditService::renameByTemplate($albumId, $template, is_array($ids) ? $ids : [], $all, $start);
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function retryAction(): ?array
    {
        $ids = $this->request['ids'];

        return $this->run(static function (int $albumId) use ($ids): array {
            if (!is_array($ids)) {
                throw new MediaException('invalid');
            }

            return GalleryEditService::retry($albumId, $ids);
        });
    }

    public function executeComponent(): void
    {
        $elementId = (int) ($this->arParams['ELEMENT_ID'] ?? 0);
        if (!MediaAccess::canEdit($elementId)) {
            return;
        }

        // The uploader own CSS and JS are printed as tags by UploaderAssets (see GalleryPropertyType).
        Extension::load([
            'ui.vue3', 'ui.notification', 'ui.buttons', 'ui.alerts', 'ui.progressbar',
            'ui.forms', 'ui.label', 'ui.dialogs.messagebox', 'sidepanel',
        ]);
        $this->arResult = [
            'ELEMENT_ID' => $elementId,
            'COMPONENT' => $this->getName(),
            'SIGNED' => $this->getSignedParameters(),
            'LIMITS' => GalleryUploadService::limits(),
            'MESSAGES' => $this->messages(),
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        $codes = [
            'title', 'drop', 'pickZip', 'pickFiles', 'pause', 'resume', 'cancel', 'close',
            'closeConfirm', 'processed', 'skipped', 'report', 'copy', 'continueAsk',
            'resumeFile', 'otherFile', 'takeover', 'busy', 'wait', 'empty', 'uploading', 'left',
            'deleteAsk', 'deleteAll', 'deleteSelected', 'selectAll', 'clearSelection', 'templateAction',
            'templateTitle', 'templateStart', 'templateSelected', 'templateAll', 'templateEmpty', 'retry',
            'retrySelected', 'moveStart', 'moveEnd', 'movePosition', 'positionAsk',
            'sortName', 'sortCreated', 'sortLabel', 'network',
        ];
        $messages = [];
        foreach ($codes as $code) {
            $messages[$code] = (string) Loc::getMessage('BELVEB_MEDIA_UI_' . strtoupper($code));
        }
        foreach (['type', 'duplicate', 'size', 'decode', 'nested_archive', 'encrypted', 'bomb', 'too_large_pixels', 'album_full'] as $reason) {
            $messages['skip_' . $reason] = (string) Loc::getMessage('BELVEB_MEDIA_SKIP_' . strtoupper($reason));
        }

        return $messages;
    }

    /**
     * @param callable(int): array<string, mixed> $work
     * @return array<string, mixed>|null
     */
    private function run(callable $work, bool $lock = true): ?array
    {
        $albumId = (int) ($this->arParams['ELEMENT_ID'] ?? 0);
        $locked = false;
        try {
            MediaAccess::assertEdit($albumId);
            if ($lock) {
                $locked = Application::getConnection()->lock('belveb_media_' . $albumId, 0);
                if (!$locked) {
                    throw new MediaException('busy');
                }
            }

            return $work($albumId);
        } catch (MediaException $exception) {
            $this->fail($exception);

            return null;
        } finally {
            if ($locked) {
                Application::getConnection()->unlock('belveb_media_' . $albumId);
            }
        }
    }

    private function fail(MediaException $exception): void
    {
        $code = $exception->error;
        $key = 'BELVEB_MEDIA_ERR_' . strtoupper($code);
        if ($code === 'invalid' && $exception->detail === 'corrupt') {
            $key = 'BELVEB_MEDIA_ERR_CORRUPT';
        } elseif ($code === 'busy' && $exception->detail !== '') {
            $key = 'BELVEB_MEDIA_ERR_BUSY_USER';
        } elseif ($code === 'takeover') {
            $key = 'BELVEB_MEDIA_ERR_TAKEOVER';
        }
        $message = Loc::getMessage($key, ['#NAME#' => $exception->detail]);
        if (!is_string($message) || $message === '') {
            $message = $code;
        }
        $this->errors->setError(new Error($message, $code));
    }
}
