<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

require dirname(__DIR__) . '/php_interface/include/classes/User/Avatar.php';

use Belveb\User\Avatar;

$checks = [
    Avatar::initials('Меркулов', 'Евгений') === 'МЕ',
    Avatar::initials('ёлкин', 'анна') === 'ЁА',
    Avatar::initials('Меркулов', '') === 'М',
    Avatar::initials('', '', 'admin') === 'A',
    Avatar::initials('', '', '', '') === '',
    Avatar::initials(' -Иванов', '') === 'И',
    Avatar::initials('Ёлкин-Смит', 'Анна') === 'ЁА',
    Avatar::colorCode(0, 'emerald') === 'emerald',
    Avatar::colorCode(0, '') === Avatar::colorCode(0, ''),
    isset(Avatar::PALETTE[Avatar::colorCode(0, '')]),
    isset(Avatar::PALETTE[Avatar::colorCode(0, 'nope')]),
    Avatar::colorCode(0, 'nope') === Avatar::colorCode(0, 'nope'),
    Avatar::colorCode(15, '') === Avatar::colorCode(15, ''),
    isset(Avatar::PALETTE[Avatar::colorCode(15, '')]),
    Avatar::colorCode(15, 'emerald') === 'emerald',
];

foreach ($checks as $index => $passed) {
    if ($passed !== true) {
        fwrite(STDERR, 'check ' . $index . " failed\n");
        exit(1);
    }
}

fwrite(STDOUT, "OK\n");
