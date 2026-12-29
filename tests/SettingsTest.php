<?php

use CbOrderCare\Domain\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    public function test_starts_switched_off_with_the_default_holidays(): void
    {
        $s = Settings::fromArray([]);
        self::assertSame(Settings::MODE_OFF, $s->mode);
        self::assertContains('christmas', array_map(static fn($h) => $h->key, $s->calendar()->holidays));
        self::assertSame([2, 4], $s->times()->range('NL'));
    }

    public function test_survives_a_round_trip(): void
    {
        $s = Settings::fromArray(['mode' => 'live', 'closed_days' => "2027-01-04\nwrong\n2027-02-30\n05/01/2027"]);
        self::assertSame(['2027-01-04', '2027-01-05'], $s->toArray()['closed_days']);
        self::assertSame($s->toArray(), Settings::fromArray($s->toArray())->toArray());
    }

    public function test_a_built_in_holiday_keeps_its_rule_and_can_be_changed_or_removed(): void
    {
        $rows = Settings::fromArray([])->toArray()['holidays'];
        $i = array_search('christmas', array_column($rows, 'key'), true);
        $rows[$i] = ['key' => 'christmas', 'rule' => '01-02', 'names' => ['pt' => 'Natal!'], 'notice_days' => 3, 'closed' => false, 'enabled' => false];
        $s = Settings::fromArray(['holidays' => $rows]);
        $saved = array_column($s->toArray()['holidays'], null, 'key')['christmas'];
        self::assertSame('12-25', $saved['rule']);
        self::assertSame('Natal!', $saved['names']['pt']);
        self::assertNotContains('christmas', array_map(static fn($h) => $h->key, $s->calendar()->holidays));
    }

    /** @dataProvider whatsAppNumbers */
    public function test_shop_whatsapp_number(mixed $typed, string $kept): void
    {
        $s = Settings::fromArray(['whatsapp' => $typed]);
        self::assertSame($kept, $s->whatsApp);
        self::assertSame($kept, Settings::fromArray($s->toArray())->whatsApp);
    }

    public static function whatsAppNumbers(): array
    {
        return [['+31 6 1234 5678', '31612345678'], ['0031-6-12345678', '31612345678'], ['31612345678', '31612345678'], ['06 12345678', ''], ['call us', ''], ['', ''], [null, ''], ['+31 6 12', '']];
    }

    public function test_own_holidays_take_a_yearly_or_a_single_date(): void
    {
        $s = Settings::fromArray(['holidays' => [
            ['names' => ['pt' => 'Aniversário'], 'rule' => '10/03', 'notice_days' => 5, 'enabled' => true],
            ['names' => ['pt' => 'Evento'], 'rule' => '11/03/2027', 'notice_days' => 5, 'enabled' => true],
            ['names' => ['pt' => 'Sem data'], 'rule' => '', 'enabled' => true],
            ['names' => ['pt' => ''], 'rule' => '12/03', 'enabled' => true],
        ]]);
        $own = array_values(array_filter($s->toArray()['holidays'], static fn($r) => !Settings::isBuiltIn($r['key'])));
        self::assertSame(['03-10', '2027-03-11'], array_column($own, 'rule'));
        self::assertCount(2, array_unique(array_column($own, 'key')));
        self::assertSame($s->toArray(), Settings::fromArray($s->toArray())->toArray());
    }

    public function test_ranges_are_ordered_and_limited(): void
    {
        $s = Settings::fromArray(['ranges' => ['ship' => [3, 1], 'NL' => [0, 99], 'BE' => 'x']]);
        self::assertSame([1, 3], $s->times()->ship);
        self::assertSame([1, 30], $s->times()->range('NL'));
        self::assertSame([3, 5], $s->times()->range('BE'));
    }

    public function test_who_gets_the_new_email(): void
    {
        self::assertFalse(Settings::fromArray([])->isActiveFor('ana@zebramail.nl'));
        $test = Settings::fromArray(['mode' => 'test', 'test_emails' => "Ana@Zebramail.nl, x"]);
        self::assertTrue($test->isActiveFor('ana@zebramail.nl'));
        self::assertFalse($test->isActiveFor('bia@zebramail.nl'));
        self::assertTrue(Settings::fromArray(['mode' => 'live'])->isActiveFor('bia@zebramail.nl'));
    }
}
