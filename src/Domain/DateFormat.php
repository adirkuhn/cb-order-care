<?php

namespace CbOrderCare\Domain;

/** The site's date format has Portuguese words in it ("28 de dezembro de 2026"). */
final class DateFormat
{
    public static function for(string $lang, string $siteFormat): string
    {
        return in_array($lang, ['nl', 'en'], true) ? 'j F Y' : $siteFormat;
    }
}
