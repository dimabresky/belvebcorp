<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

require dirname(__DIR__) . '/php_interface/include/classes/Auth/LoginAgreementIds.php';

use Belveb\Auth\LoginAgreementIds;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$check('nested agreementIds array', LoginAgreementIds::fromPost(['agreementIds' => ['7', '9']]) === ['7', '9']);
$check('indexed agreementIds fields', LoginAgreementIds::fromPost([
    'agreementIds[0]' => '3',
    'agreementIds[1]' => '5',
    'login' => 'x',
]) === ['3', '5']);
$check('nested agreementIds in merged request', LoginAgreementIds::fromPost([
    'agreementIds' => [11, 12],
    'sessid' => 'x',
]) === [11, 12] || LoginAgreementIds::fromPost([
    'agreementIds' => [11, 12],
    'sessid' => 'x',
]) === ['11', '12']);

if ($failed) {
    exit(1);
}

fwrite(STDOUT, "OK\n");