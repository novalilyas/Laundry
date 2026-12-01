<?php

namespace App\Http\Controllers;

use App\Events\PembayaranDiperbarui;
use App\Models\Payment;
use App\Models\Transaction;
use App\Support\RealtimeBroadcaster;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    /**
     * Show online payment bill and upload proof form.
     */
    public function showPembayaran(string $invoiceNumber): View|RedirectResponse
    {
        $user = Auth::user();
        $customer = $user->customer;

        $transaction = Transaction::with(['items', 'addons', 'multiplier', 'payments'])
            ->where('invoice_number', $invoiceNumber)
            ->where('customer_id', $customer ? $customer->id : 0)
            ->firstOrFail();

        if ($transaction->payment_status === Transaction::PAYMENT_LUNAS) {
            return redirect()->route('pelanggan.dashboard')
                ->with('info', 'Tagihan untuk invoice ' . $invoiceNumber . ' sudah lunas.');
        }

        $isSandbox = ! config('payment.midtrans.is_production');
        $supportedBanks = [
            'bca' => 'BCA Virtual Account',
            'bni' => 'BNI Virtual Account',
            'bri' => 'BRI Virtual Account',
            'permata' => 'Permata Virtual Account',
            'cimb' => 'CIMB Niaga Virtual Account',
        ];

        return view('pelanggan.pembayaran', compact('transaction', 'isSandbox', 'supportedBanks'));
    }

    /**
     * Handle payment proof upload (preserved manual fallback flow).
     */
    public function prosesPembayaran(Request $request, string $invoiceNumber): RedirectResponse
    {
        $user = Auth::user();
        $customer = $user->customer;

        $transaction = Transaction::where('invoice_number', $invoiceNumber)
            ->where('customer_id', $customer ? $customer->id : 0)
            ->firstOrFail();

        if ($transaction->payment_status === Transaction::PAYMENT_LUNAS) {
            return redirect()->route('pelanggan.dashboard')
                ->with('info', 'Tagihan untuk invoice ' . $invoiceNumber . ' sudah lunas.');
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:transfer,qris,ewallet'],
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_method.required' => 'Silakan pilih metode pembayaran yang digunakan.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
            'bukti_bayar.required' => 'Silakan pilih file bukti pembayaran terlebih dahulu.',
            'bukti_bayar.image' => 'File bukti pembayaran harus berupa gambar.',
            'bukti_bayar.mimes' => 'Format gambar bukti pembayaran harus JPG, JPEG, PNG, atau WEBP.',
            'bukti_bayar.max' => 'Ukuran file bukti pembayaran maksimal 2 MB.',
        ]);

        try {
            DB::beginTransaction();

            // Store uploaded file to storage/app/public/bukti_bayar
            $path = $request->file('bukti_bayar')->store('bukti_bayar', 'public');

            // Update transaction
            $transaction->update([
                'payment_status' => Transaction::PAYMENT_MENUNGGU_VERIFIKASI,
                'payment_method' => $validated['payment_method'],
                'bukti_bayar' => $path,
            ]);

            // Create Pending Payment Record
            $amountToPay = $transaction->remaining_amount > 0 ? $transaction->remaining_amount : $transaction->grand_total;

            Payment::create([
                'transaction_id' => $transaction->id,
                'user_id' => $user->id,
                'payment_code' => 'PAY-WEB-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                'amount' => $amountToPay,
                'payment_type' => 'lunas',
                'payment_method' => $validated['payment_method'],
                'status' => Payment::STATUS_PENDING,
                'bukti_bayar' => $path,
                'notes' => $validated['notes'] ?? 'Unggahan bukti pembayaran dari portal pelanggan web',
                'paid_at' => Carbon::now(),
            ]);

            DB::commit();

            RealtimeBroadcaster::dispatch(new PembayaranDiperbarui($transaction));

            return redirect()->route('pelanggan.dashboard')
                ->with('success', 'Bukti pembayaran untuk ' . $transaction->invoice_number . ' berhasil diunggah! Kasir kami akan segera memverifikasi transaksi Anda.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Upload Bukti Bayar Error: ' . $e->getMessage(), [
                'invoice' => $invoiceNumber,
                'user_id' => $user->id,
            ]);

            return back()->withInput()->with('error', 'Gagal mengunggah bukti pembayaran: ' . $e->getMessage());
        }
    }
}
