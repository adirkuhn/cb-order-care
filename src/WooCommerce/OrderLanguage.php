<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\PageTexts;
use WC_Order;

/**
 * The language of one order. cb-i18n saves the one it was placed in and sends
 * WooCommerce's emails in it; the customer can choose another on the "my
 * order" page, and that choice replaces it.
 */
final class OrderLanguage
{
    /** cb-i18n's key: one language per order, not one per plugin. */
    private const META = '_cb_lang';

    /** Empty when it is unknown or one we have no texts in. */
    public static function of(WC_Order $order): string
    {
        $lang = $order->get_meta(self::META);
        return is_string($lang) && PageTexts::speaks($lang) ? $lang : '';
    }

    /** Saving the order also tells CommerceOS that it changed. */
    public static function choose(WC_Order $order, string $lang): void
    {
        $order->update_meta_data(self::META, $lang);
        $order->save();
        $order->add_order_note(sprintf(__('O cliente escolheu o idioma das mensagens: %s.', 'cb-order-care'), PageTexts::LANGUAGES[$lang]));
    }
}
