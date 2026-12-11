<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Motivation\CatalogInstaller;
use Belveb\Motivation\CrmLists;
use Belveb\Motivation\Form;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class MotivationCampaignComponent extends CBitrixComponent implements Controllerable, Errorable
{
    private ErrorCollection $errors;

    private Form $form;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
        $this->form = new Form();
    }

    public function configureActions(): array
    {
        return [
            'submit' => [
                'prefilters' => [
                    new Authentication(),
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
            'sync' => [
                'prefilters' => [
                    new Authentication(),
                    new HttpMethod([HttpMethod::METHOD_POST]),
                    new Csrf(),
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function listKeysSignedParameters(): array
    {
        return ['SHOW', 'REQUIRED', 'LOG', 'CRM_ENTITY_TYPE_ID'];
    }

    /**
     * @return list<Error>
     */
    public function getErrors(): array
    {
        return $this->errors->toArray();
    }

    public function getErrorByCode($code): ?Error
    {
        return $this->errors->getErrorByCode($code);
    }

    public function executeComponent(): void
    {
        global $USER, $APPLICATION;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            $APPLICATION->AuthForm((string) Loc::getMessage('BELVEB_MOTIVATION_AUTH'));

            return;
        }

        CrmLists::keep(
            (string) ($this->arParams['CRM_REST'] ?? ''),
            (int) ($this->arParams['CRM_ENTITY_TYPE_ID'] ?? 0)
        );
        $shown = $this->codes('SHOW', $this->form->shownByDefault());
        $required = $this->requiredCodes($shown);
        $places = $this->places();
        $this->arResult = [
            'SIGNED' => $this->getSignedParameters(),
            'USER_ID' => (int) $USER->GetID(),
            'DOCUMENT' => $this->document($this->arParams['CONDITIONS'] ?? ''),
            'EMPLOYEE' => $this->employee((int) $USER->GetID()),
            'SHOWN' => $shown,
            'REQUIRED' => $required,
            'SECTIONS' => $this->sections($shown, $required),
            'REGIONS' => $places['regions'],
            'LISTS' => [
                'employee_department' => $this->form->choices('employee_department'),
                'product' => $this->form->choices('product'),
                'office' => $this->form->choices('office'),
            ],
            'CHOICES' => [
                'client_segment' => $this->form->choices('client_segment'),
            ],
        ];
        $this->includeComponentTemplate();
    }

    /**
     * @return array{counts: array<string, int>, syncedAt: string}|null
     */
    public function syncAction(string $webhook = '', string $entityTypeId = ''): ?array
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAdmin() !== true) {
            $this->errors->setError(new Error((string) Loc::getMessage('BELVEB_MOTIVATION_SYNC_ACCESS'), 'access'));

            return null;
        }
        try {
            $result = CrmLists::sync($webhook, (int) $entityTypeId);
            CrmLists::keep($webhook, (int) $entityTypeId);

            return $result;
        } catch (\RuntimeException $exception) {
            $this->errors->setError(new Error($exception->getMessage(), 'sync'));

            return null;
        }
    }

    /**
     * @return array{id: int}|null
     */
    public function submitAction(string $payload = ''): ?array
    {
        global $USER;

        $userId = is_object($USER) ? (int) $USER->GetID() : 0;
        $raw = json_decode($payload, true);
        if (!is_array($raw) || $userId <= 0) {
            $this->errors->setError(new Error((string) Loc::getMessage('BELVEB_MOTIVATION_INVALID'), 'invalid'));

            return null;
        }

        $shown = $this->codes('SHOW', $this->form->shownByDefault());
        $required = $this->requiredCodes($shown);
        $clean = $this->clean($raw, $shown, $this->employee($userId));
        $error = $this->invalid($clean, $shown, $required);
        if ($error !== '') {
            $this->logSubmit('invalid', 0, $clean, $error);
            $this->errors->setError(new Error($error, 'invalid'));

            return null;
        }

        $id = $this->store($clean, $userId);
        if ($id <= 0) {
            $this->logSubmit('local_save_failed', 0, $clean, '');
            $this->errors->setError(new Error((string) Loc::getMessage('BELVEB_MOTIVATION_SAVE_ERROR'), 'save'));

            return null;
        }

        $this->logSubmit('local_saved', $id, $clean, '');
        $entity = (int) ($this->arParams['CRM_ENTITY_TYPE_ID'] ?? 0);
        if ($entity <= 0) {
            $entity = CrmLists::entityTypeId();
        }
        try {
            $crmId = CrmLists::addItem(CrmLists::webhook(), $entity, $clean);
        } catch (\RuntimeException $exception) {
            $this->logCrm($id, $clean, 0, $exception, $entity);
            $this->errors->setError(new Error($exception->getMessage(), 'crm'));

            return null;
        }
        $this->forgetPending();
        $this->logCrm($id, $clean, $crmId, null, $entity);

        return ['id' => $id];
    }

    /**
     * @param array<string, string> $clean
     */
    private function logSubmit(string $stage, int $localId, array $clean, string $field): void
    {
        if (($this->arParams['LOG'] ?? 'N') !== 'Y') {
            return;
        }
        $flags = [];
        foreach ($clean as $code => $value) {
            $flags[] = $code . '=' . ($value === '' ? 'empty' : 'filled');
        }
        $line = sprintf(
            '// %s stage=%s local_id=%d field=%s fields=%s',
            date('Y-m-d H:i:s'),
            $stage,
            $localId,
            $field,
            implode(',', $flags)
        );
        $this->appendLog($line);
    }

    /**
     * @param array<string, string> $clean
     */
    private function logCrm(int $localId, array $clean, int $crmId, ?\RuntimeException $error, int $entity): void
    {
        if (($this->arParams['LOG'] ?? 'N') !== 'Y') {
            return;
        }
        if ($error instanceof \Belveb\Motivation\CrmFailure) {
            $diagnostic = $error->logText();
        } elseif ($error !== null) {
            $diagnostic = 'status=- bitrix=- description="-" detail="' . $error->getMessage() . '"';
        } else {
            $diagnostic = 'status=200 bitrix=- description="-" detail="-"';
        }
        $line = sprintf(
            '// %s stage=crm_result local_id=%d crm_id=%d entity=%d webhook=%s http=%s method=crm.item.add useOriginalUfNames=Y categoryId=default archived=skipped %s sent=%s %s',
            date('Y-m-d H:i:s'),
            $localId,
            $crmId,
            $entity,
            CrmLists::webhook() === '' ? 'missing' : 'present',
            $crmId > 0 ? 'sent' : 'error',
            $diagnostic,
            CrmLists::itemShape($clean),
            CrmLists::itemReport($clean)
        );
        $this->appendLog($line);
    }

    private function appendLog(string $line): void
    {
        $path = dirname(__FILE__) . '/logs/submit-log.php';
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            return;
        }
        if (!is_file($path)) {
            file_put_contents($path, "<?php\nhttp_response_code(404);\nexit;\n", LOCK_EX);
        }
        file_put_contents($path, $line . "\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * @param list<string> $shown
     * @return list<string>
     */
    private function requiredCodes(array $shown): array
    {
        $required = array_values(array_intersect($this->codes('REQUIRED', $this->form->requiredByDefault()), $shown));
        $fields = $this->form->fields();

        return array_values(array_filter(
            $required,
            static fn (string $code): bool => ($fields[$code]['type'] ?? '') !== 'readonly'
        ));
    }

    /**
     * @param list<string> $fallback
     * @return list<string>
     */
    private function codes(string $param, array $fallback): array
    {
        $value = $this->arParams[$param] ?? null;
        if ($value === null || $value === '' || $value === []) {
            $value = $fallback;
        }
        if (!is_array($value)) {
            $value = [$value];
        }
        $known = array_keys($this->form->fields());

        return array_values(array_intersect(array_map('strval', $value), $known));
    }

    /**
     * @param list<string> $shown
     * @param list<string> $required
     * @return list<array{code: string, title: string, note: string, fields: list<array<string, mixed>>}>
     */
    private function sections(array $shown, array $required): array
    {
        $grouped = [];
        foreach ($this->form->fields() as $code => $field) {
            if (!in_array($code, $shown, true)) {
                continue;
            }
            $section = $field['section'];
            if (!isset($grouped[$section])) {
                $grouped[$section] = [
                    'code' => $section,
                    'title' => $this->form->sectionTitle($section),
                    'note' => $this->form->sectionNote($section),
                    'fields' => [],
                ];
            }
            $grouped[$section]['fields'][] = [
                'code' => $code,
                'type' => $field['type'],
                'label' => $this->form->label($code),
                'required' => in_array($code, $required, true),
                'optional' => $field['optional'] && !in_array($code, $required, true),
            ];
        }

        $ordered = [];
        foreach ($this->form->sections() as $section) {
            if (isset($grouped[$section])) {
                $ordered[] = $grouped[$section];
            }
        }

        return $ordered;
    }

    /**
     * @return array{name: string, number: string, department: string, position: string}
     */
    private function employee(int $userId): array
    {
        $row = \CUser::GetByID($userId)->Fetch();
        if (!is_array($row)) {
            return ['name' => '', 'number' => '', 'department' => '', 'position' => ''];
        }
        $name = trim(implode(' ', array_filter([
            trim((string) ($row['LAST_NAME'] ?? '')),
            trim((string) ($row['NAME'] ?? '')),
            trim((string) ($row['SECOND_NAME'] ?? '')),
        ], static fn (string $part): bool => $part !== '')));

        return [
            'name' => $name,
            'number' => trim((string) ($row['UF_TABEL_NUM'] ?? '')),
            'department' => trim((string) ($row['WORK_DEPARTMENT'] ?? '')),
            'position' => trim((string) ($row['WORK_POSITION'] ?? '')),
        ];
    }

    /**
     * @return array{regions: list<array<string, mixed>>}
     */
    private function places(): array
    {
        $empty = ['regions' => []];
        if (!Loader::includeModule('iblock')) {
            return $empty;
        }
        $iblock = \CIBlock::GetList([], [
            'TYPE' => CatalogInstaller::TYPE_ID,
            'CODE' => CatalogInstaller::OFFICES_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($iblock)) {
            return $empty;
        }
        $iblockId = (int) $iblock['ID'];
        $regions = [];
        $sections = \CIBlockSection::GetList(
            ['LEFT_MARGIN' => 'ASC', 'SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N'],
            false,
            ['ID', 'NAME', 'DEPTH_LEVEL', 'IBLOCK_SECTION_ID', 'SORT']
        );
        while ($row = $sections->Fetch()) {
            $id = (int) $row['ID'];
            if ((int) $row['DEPTH_LEVEL'] === 1) {
                $regions[$id] = ['name' => (string) $row['NAME'], 'cities' => []];
                continue;
            }
            $parent = (int) $row['IBLOCK_SECTION_ID'];
            if (!isset($regions[$parent])) {
                continue;
            }
            $regions[$parent]['cities'][] = [
                'id' => $id,
                'name' => (string) $row['NAME'],
            ];
        }

        return ['regions' => array_values($regions)];
    }

    /**
     * @return array{src: string, name: string, size: string}|null
     */
    private function document(mixed $param): ?array
    {
        $file = null;
        if (is_array($param)) {
            $id = (int) ($param['ID'] ?? $param['id'] ?? 0);
            if ($id > 0) {
                $loaded = \CFile::GetFileArray($id);
                $file = is_array($loaded) ? $loaded : null;
            }
        } elseif (is_numeric($param) && (int) $param > 0) {
            $loaded = \CFile::GetFileArray((int) $param);
            $file = is_array($loaded) ? $loaded : null;
        } elseif (is_string($param) && $param !== '' && !str_contains($param, '..')) {
            $relative = str_starts_with($param, '/') ? $param : '/' . $param;
            $absolute = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '') . $relative;
            if (is_file($absolute)) {
                $file = [
                    'SRC' => $relative,
                    'FILE_SIZE' => (int) filesize($absolute),
                    'ORIGINAL_NAME' => basename($absolute),
                ];
            }
        }
        if ($file === null || (string) ($file['SRC'] ?? '') === '') {
            return null;
        }

        return [
            'src' => (string) $file['SRC'],
            'name' => (string) ($file['ORIGINAL_NAME'] ?: $file['FILE_NAME'] ?? ''),
            'size' => $this->size((int) ($file['FILE_SIZE'] ?? 0)),
        ];
    }

    private function size(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return str_replace('.', ',', number_format($bytes / 1048576, 1, '.', '')) . ' МБ';
        }
        if ($bytes >= 1024) {
            return str_replace('.', ',', number_format($bytes / 1024, 0, '.', '')) . ' КБ';
        }

        return $bytes . ' Б';
    }

    /**
     * @param array<string, mixed> $raw
     * @param list<string> $shown
     * @param array{name: string, number: string, department: string, position: string} $employee
     * @return array<string, string>
     */
    private function clean(array $raw, array $shown, array $employee): array
    {
        $text = static function (mixed $value, int $limit): string {
            $value = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $value) ?? '');

            return mb_substr($value, 0, $limit);
        };
        $enum = static function (mixed $value): string {
            return preg_replace('/\D+/', '', (string) $value) ?? '';
        };
        $clean = [
            'employee_name' => $employee['name'],
            'employee_number' => $employee['number'],
            'employee_department' => $enum($raw['employee_department'] ?? ''),
            'employee_position' => $employee['position'],
            'client_unp' => preg_replace('/\D+/', '', (string) ($raw['client_unp'] ?? '')) ?? '',
            'client_city' => $text($raw['client_city'] ?? '', 80),
            'client_segment' => $enum($raw['client_segment'] ?? ''),
            'contact_person' => $text($raw['contact_person'] ?? '', 150),
            'contact_phone' => preg_replace('/\D+/', '', (string) ($raw['contact_phone'] ?? '')) ?? '',
            'product' => $enum($raw['product'] ?? ''),
            'office' => $enum($raw['office'] ?? ''),
            'manager_name' => $text($raw['manager_name'] ?? '', 150),
        ];
        foreach (array_keys($clean) as $code) {
            if (!in_array($code, $shown, true)) {
                $clean[$code] = '';
            }
        }

        return $clean;
    }

    /**
     * @param array<string, string> $clean
     * @param list<string> $shown
     * @param list<string> $required
     */
    private function invalid(array $clean, array $shown, array $required): string
    {
        $known = static function (Form $form, string $code, string $value): bool {
            return $value !== '' && array_key_exists($value, $form->options($code));
        };
        foreach ($required as $code) {
            $value = $clean[$code] ?? '';
            $ok = match ($code) {
                'client_unp' => preg_match('/^[1-9]\d{8}$/', $value) === 1,
                'client_city' => $this->cityExists($value),
                'employee_department', 'client_segment', 'product', 'office' => $known($this->form, $code, $value),
                'contact_phone' => preg_match('/^375\d{9}$/', $value) === 1,
                default => $value !== '',
            };
            if (!$ok) {
                return $this->form->label($code);
            }
        }
        foreach (['employee_department', 'client_segment', 'product', 'office'] as $code) {
            $value = $clean[$code] ?? '';
            if (in_array($code, $shown, true) && $value !== '' && !$known($this->form, $code, $value)) {
                return $this->form->label($code);
            }
        }
        if (in_array('client_unp', $shown, true) && $clean['client_unp'] !== '' && preg_match('/^[1-9]\d{8}$/', $clean['client_unp']) !== 1) {
            return $this->form->label('client_unp');
        }
        if (in_array('contact_phone', $shown, true) && $clean['contact_phone'] !== '' && preg_match('/^375\d{9}$/', $clean['contact_phone']) !== 1) {
            return $this->form->label('contact_phone');
        }
        if (in_array('client_city', $shown, true) && $clean['client_city'] !== '' && !$this->cityExists($clean['client_city'])) {
            return $this->form->label('client_city');
        }

        return '';
    }

    private function cityExists(string $name): bool
    {
        if ($name === '' || !Loader::includeModule('iblock')) {
            return false;
        }
        $iblock = $this->officesId();
        if ($iblock <= 0) {
            return false;
        }
        $row = \CIBlockSection::GetList([], [
            'IBLOCK_ID' => $iblock,
            'NAME' => $name,
            'DEPTH_LEVEL' => 2,
            'ACTIVE' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ], false, ['ID'])->Fetch();

        return is_array($row);
    }

    /**
     * @param array<string, string> $clean
     */
    private function store(array $clean, int $userId): int
    {
        if (!Loader::includeModule('iblock')) {
            return 0;
        }
        $found = \CIBlock::GetList([], [
            'TYPE' => CatalogInstaller::TYPE_ID,
            'CODE' => CatalogInstaller::REQUESTS_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();
        if (!is_array($found)) {
            return 0;
        }
        $iblockId = (int) $found['ID'];
        $map = [
            'EMPLOYEE_NAME' => $clean['employee_name'],
            'EMPLOYEE_NUMBER' => $clean['employee_number'],
            'EMPLOYEE_DEPARTMENT' => $clean['employee_department'],
            'EMPLOYEE_POSITION' => $clean['employee_position'],
            'CLIENT_UNP' => $clean['client_unp'],
            'CLIENT_CITY' => $clean['client_city'],
            'CLIENT_SEGMENT' => $clean['client_segment'],
            'CONTACT_PERSON' => $clean['contact_person'],
            'CONTACT_PHONE' => $clean['contact_phone'],
            'PRODUCT' => $clean['product'],
            'OFFICE' => $clean['office'],
            'MANAGER_NAME' => $clean['manager_name'],
        ];
        $name = 'Заявка ' . ($clean['client_unp'] !== '' ? $clean['client_unp'] : date('d.m.Y H:i'));
        $existing = $this->pendingId($userId, $clean);
        $element = new \CIBlockElement();
        if ($existing > 0 && $this->requestExists($iblockId, $existing)) {
            $element->Update($existing, ['NAME' => $name]);
            \CIBlockElement::SetPropertyValuesEx($existing, $iblockId, $map);

            return $existing;
        }
        $id = (int) $element->Add([
            'IBLOCK_ID' => $iblockId,
            'ACTIVE' => 'Y',
            'NAME' => $name,
            'PROPERTY_VALUES' => $map,
        ]);
        if ($id > 0) {
            $this->rememberPending($userId, $clean, $id);
        }

        return $id;
    }

    /**
     * @param array<string, string> $clean
     */
    private function pendingId(int $userId, array $clean): int
    {
        $stored = \Bitrix\Main\Application::getInstance()->getSession()->get('BELVEB_MOTIVATION_PENDING');
        if (!is_array($stored) || (int) ($stored['user'] ?? 0) !== $userId) {
            return 0;
        }
        if ((string) ($stored['key'] ?? '') !== $this->pendingKey($clean)) {
            return 0;
        }

        return (int) ($stored['id'] ?? 0);
    }

    /**
     * @param array<string, string> $clean
     */
    private function rememberPending(int $userId, array $clean, int $id): void
    {
        \Bitrix\Main\Application::getInstance()->getSession()->set('BELVEB_MOTIVATION_PENDING', [
            'user' => $userId,
            'key' => $this->pendingKey($clean),
            'id' => $id,
        ]);
    }

    private function forgetPending(): void
    {
        \Bitrix\Main\Application::getInstance()->getSession()->remove('BELVEB_MOTIVATION_PENDING');
    }

    /**
     * @param array<string, string> $clean
     */
    private function pendingKey(array $clean): string
    {
        ksort($clean);

        return hash('sha256', implode("\n", $clean));
    }

    private function requestExists(int $iblockId, int $id): bool
    {
        $row = \CIBlockElement::GetList([], [
            'ID' => $id,
            'IBLOCK_ID' => $iblockId,
            'CHECK_PERMISSIONS' => 'N',
        ], false, false, ['ID'])->Fetch();

        return is_array($row);
    }

    private function officesId(): int
    {
        $found = \CIBlock::GetList([], [
            'TYPE' => CatalogInstaller::TYPE_ID,
            'CODE' => CatalogInstaller::OFFICES_CODE,
            'CHECK_PERMISSIONS' => 'N',
        ])->Fetch();

        return is_array($found) ? (int) $found['ID'] : 0;
    }
}
