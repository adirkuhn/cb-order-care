<?php

namespace CbOrderCare\WordPress;

use CbOrderCare\WooCommerce\EmailChanges;
use WC_Order;

/** Approving or refusing the new email addresses customers asked for, on the settings page. */
final class EmailApprovals
{
    private const ACTION = 'cboc_email_change';

    public function register(): void
    {
        add_action('admin_post_' . self::ACTION, [$this, 'handle']);
    }

    public function handle(): void
    {
        $id = absint($_POST['order'] ?? 0);
        if (!current_user_can('manage_woocommerce')) {
            wp_die('', '', ['response' => 403]);
        }
        check_admin_referer(self::ACTION . $id);

        $order = wc_get_order($id);
        $answer = sanitize_key((string) ($_POST['answer'] ?? ''));
        $done = $order instanceof WC_Order && match ($answer) {
            'approve' => EmailChanges::approve($order),
            'refuse' => EmailChanges::refuse($order),
            default => false,
        };
        wp_safe_redirect(add_query_arg(['page' => SettingsPage::SLUG, 'email_change' => $done ? $answer : 'gone'], admin_url('admin.php')) . '#cboc-email-changes');
        exit;
    }

    public function render(): void
    {
        $notices = [
            'approve' => __('E-mail trocado. O cliente foi avisado.', 'cb-order-care'),
            'refuse' => __('Troca recusada. O cliente foi avisado.', 'cb-order-care'),
            'gone' => __('Este pedido de troca não existe mais.', 'cb-order-care'),
        ];
        $notice = $notices[sanitize_key((string) ($_GET['email_change'] ?? ''))] ?? '';
        if ($notice !== '') {
            echo '<div class="notice notice-info is-dismissible"><p>' . esc_html($notice) . '</p></div>';
        }

        $orders = EmailChanges::waiting();
        echo '<h2 id="cboc-email-changes">' . esc_html__('Trocas de e-mail para aprovar', 'cb-order-care') . '</h2>';
        if ($orders === []) {
            echo '<p>' . esc_html__('Nenhuma.', 'cb-order-care') . '</p>';
            return;
        }
        echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>' . esc_html__('Pedido', 'cb-order-care') . '</th><th>' . esc_html__('E-mail atual', 'cb-order-care')
            . '</th><th>' . esc_html__('Novo e-mail', 'cb-order-care') . '</th><th>' . esc_html__('Decisão', 'cb-order-care') . '</th></tr></thead><tbody>';
        foreach ($orders as $order) {
            $change = EmailChanges::of($order);
            if ($change === null) {
                continue;
            }
            printf(
                '<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s</td><td><form method="post" action="%s"><input type="hidden" name="action" value="%s"><input type="hidden" name="order" value="%d">%s<button class="button button-primary" name="answer" value="approve">%s</button> <button class="button" name="answer" value="refuse">%s</button></form></td></tr>',
                esc_url($order->get_edit_order_url()),
                esc_html('#' . $order->get_order_number()),
                esc_html($order->get_billing_email()),
                esc_html($change->email),
                esc_url(admin_url('admin-post.php')),
                esc_attr(self::ACTION),
                (int) $order->get_id(),
                wp_nonce_field(self::ACTION . $order->get_id(), '_wpnonce', true, false),
                esc_html__('Aprovar', 'cb-order-care'),
                esc_html__('Recusar', 'cb-order-care')
            );
        }
        echo '</tbody></table>';
    }
}
