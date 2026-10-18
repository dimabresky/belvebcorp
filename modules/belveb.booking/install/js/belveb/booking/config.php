<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

return [
    'js' => [
        './src/domain/values.js',
        './src/domain/people.js',
        './src/domain/schedule.js',
        './src/domain/view-mapper.js',
        './src/composables/use-rooms.js',
        './src/composables/use-my-bookings.js',
        './src/composables/use-room.js',
        './src/app.js',
    ],
    'rel' => [
        'ui.vue3',
        'main.core',
    ],
];
