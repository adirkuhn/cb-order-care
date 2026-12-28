<?php

use CbOrderCare\Domain\EmailChange;
use PHPUnit\Framework\TestCase;

final class EmailChangeTest extends TestCase
{
    private const NOW = 1_800_000_000;

    public function test_is_confirmed_once_with_its_own_code_in_time(): void
    {
        $change = EmailChange::request('new@example.com', 'code-1', 'nl', self::NOW);
        self::assertFalse($change->confirmed);
        self::assertFalse($change->canConfirm('code-2', self::NOW));
        self::assertFalse($change->canConfirm('', self::NOW));
        self::assertFalse($change->canConfirm('code-1', self::NOW + EmailChange::LIFETIME + 1));
        self::assertTrue($change->canConfirm('code-1', self::NOW + EmailChange::LIFETIME));

        $confirmed = $change->confirm();
        self::assertTrue($confirmed->confirmed);
        self::assertFalse($confirmed->canConfirm('code-1', self::NOW), 'the code works once');
    }

    public function test_survives_storage_without_the_code_in_it(): void
    {
        $change = EmailChange::request('new@example.com', 'code-1', 'nl', self::NOW);
        $stored = json_encode($change->toArray());
        self::assertStringNotContainsString('code-1', $stored);
        self::assertEquals($change, EmailChange::fromArray(json_decode($stored, true)));
    }

    public function test_broken_storage_is_no_change(): void
    {
        self::assertNull(EmailChange::fromArray(''));
        self::assertNull(EmailChange::fromArray(['email' => 'x']));
    }
}
