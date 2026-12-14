<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.
// The default run writes one temp log directory and deletes it. --local creates two users, checks UF_AD_LOGIN, then deletes them.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Forbidden';
    exit(1);
}

$script = $_SERVER['SCRIPT_FILENAME'] ?? '';
if ($script === '' || realpath($script) !== realpath(__FILE__)) {
    fwrite(STDERR, "Run this file directly.\n");
    exit(1);
}

require dirname(__DIR__) . '/php_interface/include/classes/Auth/AuthException.php';
require dirname(__DIR__) . '/php_interface/include/classes/Auth/Directory.php';
require dirname(__DIR__) . '/php_interface/include/classes/Auth/Consents.php';
require dirname(__DIR__) . '/php_interface/include/classes/Auth/Login.php';
require dirname(__DIR__) . '/php_interface/include/classes/UploadLog.php';

use Belveb\Auth\AuthException;
use Belveb\Auth\Consents;
use Belveb\Auth\Directory;
use Belveb\Auth\Login;
use Belveb\UploadLog;

$failed = false;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'ok' : 'FAIL') . ' ' . $name . PHP_EOL;
    if (!$ok) {
        $failed = true;
    }
};

$check('plain filter', Directory::filter('sAMAccountName', 'alice') === '(sAMAccountName=alice)');
$check('star escaped', Directory::filter('cn', 'a*b') === '(cn=a\\2ab)');
$check('parens escaped', Directory::filter('cn', 'a(b)c') === '(cn=a\\28b\\29c)');
$check('slash escaped', Directory::filter('cn', 'a\\b') === '(cn=a\\5cb)');
$check('nul escaped', Directory::filter('cn', "a\0b") === '(cn=a\\00b)');
$badAttribute = false;
try {
    Directory::filter('1bad', 'alice');
} catch (AuthException $exception) {
    $badAttribute = $exception->error === 'unavailable';
}
$check('attribute rejected', $badAttribute);
$withContext = new AuthException('rejected', [
    'step' => 'user_bind',
    'password' => 'secret',
    'bind_password' => 'secret2',
    'text' => 'Неверный пароль',
]);
$check('exception keeps code', $withContext->error === 'rejected' && $withContext->getMessage() === 'rejected');
$check('exception context drops password', $withContext->context === [
    'step' => 'user_bind',
    'text' => 'Неверный пароль',
]);
$check('same order', Consents::same([2, 1], ['1', 2]));
$check('same rejects a gap', !Consents::same([1, 2], [1]));
$check('same rejects an extra', !Consents::same([1], [1, 2]));
$check('same empty', Consents::same([], []));
$check('label parts', Consents::parts('Я даю своё согласие на %обработку персональных данных%') === [
    'before' => 'Я даю своё согласие на ',
    'link' => 'обработку персональных данных',
    'after' => '',
]);
$check('db label over api', Consents::checkboxLabel(
    'Согласие на отображение номера телефона',
    'Согласен на отображение номера телефона.',
    'NAME'
) === 'Согласие на отображение номера телефона');
$check('label without link', Consents::parts('Я даю своё согласие на обработку персональных данных') === [
    'before' => 'Я даю своё согласие на обработку персональных данных',
    'link' => '',
    'after' => '',
]);
$check('back url', Login::backUrl('/profile/') === '/profile/');
$check('back url rejects host', Login::backUrl('//evil.example') === '/');
$check('partial consents kept', Consents::chosen([1, 2, 3], [3, 1]) === [1, 3]);
$check('empty consents kept', Consents::chosen([1, 2], []) === []);
$check('unknown consent rejected', Consents::chosen([1, 2], [9]) === null);
$check('keeps consents without gate', Login::accepted([1, 2], [1]) === [1]);
$check('rejects unknown consent', Login::accepted([1], [9]) === null);
$fields = [];
$check('public password login refused', Login::onBeforeUserLogin($fields) === false);
$flag = new ReflectionProperty(Login::class, 'allowBitrixLogin');
$flag->setValue(null, true);
$check('bitrix call allows password login', Login::onBeforeUserLogin($fields) === true);
$flag->setValue(null, false);
$check('public password login refused again', Login::onBeforeUserLogin($fields) === false);
$logRoot = sys_get_temp_dir() . '/belveb-upload-log-' . bin2hex(random_bytes(4));
mkdir($logRoot);
$_SERVER['DOCUMENT_ROOT'] = $logRoot;
UploadLog::write('ad_logs', "failed\n");
UploadLog::write('../ad', 'nope');
$logFile = $logRoot . '/upload/ad_logs/' . date('Y-m-d') . '.log';
$guard = is_file($logRoot . '/upload/ad_logs/.htaccess') ? (string) file_get_contents($logRoot . '/upload/ad_logs/.htaccess') : '';
$check('ad log file', is_file($logFile) && substr_count((string) file_get_contents($logFile), "\n") === 1);
$check('ad log denied', str_contains($guard, 'Deny from all'));
$check('ad log folder name', !is_dir($logRoot . '/ad'));
unlink($logFile);
unlink($logRoot . '/upload/ad_logs/.htaccess');
rmdir($logRoot . '/upload/ad_logs');
rmdir($logRoot . '/upload');
rmdir($logRoot);

if (in_array('--local', $argv ?? [], true)) {
    $documentRoot = dirname(__DIR__, 2);
    $_SERVER['DOCUMENT_ROOT'] = $documentRoot;
    define('NO_KEEP_STATISTIC', true);
    define('NOT_CHECK_PERMISSIONS', true);
    define('BX_CRONTAB', true);
    define('NO_AGENT_CHECK', true);
    define('DisableEventsCheck', true);
    require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

    $login = 'belveb-auth-selftest-' . bin2hex(random_bytes(4));
    $user = new CUser();
    $first = (int) $user->Add([
        'LOGIN' => $login,
        'EMAIL' => $login . '@example.com',
        'PASSWORD' => 'Selftest-auth-1',
        'CONFIRM_PASSWORD' => 'Selftest-auth-1',
        'ACTIVE' => 'Y',
        'UF_AD_LOGIN' => $login,
    ]);
    $second = (int) $user->Add([
        'LOGIN' => $login . '-2',
        'EMAIL' => $login . '-2@example.com',
        'PASSWORD' => 'Selftest-auth-1',
        'CONFIRM_PASSWORD' => 'Selftest-auth-1',
        'ACTIVE' => 'Y',
        'UF_AD_LOGIN' => $login,
    ]);
    $check('user found', $first > 0 && \Belveb\Auth\Account::idByLogin($login) === $first);
    $check('duplicate hidden', $second > 0 && \Belveb\Auth\Account::idByLogin($login) === 0);
    if ($second > 0) {
        CUser::Delete($second);
    }
    $check('user found again', $first > 0 && \Belveb\Auth\Account::idByLogin($login) === $first);
    $check('unknown hidden', \Belveb\Auth\Account::idByLogin($login . '-missing') === 0);
    if ($first > 0) {
        CUser::Delete($first);
    }
}

if ($failed) {
    exit(1);
}

echo "OK\n";
