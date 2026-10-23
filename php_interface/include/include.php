<?php

$constants = __DIR__ . '/constants.php';
if (is_file($constants)) {
    require_once $constants;
}

require_once __DIR__ . '/functions.php';

$events = __DIR__ . '/events.php';
if (is_file($events)) {
    require_once $events;
}
