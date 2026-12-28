<?php

namespace CbOrderCare\Domain;

use DateTimeImmutable;

/** How many business days shipping and delivery take, counted from the order. */
final class DeliveryTimes
{
    /**
     * @param array{int, int} $ship
     * @param array<string, array{int, int}> $countries ISO country code => days until delivered
     * @param array{int, int} $other every other country
     */
    public function __construct(
        public readonly array $ship,
        private readonly array $countries,
        private readonly array $other,
    ) {
    }

    /** @return array{int, int} */
    public function range(string $country): array
    {
        return $this->countries[strtoupper($country)] ?? $this->other;
    }

    public function estimate(DateTimeImmutable $ordered, string $country, ShopCalendar $calendar): DeliveryEstimate
    {
        [$from, $to] = $this->range($country);
        return new DeliveryEstimate($calendar->addBusinessDays($ordered, $from), $calendar->addBusinessDays($ordered, $to));
    }
}
