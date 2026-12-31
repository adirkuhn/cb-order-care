<?php

namespace CbOrderCare\WooCommerce;

use WC_Order;

final class OrderSource
{
    /** Sold at the counter, not online. */
    public static function isPos(WC_Order $order): bool
    {
        return in_array('akantio_pos', [$order->get_created_via(), $order->get_meta('created_via')], true);
    }
}
