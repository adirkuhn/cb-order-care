<?php

namespace CbOrderCare\WooCommerce;

use CbOrderCare\Domain\PageTexts;
use CbOrderCare\Domain\WithdrawalForm;

/** HTML of the withdrawal page, in the frame of the "my order" page. */
final class WithdrawalView
{
    public static function form(PageTexts $texts, WithdrawalForm $form, string $error = ''): string
    {
        $title = $texts->get('withdraw_link');
        return MyOrderView::page($texts, $title, ($error === '' ? '' : '<p class="error" role="alert">' . esc_html($error) . '</p>')
            . '<section><h1>' . esc_html($title) . '</h1><p>' . esc_html($texts->get('withdraw_intro')) . '</p><form method="post">'
            . '<label>' . esc_html($texts->get('withdraw_number')) . '<input name="number" required maxlength="20" autocomplete="off" value="' . esc_attr($form->number) . '"></label>'
            . '<label>' . esc_html($texts->get('withdraw_email')) . '<input type="email" name="email" required autocomplete="email" value="' . esc_attr($form->email) . '"></label>'
            . '<label>' . esc_html($texts->get('withdraw_items')) . '<textarea name="items" rows="3" maxlength="500">' . esc_textarea($form->items) . '</textarea></label>'
            . '<button name="do" value="check">' . esc_html($texts->get('withdraw_next')) . '</button></form></section>');
    }

    public static function confirm(PageTexts $texts, WithdrawalForm $form): string
    {
        $title = $texts->get('withdraw_confirm_title');
        return MyOrderView::page($texts, $title, '<section><h1>' . esc_html($title) . '</h1><p>' . esc_html($texts->get('withdraw_confirm_text', $form->number)) . '</p>'
            . '<p>' . nl2br(esc_html($texts->get('mail_withdraw_items', $form->items === '' ? $texts->get('withdraw_whole') : $form->items))) . '</p><form method="post">'
            . '<input type="hidden" name="number" value="' . esc_attr($form->number) . '"><input type="hidden" name="email" value="' . esc_attr($form->email) . '"><input type="hidden" name="items" value="' . esc_attr($form->items) . '">'
            . '<button name="do" value="confirm">' . esc_html($texts->get('withdraw_confirm_button')) . '</button></form></section>');
    }

    /** For the "my order" page. */
    public static function link(PageTexts $texts, string $orderNumber): string
    {
        return '<section><p>' . esc_html($texts->get('withdraw_hint')) . '</p><p><a class="button plain" href="' . esc_url(WithdrawalPage::url($texts->lang, $orderNumber)) . '">' . esc_html($texts->get('withdraw_link')) . '</a></p></section>';
    }
}
