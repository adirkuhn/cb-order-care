<?php

namespace CbOrderCare\Domain;

/** What CommerceOS answered when asked for a WhatsApp confirmation link. The link is a one-time secret: never store or log it. */
final class WhatsAppLink
{
    /** The order has not reached CommerceOS, or it is busy: worth trying again in a few minutes. */
    public const NOT_YET = 'not_yet';
    public const TOO_MANY = 'too_many';
    public const UNAVAILABLE = 'unavailable';

    private function __construct(public readonly string $url, public readonly string $problem = '', public readonly string $code = '')
    {
    }

    public static function fromAnswer(int $status, string $body): self
    {
        $answer = json_decode($body, true);
        $code = $answer['error']['code'] ?? '';
        $code = is_string($code) ? substr((string) preg_replace('/[^A-Z0-9_]/', '', $code), 0, 80) : '';
        $data = is_array($answer) && is_array($answer['data'] ?? null) ? $answer['data'] : [];

        if ($status === 429) {
            return new self('', $code === 'CUSTOMER_PHONE_LINK_RATE_LIMITED' ? self::TOO_MANY : self::NOT_YET, $code);
        }
        if ($status !== 200 || !array_key_exists('url', $data)) {
            return new self('', self::UNAVAILABLE, $code);
        }
        if ($data['url'] === null) {
            return new self('', self::NOT_YET);
        }
        // Customers are redirected to it, so only to WhatsApp.
        return is_string($data['url']) && preg_match('~^https://wa\.me/[!-\~]+$~D', $data['url']) ? new self($data['url']) : new self('', self::UNAVAILABLE);
    }
}
