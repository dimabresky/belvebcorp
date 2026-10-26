<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\ResourcesFavorites;

// Favorite ids are per user, so they stay outside the shared news.list cache.
$ids = ResourcesFavorites::ids();
$json = json_encode(
    $ids,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
if (!is_string($json)) {
    $json = '[]';
}

echo '<script type="application/json" data-resource-favorites>' . $json . '</script>';
