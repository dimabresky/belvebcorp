<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */

use Belveb\User\ProfilePage;

ProfilePage::markColleagueView($APPLICATION);

$APPLICATION->IncludeComponent('belveb:profile.user', '', ['SEF_FOLDER' => '/profile/']);