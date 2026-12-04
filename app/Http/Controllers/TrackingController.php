<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TrackingController extends Controller
{
    /**
     * Public laundry tracking page.
     */
    public function index(Request $request): View
    {
        $search = trim($request->input('q', $request->input('invoice', '')));
        $transaction = null;
        $searched = false;

        if (! empty($search)) {
            $searched = true;
            $transaction = Transaction::with(['customer', 'items.service', 'multiplier', 'addons.addon', 'statusHistories'])
                ->where('invoice_number', $search)
                ->orWhereHas('customer', function ($q) use ($search) {
                    $q->where('phone', $search);
                })
                ->latest()
                ->first();
        }

        $canViewFullDetails = false;
        $customerDisplayName = '-';

        if ($transaction) {
            if (Auth::check()) {
                $user = Auth::user();
                if (in_array($user->role, ['owner', 'kasir', 'petugas'], true)) {
                    $canViewFullDetails = true;
                } elseif (
                    $user->role === 'pelanggan'
                    && $transaction->customer?->user_id !== null
                    && (int) $transaction->customer->user_id === (int) $user->id
                ) {
                    $canViewFullDetails = true;
                }
            }

            $customerDisplayName = $canViewFullDetails
                ? ($transaction->customer->name ?? '-')
                : $this->maskCustomerName($transaction->customer?->name);
        }

        $viewName = 'tracking.index';
        if (Auth::check()) {
            $viewName = Auth::user()->role === User::ROLE_PELANGGAN
                ? 'tracking.pelanggan'
                : 'tracking.karyawan';
        }

        return view($viewName, compact(
            'transaction',
            'search',
            'searched',
            'canViewFullDetails',
            'customerDisplayName'
        ));
    }

    /**
     * Mask customer name for unauthenticated / non-owner tracking viewers.
     */
    private function maskCustomerName(?string $name): string
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return '-';
        }

        $parts = preg_split('/\s+/u', $trimmed) ?: [];
        $masked = array_map(static function (string $part): string {
            return mb_substr($part, 0, 1, 'UTF-8').'***';
        }, $parts);

        return implode(' ', $masked);
    }

    /**
     * Public digital receipt / nota (scanned from QR Code).
     */
    public function notaPublic(string $invoiceNumber): View
    {
        $transaction = Transaction::with(['customer', 'items', 'addons', 'multiplier', 'payments'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        return view('tracking.nota_public', compact('transaction'));
    }
}
