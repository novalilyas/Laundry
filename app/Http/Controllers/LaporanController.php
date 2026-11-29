<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    /**
     * Display financial reports.
     */
    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfDay()->toDateString());
        $paymentStatus = $request->input('payment_status', 'all');
        $paymentMethod = $request->input('payment_method', 'all');

        $query = Transaction::with(['customer', 'user', 'items'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        $transactions = (clone $query)->latest()->paginate(20);

        // Aggregate statistics
        $allMatching = (clone $query)->get();
        $totalTransactions = $allMatching->count();
        $totalGross = $allMatching->sum('grand_total');
        $totalPaid = $allMatching->sum('paid_amount');
        $totalRemaining = $allMatching->sum('remaining_amount');
        $totalWeight = $allMatching->sum('total_weight');

        $totalCash = $allMatching->where('payment_method', 'tunai')->sum('paid_amount');
        $totalNonCash = $allMatching->where('payment_method', '!=', 'tunai')->sum('paid_amount');

        return view('owner.laporan.index', compact(
            'transactions',
            'startDate',
            'endDate',
            'paymentStatus',
            'paymentMethod',
            'totalTransactions',
            'totalGross',
            'totalPaid',
            'totalRemaining',
            'totalWeight',
            'totalCash',
            'totalNonCash'
        ));
    }

    /**
     * Export report data as CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfDay()->toDateString());
        $paymentStatus = $request->input('payment_status', 'all');
        $paymentMethod = $request->input('payment_method', 'all');

        $query = Transaction::with(['customer', 'user'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        $filename = 'Laporan-KleanGlass-' . $startDate . '-sd-' . $endDate . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return Response::stream(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            // Header row
            fputcsv($handle, [
                'No. Invoice',
                'Tanggal',
                'Nama Pelanggan',
                'No. Telepon',
                'Jenis Order',
                'Kecepatan',
                'Berat (Kg)',
                'Total Biaya (Rp)',
                'Sudah Dibayar (Rp)',
                'Sisa Tagihan (Rp)',
                'Metode Pembayaran',
                'Status Bayar',
                'Status Cucian',
                'Kasir',
            ]);

            foreach ($transactions as $t) {
                fputcsv($handle, [
                    $t->invoice_number,
                    $t->created_at->format('Y-m-d H:i'),
                    $t->customer->name ?? '-',
                    $t->customer->phone ?? '-',
                    ucfirst($t->order_type),
                    $t->multiplier_name,
                    $t->total_weight,
                    $t->grand_total,
                    $t->paid_amount,
                    $t->remaining_amount,
                    strtoupper($t->payment_method),
                    $t->payment_status_label,
                    $t->status_label,
                    $t->user->name ?? '-',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Printable report view.
     */
    public function cetak(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfDay()->toDateString());
        $paymentStatus = $request->input('payment_status', 'all');
        $paymentMethod = $request->input('payment_method', 'all');

        $query = Transaction::with(['customer', 'user'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        $transactions = $query->orderBy('created_at', 'asc')->get();

        $totalGross = $transactions->sum('grand_total');
        $totalPaid = $transactions->sum('paid_amount');
        $totalWeight = $transactions->sum('total_weight');

        return view('owner.laporan.cetak', compact(
            'transactions',
            'startDate',
            'endDate',
            'totalGross',
            'totalPaid',
            'totalWeight'
        ));
    }
}
