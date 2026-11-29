<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceMultiplier;
use App\Models\Transaction;
use App\Services\OrderService;
use App\Services\PricingService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PosController extends Controller
{
    protected OrderService $orderService;
    protected PricingService $pricingService;

    public function __construct(OrderService $orderService, PricingService $pricingService)
    {
        $this->orderService = $orderService;
        $this->pricingService = $pricingService;
    }

    public function index(): View
    {
        $customers = Customer::orderBy('name')->get();
        $kiloanServices = Service::where('unit', 'kg')->where('is_active', true)->get();
        $satuanServices = Service::where('unit', '!=', 'kg')->where('is_active', true)->get();
        $multipliers = ServiceMultiplier::where('is_active', true)->orderBy('multiplier')->get();
        $addons = Addon::where('is_active', true)->orderBy('name')->get();

        return view('pos.index', compact(
            'customers',
            'kiloanServices',
            'satuanServices',
            'multipliers',
            'addons'
        ));
    }

    /**
     * AJAX endpoint to compute pricing on server
     */
    public function calculate(Request $request): JsonResponse
    {
        try {
            $data = $request->all();
            $result = $this->pricingService->calculate($data);

            return response()->json([
                'status' => 'success',
                'data' => $result,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Store new transaction
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'order_type' => ['required', 'in:kiloan,satuan,campuran'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:150'],
            'customer_phone' => ['required_without:customer_id', 'nullable', 'string', 'max:30'],
            'service_multiplier_id' => ['required', 'exists:service_multipliers,id'],
            'payment_type' => ['required', 'in:lunas,dp'],
            'paid_amount' => ['required_if:payment_type,dp', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,qris,transfer'],
        ]);

        try {
            $transaction = $this->orderService->createOrder($request->all(), Auth::id());

            return redirect()->route('transactions.show', $transaction->id)
                ->with('success', 'Transaksi ' . $transaction->invoice_number . ' berhasil disimpan!');
        } catch (Exception $e) {
            return back()->withInput()->with('error', 'Gagal memproses transaksi: ' . $e->getMessage());
        }
    }
}
