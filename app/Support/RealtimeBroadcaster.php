<?php

namespace App\Support;

class RealtimeBroadcaster
{
    /**
     * Dispatch a broadcast event without letting WebSocket server downtime break transactions.
     */
    public static function dispatch(object $event): void
    {
        try {
            event($event);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
