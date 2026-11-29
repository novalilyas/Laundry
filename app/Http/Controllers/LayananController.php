<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceMultiplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class LayananController extends Controller
{
    /**
     * Display service catalog management.
     */
    public function index(): View
    {
        $categories = ServiceCategory::with('services')->get();
        $services = Service::with('category')->latest()->paginate(15);
        $multipliers = ServiceMultiplier::all();
        $addons = Addon::all();

        return view('owner.layanan.index', compact('categories', 'services', 'multipliers', 'addons'));
    }

    /**
     * Store a newly created service.
     */
    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:20'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'butuh_cuci' => ['nullable', 'boolean'],
            'butuh_kering' => ['nullable', 'boolean'],
            'butuh_setrika' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            Service::create([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'base_price' => $validated['base_price'],
                'butuh_cuci' => $request->boolean('butuh_cuci', true),
                'butuh_kering' => $request->boolean('butuh_kering', true),
                'butuh_setrika' => $request->boolean('butuh_setrika', true),
                'is_active' => $request->boolean('is_active', true),
            ]);

            return redirect()->route('owner.layanan.index')
                ->with('success', 'Layanan laundry baru berhasil ditambahkan.');
        } catch (\Throwable $e) {
            Log::error('Create Service Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Gagal menambahkan layanan: ' . $e->getMessage());
        }
    }

    /**
     * Update service.
     */
    public function updateService(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:20'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'butuh_cuci' => ['nullable', 'boolean'],
            'butuh_kering' => ['nullable', 'boolean'],
            'butuh_setrika' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $service->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'unit' => $validated['unit'],
                'base_price' => $validated['base_price'],
                'butuh_cuci' => $request->boolean('butuh_cuci'),
                'butuh_kering' => $request->boolean('butuh_kering'),
                'butuh_setrika' => $request->boolean('butuh_setrika'),
                'is_active' => $request->boolean('is_active', true),
            ]);

            return redirect()->route('owner.layanan.index')
                ->with('success', 'Layanan ' . $service->name . ' berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Update Service Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Gagal memperbarui layanan: ' . $e->getMessage());
        }
    }

    /**
     * Delete service.
     */
    public function destroyService(Service $service): RedirectResponse
    {
        try {
            $name = $service->name;
            $service->delete();

            return redirect()->route('owner.layanan.index')
                ->with('success', 'Layanan ' . $name . ' berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Delete Service Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus layanan: ' . $e->getMessage());
        }
    }

    /**
     * Update speed multiplier.
     */
    public function updateMultiplier(Request $request, ServiceMultiplier $multiplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'multiplier' => ['required', 'numeric', 'min:1', 'max:10'],
            'estimated_hours' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $multiplier->update([
                'name' => $validated['name'],
                'multiplier' => $validated['multiplier'],
                'estimated_hours' => $validated['estimated_hours'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            return redirect()->route('owner.layanan.index')
                ->with('success', 'Opsi kecepatan ' . $multiplier->name . ' berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Update Multiplier Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui kecepatan: ' . $e->getMessage());
        }
    }

    /**
     * Store addon.
     */
    public function storeAddon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            Addon::create([
                'name' => $validated['name'],
                'price' => $validated['price'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            return redirect()->route('owner.layanan.index')
                ->with('success', 'Add-on berhasil ditambahkan.');
        } catch (\Throwable $e) {
            Log::error('Create Addon Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal membuat add-on: ' . $e->getMessage());
        }
    }

    /**
     * Update addon.
     */
    public function updateAddon(Request $request, Addon $addon): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        try {
            $addon->update([
                'name' => $validated['name'],
                'price' => $validated['price'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            return redirect()->route('owner.layanan.index')
                ->with('success', 'Add-on ' . $addon->name . ' berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Update Addon Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui add-on: ' . $e->getMessage());
        }
    }

    /**
     * Destroy addon.
     */
    public function destroyAddon(Addon $addon): RedirectResponse
    {
        try {
            $name = $addon->name;
            $addon->delete();

            return redirect()->route('owner.layanan.index')
                ->with('success', 'Add-on ' . $name . ' berhasil dihapus.');
        } catch (\Throwable $e) {
            Log::error('Delete Addon Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus add-on: ' . $e->getMessage());
        }
    }
}
