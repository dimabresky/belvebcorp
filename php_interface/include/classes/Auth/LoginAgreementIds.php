<?php

namespace Belveb\Auth;

use Bitrix\Main\HttpRequest;

/**
 * Normalizes agreementIds from component action POST (arrays, indexed fields, JSON).
 *
 * null means the field was not in the request. An empty list means the user cleared every agreement.
 */
final class LoginAgreementIds
{
    /**
     * @return list<int|string>|null
     */
    public static function fromRequest(HttpRequest $request): ?array
    {
        $found = self::fromSource($request->getPostList()->toArray());
        if ($found !== null) {
            return $found;
        }
        $found = self::fromPayload($request->getPost('bx_data'));
        if ($found !== null) {
            return $found;
        }

        return self::fromSource($request->toArray());
    }

    /**
     * @return list<int|string>|null
     */
    public static function fromPayload(mixed $raw): ?array
    {
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        return self::fromSource($decoded);
    }

    /**
     * @param array<string, mixed> $post
     * @return list<int|string>|null
     */
    public static function fromSource(array $post): ?array
    {
        if (!self::hasField($post)) {
            if ((string) ($post['agreementIdsPosted'] ?? '') === 'Y') {
                return [];
            }

            return null;
        }

        return self::fromPost($post);
    }

    /**
     * @param array<string, mixed> $post
     * @return list<int|string>
     */
    public static function fromPost(array $post): array
    {
        $ids = [];
        if (array_key_exists('agreementIds', $post)) {
            $raw = $post['agreementIds'];
            if (is_array($raw)) {
                foreach ($raw as $id) {
                    $ids[] = $id;
                }
            } elseif (is_scalar($raw) && (string) $raw !== '') {
                $ids[] = $raw;
            }
        }
        foreach ($post as $key => $value) {
            if (!is_string($key) || preg_match('/^agreementIds\[\d+\]$/', $key) !== 1) {
                continue;
            }
            if (is_scalar($value) && (string) $value !== '') {
                $ids[] = $value;
            }
        }

        return array_values($ids);
    }

    /**
     * @param array<string, mixed> $post
     */
    private static function hasField(array $post): bool
    {
        if (array_key_exists('agreementIds', $post)) {
            return true;
        }
        foreach (array_keys($post) as $key) {
            if (is_string($key) && preg_match('/^agreementIds\[\d+\]$/', $key) === 1) {
                return true;
            }
        }

        return false;
    }
}
