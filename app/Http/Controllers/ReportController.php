<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $paymentStatus = $request->input('payment_status');
        $orderType = $request->input('order_type');

        // Query Payments for strictly actual received revenue
        $paymentsQuery = Payment::with(['transaction.customer', 'user'])
            ->whereDate('paid_at', '>=', $startDate)
            ->whereDate('paid_at', '<=', $endDate)
            ->when($orderType, function ($q, $orderType) {
                $q->whereHas('transaction', function ($sub) use ($orderType) {
                    $sub->where('order_type', $orderType);
                });
            });

        // Query Transactions within date range
        $transactionsQuery = Transaction::with(['customer', 'payments'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->when($paymentStatus, function ($q, $paymentStatus) {
                $q->where('payment_status', $paymentStatus);
            })
            ->when($orderType, function ($q, $orderType) {
                $q->where('order_type', $orderType);
            });

        // Key Metrics
        $totalOmzet = (clone $paymentsQuery)->sum('amount');
        $totalTransactions = (clone $transactionsQuery)->count();
        $totalInvoiced = (clone $transactionsQuery)->sum('grand_total');
        $totalPiutang = (clone $transactionsQuery)->where('payment_status', 'belum_lunas')->sum('remaining_amount');

        $dpPaymentsTotal = (clone $paymentsQuery)->where('payment_type', 'dp')->sum('amount');
        $fullPaymentsTotal = (clone $paymentsQuery)->whereIn('payment_type', ['lunas', 'pelunasan'])->sum('amount');

        // Daily Breakdown of Revenue
        $dailySummary = (clone $paymentsQuery)
            ->select(
                DB::raw('DATE(paid_at) as date'),
                DB::raw('COUNT(id) as payment_count'),
                DB::raw('SUM(amount) as total_amount')
            )
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        // Service Type Statistics
        $serviceStats = (clone $transactionsQuery)
            ->select('order_type', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(grand_total) as total_value'))
            ->groupBy('order_type')
            ->get();

        // Recent Payments List
        $payments = (clone $paymentsQuery)
            ->orderBy('paid_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', compact(
            'startDate',
            'endDate',
            'paymentStatus',
            'orderType',
            'totalOmzet',
            'totalTransactions',
            'totalInvoiced',
            'totalPiutang',
            'dpPaymentsTotal',
            'fullPaymentsTotal',
            'dailySummary',
            'serviceStats',
            'payments'
        ));
    }

    /**
     * Export Payments & Financial Records to CSV
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $orderType = $request->input('order_type');

        $payments = Payment::with(['transaction.customer', 'user'])
            ->whereDate('paid_at', '>=', $startDate)
            ->whereDate('paid_at', '<=', $endDate)
            ->when($orderType, function ($q, $orderType) {
                $q->whereHas('transaction', function ($sub) use ($orderType) {
                    $sub->where('order_type', $orderType);
                });
            })
            ->orderBy('paid_at', 'asc')
            ->get();

        $fileName = 'Laporan_Keuangan_Klean_Glass_' . $startDate . '_sd_' . $endDate . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($payments) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Excel readability
            fputs($handle, "\xEF\xBB\xBF");

            // Header row
            fputcsv($handle, [
                'No',
                'Kode Pembayaran',
                'Nomor Resi',
                'Tanggal Bayar',
                'Pelanggan',
                'WhatsApp',
                'Jenis Layanan',
                'Tipe Pembayaran',
                'Metode Pembayaran',
                'Nominal Diterima (Rp)',
                'Kasir',
                'Catatan',
            ]);

            $no = 1;
            $grandTotalReceived = 0;

            foreach ($payments as $pay) {
                $trx = $pay->transaction;
                $customer = $trx ? $trx->customer : null;
                $grandTotalReceived += (float) $pay->amount;

                fputcsv($handle, [
                    $no++,
                    $pay->payment_code,
                    $trx ? $trx->invoice_number : '-',
                    $pay->paid_at->format('Y-m-d H:i:s'),
                    $customer ? $customer->name : '-',
                    $customer ? "'" . $customer->phone : '-',
                    $trx ? ucfirst($trx->order_type) : '-',
                    strtoupper($pay->payment_type),
                    strtoupper($pay->payment_method),
                    number_format($pay->amount, 0, ',', '.'),
                    $pay->user ? $pay->user->name : '-',
                    $pay->notes ?? '-',
                ]);
            }

            // Summary row
            fputcsv($handle, [
                '', '', '', '', '', '', '', '',
                'TOTAL OMZET DITERIMA',
                number_format($grandTotalReceived, 0, ',', '.'),
                '', '',
            ]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
