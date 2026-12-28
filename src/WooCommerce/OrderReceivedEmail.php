<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\OrderMessage;
use CbOrderCare\Domain\Settings;
use CbOrderCare\Domain\ShippingKind;
use DateTimeImmutable;
use Throwable;
use WC_Order;

/** Adds the thank you, shipping time and holiday notice above the order table of the "order received" email. */
final class OrderReceivedEmail
{
    private const EMAIL_ID = 'customer_processing_order';

    public function __construct(private readonly Settings $settings)
    {
    }

    public function register(): void
    {
        // Before WooCommerce's order table (10).
        add_action('woocommerce_email_order_details', [$this, 'render'], 5, 4);
    }

    public function render(mixed $order, mixed $sentToAdmin = false, mixed $plainText = false, mixed $email = null): void
    {
        if ($sentToAdmin || !$order instanceof WC_Order || !is_object($email) || ($email->id ?? '') !== self::EMAIL_ID) {
            return;
        }
        try {
            $paragraphs = $this->paragraphs($order);
        } catch (Throwable $e) {
            // The customer must get the order email, with or without our texts.
            wc_get_logger()->error('Order email texts: ' . $e->getMessage(), ['source' => 'cb-order-care']);
            return;
        }
        if ($paragraphs === []) {
            return;
        }
        if ($plainText) {
            echo wp_strip_all_tags(implode("\n\n", $paragraphs)) . "\n\n"; // text/plain: no HTML entities
            return;
        }
        echo '<div style="margin:0 0 24px;padding:12px 16px;border-left:4px solid #1a7f37;background-color:#f3f8f4;">';
        foreach ($paragraphs as $i => $paragraph) {
            printf('<p style="margin:%s;">%s</p>', $i === count($paragraphs) - 1 ? '0' : '0 0 10px', esc_html($paragraph));
        }
        echo '</div>';
    }

    /** @return string[] */
    private function paragraphs(WC_Order $order): array
    {
        if (!$this->settings->isActiveFor($order->get_billing_email()) || $this->isPos($order)) {
            return [];
        }
        $date = $order->get_date_paid() ?? $order->get_date_created();
        $ordered = (new DateTimeImmutable('@' . ($date ? $date->getTimestamp() : time())))->setTimezone(wp_timezone());
        $methods = array_map(static fn($line) => (string) $line->get_method_id(), array_values($order->get_shipping_methods()));

        return OrderMessage::for(
            $ordered,
            substr(determine_locale(), 0, 2), // cb-i18n and WooCommerce switch it to the order's language
            $order->get_shipping_country() ?: $order->get_billing_country(),
            ShippingKind::isParcel($methods),
            $this->settings->times(),
            $this->settings->calendar()
        )->paragraphs();
    }

    private function isPos(WC_Order $order): bool
    {
        return in_array('akantio_pos', [$order->get_created_via(), $order->get_meta('created_via')], true);
    }
}
