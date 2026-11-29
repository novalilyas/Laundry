@extends('layouts.app')

@section('title', 'Layanan & Tarif — Klean Glass Laundry')
@section('page_title', 'Manajemen Layanan & Tarif')
@section('page_description', 'Kelola harga cuci kiloan, tarif item satuan, pengali kecepatan layanan, dan add-on parfum/higienis')

@section('content')
<div class="space-y-8">
    <!-- Notice about price snapshot integrity -->
    <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl flex items-start space-x-3 text-blue-900 text-xs">
        <i data-lucide="shield-check" class="w-5 h-5 text-blue-600 shrink-0 mt-0.5"></i>
        <div>
            <span class="font-bold">Integritas Histori Transaksi Terjamin:</span> Setiap perubahan tarif atau harga dasar di halaman ini hanya akan berlaku untuk transaksi baru. Transaksi lama tetap mempertahankan harga saat transaksi tersebut dibuat (price snapshot).
        </div>
    </div>

    <!-- Section 1: Services by Category (Kiloan & Satuan) -->
    @foreach($categories as $category)
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">{{ $category->name }}</h3>
                <p class="text-xs text-slate-500">{{ $category->description }}</p>
            </div>

            <!-- Trigger Add Service Modal / Inline Form -->
            <button type="button" onclick="openAddServiceModal({{ $category->id }}, '{{ $category->code }}')" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs flex items-center transition shadow-sm">
                <i data-lucide="plus" class="w-4 h-4 mr-1"></i>
                Tambah {{ $category->code === 'kiloan' ? 'Paket Kiloan' : 'Barang Satuan' }}
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">Nama Layanan / Barang</th>
                        <th class="py-3 px-4">Satuan</th>
                        <th class="py-3 px-4">Tarif Dasar (Rp)</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($category->services as $svc)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 font-bold text-slate-900">
                            {{ $svc->name }}
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-700">
                            {{ $svc->unit }}
                        </td>
                        <td class="py-3 px-4 font-mono font-bold text-slate-900">
                            Rp {{ number_format($svc->base_price, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 text-center">
                            @if($svc->is_active)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Aktif
                            </span>
                            @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                Nonaktif
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
                            <button type="button" onclick="openEditServiceModal({{ $svc->id }}, {{ $category->id }}, '{{ addslashes($svc->name) }}', '{{ $svc->unit }}', {{ $svc->base_price }}, {{ $svc->is_active ? 1 : 0 }})"
                                class="inline-flex items-center px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition">
                                Edit
                            </button>
                            <form action="{{ route('services.destroy', $svc->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus / nonaktifkan layanan {{ $svc->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-medium transition">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-slate-400">Belum ada layanan dalam kategori ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endforeach

    <!-- Section 2: Speed Multipliers & Add-ons (2 Cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Speed Multipliers -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Kecepatan Layanan & Multiplier</h3>
                <p class="text-xs text-slate-500">Reguler 1.0x, Ekspres 1.5x, Kilat 2.0x</p>
            </div>

            <div class="space-y-3">
                @foreach($multipliers as $m)
                <form action="{{ route('services.multipliers.update', $m->id) }}" method="POST" class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between">
                        <input type="text" name="name" value="{{ $m->name }}" class="text-xs font-bold text-slate-900 bg-white border border-slate-200 rounded px-2 py-1 w-44">
                        <label class="flex items-center text-[11px] text-slate-600 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $m->is_active ? 'checked' : '' }} class="w-3.5 h-3.5 text-blue-600 rounded mr-1">
                            Aktif
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-[11px] text-slate-500 block mb-0.5">Pengali Tarif:</span>
                            <div class="relative">
                                <input type="number" step="0.05" min="1" name="multiplier" value="{{ (float) $m->multiplier }}" class="w-full bg-white border border-slate-200 rounded px-2 py-1 font-bold text-slate-900">
                                <span class="absolute inset-y-0 right-0 pr-2 flex items-center text-xs text-slate-400">x</span>
                            </div>
                        </div>
                        <div>
                            <span class="text-[11px] text-slate-500 block mb-0.5">Estimasi Jam:</span>
                            <div class="relative">
                                <input type="number" min="1" name="estimated_hours" value="{{ $m->estimated_hours }}" class="w-full bg-white border border-slate-200 rounded px-2 py-1 font-bold text-slate-900">
                                <span class="absolute inset-y-0 right-0 pr-2 flex items-center text-xs text-slate-400">jam</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-1">
                        <button type="submit" class="px-3 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs transition">
                            Simpan Multiplier
                        </button>
                    </div>
                </form>
                @endforeach
            </div>
        </div>

        <!-- Add-ons Selection -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Layanan Tambahan (Add-on)</h3>
                    <p class="text-xs text-slate-500">Parfum Premium, Anti-Bakteri & Higienis</p>
                </div>
                <button type="button" onclick="openAddAddonModal()" class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs flex items-center transition">
                    + Add-on
                </button>
            </div>

            <div class="space-y-3">
                @foreach($addons as $ad)
                <form action="{{ route('services.addons.update', $ad->id) }}" method="POST" class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between">
                        <input type="text" name="name" value="{{ $ad->name }}" class="text-xs font-bold text-slate-900 bg-white border border-slate-200 rounded px-2 py-1 w-44">
                        <label class="flex items-center text-[11px] text-slate-600 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ $ad->is_active ? 'checked' : '' }} class="w-3.5 h-3.5 text-blue-600 rounded mr-1">
                            Aktif
                        </label>
                    </div>

                    <div class="flex items-center justify-between gap-3 text-xs">
                        <div class="flex-1">
                            <span class="text-[11px] text-slate-500 block mb-0.5">Biaya Add-on (Rp):</span>
                            <input type="number" step="1000" min="0" name="price" value="{{ (int) $ad->price }}" class="w-full bg-white border border-slate-200 rounded px-2 py-1 font-bold text-slate-900 font-mono">
                        </div>
                        <button type="submit" class="px-3 py-1.5 rounded bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs transition self-end">
                            Simpan
                        </button>
                    </div>
                </form>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Modal Add / Edit Service -->
<div id="service-modal" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl border border-slate-200">
        <h3 id="service-modal-title" class="text-sm font-bold text-slate-900 mb-4">Tambah Layanan</h3>
        <form id="service-modal-form" method="POST" action="{{ route('services.store') }}" class="space-y-3">
            @csrf
            <div id="service-modal-method"></div>
            <input type="hidden" id="modal-category-id" name="category_id" value="">

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Layanan / Barang</label>
                <input type="text" id="modal-service-name" name="name" required class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Satuan</label>
                    <select id="modal-service-unit" name="unit" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500">
                        <option value="kg">kg (Kilogram)</option>
                        <option value="pcs">pcs (Potong / Lembar)</option>
                        <option value="pasang">pasang (Sepatu / Kaos Kaki)</option>
                        <option value="set">set (Sprei / Gordyn)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tarif Dasar (Rp)</label>
                    <input type="number" id="modal-service-price" name="base_price" min="0" step="500" required class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs font-mono font-bold focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div id="modal-service-active-group" class="pt-1">
                <label class="flex items-center text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" id="modal-service-active" name="is_active" value="1" checked class="w-4 h-4 text-blue-600 rounded mr-2">
                    Layanan Aktif (Bisa dipilih kasir di POS)
                </label>
            </div>

            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeServiceModal()" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-xs font-semibold text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Add Addon -->
<div id="addon-modal" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-sm w-full p-6 shadow-xl border border-slate-200">
        <h3 class="text-sm font-bold text-slate-900 mb-4">Tambah Add-on Baru</h3>
        <form method="POST" action="{{ route('services.addons.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Add-on</label>
                <input type="text" name="name" required placeholder="cth: Pewangi Lavender" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Harga (Rp)</label>
                <input type="number" name="price" min="0" step="1000" required placeholder="5000" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs font-mono font-bold focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeAddonModal()" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-xs font-semibold text-white">Simpan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openAddServiceModal(catId, catCode) {
        document.getElementById('service-modal-title').textContent = 'Tambah Layanan Baru';
        document.getElementById('service-modal-form').action = "{{ route('services.store') }}";
        document.getElementById('service-modal-method').innerHTML = '';
        document.getElementById('modal-category-id').value = catId;
        document.getElementById('modal-service-name').value = '';
        document.getElementById('modal-service-price').value = '';
        document.getElementById('modal-service-unit').value = (catCode === 'kiloan' ? 'kg' : 'pcs');
        document.getElementById('modal-service-active').checked = true;
        document.getElementById('service-modal').classList.remove('hidden');
    }

    function openEditServiceModal(id, catId, name, unit, price, isActive) {
        document.getElementById('service-modal-title').textContent = 'Edit Layanan & Tarif';
        document.getElementById('service-modal-form').action = "/services/" + id;
        document.getElementById('service-modal-method').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modal-category-id').value = catId;
        document.getElementById('modal-service-name').value = name;
        document.getElementById('modal-service-price').value = price;
        document.getElementById('modal-service-unit').value = unit;
        document.getElementById('modal-service-active').checked = isActive === 1;
        document.getElementById('service-modal').classList.remove('hidden');
    }

    function closeServiceModal() {
        document.getElementById('service-modal').classList.add('hidden');
    }

    function openAddAddonModal() {
        document.getElementById('addon-modal').classList.remove('hidden');
    }

    function closeAddonModal() {
        document.getElementById('addon-modal').classList.add('hidden');
    }
</script>
@endpush
@endsection
