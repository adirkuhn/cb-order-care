<?php

namespace CbOrderCare\WooCommerce;

/** The shop's terms page (WooCommerce > Settings > Advanced), which holds the delivery terms. */
final class TermsPage
{
    /** The heading of the delivery terms on that page. */
    private const ANCHOR = 'entrega';

    public function register(): void
    {
        // WooCommerce opens the Portuguese text inside the checkout. Without it, the link opens the page in the customer's language.
        remove_action('woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30);
    }

    /** '' when the shop has no published terms page. */
    public static function url(string $lang): string
    {
        $id = wc_terms_and_conditions_page_id();
        if ($id === 0 || get_post_status($id) !== 'publish') {
            return '';
        }
        // The home option: emails are also sent outside a page, where nothing adds the language. cb-i18n serves /nl/ and /en/.
        $prefix = $lang !== 'pt' && class_exists('CbI18n\WordPress\Plugin') ? "$lang/" : '';
        return trailingslashit((string) get_option('home')) . $prefix . trailingslashit((string) get_page_uri($id)) . '#' . self::ANCHOR;
    }
}
