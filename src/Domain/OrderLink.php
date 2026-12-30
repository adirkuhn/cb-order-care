<?php

namespace CbOrderCare\Domain;

/**
 * The private link to one order. Nothing is stored: the token is a signature
 * over the order, its billing email and the expiry, so a link sent to an old
 * address stops working once the order has a new one.
 */
final class OrderLink
{
    public const LIFETIME = 2 * 86400;

    public function __construct(
        private readonly string $secret,
        private readonly int $orderId,
        private readonly string $orderKey,
        private readonly string $email,
        private readonly int $expires,
    ) {
    }

    public function token(): string
    {
        $data = implode('|', ['cb-order-care', $this->orderId, $this->orderKey, strtolower(trim($this->email)), $this->expires]);
        return rtrim(strtr(base64_encode(hash_hmac('sha256', $data, $this->secret, true)), '+/', '-_'), '=');
    }

    public function accepts(string $token, int $now): bool
    {
        // The upper bound closes links from when they lasted 30 days.
        return $this->isGenuine($token) && $now <= $this->expires && $this->expires <= $now + self::LIFETIME;
    }

    /** Made by us for this order and its present email, expired or not. */
    public function isGenuine(string $token): bool
    {
        return $this->secret !== '' && $this->orderKey !== '' && hash_equals($this->token(), $token);
    }
}
