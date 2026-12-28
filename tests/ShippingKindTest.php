<?php

use CbOrderCare\Domain\ShippingKind;
use PHPUnit\Framework\TestCase;

final class ShippingKindTest extends TestCase
{
    /** @dataProvider orders */
    public function test_only_carrier_orders_are_parcels(array $methods, bool $expected): void
    {
        self::assertSame($expected, ShippingKind::isParcel($methods));
    }

    public static function orders(): array
    {
        return [
            'carrier' => [['wbs'], true],
            'pickup' => [['local_pickup'], false],
            'block checkout pickup' => [['pickup_location'], false],
            'frozen delivery on a booked day' => [['cb_frozen_delivery'], false],
            'nothing to ship' => [[], false],
            'mixed' => [['cb_frozen_delivery', 'wbs'], true],
        ];
    }
}
