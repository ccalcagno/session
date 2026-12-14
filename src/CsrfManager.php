<?php

declare(strict_types=1);

namespace CCalcagno\Session;

use CCalcagno\Session\Storage\AttributeBag;

final class CsrfManager
{
    private const TOKEN_KEY = '_csrf_token';

    public function __construct(
        private readonly AttributeBag $attributes
    ) {}

    public function token(): string
    {
        $token = $this->attributes->get(self::TOKEN_KEY);

        if (!is_string($token) || $token === '') {
            return $this->regenerate();
        }

        return $token;
    }

    public function regenerate(): string
    {
        $token = bin2hex(random_bytes(32));

        $this->attributes->set(self::TOKEN_KEY, $token);

        return $token;
    }

    public function validate(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        $currentToken = $this->attributes->get(self::TOKEN_KEY);

        return is_string($currentToken)
            && $currentToken !== ''
            && hash_equals($currentToken, $token);
    }
}
