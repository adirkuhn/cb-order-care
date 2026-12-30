<?php

namespace CbOrderCare\Domain;

final class OrderStage
{
    /** From the moment the label is made there is nothing left to correct on the "my order" page. */
    public static function isSent(string $status, ?Tracking $tracking): bool
    {
        return $status === 'completed' || ($tracking !== null && !in_array($status, ['cancelled', 'refunded', 'failed'], true));
    }
}
