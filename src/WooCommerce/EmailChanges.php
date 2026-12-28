<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\EmailChange;
use CbOrderCare\Domain\PageTexts;
use WC_Customer;
use WC_Order;

/** Changing the email address of an order: asked by the customer, confirmed on the new address, approved by the shop. */
final class EmailChanges
{
    private const META = '_cboc_email_change';
    private const WAITING = '_cboc_email_waiting';

    public static function of(WC_Order $order): ?EmailChange
    {
        return EmailChange::fromArray($order->get_meta(self::META));
    }

    /** @return WC_Order[] orders with a confirmed address waiting for approval */
    public static function waiting(): array
    {
        return wc_get_orders(['type' => 'shop_order', 'limit' => 50, 'meta_key' => self::WAITING, 'meta_value' => '1']);
    }

    /** Sends the confirmation link; false when that email could not be sent. */
    public static function request(WC_Order $order, string $email, string $lang): bool
    {
        $code = bin2hex(random_bytes(32));
        self::store($order, EmailChange::request($email, $code, $lang, time()));

        $texts = PageTexts::in($lang);
        $sent = OrderMails::toCustomer(
            $email, $order, $lang, 'confirm', [$texts->get('mail_confirm_text', $order->get_order_number())],
            MyOrderLink::confirmUrl($order, $code, $lang), $texts->get('confirm_button')
        );
        if (!$sent) {
            self::clear($order);
        }
        return $sent;
    }

    public static function confirm(WC_Order $order, EmailChange $change): void
    {
        self::store($order, $change->confirm());
        $old = $order->get_billing_email();
        $order->add_order_note(sprintf(__('O cliente pediu para trocar o e-mail de %1$s para %2$s e confirmou o novo endereço. Falta aprovar em WooCommerce → Calendário e pedidos.', 'cb-order-care'), $old, $change->email));

        $texts = PageTexts::in($change->lang);
        OrderMails::toCustomer($old, $order, $change->lang, 'notice', [$texts->get('mail_notice_text', $change->email)]);
        OrderMails::toShop(
            $order,
            sprintf(__('Aprovar novo e-mail no pedido nº %s', 'cb-order-care'), $order->get_order_number()),
            [sprintf(__('E-mail atual: %s', 'cb-order-care'), $old), sprintf(__('Novo e-mail, confirmado pelo cliente: %s', 'cb-order-care'), $change->email)],
            admin_url('admin.php?page=cb-order-care#cboc-email-changes')
        );
    }

    public static function approve(WC_Order $order): bool
    {
        $change = self::of($order);
        if (!$change?->confirmed) {
            return false;
        }
        $old = $order->get_billing_email();
        $order->set_billing_email($change->email);
        self::clear($order);
        $order->add_order_note(sprintf(__('E-mail do pedido trocado de %1$s para %2$s.', 'cb-order-care'), $old, $change->email), 0, true);

        // The address for the next orders too. The login of the account stays as it is.
        $customer = $order->get_customer_id() ? new WC_Customer($order->get_customer_id()) : null;
        if ($customer && strcasecmp($customer->get_billing_email(), $old) === 0) {
            $customer->set_billing_email($change->email);
            $customer->save();
        }

        $texts = PageTexts::in($change->lang);
        $line = [$texts->get('mail_approved_text', $change->email)];
        OrderMails::toCustomer($old, $order, $change->lang, 'approved', $line);
        OrderMails::toCustomer($change->email, $order, $change->lang, 'approved', $line, MyOrderLink::url($order, $change->lang), $texts->get('button'));
        return true;
    }

    public static function refuse(WC_Order $order): bool
    {
        $change = self::of($order);
        if (!$change?->confirmed) {
            return false;
        }
        self::clear($order);
        $order->add_order_note(sprintf(__('Troca do e-mail do pedido para %s recusada.', 'cb-order-care'), $change->email), 0, true);
        $email = $order->get_billing_email();
        OrderMails::toCustomer($email, $order, $change->lang, 'refused', [PageTexts::in($change->lang)->get('mail_refused_text', $email)]);
        return true;
    }

    private static function store(WC_Order $order, EmailChange $change): void
    {
        $order->update_meta_data(self::META, $change->toArray());
        if ($change->confirmed) {
            $order->update_meta_data(self::WAITING, '1');
        } else {
            $order->delete_meta_data(self::WAITING);
        }
        $order->save();
    }

    private static function clear(WC_Order $order): void
    {
        $order->delete_meta_data(self::META);
        $order->delete_meta_data(self::WAITING);
        $order->save();
    }
}
