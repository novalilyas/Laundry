<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransGateway implements PaymentGateway
{
    private function client()
    {
        $serverKey = (string) config('payment.midtrans.server_key');
        $baseUrl = (string) config('payment.midtrans.base_url');

        if ($serverKey === '' || $baseUrl === '') {
            throw new RuntimeException('Midtrans belum dikonfigurasi.');
        }

        return Http::withBasicAuth($serverKey, '')
            ->baseUrl($baseUrl)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('payment.midtrans.timeout', 10));
    }

    public function createQris(string $orderId, int $amount, array $customer): array
    {
        return $this->sendCharge([
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $amount],
            'customer_details' => $customer,
            'qris' => ['acquirer' => 'gopay'],
        ]);
    }

    public function createVirtualAccount(string $orderId, int $amount, string $bank, array $customer): array
    {
        if (! in_array($bank, ['bca', 'bni', 'bri', 'permata', 'cimb'], true)) {
            throw new RuntimeException('Bank Virtual Account tidak didukung.');
        }

        return $this->sendCharge([
            'payment_type' => 'bank_transfer',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $amount],
            'customer_details' => $customer,
            'bank_transfer' => ['bank' => $bank],
        ]);
    }

    public function getStatus(string $orderId): array
    {
        $response = $this->client()->get('/v2/'.rawurlencode($orderId).'/status');
        $response->throw();

        return $response->json() ?? [];
    }

    /** @param array<string, mixed> $payload
     *  @return array<string, mixed>
     */
    private function sendCharge(array $payload): array
    {
        $response = $this->client()->post('/v2/charge', $payload);
        $response->throw();

        return $response->json() ?? [];
    }
}
