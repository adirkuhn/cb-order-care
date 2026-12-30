<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\Address;
use CbOrderCare\Domain\AddressRule;
use CbOrderCare\Domain\OrderStage;
use CbOrderCare\Domain\PageTexts;
use CbOrderCare\Domain\ShippingKind;
use CbOrderCare\Domain\Tracking;
use WC_Order;
use WC_Shipping_Zones;
use WC_Validation;

/** The billing and shipping address of an order, as its customer may correct them. */
final class OrderAddresses
{
    /** Answered by the frozen delivery plugin: (?bool $served, string $country, string $postcode). */
    private const SERVED_FILTER = 'cb_frozen_delivery_serves';

    public static function of(WC_Order $order, string $type): Address
    {
        $input = [];
        foreach (Address::FIELDS as $field) {
            $input[$field] = $order->{"get_{$type}_$field"}();
        }
        return Address::fromInput($input, $order->{"get_{$type}_country"}());
    }

    public static function tracking(WC_Order $order): ?Tracking
    {
        $notes = wc_get_order_notes(['order_id' => $order->get_id()]);
        return Tracking::fromNotes(array_map(static fn($note) => (string) $note->content, $notes));
    }

    public static function isOpen(WC_Order $order): bool
    {
        return AddressRule::isOpen($order->get_status(), self::tracking($order));
    }

    public static function isSent(WC_Order $order): bool
    {
        return OrderStage::isSent($order->get_status(), self::tracking($order));
    }

    /** False for orders collected in the shop. */
    public static function isShipped(WC_Order $order): bool
    {
        return $order->has_shipping_address() && (ShippingKind::isParcel(self::methods($order)) || self::isFrozen($order));
    }

    /** @return string[] names of the fields to correct */
    public static function problems(Address $address): array
    {
        ['country' => $country, 'postcode' => $postcode] = $address->fields;
        return $address->problems(WC_Validation::is_postcode($postcode, $country), self::states($country) !== []);
    }

    /** @return array<string, string> */
    public static function states(string $country): array
    {
        return array_filter((array) WC()->countries->get_states($country));
    }

    public static function canShipTo(WC_Order $order, Address $new): bool
    {
        $zone = static fn(Address $a) => WC_Shipping_Zones::get_zone_matching_package(['destination' => array_intersect_key($a->fields, ['country' => 1, 'state' => 1, 'postcode' => 1])])->get_id();
        $served = apply_filters(self::SERVED_FILTER, null, $new->fields['country'], $new->fields['postcode']);

        return AddressRule::canShipTo($zone(self::of($order, 'shipping')) === $zone($new), self::isFrozen($order), is_bool($served) ? $served : null);
    }

    /** @param string[] $types billing, shipping */
    public static function change(WC_Order $order, array $types, Address $new, string $lang): void
    {
        $labels = ['billing' => __('cobrança', 'cb-order-care'), 'shipping' => __('entrega', 'cb-order-care')];
        $texts = PageTexts::in($lang);
        $shop = $customer = [];
        foreach ($types as $type) {
            $old = self::of($order, $type)->line();
            foreach (Address::FIELDS as $field) {
                $order->{"set_{$type}_$field"}($new->fields[$field]);
            }
            $order->save();
            $note = sprintf(__('O cliente trocou o endereço de %1$s. Antes: %2$s. Agora: %3$s.', 'cb-order-care'), $labels[$type], $old, $new->line());
            $order->add_order_note($note);
            $shop[] = $note;
            array_push($customer, $texts->get($type . '_title'), $texts->get('mail_old', $old), $texts->get('mail_new', $new->line()));
        }
        $shop[] = in_array('billing', $types, true)
            ? __('Confira se a etiqueta ou a fatura já foi feita com o endereço antigo.', 'cb-order-care')
            : __('Confira se a etiqueta já foi feita com o endereço antigo.', 'cb-order-care');

        OrderMails::toShop($order, sprintf(__('Endereço trocado no pedido nº %s', 'cb-order-care'), $order->get_order_number()), $shop);
        OrderMails::toCustomer($order->get_billing_email(), $order, $lang, 'address', [$texts->get('mail_address_text'), ...$customer]);
    }

    private static function isFrozen(WC_Order $order): bool
    {
        return in_array('cb_frozen_delivery', self::methods($order), true);
    }

    /** @return string[] */
    private static function methods(WC_Order $order): array
    {
        return array_map(static fn($line) => (string) $line->get_method_id(), array_values($order->get_shipping_methods()));
    }
}
