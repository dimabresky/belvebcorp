<?php

namespace Belveb\Auth;

use Bitrix\Main\HttpRequest;

/**
 * Normalizes agreementIds from component action POST (arrays, indexed fields, JSON).
 */
final class LoginAgreementIds
{
    /**
     * @param list<int|string> $fallback
     * @return list<int|string>
     */
    public static function fromRequest(HttpRequest $request, array $fallback = []): array
    {
        $ids = self::fromPost($request->getPostList()->toArray());
        if ($ids === []) {
            $ids = self::fromPost($request->toArray());
        }
        if ($ids !== []) {
            return $ids;
        }

        return array_values($fallback);
    }

    /**
     * @param array<string, mixed> $post
     * @return list<int|string>
     */
    public static function fromPost(array $post): array
    {
        $ids = [];
        if (isset($post['agreementIds'])) {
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
            if (!is_string($key) || !preg_match('/^agreementIds\[\d+\]$/', $key)) {
                continue;
            }
            if (is_scalar($value) && (string) $value !== '') {
                $ids[] = $value;
            }
        }

        return array_values($ids);
    }
}