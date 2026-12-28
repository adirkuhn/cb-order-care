# CB Order Care

- **Shop calendar**: holidays (name in pt/nl/en, days of notice, closed or not) and closed days.
- **Order received email** (`customer_processing_order`): thank you, shipping time, expected delivery and a holiday notice, in the order's language. Modes: off, test (listed addresses only), live. Pickup and booked frozen deliveries only get the thank you; POS orders get nothing.

Settings: WooCommerce → Calendário e pedidos, with a preview of the whole email in pt, nl and en. The preview uses an example order that is never saved, and sends nothing.

## For other plugins

```php
$closed = apply_filters('cb_shop_calendar_closed_days', [], $from, $to); // DateTimeImmutable; returns Y-m-d strings
```

Without this plugin the filter returns the empty list.

## Tests

`phpunit` (9.6). The Domain classes do not use WordPress.
