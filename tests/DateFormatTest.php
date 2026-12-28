<?php

use CbOrderCare\Domain\DateFormat;
use PHPUnit\Framework\TestCase;

final class DateFormatTest extends TestCase
{
    private const SITE = 'j \d\e F \d\e Y';

    public function test_portuguese_keeps_the_site_format(): void
    {
        self::assertSame(self::SITE, DateFormat::for('pt', self::SITE));
    }

    public function test_dutch_and_english_have_no_portuguese_words(): void
    {
        self::assertSame('j F Y', DateFormat::for('nl', self::SITE));
        self::assertSame('j F Y', DateFormat::for('en', self::SITE));
    }

    public function test_an_unknown_language_keeps_the_site_format(): void
    {
        self::assertSame(self::SITE, DateFormat::for('es', self::SITE));
    }
}
