<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\PageTexts;
use WC_Order;

/** Mails about changes a customer makes on the "my order" page, in WooCommerce's email design. */
final class OrderMails
{
    private const LOCALES = ['pt' => 'pt_BR', 'nl' => 'nl_NL', 'en' => 'en_GB'];

    /** @param string[] $lines plain text */
    public static function toCustomer(string $to, WC_Order $order, string $lang, string $kind, array $lines, string $url = '', string $button = ''): bool
    {
        $texts = PageTexts::in($lang);
        $switched = switch_to_locale(self::LOCALES[$texts->lang]);
        $sent = self::send($to, $texts->get("mail_{$kind}_subject", $order->get_order_number()), [$texts->get('mail_hello'), ...$lines], $url, $button);
        if ($switched) {
            restore_previous_locale();
        }
        return $sent;
    }

    /** @param string[] $lines plain text */
    public static function toShop(WC_Order $order, string $subject, array $lines, string $url = ''): bool
    {
        $newOrder = (array) get_option('woocommerce_new_order_settings', []);
        $to = trim((string) ($newOrder['recipient'] ?? '')) ?: (string) get_option('admin_email');

        return self::send($to, $subject, $lines, $url ?: $order->get_edit_order_url(), __('Abrir na loja', 'cb-order-care'));
    }

    public static function shopAddress(): string
    {
        return (string) (get_option('woocommerce_email_from_address') ?: get_option('admin_email'));
    }

    private static function send(string $to, string $subject, array $lines, string $url, string $button): bool
    {
        $html = '';
        foreach ($lines as $line) {
            $html .= '<p style="margin:0 0 20px;">' . esc_html($line) . '</p>';
        }
        if ($url !== '') {
            $html .= '<p style="margin:0 0 20px;"><a href="' . esc_url($url) . '" style="font-weight:bold;">' . esc_html($button) . '</a></p>';
        }
        $mailer = WC()->mailer();
        return (bool) $mailer->send($to, $subject, $mailer->wrap_message(esc_html($subject), $html));
    }
}
