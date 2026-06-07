<?php
declare(strict_types=1);

namespace CartPreset\Service;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class TokenService
{
    public function getFrontToken(): string
    {
        $context = \Context::getContext();
        $idGuest = isset($context->cookie->id_guest) ? (int) $context->cookie->id_guest : 0;

        return hash_hmac('sha256', 'cartpreset|front|' . $idGuest, _COOKIE_KEY_);
    }

    public function isFrontTokenValid(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($this->getFrontToken(), $token);
    }

    public function normalizeRequestUuid(string $requestUuid): string
    {
        $requestUuid = trim($requestUuid);

        if (preg_match('/^[A-Za-z0-9_-]{8,64}$/', $requestUuid) === 1) {
            return $requestUuid;
        }

        return bin2hex(random_bytes(16));
    }
}
