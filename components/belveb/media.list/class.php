<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Media\Catalog;
use Belveb\Media\EventTypes;
use Belveb\Media\MediaException;
use Belveb\Media\Query;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class MediaListComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    /**
     * @param array<string, mixed> $arParams
     * @return array<string, mixed>
     */
    public function onPrepareComponentParams($arParams): array
    {
        $arParams['FOLDER_CODE'] = trim((string) ($arParams['FOLDER_CODE'] ?? ''));

        return $arParams;
    }

    public function configureActions(): array
    {
        return [
            'list' => [
                'prefilters' => [
                    new Authentication(),
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
        ];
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
        return ['FOLDER_CODE'];
    }

    /**
     * Folders and albums of one page for the filter in the request (q, from, to, type, page).
     *
     * @return array<string, mixed>|null null with an error code `query`, `date` or `unavailable`
     */
    public function listAction(): ?array
    {
        try {
            if (!Catalog::isAvailable()) {
                throw new MediaException('unavailable');
            }

            return $this->view($this->query());
        } catch (MediaException $exception) {
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_MEDIA_LIST_ERR_' . strtoupper($exception->error)),
                $exception->error
            ));

            return null;
        }
    }

    public function executeComponent(): void
    {
        $folderCode = (string) $this->arParams['FOLDER_CODE'];
        $folder = $folderCode !== '' ? Catalog::folder($folderCode) : null;
        $available = Catalog::isAvailable();

        $fieldError = '';
        try {
            $query = $this->query();
        } catch (MediaException $exception) {
            // The list shows without the broken filter, the field shows why.
            $query = new Query($folderCode);
            $fieldError = $exception->error;
        }

        $this->arResult = [
            'COMPONENT' => $this->getName(),
            'SIGNED' => $this->getSignedParameters(),
            'TITLE' => $folder !== null ? (string) $folder['name'] : '',
            'TYPES' => EventTypes::all(),
            'TODAY' => date('Y-m-d'),
            'FIELD_ERROR' => $fieldError,
            'RAW' => ['q' => (string) $this->request['q'], 'from' => (string) $this->request['from'], 'to' => (string) $this->request['to']],
            'VIEW' => $available ? $this->view($query) : ['status' => 'error'],
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @throws MediaException
     */
    private function query(): Query
    {
        return Query::fromInput([
            'q' => $this->request['q'],
            'from' => $this->request['from'],
            'to' => $this->request['to'],
            'type' => $this->request['type'],
            'page' => $this->request['page'],
        ], (string) $this->arParams['FOLDER_CODE']);
    }

    /**
     * @return array<string, mixed>
     */
    private function view(Query $query): array
    {
        $page = Catalog::page($query);

        return $page + [
            'status' => 'ready',
            'filter' => $query->withPage($page['page'])->toArray(),
            'filtered' => $query->isFiltered(),
            'foundWord' => (string) Loc::getMessagePlural('BELVEB_MEDIA_LIST_FOUND_WORD', $page['total']),
        ];
    }
}
