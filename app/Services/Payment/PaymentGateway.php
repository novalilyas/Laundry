<?php

namespace App\Services\Payment;

interface PaymentGateway
{
    /** @return array<string, mixed> */
    public function createQris(string $orderId, int $amount, array $customer): array;

    /** @return array<string, mixed> */
    public function createVirtualAccount(string $orderId, int $amount, string $bank, array $customer): array;

    /** @return array<string, mixed> */
    public function getStatus(string $orderId): array;

    /** @return array<string, mixed> */
    public function cancel(string $orderId): array;
}
