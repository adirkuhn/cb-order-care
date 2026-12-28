<?php

use CbOrderCare\Domain\Holiday;
use CbOrderCare\Domain\ShopCalendar;
use PHPUnit\Framework\TestCase;

final class ShopCalendarTest extends TestCase
{
    private function calendar(): ShopCalendar
    {
        return new ShopCalendar([
            new Holiday('christmas', ['pt' => 'Natal'], '12-25', 7, true),
            new Holiday('new-year', ['pt' => 'Ano Novo'], '01-01', 3, true),
            new Holiday('valentines', ['pt' => 'Valentine'], '02-14', 5, false),
            new Holiday('boxing', ['pt' => '26 dez'], '12-26', 0, true),
        ], ['2027-01-04']);
    }

    private function day(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date, new DateTimeZone('Europe/Amsterdam'));
    }

    public function test_closed_days_are_the_list_and_the_closed_holidays(): void
    {
        self::assertSame(
            ['2026-12-25', '2026-12-26', '2027-01-01', '2027-01-04'],
            $this->calendar()->closedDays($this->day('2026-12-20'), $this->day('2027-02-28'))
        );
    }

    public function test_an_open_holiday_does_not_close_the_shop(): void
    {
        self::assertFalse($this->calendar()->isClosed($this->day('2027-02-14')));
    }

    /** @dataProvider additions */
    public function test_adds_business_days(string $from, int $days, string $expected): void
    {
        self::assertSame($expected, $this->calendar()->addBusinessDays($this->day($from), $days)->format('Y-m-d'));
    }

    public static function additions(): array
    {
        return [
            'inside the week' => ['2027-02-01 10:00', 2, '2027-02-03'],
            'friday evening' => ['2027-02-05 22:00', 1, '2027-02-08'],
            'saturday' => ['2027-02-06 10:00', 1, '2027-02-08'],
            'over christmas' => ['2026-12-24 10:00', 1, '2026-12-28'],
            'over new year and a closed monday' => ['2026-12-31 10:00', 1, '2027-01-05'],
        ];
    }

    /** @dataProvider notices */
    public function test_finds_the_holiday_a_delivery_is_close_to(string $ordered, string $delivery, ?string $expected): void
    {
        self::assertSame($expected, $this->calendar()->holidayNear($this->day($ordered), $this->day($delivery))?->key);
    }

    public static function notices(): array
    {
        return [
            'well before' => ['2026-12-01', '2026-12-07', null],
            'first day of the notice' => ['2026-12-14', '2026-12-18', 'christmas'],
            'one day too early' => ['2026-12-11', '2026-12-17', null],
            'delivery after the holiday' => ['2026-12-23', '2026-12-30', 'christmas'],
            'ordered on the holiday: the next one' => ['2026-12-25', '2026-12-31', 'new-year'],
            'zero notice days never shows' => ['2027-01-02', '2027-01-08', null],
        ];
    }
}
