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
$check('ui role without env map', VisibilityAgreements::uiRoleForAgreementId(42) === 'a42');
$check('active list does not use SORT field', !preg_match('/\bSORT\b/', file_get_contents(dirname(__DIR__) . '/php_interface/include/classes/User/VisibilityAgreements.php')));
$check('label parts', Consents::parts('Я даю своё согласие на %обработку персональных данных%') === [
    'before' => 'Я даю своё согласие на ',
    'link' => 'обработку персональных данных',
    'after' => '',
]);

if ($failed) {
    exit(1);
}

fwrite(STDOUT, "OK\n");