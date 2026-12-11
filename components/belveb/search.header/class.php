<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Site\GlobalSearch;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class SearchHeaderComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function onPrepareComponentParams($params): array
    {
        if (!is_array($params)) {
            $params = [];
        }

        $minLength = (int) ($params['MIN_QUERY_LENGTH'] ?? 0);
        if ($minLength < 1) {
            $minLength = GlobalSearch::minQueryLength();
        }
        $params['MIN_QUERY_LENGTH'] = max(1, min(10, $minLength));

        $debounce = (int) ($params['DEBOUNCE_MS'] ?? GlobalSearch::DEBOUNCE_MS_DEFAULT);
        $params['DEBOUNCE_MS'] = max(100, min(2000, $debounce));

        $limit = (int) ($params['RESULT_LIMIT'] ?? GlobalSearch::RESULT_LIMIT_DEFAULT);
        $params['RESULT_LIMIT'] = max(1, min(20, $limit));

        return $params;
    }

    public function configureActions(): array
    {
        return [
            'suggest' => [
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
        return ['MIN_QUERY_LENGTH', 'DEBOUNCE_MS', 'RESULT_LIMIT'];
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        $this->loadGlobalSearchPhrases();

        $this->arResult = [
            'COMPONENT' => 'belveb:search.header',
            'SIGNED' => $this->getSignedParameters(),
            'MIN_QUERY_LENGTH' => (int) $this->arParams['MIN_QUERY_LENGTH'],
            'DEBOUNCE_MS' => (int) $this->arParams['DEBOUNCE_MS'],
            'RESULT_LIMIT' => (int) $this->arParams['RESULT_LIMIT'],
            'SEARCH_ICON' => belvebTemplateImage('icon-search.svg'),
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{items: list<array<string, string>>}|null
     */
    public function suggestAction(string $query = ''): ?array
    {
        $this->loadGlobalSearchPhrases();

        $minLength = (int) $this->arParams['MIN_QUERY_LENGTH'];
        $limit = (int) $this->arParams['RESULT_LIMIT'];
        if (!GlobalSearch::isValidQuery($query, $minLength)) {
            return ['items' => []];
        }

        try {
            return ['items' => GlobalSearch::find($query, $limit, $minLength)];
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.search');
            $this->errors->setError(new Error(
                (string) Loc::getMessage('BELVEB_SEARCH_HEADER_ERROR'),
                'internal'
            ));

            return null;
        }
    }

    private function loadGlobalSearchPhrases(): void
    {
        $langFile = $_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/lang/'
            . LANGUAGE_ID . '/classes/Site/GlobalSearch.php';
        if (is_file($langFile)) {
            Loc::loadMessages($langFile);
        }
    }
}