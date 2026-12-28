<?php

namespace CbOrderCare\Domain;

/** A customer's request for another email address: first confirmed on the new address, then approved by the shop. */
final class EmailChange
{
    public const LIFETIME = 2 * 86400;

    private function __construct(
        public readonly string $email,
        private readonly string $codeHash,
        public readonly string $lang,
        public readonly int $requestedAt,
        public readonly bool $confirmed,
    ) {
    }

    public static function request(string $email, string $code, string $lang, int $now): self
    {
        return new self($email, hash('sha256', $code), $lang, $now, false);
    }

    public function canConfirm(string $code, int $now): bool
    {
        return !$this->confirmed && $code !== '' && $now <= $this->requestedAt + self::LIFETIME && hash_equals($this->codeHash, hash('sha256', $code));
    }

    public function confirm(): self
    {
        return new self($this->email, $this->codeHash, $this->lang, $this->requestedAt, true);
    }

    public static function fromArray(mixed $value): ?self
    {
        if (!is_array($value) || !isset($value['email'], $value['code'], $value['lang'], $value['at'], $value['confirmed'])) {
            return null;
        }
        return new self((string) $value['email'], (string) $value['code'], (string) $value['lang'], (int) $value['at'], (bool) $value['confirmed']);
    }

    /** @return array{email: string, code: string, lang: string, at: int, confirmed: bool} */
    public function toArray(): array
    {
        return ['email' => $this->email, 'code' => $this->codeHash, 'lang' => $this->lang, 'at' => $this->requestedAt, 'confirmed' => $this->confirmed];
    }
}
