<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

require dirname(__DIR__) . '/php_interface/include/classes/Auth/Consents.php';
require dirname(__DIR__) . '/php_interface/include/classes/User/ColleagueVisibility.php';
require dirname(__DIR__) . '/php_interface/include/classes/User/VisibilityAgreements.php';

use Belveb\Auth\Consents;
use Belveb\User\ColleagueVisibility;
use Belveb\User\VisibilityAgreements;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$check('photo role listed', in_array(VisibilityAgreements::ROLE_PHOTO, ColleagueVisibility::VISIBILITY_CODES, true));
$check('three visibility roles', ColleagueVisibility::VISIBILITY_CODES === VisibilityAgreements::ROLES);
$check('detect photo by text', VisibilityAgreements::detectRole('', 'Согласие на фото', '') === VisibilityAgreements::ROLE_PHOTO);
$check('detect phone by text', VisibilityAgreements::detectRole('', '', 'Обработка телефона') === VisibilityAgreements::ROLE_PHONE);
$check('detect birthday by text', VisibilityAgreements::detectRole('', 'День рождения', '') === VisibilityAgreements::ROLE_BIRTHDAY);
$check('detect unknown', VisibilityAgreements::detectRole('', 'Другой документ', 'Без ключевых слов') === null);
$check('detect by SHOW_AVATAR code', VisibilityAgreements::detectRole('SHOW_AVATAR', '', '') === VisibilityAgreements::ROLE_PHOTO);
$check('label parts', Consents::parts('Я даю %согласие% на обработку') === [
    'before' => 'Я даю ',
    'link' => 'согласие',
    'after' => ' на обработку',
]);

if ($failed) {
    exit(1);
}

fwrite(STDOUT, "OK\n");