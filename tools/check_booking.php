<?php

// Access: CLI only. This directory is reachable by HTTP, so a browser gets 403.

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

$userId = (int) ($argv[1] ?? 0);
$roomCode = (string) ($argv[2] ?? '');
$date = (string) ($argv[3] ?? '');
if ($userId < 1 || $roomCode === '' || $date === '') {
    fwrite(STDERR, "Usage: php local/tools/check_booking.php <userId> <roomCode> <date>\n");
    exit(1);
}

$documentRoot = dirname(__DIR__, 2);
$_SERVER['DOCUMENT_ROOT'] = $documentRoot;
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $documentRoot . '/bitrix/modules/main/include/prolog_before.php';

global $USER;
if (!is_object($USER) || !$USER->Authorize($userId)) {
    fwrite(STDERR, "Cannot authorize user {$userId}.\n");
    exit(1);
}

function bookingBelongs(array $booking, int $userId): bool
{
    if ((int) $booking['organizer']['id'] === $userId) {
        return true;
    }
    foreach ($booking['participants'] as $person) {
        if ((int) $person['id'] === $userId) {
            return true;
        }
    }

    return false;
}

function fail(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

$mine = Belveb\Booking\BookingService::screen('my');
foreach ($mine['bookings'] as $booking) {
    if (!bookingBelongs($booking, $userId)) {
        fail('screen(my) leaked a booking of another user');
    }
}

$day = Belveb\Booking\BookingService::timeline($roomCode, $date);
if (isset($day['error'])) {
    fail((string) ($day['message'] ?? 'timeline failed'));
}
if ($day['bookings'] === []) {
    fail('timeline returned no bookings for the known date');
}
foreach ($day['bookings'] as $booking) {
    if (bookingBelongs($booking, $userId)) {
        continue;
    }
    if ($booking['description'] !== '') {
        fail('timeline leaked a foreign description');
    }
    if ($booking['participants'] !== []) {
        fail('timeline leaked foreign participants');
    }
}

fwrite(STDOUT, "ok\n");
