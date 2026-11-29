<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $categories = ServiceCategory::with(['services' => function ($query) {
            $query->orderBy('name');
        }])->get();

        $multipliers = ServiceMultiplier::orderBy('multiplier')->get();
        $addons = Addon::orderBy('name')->get();

        return view('services.index', compact('categories', 'multipliers', 'addons'));
    }

    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:20'],
            'base_price' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Service::create($validated);

        return back()->with('success', 'Layanan / item berhasil ditambahkan.');
    }

    public function updateService(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:20'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable'],
        ]);

        $validated['is_active'] = $request->has('is_active');

        $service->update($validated);

        return back()->with('success', 'Tarif layanan berhasil diperbarui. Transaksi lama tetap menggunakan tarif saat transaksi dibuat.');
    }

    public function destroyService(Service $service): RedirectResponse
    {
        if ($service->transactionItems()->count() > 0) {
            // Soft-deactivate instead of hard delete to preserve historical integrity
            $service->update(['is_active' => false]);
            return back()->with('success', 'Layanan dinonaktifkan karena telah memiliki riwayat transaksi.');
        }

        $service->delete();

        return back()->with('success', 'Layanan berhasil dihapus.');
    }

    public function updateMultiplier(Request $request, ServiceMultiplier $multiplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'multiplier' => ['required', 'numeric', 'min:1'],
            'estimated_hours' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable'],
        ]);

        $validated['is_active'] = $request->has('is_active');

        $multiplier->update($validated);

        return back()->with('success', 'Kecepatan layanan & pengali tarif berhasil diperbarui.');
    }

    public function storeAddon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        Addon::create($validated);

        return back()->with('success', 'Add-on berhasil ditambahkan.');
    }

    public function updateAddon(Request $request, Addon $addon): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable'],
        ]);

        $validated['is_active'] = $request->has('is_active');

        $addon->update($validated);

        return back()->with('success', 'Add-on berhasil diperbarui.');
    }

    public function destroyAddon(Addon $addon): RedirectResponse
    {
        if ($addon->transactionAddons()->count() > 0) {
            $addon->update(['is_active' => false]);
            return back()->with('success', 'Add-on dinonaktifkan karena memiliki riwayat transaksi.');
        }

        $addon->delete();

        return back()->with('success', 'Add-on berhasil dihapus.');
    }
}
