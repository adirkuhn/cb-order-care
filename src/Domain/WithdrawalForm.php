<?php

namespace CbOrderCare\Domain;

/** What a customer fills in to withdraw from a purchase, cleaned. */
final class WithdrawalForm
{
    /** @param string $items the products, when it is not the whole order */
    private function __construct(public readonly string $number, public readonly string $email, public readonly string $items)
    {
    }

    public static function fromInput(array $input): self
    {
        $text = static fn(string $name): string => is_string($input[$name] ?? null) ? trim($input[$name]) : '';
        $lines = array_filter(array_map('trim', preg_split('/\R/', $text('items')) ?: []), static fn(string $line): bool => $line !== '');

        return new self(
            substr((string) preg_replace('/[^0-9A-Za-z-]/', '', $text('number')), 0, 20),
            strtolower($text('email')),
            mb_substr(implode("\n", $lines), 0, 500),
        );
    }

    public function isComplete(): bool
    {
        return $this->number !== '' && $this->email !== '';
    }

    public function matches(string $orderNumber, string $orderEmail): bool
    {
        return $this->isComplete() && $this->number === $orderNumber && hash_equals(strtolower($orderEmail), $this->email);
    }
}
