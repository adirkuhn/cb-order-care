# CB Order Care

- **Shop calendar**: holidays (name in pt/nl/en, days of notice, closed or not) and closed days.
- **Order received email** (`customer_processing_order`): thank you, shipping time, expected delivery and a holiday notice, in the order's language. Modes: off, test (listed addresses only), live. Pickup and booked frozen deliveries only get the thank you; POS orders get nothing. Parcel orders also get a box with the delivery rules (someone must sign, pickup point, shipping cost not refunded when a parcel comes back, full refund before shipping), with a link to `#entrega` on the shop's terms page (WooCommerce → Settings → Advanced). At the checkout, the terms link opens that page instead of showing its text inside the form.

- **My order page**: a private link in that email (signed, 2 days, no login; an expired link offers a button that emails a new one to the address of the order) to choose the language of the messages (saved on the order as `_cb_lang`, the key cb-i18n uses), correct the email address (confirmed on the new address, then approved by the shop) and correct the billing and shipping address while the order is "processing". Customer and shop get an email about every change. Once the order has a shipping label or is completed, the page only says that it was sent. The page has no scripts and is never cached or indexed.

- **Tracking on WhatsApp** (optional): with the address of CommerceOS and a *server* API key, the page gets a button, with an explanation, and the email a link to it. The button asks CommerceOS for a one-time link when tapped and goes on to WhatsApp with the message ready. The link is never stored, logged or put in the email. Parcels only.

- **Withdrawal page** (`/?wc-api=cboc-withdraw`): the function to withdraw from an online purchase that EU law requires. Order number and email, then a confirmation; the customer gets a receipt with date and time at the order's own address, the shop an email, the order a note and `_cboc_withdrawals`. It never cancels or refunds, and it does not check the 14 days. Linked from the `footer-menu` of the theme and from the "my order" page; always on, whatever the mode of the emails.

Settings: WooCommerce → Calendário e pedidos, with a preview of the whole email in pt, nl and en. The preview uses an example order that is never saved, and sends nothing.

## For other plugins

```php
$closed = apply_filters('cb_shop_calendar_closed_days', [], $from, $to); // DateTimeImmutable; returns Y-m-d strings
```

Without this plugin the filter returns the empty list.

The "my order" page asks if frozen delivery serves an address; `null` means nobody knows, and the change is refused:

```php
$served = apply_filters('cb_frozen_delivery_serves', null, $country, $postcode); // ?bool
```

## Tests

`phpunit` (9.6). The Domain classes do not use WordPress.
