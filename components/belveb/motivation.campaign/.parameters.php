<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Motivation\Form;

$form = new Form();
$values = $form->parameterValues();

$arComponentParameters = [
    'PARAMETERS' => [
        'CRM_REST' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MOTIVATION_PARAM_CRM'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'CRM_ENTITY_TYPE_ID' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MOTIVATION_PARAM_ENTITY'),
            'TYPE' => 'STRING',
            'DEFAULT' => '1144',
            'COLS' => 10,
        ],
        'LOG' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MOTIVATION_PARAM_LOG'),
            'TYPE' => 'CHECKBOX',
            'DEFAULT' => 'N',
        ],
        'CRM_SYNC' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MOTIVATION_PARAM_SYNC'),
            'TYPE' => 'CUSTOM',
            'JS_FILE' => '/local/components/belveb/motivation.campaign/settings/sync.js',
            'JS_EVENT' => 'OnMotivationCrmSync',
            'JS_DATA' => GetMessage('BELVEB_MOTIVATION_PARAM_SYNC_BUTTON'),
            'DEFAULT' => '',
        ],
        'CONDITIONS' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MOTIVATION_PARAM_FILE'),
            'TYPE' => 'FILE',
            'FD_TARGET' => 'F',
            'FD_EXT' => 'pdf',
            'FD_UPLOAD' => true,
            'FD_USE_MEDIALIB' => true,
            'DEFAULT' => '',
        ],
        'SHOW' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MOTIVATION_PARAM_SHOW'),
            'TYPE' => 'LIST',
            'MULTIPLE' => 'Y',
            'VALUES' => $values,
            'SIZE' => 16,
            'DEFAULT' => $form->shownByDefault(),
        ],
        'REQUIRED' => [
            'PARENT' => 'BASE',
            'NAME' => GetMessage('BELVEB_MOTIVATION_PARAM_REQUIRED'),
            'TYPE' => 'LIST',
            'MULTIPLE' => 'Y',
            'VALUES' => $values,
            'SIZE' => 16,
            'DEFAULT' => $form->requiredByDefault(),
            'ADDITIONAL_VALUES' => 'N',
        ],
    ],
];
