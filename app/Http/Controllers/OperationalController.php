<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\OrderService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OperationalController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function kanban(): View
    {
        $statuses = [
            Transaction::STATUS_MASUK => 'Barang Masuk',
            Transaction::STATUS_DICUCI => 'Dicuci',
            Transaction::STATUS_DIJEMUR => 'Dijemur',
            Transaction::STATUS_DISETRIKA => 'Disetrika',
            Transaction::STATUS_SIAP_AMBIL => 'Siap Ambil',
            Transaction::STATUS_DIAMBIL => 'Diambil',
        ];

        // Fetch active transactions for board (limiting completed 'diambil' to last 15 for cleanliness)
        $boardTransactions = Transaction::with(['customer', 'items'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->groupBy('laundry_status');

        return view('operational.kanban', compact('statuses', 'boardTransactions'));
    }

    public function updateStatus(Request $request, Transaction $transaction): RedirectResponse
    {
        $request->validate([
            'new_status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->orderService->updateStatus(
                $transaction,
                $request->input('new_status'),
                Auth::id(),
                $request->input('notes')
            );

            return back()->with('success', "Status laundry pesanan {$transaction->invoice_number} berhasil diperbarui.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
