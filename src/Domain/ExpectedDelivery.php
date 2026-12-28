<?php

namespace CbOrderCare\Domain;

/** The expected delivery as the customer reads it. */
final class ExpectedDelivery
{
    public function __construct(
        public readonly string $label,
        public readonly string $from,
        public readonly string $to,
        public readonly string $sentence,
    ) {
    }
}
