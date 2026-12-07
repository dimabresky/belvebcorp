<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Admin\AdminUiDateFilter;
use Belveb\Vacancies\Access;
use Belveb\Vacancies\AdminQuery;
use Belveb\Vacancies\AdminView;
use Belveb\Vacancies\ApplicationService;
use Belveb\Vacancies\ApplicationTable;
use Belveb\Vacancies\Departments;
use Belveb\Vacancies\Iblocks;
use Belveb\Vacancies\VacanciesException;
use Belveb\Vacancies\VacancyCatalog;
use Belveb\VacanciesInstaller;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
Access::requirePage();

$ready = VacanciesInstaller::tableReady() && Iblocks::vacanciesId() !== null;
$sTableID = 'tbl_belveb_vacancy_applications';
$oSort = new CAdminUiSorting($sTableID, 'CREATED_AT', 'desc');
$lAdmin = new CAdminUiList($sTableID, $oSort);

$vacancyItems = ['' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ALL')];
$departmentItems = ['' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ALL')];
$statusItems = ['' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ALL')];
$mailItems = ['' => (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ALL')];
$catalog = [];
if ($ready) {
    $scope = Access::scopeUserId();
    foreach (VacancyCatalog::adminRows() as $vacancy) {
        $catalog[$vacancy['id']] = $vacancy;
        if ($scope !== null && $vacancy['responsibleId'] !== $scope) {
            continue;
        }
        $label = $vacancy['name'];
        if ($vacancy['active'] !== true) {
            $label .= ' (' . Loc::getMessage('BELVEB_VACANCIES_ADM_UNPUBLISHED') . ')';
        }
        $vacancyItems[(string) $vacancy['id']] = $label;
    }
    foreach (Departments::all(false) as $department) {
        $departmentItems[(string) $department['id']] = $department['name'];
    }
    foreach (ApplicationTable::STATUSES as $status) {
        $statusItems[$status] = AdminView::status($status);
    }
    foreach ([
        ApplicationTable::MAIL_QUEUED,
        ApplicationTable::MAIL_FAILED,
        ApplicationTable::MAIL_SKIPPED,
        ApplicationTable::MAIL_PENDING,
    ] as $mail) {
        $mailItems[$mail] = AdminView::mail($mail);
    }
}

$filterFields = [
    [
        'id' => 'VACANCY_ID',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_VACANCY'),
        'type' => 'list',
        'items' => $vacancyItems,
        'filterable' => '',
        'default' => true,
    ],
    [
        'id' => 'DEPARTMENT_ID',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_DEPARTMENT'),
        'type' => 'list',
        'items' => $departmentItems,
        'filterable' => '',
    ],
    [
        'id' => 'STATUS',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_STATUS'),
        'type' => 'list',
        'items' => $statusItems,
        'filterable' => '',
        'default' => true,
    ],
    [
        'id' => 'MAIL',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_MAIL'),
        'type' => 'list',
        'items' => $mailItems,
        'filterable' => '',
    ],
    [
        'id' => 'CREATED_AT',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_DATE'),
        'type' => 'date',
    ],
    [
        'id' => 'Q',
        'name' => Loc::getMessage('BELVEB_VACANCIES_ADM_FILTER_Q'),
        'filterable' => '%',
        'default' => true,
    ],
];
$filterValues = [];
$lAdmin->AddFilter($filterFields, $filterValues);

$serviceFilter = [];
$vacancyId = (int) ($filterValues['VACANCY_ID'] ?? 0);
if (isset($vacancyItems[(string) $vacancyId])) {
    $serviceFilter['vacancyId'] = $vacancyId;
}
$departmentId = (int) ($filterValues['DEPARTMENT_ID'] ?? 0);
if (isset($departmentItems[(string) $departmentId])) {
    $serviceFilter['departmentId'] = $departmentId;
}
$status = (string) ($filterValues['STATUS'] ?? '');
if (isset($statusItems[$status]) && $status !== '') {
    $serviceFilter['status'] = $status;
}
$mail = (string) ($filterValues['MAIL'] ?? '');
if (isset($mailItems[$mail]) && $mail !== '') {
    $serviceFilter['mail'] = $mail;
}
$createdBounds = AdminUiDateFilter::boundsAsDates($filterValues, 'CREATED_AT');
if ($createdBounds['from'] !== null) {
    $serviceFilter['dateFrom'] = $createdBounds['from']->format('Y-m-d');
}
if ($createdBounds['to'] !== null) {
    $serviceFilter['dateTo'] = $createdBounds['to']->format('Y-m-d');
}
$search = trim((string) ($filterValues['Q'] ?? ''));
if ($search !== '') {
    $serviceFilter['q'] = $search;
}

$notice = '';
$noticeType = '';
if ($ready) {
    $groupIds = $lAdmin->GroupAction();
    if (is_array($groupIds) && check_bitrix_sessid() && Access::canManage()) {
        $action = (string) ($_REQUEST['action'] ?? $_REQUEST['action_button'] ?? '');
        $statusMap = [
            'status_viewed' => ApplicationTable::STATUS_VIEWED,
            'status_invited' => ApplicationTable::STATUS_INVITED,
            'status_rejected' => ApplicationTable::STATUS_REJECTED,
        ];
        if (isset($statusMap[$action]) || $action === 'delete') {
            if ($action === 'delete' && !Access::canDelete()) {
                $notice = (string) Loc::getMessage('BELVEB_VACANCIES_ADM_ACCESS');
                $noticeType = 'ERROR';
            } else {
                $forAll = (($_REQUEST['action_target'] ?? '') === 'selected')
                    || (($_REQUEST['action_all_rows_' . $sTableID] ?? '') === 'Y');
                $ids = [];
                if ($forAll) {
                    $ids = AdminQuery::idsForAll($serviceFilter);
                } else {
                    foreach ($groupIds as $groupId) {
                        $groupId = (int) $groupId;
                        if ($groupId > 0) {
                            $ids[] = $groupId;
                        }
                    }
                }
                if (count($ids) > 1000) {
                    $notice = (string) Loc::getMessage('BELVEB_VACANCIES_ADM_NARROW');
                    $noticeType = 'ERROR';
                } else {
                    $actorId = (int) CurrentUser::get()->getId();
                    $done = 0;
                    $skipped = 0;
                    foreach ($ids as $id) {
                        try {
                            if ($action === 'delete') {
                                ApplicationService::delete($id, $actorId);
                            } else {
                                ApplicationService::setStatus($id, $statusMap[$action], $actorId);
                            }
                            $done++;
                        } catch (VacanciesException) {
                            $skipped++;
                        } catch (\Throwable $exception) {
                            \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
                            $skipped++;
                        }
                    }
                    LocalRedirect($APPLICATION->GetCurPageParam(
                        'done=' . $done . '&skipped=' . $skipped,
                        ['done', 'skipped', 'action', 'action_button']
                    ));
                }
            }
        }
    }
}

global $by, $order;
$sortBy = in_array((string) $by, ['ID', 'CREATED_AT', 'STATUS', 'SNAP_FULL_NAME', 'SNAP_VACANCY_NAME'], true)
    ? (string) $by
    : 'CREATED_AT';
$sortDir = strtoupper((string) $order) === 'ASC' ? 'ASC' : 'DESC';

$lAdmin->AddHeaders([
    ['id' => 'ID', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_ID'), 'sort' => 'ID', 'default' => true],
    ['id' => 'CREATED_AT', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_DATE'), 'sort' => 'CREATED_AT', 'default' => true],
    ['id' => 'VACANCY', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_VACANCY'), 'sort' => 'SNAP_VACANCY_NAME', 'default' => true],
    ['id' => 'APPLICANT', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_APPLICANT'), 'sort' => 'SNAP_FULL_NAME', 'default' => true],
    ['id' => 'CONTACTS', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_CONTACTS'), 'default' => true],
    ['id' => 'RESUME', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_RESUME'), 'default' => true],
    ['id' => 'STATUS', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_STATUS'), 'sort' => 'STATUS', 'default' => true],
    ['id' => 'MAIL', 'content' => Loc::getMessage('BELVEB_VACANCIES_ADM_COL_MAIL'), 'default' => true],
]);

if ($ready) {
    $nav = $lAdmin->getPageNavigation('belveb-vacancy-applications-nav');
    $pageSize = (int) $nav->getPageSize();
    if ($pageSize < 1) {
        $pageSize = 20;
    }
    if ($pageSize > 200) {
        $pageSize = 200;
    }
    $offset = max(0, (int) $nav->getOffset());
    try {
        $listed = AdminQuery::page($serviceFilter, [$sortBy => $sortDir], $offset, $pageSize);
    } catch (\Throwable $exception) {
        \AddMessage2Log($exception->getMessage(), 'belveb.vacancies');
        $listed = ['rows' => [], 'total' => 0];
    }
    $nav->setRecordCount((int) $listed['total']);
    if (method_exists($lAdmin, 'setNavigation')) {
        $lAdmin->setNavigation($nav, Loc::getMessage('BELVEB_VACANCIES_ADM_NAV'), false);
    }
    $iblockId = (int) Iblocks::vacanciesId();
    $confirm = CUtil::JSEscape((string) Loc::getMessage('BELVEB_VACANCIES_ADM_DELETE_CONFIRM'));
    $dash = AdminView::dash();
    foreach ($listed['rows'] as $item) {
        $id = (int) ($item['ID'] ?? 0);
        $card = 'belveb_vacancies_application.php?lang=' . LANGUAGE_ID . '&id=' . $id;
        $row = $lAdmin->AddRow($id, $item);
        $row->AddViewField('ID', '<a href="' . htmlspecialcharsbx($card) . '">' . $id . '</a>');
        $row->AddViewField('CREATED_AT', htmlspecialcharsbx(AdminView::formatDateTime($item['CREATED_AT'] ?? null)));

        $vacancyElementId = (int) ($item['VACANCY_ID'] ?? 0);
        $vacancy = $catalog[$vacancyElementId] ?? null;
        $vacancyName = htmlspecialcharsbx((string) ($item['SNAP_VACANCY_NAME'] ?? ''));
        if (is_array($vacancy)) {
            $edit = 'iblock_element_edit.php?IBLOCK_ID=' . $iblockId
                . '&type=' . Iblocks::TYPE_ID . '&ID=' . $vacancyElementId . '&lang=' . LANGUAGE_ID;
            $html = '<a href="' . htmlspecialcharsbx($edit) . '">' . $vacancyName . '</a>';
            if ($vacancy['active'] !== true) {
                $html .= ' (' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_UNPUBLISHED')) . ')';
            }
        } else {
            $html = $vacancyName . ' (' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_DELETED')) . ')';
        }
        $row->AddViewField('VACANCY', $html);

        $applicant = htmlspecialcharsbx((string) ($item['SNAP_FULL_NAME'] ?? ''));
        $position = trim((string) ($item['SNAP_POSITION'] ?? ''));
        $department = trim((string) ($item['SNAP_DEPARTMENT'] ?? ''));
        if ($position !== '') {
            $applicant .= '<br>' . htmlspecialcharsbx($position);
        }
        if ($department !== '') {
            $applicant .= '<br>' . htmlspecialcharsbx($department);
        }
        $row->AddViewField('APPLICANT', $applicant);

        $phone = trim((string) ($item['SNAP_PHONE'] ?? ''));
        $email = trim((string) ($item['SNAP_EMAIL'] ?? ''));
        $contacts = htmlspecialcharsbx($phone !== '' ? $phone : $dash);
        $contacts .= '<br>' . htmlspecialcharsbx($email !== '' ? $email : $dash);
        $row->AddViewField('CONTACTS', $contacts);

        $resumeId = (int) ($item['RESUME_FILE_ID'] ?? 0);
        if ($resumeId > 0) {
            $resume = 'belveb_vacancies_resume.php?lang=' . LANGUAGE_ID . '&id=' . $id;
            $row->AddViewField(
                'RESUME',
                '<a href="' . htmlspecialcharsbx($resume) . '">'
                . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_VACANCIES_ADM_DOWNLOAD')) . '</a>'
            );
        } else {
            $row->AddViewField('RESUME', htmlspecialcharsbx($dash));
        }
        $row->AddViewField('STATUS', htmlspecialcharsbx(AdminView::status((string) ($item['STATUS'] ?? ''))));
        $mailStatus = (string) ($item['MAIL_STATUS'] ?? '');
        $mailText = htmlspecialcharsbx(AdminView::mail($mailStatus));
        if ($mailStatus === ApplicationTable::MAIL_FAILED || $mailStatus === ApplicationTable::MAIL_SKIPPED) {
            $mailText = '<span style="color:#c00">' . $mailText . '</span>';
        }
        $row->AddViewField('MAIL', $mailText);

        $actions = [[
            'ICON' => 'view',
            'TEXT' => Loc::getMessage('BELVEB_VACANCIES_ADM_OPEN'),
            'ACTION' => $lAdmin->ActionRedirect($card),
        ]];
        if ($resumeId > 0) {
            $actions[] = [
                'TEXT' => Loc::getMessage('BELVEB_VACANCIES_ADM_DOWNLOAD'),
                'ACTION' => $lAdmin->ActionRedirect('belveb_vacancies_resume.php?lang=' . LANGUAGE_ID . '&id=' . $id),
            ];
        }
        if (Access::canDelete()) {
            $actions[] = [
                'ICON' => 'delete',
                'TEXT' => Loc::getMessage('BELVEB_VACANCIES_ADM_DELETE'),
                'ACTION' => "if(confirm('{$confirm}')) " . $lAdmin->ActionDoGroup($id, 'delete'),
            ];
        }
        $row->AddActions($actions);
    }
}

$groupActions = [
    'status_viewed' => Loc::getMessage('BELVEB_VACANCIES_ADM_STATUS_VIEWED'),
    'status_invited' => Loc::getMessage('BELVEB_VACANCIES_ADM_STATUS_INVITED'),
    'status_rejected' => Loc::getMessage('BELVEB_VACANCIES_ADM_STATUS_REJECTED'),
];
if (Access::canDelete()) {
    $groupActions['delete'] = Loc::getMessage('BELVEB_VACANCIES_ADM_DELETE');
}
$lAdmin->AddGroupActionTable($groupActions);
$context = [];
$iblockId = Iblocks::vacanciesId();
if ($iblockId !== null) {
    $context[] = [
        'TEXT' => Loc::getMessage('BELVEB_VACANCIES_ADM_VACANCIES'),
        'LINK' => 'iblock_element_admin.php?IBLOCK_ID=' . $iblockId
            . '&type=' . Iblocks::TYPE_ID . '&lang=' . LANGUAGE_ID,
    ];
}
$lAdmin->AddAdminContextMenu($context);
$lAdmin->CheckListMode();

$APPLICATION->SetTitle(Loc::getMessage('BELVEB_VACANCIES_ADM_LIST_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'ERROR',
        'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_STORAGE'),
    ]);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}
if (isset($_GET['done'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_GROUP_RESULT', [
            '#N#' => (string) (int) $_GET['done'],
            '#M#' => (string) (int) ($_GET['skipped'] ?? 0),
        ]),
    ]);
}
if (isset($_GET['deleted'])) {
    CAdminMessage::ShowMessage([
        'TYPE' => 'OK',
        'MESSAGE' => Loc::getMessage('BELVEB_VACANCIES_ADM_DELETED'),
    ]);
}
if ($notice !== '') {
    CAdminMessage::ShowMessage(['TYPE' => $noticeType !== '' ? $noticeType : 'ERROR', 'MESSAGE' => $notice]);
}
$lAdmin->DisplayFilter($filterFields);
$lAdmin->DisplayList();

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
