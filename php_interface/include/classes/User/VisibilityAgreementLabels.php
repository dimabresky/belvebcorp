<?php

namespace Belveb\User;

use Bitrix\Main\Localization\Loc;

/**
 * Canonical checkbox labels for colleague-visibility UserConsent agreements (admin DB).
 */
final class VisibilityAgreementLabels
{
    /** Roles whose LABEL_TEXT is rewritten by {@see VisibilityAgreementLabelSync}. */
    public const SYNC_ROLES = [
        VisibilityAgreements::ROLE_PHONE,
        VisibilityAgreements::ROLE_BIRTHDAY,
    ];

    public static function messageCode(string $role): string
    {
        return 'BELVEB_VISIBILITY_AGREEMENT_LABEL_' . strtoupper($role);
    }

    public static function labelForRole(string $role): string
    {
        $code = self::messageCode($role);
        Loc::loadMessages(__FILE__);
        $message = Loc::getMessage($code);
        if (!is_string($message) || trim($message) === '') {
            throw new \RuntimeException('Missing phrase ' . $code);
        }

        return trim($message);
    }

    public static function needsUpdate(string $current, string $expected): bool
    {
        return trim($current) !== trim($expected);
    }
}