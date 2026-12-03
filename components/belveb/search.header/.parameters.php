<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Site\GlobalSearch;

$arComponentParameters = [
    'PARAMETERS' => [
        'MIN_QUERY_LENGTH' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_SEARCH_HEADER_MIN_QUERY_LENGTH'),
            'TYPE' => 'STRING',
            'DEFAULT' => (string) GlobalSearch::minQueryLength(),
        ],
        'DEBOUNCE_MS' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_SEARCH_HEADER_DEBOUNCE_MS'),
            'TYPE' => 'STRING',
            'DEFAULT' => (string) GlobalSearch::DEBOUNCE_MS_DEFAULT,
        ],
        'RESULT_LIMIT' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_SEARCH_HEADER_RESULT_LIMIT'),
            'TYPE' => 'STRING',
            'DEFAULT' => (string) GlobalSearch::RESULT_LIMIT_DEFAULT,
        ],
    ],
];