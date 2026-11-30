<?php

namespace App\Http\Controllers;

use App\Events\TahapanDiperbarui;
use App\Models\LaundryStatusHistory;
use App\Models\Transaction;
use App\Support\RealtimeBroadcaster;
use App\Support\TransactionPayload;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PetugasController extends Controller
{
    /**
     * Display Petugas Production Workspace / Dashboard.
     */
    public function dashboard(): View
    {
        return view('petugas.dashboard', $this->buildDashboardData());
    }

    /**
     * JSON snapshot endpoint for Petugas 8s fallback polling.
     */
    public function ordersApi(): JsonResponse
    {
        $data = $this->buildDashboardData();
        $activeOrders = $data['prosesOrders']
            ->concat($data['antrianOrders'])
            ->map(static fn (Transaction $tx) => TransactionPayload::forRealtime($tx))
            ->values();

        $siapAmbilOrders = $data['siapAmbilOrders']
            ->map(static fn (Transaction $tx) => TransactionPayload::forRealtime($tx))
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'active_orders' => $activeOrders,
                'siap_ambil_orders' => $siapAmbilOrders,
                'stats' => $data['stats'],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDashboardData(): array
    {
        // 1. Orders in queue (Antrian)
        $antrianOrders = Transaction::with(['customer', 'items.service', 'multiplier'])
            ->where('laundry_status', Transaction::STATUS_ANTRIAN)
            ->orderBy('created_at', 'asc')
            ->get();

        // 2. Orders currently in progress (Proses)
        $prosesOrders = Transaction::with(['customer', 'items.service', 'multiplier'])
            ->where('laundry_status', Transaction::STATUS_PROSES)
            ->orderBy('created_at', 'asc')
            ->get();

        // 3. Orders ready for customer pickup (Siap Ambil)
        $siapAmbilOrders = Transaction::with(['customer', 'items.service', 'multiplier'])
            ->where('laundry_status', Transaction::STATUS_SIAP_AMBIL)
            ->latest('updated_at')
            ->limit(10)
            ->get();

        $stats = [
            'antrian' => $antrianOrders->count(),
            'proses' => $prosesOrders->count(),
            'siap_ambil' => Transaction::where('laundry_status', Transaction::STATUS_SIAP_AMBIL)->count(),
        ];

        return compact('antrianOrders', 'prosesOrders', 'siapAmbilOrders', 'stats');
    }

    /**
     * Non-linear task completion toggle for Petugas.
     */
    public function tugasToggle(Request $request, Transaction $transaction): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'tugas' => ['required', 'in:cuci,kering,setrika'],
            'action' => ['required', 'in:selesai,batal'],
        ]);

        $tugas = $validated['tugas'];
        $action = $validated['action'];
        $prevStatus = $transaction->laundry_status;

        try {
            DB::beginTransaction();

            $now = Carbon::now();
            $taskLabel = '';

            if ($tugas === 'cuci') {
                $transaction->cuci_selesai_at = ($action === 'selesai') ? $now : null;
                $taskLabel = 'Pencucian';
            } elseif ($tugas === 'kering') {
                $transaction->kering_selesai_at = ($action === 'selesai') ? $now : null;
                $taskLabel = 'Pengeringan';
            } elseif ($tugas === 'setrika') {
                $transaction->setrika_selesai_at = ($action === 'selesai') ? $now : null;
                $taskLabel = 'Penyetrikaan';
            }

            // Automatic status evaluation based on flexible tasks
            if ($transaction->isAllTasksDone()) {
                $transaction->laundry_status = Transaction::STATUS_SIAP_AMBIL;
            } else {
                // If any task is done or started, status is at least 'proses'
                if ($transaction->cuci_selesai_at || $transaction->kering_selesai_at || $transaction->setrika_selesai_at) {
                    $transaction->laundry_status = Transaction::STATUS_PROSES;
                } else {
                    $transaction->laundry_status = Transaction::STATUS_ANTRIAN;
                }
            }

            $transaction->save();

            // Log Status History if overall status changed or task completed
            LaundryStatusHistory::create([
                'transaction_id' => $transaction->id,
                'user_id' => Auth::id(),
                'previous_status' => $prevStatus,
                'new_status' => $transaction->laundry_status,
                'notes' => 'Petugas ' . Auth::user()->name . ' memperbarui tahap ' . $taskLabel . ' menjadi ' . ($action === 'selesai' ? 'Selesai' : 'Batal Selesai'),
            ]);

            DB::commit();

            RealtimeBroadcaster::dispatch(new TahapanDiperbarui($transaction));

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Tahap ' . $taskLabel . ' berhasil diperbarui.',
                    'data' => [
                        'laundry_status' => $transaction->laundry_status,
                        'status_label' => $transaction->status_label,
                        'is_all_done' => $transaction->isAllTasksDone(),
                        'cuci_done' => $transaction->isCuciDone(),
                        'kering_done' => $transaction->isKeringDone(),
                        'setrika_done' => $transaction->isSetrikaDone(),
                    ],
                ]);
            }

            return back()->with('success', 'Tahap ' . $taskLabel . ' untuk ' . $transaction->invoice_number . ' berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Petugas Tugas Error: ' . $e->getMessage(), [
                'transaction_id' => $transaction->id,
                'tugas' => $tugas,
                'action' => $action,
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal memperbarui tahap: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }
}
