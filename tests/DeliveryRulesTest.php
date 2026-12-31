<?php

use CbOrderCare\Domain\DeliveryRules;
use CbOrderCare\Domain\MessageHtml;
use CbOrderCare\Domain\OrderMessage;
use CbOrderCare\Domain\Settings;
use PHPUnit\Framework\TestCase;

final class DeliveryRulesTest extends TestCase
{
    private function message(string $lang, bool $parcel = true): OrderMessage
    {
        $s = Settings::fromArray([]);
        return OrderMessage::for(new DateTimeImmutable('2026-12-28'), $lang, 'NL', $parcel, $s->times(), $s->calendar());
    }

    public function test_a_parcel_order_says_who_must_be_home_and_what_is_not_refunded(): void
    {
        $text = implode(' ', $this->message('pt')->rules->paragraphs('shop@example.com'));
        foreach (['Todos os pacotes', 'seguro', 'assinar', 'ponto de coleta', 'menos o frete', 'antes do envio', 'valor integral', 'shop@example.com'] as $part) {
            self::assertStringContainsString($part, $text);
        }
    }

    public function test_every_language_has_its_own_text(): void
    {
        self::assertStringContainsString('Alle pakketten', $this->message('nl')->rules->paragraphs('a@b.c')[0]);
        self::assertStringContainsString('All parcels', $this->message('en')->rules->paragraphs('a@b.c')[0]);
        self::assertSame(DeliveryRules::in('pt')->title, $this->message('fr')->rules->title);
    }

    public function test_an_order_without_a_parcel_has_no_rules(): void
    {
        self::assertNull($this->message('pt', false)->rules);
    }

    public function test_the_box_shows_title_texts_and_link_escaped(): void
    {
        $html = MessageHtml::info('A <b>', ['x & y'], 'https://shop.example/t/?a=1&b=2', 'Termos');
        self::assertStringContainsString('<table', $html);
        self::assertStringContainsString('A &lt;b&gt;', $html);
        self::assertStringContainsString('x &amp; y', $html);
        self::assertStringContainsString('href="https://shop.example/t/?a=1&amp;b=2"', $html);
        self::assertStringNotContainsString('<a ', MessageHtml::info('A', ['x']));
    }
}
