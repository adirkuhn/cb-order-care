<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\Address;
use CbOrderCare\Domain\Attempts;
use CbOrderCare\Domain\EmailMask;
use CbOrderCare\Domain\PageTexts;
use CbOrderCare\Domain\WhatsAppLink;
use Throwable;
use WC_Order;

/**
 * The page behind the private link in the order email. No login and no
 * cookies: the token in the address is what gives access, so it is also
 * what protects the forms.
 */
final class MyOrderPage
{
    private const ATTEMPTS = '_cboc_attempts';
    private const EMAIL_OK = '_cboc_email_ok';
    private const EMAILS_PER_DAY = 3;
    private const ADDRESSES_PER_DAY = 5;
    private const LANGUAGES_PER_DAY = 10;
    private const LINKS_PER_DAY = 3;

    public function __construct(private readonly ?WhatsAppLinks $whatsApp = null, private readonly string $shopWhatsApp = '')
    {
    }

    public function register(): void
    {
        add_action('woocommerce_api_' . MyOrderLink::ENDPOINT, [$this, 'handle']);
    }

    public function handle(): void
    {
        $texts = PageTexts::in(self::param($_GET, 'l'));
        try {
            [$status, $html] = $this->respond($texts);
        } catch (Throwable $e) {
            wc_get_logger()->error('My order page: ' . $e->getMessage(), ['source' => 'cb-order-care']);
            [$status, $html] = [500, MyOrderView::message($texts, $texts->get('expired_title'), $texts->get('error_mail', OrderMails::shopAddress()))];
        }
        self::send($status, $html);
    }

    /** @param string $html escaped by the views */
    public static function send(int $status, string $html): never
    {
        status_header($status);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        echo $html;
        exit;
    }

    /** @return array{int, string} */
    private function respond(PageTexts $texts): array
    {
        $order = wc_get_order(absint(self::param($_GET, 'o')));
        $invalid = [403, MyOrderView::message($texts, $texts->get('expired_title'), $texts->get('expired', OrderMails::shopAddress()))];
        if (!$order instanceof WC_Order || $order->get_status() === 'trash') {
            return $invalid;
        }
        $posted = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        $code = self::param($_GET, 'c');
        if ($code !== '') {
            return $this->confirm($order, $code, $posted, $texts) ?? $invalid;
        }
        [$expires, $token] = [absint(self::param($_GET, 'x')), self::param($_GET, 't')];
        if (!MyOrderLink::isGenuine($order, $expires, $token)) {
            return $invalid;
        }
        // What the customer chose counts for the links in older emails too.
        $texts = PageTexts::in(OrderLanguage::of($order) ?: $texts->lang);
        if (OrderAddresses::isSent($order)) {
            return [200, MyOrderView::sent($order, $texts)]; // forms are ignored too
        }
        if (!MyOrderLink::accepts($order, $expires, $token)) {
            return $this->expired($order, $posted && self::param($_POST, 'do') === 'link', $texts);
        }
        if (!$posted && self::param($_GET, 'go') === 'whatsapp') {
            return $this->toWhatsApp($order, $texts);
        }
        if (!$posted) {
            $done = self::param($_GET, 'done');
            return [200, MyOrderView::order($order, $texts, in_array($done, ['email_ok', 'email_sent', 'address', 'lang'], true) ? $texts->get('done_' . $done) : '', [], self::param($_GET, 'edit') === 'address', $this->whatsAppUrl($order, $texts), $this->shopWhatsApp)];
        }

        $result = match (self::param($_POST, 'do')) {
            'email_ok' => $this->emailIsCorrect($order),
            'email' => $this->changeEmail($order, $texts),
            'shipping' => $this->changeAddress($order, 'shipping', $texts),
            'billing' => $this->changeAddress($order, 'billing', $texts),
            'lang' => $this->changeLanguage($order, $texts),
            default => '',
        };
        if (is_array($result)) {
            return [422, MyOrderView::order($order, $texts, '', $result, false, $this->whatsAppUrl($order, $texts), $this->shopWhatsApp)];
        }
        $lang = OrderLanguage::of($order) ?: $texts->lang;
        $this->backToPage($order, $lang, $result);
    }

    /** A reload must not send the form again. */
    private function backToPage(WC_Order $order, string $lang, string $done): never
    {
        wp_safe_redirect(MyOrderLink::address(['o' => $order->get_id(), 'x' => self::param($_GET, 'x'), 'l' => $lang, 't' => self::param($_GET, 't'), 'done' => $done]), 303);
        exit;
    }

    /**
     * Shows nothing of the order. The new link only goes to the order's own
     * email, so having the old link is not enough to get in.
     *
     * @return array{int, string}
     */
    private function expired(WC_Order $order, bool $asked, PageTexts $texts): array
    {
        $shop = OrderMails::shopAddress();
        $email = $order->get_billing_email();
        if (!$asked) {
            return self::param($_GET, 'done') === 'link'
                ? [200, MyOrderView::message($texts, $texts->get('link_sent_title'), $texts->get('link_sent', EmailMask::of($email)))]
                : [403, MyOrderView::expired($texts, EmailMask::of($email), $shop)];
        }
        if (!$this->attempt($order, 'link', self::LINKS_PER_DAY)) {
            return [429, MyOrderView::expired($texts, EmailMask::of($email), $shop, $texts->get('error_limit', $shop))];
        }
        if (!OrderMails::toCustomer($email, $order, $texts->lang, 'link', [$texts->get('mail_link_text')], MyOrderLink::url($order, $texts->lang), $texts->get('button'))) {
            return [503, MyOrderView::expired($texts, EmailMask::of($email), $shop, $texts->get('error_mail', $shop))];
        }
        $this->backToPage($order, $texts->lang, 'link');
    }

    private function whatsAppUrl(WC_Order $order, PageTexts $texts): string
    {
        return $this->whatsApp?->isFor($order) ? MyOrderLink::whatsAppUrl($order, $texts->lang) : '';
    }

    /** @return array{int, string} */
    private function toWhatsApp(WC_Order $order, PageTexts $texts): array
    {
        $title = $texts->get('whatsapp_title');
        $unavailable = $texts->get('whatsapp_unavailable', OrderMails::shopAddress());
        if (!$this->whatsApp?->isFor($order)) {
            return [200, MyOrderView::message($texts, $title, $unavailable)];
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            return [200, '']; // a mail scanner looking at the link must not use one up
        }
        $link = $this->whatsApp->request($order);
        if ($link->url !== '') {
            nocache_headers();
            header('Referrer-Policy: no-referrer');
            header('X-Robots-Tag: noindex, nofollow');
            wp_redirect($link->url, 303); // WhatsAppLink only accepts https://wa.me
            exit;
        }
        return match ($link->problem) {
            WhatsAppLink::NOT_YET => [503, MyOrderView::message($texts, $title, $texts->get('whatsapp_not_yet'))],
            WhatsAppLink::TOO_MANY => [429, MyOrderView::message($texts, $title, $texts->get('whatsapp_too_many'))],
            default => [503, MyOrderView::message($texts, $title, $unavailable)],
        };
    }

    private function confirm(WC_Order $order, string $code, bool $posted, PageTexts $texts): ?array
    {
        $change = EmailChanges::of($order);
        if (!$change?->canConfirm($code, time())) {
            return null;
        }
        if (!$posted) {
            // A button, because mail scanners open every link.
            return [200, MyOrderView::confirm($texts, $change->email)];
        }
        EmailChanges::confirm($order, $change);
        return [200, MyOrderView::message($texts, $texts->get('confirm_title'), $texts->get('confirm_done'))];
    }

    private function emailIsCorrect(WC_Order $order): string
    {
        if (!$order->get_meta(self::EMAIL_OK)) {
            $order->update_meta_data(self::EMAIL_OK, gmdate('c'));
            $order->save();
            $order->add_order_note(__('O cliente confirmou que o e-mail do pedido está correto.', 'cb-order-care'));
        }
        return 'email_ok';
    }

    /** @return string|array{error: string, input: array, fields: string[]} */
    private function changeEmail(WC_Order $order, PageTexts $texts): string|array
    {
        $email = sanitize_email(self::param($_POST, 'email'));
        $fail = static fn(string $error, string $value = '', string $typo = '') => ['error' => $texts->get($error, $value), 'fields' => ['email'], 'input' => ['do' => 'email', 'email' => $email, 'typo' => $typo]];

        if (strcasecmp($email, $order->get_billing_email()) === 0) {
            return $fail('error_email_same');
        }
        [$accepted, $meant] = EmailCheck::check($email);
        if (!$accepted) {
            return $fail('error_email');
        }
        if ($meant !== '' && self::param($_POST, 'typo') !== $email) {
            return $fail('error_email_typo', $meant, $email);
        }
        if (!$this->attempt($order, 'email', self::EMAILS_PER_DAY)) {
            return $fail('error_limit', OrderMails::shopAddress());
        }
        return EmailChanges::request($order, $email, $texts->lang) ? 'email_sent' : $fail('error_mail', OrderMails::shopAddress());
    }

    /** @return string|array{error: string, input: array, fields: string[]} */
    private function changeAddress(WC_Order $order, string $type, PageTexts $texts): string|array
    {
        $new = Address::fromInput((array) wp_unslash($_POST), $order->{"get_{$type}_country"}());
        $fail = static fn(string $error, array $fields = []) => ['error' => $texts->get($error, OrderMails::shopAddress()), 'fields' => $fields, 'input' => ['do' => $type] + $new->fields];

        if (!OrderAddresses::isOpen($order) || ($type === 'shipping' && !OrderAddresses::isShipped($order))) {
            return $fail('address_closed');
        }
        $problems = OrderAddresses::problems($new);
        if ($problems !== []) {
            return $fail('error_fields', $problems);
        }
        $types = $type === 'shipping' && self::param($_POST, 'both') === '1' && $order->get_billing_country() === $new->fields['country'] ? ['shipping', 'billing'] : [$type];
        $types = array_values(array_filter($types, static fn($t) => !OrderAddresses::of($order, $t)->equals($new)));
        if ($types === []) {
            return $fail('error_same');
        }
        if (in_array('shipping', $types, true) && !OrderAddresses::canShipTo($order, $new)) {
            return $fail('error_area');
        }
        if (!$this->attempt($order, 'address', self::ADDRESSES_PER_DAY)) {
            return $fail('error_limit');
        }
        OrderAddresses::change($order, $types, $new, $texts->lang);
        return 'address';
    }

    /** @return string|array{error: string, input: array, fields: string[]} */
    private function changeLanguage(WC_Order $order, PageTexts $texts): string|array
    {
        $lang = self::param($_POST, 'lang');
        if (!PageTexts::speaks($lang)) {
            return '';
        }
        if ($lang === OrderLanguage::of($order)) {
            return 'lang';
        }
        if (!$this->attempt($order, 'lang', self::LANGUAGES_PER_DAY)) {
            return ['error' => $texts->get('error_limit', OrderMails::shopAddress()), 'fields' => [], 'input' => ['do' => 'lang']];
        }
        OrderLanguage::choose($order, $lang);
        return 'lang';
    }

    private function attempt(WC_Order $order, string $kind, int $perDay): bool
    {
        $attempts = Attempts::fromArray($order->get_meta(self::ATTEMPTS));
        if (!$attempts->allows($kind, $perDay, time())) {
            return false;
        }
        $order->update_meta_data(self::ATTEMPTS, $attempts->add($kind, time())->toArray());
        $order->save();
        return true;
    }

    private static function param(array $from, string $name): string
    {
        $value = $from[$name] ?? '';
        return is_string($value) ? trim(wp_unslash($value)) : '';
    }
}
