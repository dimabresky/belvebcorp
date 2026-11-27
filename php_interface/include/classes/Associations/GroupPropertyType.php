<?php

namespace Belveb\Associations;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * One multiple value is a titled group of people. The editor adds people inside the group.
 */
final class GroupPropertyType
{
    /** @var array<int, list<int>> */
    private static array $previousPhotos = [];

    /** @var array<int, true> */
    private static array $freshFiles = [];

    /** @var array<int, true> */
    private static array $trustedFiles = [];

    /** @var array<int, list<int>>|null */
    private static ?array $photoIndex = null;
    /**
     * @return array<string, mixed>
     */
    public static function getUserTypeDescription(): array
    {
        return [
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'belveb_association_group',
            'DESCRIPTION' => self::phrase('BELVEB_ASSOCIATION_GROUP_TYPE', 'Группа состава объединения'),
            'GetPropertyFieldHtml' => [self::class, 'getPropertyFieldHtml'],
            'GetPublicEditHTML' => [self::class, 'getPropertyFieldHtml'],
            'GetAdminListViewHTML' => [self::class, 'getAdminListViewHtml'],
            'ConvertToDB' => [self::class, 'convertToDb'],
            'ConvertFromDB' => [self::class, 'convertFromDb'],
            'GetSettingsHTML' => [self::class, 'getSettingsHtml'],
        ];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @param array<string, mixed> $controlName
     */
    public static function getPropertyFieldHtml(array $property, array $value, array $controlName): string
    {
        $group = self::group($value['VALUE'] ?? '');
        $base = (string) ($controlName['VALUE'] ?? '');
        $people = $group['people'];
        if ($people === []) {
            $people[] = self::person([]);
        }

        $html = '<div data-assoc-group data-assoc-base="' . htmlspecialcharsbx($base) . '" data-assoc-next="' . count($people) . '" style="display:flex;flex-direction:column;gap:8px;max-width:980px;margin-bottom:8px">';
        $html .= self::labeled($base . '[title]', self::phrase('BELVEB_ASSOCIATION_GROUP_TITLE', 'Название группы'), $group['title'], 70);
        $html .= '<div data-assoc-people style="display:flex;flex-direction:column;gap:8px">';
        foreach ($people as $index => $person) {
            $html .= self::personRow($base, (int) $index, $person);
        }
        $html .= '</div>';
        $html .= '<button type="button" data-assoc-add style="align-self:flex-start">'
            . htmlspecialcharsbx(self::phrase('BELVEB_ASSOCIATION_GROUP_ADD', 'Добавить человека'))
            . '</button></div>';
        $html .= self::script();

        return $html;
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     */
    public static function getAdminListViewHtml(array $property, array $value): string
    {
        $group = self::group($value['VALUE'] ?? '');
        if ($group['title'] === '' && $group['people'] === []) {
            return '';
        }
        $text = $group['title'] !== '' ? $group['title'] : self::phrase('BELVEB_ASSOCIATION_GROUP_TYPE', 'Группа состава объединения');
        $text .= ' (' . count($group['people']) . ')';

        return htmlspecialcharsbx($text);
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @return array{VALUE: string, DESCRIPTION: string}
     */
    public static function convertToDb(array $property, array $value): array
    {
        $group = self::group($value['VALUE'] ?? '', true, (int) ($property['ELEMENT_ID'] ?? 0));
        if ($group['title'] === '' && $group['people'] === []) {
            return ['VALUE' => '', 'DESCRIPTION' => ''];
        }
        $encoded = json_encode($group, JSON_UNESCAPED_UNICODE);

        return ['VALUE' => is_string($encoded) ? $encoded : '', 'DESCRIPTION' => ''];
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $value
     * @return array<string, mixed>
     */
    public static function convertFromDb(array $property, array $value): array
    {
        $value['VALUE'] = self::group($value['VALUE'] ?? '');

        return $value;
    }

    /**
     * @param array<string, mixed> $property
     * @param array<string, mixed> $controlName
     * @param array<string, mixed> $propertyFields
     */
    public static function getSettingsHtml(array $property, array $controlName, array &$propertyFields): string
    {
        $propertyFields = [
            'HIDE' => ['ROW_COUNT', 'COL_COUNT', 'MULTIPLE', 'WITH_DESCRIPTION', 'DEFAULT_VALUE'],
            'SET' => ['MULTIPLE' => 'Y', 'WITH_DESCRIPTION' => 'N'],
        ];

        return '';
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onBeforeUpdate(array $fields): void
    {
        $elementId = (int) ($fields['ID'] ?? 0);
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if ($elementId <= 0 || $iblockId <= 0 || !array_key_exists('PROPERTY_VALUES', $fields)) {
            return;
        }
        if (!self::isAssociations($iblockId)) {
            return;
        }
        self::$previousPhotos[$elementId] = self::storedPhotoIds($iblockId, $elementId);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public static function onAfterUpdate(array $fields): void
    {
        $elementId = (int) ($fields['ID'] ?? 0);
        if ($elementId <= 0 || !array_key_exists($elementId, self::$previousPhotos)) {
            return;
        }
        $previous = self::$previousPhotos[$elementId];
        unset(self::$previousPhotos[$elementId]);
        $iblockId = (int) ($fields['IBLOCK_ID'] ?? 0);
        if ($iblockId <= 0) {
            return;
        }
        self::forgetPhotoIndex();
        $current = self::storedPhotoIds($iblockId, $elementId);
        foreach (array_diff($previous, $current) as $fileId) {
            self::deletePhotoIfUnused((int) $fileId, 0);
        }
    }

    public static function onBeforeDelete(int $elementId): void
    {
        if ($elementId <= 0 || !\Bitrix\Main\Loader::includeModule('iblock')) {
            return;
        }
        $element = \CIBlockElement::GetList(
            [],
            ['ID' => $elementId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'IBLOCK_ID']
        )->Fetch();
        if (!is_array($element) || !self::isAssociations((int) $element['IBLOCK_ID'])) {
            return;
        }
        self::forgetPhotoIndex();
        foreach (self::storedPhotoIds((int) $element['IBLOCK_ID'], $elementId) as $fileId) {
            self::deletePhotoIfUnused($fileId, $elementId);
        }
    }

    /**
     * @param array{name: string, role: string, position: string, department: string, phone: string, email: string, photo: int} $person
     */
    private static function personRow(string $base, int $index, array $person): string
    {
        $prefix = $base . '[people][' . $index . ']';
        $fields = [
            'name' => [self::phrase('BELVEB_ASSOCIATION_GROUP_NAME', 'ФИО'), 28],
            'role' => [self::phrase('BELVEB_ASSOCIATION_GROUP_ROLE', 'Доп. должность'), 22],
            'position' => [self::phrase('BELVEB_ASSOCIATION_GROUP_POSITION', 'Должность'), 22],
            'department' => [self::phrase('BELVEB_ASSOCIATION_GROUP_DEPARTMENT', 'Департамент'), 28],
            'phone' => [self::phrase('BELVEB_ASSOCIATION_GROUP_PHONE', 'Телефон'), 16],
            'email' => [self::phrase('BELVEB_ASSOCIATION_GROUP_EMAIL', 'E-mail'), 24],
        ];
        $html = '<div data-assoc-person style="display:flex;flex-wrap:wrap;gap:8px 12px;padding:8px;border:1px solid #e7e7f0;border-radius:8px">';
        foreach ($fields as $key => [$label, $size]) {
            $html .= self::labeled($prefix . '[' . $key . ']', $label, $person[$key], $size);
        }
        $html .= self::photoField($prefix, $person['photo']);
        $html .= '<button type="button" data-assoc-remove style="align-self:flex-end">'
            . htmlspecialcharsbx(self::phrase('BELVEB_ASSOCIATION_GROUP_REMOVE', 'Удалить'))
            . '</button></div>';

        return $html;
    }

    private static function labeled(string $name, string $label, string $value, int $size): string
    {
        return '<label style="display:flex;flex-direction:column;gap:2px;color:#535c69">'
            . htmlspecialcharsbx($label)
            . '<input type="text" size="' . $size . '" name="' . htmlspecialcharsbx($name) . '" value="'
            . htmlspecialcharsbx($value) . '">'
            . '</label>';
    }

    private static function script(): string
    {
        static $sent = false;
        if ($sent) {
            return '';
        }
        $sent = true;
        $labels = [
            'name' => self::phrase('BELVEB_ASSOCIATION_GROUP_NAME', 'ФИО'),
            'role' => self::phrase('BELVEB_ASSOCIATION_GROUP_ROLE', 'Доп. должность'),
            'position' => self::phrase('BELVEB_ASSOCIATION_GROUP_POSITION', 'Должность'),
            'department' => self::phrase('BELVEB_ASSOCIATION_GROUP_DEPARTMENT', 'Департамент'),
            'phone' => self::phrase('BELVEB_ASSOCIATION_GROUP_PHONE', 'Телефон'),
            'email' => self::phrase('BELVEB_ASSOCIATION_GROUP_EMAIL', 'E-mail'),
        ];
        $remove = self::phrase('BELVEB_ASSOCIATION_GROUP_REMOVE', 'Удалить');
        $photo = self::phrase('BELVEB_ASSOCIATION_GROUP_PHOTO', 'Фото');
        $sizes = ['name' => 28, 'role' => 22, 'position' => 22, 'department' => 28, 'phone' => 16, 'email' => 24];
        $fields = [];
        foreach ($labels as $key => $label) {
            $fields[] = [$key, $label, $sizes[$key]];
        }
        $payload = json_encode(['fields' => $fields, 'remove' => $remove, 'photo' => $photo], JSON_UNESCAPED_UNICODE);
        if (!is_string($payload)) {
            return '';
        }

        return '<script>(function(){if(window.belvebAssociationGroup)return;window.belvebAssociationGroup=true;'
            . 'var meta=' . $payload . ';'
            . 'function key(){return (Date.now().toString(16)+Math.random().toString(16).slice(2)).replace(/[^a-f0-9]/g,"").slice(0,16);}'
            . 'function nextIndex(group){var next=parseInt(group.getAttribute("data-assoc-next")||"0",10);if(!isFinite(next)||next<0)next=0;'
            . 'group.querySelectorAll("input[name]").forEach(function(input){var match=String(input.name).match(/\\[people\\]\\[(\\d+)\\]/);'
            . 'if(match)next=Math.max(next,parseInt(match[1],10)+1);});group.setAttribute("data-assoc-next",String(next+1));return next;}'
            . 'function row(base,index){var token=key();var html=\'<div data-assoc-person style="display:flex;flex-wrap:wrap;gap:8px 12px;padding:8px;border:1px solid #e7e7f0;border-radius:8px">\';'
            . 'meta.fields.forEach(function(field){var name=base+"[people]["+index+"]["+field[0]+"]";'
            . 'html+=\'<label style="display:flex;flex-direction:column;gap:2px;color:#535c69">\'+field[1]+\'<input type="text" size="\'+field[2]+\'" name="\'+name+\'" value=""></label>\';});'
            . 'html+=\'<div style="display:flex;flex-direction:column;gap:4px;color:#535c69">\'+meta.photo'
            . '+\'<input type="hidden" name="\'+base+"[people]["+index+\'][photo]" value="">\''
            . '+\'<input type="hidden" name="\'+base+"[people]["+index+\'][photo_key]" value="\'+token+\'">\''
            . '+\'<input type="file" name="ASSOC_GROUP_PHOTO[\'+token+\']" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></div>\';'
            . 'html+=\'<button type="button" data-assoc-remove style="align-self:flex-end">\'+meta.remove+"</button></div>";return html;}'
            . 'document.addEventListener("click",function(event){var target=event.target;if(!target||!target.closest)return;'
            . 'var add=target.closest("[data-assoc-add]");if(add){event.preventDefault();var group=add.closest("[data-assoc-group]");'
            . 'if(!group)return;var list=group.querySelector("[data-assoc-people]");'
            . 'list.insertAdjacentHTML("beforeend",row(group.getAttribute("data-assoc-base"),nextIndex(group)));return;}'
            . 'var remove=target.closest("[data-assoc-remove]");if(!remove)return;event.preventDefault();'
            . 'var person=remove.closest("[data-assoc-person]");var people=person.parentNode;person.remove();'
            . 'if(!people.querySelector("[data-assoc-person]")){var owner=people.closest("[data-assoc-group]");'
            . 'people.insertAdjacentHTML("beforeend",row(owner.getAttribute("data-assoc-base"),nextIndex(owner)));}});})();</script>';
    }

    /**
     * @return array{title: string, people: list<array{name: string, role: string, position: string, department: string, phone: string, email: string, photo: int}>}
     */
    private static function group(mixed $value, bool $storeFiles = false, int $elementId = 0): array
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($value)) {
            $value = [];
        }
        $people = [];
        $rawPeople = $value['people'] ?? [];
        if (is_array($rawPeople)) {
            foreach ($rawPeople as $person) {
                if (!is_array($person)) {
                    continue;
                }
                $photoId = self::photoId($person, $storeFiles, $elementId);
                $normalized = self::person($person);
                $normalized['photo'] = $photoId;
                if ($normalized['name'] === '') {
                    if ($storeFiles && isset(self::$freshFiles[$photoId])) {
                        \CFile::Delete($photoId);
                        unset(self::$freshFiles[$photoId]);
                    }
                    continue;
                }
                $people[] = $normalized;
                if (count($people) >= 40) {
                    break;
                }
            }
        }

        return [
            'title' => self::clip((string) ($value['title'] ?? ''), 200),
            'people' => $people,
        ];
    }

    /**
     * @param array<string, mixed> $value
     * @return array{name: string, role: string, position: string, department: string, phone: string, email: string, photo: int}
     */
    private static function person(array $value): array
    {
        return [
            'name' => self::clip((string) ($value['name'] ?? ''), 120),
            'role' => self::clip((string) ($value['role'] ?? ''), 80),
            'position' => self::clip((string) ($value['position'] ?? ''), 120),
            'department' => self::clip((string) ($value['department'] ?? ''), 160),
            'phone' => self::clip((string) ($value['phone'] ?? ''), 40),
            'email' => self::clip((string) ($value['email'] ?? ''), 120),
            'photo' => max(0, (int) ($value['photo'] ?? 0)),
        ];
    }

    /**
     * @param array<string, mixed> $value
     */
    private static function photoId(array $value, bool $storeFiles, int $elementId): int
    {
        $current = max(0, (int) ($value['photo'] ?? 0));
        if (!$storeFiles) {
            return $current;
        }
        $upload = self::upload((string) ($value['photo_key'] ?? ''));
        if ($upload !== null) {
            $saved = self::saveUpload($upload);
            if ($saved > 0) {
                self::$freshFiles[$saved] = true;

                return $saved;
            }
        }
        if (($value['photo_del'] ?? '') === 'Y') {
            return 0;
        }

        return self::keepPhoto($current, $elementId);
    }

    /**
     * The form may keep a file that already belongs to this element.
     * A file still used by another element is copied. Every other id is dropped.
     */
    private static function keepPhoto(int $fileId, int $elementId): int
    {
        if ($fileId <= 0 || !self::isPeoplePhoto($fileId)) {
            return 0;
        }
        if (
            ($elementId > 0 && self::elementHasPhoto($elementId, $fileId))
            || isset(self::$trustedFiles[$fileId])
        ) {
            return $fileId;
        }
        if (!self::photoReferenced($fileId, $elementId)) {
            return 0;
        }
        $copy = (int) \CFile::CopyFile($fileId);
        if ($copy > 0 && self::isPeoplePhoto($copy)) {
            self::$freshFiles[$copy] = true;

            return $copy;
        }
        if ($copy > 0) {
            \CFile::Delete($copy);
        }

        return 0;
    }

    public static function trustFile(int $fileId): void
    {
        if ($fileId > 0 && self::isPeoplePhoto($fileId)) {
            self::$trustedFiles[$fileId] = true;
        }
    }

    private static function isPeoplePhoto(int $fileId): bool
    {
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file) || (string) ($file['MODULE_ID'] ?? '') !== 'iblock') {
            return false;
        }
        $subdir = ltrim(str_replace('\\', '/', (string) ($file['SUBDIR'] ?? '')), '/');

        return $subdir === 'associations/people' || str_starts_with($subdir, 'associations/people/');
    }

    private static function deletePhotoIfUnused(int $fileId, int $exceptElementId): void
    {
        if ($fileId <= 0 || !self::isPeoplePhoto($fileId) || self::photoReferenced($fileId, $exceptElementId)) {
            return;
        }
        \CFile::Delete($fileId);
    }

    private static function elementHasPhoto(int $elementId, int $fileId): bool
    {
        return in_array($fileId, self::photoIndex()[$elementId] ?? [], true);
    }

    private static function photoReferenced(int $fileId, int $exceptElementId): bool
    {
        foreach (self::photoIndex() as $elementId => $ids) {
            if ($elementId === $exceptElementId) {
                continue;
            }
            if (in_array($fileId, $ids, true)) {
                return true;
            }
        }

        return false;
    }

    private static function forgetPhotoIndex(): void
    {
        self::$photoIndex = null;
    }

    /**
     * @return array<int, list<int>>
     */
    private static function photoIndex(): array
    {
        if (self::$photoIndex !== null) {
            return self::$photoIndex;
        }
        self::$photoIndex = [];
        $iblockId = self::associationsIblockId();
        if ($iblockId <= 0) {
            return self::$photoIndex;
        }
        $elements = \CIBlockElement::GetList(
            [],
            ['IBLOCK_ID' => $iblockId, 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID']
        );
        while ($element = $elements->Fetch()) {
            $elementId = (int) $element['ID'];
            self::$photoIndex[$elementId] = self::storedPhotoIds($iblockId, $elementId);
        }

        return self::$photoIndex;
    }

    private static function photoField(string $prefix, int $photoId): string
    {
        $key = bin2hex(random_bytes(8));
        $html = '<div style="display:flex;flex-direction:column;gap:4px;color:#535c69">'
            . htmlspecialcharsbx(self::phrase('BELVEB_ASSOCIATION_GROUP_PHOTO', 'Фото'));
        $src = $photoId > 0 ? self::imageSrc($photoId) : '';
        if ($src !== '') {
            $html .= '<img src="' . htmlspecialcharsbx($src) . '" width="48" height="48" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:50%">';
            $html .= '<label><input type="checkbox" name="' . htmlspecialcharsbx($prefix . '[photo_del]') . '" value="Y"> '
                . htmlspecialcharsbx(self::phrase('BELVEB_ASSOCIATION_GROUP_PHOTO_DEL', 'Удалить фото'))
                . '</label>';
        }
        $html .= '<input type="hidden" name="' . htmlspecialcharsbx($prefix . '[photo]') . '" value="' . ($photoId > 0 ? (string) $photoId : '') . '">';
        $html .= '<input type="hidden" name="' . htmlspecialcharsbx($prefix . '[photo_key]') . '" value="' . $key . '">';
        $html .= '<input type="file" name="ASSOC_GROUP_PHOTO[' . $key . ']" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">';
        $html .= '</div>';

        return $html;
    }

    /**
     * @return array{name: string, type: string, tmp_name: string, size: int, error: int}|null
     */
    private static function upload(string $key): ?array
    {
        if (preg_match('/^[a-f0-9]{8,32}$/', $key) !== 1) {
            return null;
        }
        $files = $_FILES['ASSOC_GROUP_PHOTO'] ?? null;
        if (!is_array($files)) {
            return null;
        }
        $error = (int) ($files['error'][$key] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $temporary = (string) ($files['tmp_name'][$key] ?? '');
        if ($error !== UPLOAD_ERR_OK || $temporary === '' || !is_uploaded_file($temporary)) {
            return null;
        }

        return [
            'name' => (string) ($files['name'][$key] ?? ''),
            'type' => (string) ($files['type'][$key] ?? ''),
            'tmp_name' => $temporary,
            'size' => (int) ($files['size'][$key] ?? 0),
            'error' => UPLOAD_ERR_OK,
        ];
    }

    /**
     * @param array{name: string, type: string, tmp_name: string, size: int, error: int} $file
     */
    private static function saveUpload(array $file): int
    {
        $name = (string) pathinfo($file['name'], PATHINFO_FILENAME);
        $extension = strtolower((string) pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return 0;
        }
        $file['name'] = self::clip($name, 80) . '.' . $extension;
        $file['MODULE_ID'] = 'iblock';
        $check = \CFile::CheckImageFile($file, 5 * 1024 * 1024);
        if (is_string($check) && $check !== '') {
            return 0;
        }
        $saved = (int) \CFile::SaveFile($file, 'associations/people');

        return $saved > 0 ? $saved : 0;
    }

    private static function imageSrc(int $fileId): string
    {
        if ($fileId <= 0) {
            return '';
        }
        $file = \CFile::GetFileArray($fileId);
        if (!is_array($file)) {
            return '';
        }
        $src = (string) ($file['SRC'] ?? '');
        $extension = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        if (preg_match('#^/upload/[A-Za-z0-9_./-]+$#', $src) !== 1 || !in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return '';
        }

        return $src;
    }

    private static function isAssociations(int $iblockId): bool
    {
        $id = self::associationsIblockId();

        return $id > 0 && $iblockId === $id;
    }

    private static function associationsIblockId(): int
    {
        static $id = null;
        if ($id === null) {
            $id = 0;
            if (\Bitrix\Main\Loader::includeModule('iblock')) {
                $found = \CIBlock::GetList([], [
                    'TYPE' => \Belveb\AssociationsIblockInstaller::TYPE_ID,
                    'CODE' => \Belveb\AssociationsIblockInstaller::IBLOCK_CODE,
                    'CHECK_PERMISSIONS' => 'N',
                ])->Fetch();
                $id = is_array($found) ? (int) $found['ID'] : 0;
            }
        }

        return $id;
    }

    /**
     * @return list<int>
     */
    private static function storedPhotoIds(int $iblockId, int $elementId): array
    {
        $ids = [];
        $rows = \CIBlockElement::GetProperty($iblockId, $elementId, ['ID' => 'ASC'], ['CODE' => 'GROUPS']);
        while ($row = $rows->Fetch()) {
            $value = $row['VALUE'] ?? '';
            if (is_string($value) && $value !== '') {
                $decoded = json_decode($value, true);
                $value = is_array($decoded) ? $decoded : [];
            }
            if (!is_array($value)) {
                continue;
            }
            $people = $value['people'] ?? [];
            if (!is_array($people)) {
                continue;
            }
            foreach ($people as $person) {
                if (!is_array($person)) {
                    continue;
                }
                $fileId = (int) ($person['photo'] ?? 0);
                if ($fileId > 0) {
                    $ids[] = $fileId;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    private static function clip(string $value, int $limit): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return mb_substr($value, 0, $limit);
    }

    private static function phrase(string $code, string $fallback): string
    {
        $message = (string) Loc::getMessage($code);

        return $message !== '' ? $message : $fallback;
    }
}
