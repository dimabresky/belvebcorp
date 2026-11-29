<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

require dirname(__DIR__) . '/php_interface/include/classes/Auth/Consents.php';
require dirname(__DIR__) . '/php_interface/include/classes/User/ColleagueVisibility.php';

use Belveb\Auth\Consents;
use Belveb\User\ColleagueVisibility;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$check('avatar code listed', in_array(ColleagueVisibility::CODE_AVATAR, ColleagueVisibility::VISIBILITY_CODES, true));
$check('phone code listed', in_array(ColleagueVisibility::CODE_PHONE, ColleagueVisibility::VISIBILITY_CODES, true));
$check('legacy phone codes not active', !in_array(ColleagueVisibility::CODE_WORK_PHONE, ColleagueVisibility::VISIBILITY_CODES, true));
$check('label parts', Consents::parts('Я даю %согласие% на обработку') === [
    'before' => 'Я даю ',
    'link' => 'согласие',
    'after' => ' на обработку',
]);

if ($failed) {
    exit(1);
}

fwrite(STDOUT, "OK\n");