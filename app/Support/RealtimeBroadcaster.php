<?php

namespace App\Support;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Throwable;

class RealtimeBroadcaster
{
    /**
     * Dispatch a broadcast event without letting WebSocket server downtime break transactions.
     */
    public static function dispatch(object $event): void
    {
        try {
            Event::dispatch($event);
        } catch (Throwable $e) {
            try {
                $logger = Log::driver();
                $psrLogger = method_exists($logger, 'getLogger') ? $logger->getLogger() : $logger;

                $psrLogger->warning('Realtime broadcast failed: '.$e->getMessage(), [
                    'event' => $event::class,
                    'exception' => $e::class,
                ]);
            } catch (Throwable) {
                // Swallow secondary logging failures so transport errors never propagate.
            }
        }
    }
}
