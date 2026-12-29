<?php

namespace CbOrderCare\WordPress;

use CbOrderCare\Domain\ContactApi;

/** The CommerceOS address and key. Apart from the other settings: the key is never shown again, and not loaded on every page. */
final class ContactApiStore
{
    public const OPTION = 'cb_order_care_contact_api';

    public static function load(): ContactApi
    {
        $saved = (array) get_option(self::OPTION, []);
        return ContactApi::from($saved['address'] ?? '', $saved['key'] ?? '');
    }

    /** An empty key keeps the saved one, but never for another address: the key would go there. */
    public static function save(string $address, string $key, bool $forget): void
    {
        $old = self::load();
        $new = ContactApi::from($address, $key);
        if ($new->key === '' && !$forget && $new->address === $old->address) {
            $new = ContactApi::from($address, $old->key);
        }
        update_option(self::OPTION, ['address' => $new->address, 'key' => $new->key], false);
    }
}
