<?php

namespace CbOrderCare\Domain;

/** The message as email HTML: inline styles, and a table for the date block because Outlook ignores padding on a div. */
final class MessageHtml
{
    public static function render(OrderMessage $message, string $linkUrl = '', string $linkLabel = ''): string
    {
        $html = '<div style="margin:0 0 32px;">';
        foreach ($message->intro as $paragraph) {
            $html .= '<p style="margin:0 0 20px;">' . self::escape($paragraph) . '</p>';
        }
        if ($message->delivery !== null) {
            $html .= '<table cellpadding="0" cellspacing="0" border="0" width="100%" role="presentation" style="margin:12px 0 28px;border-collapse:separate;">'
                . '<tr><td align="center" bgcolor="#f3f8f4" style="padding:24px 16px;background-color:#f3f8f4;border:1px solid #cfe3d4;border-radius:6px;text-align:center;">'
                . '<p style="margin:0 0 12px;font-size:13px;color:#4a5b4f;">' . self::escape($message->delivery->label) . '</p>'
                . '<p style="margin:0;font-size:18px;line-height:1.5;font-weight:bold;color:#1a5c2c;">'
                . self::escape($message->delivery->from) . ' –<br>' . self::escape($message->delivery->to) . '</p>'
                . '</td></tr></table>';
        }
        if ($message->notice !== '') {
            $html .= '<p style="margin:0 0 20px;">' . self::escape($message->notice) . '</p>';
        }
        if ($linkUrl !== '') {
            $html .= '<p style="margin:0 0 20px;"><a href="' . self::escape($linkUrl) . '" style="color:#1a5c2c;font-weight:bold;">' . self::escape($linkLabel) . '</a></p>';
        }

        return $html . '</div>';
    }

    public static function addressLink(string $question, string $url, string $label): string
    {
        return self::action($question, $url, $label);
    }

    /** A question with a button, for the end of the email. */
    public static function action(string $question, string $url, string $label): string
    {
        return '<table cellpadding="0" cellspacing="0" border="0" width="100%" role="presentation" style="margin:8px 0 32px;"><tr><td align="center" style="padding:0;text-align:center;">'
            . '<p style="margin:0 0 12px;">' . self::escape($question) . '</p>'
            . '<a href="' . self::escape($url) . '" style="display:inline-block;padding:12px 24px;background-color:#1a6b33;color:#ffffff;font-weight:bold;text-decoration:none;border-radius:6px;">' . self::escape($label) . '</a>'
            . '</td></tr></table>';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
