<?php

namespace Belveb\User;

/**
 * Colleague-facing work numbers: primary WORK_PHONE plus UF_WORK_PHONE (no mobile-consent gate).
 */
final class WorkPhonesDisplay
{
    /**
     * @param list<string> $select
     * @return list<string>
     */
    public static function appendSelect(array $select): array
    {
        if (!WorkPhones::storageReady()) {
            return $select;
        }
        $select[] = WorkPhones::FIELD;

        return array_values(array_unique($select));
    }

    /**
     * Visible work numbers in display order (primary first, then extras, deduped).
     *
     * @return list<string>
     */
    public static function visibleNumbers(string $primaryWork, mixed $extrasRaw): array
    {
        $primary = trim($primaryWork);
        $extras = WorkPhones::storageReady() || is_array($extrasRaw)
            ? self::extrasList($extrasRaw, $primary)
            : [];
        $lines = [];
        if ($primary !== '') {
            $lines[] = $primary;
        }
        foreach ($extras as $phone) {
            $lines[] = $phone;
        }

        return $lines;
    }

    /**
     * @return list<array{text: string, href: string}>
     */
    public static function visibleLinks(string $primaryWork, mixed $extrasRaw): array
    {
        $links = [];
        foreach (self::visibleNumbers($primaryWork, $extrasRaw) as $phone) {
            $links[] = [
                'text' => $phone,
                'href' => self::telHref($phone),
            ];
        }

        return $links;
    }

    /**
     * Work lines first (primary + extras), then visible mobile lines.
     *
     * @return list<array{text: string, href: string}>
     */
    public static function directoryContactLinks(
        string $work,
        mixed $workExtrasRaw,
        string $primaryMobile,
        mixed $mobExtrasRaw,
        bool $mobileAllowed,
    ): array {
        $links = self::visibleLinks($work, $workExtrasRaw);
        $workTrim = trim($work);
        foreach (MobPhonesDisplay::visibleLinks($primaryMobile, $mobExtrasRaw, $mobileAllowed, $workTrim) as $row) {
            $links[] = $row;
        }

        return $links;
    }

    /**
     * @return array{WORK_PHONES: list<string>, WORK_PHONES_HREFS: list<string>}
     */
    public static function profileCardExtras(string $primaryWork, mixed $extrasRaw): array
    {
        if (!WorkPhones::storageReady() && !is_array($extrasRaw)) {
            return ['WORK_PHONES' => [], 'WORK_PHONES_HREFS' => []];
        }
        $phones = self::extrasList($extrasRaw, $primaryWork);
        $hrefs = [];
        foreach ($phones as $phone) {
            $hrefs[] = self::telHref($phone);
        }

        return ['WORK_PHONES' => $phones, 'WORK_PHONES_HREFS' => $hrefs];
    }

    /** @param array<string, mixed> $card */
    public static function clearProfileCardExtras(array $card): array
    {
        $card['WORK_PHONES'] = [];
        $card['WORK_PHONES_HREFS'] = [];

        return $card;
    }

    public static function telHref(string $phone): string
    {
        return MobPhonesDisplay::telHref($phone);
    }

    /**
     * @return list<string>
     */
    private static function extrasList(mixed $extrasRaw, string $primaryWork): array
    {
        return ProfileWorkPhones::withoutPrimary(WorkPhones::list($extrasRaw), $primaryWork);
    }
}