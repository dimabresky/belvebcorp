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
$check('empty list is present', LoginAgreementIds::fromSource(['agreementIds' => []]) === []);
$check('missing field', LoginAgreementIds::fromSource(['login' => 'a']) === null);
$check('bx_data array', LoginAgreementIds::fromPayload('{"agreementIds":[7,9],"login":"a"}') === [7, 9]);
$check('bx_data indexed', LoginAgreementIds::fromPayload('{"agreementIds[0]":"3","login":"a"}') === ['3']);
$check('bx_data absent', LoginAgreementIds::fromPayload('{"login":"a"}') === null);
$check('bx_data empty', LoginAgreementIds::fromPayload('') === null);
$check('bx_data empty list', LoginAgreementIds::fromPayload('{"agreementIds":[]}') === []);
$check('posted marker without ids', LoginAgreementIds::fromSource([
    'agreementIdsPosted' => 'Y',
    'login' => 'a',
]) === []);

if ($failed) {
    exit(1);
}

fwrite(STDOUT, "OK\n");