<?php

namespace Belveb\Auth;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

final class LdapDiag
{
    private const AD = [
        '525' => 'BELVEB_AUTH_AD_525',
        '52e' => 'BELVEB_AUTH_AD_52E',
        '530' => 'BELVEB_AUTH_AD_530',
        '531' => 'BELVEB_AUTH_AD_531',
        '532' => 'BELVEB_AUTH_AD_532',
        '533' => 'BELVEB_AUTH_AD_533',
        '701' => 'BELVEB_AUTH_AD_701',
        '773' => 'BELVEB_AUTH_AD_773',
        '775' => 'BELVEB_AUTH_AD_775',
    ];

    private const ERRNO = [
        -1 => 'BELVEB_AUTH_LDAP_ERR_M1',
        -11 => 'BELVEB_AUTH_LDAP_ERR_M11',
        1 => 'BELVEB_AUTH_LDAP_ERR_1',
        8 => 'BELVEB_AUTH_LDAP_ERR_8',
        32 => 'BELVEB_AUTH_LDAP_ERR_32',
        49 => 'BELVEB_AUTH_LDAP_ERR_49',
        50 => 'BELVEB_AUTH_LDAP_ERR_50',
        53 => 'BELVEB_AUTH_LDAP_ERR_53',
        81 => 'BELVEB_AUTH_LDAP_ERR_81',
    ];

    /**
     * @param mixed $link
     * @return array{step: string, errno: int, error: string, diag: string, ad: string, text: string}
     */
    public static function capture($link, string $step): array
    {
        $errno = function_exists('ldap_errno') ? (int) @ldap_errno($link) : 0;
        $error = function_exists('ldap_err2str') ? (string) @ldap_err2str($errno) : '';
        $diag = '';
        $option = defined('LDAP_OPT_DIAGNOSTIC_MESSAGE') ? LDAP_OPT_DIAGNOSTIC_MESSAGE : 0x0032;
        if (function_exists('ldap_get_option')) {
            $value = '';
            if (@ldap_get_option($link, $option, $value) === true && is_string($value)) {
                $diag = $value;
            }
            if ($diag === '' && $option !== 0x0032) {
                $value = '';
                if (@ldap_get_option($link, 0x0032, $value) === true && is_string($value)) {
                    $diag = $value;
                }
            }
        }
        $ad = self::adCode($diag);

        return [
            'step' => $step,
            'errno' => $errno,
            'error' => $error,
            'diag' => $diag,
            'ad' => $ad,
            'text' => self::text($ad, $errno),
        ];
    }

    /**
     * @param mixed $link
     */
    public static function fail($link, string $step, string $code): AuthException
    {
        return new AuthException($code, self::capture($link, $step));
    }

    public static function adCode(string $diag): string
    {
        if (preg_match('/\bdata\s+([0-9a-fA-F]{3})\b/', $diag, $match) !== 1) {
            return '';
        }

        return strtolower($match[1]);
    }

    public static function text(string $ad, int $errno): string
    {
        $ad = strtolower($ad);
        if (isset(self::AD[$ad])) {
            $message = self::phrase(self::AD[$ad]);
            if ($message !== '') {
                return $message;
            }
        }
        if (isset(self::ERRNO[$errno])) {
            $message = self::phrase(self::ERRNO[$errno]);
            if ($message !== '') {
                return $message;
            }
        }

        return self::phrase('BELVEB_AUTH_LDAP_ERR_OTHER');
    }

    public static function phrase(string $key): string
    {
        $message = Loc::getMessage($key);

        return is_string($message) ? $message : '';
    }

    /**
     * @return array{step: string, errno: int, error: string, diag: string, ad: string, text: string}
     */
    public static function plain(string $step, string $phrase = ''): array
    {
        $key = $phrase !== '' ? $phrase : 'BELVEB_AUTH_STEP_' . strtoupper($step);

        return [
            'step' => $step,
            'errno' => 0,
            'error' => '',
            'diag' => '',
            'ad' => '',
            'text' => self::phrase($key),
        ];
    }
}
