<?php

namespace Belveb\Vacancies;

use Belveb\User\Avatar;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

/**
 * Public JSON for a vacancy card. Keys are a whitelist.
 */
final class VacancyCard
{
    /** @var list<string> */
    public const KEYS = [
        'id',
        'name',
        'office',
        'department',
        'city',
        'location',
        'place',
        'date',
        'dateIso',
        'managerial',
        'blocks',
        'documents',
        'contact',
        'applied',
    ];

    /** @var array<string, string> */
    private const BLOCKS = [
        'tasks' => 'BELVEB_VACANCIES_BLOCK_TASKS',
        'requirements' => 'BELVEB_VACANCIES_BLOCK_REQUIREMENTS',
        'competencies' => 'BELVEB_VACANCIES_BLOCK_COMPETENCIES',
        'offer' => 'BELVEB_VACANCIES_BLOCK_OFFER',
    ];

    /**
     * @param array<string, mixed> $row prepared reader row
     * @return array<string, mixed>
     */
    public static function public(array $row, bool $applied = false): array
    {
        $contact = self::contact($row['contact'] ?? null);
        $card = [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'office' => (string) ($row['office'] ?? ''),
            'department' => (string) ($row['department'] ?? ''),
            'city' => (string) ($row['city'] ?? ''),
            'location' => (string) ($row['location'] ?? ''),
            'place' => (string) ($row['place'] ?? ''),
            'date' => (string) ($row['date'] ?? ''),
            'dateIso' => (string) ($row['dateIso'] ?? ''),
            'managerial' => (bool) ($row['managerial'] ?? false),
            'blocks' => self::blocks($row),
            'documents' => self::documents($row['documents'] ?? []),
            'contact' => $contact,
            'applied' => $applied,
        ];

        return $card;
    }

    public static function place(string $city, string $location): string
    {
        $parts = array_values(array_filter([$city, $location], static fn (string $part): bool => $part !== ''));

        return implode(', ', $parts);
    }

    public static function formatDate(string $iso): string
    {
        if ($iso === '') {
            return '';
        }
        $parsed = \DateTime::createFromFormat('Y-m-d', $iso);
        if (!$parsed instanceof \DateTime) {
            return '';
        }
        $format = Loc::getMessage('BELVEB_VACANCIES_DATE_FORMAT');

        return $parsed->format(is_string($format) && $format !== '' ? $format : 'd.m.Y');
    }

    /**
     * @param array<string, mixed> $row
     * @return list<array{code: string, title: string, html: string}>
     */
    public static function blocks(array $row): array
    {
        $from = $row['blocks'] ?? null;
        if (is_array($from)) {
            $blocks = [];
            foreach ($from as $block) {
                if (!is_array($block)) {
                    continue;
                }
                $html = self::html((string) ($block['html'] ?? ''));
                $code = (string) ($block['code'] ?? '');
                if ($html === '' || !isset(self::BLOCKS[$code])) {
                    continue;
                }
                $title = (string) ($block['title'] ?? '');
                if ($title === '') {
                    $title = (string) Loc::getMessage(self::BLOCKS[$code]);
                }
                $blocks[] = ['code' => $code, 'title' => $title, 'html' => $html];
            }

            return $blocks;
        }
        $blocks = [];
        foreach (self::BLOCKS as $code => $phrase) {
            $html = self::html((string) ($row[$code] ?? ''));
            if ($html === '') {
                continue;
            }
            $blocks[] = [
                'code' => $code,
                'title' => (string) Loc::getMessage($phrase),
                'html' => $html,
            ];
        }

        return $blocks;
    }

    /**
     * @param mixed $rows
     * @return list<array{name: string, ext: string, sizeText: string, src: string}>
     */
    public static function documents(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }
        $documents = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $src = (string) ($row['src'] ?? '');
            $name = (string) ($row['name'] ?? '');
            if ($src === '' || $name === '') {
                continue;
            }
            $ext = strtoupper((string) ($row['ext'] ?? ''));
            $documents[] = [
                'name' => $name,
                'ext' => $ext,
                'sizeText' => (string) ($row['sizeText'] ?? ''),
                'src' => $src,
            ];
        }

        return $documents;
    }

    /**
     * @param mixed $row
     * @return array{name: string, phone: string, email: string, position: string, department: string, avatar: array<string, string>}|null
     */
    public static function contact(mixed $row): ?array
    {
        if (!is_array($row)) {
            return null;
        }
        $name = trim((string) ($row['name'] ?? ''));
        $phone = trim((string) ($row['phone'] ?? ''));
        $email = trim((string) ($row['email'] ?? ''));
        if ($name === '' && $phone === '' && $email === '') {
            return null;
        }
        $position = trim((string) ($row['position'] ?? ''));
        if ($position === '') {
            $position = trim((string) Loc::getMessage('BELVEB_VACANCIES_CONTACT_ROLE'));
        }
        $avatar = self::avatar($row['avatar'] ?? null, $name);

        $phones = [];
        if (is_array($row['phones'] ?? null)) {
            foreach ($row['phones'] as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $text = trim((string) ($item['text'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $href = trim((string) ($item['href'] ?? ''));
                $phones[] = [
                    'text' => $text,
                    'href' => $href !== '' ? $href : self::telHref($text),
                ];
            }
        }
        if ($phones === [] && $phone !== '') {
            $phones[] = [
                'text' => $phone,
                'href' => self::telHref($phone),
            ];
        }

        return [
            'name' => $name,
            'phone' => $phone,
            'phones' => $phones,
            'email' => $email,
            'position' => $position,
            'department' => trim((string) ($row['department'] ?? '')),
            'avatar' => $avatar,
        ];
    }

    public static function telHref(string $phone): string
    {
        $tel = preg_replace('/[^\d+]/', '', $phone);

        return is_string($tel) && $tel !== '' ? 'tel:' . $tel : '';
    }

    /**
     * Cached rows may still hold htmlspecialchars'd markup. Decode then sanitize for v-html.
     */
    private static function html(string $html): string
    {
        $html = trim(htmlspecialchars_decode($html, ENT_QUOTES | ENT_HTML5));
        if ($html === '') {
            return '';
        }
        $sanitizer = new \CBXSanitizer();
        $sanitizer->SetLevel(\CBXSanitizer::SECURE_LEVEL_MIDDLE);
        $sanitizer->ApplyDoubleEncode(false);

        return trim($sanitizer->SanitizeHtml($html));
    }

    /**
     * @param mixed $row
     * @return array{photo: string, initials: string, color: string, bg: string, text: string, alt: string}
     */
    private static function avatar(mixed $row, string $name): array
    {
        $avatar = is_array($row) ? $row : [];
        $photo = (string) ($avatar['photo'] ?? '');
        $initials = trim((string) ($avatar['initials'] ?? ''));
        $color = (string) ($avatar['color'] ?? '');
        $bg = (string) ($avatar['bg'] ?? '');
        $text = (string) ($avatar['text'] ?? '');
        $alt = (string) ($avatar['alt'] ?? '');
        if ($photo === '' && $initials === '' && $name !== '') {
            $fallback = Avatar::unnamed(0, $name, 85);
            $initials = $fallback['initials'];
            $color = $color !== '' ? $color : $fallback['color'];
            $bg = $bg !== '' ? $bg : $fallback['bg'];
            $text = $text !== '' ? $text : $fallback['text'];
            $alt = $alt !== '' ? $alt : $fallback['alt'];
        }

        return [
            'photo' => $photo,
            'initials' => $initials,
            'color' => $color,
            'bg' => $bg,
            'text' => $text,
            'alt' => $alt,
        ];
    }
}
