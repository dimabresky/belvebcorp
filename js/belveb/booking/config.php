<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

return [
    'css' => [
        './vendor/datepicker.min.css',
        './src/datepicker.css',
    ],
    'js' => [
        './vendor/datepicker-full.min.js',
        './vendor/datepicker-ru.js',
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
