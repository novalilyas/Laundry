<?php

namespace App\Events;

use App\Events\Concerns\BroadcastsTransactionUpdate;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class PembayaranDiperbarui implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use BroadcastsTransactionUpdate;
}
