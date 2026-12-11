<?php

namespace Belveb\Motivation;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Web\HttpClient;
use Bitrix\Main\Web\Json;
use RuntimeException;

/**
 * Enumeration lists of the campaign smart process.
 * Values are loaded from Bitrix24 and stored in site options.
 */
final class CrmLists
{
    public const MODULE_ID = 'belveb.motivation';

    public const DEFAULT_ENTITY = 1144;

    /**
     * Form field => user field of smart process 1144.
     * Title is used when the field code on the portal differs.
     *
     * @var array<string, array{code: string, title: string}>
     */
    private const FIELDS = [
        'employee_department' => [
            'code' => 'UF_CRM_77_1750742397',
            'title' => 'Структурное подразделение сотрудника',
        ],
        'client_segment' => [
            'code' => 'UF_CRM_77_1749545001',
            'title' => 'Сегмент',
        ],
        'product' => [
            'code' => 'UF_CRM_77_1749545083',
            'title' => 'Интерес (продукты) клиента',
        ],
        'office' => [
            'code' => 'UF_CRM_77_1749548011',
            'title' => 'Сервисный офис для обслуживания',
        ],
    ];

    /**
     * Form field => field of crm.item.add. Values are not logged.
     *
     * @var array<string, array{code: string, kind: string}>
     */
    private const ITEM = [
        'employee_name' => ['code' => 'UF_CRM_77_1749544564', 'kind' => 'string'],
        'employee_number' => ['code' => 'UF_CRM_77_1749545571', 'kind' => 'string'],
        'employee_department' => ['code' => 'UF_CRM_77_1750742397', 'kind' => 'enum'],
        'employee_position' => ['code' => 'UF_CRM_77_1749544975', 'kind' => 'string'],
        'client_unp' => ['code' => 'UF_CRM_77_1749546487', 'kind' => 'number'],
        'client_city' => ['code' => 'UF_CRM_77_1749545188', 'kind' => 'string'],
        'client_segment' => ['code' => 'UF_CRM_77_1749545001', 'kind' => 'enum'],
        'contact_person' => ['code' => 'UF_CRM_77_1749545050', 'kind' => 'archived'],
        'contact_phone' => ['code' => 'UF_CRM_77_1749545069', 'kind' => 'archived'],
        'product' => ['code' => 'UF_CRM_77_1749545083', 'kind' => 'enum'],
        'office' => ['code' => 'UF_CRM_77_1749548011', 'kind' => 'enum'],
        'manager_name' => ['code' => 'UF_CRM_77_1749548432', 'kind' => 'string'],
    ];

    public function __construct()
    {
        Loc::loadMessages(__FILE__);
    }

    /**
     * Saves a non-empty webhook and entity id only when the value changed.
     * An empty webhook does not erase the stored one.
     */
    public static function keep(string $webhook, int $entityTypeId): void
    {
        $webhook = self::normalize($webhook);
        if ($webhook !== '' && $webhook !== self::webhook()) {
            Option::set(self::MODULE_ID, 'webhook', $webhook);
        }
        if ($entityTypeId > 0 && (string) $entityTypeId !== (string) Option::get(self::MODULE_ID, 'entity_type_id', '')) {
            Option::set(self::MODULE_ID, 'entity_type_id', (string) $entityTypeId);
        }
    }

    public static function webhook(): string
    {
        return self::normalize((string) Option::get(self::MODULE_ID, 'webhook', ''));
    }

    /**
     * Readiness of a crm.item.add payload. Statuses only, no field values.
     *
     * @param array<string, string> $clean
     */
    public static function itemReport(array $clean): string
    {
        $parts = ['opened=filled', 'title=filled'];
        foreach (self::ITEM as $code => $meta) {
            $parts[] = $meta['code'] . '=' . self::itemStatus($code, $meta['kind'], trim((string) ($clean[$code] ?? '')));
        }

        return implode(',', $parts);
    }

    /**
     * Field names and value kinds of the payload. Values are not included.
     *
     * @param array<string, string> $clean
     */
    public static function itemShape(array $clean): string
    {
        $parts = [];
        foreach (self::itemFields($clean) as $name => $value) {
            $parts[] = $name . ':' . (is_int($value) ? 'int' : 'string');
        }

        return implode(',', $parts);
    }

    /**
     * Creates a smart-process item. Archived contact fields are omitted.
     *
     * @param array<string, string> $clean
     */
    public static function addItem(string $webhook, int $entityTypeId, array $clean): int
    {
        $lists = new self();
        $webhook = self::normalize($webhook);
        if ($webhook === '') {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_NO_WEBHOOK'));
        }
        if ($entityTypeId <= 0) {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_NO_ENTITY'));
        }
        $data = self::call($webhook, 'crm.item.add', [
            'entityTypeId' => $entityTypeId,
            'useOriginalUfNames' => 'Y',
            'fields' => self::itemFields($clean),
        ], 'BELVEB_MOTIVATION_CRM_ADD');
        $item = $data['result']['item'] ?? null;
        $id = is_array($item) ? (int) ($item['id'] ?? $item['ID'] ?? 0) : 0;
        if ($id <= 0) {
            throw new CrmFailure($lists->phrase('BELVEB_MOTIVATION_CRM_ADD'), 200, '', '', self::resultShape($data));
        }

        return $id;
    }

    public static function entityTypeId(): int
    {
        $id = (int) Option::get(self::MODULE_ID, 'entity_type_id', (string) self::DEFAULT_ENTITY);

        return $id > 0 ? $id : self::DEFAULT_ENTITY;
    }

    public static function syncedAt(): string
    {
        return (string) Option::get(self::MODULE_ID, 'synced_at', '');
    }

    /**
     * @return array<string, string>
     */
    public static function values(string $code): array
    {
        $stored = self::stored();
        $items = $stored[$code] ?? null;
        if (!is_array($items)) {
            return [];
        }
        $clean = [];
        foreach ($items as $id => $label) {
            $id = trim((string) $id);
            $label = trim((string) $label);
            if ($id !== '' && $label !== '') {
                $clean[$id] = $label;
            }
        }

        return $clean;
    }

    /**
     * @return array{counts: array<string, int>, syncedAt: string}
     */
    public static function sync(string $webhook, int $entityTypeId = 0): array
    {
        $lists = new self();
        $webhook = self::normalize($webhook);
        if ($webhook === '') {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_NO_WEBHOOK'));
        }
        $entityTypeId = $entityTypeId > 0 ? $entityTypeId : self::DEFAULT_ENTITY;

        $client = new HttpClient([
            'socketTimeout' => 10,
            'streamTimeout' => 20,
            'disableSslVerification' => false,
        ]);
        $client->setHeader('Content-Type', 'application/json');
        $client->setHeader('Accept', 'application/json');
        $body = $client->post($webhook . '/crm.item.fields', Json::encode([
            'entityTypeId' => $entityTypeId,
            'useOriginalUfNames' => 'Y',
        ]));
        if (!is_string($body) || $client->getStatus() !== 200) {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_REQUEST'));
        }
        try {
            $data = Json::decode($body);
        } catch (\Throwable) {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_REQUEST'));
        }
        if (!is_array($data) || isset($data['error'])) {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_REQUEST'));
        }
        $fields = $data['result']['fields'] ?? null;
        if (!is_array($fields)) {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_REQUEST'));
        }

        $fresh = [];
        $missing = [];
        foreach (self::FIELDS as $code => $meta) {
            $items = self::itemsOf($fields, $meta['code'], $meta['title']);
            if ($items === []) {
                $missing[] = $meta['title'];
                continue;
            }
            $fresh[$code] = $items;
        }
        if ($missing !== []) {
            throw new RuntimeException($lists->phrase('BELVEB_MOTIVATION_CRM_FIELDS') . ' ' . implode(', ', $missing));
        }

        Option::set(self::MODULE_ID, 'lists', Json::encode($fresh));
        $syncedAt = date('d.m.Y H:i');
        Option::set(self::MODULE_ID, 'synced_at', $syncedAt);
        $counts = [];
        foreach ($fresh as $code => $items) {
            $counts[$code] = count($items);
        }

        return ['counts' => $counts, 'syncedAt' => $syncedAt];
    }

    public static function normalize(string $webhook): string
    {
        $webhook = trim($webhook);
        if ($webhook === '') {
            return '';
        }
        $parts = parse_url($webhook);
        $scheme = (string) ($parts['scheme'] ?? '');
        $host = (string) ($parts['host'] ?? '');
        $path = (string) ($parts['path'] ?? '');
        if ($scheme !== 'https' || $host === '' || !str_contains($path, '/rest/')) {
            return '';
        }
        $path = preg_replace('#/crm\.[a-z0-9.]+/?$#i', '', $path) ?? $path;

        return 'https://' . $host . rtrim($path, '/');
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, string>
     */
    private static function itemsOf(array $fields, string $uf, string $title): array
    {
        $field = $fields[$uf] ?? null;
        if (!is_array($field) || (string) ($field['type'] ?? '') !== 'enumeration') {
            $field = null;
            foreach ($fields as $candidate) {
                if (!is_array($candidate) || (string) ($candidate['type'] ?? '') !== 'enumeration') {
                    continue;
                }
                if (trim((string) ($candidate['title'] ?? '')) === $title) {
                    $field = $candidate;
                    break;
                }
            }
        }
        if (!is_array($field)) {
            return [];
        }
        $items = $field['items'] ?? [];
        if (!is_array($items)) {
            return [];
        }
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = trim((string) ($item['ID'] ?? $item['id'] ?? ''));
            $label = trim((string) ($item['VALUE'] ?? $item['value'] ?? ''));
            if ($id !== '' && $label !== '') {
                $result[$id] = $label;
            }
        }

        return $result;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function stored(): array
    {
        $raw = (string) Option::get(self::MODULE_ID, 'lists', '');
        if ($raw === '') {
            return [];
        }
        try {
            $data = Json::decode($raw);
        } catch (\Throwable) {
            return [];
        }

        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, string> $clean
     * @return array<string, mixed>
     */
    private static function itemFields(array $clean): array
    {
        $unp = trim((string) ($clean['client_unp'] ?? ''));
        $title = 'Заявка' . ($unp !== '' ? ' ' . $unp : ' ' . date('d.m.Y H:i'));
        $fields = [
            'title' => mb_substr($title, 0, 255),
            'opened' => 'Y',
        ];
        foreach (self::ITEM as $code => $meta) {
            if ($meta['kind'] === 'archived') {
                continue;
            }
            $value = trim((string) ($clean[$code] ?? ''));
            if ($value === '') {
                continue;
            }
            if ($meta['kind'] === 'enum' || $meta['kind'] === 'number') {
                $fields[$meta['code']] = (int) $value;
                continue;
            }
            $fields[$meta['code']] = $value;
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private static function call(string $webhook, string $method, array $payload, string $errorPhrase): array
    {
        $lists = new self();
        if (function_exists('set_time_limit')) {
            set_time_limit(120);
        }
        $client = new HttpClient([
            'socketTimeout' => 30,
            'streamTimeout' => 90,
            'disableSslVerification' => false,
        ]);
        $client->setHeader('Content-Type', 'application/json');
        $client->setHeader('Accept', 'application/json');
        $body = $client->post($webhook . '/' . $method, Json::encode($payload));
        $status = (int) $client->getStatus();
        $raw = is_string($body) ? $body : '';
        $detail = 'bytes=' . strlen($raw) . ' type=' . self::redact((string) $client->getContentType());
        $clientError = [];
        foreach ($client->getError() as $curlCode => $curlMessage) {
            $clientError[] = $curlCode . ':' . self::redact((string) $curlMessage);
        }
        if ($clientError !== []) {
            $detail .= ' client=' . implode(',', $clientError);
        }
        $data = null;
        if ($raw === '') {
            $detail .= ' body=empty';
        } else {
            try {
                $decoded = Json::decode($raw);
                if (is_array($decoded)) {
                    $data = $decoded;
                    $detail .= ' keys=' . implode('|', array_map('strval', array_keys($decoded)));
                } else {
                    $detail .= ' json=' . gettype($decoded);
                }
            } catch (\Throwable) {
                $detail .= ' json=invalid body=' . self::redact(strip_tags($raw));
            }
        }
        $bitrixError = '';
        $description = '';
        if (is_array($data) && isset($data['error'])) {
            $bitrixError = preg_replace('/[^A-Za-z0-9_.:-]/', '', (string) $data['error']) ?? '';
            $description = self::redact((string) ($data['error_description'] ?? ''));
        }
        if (!is_array($data) || $status !== 200 || $bitrixError !== '') {
            throw new CrmFailure(
                trim($lists->phrase($errorPhrase) . ' ' . $bitrixError),
                $status,
                $bitrixError,
                $description,
                $detail
            );
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function resultShape(array $data): string
    {
        $result = $data['result'] ?? null;
        if (!is_array($result)) {
            return 'result=' . gettype($result);
        }
        $text = 'result_keys=' . implode('|', array_map('strval', array_keys($result)));
        $item = $result['item'] ?? null;
        if (!is_array($item)) {
            return $text . ' item=' . gettype($item);
        }

        return $text . ' item_keys=' . implode('|', array_map('strval', array_keys($item)));
    }

    private static function redact(string $text): string
    {
        $text = preg_replace('#https?://\S+#i', '[url]', $text) ?? $text;
        $text = preg_replace('#/rest/\d+/[A-Za-z0-9]+#', '/rest/[webhook]', $text) ?? $text;
        $text = preg_replace('/\d{6,}/', '#', $text) ?? $text;
        $text = str_replace(["\r", "\n", '"'], [' ', ' ', "'"], $text);
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return mb_substr(trim($text), 0, 300);
    }

    private static function itemStatus(string $code, string $kind, string $value): string
    {
        if ($value === '') {
            return 'empty';
        }
        if ($kind === 'number') {
            return preg_match('/^[1-9]\d{8}$/', $value) === 1 ? 'filled' : 'invalid';
        }
        if ($kind === 'archived') {
            return 'archived';
        }
        if ($kind !== 'enum') {
            return 'filled';
        }
        $list = self::values($code);
        if ($list === []) {
            return 'unverified';
        }

        return isset($list[$value]) ? 'mapped' : 'unknown';
    }

    private function phrase(string $code): string
    {
        $text = Loc::getMessage($code);

        return is_string($text) && $text !== '' ? $text : $code;
    }
}

/**
 * CRM call failure with response details for the submit log.
 */
final class CrmFailure extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly string $bitrixError = '',
        public readonly string $description = '',
        public readonly string $detail = '',
    ) {
        parent::__construct($message);
    }

    public function logText(): string
    {
        return sprintf(
            'status=%d bitrix=%s description="%s" detail="%s"',
            $this->status,
            $this->bitrixError !== '' ? $this->bitrixError : '-',
            $this->description,
            $this->detail
        );
    }
}
