<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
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

        if (!empty($search)) {
            $searched = true;
            $transaction = Transaction::with(['customer', 'items.service', 'multiplier', 'addons.addon', 'statusHistories'])
                ->where('invoice_number', $search)
                ->orWhereHas('customer', function ($q) use ($search) {
                    $q->where('phone', $search);
                })
                ->latest()
                ->first();
        }

        return view('tracking.index', compact('transaction', 'search', 'searched'));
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
