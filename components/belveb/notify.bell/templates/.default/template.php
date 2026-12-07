<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var CBitrixComponentTemplate $this */
/** @var array $arResult */

use Bitrix\Main\Page\Asset;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Extension::load('ui.vue3');
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/notify/format.js');

include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/avatar.php';

$state = is_array($arResult['STATE'] ?? null) ? $arResult['STATE'] : ['unread' => 0, 'latestId' => 0, 'seenId' => 0];
$unread = (int) ($state['unread'] ?? 0);
$badge = $unread > 99 ? '99+' : (string) $unread;
$buttonLabel = $unread > 0
    ? (string) GetMessage('BELVEB_NOTIFY_BELL_BUTTON_UNREAD', ['#COUNT#' => $unread])
    : (string) GetMessage('BELVEB_NOTIFY_BELL_BUTTON');
$bellSrc = $templateFolder . '/images/icon-bell.svg';
$shake = ((int) ($state['latestId'] ?? 0) > (int) ($state['seenId'] ?? 0)) && $unread > 0;

$keys = [
    'BELVEB_NOTIFY_BELL_BUTTON',
    'BELVEB_NOTIFY_BELL_BUTTON_UNREAD',
    'BELVEB_NOTIFY_BELL_TITLE',
    'BELVEB_NOTIFY_BELL_READ_ALL',
    'BELVEB_NOTIFY_BELL_CLOSE',
    'BELVEB_NOTIFY_BELL_TAB_ALL',
    'BELVEB_NOTIFY_BELL_TAB_UNREAD',
    'BELVEB_NOTIFY_BELL_TODAY',
    'BELVEB_NOTIFY_BELL_YESTERDAY',
    'BELVEB_NOTIFY_BELL_ALL',
    'BELVEB_NOTIFY_BELL_EMPTY_TITLE',
    'BELVEB_NOTIFY_BELL_EMPTY_TEXT',
    'BELVEB_NOTIFY_BELL_ERROR_TITLE',
    'BELVEB_NOTIFY_BELL_ERROR_TEXT',
    'BELVEB_NOTIFY_BELL_ERROR_RETRY',
    'BELVEB_NOTIFY_BELL_ERROR_LOADING',
    'BELVEB_NOTIFY_BELL_MORE_ERROR',
    'BELVEB_NOTIFY_BELL_MORE_RETRY',
    'BELVEB_NOTIFY_BELL_MARK_READ',
    'BELVEB_NOTIFY_BELL_DELETE',
    'BELVEB_NOTIFY_BELL_DELETED',
    'BELVEB_NOTIFY_BELL_READ_FAILED',
    'BELVEB_NOTIFY_BELL_READ_ALL_FAILED',
    'BELVEB_NOTIFY_BELL_DELETE_FAILED',
    'BELVEB_NOTIFY_BELL_MEETING_INVITE',
    'BELVEB_NOTIFY_BELL_MEETING_MOVED',
    'BELVEB_NOTIFY_BELL_MEETING_CHANGED',
    'BELVEB_NOTIFY_BELL_MEETING_CANCELLED',
    'BELVEB_NOTIFY_BELL_MEETING',
    'BELVEB_NOTIFY_BELL_MEETING_TEXT',
    'BELVEB_NOTIFY_BELL_MEETING_CANCELLED_TEXT',
    'BELVEB_NOTIFY_BELL_MEETING_OTHERS_ONE',
    'BELVEB_NOTIFY_BELL_MEETING_OTHERS_FEW',
    'BELVEB_NOTIFY_BELL_MEETING_OTHERS_MANY',
    'BELVEB_NOTIFY_BELL_FROM_ADMIN',
    'BELVEB_NOTIFY_BELL_JUST_NOW',
    'BELVEB_NOTIFY_BELL_MINUTES_ONE',
    'BELVEB_NOTIFY_BELL_MINUTES_FEW',
    'BELVEB_NOTIFY_BELL_MINUTES_MANY',
    'BELVEB_NOTIFY_BELL_HOURS_ONE',
    'BELVEB_NOTIFY_BELL_HOURS_FEW',
    'BELVEB_NOTIFY_BELL_HOURS_MANY',
    'BELVEB_NOTIFY_BELL_AT',
];
for ($month = 1; $month <= 12; $month++) {
    $keys[] = 'BELVEB_NOTIFY_BELL_MONTH_' . $month;
}
$messages = [];
$formatLang = $_SERVER['DOCUMENT_ROOT'] . '/local/templates/belvebcorp/lang/ru/notify/format.php';
if (is_file($formatLang)) {
    $MESS = [];
    include $formatLang;
    $messages = $MESS;
}
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}
$payload = [
    'state' => [
        'unread' => $unread,
        'latestId' => (int) ($state['latestId'] ?? 0),
        'seenId' => (int) ($state['seenId'] ?? 0),
    ],
    'poll' => (int) ($arResult['POLL'] ?? 30),
    'listUrl' => (string) ($arResult['LIST_URL'] ?? '/profile/notifications/'),
    'images' => $templateFolder . '/images/',
];
?>
<div class="relative shrink-0" data-notify-bell>
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="notify-bell-root">
        <button
            type="button"
            class="header-notify icon-button relative shrink-0"
            data-notify-bell-button
            aria-haspopup="dialog"
            aria-expanded="false"
            aria-controls="notify-bell-panel"
            aria-label="<?= htmlspecialcharsbx($buttonLabel) ?>"
        >
            <span class="notify-bell-icon-wrap">
                <img
                    class="notify-bell-icon<?= $shake ? ' is-shake' : '' ?>"
                    src="<?= htmlspecialcharsbx($bellSrc) ?>"
                    width="13.4998"
                    height="14.8333"
                    alt=""
                >
            </span>
            <?php if ($unread > 0) { ?>
                <span class="badge absolute top-[-1.5px] left-[26px]" data-notify-bell-badge><?= htmlspecialcharsbx($badge) ?></span>
            <?php } ?>
        </button>
    </div>
    <script type="application/json" id="notify-bell-data"><?= Json::encode($payload) ?></script>
    <template id="notify-bell">
        <div class="relative shrink-0">
            <?php include __DIR__ . '/ui/button.php'; ?>
            <?php include __DIR__ . '/ui/panel.php'; ?>
        </div>
    </template>
</div>
