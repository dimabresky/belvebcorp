<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

return [
    'css' => [
        '/local/templates/belvebcorp/js/datepicker/datepicker.min.css',
        './src/datepicker.css',
    ],
    'js' => [
        '/local/templates/belvebcorp/js/datepicker/datepicker-full.min.js',
        '/local/templates/belvebcorp/js/datepicker/datepicker-ru.js',
        './src/domain/values.js',
        './src/domain/people.js',
        './src/domain/schedule.js',
        './src/domain/view-mapper.js',
        './src/app.js',
    ],
    'rel' => [
        'ui.vue3',
        'main.core',
    ],
];
