<?php

namespace CbOrderCare\Domain;

use DateTimeImmutable;

/** The shop's holidays and the days it is closed. */
final class ShopCalendar
{
    /**
     * @param Holiday[] $holidays
     * @param string[] $closedDays Y-m-d, on top of the holidays marked closed
     */
    public function __construct(
        public readonly array $holidays,
        private readonly array $closedDays,
    ) {
    }

    public function isClosed(DateTimeImmutable $day): bool
    {
        if (in_array($day->format('Y-m-d'), $this->closedDays, true)) {
            return true;
        }
        foreach ($this->holidays as $holiday) {
            if ($holiday->closed && $holiday->isOn($day)) {
                return true;
            }
        }
        return false;
    }

    /** @return string[] every closed day from $from to $to, both included, as Y-m-d */
    public function closedDays(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $days = [];
        for ($day = $from->setTime(0, 0); $day <= $to; $day = $day->modify('+1 day')) {
            if ($this->isClosed($day)) {
                $days[] = $day->format('Y-m-d');
            }
        }
        return $days;
    }

    /** $days business days after $day: Monday to Friday, without closed days. */
    public function addBusinessDays(DateTimeImmutable $day, int $days): DateTimeImmutable
    {
        $date = $day->setTime(0, 0);
        // The limit only matters when someone closes the shop for a year.
        for ($limit = 366; $days > 0 && $limit > 0; $limit--) {
            $date = $date->modify('+1 day');
            if ((int) $date->format('N') <= 5 && !$this->isClosed($date)) {
                $days--;
            }
        }
        return $date;
    }

    /**
     * The first holiday after the order that a delivery on $delivery is close
     * to: before it by at most the holiday's notice days, or already past it.
     */
    public function holidayNear(DateTimeImmutable $ordered, DateTimeImmutable $delivery): ?Holiday
    {
        $near = null;
        $nearDate = null;
        foreach ($this->holidays as $holiday) {
            $date = $holiday->noticeDays > 0 ? $holiday->nextAfter($ordered) : null;
            if ($date === null || $date > $delivery->setTime(0, 0)->modify("+{$holiday->noticeDays} days")) {
                continue;
            }
            if ($nearDate === null || $date < $nearDate) {
                [$near, $nearDate] = [$holiday, $date];
            }
        }
        return $near;
    }
}
