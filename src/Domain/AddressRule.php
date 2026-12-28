<?php

namespace CbOrderCare\Domain;

/** When a customer may correct the address of an order without the shop's help. */
final class AddressRule
{
    /** The order leaves "processing" at the moment its shipping label is made. */
    public static function isOpen(string $status, ?Tracking $tracking): bool
    {
        return $status === 'processing' && $tracking === null;
    }

    /**
     * Another shipping zone can cost more, so only the same zone is allowed.
     *
     * @param bool|null $served whether frozen delivery serves the postcode, null when unknown
     */
    public static function canShipTo(bool $sameZone, bool $frozen, ?bool $served): bool
    {
        return $sameZone && (!$frozen || $served === true);
    }
}
