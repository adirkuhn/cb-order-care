<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\DeliveryRules;
use CbOrderCare\Domain\MessageHtml;
use CbOrderCare\Domain\OrderMessage;
use CbOrderCare\Domain\PageTexts;
use CbOrderCare\Domain\Settings;
use CbOrderCare\Domain\ShippingKind;
use DateTimeImmutable;
use Throwable;
use WC_Order;

/** Adds the thank you, shipping time and holiday notice above the order table of the "order received" email. */
final class OrderReceivedEmail
{
    private const EMAIL_ID = 'customer_processing_order';

    public function __construct(private readonly Settings $settings, private readonly ?WhatsAppLinks $whatsApp = null)
    {
    }

    public function register(): void
    {
        // Before WooCommerce's order table (10).
        add_action('woocommerce_email_order_details', [$this, 'render'], 5, 4);
        // After WooCommerce's addresses (20).
        add_action('woocommerce_email_customer_details', [$this, 'renderAddressLink'], 30, 4);
        add_action('woocommerce_email_customer_details', [$this, 'renderWhatsAppLink'], 31, 4);
    }

    public function unregister(): void
    {
        remove_action('woocommerce_email_order_details', [$this, 'render'], 5);
        remove_action('woocommerce_email_customer_details', [$this, 'renderAddressLink'], 30);
        remove_action('woocommerce_email_customer_details', [$this, 'renderWhatsAppLink'], 31);
    }

    public function render(mixed $order, mixed $sentToAdmin = false, mixed $plainText = false, mixed $email = null): void
    {
        if ($sentToAdmin || !$order instanceof WC_Order || !is_object($email) || ($email->id ?? '') !== self::EMAIL_ID) {
            return;
        }
        try {
            $message = $this->message($order);
            $texts = PageTexts::in(self::lang());
            $url = MyOrderLink::url($order, $texts->lang);
        } catch (Throwable $e) {
            // The customer must get the order email, with or without our texts.
            wc_get_logger()->error('Order email texts: ' . $e->getMessage(), ['source' => 'cb-order-care']);
            return;
        }
        if ($message === null) {
            return;
        }
        echo $plainText
            ? wp_strip_all_tags(implode("\n\n", $message->paragraphs())) . "\n\n" . $texts->get('button') . ': ' . esc_url_raw($url) . "\n\n" // text/plain: no HTML entities
            : MessageHtml::render($message, $url, $texts->get('button')); // escapes every text itself
        if ($message->rules !== null) {
            self::renderRules($message->rules, TermsPage::url($texts->lang), (bool) $plainText);
        }
    }

    private static function renderRules(DeliveryRules $rules, string $termsUrl, bool $plainText): void
    {
        $paragraphs = $rules->paragraphs(OrderMails::shopAddress());
        echo $plainText
            ? $rules->title . "\n\n" . wp_strip_all_tags(implode("\n\n", $paragraphs)) . "\n\n" . ($termsUrl === '' ? '' : $rules->linkLabel . ': ' . esc_url_raw($termsUrl) . "\n\n")
            : MessageHtml::info($rules->title, $paragraphs, $termsUrl, $rules->linkLabel); // escapes every text itself
    }

    public function renderAddressLink(mixed $order, mixed $sentToAdmin = false, mixed $plainText = false, mixed $email = null): void
    {
        if ($this->isTheEmail($order, $sentToAdmin, $email)) {
            $texts = PageTexts::in(self::lang());
            self::action($texts, 'address', MyOrderLink::addressUrl($order, $texts->lang), (bool) $plainText);
        }
    }

    public function renderWhatsAppLink(mixed $order, mixed $sentToAdmin = false, mixed $plainText = false, mixed $email = null): void
    {
        if ($this->isTheEmail($order, $sentToAdmin, $email) && $this->whatsApp?->isFor($order)) {
            $texts = PageTexts::in(self::lang());
            self::action($texts, 'whatsapp', MyOrderLink::whatsAppInfoUrl($order, $texts->lang), (bool) $plainText);
        }
    }

    private static function action(PageTexts $texts, string $name, string $url, bool $plainText): void
    {
        [$question, $label] = [$texts->get($name . '_question'), $texts->get($name . '_button')];
        echo $plainText ? "\n$question\n$label: " . esc_url_raw($url) . "\n\n" : MessageHtml::action($question, $url, $label); // escapes every text itself
    }

    private function isTheEmail(mixed $order, mixed $sentToAdmin, mixed $email): bool
    {
        return !$sentToAdmin && $order instanceof WC_Order && is_object($email) && ($email->id ?? '') === self::EMAIL_ID && $this->isFor($order);
    }

    private function isFor(WC_Order $order): bool
    {
        return $this->settings->isActiveFor($order->get_billing_email()) && !$this->isPos($order);
    }

    private function message(WC_Order $order): ?OrderMessage
    {
        if (!$this->isFor($order)) {
            return null;
        }
        $date = $order->get_date_paid() ?? $order->get_date_created();
        $ordered = (new DateTimeImmutable('@' . ($date ? $date->getTimestamp() : time())))->setTimezone(wp_timezone());
        $methods = array_map(static fn($line) => (string) $line->get_method_id(), array_values($order->get_shipping_methods()));

        return OrderMessage::for(
            $ordered,
            self::lang(),
            $order->get_shipping_country() ?: $order->get_billing_country(),
            ShippingKind::isParcel($methods),
            $this->settings->times(),
            $this->settings->calendar()
        );
    }

    /** cb-i18n and WooCommerce switch the locale to the order's language. */
    private static function lang(): string
    {
        return substr(determine_locale(), 0, 2);
    }

    private function isPos(WC_Order $order): bool
    {
        return in_array('akantio_pos', [$order->get_created_via(), $order->get_meta('created_via')], true);
    }
}
