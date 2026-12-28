<?php

namespace CbOrderCare\Domain;

/** A billing or shipping address as a customer may correct it. The country is given by the order. */
final class Address
{
    public const FIELDS = ['first_name', 'last_name', 'company', 'address_1', 'address_2', 'postcode', 'city', 'state'];
    private const REQUIRED = ['first_name', 'last_name', 'address_1', 'postcode', 'city'];
    /** Countries where every address has a house number. */
    private const NUMBERED = ['NL', 'BE', 'DE', 'LU', 'AT', 'CH', 'FR', 'IT', 'PL'];

    /** @param array<string, string> $fields FIELDS and country */
    private function __construct(public readonly array $fields)
    {
    }

    public static function fromInput(array $input, string $country): self
    {
        $fields = [];
        foreach (self::FIELDS as $name) {
            $value = $input[$name] ?? '';
            $value = is_string($value) ? strip_tags($value) : '';
            $value = trim(preg_replace('/[\p{C}\s]+/u', ' ', $value) ?? '');
            $fields[$name] = mb_substr($value, 0, 100);
        }
        return new self($fields + ['country' => $country]);
    }

    /** @return string[] names of the fields to correct */
    public function problems(bool $postcodeValid, bool $needsState): array
    {
        $problems = [];
        foreach (self::REQUIRED as $name) {
            $wrong = $this->fields[$name] === ''
                || ($name === 'postcode' && !$postcodeValid)
                || ($name === 'address_1' && !$this->hasHouseNumber());
            if ($wrong) {
                $problems[] = $name;
            }
        }
        if ($needsState && $this->fields['state'] === '') {
            $problems[] = 'state';
        }
        return $problems;
    }

    public function equals(self $other): bool
    {
        $plain = static fn(array $fields) => array_map(static fn($v) => mb_strtolower(preg_replace('/\s+/u', '', $v) ?? ''), $fields);
        return $plain($this->fields) == $plain($other->fields);
    }

    /** Enough for the customer to recognise it, not enough for someone else to learn it. */
    public function masked(): string
    {
        $postcode = preg_replace(['/(?<=\d)\s*[A-Za-z]{2}$/', '/-\w+$/'], [' **', '-***'], $this->fields['postcode']) ?? '';
        return trim(mb_substr($this->fields['address_1'], 0, 3) . '*** ' . $postcode . ' ' . $this->fields['city']);
    }

    public function line(): string
    {
        $f = $this->fields;
        return implode(', ', array_filter([
            trim($f['first_name'] . ' ' . $f['last_name']), $f['company'], $f['address_1'], $f['address_2'],
            trim($f['postcode'] . ' ' . $f['city']), $f['state'], $f['country'],
        ], static fn($part) => $part !== ''));
    }

    private function hasHouseNumber(): bool
    {
        return !in_array($this->fields['country'], self::NUMBERED, true)
            || preg_match('/\d/', $this->fields['address_1'] . $this->fields['address_2']) === 1;
    }
}
