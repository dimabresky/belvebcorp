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
Asset::getInstance()->addCss(SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.css');
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . '/js/notify/format.js');

$formatMessages = [];
$formatLang = $_SERVER['DOCUMENT_ROOT'] . '/local/templates/belvebcorp/lang/ru/notify/format.php';
if (is_file($formatLang)) {
    $MESS = [];
    include $formatLang;
    $formatMessages = $MESS;
}

$keys = [
    'BELVEB_NOTIFY_LIST_TITLE',
    'BELVEB_NOTIFY_LIST_SEARCH',
    'BELVEB_NOTIFY_LIST_TAB_ALL',
    'BELVEB_NOTIFY_LIST_TAB_UNREAD',
    'BELVEB_NOTIFY_LIST_TAB_READ',
    'BELVEB_NOTIFY_LIST_SELECT_ALL',
    'BELVEB_NOTIFY_LIST_MARK_READ',
    'BELVEB_NOTIFY_LIST_DELETE',
    'BELVEB_NOTIFY_LIST_CONFIRM_TITLE',
    'BELVEB_NOTIFY_LIST_CONFIRM_TEXT',
    'BELVEB_NOTIFY_LIST_CONFIRM_OK',
    'BELVEB_NOTIFY_LIST_CONFIRM_CANCEL',
    'BELVEB_NOTIFY_LIST_DELETED_ONE',
    'BELVEB_NOTIFY_LIST_DELETED_MANY',
    'BELVEB_NOTIFY_LIST_READ_FAILED',
    'BELVEB_NOTIFY_LIST_DELETE_FAILED',
    'BELVEB_NOTIFY_LIST_MEETING_INVITE',
    'BELVEB_NOTIFY_LIST_MEETING_MOVED',
    'BELVEB_NOTIFY_LIST_MEETING_CHANGED',
    'BELVEB_NOTIFY_LIST_MEETING_CANCELLED',
    'BELVEB_NOTIFY_LIST_MEETING',
    'BELVEB_NOTIFY_LIST_MEETING_TEXT',
    'BELVEB_NOTIFY_LIST_MEETING_CANCELLED_TEXT',
    'BELVEB_NOTIFY_LIST_MEETING_OTHERS_ONE',
    'BELVEB_NOTIFY_LIST_MEETING_OTHERS_FEW',
    'BELVEB_NOTIFY_LIST_MEETING_OTHERS_MANY',
    'BELVEB_NOTIFY_LIST_FROM_ADMIN',
    'BELVEB_NOTIFY_LIST_READ_MARK',
    'BELVEB_NOTIFY_LIST_UNREAD_MARK',
    'BELVEB_NOTIFY_LIST_EMPTY_TITLE',
    'BELVEB_NOTIFY_LIST_EMPTY_TEXT',
    'BELVEB_NOTIFY_LIST_NOT_FOUND_TITLE',
    'BELVEB_NOTIFY_LIST_NOT_FOUND_TEXT',
    'BELVEB_NOTIFY_LIST_ERROR_TITLE',
    'BELVEB_NOTIFY_LIST_ERROR_TEXT',
    'BELVEB_NOTIFY_LIST_ERROR_RETRY',
    'BELVEB_NOTIFY_LIST_NEWER',
    'BELVEB_NOTIFY_LIST_NEWER_SHOW',
    'BELVEB_NOTIFY_LIST_PAGER_NAV',
    'BELVEB_NOTIFY_LIST_PAGER_PREV',
    'BELVEB_NOTIFY_LIST_PAGER_NEXT',
    'BELVEB_NOTIFY_LIST_PAGER_PAGE',
    'BELVEB_NOTIFY_LIST_CHECK',
];
$messages = $formatMessages;
foreach ($keys as $key) {
    $messages[$key] = (string) GetMessage($key);
}

$state = is_array($arResult['STATE'] ?? null) ? $arResult['STATE'] : [];
$payload = [
    'state' => $state,
    'poll' => (int) ($arResult['POLL'] ?? 30),
    'pageSize' => (int) ($arResult['PAGE_SIZE'] ?? 20),
    'images' => $this->GetFolder() . '/images/',
    'modalJs' => SITE_TEMPLATE_PATH . '/js/modal/vue-final-modal.js',
];
?>
<div class="w-full" data-notify-list>
    <script>
    BX.message(<?= Json::encode($messages) ?>);
    </script>
    <div id="notify-list-root" class="w-full"></div>
    <script type="application/json" id="notify-list-data"><?= Json::encode($payload) ?></script>
    <template id="notify-list">
        <div class="flex w-full flex-col gap-[31px]">
            <?php include __DIR__ . '/ui/toolbar.php'; ?>
            <?php include __DIR__ . '/ui/states.php'; ?>
            <div v-show="status === 'ready' && !showSkeleton" class="flex w-full max-w-[736px] flex-col gap-5">
                <?php include __DIR__ . '/ui/card.php'; ?>
            </div>
            <div v-show="status === 'ready'" class="max-w-[736px]" data-notify-list-pager>
                <ui-pager
                    :page="page"
                    :pages="pages"
                    :labels="pagerLabels"
                    @change="setPage"
                ></ui-pager>
            </div>
            <?php include __DIR__ . '/ui/confirm.php'; ?>
        </div>
    </template>
</div>
<?php
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/pager.php';
include $_SERVER['DOCUMENT_ROOT'] . '/local/ui/modal.php';
