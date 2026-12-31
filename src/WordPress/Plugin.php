<?php

namespace CbOrderCare\WordPress;

use CbOrderCare\Domain\Settings;
use CbOrderCare\WooCommerce\EmailDates;
use CbOrderCare\WooCommerce\MyOrderPage;
use CbOrderCare\WooCommerce\OrderReceivedEmail;
use CbOrderCare\WooCommerce\TermsPage;
use CbOrderCare\WooCommerce\WhatsAppLinks;
use CbOrderCare\WooCommerce\WithdrawalPage;
use DateTimeImmutable;

final class Plugin
{
    /** Other plugins ask for the shop's closed days with this filter: (string[] $days, DateTimeImmutable $from, DateTimeImmutable $to). */
    public const CLOSED_DAYS_FILTER = 'cb_shop_calendar_closed_days';

    public static function boot(): void
    {
        if (!function_exists('WC')) {
            return;
        }
        $settings = SettingsStore::load();

        add_filter(self::CLOSED_DAYS_FILTER, static function (mixed $days, mixed $from = null, mixed $to = null) use ($settings): array {
            $days = is_array($days) ? $days : [];
            if (!$from instanceof DateTimeImmutable || !$to instanceof DateTimeImmutable) {
                return $days;
            }
            return array_values(array_unique(array_merge($days, $settings->calendar()->closedDays($from, $to))));
        }, 10, 3);

        $whatsApp = new WhatsAppLinks(ContactApiStore::load());
        $email = new OrderReceivedEmail($settings, $whatsApp);
        if ($settings->mode !== Settings::MODE_OFF) {
            $email->register();
            (new TermsPage())->register();
            (new EmailDates($settings))->register();
            (new MyOrderPage($whatsApp, $settings->whatsApp))->register();
        }
        (new WithdrawalPage())->register(); // required by law, whatever the mode of the emails
        if (is_admin()) {
            (new EmailPreview($settings, $email, $whatsApp))->register();
            $approvals = new EmailApprovals();
            $approvals->register();
            (new SettingsPage($settings, $approvals))->register();
        }
    }
}
