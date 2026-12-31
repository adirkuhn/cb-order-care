<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\Attempts;
use CbOrderCare\Domain\PageTexts;
use CbOrderCare\Domain\WithdrawalForm;
use Throwable;
use WC_Geolocation;
use WC_Order;

/**
 * The "withdraw from my purchase" function every web shop in the EU must
 * have: find the order, confirm, get a receipt with date and time by email.
 * It records the statement and tells the shop. It never cancels or refunds.
 */
final class WithdrawalPage
{
    public const ENDPOINT = 'cboc-withdraw';
    /** On the order: list of [at => ISO time, items => string]. */
    public const META = '_cboc_withdrawals';
    private const ATTEMPTS = '_cboc_attempts';
    private const PER_DAY = 3;
    private const MISSES_PER_HOUR = 20;
    private const FOOTER_MENU = 'footer-menu';

    public function register(): void
    {
        add_action('woocommerce_api_' . self::ENDPOINT, [$this, 'handle']);
        add_filter('wp_nav_menu_items', [$this, 'addToFooter'], 10, 2);
    }

    public static function url(string $lang, string $orderNumber = ''): string
    {
        return MyOrderLink::address(['l' => $lang] + ($orderNumber === '' ? [] : ['n' => $orderNumber]), self::ENDPOINT);
    }

    public function addToFooter(mixed $items, mixed $args): mixed
    {
        if (!is_string($items) || ($args->theme_location ?? '') !== self::FOOTER_MENU) {
            return $items;
        }
        $texts = PageTexts::in(substr(determine_locale(), 0, 2));
        return $items . '<li class="menu-item menu-item-withdraw"><a rel="nofollow" href="' . esc_url(self::url($texts->lang)) . '">' . esc_html($texts->get('withdraw_link')) . '</a></li>';
    }

    public function handle(): void
    {
        $texts = PageTexts::in(is_string($_GET['l'] ?? null) ? sanitize_key($_GET['l']) : '');
        try {
            [$status, $html] = $this->respond($texts);
        } catch (Throwable $e) {
            wc_get_logger()->error('Withdrawal page: ' . $e->getMessage(), ['source' => 'cb-order-care']);
            [$status, $html] = [500, MyOrderView::message($texts, $texts->get('withdraw_link'), $texts->get('withdraw_failed', OrderMails::shopAddress()))];
        }
        MyOrderPage::send($status, $html);
    }

    /** @return array{int, string} */
    private function respond(PageTexts $texts): array
    {
        $shop = OrderMails::shopAddress();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return match ($_GET['done'] ?? '') {
                'sent' => [200, MyOrderView::message($texts, $texts->get('withdraw_done_title'), $texts->get('withdraw_done'))],
                'saved' => [200, MyOrderView::message($texts, $texts->get('withdraw_done_title'), $texts->get('withdraw_done_no_mail', $shop))],
                default => [200, WithdrawalView::form($texts, WithdrawalForm::fromInput(['number' => wp_unslash($_GET['n'] ?? '')]))],
            };
        }

        $form = WithdrawalForm::fromInput(wp_unslash($_POST));
        if (!$form->isComplete()) {
            return [422, WithdrawalView::form($texts, $form, $texts->get('error_fields'))];
        }
        $misses = 'cboc_wd_' . md5(WC_Geolocation::get_ip_address());
        if ((int) get_transient($misses) >= self::MISSES_PER_HOUR) {
            return [429, WithdrawalView::form($texts, $form, $texts->get('error_limit', $shop))];
        }
        $order = self::find($form);
        if ($order === null) {
            set_transient($misses, (int) get_transient($misses) + 1, HOUR_IN_SECONDS);
            return [404, WithdrawalView::form($texts, $form, $texts->get('withdraw_not_found', $shop))];
        }
        if (($_POST['do'] ?? '') !== 'confirm') {
            return [200, WithdrawalView::confirm($texts, $form)];
        }
        $attempts = Attempts::fromArray($order->get_meta(self::ATTEMPTS));
        if (!$attempts->allows('withdraw', self::PER_DAY, time())) {
            return [429, WithdrawalView::form($texts, $form, $texts->get('error_limit', $shop))];
        }
        $order->update_meta_data(self::ATTEMPTS, $attempts->add('withdraw', time())->toArray());
        $sent = $this->record($order, $form, $texts);

        // A reload must not send the form again.
        wp_safe_redirect(MyOrderLink::address(['l' => $texts->lang, 'done' => $sent ? 'sent' : 'saved'], self::ENDPOINT), 303);
        exit;
    }

    private static function find(WithdrawalForm $form): ?WC_Order
    {
        $order = wc_get_order(absint($form->number));
        $online = $order instanceof WC_Order && !in_array($order->get_status(), ['trash', 'checkout-draft'], true) && !OrderSource::isPos($order);

        return $online && $form->matches((string) $order->get_order_number(), $order->get_billing_email()) ? $order : null;
    }

    /** @return bool whether the customer's receipt was sent; the withdrawal is saved either way */
    private function record(WC_Order $order, WithdrawalForm $form, PageTexts $texts): bool
    {
        $now = time();
        $list = $order->get_meta(self::META);
        $order->update_meta_data(self::META, [...(is_array($list) ? $list : []), ['at' => gmdate('c', $now), 'items' => $form->items]]);
        $order->save();

        $at = wp_date('d-m-Y H:i', $now) . ' (' . wp_timezone_string() . ')';
        $what = $form->items === '' ? 'o pedido inteiro' : $form->items;
        $order->add_order_note(sprintf('O cliente desistiu da compra em %1$s, pela página da loja. Produtos: %2$s', $at, $what));
        OrderMails::toShop($order, sprintf('Desistência da compra: pedido nº %s', $order->get_order_number()), [
            sprintf('O cliente desistiu da compra em %s, pela página da loja.', $at),
            sprintf('Produtos: %s', $what),
            sprintf('Situação do pedido: %s.', wc_get_order_status_name($order->get_status())),
            'Nada foi cancelado nem reembolsado automaticamente. Se o pedido ainda não foi enviado, não envie. O prazo para o reembolso é de 14 dias.',
        ]);

        $lang = PageTexts::in(OrderLanguage::of($order) ?: $texts->lang);
        return OrderMails::toCustomer($order->get_billing_email(), $order, $lang->lang, 'withdraw', [
            $lang->get('mail_withdraw_text', $at),
            $lang->get('mail_withdraw_items', $form->items === '' ? $lang->get('withdraw_whole') : $form->items),
            $lang->get('mail_withdraw_next'),
        ]);
    }
}
