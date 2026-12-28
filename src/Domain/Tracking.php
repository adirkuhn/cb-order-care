<?php

namespace CbOrderCare\Domain;

/** The parcel, read from the order note the shop gets when its label is made: "Enviado via PostNL, rastreio 3S… - https://…". */
final class Tracking
{
    private function __construct(
        public readonly string $carrier,
        public readonly string $code,
        public readonly string $url,
    ) {
    }

    /** @param string[] $notes newest first */
    public static function fromNotes(array $notes): ?self
    {
        foreach ($notes as $note) {
            $text = html_entity_decode(strip_tags($note), ENT_QUOTES, 'UTF-8');
            if (preg_match('/^\s*Enviado via ([^,]{1,60}), rastreio ([A-Za-z0-9-]+)(?: - (https:\/\/\S+))?/u', $text, $m)) {
                return new self($m[1], $m[2], $m[3] ?? '');
            }
        }
        return null;
    }
}
