<?php

use CbOrderCare\Domain\MessageHtml;
use CbOrderCare\Domain\OrderMessage;
use CbOrderCare\Domain\Settings;
use PHPUnit\Framework\TestCase;

final class MessageHtmlTest extends TestCase
{
    private function html(bool $parcel, array $settings = []): string
    {
        $s = Settings::fromArray($settings);
        return MessageHtml::render(OrderMessage::for(new DateTimeImmutable('2026-12-28'), 'pt', 'NL', $parcel, $s->times(), $s->calendar()));
    }

    public function test_shows_every_part_in_order(): void
    {
        $html = $this->html(true);
        $at = array_map(static fn($text) => strpos($html, $text), ['Muito obrigado', '1-2 dias', 'Entrega prevista', '30 de dezembro', '4 de janeiro', 'Ano Novo']);
        self::assertNotContains(false, $at);
        $sorted = $at;
        sort($sorted);
        self::assertSame($sorted, $at);
    }

    public function test_without_a_parcel_there_is_no_date_block(): void
    {
        self::assertStringNotContainsString('<table', $this->html(false));
    }

    public function test_holiday_names_are_escaped(): void
    {
        $html = $this->html(true, ['holidays' => [['key' => 'new-year', 'names' => ['pt' => '<b>x</b>'], 'notice_days' => 5, 'enabled' => true]]]);
        self::assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
    }
}
