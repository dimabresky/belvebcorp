<?php

namespace Belveb\Auth;

use Belveb\User\VisibilityAgreements;
use Bitrix\Main\UserConsent\Agreement;

final class Consents
{
    /** @var list<string> */
    private const VISIBILITY_ROLE_ORDER = [
        VisibilityAgreements::ROLE_BIRTHDAY,
        VisibilityAgreements::ROLE_PHONE,
        VisibilityAgreements::ROLE_PHOTO,
    ];

    /** @var array<string, string> */
    private const AUTH_SHORT_LABELS = [
        VisibilityAgreements::ROLE_BIRTHDAY => 'Дата моего рождения',
        VisibilityAgreements::ROLE_PHONE => 'Личный абонентский номер электросвязи',
        VisibilityAgreements::ROLE_PHOTO => 'Фотоизображение',
    ];

    /** @var array<string, string> */
    private const PROFILE_LK_LABELS = [
        VisibilityAgreements::ROLE_BIRTHDAY => 'Согласие на размещение даты моего рождения',
        VisibilityAgreements::ROLE_PHONE => 'Согласие на размещение в личном кабинете моего личного абонентского номера электросвязи',
        VisibilityAgreements::ROLE_PHOTO => 'Согласие на размещение в личном кабинете моего фотоизображения',
    ];
    /**
     * @return list<array{id: int, role: string, code: string, before: string, link: string, after: string, url: string, label: string}>
     */
    public static function rows(): array
    {
        try {
            return self::loadRows();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            if ($message !== '') {
                AddMessage2Log($message, 'belveb.consent');
            }

            return [];
        }
    }

    /**
     * @return list<array{id: int, role: string, code: string, before: string, link: string, after: string, url: string, label: string}>
     */
    private static function loadRows(): array
    {
        $rows = [];
        foreach (VisibilityAgreements::activeAgreements() as $item) {
            $id = (int) ($item['id'] ?? 0);
            if ($id < 1) {
                continue;
            }
            $agreement = new Agreement($id);
            $apiLabel = $agreement->hasErrors() ? '' : (string) $agreement->getLabel();
            $label = self::checkboxLabel(
                (string) ($item['labelText'] ?? ''),
                $apiLabel,
                (string) ($item['label'] ?? '')
            );
            $code = trim((string) ($item['code'] ?? ''));
            $role = VisibilityAgreements::uiRoleForAgreementId($id);
            $parts = self::parts($label);
            $url = $agreement->hasErrors() ? '' : self::url((string) ($agreement->getUrl() ?? ''));
            $rows[] = [
                'id' => $id,
                'role' => $role,
                'code' => $code !== '' ? $code : $role,
                'before' => $parts['before'],
                'link' => $parts['link'],
                'after' => $parts['after'],
                'url' => $url,
                'label' => $label,
            ];
        }

        return $rows;
    }

    /**
     * Auth form: same agreements as {@see rows()} with short labels and visibility-role order.
     *
     * @return list<array{id: int, role: string, code: string, before: string, link: string, after: string, url: string, label: string, authLabel: string}>
     */
    public static function authRows(): array
    {
        $known = [];
        $other = [];
        foreach (self::rows() as $row) {
            $role = (string) ($row['role'] ?? '');
            $short = self::authShortLabel($role);
            if ($short !== '') {
                $row['authLabel'] = $short;
                $known[$role] = $row;
                continue;
            }
            $row['authLabel'] = (string) ($row['label'] ?? '');
            $other[] = $row;
        }
        $sorted = [];
        foreach (self::VISIBILITY_ROLE_ORDER as $role) {
            if (isset($known[$role])) {
                $sorted[] = $known[$role];
            }
        }

        return array_merge($sorted, $other);
    }

    /**
     * Profile LK «Управление согласиями»: full labels and visibility-role order; admin labels unchanged in {@see rows()}.
     *
     * @return list<array{id: int, role: string, code: string, before: string, link: string, after: string, url: string, label: string}>
     */
    public static function profileRows(): array
    {
        $known = [];
        $other = [];
        foreach (self::rows() as $row) {
            $role = (string) ($row['role'] ?? '');
            $lk = self::profileLkLabel($role);
            if ($lk !== '') {
                $row['label'] = $lk;
                $row['before'] = $lk;
                $row['link'] = '';
                $row['after'] = '';
                $row['url'] = '';
                $known[$role] = $row;
                continue;
            }
            $other[] = $row;
        }
        $sorted = [];
        foreach (self::VISIBILITY_ROLE_ORDER as $role) {
            if (isset($known[$role])) {
                $sorted[] = $known[$role];
            }
        }

        return array_merge($sorted, $other);
    }

    public static function authShortLabel(string $role): string
    {
        return self::AUTH_SHORT_LABELS[$role] ?? '';
    }

    public static function profileLkLabel(string $role): string
    {
        return self::PROFILE_LK_LABELS[$role] ?? '';
    }

    /**
     * @return list<int>
     */
    public static function ids(): array
    {
        $ids = [];
        foreach (VisibilityAgreements::activeAgreements() as $item) {
            $id = (int) ($item['id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * UI role key => agreement id (all active agreements shown in profile / auth).
     *
     * @return array<string, int>
     */
    public static function codeMap(): array
    {
        $map = [];
        foreach (self::rows() as $row) {
            $role = (string) ($row['role'] ?? '');
            $id = (int) ($row['id'] ?? 0);
            if ($role !== '' && $id > 0) {
                $map[$role] = $id;
            }
        }

        return $map;
    }

    /**
     * @param list<int|string> $active
     * @param list<int|string> $posted
     */
    public static function same(array $active, array $posted): bool
    {
        $left = self::numbers($active);
        $right = self::numbers($posted);
        sort($left);
        sort($right);

        return $left === $right;
    }

    /**
     * @param list<int|string> $active
     * @param list<int|string> $posted
     * @return list<int>|null
     */
    public static function chosen(array $active, array $posted): ?array
    {
        $allowed = array_flip(self::numbers($active));
        $chosen = self::numbers($posted);
        foreach ($chosen as $id) {
            if (!isset($allowed[$id])) {
                return null;
            }
        }
        sort($chosen);

        return $chosen;
    }

    /**
     * Checkbox text: admin LABEL_TEXT from DB wins over Agreement::getLabel() (standard types use intl, not DB).
     */
    public static function checkboxLabel(string $labelTextFromDb, string $agreementApiLabel, string $nameFallback): string
    {
        $fromDb = trim($labelTextFromDb);
        if ($fromDb !== '') {
            return $fromDb;
        }
        $fromApi = trim($agreementApiLabel);
        if ($fromApi !== '') {
            return $fromApi;
        }

        return trim($nameFallback);
    }

    /**
     * @return array{before: string, link: string, after: string}
     */
    public static function parts(string $label): array
    {
        $chunks = explode('%', $label, 3);
        if (count($chunks) < 3) {
            return ['before' => $label, 'link' => '', 'after' => ''];
        }

        return [
            'before' => $chunks[0],
            'link' => $chunks[1],
            'after' => $chunks[2],
        ];
    }

    /**
     * @param list<int|string> $ids
     * @return list<int>
     */
    private static function numbers(array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            $number = (int) $id;
            if ($number > 0) {
                $out[$number] = $number;
            }
        }

        return array_values($out);
    }

    private static function url(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }
        if ($url[0] === '/' && !str_starts_with($url, '//')) {
            return $url;
        }

        return '';
    }
}