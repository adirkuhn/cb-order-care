<?php

use CbOrderCare\Domain\OrderLink;
use PHPUnit\Framework\TestCase;

final class OrderLinkTest extends TestCase
{
    private const NOW = 1_800_000_000;

    private function link(array $change = []): OrderLink
    {
        $v = $change + ['secret' => 's3cret', 'id' => 7, 'key' => 'wc_order_a', 'email' => 'ana@example.com', 'expires' => self::NOW + 100];
        return new OrderLink($v['secret'], $v['id'], $v['key'], $v['email'], $v['expires']);
    }

    public function test_opens_its_own_order_until_it_expires(): void
    {
        $token = $this->link()->token();
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $token);
        self::assertTrue($this->link()->accepts($token, self::NOW));
        self::assertTrue($this->link(['email' => 'Ana@Example.com'])->accepts($token, self::NOW), 'case of the address does not matter');
        self::assertFalse($this->link()->accepts($token, self::NOW + 101));
    }

    /** @dataProvider changes */
    public function test_any_other_value_is_refused(array $change): void
    {
        self::assertFalse($this->link($change)->accepts($this->link()->token(), self::NOW));
    }

    public static function changes(): array
    {
        return [
            'other order' => [['id' => 8]],
            'other key' => [['key' => 'wc_order_b']],
            'other secret' => [['secret' => 'x']],
            'later expiry typed in' => [['expires' => self::NOW + 9999]],
            'email was changed since' => [['email' => 'new@example.com']],
        ];
    }

    public function test_an_order_without_a_key_has_no_link(): void
    {
        $link = $this->link(['key' => '']);
        self::assertFalse($link->accepts($link->token(), self::NOW));
        self::assertFalse($this->link()->accepts('', self::NOW));
    }
}
