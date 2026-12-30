<?php

use CbOrderCare\Domain\AddressRule;
use CbOrderCare\Domain\Attempts;
use CbOrderCare\Domain\EmailMask;
use CbOrderCare\Domain\OrderStage;
use CbOrderCare\Domain\Tracking;
use PHPUnit\Framework\TestCase;

final class OrderStageTest extends TestCase
{
    public function test_reads_carrier_and_link_from_the_shipping_note(): void
    {
        $t = Tracking::fromNotes(['Status alterado', 'Enviado via PostNL, rastreio 3SMYPA123456789 - https://postnl.nl/tracktrace/?B=3SMYPA123456789&amp;P=1012%20PA&amp;D=NL']);
        self::assertSame(['PostNL', '3SMYPA123456789', 'https://postnl.nl/tracktrace/?B=3SMYPA123456789&P=1012%20PA&D=NL'], [$t->carrier, $t->code, $t->url]);
    }

    public function test_a_link_in_html_and_a_note_without_a_link(): void
    {
        $t = Tracking::fromNotes(['Enviado via DPD, rastreio 05212345678901 - <a href="https://www.dpdgroup.com/x?parcelNumber=05212345678901">https://www.dpdgroup.com/x?parcelNumber=05212345678901</a>']);
        self::assertSame('https://www.dpdgroup.com/x?parcelNumber=05212345678901', $t->url);
        self::assertSame('', Tracking::fromNotes(['Enviado via Own delivery, rastreio AB12345-1'])->url);
    }

    public function test_no_tracking(): void
    {
        self::assertNull(Tracking::fromNotes([]));
        self::assertNull(Tracking::fromNotes(['Cliente: enviado via javascript:alert(1)']));
        self::assertSame('', Tracking::fromNotes(['Enviado via X, rastreio 123 - javascript:alert(1)'])->url);
    }

    public function test_address_can_change_until_the_label_is_made(): void
    {
        self::assertTrue(AddressRule::isOpen('processing', null));
        self::assertFalse(AddressRule::isOpen('on-hold', null), 'the shop goes on hold with the label');
        self::assertFalse(AddressRule::isOpen('completed', null));
        self::assertFalse(AddressRule::isOpen('processing', Tracking::fromNotes(['Enviado via PostNL, rastreio 3S1'])));
    }

    public function test_sent_once_completed_or_with_a_label(): void
    {
        $label = Tracking::fromNotes(['Enviado via PostNL, rastreio 3S1']);
        self::assertTrue(OrderStage::isSent('completed', null));
        self::assertTrue(OrderStage::isSent('on-hold', $label), 'the shop goes on hold with the label');
        self::assertTrue(OrderStage::isSent('processing', $label));
        self::assertFalse(OrderStage::isSent('processing', null));
        self::assertFalse(OrderStage::isSent('on-hold', null), 'waiting for payment');
        foreach (['cancelled', 'refunded', 'failed'] as $status) {
            self::assertFalse(OrderStage::isSent($status, $label), $status);
        }
    }

    public function test_shipping_address_must_keep_the_same_costs_and_be_served(): void
    {
        self::assertTrue(AddressRule::canShipTo(sameZone: true, frozen: false, served: null));
        self::assertFalse(AddressRule::canShipTo(sameZone: false, frozen: false, served: null));
        self::assertTrue(AddressRule::canShipTo(sameZone: true, frozen: true, served: true));
        self::assertFalse(AddressRule::canShipTo(sameZone: true, frozen: true, served: false));
        self::assertFalse(AddressRule::canShipTo(sameZone: true, frozen: true, served: null), 'nobody could say it is served');
    }

    public function test_attempts_per_day(): void
    {
        $a = Attempts::fromArray('broken');
        for ($i = 0; $i < 3; $i++) {
            self::assertTrue($a->allows('email', 3, 1000));
            $a = $a->add('email', 1000);
        }
        self::assertFalse($a->allows('email', 3, 1000));
        self::assertTrue($a->allows('address', 3, 1000));
        self::assertTrue($a->allows('email', 3, 1000 + 86401));
        self::assertEquals($a, Attempts::fromArray(json_decode(json_encode($a->toArray()), true)));
    }

    public function test_email_mask(): void
    {
        self::assertSame('a***@example.com', EmailMask::of('ana@example.com'));
        self::assertSame('***', EmailMask::of('nonsense'));
    }
}
