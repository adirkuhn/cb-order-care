<?php

use CbOrderCare\Domain\Holiday;
use PHPUnit\Framework\TestCase;

final class HolidayTest extends TestCase
{
    private function next(string $rule, string $after): ?string
    {
        $holiday = new Holiday('x', ['pt' => 'X'], $rule, 7, false);
        return $holiday->nextAfter(new DateTimeImmutable($after))?->format('Y-m-d');
    }

    /** @dataProvider dates */
    public function test_finds_the_next_date_of_a_rule(string $rule, string $after, ?string $expected): void
    {
        self::assertSame($expected, $this->next($rule, $after));
    }

    public static function dates(): array
    {
        return [
            'fixed, this year' => ['12-25', '2026-12-01', '2026-12-25'],
            'fixed, on the day itself goes to next year' => ['12-25', '2026-12-25', '2027-12-25'],
            'fixed, late on the day before' => ['12-25', '2026-12-24 23:59', '2026-12-25'],
            'over the year change' => ['01-01', '2026-12-28', '2027-01-01'],
            'one date' => ['2027-03-10', '2027-01-01', '2027-03-10'],
            'one date in the past' => ['2027-03-10', '2027-03-11', null],
            'easter 2027' => ['easter+0', '2027-01-01', '2027-03-28'],
            'easter 2028' => ['easter+0', '2027-03-28', '2028-04-16'],
            'easter monday' => ['easter+1', '2027-01-01', '2027-03-29'],
            'carnival' => ['easter-47', '2027-01-01', '2027-02-09'],
            'mothers day, second sunday of may' => ['nth:2:7:5', '2027-01-01', '2027-05-09'],
            'fathers day nl, third sunday of june' => ['nth:3:7:6', '2027-01-01', '2027-06-20'],
            'fathers day br, second sunday of august' => ['nth:2:7:8', '2027-01-01', '2027-08-08'],
            'first of the month is that weekday' => ['nth:1:5:1', '2026-12-01', '2027-01-01'],
            'kings day' => ['kings-day', '2027-01-01', '2027-04-27'],
            'kings day on a sunday moves to saturday' => ['kings-day', '2031-01-01', '2031-04-26'],
        ];
    }

    public function test_29_february_only_exists_in_leap_years(): void
    {
        self::assertSame('2028-02-29', $this->next('02-29', '2027-01-01'));
    }

    /** @dataProvider rules */
    public function test_knows_a_valid_rule(string $rule, bool $valid): void
    {
        self::assertSame($valid, Holiday::isRule($rule));
    }

    public static function rules(): array
    {
        return [['12-25', true], ['13-01', false], ['2027-02-30', false], ['2027-02-28', true], ['easter+1', true], ['nth:2:7:5', true], ['nth:6:7:5', false], ['kings-day', true], ['', false], ['soon', false]];
    }

    public function test_name_falls_back_to_portuguese(): void
    {
        $holiday = new Holiday('x', ['pt' => 'Natal', 'nl' => 'Kerst', 'en' => ''], '12-25', 7, false);
        self::assertSame('Kerst', $holiday->name('nl'));
        self::assertSame('Natal', $holiday->name('en'));
    }
}
