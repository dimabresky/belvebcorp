<?php

/**
 * Project constants. Values come from local/.env via belvebEnv().
 * The code that uses a constant casts the string when it needs another type.
 */

define('BELVEB_ASSOCIATIONS_IBLOCK_ID', belvebEnv('BELVEB_ASSOCIATIONS_IBLOCK_ID'));
define('BELVEB_HOME_HERO_IBLOCK_ID', belvebEnv('BELVEB_HOME_HERO_IBLOCK_ID'));
define('BELVEB_BOOKING_ROOMS_IBLOCK_ID', belvebEnv('BELVEB_BOOKING_ROOMS_IBLOCK_ID'));
define('BELVEB_BOOKINGS_IBLOCK_ID', belvebEnv('BELVEB_BOOKINGS_IBLOCK_ID'));
define('BELVEB_MEDIA_IBLOCK_ID', belvebEnv('BELVEB_MEDIA_IBLOCK_ID'));
define('BELVEB_MEDIA_TMP_DIR', belvebEnv('BELVEB_MEDIA_TMP_DIR'));
define('BELVEB_MEDIA_ZIP_MAX_FILES', belvebEnv('BELVEB_MEDIA_ZIP_MAX_FILES'));
define('BELVEB_MEDIA_ZIP_MAX_BYTES', belvebEnv('BELVEB_MEDIA_ZIP_MAX_BYTES'));
define('BELVEB_MEDIA_ZIP_CONFIRM_BYTES', belvebEnv('BELVEB_MEDIA_ZIP_CONFIRM_BYTES'));
define('BELVEB_MEDIA_ZIP_PARALLEL', belvebEnv('BELVEB_MEDIA_ZIP_PARALLEL'));
define('BELVEB_NOTIFY_RETENTION_DAYS', belvebEnv('BELVEB_NOTIFY_RETENTION_DAYS'));
