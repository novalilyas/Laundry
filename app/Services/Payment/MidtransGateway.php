<?php

namespace App\Services\Payment;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransGateway implements PaymentGateway
{
    private function client(): PendingRequest
    {
        $serverKey = (string) config('payment.midtrans.server_key');
        $baseUrl = (string) config('payment.midtrans.base_url');

        if ($serverKey === '' || $baseUrl === '') {
            throw new RuntimeException('Midtrans belum dikonfigurasi.');
        }

        $notificationUrl = (string) config('payment.midtrans.notification_url', '');

        $request = Http::withBasicAuth($serverKey, '')
            ->baseUrl($baseUrl)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('payment.midtrans.timeout', 10));

        if ($notificationUrl !== '') {
            $request = $request->withHeaders([
                'X-Override-Notification' => $notificationUrl,
            ]);
        }

        return $request;
    }

    public function createQris(string $orderId, int $amount, array $customer): array
    {
        $expiryMinutes = max(1, (int) config('payment.midtrans.qris_expiry_minutes', 15));

        return $this->sendCharge([
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => $customer,
            'qris' => ['acquirer' => 'gopay'],
            'custom_expiry' => [
                'expiry_duration' => $expiryMinutes,
                'unit' => 'minute',
            ],
        ]);
    }

    public function createVirtualAccount(string $orderId, int $amount, string $bank, array $customer): array
    {
        if (! in_array($bank, ['bca', 'bni', 'bri', 'permata', 'cimb'], true)) {
            throw new RuntimeException('Bank Virtual Account tidak didukung.');
        }

        $expiryMinutes = max(1, (int) config('payment.midtrans.va_expiry_minutes', 1440));

        return $this->sendCharge([
            'payment_type' => 'bank_transfer',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => $customer,
            'bank_transfer' => ['bank' => $bank],
            'custom_expiry' => [
                'expiry_duration' => $expiryMinutes,
                'unit' => 'minute',
            ],
        ]);
    }

    public function getStatus(string $orderId): array
    {
        $response = $this->client()->get('/v2/'.rawurlencode($orderId).'/status');
        $response->throw();

        return $response->json() ?? [];
    }

    public function cancel(string $orderId): array
    {
        $response = $this->client()->post('/v2/'.rawurlencode($orderId).'/cancel');
        $response->throw();

        return $response->json() ?? [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sendCharge(array $payload): array
    {
        $response = $this->client()->post('/v2/charge', $payload);
        $response->throw();

        return $response->json() ?? [];
    }
}
