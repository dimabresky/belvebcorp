<?php

namespace Belveb\Auth;

/**
 * A refused auth step. The code is failed, unavailable, rejected, access_denied, host, port, tls, attribute, email, debug or debug_ips.
 *
 * Context is diagnostics for the log and the admin page. It never contains a password.
 */
final class AuthException extends \RuntimeException
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public readonly string $error,
        array $context = [],
    ) {
        unset(
            $context['password'],
            $context['bind_password'],
            $context['bindPassword'],
            $context['passwd'],
        );
        $this->context = $context;
        parent::__construct($error);
    }

    /**
     * @var array<string, mixed>
     */
    public readonly array $context;
}
