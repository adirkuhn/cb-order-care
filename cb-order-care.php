<?php
/**
 * Plugin Name: CB Order Care
 * Description: Shop calendar (holidays and closed days) and a better "order received" email: thank you, shipping time, expected delivery and holiday notice, in the customer's language, with a private page to follow the order and correct its email and address. Settings: WooCommerce → Calendário e pedidos.
 * Version: 0.3.1
 * Requires PHP: 8.1
 * WC requires at least: 8.0
 * Text Domain: cb-order-care
 */

defined('ABSPATH') || exit;

require_once __DIR__ . '/autoload.php';

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

add_action('plugins_loaded', static fn() => \CbOrderCare\WordPress\Plugin::boot(), 20);
