<?php

use CbOrderCare\Domain\PageTexts;
use CbOrderCare\Domain\WithdrawalForm;
use PHPUnit\Framework\TestCase;

final class WithdrawalFormTest extends TestCase
{
    public function test_cleans_what_customers_type(): void
    {
        $form = WithdrawalForm::fromInput([' number ' => 'x', 'number' => ' #29 999 ', 'email' => ' Ana@Example.com ', 'items' => "  2x café \n\n\n arroz "]);
        self::assertSame(['29999', 'ana@example.com', "2x café\narroz"], [$form->number, $form->email, $form->items]);
        self::assertTrue($form->isComplete());
    }

    public function test_needs_a_number_and_an_email(): void
    {
        self::assertFalse(WithdrawalForm::fromInput(['number' => '12'])->isComplete());
        self::assertFalse(WithdrawalForm::fromInput(['email' => 'a@b.nl'])->isComplete());
        self::assertFalse(WithdrawalForm::fromInput(['number' => ['12'], 'email' => ['a@b.nl']])->isComplete());
    }

    public function test_long_texts_are_cut(): void
    {
        $form = WithdrawalForm::fromInput(['number' => str_repeat('1', 99), 'items' => str_repeat('é', 900)]);
        self::assertSame(20, strlen($form->number));
        self::assertSame(500, mb_strlen($form->items));
    }

    public function test_belongs_to_an_order_only_with_its_number_and_its_email(): void
    {
        $form = WithdrawalForm::fromInput(['number' => '12', 'email' => 'ana@example.com']);
        self::assertTrue($form->matches('12', 'Ana@example.com'));
        self::assertFalse($form->matches('13', 'ana@example.com'));
        self::assertFalse($form->matches('12', 'other@example.com'));
        self::assertFalse(WithdrawalForm::fromInput(['number' => '12'])->matches('12', ''));
    }

    public function test_the_button_says_what_it_does_in_every_language(): void
    {
        self::assertSame('Desistir da compra', PageTexts::in('pt')->get('withdraw_link'));
        self::assertSame('Koop ongedaan maken', PageTexts::in('nl')->get('withdraw_link'));
        self::assertSame('Withdraw from my purchase', PageTexts::in('en')->get('withdraw_link'));
    }
}
