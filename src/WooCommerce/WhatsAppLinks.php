<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\ContactApi;
use CbOrderCare\Domain\ShippingKind;
use CbOrderCare\Domain\WhatsAppLink;
use WC_Order;

/** Asks CommerceOS for the link that confirms a customer's WhatsApp number and sends their tracking there. */
final class WhatsAppLinks
{
    public function __construct(private readonly ContactApi $api)
    {
    }

    /** Only a parcel has tracking messages. */
    public function isFor(WC_Order $order): bool
    {
        $methods = array_map(static fn($line) => (string) $line->get_method_id(), array_values($order->get_shipping_methods()));
        return $this->api->isReady() && $methods !== [] && ShippingKind::isParcel($methods);
    }

    /** Only for someone who came with the order's private link: that proves the email address is theirs. */
    public function request(WC_Order $order): WhatsAppLink
    {
        $answer = wp_safe_remote_post($this->api->endpoint('whatsapp-links'), [
            'timeout' => 8,
            'redirection' => 0, // the key goes to this address only
            'headers' => ['Authorization' => 'Bearer ' . $this->api->key, 'Content-Type' => 'application/json', 'Accept' => 'application/json'],
            'body' => wp_json_encode([
                'email' => $order->get_billing_email(),
                'delivery' => 'return',
                'order_number' => (string) $order->get_order_number(),
                'tracking_channel' => 'whatsapp',
            ]),
        ]);
        $status = (int) wp_remote_retrieve_response_code($answer);
        $link = WhatsAppLink::fromAnswer($status, wp_remote_retrieve_body($answer));
        if ($link->problem === WhatsAppLink::UNAVAILABLE) {
            $reason = is_wp_error($answer) ? $answer->get_error_code() : trim("$status $link->code");
            wc_get_logger()->error('WhatsApp link for order ' . $order->get_id() . ': ' . $reason, ['source' => 'cb-order-care']);
        }
        return $link;
    }
}
