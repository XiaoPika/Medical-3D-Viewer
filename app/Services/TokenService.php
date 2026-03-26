<?php

declare(strict_types=1);

namespace App\Services;

final class TokenService
{
    private $securityConfig;

    public function __construct(array $securityConfig)
    {
        $this->securityConfig = $securityConfig;
    }

    public function generateCaseToken(): string
    {
        $length = (int) ($this->securityConfig['token']['length'] ?? 32);
        $bytes = max(16, (int) ceil($length / 2));

        return substr(bin2hex(random_bytes($bytes)), 0, $length);
    }
}
