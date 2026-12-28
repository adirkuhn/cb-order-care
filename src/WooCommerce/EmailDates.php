<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\DateFormat;
use CbOrderCare\Domain\Settings;
use WC_Order;

/** Writes the order date in a customer email the way the email's language does. */
final class EmailDates
{
    private const HOOK = 'woocommerce_email_order_details';

    public function __construct(private readonly Settings $settings)
    {
    }

    public function register(): void
    {
        // Only around WooCommerce's order table (10): no other date on the site changes.
        add_action(self::HOOK, [$this, 'start'], 1, 2);
        add_action(self::HOOK, [$this, 'stop'], 999);
    }

    public function unregister(): void
    {
        remove_action(self::HOOK, [$this, 'start'], 1);
        remove_action(self::HOOK, [$this, 'stop'], 999);
        $this->stop();
    }

    public function start(mixed $order, mixed $sentToAdmin = false): void
    {
        if (!$sentToAdmin && $order instanceof WC_Order && $this->settings->isActiveFor($order->get_billing_email())) {
            add_filter('woocommerce_date_format', [$this, 'format']);
        }
    }

    public function stop(): void
    {
        remove_filter('woocommerce_date_format', [$this, 'format']);
    }

    public function format(mixed $format): string
    {
        return DateFormat::for(substr(determine_locale(), 0, 2), (string) $format);
    }
}
