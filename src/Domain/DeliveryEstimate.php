<?php

namespace CbOrderCare\Domain;

use DateTimeImmutable;

/** The first and last day an order is expected to arrive. */
final class DeliveryEstimate
{
    public function __construct(
        public readonly DateTimeImmutable $deliverFrom,
        public readonly DateTimeImmutable $deliverTo,
    ) {
    }
}
