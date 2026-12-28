<?php

namespace CbOrderCare\Domain;

final class ShippingKind
{
    /** Methods without a carrier: collected in the shop, or delivered on a day the customer booked. */
    private const NO_CARRIER = ['local_pickup', 'pickup_location', 'cb_frozen_delivery'];

    /** @param string[] $methodIds the order's shipping methods */
    public static function isParcel(array $methodIds): bool
    {
        return array_diff($methodIds, self::NO_CARRIER) !== [];
    }
}
