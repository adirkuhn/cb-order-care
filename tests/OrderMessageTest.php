<?php

use CbOrderCare\Domain\OrderMessage;
use CbOrderCare\Domain\Settings;
use PHPUnit\Framework\TestCase;

final class OrderMessageTest extends TestCase
{
    private function lines(string $ordered, string $lang, bool $parcel = true, string $country = 'NL'): array
    {
        $s = Settings::fromArray([]);
        return OrderMessage::for(new DateTimeImmutable($ordered), $lang, $country, $parcel, $s->times(), $s->calendar())->paragraphs();
    }

    public function test_parcel_order_far_from_a_holiday(): void
    {
        $lines = $this->lines('2027-09-06 10:00', 'en');
        self::assertCount(3, $lines);
        self::assertStringContainsString('Thank you', $lines[0]);
        self::assertStringContainsString('1-2 business days', $lines[1]);
        self::assertStringContainsString('Wednesday 8 September', $lines[2]);
        self::assertStringContainsString('Friday 10 September', $lines[2]);
    }

    public function test_holiday_notice_names_the_holiday(): void
    {
        $lines = $this->lines('2026-12-18 10:00', 'nl');
        self::assertCount(4, $lines);
        self::assertStringContainsString('Kerst', $lines[3]);
    }

    public function test_portuguese_dates(): void
    {
        self::assertStringContainsString('quarta-feira, 8 de setembro', $this->lines('2027-09-06', 'pt')[2]);
    }

    public function test_portuguese_holiday_notice_reads_well_with_any_name(): void
    {
        self::assertStringContainsString('antes do feriado (Ano Novo)?', $this->lines('2026-12-28', 'pt')[3]);
    }

    public function test_an_order_without_a_parcel_only_gets_the_thank_you(): void
    {
        self::assertCount(1, $this->lines('2026-12-18', 'pt', false));
    }

    public function test_the_expected_delivery_is_a_part_of_its_own(): void
    {
        $s = Settings::fromArray([]);
        $message = OrderMessage::for(new DateTimeImmutable('2026-12-28'), 'pt', 'NL', true, $s->times(), $s->calendar());
        self::assertSame(['Entrega prevista', 'quarta-feira, 30 de dezembro', 'segunda-feira, 4 de janeiro'], [$message->delivery->label, $message->delivery->from, $message->delivery->to]);
        self::assertCount(2, $message->intro);
        self::assertStringContainsString('Ano Novo', $message->notice);
    }

    public function test_without_a_parcel_there_is_no_delivery_part(): void
    {
        $s = Settings::fromArray([]);
        $message = OrderMessage::for(new DateTimeImmutable('2026-12-28'), 'pt', 'NL', false, $s->times(), $s->calendar());
        self::assertNull($message->delivery);
        self::assertSame('', $message->notice);
    }

    public function test_unknown_language_is_portuguese(): void
    {
        self::assertSame($this->lines('2027-09-06', 'pt'), $this->lines('2027-09-06', 'fr'));
    }
}
