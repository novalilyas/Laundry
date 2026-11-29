<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceMultiplier;
use InvalidArgumentException;

class PricingService
{
    /**
     * Calculate all price components strictly on server-side.
     */
    public function calculate(array $data): array
    {
        $orderType = $data['order_type'] ?? 'kiloan';
        $subtotal = 0.0;
        $totalWeight = 0.0;
        $calculatedItems = [];

        // 1. Calculate Kiloan if applicable
        if (in_array($orderType, ['kiloan', 'campuran'], true)) {
            $kiloanServiceId = $data['kiloan_service_id'] ?? null;
            $weight = (float) ($data['weight'] ?? 0);

            if ($weight > 0) {
                $service = $kiloanServiceId
                    ? Service::findOrFail($kiloanServiceId)
                    : Service::where('unit', 'kg')->where('is_active', true)->firstOrFail();

                $itemSubtotal = round($weight * (float) $service->base_price, 2);
                $subtotal += $itemSubtotal;
                $totalWeight += $weight;

                $calculatedItems[] = [
                    'service_id' => $service->id,
                    'item_name' => $service->name,
                    'unit' => 'kg',
                    'quantity' => $weight,
                    'unit_price' => (float) $service->base_price,
                    'subtotal' => $itemSubtotal,
                    'notes' => $data['kiloan_notes'] ?? null,
                ];
            }
        }

        // 2. Calculate Satuan items if applicable
        if (in_array($orderType, ['satuan', 'campuran'], true) && !empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $serviceId = $item['service_id'] ?? null;
                $quantity = (float) ($item['quantity'] ?? 0);

                if ($serviceId && $quantity > 0) {
                    $service = Service::findOrFail($serviceId);
                    $itemSubtotal = round($quantity * (float) $service->base_price, 2);
                    $subtotal += $itemSubtotal;

                    $calculatedItems[] = [
                        'service_id' => $service->id,
                        'item_name' => $service->name,
                        'unit' => $service->unit,
                        'quantity' => $quantity,
                        'unit_price' => (float) $service->base_price,
                        'subtotal' => $itemSubtotal,
                        'notes' => $item['notes'] ?? null,
                    ];
                }
            }
        }

        if (empty($calculatedItems)) {
            throw new InvalidArgumentException('Minimal harus memilih satu layanan kiloan dengan berat > 0 atau minimal 1 barang satuan.');
        }

        // 3. Speed Multiplier
        $multiplierId = $data['service_multiplier_id'] ?? null;
        $multiplier = null;
        if ($multiplierId) {
            $multiplier = ServiceMultiplier::where('id', $multiplierId)->where('is_active', true)->first();
        }
        if (!$multiplier) {
            $multiplier = ServiceMultiplier::where('code', 'reguler')->firstOrFail();
        }

        $multiplierRate = (float) $multiplier->multiplier;
        $speedCharge = round($subtotal * ($multiplierRate - 1.0), 2);
        $serviceTotal = round($subtotal * $multiplierRate, 2);

        // 4. Add-ons
        $addonIds = $data['addon_ids'] ?? [];
        $calculatedAddons = [];
        $addonTotal = 0.0;

        if (!empty($addonIds)) {
            $addons = Addon::whereIn('id', $addonIds)->where('is_active', true)->get();
            foreach ($addons as $addon) {
                $price = (float) $addon->price;
                $addonTotal += $price;
                $calculatedAddons[] = [
                    'addon_id' => $addon->id,
                    'addon_name' => $addon->name,
                    'price' => $price,
                ];
            }
        }

        // 5. Grand Total
        $grandTotal = round($serviceTotal + $addonTotal, 2);

        // 6. Payments
        $paymentType = $data['payment_type'] ?? 'lunas'; // 'lunas' or 'dp'
        $inputPaid = (float) ($data['paid_amount'] ?? 0);

        if ($paymentType === 'lunas') {
            $paidAmount = $grandTotal;
        } else {
            // For DP, cannot exceed grand total and must be positive
            $paidAmount = min($grandTotal, max(0, $inputPaid));
        }

        $remainingAmount = max(0, round($grandTotal - $paidAmount, 2));
        $paymentStatus = $remainingAmount == 0 ? 'lunas' : 'belum_lunas';

        return [
            'order_type' => $orderType,
            'total_weight' => $totalWeight,
            'subtotal' => $subtotal,
            'multiplier' => $multiplier,
            'multiplier_name' => $multiplier->name,
            'multiplier_rate' => $multiplierRate,
            'speed_charge' => $speedCharge,
            'addon_total' => $addonTotal,
            'grand_total' => $grandTotal,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_status' => $paymentStatus,
            'items' => $calculatedItems,
            'addons' => $calculatedAddons,
        ];
    }
}
