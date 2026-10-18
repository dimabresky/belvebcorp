<?php

$constants = __DIR__ . '/constants.php';
if (is_file($constants)) {
    require_once $constants;
}

require_once __DIR__ . '/functions.php';
