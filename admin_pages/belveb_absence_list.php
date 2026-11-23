<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Absence\AbsenceException;
use Belveb\Absence\Access;
use Belveb\Absence\AdminLog;
use Belveb\Absence\AdminQuery;
use Belveb\Absence\AdminView;
use Belveb\Absence\Person;
use Belveb\Absence\RecordService;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);
Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/classes/Absence/AdminView.php');
Access::requirePage();

$parseDate = static function (mixed $raw): ?Date {
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    foreach (['d.m.Y', 'Y-m-d', 'd.m.Y H:i:s', 'Y-m-d H:i:s'] as $format) {
        try {
            return new Date($raw, $format);
        } catch (\Throwable) {
        }
    }

    return null;
};

$sTableID = 'tbl_belveb_absence';
$oSort = new CAdminUiSorting($sTableID, 'UF_DATE_FROM', 'desc');
$lAdmin = new CAdminUiList($sTableID, $oSort);
$actorId = (int) CurrentUser::get()->getId();
$ready = AdminQuery::ready();

$types = [
    '' => Loc::getMessage('BELVEB_ABSENCE_ADM_ALL'),
    'sick' => Loc::getMessage('BELVEB_ABSENCE_TYPE_SICK'),
    'vacation' => Loc::getMessage('BELVEB_ABSENCE_TYPE_VACATION'),
    'trip' => Loc::getMessage('BELVEB_ABSENCE_TYPE_TRIP'),
    'training' => Loc::getMessage('BELVEB_ABSENCE_TYPE_TRAINING'),
    'other' => Loc::getMessage('BELVEB_ABSENCE_TYPE_OTHER'),
];
$sources = [
    '' => Loc::getMessage('BELVEB_ABSENCE_ADM_ALL'),
    'self' => AdminView::sourceName('self'),
    'hr' => AdminView::sourceName('hr'),
    'up' => AdminView::sourceName('up'),
];
$actives = [
    '' => Loc::getMessage('BELVEB_ABSENCE_ADM_ALL'),
    'Y' => AdminView::yesNo(true),
    'N' => AdminView::yesNo(false),
];
$filterFields = [
    ['id' => 'USER', 'name' => Loc::getMessage('BELVEB_ABSENCE_ADM_FILTER_USER'), 'filterable' => '', 'default' => true],
    ['id' => 'TYPE', 'name' => Loc::getMessage('BELVEB_ABSENCE_ADM_FILTER_TYPE'), 'type' => 'list', 'items' => $types, 'filterable' => ''],
    ['id' => 'SOURCE', 'name' => Loc::getMessage('BELVEB_ABSENCE_ADM_FILTER_SOURCE'), 'type' => 'list', 'items' => $sources, 'filterable' => ''],
    ['id' => 'ACTIVE', 'name' => Loc::getMessage('BELVEB_ABSENCE_ADM_FILTER_ACTIVE'), 'type' => 'list', 'items' => $actives, 'filterable' => ''],
    ['id' => 'PERIOD', 'name' => Loc::getMessage('BELVEB_ABSENCE_ADM_FILTER_PERIOD'), 'type' => 'date'],
    ['id' => 'SUBSTITUTE', 'name' => Loc::getMessage('BELVEB_ABSENCE_ADM_FILTER_SUBSTITUTE'), 'filterable' => ''],
];
$filterValues = [];
$lAdmin->AddFilter($filterFields, $filterValues);

$serviceFilter = [];
$user = trim((string) ($filterValues['USER'] ?? ''));
if ($user !== '') {
    $serviceFilter['employee'] = $user;
}
$type = (string) ($filterValues['TYPE'] ?? '');
if (isset($types[$type]) && $type !== '') {
    $serviceFilter['type'] = $type;
}
$source = (string) ($filterValues['SOURCE'] ?? '');
if (isset($sources[$source]) && $source !== '') {
    $serviceFilter['source'] = $source;
}
$active = (string) ($filterValues['ACTIVE'] ?? '');
if ($active === 'Y' || $active === 'N') {
    $serviceFilter['active'] = $active;
}
$from = $parseDate($filterValues['PERIOD_from'] ?? null);
if ($from !== null) {
    $serviceFilter['from'] = $from;
}
$to = $parseDate($filterValues['PERIOD_to'] ?? null);
if ($to !== null) {
    $serviceFilter['to'] = $to;
}
$substitute = trim((string) ($filterValues['SUBSTITUTE'] ?? ''));
if ($substitute !== '') {
    $serviceFilter['substitute'] = $substitute;
}

$notice = '';
if ($ready) {
    $groupIds = $lAdmin->GroupAction();
    $action = (string) ($_REQUEST['action'] ?? $_REQUEST['action_button'] ?? '');
    if (is_array($groupIds) && check_bitrix_sessid() && in_array($action, ['activate', 'deactivate', 'delete'], true)) {
        $forAll = (($_REQUEST['action_target'] ?? '') === 'selected')
            || (($_REQUEST['action_all_rows_' . $sTableID] ?? '') === 'Y');
        $ids = [];
        $tooMany = false;
        if ($forAll) {
            $offset = 0;
            do {
                $chunk = AdminQuery::ids($serviceFilter, $offset, 100);
                foreach ($chunk as $id) {
                    $ids[] = $id;
                }
                $offset += 100;
                if (count($ids) > 1000) {
                    $tooMany = true;
                    break;
                }
            } while (count($chunk) === 100);
        } else {
            foreach ($groupIds as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }
        if ($tooMany) {
            $notice = (string) Loc::getMessage('BELVEB_ABSENCE_ADM_NARROW');
        } else {
            $done = 0;
            $skipped = 0;
            foreach ($ids as $id) {
                $row = null;
                try {
                    $row = RecordService::get($id);
                    if (!is_array($row)) {
                        $skipped++;
                        continue;
                    }
                    if ($action === 'delete') {
                        RecordService::delete($actorId, $id);
                        AdminLog::add('BELVEB_ABSENCE_DELETE', $id, (int) $row['UF_USER_ID'], $actorId, ['delete']);
                    } else {
                        $on = $action === 'activate';
                        RecordService::setActive($actorId, $id, $on);
                        AdminLog::add(
                            $on ? 'BELVEB_ABSENCE_ACTIVATE' : 'BELVEB_ABSENCE_DEACTIVATE',
                            $id,
                            (int) $row['UF_USER_ID'],
                            $actorId,
                            ['active']
                        );
                    }
                    $done++;
                } catch (AbsenceException) {
                    $skipped++;
                } catch (\Throwable $exception) {
                    \AddMessage2Log($exception->getMessage(), 'belveb.absence');
                    $skipped++;
                }
            }
            $flag = $action === 'delete' ? 'deleted' : 'updated';
            LocalRedirect($APPLICATION->GetCurPageParam(
                $flag . '=' . $done . '&skipped=' . $skipped,
                ['done', 'deleted', 'updated', 'skipped', 'action', 'action_button']
            ));
        }
    }
}

global $by, $order;
$sortBy = in_array((string) $by, ['ID', 'UF_DATE_FROM', 'UF_DATE_TO', 'UF_DATE_UPDATE', 'UF_DATE_CREATE', 'UF_USER_ID', 'UF_TYPE', 'UF_SOURCE', 'UF_ACTIVE'], true)
    ? (string) $by
    : 'UF_DATE_FROM';
$sortDir = strtoupper((string) $order) === 'ASC' ? 'ASC' : 'DESC';

$lAdmin->AddHeaders([
    ['id' => 'ID', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_ID'), 'sort' => 'ID', 'default' => true],
    ['id' => 'USER', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_USER'), 'sort' => 'UF_USER_ID', 'default' => true],
    ['id' => 'TYPE', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_TYPE'), 'sort' => 'UF_TYPE', 'default' => true],
    ['id' => 'PERIOD', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_PERIOD'), 'sort' => 'UF_DATE_FROM', 'default' => true],
    ['id' => 'SUBSTITUTE', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_SUBSTITUTE'), 'default' => true],
    ['id' => 'SOURCE', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_SOURCE'), 'sort' => 'UF_SOURCE', 'default' => true],
    ['id' => 'ACTIVE', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_ACTIVE'), 'sort' => 'UF_ACTIVE', 'default' => true],
    ['id' => 'CHANGED', 'content' => Loc::getMessage('BELVEB_ABSENCE_ADM_COL_CHANGED'), 'sort' => 'UF_DATE_UPDATE', 'default' => true],
]);

$listed = ['items' => [], 'total' => 0, 'ready' => $ready];
if ($ready) {
    $nav = $lAdmin->getPageNavigation('belveb-absence-nav');
    $pageSize = (int) $nav->getPageSize();
    if ($pageSize < 1) {
        $pageSize = 20;
    }
    if ($pageSize > 200) {
        $pageSize = 200;
    }
    $listed = AdminQuery::list($serviceFilter, max(0, (int) $nav->getOffset()), $pageSize, $sortBy, $sortDir);
    $ready = $listed['ready'];
    $nav->setRecordCount((int) $listed['total']);
    if (method_exists($lAdmin, 'setNavigation')) {
        $lAdmin->setNavigation($nav, Loc::getMessage('BELVEB_ABSENCE_ADM_NAV'), false);
    }
}

if ($ready) {
    $personIds = [];
    foreach ($listed['items'] as $item) {
        $personIds[] = (int) ($item['UF_USER_ID'] ?? 0);
        $personIds[] = (int) ($item['UF_SUBSTITUTE'] ?? 0);
    }
    $people = Person::load($personIds, 1);
    $nameOf = static function (int $id) use ($people): string {
        if ($id < 1) {
            return '';
        }
        $person = $people[$id] ?? null;
        if (!is_array($person) || trim((string) ($person['name'] ?? '')) === '') {
            return (string) Loc::getMessage('BELVEB_ABSENCE_ADM_MISSING', ['#ID#' => (string) $id]);
        }

        return (string) $person['name'];
    };
    foreach ($listed['items'] as $item) {
        $id = (int) $item['ID'];
        $editUrl = 'belveb_absence_edit.php?lang=' . LANGUAGE_ID . '&ID=' . $id;
        $row = $lAdmin->AddRow($id, $item, $editUrl);
        $userId = (int) ($item['UF_USER_ID'] ?? 0);
        $userName = $nameOf($userId);
        $row->AddViewField('ID', '<a href="' . htmlspecialcharsbx($editUrl) . '">' . $id . '</a>');
        $row->AddViewField('USER', htmlspecialcharsbx($userName));
        $row->AddViewField('TYPE', htmlspecialcharsbx(AdminView::typeName(
            (string) ($item['TYPE_LABEL'] ?? ''),
            (string) ($item['UF_TYPE_TITLE'] ?? '')
        )));
        $row->AddViewField('PERIOD', htmlspecialcharsbx(AdminView::period($item['UF_DATE_FROM'] ?? null, $item['UF_DATE_TO'] ?? null)));
        $substituteId = (int) ($item['UF_SUBSTITUTE'] ?? 0);
        $substituteName = $substituteId > 0
            ? $nameOf($substituteId)
            : (string) Loc::getMessage('BELVEB_ABSENCE_ADM_NONE');
        if ($substituteId > 0 && (int) ($item['UF_ACTING'] ?? 0) === 1) {
            $substituteName .= ' (' . Loc::getMessage('BELVEB_ABSENCE_ADM_ACTING') . ')';
        }
        $row->AddViewField('SUBSTITUTE', htmlspecialcharsbx($substituteName));
        $row->AddViewField('SOURCE', htmlspecialcharsbx(AdminView::sourceName((string) ($item['SOURCE_XML'] ?? ''))));
        $isActive = !array_key_exists('UF_ACTIVE', $item) || $item['UF_ACTIVE'] === null || $item['UF_ACTIVE'] === '' || (int) $item['UF_ACTIVE'] !== 0;
        $row->AddViewField('ACTIVE', htmlspecialcharsbx(AdminView::yesNo($isActive)));
        $changed = $item['UF_DATE_UPDATE'] ?? $item['UF_DATE_CREATE'] ?? null;
        $row->AddViewField('CHANGED', htmlspecialcharsbx(AdminView::moment($changed)));

        $editable = (string) ($item['SOURCE_XML'] ?? '') !== 'self' || Access::isAdmin($actorId);
        $actions = [[
            'ICON' => 'edit',
            'TEXT' => Loc::getMessage($editable ? 'BELVEB_ABSENCE_ADM_EDIT' : 'BELVEB_ABSENCE_ADM_VIEW'),
            'LINK' => $editUrl,
            'DEFAULT' => true,
        ]];
        if ($editable) {
            $actions[] = [
                'TEXT' => Loc::getMessage($isActive ? 'BELVEB_ABSENCE_ADM_DEACTIVATE' : 'BELVEB_ABSENCE_ADM_ACTIVATE'),
                'ACTION' => $lAdmin->ActionDoGroup($id, $isActive ? 'deactivate' : 'activate'),
            ];
            $confirm = CUtil::JSEscape((string) Loc::getMessage('BELVEB_ABSENCE_ADM_DELETE_CONFIRM', ['#NAME#' => $userName]));
            $actions[] = [
                'ICON' => 'delete',
                'TEXT' => Loc::getMessage('BELVEB_ABSENCE_ADM_DELETE'),
                'ACTION' => "if(confirm('{$confirm}')) " . $lAdmin->ActionDoGroup($id, 'delete'),
            ];
        }
        $row->AddActions($actions);
    }
}

$lAdmin->AddGroupActionTable([
    'activate' => Loc::getMessage('BELVEB_ABSENCE_ADM_ACTIVATE'),
    'deactivate' => Loc::getMessage('BELVEB_ABSENCE_ADM_DEACTIVATE'),
    'delete' => Loc::getMessage('BELVEB_ABSENCE_ADM_DELETE'),
]);
$lAdmin->AddAdminContextMenu([[
    'TEXT' => Loc::getMessage('BELVEB_ABSENCE_ADM_ADD'),
    'LINK' => 'belveb_absence_edit.php?lang=' . LANGUAGE_ID,
    'TITLE' => Loc::getMessage('BELVEB_ABSENCE_ADM_ADD'),
    'ICON' => 'btn_new',
]]);
$lAdmin->CheckListMode();

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_ABSENCE_ADM_LIST_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => Loc::getMessage('BELVEB_ABSENCE_ADM_STORAGE')]);
}
if ($notice !== '') {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => $notice]);
}
if (isset($_GET['done'])) {
    CAdminMessage::ShowMessage(['TYPE' => 'OK', 'MESSAGE' => Loc::getMessage('BELVEB_ABSENCE_ADM_DONE')]);
}
if (isset($_GET['updated'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_ABSENCE_ADM_UPDATED', [
            '#N#' => (string) (int) $_GET['updated'],
            '#M#' => (string) (int) ($_GET['skipped'] ?? 0),
        ]),
    ]);
}
if (isset($_GET['deleted'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_ABSENCE_ADM_DELETED', [
            '#N#' => (string) (int) $_GET['deleted'],
            '#M#' => (string) (int) ($_GET['skipped'] ?? 0),
        ]),
    ]);
}
if ($ready) {
    $lAdmin->DisplayFilter($filterFields);
    $lAdmin->DisplayList(['SHOW_COUNT_HTML' => true]);
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
