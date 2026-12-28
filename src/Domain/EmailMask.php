<?php

namespace CbOrderCare\Domain;

final class EmailMask
{
    public static function of(string $email): string
    {
        $at = strrpos($email, '@');
        return $at ? mb_substr($email, 0, 1) . '***' . substr($email, $at) : '***';
    }
}
