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
        $cookie = \Context::getContext()->cookie;
        $cartId = (int) ($cookie->id_cart ?? 0);
        $customerId = (int) ($cookie->id_customer ?? 0);

        return hash_hmac('sha256', $cartId . '|' . $customerId . '|cartpreset', _COOKIE_KEY_);
    }

    public function isFrontTokenValid(?string $token): bool
    {
        return is_string($token) && hash_equals($this->getFrontToken(), $token);
    }
}
