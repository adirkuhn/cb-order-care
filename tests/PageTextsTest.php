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

    public function test_whatsapp_hint_says_what_to_send_and_to_which_number(): void
    {
        foreach (['pt', 'nl', 'en'] as $lang) {
            $hint = PageTexts::in($lang)->get('whatsapp_hint', ' (+31600000000)');
            self::assertStringContainsString('CONFIRM-', $hint, $lang);
            self::assertStringContainsString(' (+31600000000)', $hint, $lang);
            self::assertStringContainsString('STOP', $hint, $lang);
            self::assertStringNotContainsString('  ', PageTexts::in($lang)->get('whatsapp_hint'), $lang);
        }
    }

    public function test_expired_link_says_how_long_it_lasts_and_where_the_new_one_goes(): void
    {
        foreach (['pt' => '2 dias', 'nl' => '2 dagen', 'en' => '2 days'] as $lang => $days) {
            foreach (['link_text', 'link_sent'] as $key) {
                $text = PageTexts::in($lang)->get($key, 'a***@example.com');
                self::assertStringContainsString($days, $text, "$lang $key");
                self::assertStringContainsString('a***@example.com', $text, "$lang $key");
            }
            self::assertStringContainsString($days, PageTexts::in($lang)->get('mail_link_text'), $lang);
        }
    }

    public function test_languages_a_customer_can_choose(): void
    {
        self::assertSame(['pt' => 'Português', 'nl' => 'Nederlands', 'en' => 'English'], PageTexts::LANGUAGES);
        foreach (array_keys(PageTexts::LANGUAGES) as $lang) {
            self::assertTrue(PageTexts::speaks($lang));
            self::assertSame($lang, PageTexts::in($lang)->lang);
        }
        foreach (['', 'xx', 'PT', 'pt_BR', '../nl'] as $other) {
            self::assertFalse(PageTexts::speaks($other), $other);
        }
    }
}
