<?php

namespace App\Events\Concerns;

use App\Models\Transaction;
use App\Support\TransactionPayload;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

trait BroadcastsTransactionUpdate
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public bool $afterCommit = true;

    /**
     * @var array<string, mixed>
     */
    public array $transaction;

    public ?int $customerUserId;

    public function __construct(Transaction $transaction)
    {
        $transaction->loadMissing(['customer.user', 'items']);

        $this->transaction = TransactionPayload::forRealtime($transaction);

        $customerUser = $transaction->customer?->user;
        $this->customerUserId = ($customerUser && $customerUser->isPelanggan())
            ? $customerUser->id
            : null;
    }

    /**
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('operasional')];

        if ($this->customerUserId !== null) {
            $channels[] = new PrivateChannel('pelanggan.'.$this->customerUserId);
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'transaction' => $this->transaction,
        ];
    }
}
