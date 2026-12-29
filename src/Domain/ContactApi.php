<?php

namespace CbOrderCare\Domain;

/** Where CommerceOS answers about a customer's contact choices, and the shop's server key for it. */
final class ContactApi
{
    private const PATH = '/api/v1/channel/v1/contacts/';

    private function __construct(public readonly string $address, public readonly string $key)
    {
    }

    public static function from(mixed $address, mixed $key): self
    {
        $address = is_string($address) ? preg_replace('~(?:/api/v1)?/*$~', '', trim($address)) : '';
        $key = is_string($key) ? trim($key) : '';
        return new self(
            // Host and port only: no user, path or query.
            preg_match('~^https://[a-z0-9.-]+(?::\d+)?$~i', $address) ? $address : '',
            preg_match('/^[\x21-\x7e]{1,500}$/D', $key) ? $key : ''
        );
    }

    public function isReady(): bool
    {
        return $this->address !== '' && $this->key !== '';
    }

    public function endpoint(string $name): string
    {
        return $this->address . self::PATH . $name;
    }
}
