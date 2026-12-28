<?php

namespace CbOrderCare\Domain;

/** How often something was done on an order in the last day. */
final class Attempts
{
    private const DAY = 86400;

    /** @param array<string, int[]> $times */
    private function __construct(private readonly array $times)
    {
    }

    public static function fromArray(mixed $value): self
    {
        $times = [];
        foreach (is_array($value) ? $value : [] as $kind => $list) {
            $times[(string) $kind] = array_map('intval', is_array($list) ? array_values($list) : []);
        }
        return new self($times);
    }

    public function allows(string $kind, int $perDay, int $now): bool
    {
        return count($this->recent($kind, $now)) < $perDay;
    }

    public function add(string $kind, int $now): self
    {
        return new self([$kind => [...$this->recent($kind, $now), $now]] + $this->times);
    }

    public function toArray(): array
    {
        return $this->times;
    }

    /** @return int[] */
    private function recent(string $kind, int $now): array
    {
        return array_values(array_filter($this->times[$kind] ?? [], static fn($at) => $at > $now - self::DAY));
    }
}
