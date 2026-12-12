<?php

namespace Belveb\User;

/**
 * Colleague-facing mobile numbers: primary PERSONAL_MOBILE plus UF_MOB_PHONE, gated by mobile consent.
 */
final class MobPhonesDisplay
{
    /**
     * @param list<string> $select
     * @return list<string>
     */
    public static function appendSelect(array $select): array
    {
        if (!MobPhones::storageReady()) {
            return $select;
        }
        $select[] = MobPhones::FIELD;

        return array_values(array_unique($select));
    }

    /**
     * Visible mobile numbers in display order (primary first, then extras, deduped).
     *
     * @return list<string>
     */
    public static function visibleNumbers(
        string $primaryMobile,
        mixed $extrasRaw,
        bool $mobileAllowed,
        string $alsoExclude = '',
    ): array {
        if (!$mobileAllowed) {
            return [];
        }
        $primary = trim($primaryMobile);
        $extras = MobPhones::storageReady() || is_array($extrasRaw)
            ? self::extrasList($extrasRaw, $primary, $alsoExclude)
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
    public static function visibleLinks(
        string $primaryMobile,
        mixed $extrasRaw,
        bool $mobileAllowed,
        string $alsoExclude = '',
    ): array {
        $links = [];
        foreach (self::visibleNumbers($primaryMobile, $extrasRaw, $mobileAllowed, $alsoExclude) as $phone) {
            $links[] = [
                'text' => $phone,
                'href' => self::telHref($phone),
            ];
        }

        return $links;
    }

    /**
     * Work phone first, then visible mobile lines (each as a link row).
     *
     * @return list<array{text: string, href: string}>
     */
    public static function directoryContactLinks(
        string $work,
        string $primaryMobile,
        mixed $extrasRaw,
        bool $mobileAllowed,
    ): array {
        $links = [];
        $work = trim($work);
        if ($work !== '') {
            $links[] = ['text' => $work, 'href' => self::telHref($work)];
        }
        foreach (self::visibleLinks($primaryMobile, $extrasRaw, $mobileAllowed, $work) as $row) {
            $links[] = $row;
        }

        return $links;
    }

    /**
     * @return array{MOB_PHONES: list<string>, MOB_PHONES_HREFS: list<string>}
     */
    public static function profileCardExtras(
        string $primaryMobile,
        mixed $extrasRaw,
        bool $mobileAllowed,
        string $alsoExclude = '',
    ): array {
        if (!$mobileAllowed) {
            return ['MOB_PHONES' => [], 'MOB_PHONES_HREFS' => []];
        }
        if (!MobPhones::storageReady() && !is_array($extrasRaw)) {
            return ['MOB_PHONES' => [], 'MOB_PHONES_HREFS' => []];
        }
        $phones = self::extrasList($extrasRaw, $primaryMobile, $alsoExclude);
        $hrefs = [];
        foreach ($phones as $phone) {
            $hrefs[] = self::telHref($phone);
        }

        return ['MOB_PHONES' => $phones, 'MOB_PHONES_HREFS' => $hrefs];
    }

    /** @param array<string, mixed> $card */
    public static function clearProfileCardExtras(array $card): array
    {
        $card['MOB_PHONES'] = [];
        $card['MOB_PHONES_HREFS'] = [];

        return $card;
    }

    public static function telHref(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_contains($phone, '+') || str_starts_with($digits, '375')) {
            return 'tel:+' . $digits;
        }

        return 'tel:' . $digits;
    }

    /**
     * @return list<string>
     */
    private static function extrasList(mixed $extrasRaw, string $primaryMobile, string $alsoExclude = ''): array
    {
        return ProfileMobPhones::withoutMatching(
            MobPhones::list($extrasRaw),
            $primaryMobile,
            $alsoExclude,
        );
    }
}