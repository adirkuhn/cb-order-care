<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\Address;
use CbOrderCare\Domain\EmailMask;
use CbOrderCare\Domain\PageTexts;
use WC_Order;

/**
 * HTML of the "my order" page. A page of its own, without the theme: no
 * scripts run on it, so none can read the private address.
 */
final class MyOrderView
{
    private const CSS = 'body{margin:0;background:#f6f7f6;color:#222;font:16px/1.5 system-ui,sans-serif}main{max-width:560px;margin:0 auto;padding:24px 16px 48px}'
        . 'header{font-weight:700;color:#1a5c2c;margin-bottom:16px}h1{font-size:26px;margin:0 0 8px}h2{font-size:19px;margin:0 0 8px}'
        . 'section{background:#fff;border:1px solid #dde3de;border-radius:8px;padding:20px;margin:0 0 16px}p{margin:0 0 12px}'
        . 'label{display:block;margin:0 0 12px}label.check{display:flex;gap:8px;align-items:center}input:not([type=checkbox]),select,textarea{box-sizing:border-box;width:100%;padding:10px;font:inherit;border:1px solid #8a938c;border-radius:6px;margin-top:4px;background:#fff}'
        . '[aria-invalid=true]{border:2px solid #b3261e!important}button,summary,a.button{font:inherit;font-weight:600;cursor:pointer}'
        . 'button,a.button{display:inline-block;padding:10px 18px;border:0;border-radius:6px;background:#1a6b33;color:#fff;text-decoration:none}strong.copy{-webkit-user-select:all;user-select:all;overflow-wrap:anywhere}p.buttons{display:flex;flex-wrap:wrap;gap:12px}button.plain,a.plain{background:#e6efe8;color:#1a5c2c}'
        . 'summary{color:#1a5c2c;padding:8px 0}:focus-visible{outline:3px solid #f0a500;outline-offset:2px}.done,.error{padding:12px 16px;border-radius:6px;margin:0 0 16px}.done{background:#e3f3e7}.error{background:#fbe9e7}';

    private const AUTOCOMPLETE = [
        'first_name' => 'given-name', 'last_name' => 'family-name', 'company' => 'organization', 'address_1' => 'address-line1',
        'address_2' => 'address-line2', 'postcode' => 'postal-code', 'city' => 'address-level2', 'state' => 'address-level1',
    ];

    public static function message(PageTexts $texts, string $title, string $text): string
    {
        return self::page($texts, $title, '<section><h1>' . esc_html($title) . '</h1><p>' . esc_html($text) . '</p></section>');
    }

    public static function confirm(PageTexts $texts, string $email): string
    {
        $title = $texts->get('confirm_title');
        return self::page($texts, $title, '<section><h1>' . esc_html($title) . '</h1><p>' . esc_html($texts->get('confirm_text', $email))
            . '</p><form method="post"><button>' . esc_html($texts->get('confirm_button')) . '</button></form></section>');
    }

    /** All there is to see once the order is sent. */
    public static function sent(WC_Order $order, PageTexts $texts): string
    {
        $title = $texts->get('title', $order->get_order_number());
        $home = (string) get_option('home');
        return self::page($texts, $title, '<section><h1>' . esc_html($title) . '</h1><p>' . esc_html($texts->get(OrderAddresses::isShipped($order) ? 'stage_sent' : 'stage_completed')) . '</p>'
            . '<p><a class="button" href="' . esc_url(trailingslashit($home)) . '">' . esc_html($texts->get('back_to_shop', (string) wp_parse_url($home, PHP_URL_HOST))) . '</a></p></section>' . WithdrawalView::link($texts, (string) $order->get_order_number()));
    }

    /** The link was ours but is too old: explains it and offers a new one by email. */
    public static function expired(PageTexts $texts, string $maskedEmail, string $shopAddress, string $error = ''): string
    {
        $title = $texts->get('link_title');
        return self::page($texts, $title, ($error === '' ? '' : '<p class="error" role="alert">' . esc_html($error) . '</p>')
            . '<section><h1>' . esc_html($title) . '</h1><p>' . esc_html($texts->get('link_text', $maskedEmail)) . '</p>'
            . '<form method="post"><p><button name="do" value="link">' . esc_html($texts->get('link_button')) . '</button></p></form>'
            . '<p>' . esc_html($texts->get('link_help', $shopAddress)) . '</p></section>');
    }

    /** @param array{error?: string, input?: array, fields?: string[]} $failed the form that was refused */
    public static function order(WC_Order $order, PageTexts $texts, string $done = '', array $failed = [], bool $editAddress = false, string $whatsAppUrl = '', string $shopWhatsApp = ''): string
    {
        $title = $texts->get('title', $order->get_order_number());
        $html = '<h1>' . esc_html($title) . '</h1>';
        $html .= $done === '' ? '' : '<p class="done" role="status">' . esc_html($done) . '</p>';
        $html .= self::language($texts);
        $html .= isset($failed['error']) ? '<p class="error" role="alert">' . esc_html($failed['error']) . '</p>' : '';

        $html .= '<section><p>' . esc_html($texts->get($order->get_status() === 'processing' ? 'stage_processing' : 'stage_other')) . '</p></section>';
        if ($whatsAppUrl !== '') {
            $html .= '<section id="whatsapp"><h2>' . esc_html($texts->get('whatsapp_title')) . '</h2><p>' . esc_html($texts->get('whatsapp_hint', $shopWhatsApp === '' ? '' : ' (+' . $shopWhatsApp . ')'))
                . '</p><p><a class="button" rel="nofollow noreferrer" href="' . esc_url($whatsAppUrl) . '">' . esc_html($texts->get('whatsapp_button')) . '</a></p></section>';
        }
        $html .= self::email($order, $texts, $failed);
        $html .= '<div id="address">';
        $shipped = OrderAddresses::isShipped($order);
        if ($shipped) {
            $html .= self::address($order, 'shipping', $texts, $failed, $editAddress, $shopWhatsApp);
        }
        return self::page($texts, $title, $html . self::address($order, 'billing', $texts, $failed, $editAddress && !$shipped, $shopWhatsApp) . '</div>' . WithdrawalView::link($texts, (string) $order->get_order_number()));
    }

    /** Each language in its own words, so it can be found by someone who cannot read the page. */
    private static function language(PageTexts $texts): string
    {
        $html = '<section><h2>' . esc_html($texts->get('lang_title')) . '</h2><p>' . esc_html($texts->get('lang_hint')) . '</p><form method="post"><input type="hidden" name="do" value="lang"><p class="buttons">';
        foreach (PageTexts::LANGUAGES as $code => $name) {
            $html .= '<button name="lang" value="' . esc_attr($code) . '" lang="' . esc_attr($code) . '"' . ($code === $texts->lang ? ' aria-pressed="true"' : ' class="plain" aria-pressed="false"') . '>' . esc_html($name) . '</button>';
        }
        return $html . '</p></form></section>';
    }

    private static function email(WC_Order $order, PageTexts $texts, array $failed): string
    {
        $change = EmailChanges::of($order);
        $mine = ($failed['input']['do'] ?? '') === 'email';
        $html = '<section><h2>' . esc_html($texts->get('email_title')) . '</h2><p>' . esc_html($texts->get('email_intro'))
            . '<br><strong>' . esc_html(EmailMask::of($order->get_billing_email())) . '</strong></p>';
        if ($change !== null) {
            $html .= '<p>' . esc_html($texts->get($change->confirmed ? 'email_waiting_shop' : 'email_waiting_confirm', EmailMask::of($change->email))) . '</p>';
        } else {
            $html .= '<form method="post"><button class="plain" name="do" value="email_ok">' . esc_html($texts->get('email_ok')) . '</button></form>';
        }
        if ($change?->confirmed) {
            return $html . '</section>';
        }
        return $html . '<details' . ($mine ? ' open' : '') . '><summary>' . esc_html($texts->get('email_change')) . '</summary><form method="post">'
            . '<input type="hidden" name="typo" value="' . esc_attr($mine ? $failed['input']['typo'] : '') . '">'
            . '<label>' . esc_html($texts->get('email_new')) . '<input type="email" name="email" required autocomplete="email" value="' . esc_attr($mine ? $failed['input']['email'] : '') . '"' . ($mine ? ' aria-invalid="true"' : '') . '></label>'
            . '<button name="do" value="email">' . esc_html($texts->get('email_change')) . '</button></form></details></section>';
    }

    private static function address(WC_Order $order, string $type, PageTexts $texts, array $failed, bool $open, string $shopWhatsApp): string
    {
        $current = OrderAddresses::of($order, $type);
        $html = '<section><h2>' . esc_html($texts->get($type . '_title')) . '</h2><p>' . esc_html($texts->get('address_now', $current->masked())) . '</p>';
        if (!OrderAddresses::isOpen($order)) {
            // The address stays readable, and one tap selects it whole: not everyone has an email program behind the button.
            $address = esc_html(OrderMails::shopAddress());
            return $html . '<p>' . str_replace($address, '<strong class="copy">' . $address . '</strong>', esc_html($texts->get('address_closed', OrderMails::shopAddress()))) . '</p>' . self::contact($order, $texts, $shopWhatsApp) . '</section>';
        }

        $mine = ($failed['input']['do'] ?? '') === $type;
        $input = $mine ? $failed['input'] : [];
        $html .= '<details' . ($mine || $open ? ' open' : '') . '><summary>' . esc_html($texts->get('address_edit')) . '</summary><p>' . esc_html($texts->get('address_hint')) . '</p><form method="post">';
        $states = OrderAddresses::states($current->fields['country']);
        foreach (Address::FIELDS as $name) {
            if ($name === 'state' && $states === []) {
                continue;
            }
            $attributes = sprintf(
                ' name="%s" autocomplete="%s %s"%s%s',
                esc_attr($name),
                esc_attr($type),
                esc_attr(self::AUTOCOMPLETE[$name]),
                in_array($name, ['company', 'address_2'], true) ? '' : ' required',
                $mine && in_array($name, $failed['fields'], true) ? ' aria-invalid="true"' : ''
            );
            $value = (string) ($input[$name] ?? '');
            $html .= '<label>' . esc_html($texts->get($name)) . ($name === 'state' ? self::select($states, $value, $attributes) : '<input maxlength="100" value="' . esc_attr($value) . '"' . $attributes . '>') . '</label>';
        }
        if ($type === 'shipping' && $order->get_billing_country() === $order->get_shipping_country()) {
            $same = $current->equals(OrderAddresses::of($order, 'billing'));
            $html .= '<label class="check"><input type="checkbox" name="both" value="1"' . checked($same, true, false) . '> ' . esc_html($texts->get('address_both')) . '</label>';
        }
        return $html . '<button name="do" value="' . esc_attr($type) . '">' . esc_html($texts->get('save')) . '</button></form></details></section>';
    }

    private static function contact(WC_Order $order, PageTexts $texts, string $shopWhatsApp): string
    {
        $number = $order->get_order_number();
        $mail = 'mailto:' . OrderMails::shopAddress() . '?subject=' . rawurlencode($texts->get('title', $number));
        $html = '<p class="buttons"><a class="button" href="' . esc_url($mail) . '">' . esc_html($texts->get('contact_email')) . '</a>';
        if ($shopWhatsApp !== '') {
            $url = 'https://wa.me/' . $shopWhatsApp . '?text=' . rawurlencode($texts->get('contact_message', $number));
            $html .= '<a class="button" rel="noopener noreferrer" target="_blank" href="' . esc_url($url) . '">' . esc_html($texts->get('contact_whatsapp')) . '</a>';
        }
        return $html . '</p>';
    }

    /** @param array<string, string> $states */
    private static function select(array $states, string $value, string $attributes): string
    {
        $html = '<select' . $attributes . '><option value=""></option>';
        foreach ($states as $code => $name) {
            $html .= '<option value="' . esc_attr($code) . '"' . selected($value, (string) $code, false) . '>' . esc_html(html_entity_decode($name)) . '</option>';
        }
        return $html . '</select>';
    }

    public static function page(PageTexts $texts, string $title, string $body): string
    {
        return '<!DOCTYPE html><html lang="' . esc_attr($texts->lang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex,nofollow"><title>' . esc_html($title) . '</title><style>' . self::CSS . '</style></head><body><main><header>'
            . esc_html(wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES)) . '</header>' . $body . '</main></body></html>';
    }
}
