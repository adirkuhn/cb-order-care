<?php

namespace CbOrderCare\Domain;

use DateTimeImmutable;

/**
 * A yearly or one-time holiday.
 *
 * Rules: "12-25" (every year), "2027-03-10" (once), "easter+1" (days from
 * Easter Sunday), "nth:2:7:5" (2nd Sunday of May: nth, ISO weekday, month)
 * and "kings-day" (27 April, or the 26th when that is a Sunday).
 */
final class Holiday
{
    /**
     * @param array<string, string> $names language code => name; "pt" is the fallback
     * @param int $noticeDays how many days before the holiday a delivery counts as close to it; 0 = never
     */
    public function __construct(
        public readonly string $key,
        public readonly array $names,
        public readonly string $rule,
        public readonly int $noticeDays,
        public readonly bool $closed,
    ) {
    }

    public static function isRule(string $rule): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $rule, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        }
        if (preg_match('/^(\d{2})-(\d{2})$/', $rule, $m)) {
            return checkdate((int) $m[1], (int) $m[2], 2028); // a leap year, so 02-29 is allowed
        }
        return $rule === 'kings-day'
            || preg_match('/^easter[+-]\d{1,3}$/', $rule) === 1
            || preg_match('/^nth:[1-5]:[1-7]:(?:[1-9]|1[0-2])$/', $rule) === 1;
    }

    public function name(string $lang): string
    {
        $name = $this->names[$lang] ?? '';
        return $name !== '' ? $name : ($this->names['pt'] ?? '');
    }

    /** The first date after $day (compared by date), null when there is none. */
    public function nextAfter(DateTimeImmutable $day): ?DateTimeImmutable
    {
        $year = (int) $day->format('Y');
        // Eight years covers 29 February around a century without a leap year.
        for ($y = $year; $y <= $year + 8; $y++) {
            $date = $this->dateIn($y);
            if ($date !== null && $date > $day->format('Y-m-d')) {
                return new DateTimeImmutable($date, $day->getTimezone());
            }
        }
        return null;
    }

    public function isOn(DateTimeImmutable $day): bool
    {
        return $this->dateIn((int) $day->format('Y')) === $day->format('Y-m-d');
    }

    private function dateIn(int $year): ?string
    {
        if (!self::isRule($this->rule)) {
            return null;
        }
        if (strlen($this->rule) === 10 && ctype_digit($this->rule[0])) {
            return (int) substr($this->rule, 0, 4) === $year ? $this->rule : null;
        }
        if (preg_match('/^(\d{2})-(\d{2})$/', $this->rule, $m)) {
            return checkdate((int) $m[1], (int) $m[2], $year) ? "$year-{$this->rule}" : null;
        }
        if ($this->rule === 'kings-day') {
            $day = new DateTimeImmutable("$year-04-27");
            return ($day->format('N') === '7' ? $day->modify('-1 day') : $day)->format('Y-m-d');
        }
        if (str_starts_with($this->rule, 'easter')) {
            return self::easter($year)->modify(substr($this->rule, 6) . ' days')->format('Y-m-d');
        }

        [, $nth, $weekday, $month] = array_map('intval', explode(':', $this->rule));
        $first = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $offset = ($weekday - (int) $first->format('N') + 7) % 7 + ($nth - 1) * 7;
        $date = $first->modify("+$offset days");
        return (int) $date->format('n') === $month ? $date->format('Y-m-d') : null;
    }

    /** Easter Sunday, Gregorian calendar (Meeus/Jones/Butcher). */
    private static function easter(int $year): DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, intdiv($n, 31), $n % 31 + 1));
    }
}
