<?php

use CbOrderCare\Domain\ContactApi;
use CbOrderCare\Domain\WhatsAppLink;
use PHPUnit\Framework\TestCase;

final class ContactApiTest extends TestCase
{
    public function test_needs_an_https_address_and_a_key(): void
    {
        self::assertTrue(ContactApi::from('https://api.example.com', 'key-1')->isReady());
        self::assertFalse(ContactApi::from('http://api.example.com', 'key-1')->isReady());
        self::assertFalse(ContactApi::from('https://api.example.com', '')->isReady());
        self::assertFalse(ContactApi::from('', 'key-1')->isReady());
        self::assertFalse(ContactApi::from('https://user:pass@api.example.com', 'key-1')->isReady());
        self::assertFalse(ContactApi::from(['x'], null)->isReady());
    }

    public function test_a_key_that_could_break_the_header_is_refused(): void
    {
        self::assertSame('', ContactApi::from('https://api.example.com', "key\r\nX-Other: 1")->key);
        self::assertSame('key-1', ContactApi::from('https://api.example.com', " key-1\n")->key);
    }

    /** @dataProvider addresses */
    public function test_endpoint_from_what_was_typed(string $typed): void
    {
        self::assertSame('https://api.example.com/api/v1/channel/v1/contacts/whatsapp-links', ContactApi::from($typed, 'k')->endpoint('whatsapp-links'));
    }

    public static function addresses(): array
    {
        return [['https://api.example.com'], [' https://api.example.com/ '], ['https://api.example.com/api/v1'], ['https://api.example.com/api/v1/']];
    }

    public function test_link_from_the_answer(): void
    {
        $link = WhatsAppLink::fromAnswer(200, '{"data":{"url":"https://wa.me/31200000000?text=CONFIRM-ABCDEFGH","expires_at":"2027-01-01T00:00:00Z"},"error":null}');
        self::assertSame('https://wa.me/31200000000?text=CONFIRM-ABCDEFGH', $link->url);
        self::assertSame('', $link->problem);
    }

    /** @dataProvider problems */
    public function test_answers_without_a_link(int $status, string $body, string $problem, string $code): void
    {
        $link = WhatsAppLink::fromAnswer($status, $body);
        self::assertSame(['', $problem, $code], [$link->url, $link->problem, $link->code]);
    }

    public static function problems(): array
    {
        $error = static fn(string $code) => '{"data":null,"error":{"code":"' . $code . '","message":"m"}}';
        return [
            'order not there yet' => [200, '{"data":{"url":null,"expires_at":null}}', WhatsAppLink::NOT_YET, ''],
            'links of this customer used up' => [429, $error('CUSTOMER_PHONE_LINK_RATE_LIMITED'), WhatsAppLink::TOO_MANY, 'CUSTOMER_PHONE_LINK_RATE_LIMITED'],
            'shop used up its calls' => [429, $error('RATE_LIMITED'), WhatsAppLink::NOT_YET, 'RATE_LIMITED'],
            'wrong key' => [401, $error('UNAUTHORIZED'), WhatsAppLink::UNAVAILABLE, 'UNAUTHORIZED'],
            'no number' => [422, $error('CUSTOMER_WHATSAPP_SHOP_NUMBER_MISSING'), WhatsAppLink::UNAVAILABLE, 'CUSTOMER_WHATSAPP_SHOP_NUMBER_MISSING'],
            'not reached' => [0, '', WhatsAppLink::UNAVAILABLE, ''],
            'not json' => [200, '<html>', WhatsAppLink::UNAVAILABLE, ''],
            'another site' => [200, '{"data":{"url":"https://evil.example/wa.me"}}', WhatsAppLink::UNAVAILABLE, ''],
            'not https' => [200, '{"data":{"url":"http://wa.me/1"}}', WhatsAppLink::UNAVAILABLE, ''],
            'other host that looks alike' => [200, '{"data":{"url":"https://wa.me@evil.example/1"}}', WhatsAppLink::UNAVAILABLE, ''],
            'accepted by email only' => [202, '{"data":{"accepted":true}}', WhatsAppLink::UNAVAILABLE, ''],
        ];
    }
}
