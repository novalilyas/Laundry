<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Display list of customers for Kasir.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');

        $query = Customer::withCount('transactions')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $customers = $query->paginate(15)->withQueryString();

        return view('kasir.pelanggan.index', compact('customers', 'search'));
    }

    /**
     * Store new customer.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            Customer::create($validated);

            return redirect()->route('kasir.pelanggan.index')
                ->with('success', 'Data pelanggan ' . $validated['name'] . ' berhasil ditambahkan.');
        } catch (\Throwable $e) {
            Log::error('Create Customer Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Gagal menambahkan pelanggan: ' . $e->getMessage());
        }
    }

    /**
     * Show customer details and transaction history.
     */
    public function show(Customer $customer): View
    {
        $customer->load(['transactions' => function ($q) {
            $q->latest();
        }]);

        return view('kasir.pelanggan.show', compact('customer'));
    }

    /**
     * Update customer.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $customer->update($validated);

            return redirect()->route('kasir.pelanggan.index')
                ->with('success', 'Data pelanggan ' . $customer->name . ' berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Update Customer Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Gagal memperbarui pelanggan: ' . $e->getMessage());
        }
    }

    /**
     * Destroy customer.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        try {
            if ($customer->transactions()->count() > 0) {
                return back()->with('error', 'Pelanggan tidak dapat dihapus karena memiliki riwayat transaksi.');
            }

            $name = $customer->name;
            $customer->delete();

            return redirect()->route('kasir.pelanggan.index')
                ->with('success', 'Data pelanggan ' . $name . ' berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Delete Customer Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus pelanggan: ' . $e->getMessage());
        }
    }
}
