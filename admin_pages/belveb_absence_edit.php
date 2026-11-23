<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Belveb\Absence\AbsenceException;
use Belveb\Absence\Access;
use Belveb\Absence\AdminLog;
use Belveb\Absence\AdminQuery;
use Belveb\Absence\AdminView;
use Belveb\Absence\Enums;
use Belveb\Absence\Period;
use Belveb\Absence\Person;
use Belveb\Absence\RecordService;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Type\Date;

Loc::loadMessages(__FILE__);
Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . '/local/admin_pages/lang/ru/belveb_absence_list.php');
Loc::loadMessages($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/classes/Absence/AdminView.php');
Access::requirePage();

$actorId = (int) CurrentUser::get()->getId();
$ready = AdminQuery::ready();
$id = (int) ($_GET['ID'] ?? 0);
$row = null;
$storageError = false;
if ($ready && $id > 0) {
    try {
        $row = RecordService::get($id);
    } catch (AbsenceException $exception) {
        $storageError = $exception->storage;
        $row = null;
    }
}
$missing = $id > 0 && $row === null && !$storageError;
$creating = $row === null && $id < 1;
$sourceXml = is_array($row) ? Enums::xml((int) ($row['UF_SOURCE'] ?? 0)) : 'hr';
$locked = is_array($row) && $sourceXml === 'self' && !Access::isAdmin($actorId);

$day = static function (mixed $value): string {
    $date = Period::fromMixed($value);

    return $date instanceof Date ? $date->format('d.m.Y') : '';
};

$userId = $creating ? 0 : (int) ($row['UF_USER_ID'] ?? 0);
$type = $creating ? '' : Enums::xml((int) ($row['UF_TYPE'] ?? 0));
$typeTitle = $creating ? '' : (string) ($row['UF_TYPE_TITLE'] ?? '');
$start = $creating ? '' : $day($row['UF_DATE_FROM'] ?? null);
$end = $creating ? '' : $day($row['UF_DATE_TO'] ?? null);
$substitute = $creating ? 0 : (int) ($row['UF_SUBSTITUTE'] ?? 0);
$acting = $creating ? false : (int) ($row['UF_ACTING'] ?? 0) === 1;
$scope = '';
if (is_array($row) && (int) ($row['UF_SCOPE'] ?? 0) > 0) {
    $scope = Enums::xml((int) $row['UF_SCOPE']);
}
$scopeText = $creating ? '' : (string) ($row['UF_SCOPE_TEXT'] ?? '');
$orderNum = $creating ? '' : (string) ($row['UF_ORDER_NUM'] ?? '');
$orderDate = $creating ? '' : $day($row['UF_ORDER_DATE'] ?? null);
$orderText = $creating ? '' : (string) ($row['UF_ORDER_TEXT'] ?? '');
$active = $creating ? true : (!array_key_exists('UF_ACTIVE', $row) || $row['UF_ACTIVE'] === null || $row['UF_ACTIVE'] === '' || (int) $row['UF_ACTIVE'] !== 0);
$errors = [];

if ($ready && !$missing && !$locked && !$storageError && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $userId = (int) ($_POST['userId'] ?? 0);
    $type = trim((string) ($_POST['type'] ?? ''));
    $typeTitle = (string) ($_POST['typeTitle'] ?? '');
    $start = trim((string) ($_POST['start'] ?? ''));
    $end = trim((string) ($_POST['end'] ?? ''));
    $substitute = (int) ($_POST['substitute'] ?? 0);
    $acting = ($_POST['acting'] ?? '') === 'Y';
    $scope = trim((string) ($_POST['scope'] ?? ''));
    $scopeText = (string) ($_POST['scopeText'] ?? '');
    $orderNum = (string) ($_POST['orderNum'] ?? '');
    $orderDate = trim((string) ($_POST['orderDate'] ?? ''));
    $orderText = (string) ($_POST['orderText'] ?? '');
    $active = ($_POST['active'] ?? '') === 'Y';
    $op = (string) ($_POST['op'] ?? 'save');
    if ((int) ($_POST['ID'] ?? 0) !== $id) {
        $errors[] = (string) Loc::getMessage('BELVEB_ABSENCE_ADM_MISMATCH');
    } elseif (!check_bitrix_sessid()) {
        $errors[] = (string) Loc::getMessage('BELVEB_ABSENCE_ADM_SESSID');
    } elseif ($op === 'delete' && is_array($row)) {
        try {
            RecordService::delete($actorId, $id);
            AdminLog::add('BELVEB_ABSENCE_DELETE', $id, (int) $row['UF_USER_ID'], $actorId, ['delete']);
            LocalRedirect('belveb_absence_list.php?lang=' . LANGUAGE_ID . '&deleted=1&skipped=0');
        } catch (AbsenceException $exception) {
            $errors[] = AdminView::errorText($exception);
        } catch (\Throwable $exception) {
            \AddMessage2Log($exception->getMessage(), 'belveb.absence');
            $errors[] = AdminView::errorText(new AbsenceException(''));
        }
    } else {
        $startDate = Period::fromMixed($start);
        $endDate = Period::fromMixed($end);
        if ($startDate !== null && $endDate !== null && $endDate->getTimestamp() < $startDate->getTimestamp()) {
            $errors[] = (string) Loc::getMessage('BELVEB_ABSENCE_ADM_DATE_ORDER');
        }
        if ($errors === []) {
            $input = [
                'userId' => $userId,
                'type' => $type,
                'typeTitle' => $typeTitle,
                'start' => $start,
                'end' => $end,
                'substitute' => $substitute,
                'acting' => $acting,
                'scope' => $scope,
                'scopeText' => $scopeText,
                'orderNum' => $orderNum,
                'orderDate' => $orderDate,
                'orderText' => $orderText,
                'active' => $active,
            ];
            if (is_array($row)) {
                $input['typeCode'] = (string) ($row['UF_TYPE_CODE'] ?? '');
            }
            try {
                if ($creating) {
                    $createdId = RecordService::create($actorId, $input);
                    AdminLog::add('BELVEB_ABSENCE_CREATE', $createdId, $userId, $actorId, ['create']);
                } else {
                    $changed = [];
                    if ((int) $row['UF_USER_ID'] !== $userId) {
                        $changed[] = 'user';
                    }
                    if (Enums::xml((int) ($row['UF_TYPE'] ?? 0)) !== $type || (string) ($row['UF_TYPE_TITLE'] ?? '') !== trim($typeTitle)) {
                        $changed[] = 'type';
                    }
                    if ($day($row['UF_DATE_FROM'] ?? null) !== $start || $day($row['UF_DATE_TO'] ?? null) !== $end) {
                        $changed[] = 'dates';
                    }
                    if ((int) ($row['UF_SUBSTITUTE'] ?? 0) !== $substitute || ((int) ($row['UF_ACTING'] ?? 0) === 1) !== $acting) {
                        $changed[] = 'substitute';
                    }
                    if ($active !== (!array_key_exists('UF_ACTIVE', $row) || $row['UF_ACTIVE'] === null || (int) $row['UF_ACTIVE'] !== 0)) {
                        $changed[] = 'active';
                    }
                    RecordService::update($actorId, $id, $input);
                    AdminLog::add('BELVEB_ABSENCE_UPDATE', $id, $userId, $actorId, $changed);
                }
                LocalRedirect('belveb_absence_list.php?lang=' . LANGUAGE_ID . '&done=1');
            } catch (AbsenceException $exception) {
                $errors[] = AdminView::errorText($exception);
            } catch (\Throwable $exception) {
                \AddMessage2Log($exception->getMessage(), 'belveb.absence');
                $errors[] = AdminView::errorText(new AbsenceException(''));
            }
        }
    }
}

$people = Person::load([$userId, $substitute], 1);
$caption = static function (int $personId) use ($people): string {
    $person = $people[$personId] ?? null;
    if (!is_array($person)) {
        return $personId > 0 ? (string) Loc::getMessage('BELVEB_ABSENCE_ADM_MISSING', ['#ID#' => (string) $personId]) : '';
    }
    $parts = array_filter([
        (string) ($person['name'] ?? ''),
        (string) ($person['position'] ?? ''),
        (string) ($person['department'] ?? ''),
    ], static fn (string $part): bool => $part !== '');

    return implode(', ', $parts);
};

$APPLICATION->SetTitle(Loc::getMessage($creating ? 'BELVEB_ABSENCE_ADM_NEW_TITLE' : 'BELVEB_ABSENCE_ADM_EDIT_TITLE'));
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

if (!$ready || $storageError) {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => Loc::getMessage('BELVEB_ABSENCE_ADM_STORAGE')]);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}
if ($missing) {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => Loc::getMessage('BELVEB_ABSENCE_ADM_NOT_FOUND')]);
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
    return;
}
foreach ($errors as $error) {
    CAdminMessage::ShowMessage(['TYPE' => 'ERROR', 'MESSAGE' => $error]);
}
if ($sourceXml === 'up') {
    echo '<div class="adm-info-message-wrap"><div class="adm-info-message">'
        . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_UP_NOTE'))
        . '</div></div>';
}

$types = [
    'sick' => Loc::getMessage('BELVEB_ABSENCE_TYPE_SICK'),
    'vacation' => Loc::getMessage('BELVEB_ABSENCE_TYPE_VACATION'),
    'trip' => Loc::getMessage('BELVEB_ABSENCE_TYPE_TRIP'),
    'training' => Loc::getMessage('BELVEB_ABSENCE_TYPE_TRAINING'),
    'other' => Loc::getMessage('BELVEB_ABSENCE_TYPE_OTHER'),
];
$aTabs = [[
    'DIV' => 'edit',
    'TAB' => Loc::getMessage('BELVEB_ABSENCE_ADM_TAB'),
    'TITLE' => Loc::getMessage('BELVEB_ABSENCE_ADM_TAB'),
]];
$tabControl = new CAdminForm('belveb_absence_form', $aTabs);
$formName = $tabControl->GetFormName();
$action = $APPLICATION->GetCurPage() . '?lang=' . LANGUAGE_ID . ($id > 0 ? '&ID=' . $id : '');
$tabControl->BeginEpilogContent();
echo bitrix_sessid_post();
if ($id > 0) {
    echo '<input type="hidden" name="ID" value="' . $id . '">';
}
$tabControl->EndEpilogContent();
$tabControl->Begin(['FORM_ACTION' => $action]);
$tabControl->BeginNextFormTab();

$field = static function (string $label, string $html) use ($tabControl): void {
    $tabControl->BeginCustomField($label, $label);
    echo '<tr><td width="40%">' . htmlspecialcharsbx($label) . '</td><td>' . $html . '</td></tr>';
    $tabControl->EndCustomField($label);
};

if ($locked) {
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_USER'), htmlspecialcharsbx($caption($userId)));
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_TYPE'), htmlspecialcharsbx(AdminView::typeName((string) ($types[$type] ?? $type), $typeTitle)));
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_START'), htmlspecialcharsbx($start));
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_END'), htmlspecialcharsbx($end));
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_SUBSTITUTE'), htmlspecialcharsbx($substitute > 0 ? $caption($substitute) : (string) Loc::getMessage('BELVEB_ABSENCE_ADM_NONE')));
} else {
    $userHtml = '<div id="belveb-absence-user-label">' . htmlspecialcharsbx($caption($userId)) . '</div>';
    $userHtml .= '<input type="hidden" name="userId" id="belveb-absence-user" value="' . $userId . '">';
    $userHtml .= '<input type="text" id="belveb-absence-user-q" autocomplete="off" placeholder="' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_SEARCH')) . '">';
    $userHtml .= '<div id="belveb-absence-user-results" style="position:relative"></div>';
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_USER'), $userHtml);

    $typeHtml = '<select name="type" id="belveb-absence-type">';
    $typeHtml .= '<option value="">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_CHOOSE')) . '</option>';
    foreach ($types as $xml => $label) {
        $typeHtml .= '<option value="' . htmlspecialcharsbx($xml) . '"' . ($type === $xml ? ' selected' : '') . '>' . htmlspecialcharsbx((string) $label) . '</option>';
    }
    $typeHtml .= '</select>';
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_TYPE'), $typeHtml);
    $field(
        (string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_TITLE'),
        '<input type="text" name="typeTitle" id="belveb-absence-title" maxlength="100" size="40" value="' . htmlspecialcharsbx($typeTitle) . '">'
    );
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_START'), CalendarDate('start', $start, $formName));
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_END'), CalendarDate('end', $end, $formName));
    $substituteHtml = '<div id="belveb-absence-sub-label">' . htmlspecialcharsbx($substitute > 0 ? $caption($substitute) : (string) Loc::getMessage('BELVEB_ABSENCE_ADM_NONE')) . '</div>';
    $substituteHtml .= '<input type="hidden" name="substitute" id="belveb-absence-sub" value="' . $substitute . '">';
    $substituteHtml .= '<input type="text" id="belveb-absence-sub-q" autocomplete="off" placeholder="' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_SEARCH')) . '"> ';
    $substituteHtml .= '<button type="button" id="belveb-absence-sub-clear">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_CLEAR')) . '</button>';
    $substituteHtml .= '<div id="belveb-absence-sub-results"></div>';
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_SUBSTITUTE'), $substituteHtml);
    $field(
        (string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_ACTING'),
        '<input type="checkbox" name="acting" id="belveb-absence-acting" value="Y"' . ($acting ? ' checked' : '') . '>'
    );
    $scopeHtml = '<select name="scope" id="belveb-absence-scope">';
    $scopeHtml .= '<option value="">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_SCOPE_NONE')) . '</option>';
    $scopeHtml .= '<option value="full"' . ($scope === 'full' ? ' selected' : '') . '>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_SCOPE_FULL')) . '</option>';
    $scopeHtml .= '<option value="partial"' . ($scope === 'partial' ? ' selected' : '') . '>' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_SCOPE_PARTIAL')) . '</option>';
    $scopeHtml .= '</select>';
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_SCOPE'), $scopeHtml);
    $field(
        (string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_DUTIES'),
        '<textarea name="scopeText" id="belveb-absence-duties" rows="3" cols="50">' . htmlspecialcharsbx($scopeText) . '</textarea>'
    );
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_ORDER_NUM'), '<input type="text" name="orderNum" maxlength="50" size="20" value="' . htmlspecialcharsbx($orderNum) . '">');
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_ORDER_DATE'), CalendarDate('orderDate', $orderDate, $formName));
    $field((string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_ORDER_TEXT'), '<textarea name="orderText" rows="3" cols="50">' . htmlspecialcharsbx($orderText) . '</textarea>');
    $field(
        (string) Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_ACTIVE'),
        '<input type="checkbox" name="active" value="Y"' . ($active ? ' checked' : '') . '>'
    );
}

if (is_array($row)) {
    $tabControl->AddViewField('SOURCE', Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_SOURCE'), htmlspecialcharsbx(AdminView::sourceName($sourceXml)));
    $tabControl->AddViewField('TAB', Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_TAB'), htmlspecialcharsbx((string) ($row['UF_TAB_NUMBER'] ?? '')));
    $tabControl->AddViewField('EXTERNAL', Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_EXTERNAL'), htmlspecialcharsbx((string) ($row['UF_EXTERNAL_ID'] ?? '')));
    $created = (int) ($row['UF_CREATED_BY'] ?? 0) . ', ' . AdminView::moment($row['UF_DATE_CREATE'] ?? null);
    $updatedBy = (int) ($row['UF_UPDATED_BY'] ?? 0);
    $updated = ($updatedBy > 0 ? (string) $updatedBy : '') . ' ' . AdminView::moment($row['UF_DATE_UPDATE'] ?? null);
    $tabControl->AddViewField('CREATED', Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_CREATED'), htmlspecialcharsbx($created));
    $tabControl->AddViewField('UPDATED', Loc::getMessage('BELVEB_ABSENCE_ADM_FIELD_UPDATED'), htmlspecialcharsbx(trim($updated)));
}

$buttons = '<a class="adm-btn" href="belveb_absence_list.php?lang=' . LANGUAGE_ID . '">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_BACK')) . '</a> ';
if (!$locked) {
    $buttons = '<button type="submit" class="adm-btn-save" name="op" value="save">' . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_SAVE')) . '</button> ' . $buttons;
    if (is_array($row)) {
        $buttons .= '<button type="submit" name="op" value="delete" id="belveb-absence-delete" style="float:right">'
            . htmlspecialcharsbx((string) Loc::getMessage('BELVEB_ABSENCE_ADM_DELETE')) . '</button>';
    }
}
$tabControl->Buttons(['btnSave' => false, 'btnApply' => false, 'btnCancel' => false], $buttons);
$tabControl->Show();

if (!$locked) {
    $searchUrl = 'belveb_absence_user_search.php?lang=' . LANGUAGE_ID;
    $none = (string) Loc::getMessage('BELVEB_ABSENCE_ADM_NONE');
    $confirm = (string) Loc::getMessage('BELVEB_ABSENCE_ADM_DELETE_CONFIRM', ['#NAME#' => $caption($userId)]);
    ?>
<script>
(function () {
    var searchUrl = <?= CUtil::PhpToJSObject($searchUrl) ?>;
    var sessid = <?= CUtil::PhpToJSObject(bitrix_sessid()) ?>;
    var none = <?= CUtil::PhpToJSObject($none) ?>;
    var confirmText = <?= CUtil::PhpToJSObject($confirm) ?>;
    function bind(queryId, resultId, hiddenId, labelId) {
        var input = document.getElementById(queryId);
        var results = document.getElementById(resultId);
        var hidden = document.getElementById(hiddenId);
        var label = document.getElementById(labelId);
        if (!input || !results || !hidden || !label) {
            return;
        }
        var timer = null;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var query = input.value.trim();
            results.textContent = '';
            if (query.length < 2) {
                return;
            }
            timer = setTimeout(function () {
                var url = searchUrl + '&q=' + encodeURIComponent(query) + '&sessid=' + encodeURIComponent(sessid);
                fetch(url, {credentials: 'same-origin'}).then(function (response) {
                    return response.json();
                }).then(function (data) {
                    results.textContent = '';
                    (data.items || []).forEach(function (item) {
                        var button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = item.name;
                        button.addEventListener('click', function () {
                            hidden.value = String(item.id);
                            label.textContent = item.name;
                            input.value = '';
                            results.textContent = '';
                            document.dispatchEvent(new Event('belveb-absence-picked'));
                        });
                        results.appendChild(button);
                    });
                }).catch(function () {
                    results.textContent = '';
                });
            }, 250);
        });
    }
    bind('belveb-absence-user-q', 'belveb-absence-user-results', 'belveb-absence-user', 'belveb-absence-user-label');
    bind('belveb-absence-sub-q', 'belveb-absence-sub-results', 'belveb-absence-sub', 'belveb-absence-sub-label');
    var clear = document.getElementById('belveb-absence-sub-clear');
    var sub = document.getElementById('belveb-absence-sub');
    var acting = document.getElementById('belveb-absence-acting');
    var scope = document.getElementById('belveb-absence-scope');
    function toggleSubstitute() {
        var chosen = sub && sub.value !== '' && sub.value !== '0';
        if (acting) {
            acting.disabled = !chosen;
            if (!chosen) {
                acting.checked = false;
            }
        }
        if (scope) {
            scope.disabled = !chosen;
        }
    }
    if (clear && sub) {
        clear.addEventListener('click', function () {
            sub.value = '0';
            var label = document.getElementById('belveb-absence-sub-label');
            if (label) {
                label.textContent = none;
            }
            toggleSubstitute();
        });
    }
    document.addEventListener('belveb-absence-picked', toggleSubstitute);
    toggleSubstitute();
    var title = document.getElementById('belveb-absence-title');
    var type = document.getElementById('belveb-absence-type');
    function toggleTitle() {
        if (!title) {
            return;
        }
        title.parentElement.parentElement.style.display = type && type.value === 'other' ? '' : 'none';
    }
    if (type) {
        type.addEventListener('change', toggleTitle);
    }
    toggleTitle();
    var remove = document.getElementById('belveb-absence-delete');
    if (remove) {
        remove.addEventListener('click', function (event) {
            if (!window.confirm(confirmText)) {
                event.preventDefault();
            }
        });
    }
    var form = document.getElementById('belveb_absence_form_form') || document.forms.belveb_absence_form;
    if (form) {
        form.addEventListener('submit', function (event) {
            if (event.submitter && event.submitter.value === 'delete') {
                return;
            }
            var startInput = form.elements.start;
            var endInput = form.elements.end;
            if (!startInput || !endInput || startInput.value === '' || endInput.value === '') {
                return;
            }
            var parts = function (value) {
                var bits = value.split('.');
                return bits.length === 3 ? bits[2] + bits[1] + bits[0] : value;
            };
            if (parts(endInput.value) < parts(startInput.value)) {
                event.preventDefault();
                window.alert(<?= CUtil::PhpToJSObject((string) Loc::getMessage('BELVEB_ABSENCE_ADM_DATE_ORDER')) ?>);
            }
        });
    }
})();
</script>
    <?php
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
