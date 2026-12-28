<?php

use CbOrderCare\Domain\PageTexts;
use PHPUnit\Framework\TestCase;

final class PageTextsTest extends TestCase
{
    public function test_every_language_has_every_text_with_the_same_placeholders(): void
    {
        $pt = PageTexts::in('pt')->all();
        foreach (['nl', 'en'] as $lang) {
            $other = PageTexts::in($lang)->all();
            self::assertSame(array_keys($pt), array_keys($other), $lang);
            foreach ($pt as $key => $text) {
                self::assertSame(substr_count($text, '%s'), substr_count($other[$key], '%s'), "$lang $key");
                self::assertNotSame('', $other[$key]);
            }
        }
    }

    public function test_unknown_language_is_portuguese(): void
    {
        self::assertSame('pt', PageTexts::in('xx')->lang);
    }

    public function test_fills_values(): void
    {
        self::assertSame('Pedido nº 12', PageTexts::in('pt')->get('title', '12'));
    }
}
