<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

if (defined('BELVEB_AVATAR_UI')) {
    return;
}

define('BELVEB_AVATAR_UI', true);
?>
<script>
BX.message(<?= \Bitrix\Main\Web\Json::encode([
    'BELVEB_AVATAR_ICON' => SITE_TEMPLATE_PATH . '/images/icon-user.svg',
]) ?>);
</script>
<script src="<?= htmlspecialcharsbx(SITE_TEMPLATE_PATH . '/js/ui/avatar.js') ?>"></script>
