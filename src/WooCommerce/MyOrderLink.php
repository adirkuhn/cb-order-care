<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\OrderLink;
use WC_Order;

/** Addresses of the "my order" page. A query string on the home address: page caches skip it. */
final class MyOrderLink
{
    public const ENDPOINT = 'cboc-order';

    public static function url(WC_Order $order, string $lang): string
    {
        $expires = time() + OrderLink::LIFETIME;
        return self::address(['o' => $order->get_id(), 'x' => $expires, 'l' => $lang, 't' => self::link($order, $expires)->token()]);
    }

    /** The same page, with the address form open. */
    public static function addressUrl(WC_Order $order, string $lang): string
    {
        return self::url($order, $lang) . '&edit=address#address';
    }

    /** The same page, at the part that explains WhatsApp and has its button. */
    public static function whatsAppInfoUrl(WC_Order $order, string $lang): string
    {
        return self::url($order, $lang) . '#whatsapp';
    }

    /** Goes on to WhatsApp, with the message ready to send. */
    public static function whatsAppUrl(WC_Order $order, string $lang): string
    {
        return self::url($order, $lang) . '&go=whatsapp';
    }

    /** Only confirms an email address: it does not open the order. */
    public static function confirmUrl(WC_Order $order, string $code, string $lang): string
    {
        return self::address(['o' => $order->get_id(), 'l' => $lang, 'c' => $code]);
    }

    public static function accepts(WC_Order $order, int $expires, string $token): bool
    {
        return self::link($order, $expires)->accepts($token, time());
    }

    /** True for a link we sent to the order's present email, also after it expired. */
    public static function isGenuine(WC_Order $order, int $expires, string $token): bool
    {
        return self::link($order, $expires)->isGenuine($token);
    }

    public static function address(array $args, string $endpoint = self::ENDPOINT): string
    {
        // The home option, not home_url(): translation plugins add a language to that.
        return add_query_arg(array_map('rawurlencode', array_map('strval', ['wc-api' => $endpoint] + $args)), trailingslashit((string) get_option('home')));
    }

    private static function link(WC_Order $order, int $expires): OrderLink
    {
        return new OrderLink(wp_salt('auth'), $order->get_id(), $order->get_order_key(), $order->get_billing_email(), $expires);
    }
}
