<?php

use CbOrderCare\Domain\Address;
use PHPUnit\Framework\TestCase;

final class AddressTest extends TestCase
{
    private const INPUT = ['first_name' => ' Ana ', 'last_name' => 'Souza', 'company' => '', 'address_1' => 'Kalverstraat 10', 'address_2' => '', 'postcode' => '1012 PA', 'city' => 'Amsterdam', 'state' => ''];

    private function address(array $change = [], string $country = 'NL'): Address
    {
        return Address::fromInput($change + self::INPUT, $country);
    }

    public function test_cleans_what_was_typed(): void
    {
        $a = $this->address(['city' => "Ams<b>ter</b>dam\r\nBcc: x@y.z", 'address_2' => str_repeat('é', 300), 'extra' => 'no', 'country' => 'US']);
        self::assertSame('Ana', $a->fields['first_name']);
        self::assertStringNotContainsString("\n", $a->fields['city']);
        self::assertStringNotContainsString('<', $a->fields['city']);
        self::assertSame(100, mb_strlen($a->fields['address_2']));
        self::assertSame('NL', $a->fields['country'], 'the country cannot be changed');
        self::assertArrayNotHasKey('extra', $a->fields);
        self::assertSame('', Address::fromInput(['city' => ['x']], 'NL')->fields['city']);
    }

    public function test_says_which_fields_are_missing(): void
    {
        self::assertSame([], $this->address()->problems(true, false));
        self::assertSame(['last_name', 'city'], $this->address(['last_name' => '', 'city' => ' '])->problems(true, false));
        self::assertSame(['postcode'], $this->address()->problems(false, false));
        self::assertSame(['state'], $this->address()->problems(true, true));
    }

    public function test_needs_a_house_number_where_every_address_has_one(): void
    {
        self::assertSame(['address_1'], $this->address(['address_1' => 'Kalverstraat'])->problems(true, false));
        self::assertSame([], $this->address(['address_1' => 'Kalverstraat', 'address_2' => '10 hs'])->problems(true, false));
        self::assertSame([], $this->address(['address_1' => 'Lugar do Monte'], 'PT')->problems(true, false));
    }

    public function test_same_address_ignores_case_and_spaces(): void
    {
        self::assertTrue($this->address()->equals($this->address(['postcode' => '1012pa', 'city' => 'AMSTERDAM'])));
        self::assertFalse($this->address()->equals($this->address(['address_1' => 'Kalverstraat 11'])));
    }

    public function test_masked_shows_enough_to_recognise_it_only(): void
    {
        $masked = $this->address()->masked();
        self::assertSame('Kal*** 1012 ** Amsterdam', $masked);
        self::assertSame('Rua*** 1200-*** Lisboa', $this->address(['address_1' => 'Rua Augusta 1', 'postcode' => '1200-123', 'city' => 'Lisboa'], 'PT')->masked());
    }

    public function test_one_line_for_notes_and_emails(): void
    {
        self::assertSame('Ana Souza, Kalverstraat 10, 1012 PA Amsterdam, NL', $this->address()->line());
    }
}
