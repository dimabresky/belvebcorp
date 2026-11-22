<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Belveb\Departments\Access;
use Belveb\Departments\Catalog;
use Belveb\Departments\Employees;
use Belveb\Departments\Reader;
use Belveb\Doc\LibraryService;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\ActionFilter\Csrf;
use Bitrix\Main\Engine\ActionFilter\HttpMethod;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\Response\File;
use Bitrix\Main\Engine\UrlManager;
use Bitrix\Main\Error;
use Bitrix\Main\Errorable;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class DepartmentsComponent extends CBitrixComponent implements Controllerable, Errorable
{
    /** @var list<string> */
    private const CHIP_ORDER = ['leadership', 'freelance', 'departments', 'offices'];

    private ErrorCollection $errors;

    public function __construct($component = null)
    {
        parent::__construct($component);
        $this->errors = new ErrorCollection();
    }

    public function configureActions(): array
    {
        $post = static fn (): array => [
            'prefilters' => [
                new HttpMethod([HttpMethod::METHOD_POST]),
                new Csrf(),
                new Authentication(),
            ],
        ];

        return [
            'list' => $post(),
            'tree' => $post(),
            'item' => $post(),
            'employees' => $post(),
            'documents' => $post(),
            'favorite' => $post(),
            'download' => [
                'prefilters' => [
                    new Csrf(),
                    new Authentication(),
                ],
            ],
        ];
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

    /**
     * @return array<string, mixed>|null
     */
    public function listAction(string $group = '', string $q = ''): ?array
    {
        try {
            return $this->landingState($group, $q);
        } catch (\Throwable $exception) {
            return $this->failed($exception);
        }
    }

    /**
     * @return array{tree: list<array<string, mixed>>}|null
     */
    public function treeAction(string $q = ''): ?array
    {
        try {
            return ['tree' => $this->tree($this->text($q))];
        } catch (\Throwable $exception) {
            return $this->failed($exception);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function itemAction(string $key = '', string $section = ''): ?array
    {
        try {
            return $this->detailPayload($this->token($section), $this->token($key));
        } catch (\Throwable $exception) {
            return $this->failed($exception);
        }
    }

    /**
     * @return array{employees: list<array<string, mixed>>}|null
     */
    public function employeesAction(int $id = 0): ?array
    {
        try {
            if (Reader::item((string) $id) === null) {
                $this->fail('missing');

                return null;
            }

            return ['employees' => Employees::byDepartment($id)];
        } catch (\Throwable $exception) {
            return $this->failed($exception);
        }
    }

    /**
     * @return array{documents: list<array<string, mixed>>}|null
     */
    public function documentsAction(int $id = 0): ?array
    {
        try {
            if (Reader::item((string) $id) === null) {
                $this->fail('missing');

                return null;
            }

            return ['documents' => $this->documentsOf($id)];
        } catch (\Throwable $exception) {
            return $this->failed($exception);
        }
    }

    /**
     * @return array{id: int, favorite: bool}|null
     */
    public function favoriteAction(int $fileId = 0, int $elementId = 0, string $on = 'N'): ?array
    {
        try {
            if (!$this->ownsFile($elementId, $fileId) || !Access::canDownload($fileId, $this->userId())) {
                $this->fail('forbidden');

                return null;
            }
            $iblockId = Catalog::iblockId();
            if ($iblockId === null) {
                $this->fail('unavailable');

                return null;
            }
            $result = LibraryService::pinSite($this->userId(), $fileId, $iblockId, $elementId, $on === 'Y');
            if (isset($result['error'])) {
                $error = (string) $result['error'];
                $this->fail($error === 'missing' ? 'download' : $error);

                return null;
            }

            return [
                'id' => $fileId,
                'favorite' => ($result['favorite'] ?? false) === true,
            ];
        } catch (\Throwable $exception) {
            return $this->failed($exception);
        }
    }

    public function downloadAction(int $fileId = 0, int $elementId = 0): ?File
    {
        try {
            if (!Access::canDownload($fileId, $this->userId()) || !$this->ownsFile($elementId, $fileId)) {
                $this->fail('download');

                return null;
            }
            $file = $this->uploadFile($fileId);
            if ($file === null) {
                $this->fail('download');

                return null;
            }
            $response = new File($file['path'], $file['name'], $file['type']);
            $response->addHeader('X-Content-Type-Options', 'nosniff');

            return $response;
        } catch (\Throwable $exception) {
            $this->failed($exception);

            return null;
        }
    }

    public function executeComponent(): void
    {
        global $USER;

        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return;
        }

        try {
            $this->arResult['STATE'] = $this->screenState();
        } catch (\Throwable $exception) {
            AddMessage2Log($exception->getMessage(), 'belveb.departments');
            $this->arResult['STATE'] = $this->errorState();
        }
        $this->arResult['DOWNLOAD_URL'] = $this->downloadUrl();
        $this->includeComponentTemplate();
    }

    /**
     * @return array<string, mixed>
     */
    private function screenState(): array
    {
        $route = $this->route();
        if ($route['detail']) {
            $state = $this->detailPayload($route['section'], $route['key']);
            $state['view'] = 'detail';
            $state['tab'] = $route['tab'];
            $state['group'] = '';
            $state['q'] = '';
            $state['chips'] = [];
            $state['groups'] = [];
            $state['tree'] = $this->tree('');

            return $this->withFrame($state);
        }

        return $this->withFrame($this->landingState($route['group'], $route['q']));
    }

    /**
     * @return array<string, mixed>
     */
    private function landingState(string $group, string $q): array
    {
        $q = $this->text($q);
        $known = [];
        foreach (Catalog::groups() as $row) {
            $known[(string) $row['code']] = $row;
        }
        $group = isset($known[$this->token($group)]) ? $this->token($group) : '';
        $matched = Catalog::list('', $q);
        $counts = [];
        foreach ($known as $code => $row) {
            $counts[$code] = 0;
        }
        foreach ($matched as $card) {
            $code = (string) $card['group'];
            if (isset($counts[$code])) {
                $counts[$code]++;
            }
        }

        $order = self::CHIP_ORDER;
        foreach (array_keys($known) as $code) {
            if (!in_array($code, $order, true)) {
                $order[] = $code;
            }
        }

        $sections = [];
        $chips = [[
            'code' => '',
            'label' => $this->phrase('BELVEB_DEPARTMENTS_GROUP_ALL') . ' • ' . count($matched),
        ]];
        foreach ($order as $code) {
            if (!isset($known[$code])) {
                continue;
            }
            $cards = [];
            foreach ($matched as $card) {
                if ((string) $card['group'] === $code) {
                    $cards[] = $this->landingCard($card);
                }
            }
            $chips[] = [
                'code' => $code,
                'label' => (string) $known[$code]['chip'] . ' • ' . $counts[$code],
            ];
            if ($group === '' && $cards === []) {
                continue;
            }
            if ($group !== '' && $code !== $group) {
                continue;
            }
            $sections[] = [
                'code' => $code,
                'title' => (string) $known[$code]['title'],
                'count' => count($cards),
                'cards' => $cards,
            ];
        }

        $visible = 0;
        foreach ($sections as $section) {
            $visible += count($section['cards']);
        }

        return [
            'view' => 'landing',
            'tab' => 'info',
            'group' => $group,
            'q' => $q,
            'chips' => $chips,
            'groups' => $sections,
            'tree' => [],
            'item' => null,
            'employees' => [],
            'documents' => [],
            'status' => $visible === 0 ? 'empty' : 'ready',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(string $section, string $key): array
    {
        $empty = [
            'item' => null,
            'employees' => [],
            'documents' => [],
            'status' => 'missing',
        ];
        $element = $this->findByRoute($section, $key);
        if ($element === null) {
            return $empty;
        }
        $item = Reader::item((string) $element['id']);
        if ($item === null) {
            return $empty;
        }

        return [
            'item' => $this->publicItem($item),
            'employees' => Employees::byDepartment((int) $element['id']),
            'documents' => $this->documentsOf((int) $element['id']),
            'status' => 'ready',
        ];
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private function withFrame(array $state): array
    {
        $state['signedParameters'] = $this->getSignedParameters();
        $state['downloadUrl'] = $this->downloadUrl();

        return $state;
    }

    /**
     * @return array<string, mixed>
     */
    private function errorState(): array
    {
        return $this->withFrame([
            'view' => 'landing',
            'tab' => 'info',
            'group' => '',
            'q' => '',
            'chips' => [],
            'groups' => [],
            'tree' => [],
            'item' => null,
            'employees' => [],
            'documents' => [],
            'status' => 'error',
        ]);
    }

    /**
     * @param array<string, mixed> $card
     * @return array<string, mixed>
     */
    private function landingCard(array $card): array
    {
        return [
            'id' => (int) $card['id'],
            'name' => (string) $card['name'],
            'url' => (string) $card['url'],
            'tag' => (string) $card['tag'],
            'headLine' => $this->headLine((string) $card['head']),
            'employeeLabel' => $this->staffLabel((int) $card['employeeCount']),
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function publicItem(array $item): array
    {
        return [
            'id' => (int) $item['id'],
            'code' => (string) $item['code'],
            'name' => (string) $item['name'],
            'tag' => (string) $item['tag'],
            'location' => (string) $item['location'],
            'descriptionHtml' => (string) $item['descriptionHtml'],
            'heads' => $item['heads'],
            'url' => (string) $item['url'],
            'employeeLabel' => $this->staffLabel((int) $item['employeeCount']),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function documentsOf(int $elementId): array
    {
        $item = Reader::item((string) $elementId);
        if ($item === null) {
            return [];
        }
        $ids = [];
        foreach ($item['documents'] as $doc) {
            $ids[] = (int) $doc['id'];
        }
        $stars = LibraryService::siteFavoriteIds($this->userId(), $ids);
        $rows = [];
        foreach ($item['documents'] as $doc) {
            $id = (int) $doc['id'];
            $rows[] = [
                'id' => $id,
                'name' => (string) $doc['name'],
                'ext' => (string) $doc['ext'],
                'sizeText' => (string) $doc['sizeText'],
                'date' => (string) $doc['date'],
                'favorite' => isset($stars[$id]),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tree(string $q): array
    {
        $rows = [];
        foreach (Catalog::tree($q) as $group) {
            $items = [];
            foreach ($group['items'] as $item) {
                $items[] = [
                    'id' => (int) $item['id'],
                    'name' => (string) $item['name'],
                    'code' => (string) $item['code'],
                    'url' => (string) $item['url'],
                    'tag' => (string) $item['tag'],
                ];
            }
            $rows[] = [
                'code' => (string) $group['code'],
                'title' => (string) $group['title'],
                'items' => $items,
            ];
        }

        return $rows;
    }

    /**
     * @return array{section: string, key: string, group: string, q: string, tab: string, detail: bool}
     */
    private function route(): array
    {
        $uri = (string) $this->request->getRequestUri();
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $query = [];
        $rawQuery = parse_url($uri, PHP_URL_QUERY);
        if (is_string($rawQuery)) {
            parse_str($rawQuery, $query);
        }
        $section = '';
        $key = '';
        if (preg_match('#/departments/([^/]+)/([^/]+)/?$#', $path, $match) === 1) {
            $section = $this->token(rawurldecode($match[1]));
            $key = $this->token(rawurldecode($match[2]));
        } else {
            $section = $this->token($query['section'] ?? '');
            $key = $this->token($query['code'] ?? '');
        }

        return [
            'section' => $section,
            'key' => $key,
            'group' => $this->token($query['group'] ?? ''),
            'q' => $this->text($query['q'] ?? ''),
            'tab' => $this->tab($query['tab'] ?? ''),
            'detail' => $key !== '',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findByRoute(string $section, string $key): ?array
    {
        if ($key === '') {
            return null;
        }
        $element = Catalog::find($key);
        if ($element === null) {
            return null;
        }
        if ($section !== '' && !$this->sectionMatches($element, $section)) {
            return null;
        }

        return $element;
    }

    /**
     * @param array<string, mixed> $element
     */
    private function sectionMatches(array $element, string $section): bool
    {
        $code = (string) ($element['sectionCode'] ?? '');
        $expected = $code !== '' ? $code : 's' . (int) ($element['sectionId'] ?? 0);

        return $expected === $section;
    }

    private function ownsFile(int $elementId, int $fileId): bool
    {
        if ($elementId < 1 || $fileId < 1) {
            return false;
        }
        $item = Reader::item((string) $elementId);
        if ($item === null) {
            return false;
        }
        foreach ($item['documents'] as $doc) {
            if ((int) $doc['id'] === $fileId) {
                return true;
            }
        }

        return false;
    }

    /**
     * The file has to live under /upload. A department id alone is not a path.
     *
     * @return array{path: string, name: string, type: string}|null
     */
    private function uploadFile(int $fileId): ?array
    {
        $info = \CFile::GetFileArray($fileId);
        if (!is_array($info)) {
            return null;
        }
        $src = (string) ($info['SRC'] ?? '');
        $root = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($root === false || $src === '' || str_contains($src, '..')) {
            return null;
        }
        $full = realpath($root . $src);
        $upload = realpath($root . '/upload');
        if ($full === false || $upload === false || !is_file($full) || !str_starts_with($full, $upload . DIRECTORY_SEPARATOR)) {
            return null;
        }
        $name = trim((string) ($info['ORIGINAL_NAME'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($info['FILE_NAME'] ?? ''));
        }
        $type = trim((string) ($info['CONTENT_TYPE'] ?? ''));
        if ($type === '') {
            $type = 'application/octet-stream';
        }

        return [
            'path' => $full,
            'name' => $name !== '' ? $name : 'file',
            'type' => $type,
        ];
    }

    private function downloadUrl(): string
    {
        return (string) UrlManager::getInstance()->createByBitrixComponent($this, 'download');
    }

    private function headLine(string $head): string
    {
        Loc::loadMessages(dirname(__DIR__, 3) . '/php_interface/include/classes/Departments/Catalog.php');
        $empty = $this->phrase('BELVEB_DEPARTMENTS_HEAD_EMPTY');
        if ($head === '' || $head === $empty) {
            return $empty;
        }

        return trim($this->phrase('BELVEB_DEPARTMENTS_HEAD_PREFIX') . ' ' . $head);
    }

    private function staffLabel(int $count): string
    {
        $mod100 = $count % 100;
        $mod10 = $count % 10;
        $form = 5;
        if ($mod100 < 11 || $mod100 > 14) {
            if ($mod10 === 1) {
                $form = 1;
            } elseif ($mod10 >= 2 && $mod10 <= 4) {
                $form = 2;
            }
        }
        $phrase = $this->phrase('BELVEB_DEPARTMENTS_STAFF_' . $form);

        return str_replace('#N#', (string) $count, $phrase);
    }

    private function phrase(string $key): string
    {
        $message = Loc::getMessage($key);

        return is_string($message) ? $message : '';
    }

    private function token(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = trim((string) $value);
        if ($value === '' || preg_match('/^[A-Za-z0-9_-]{1,100}$/', $value) !== 1) {
            return '';
        }

        return $value;
    }

    private function text(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = trim((string) $value);
        if (mb_strlen($value) > 100) {
            $value = mb_substr($value, 0, 100);
        }

        return $value;
    }

    private function tab(mixed $value): string
    {
        $value = is_scalar($value) ? (string) $value : '';

        return in_array($value, ['employees', 'documents'], true) ? $value : 'info';
    }

    private function userId(): int
    {
        global $USER;
        if (!is_object($USER) || $USER->IsAuthorized() !== true) {
            return 0;
        }

        return (int) $USER->GetID();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function failed(\Throwable $exception): ?array
    {
        AddMessage2Log($exception->getMessage(), 'belveb.departments');
        $this->fail('load');

        return null;
    }

    private function fail(string $code): void
    {
        $key = match ($code) {
            'forbidden' => 'BELVEB_DEPARTMENTS_ERROR_FORBIDDEN',
            'unavailable', 'failed' => 'BELVEB_DEPARTMENTS_ERROR_UNAVAILABLE',
            'download' => 'BELVEB_DEPARTMENTS_ERROR_DOWNLOAD',
            'missing' => 'BELVEB_DEPARTMENTS_ERROR_MISSING',
            default => 'BELVEB_DEPARTMENTS_LOAD_ERROR',
        };
        $this->errors->setError(new Error($this->phrase($key), $code));
    }
}
