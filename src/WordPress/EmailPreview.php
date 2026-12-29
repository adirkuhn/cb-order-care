<?php

namespace CbOrderCare\WordPress;

use CbOrderCare\Domain\Settings;
use CbOrderCare\WooCommerce\EmailDates;
use CbOrderCare\WooCommerce\OrderReceivedEmail;
use CbOrderCare\WooCommerce\WhatsAppLinks;
use WC_Order;
use WC_Order_Item_Product;
use WC_Order_Item_Shipping;

/**
 * The whole "order received" email in the browser, for shop managers. The
 * example order is never saved and nothing is sent. It has its own address,
 * so an email that fails to render does not break the settings page.
 */
final class EmailPreview
{
    /** language => [locale, label] */
    public const LOCALES = ['pt' => ['pt_BR', 'Português'], 'nl' => ['nl_NL', 'Nederlands'], 'en' => ['en_GB', 'English']];
    private const ACTION = 'cboc_preview';

    public function __construct(private readonly Settings $settings, private readonly OrderReceivedEmail $registered, private readonly ?WhatsAppLinks $whatsApp = null)
    {
    }

    public function register(): void
    {
        add_action('admin_post_' . self::ACTION, [$this, 'show']);
    }

    public static function url(string $lang): string
    {
        return wp_nonce_url(add_query_arg(['action' => self::ACTION, 'lang' => $lang], admin_url('admin-post.php')), self::ACTION);
    }

    public function show(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('', '', ['response' => 403]);
        }
        check_admin_referer(self::ACTION);

        $lang = sanitize_key((string) ($_GET['lang'] ?? ''));
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo $this->html(isset(self::LOCALES[$lang]) ? $lang : 'pt'); // WooCommerce's own email HTML
        exit;
    }

    public function html(string $lang): string
    {
        // The texts must show whatever the mode is, and only once.
        $this->registered->unregister();
        $live = Settings::fromArray(['mode' => Settings::MODE_LIVE] + $this->settings->toArray());
        $shown = new OrderReceivedEmail($live, $this->whatsApp);
        $dates = new EmailDates($live);

        $email = WC()->mailer()->get_emails()['WC_Email_Customer_Processing_Order'];
        $switched = switch_to_locale(self::LOCALES[$lang][0]);
        $shown->register();
        $dates->register();
        $email->init_settings();
        $email->object = $this->exampleOrder();
        $html = $email->style_inline($email->get_content_html());
        $shown->unregister();
        $dates->unregister();
        if ($switched) {
            restore_previous_locale();
        }

        return $html;
    }

    private function exampleOrder(): WC_Order
    {
        $order = new WC_Order();
        $address = ['first_name' => 'Ana', 'last_name' => 'Souza', 'address_1' => 'Voorbeeldstraat 1', 'postcode' => '1000 AA', 'city' => 'Amsterdam', 'country' => 'NL'];
        $order->set_address($address + ['email' => 'ana@example.com'], 'billing');
        $order->set_address($address, 'shipping');
        $order->set_date_created(time());
        $order->set_currency(get_woocommerce_currency());

        $product = new WC_Order_Item_Product();
        $product->set_props(['name' => 'Pão de queijo 400g', 'quantity' => 2, 'subtotal' => 9.98, 'total' => 9.98]);
        $order->add_item($product);
        $shipping = new WC_Order_Item_Shipping();
        $shipping->set_props(['method_id' => 'example', 'method_title' => 'PostNL', 'total' => 6.95]);
        $order->add_item($shipping);
        $order->set_shipping_total(6.95);
        $order->set_total(16.93);

        return $order;
    }
}
