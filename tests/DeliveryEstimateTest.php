<?php

use CbOrderCare\Domain\DeliveryTimes;
use CbOrderCare\Domain\ShopCalendar;
use PHPUnit\Framework\TestCase;

final class DeliveryEstimateTest extends TestCase
{
    private function estimate(string $ordered, string $country): array
    {
        $times = new DeliveryTimes([1, 2], ['NL' => [2, 4], 'BE' => [3, 5]], [4, 8]);
        $e = $times->estimate(new DateTimeImmutable($ordered), $country, new ShopCalendar([], ['2027-02-09']));
        return [$e->deliverFrom->format('Y-m-d'), $e->deliverTo->format('Y-m-d')];
    }

    public function test_each_country_has_its_range(): void
    {
        self::assertSame(['2027-02-03', '2027-02-05'], $this->estimate('2027-02-01 09:00', 'NL'));
        self::assertSame(['2027-02-04', '2027-02-08'], $this->estimate('2027-02-01 09:00', 'be'));
        self::assertSame(['2027-02-05', '2027-02-12'], $this->estimate('2027-02-01 09:00', 'DE'));
    }

    public function test_friday_evening_skips_the_weekend_and_a_closed_day(): void
    {
        self::assertSame(['2027-02-10', '2027-02-12'], $this->estimate('2027-02-05 22:30', 'NL'));
    }
}
