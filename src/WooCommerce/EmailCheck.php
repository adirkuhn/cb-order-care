<?php

namespace CbOrderCare\WooCommerce;

use CbEmailGuard\Domain\EmailPolicy;
use CbEmailGuard\Domain\Settings;
use CbEmailGuard\Domain\Verdict;
use CbEmailGuard\Infrastructure\DomainLists;
use CbEmailGuard\Infrastructure\SettingsStore;

/** Checks a new email address, with the rules of CB Email Guard when that plugin is on. */
final class EmailCheck
{
    /** @return array{bool, string} accepted, and the address the customer probably meant ('' for none) */
    public static function check(string $email): array
    {
        if (!is_email($email)) {
            return [false, ''];
        }
        if (!class_exists(EmailPolicy::class)) {
            return [true, ''];
        }
        $settings = SettingsStore::load();
        if ($settings->mode === Settings::MODE_OFF) {
            return [true, ''];
        }
        $verdict = EmailPolicy::from($settings, DomainLists::disposable(), DomainLists::relay())->check($email);
        return [!$verdict->isBlocked(), $verdict->status === Verdict::TYPO ? (string) $verdict->suggestion : ''];
    }
}
