@extends('layouts.app')

@section('title', 'Master Data Layanan & Paket')

@section('content')
<div class="space-y-6">
    <!-- Action Bar & Add Service Modal Trigger -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-white tracking-tight">Katalog Layanan & Konfigurasi Tahapan</h2>
            <p class="text-xs text-slate-400 mt-0.5">Atur tarif, satuan, dan tahapan produksi (Cuci, Kering, Setrika) untuk setiap paket</p>
        </div>
        <button onclick="openModal('add-service-modal')" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs transition shadow-lg shadow-blue-600/30">
            <i data-lucide="plus-circle" class="w-4 h-4 mr-2"></i>
            Tambah Layanan Baru
        </button>
    </div>

    <!-- Services Table -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3">Nama Layanan</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3">Tarif Dasar</th>
                        <th class="py-3 px-3 text-center">Tahap Cuci</th>
                        <th class="py-3 px-3 text-center">Tahap Kering</th>
                        <th class="py-3 px-3 text-center">Tahap Setrika</th>
                        <th class="py-3 px-3 text-center">Status</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($services as $svc)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-bold text-white">{{ $svc->name }}</td>
                            <td class="py-3 px-3 text-slate-300">{{ $svc->category->name ?? '-' }}</td>
                            <td class="py-3 px-3 font-semibold text-emerald-400">
                                Rp {{ number_format($svc->base_price, 0, ',', '.') }} <span class="text-slate-400 font-normal">/ {{ $svc->unit }}</span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($svc->butuh_cuci)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">Ya</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-500">Tidak</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($svc->butuh_kering)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">Ya</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-500">Tidak</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($svc->butuh_setrika)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">Ya</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-800 text-slate-500">Tidak</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($svc->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-500/20 text-rose-300 border border-rose-500/30">Non-Aktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="inline-flex items-center space-x-2">
                                    <button onclick="editService({{ json_encode($svc) }})" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 transition" title="Edit Layanan">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <form action="{{ route('owner.layanan.destroy', $svc->id) }}" method="POST" onsubmit="return confirm('Hapus layanan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg bg-slate-800 hover:bg-rose-950/60 text-rose-400 border border-slate-700 hover:border-rose-800/40 transition" title="Hapus Layanan">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-500">Belum ada layanan tersedia</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $services->links() }}
        </div>
    </div>

    <!-- Multipliers & Addons Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Kecepatan Layanan -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
            <h3 class="text-sm font-bold text-white mb-1">Opsi Kecepatan Pengerjaan</h3>
            <p class="text-xs text-slate-400 mb-4">Pengali tarif (multiplier) dan estimasi jam pengerjaan</p>

            <div class="space-y-3">
                @foreach($multipliers as $m)
                    <div class="p-3.5 rounded-xl bg-slate-800/70 border border-slate-700/70 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-white">{{ $m->name }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Estimasi: {{ $m->estimated_hours }} Jam • Pengali: <strong class="text-blue-400">{{ $m->multiplier }}x</strong></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $m->is_active ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-400' }}">
                            {{ $m->is_active ? 'Aktif' : 'Non-Aktif' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Addons -->
        <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
            <div class="flex items-center justify-between mb-1">
                <h3 class="text-sm font-bold text-white">Add-on & Tambahan Khusus</h3>
                <button onclick="openModal('add-addon-modal')" class="text-xs text-blue-400 hover:text-blue-300 font-semibold">+ Tambah Add-on</button>
            </div>
            <p class="text-xs text-slate-400 mb-4">Parfum premium, anti bakteri, atau packing khusus</p>

            <div class="space-y-3">
                @foreach($addons as $ad)
                    <div class="p-3.5 rounded-xl bg-slate-800/70 border border-slate-700/70 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-white">{{ $ad->name }}</div>
                            <div class="text-[11px] text-emerald-400 mt-0.5">+ Rp {{ number_format($ad->price, 0, ',', '.') }}</div>
                        </div>
                        <form action="{{ route('owner.layanan.addon.destroy', $ad->id) }}" method="POST" onsubmit="return confirm('Hapus addon ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-slate-500 hover:text-rose-400 p-1">
                                <i data-lucide="trash" class="w-3.5 h-3.5"></i>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Layanan -->
<div id="add-service-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 rounded-3xl w-full max-w-lg p-6 shadow-2xl relative">
        <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
            <h3 class="text-base font-bold text-white">Tambah Layanan Laundry</h3>
            <button onclick="closeModal('add-service-modal')" class="text-slate-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('owner.layanan.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Kategori</label>
                <select name="category_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Layanan</label>
                <input type="text" name="name" required placeholder="Contoh: Cuci Komplit Wangi" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Tarif Dasar (Rp)</label>
                    <input type="number" name="base_price" required min="0" placeholder="8000" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Satuan</label>
                    <select name="unit" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                        <option value="kg">kg (Kilogram)</option>
                        <option value="pcs">pcs (Satuan)</option>
                        <option value="pasang">pasang (Sepatu)</option>
                        <option value="meter">meter</option>
                    </select>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-800/80 border border-slate-700">
                <div class="text-xs font-bold text-white mb-2">Tahapan Kerja Produksi yang Dibutuhkan:</div>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                        <input type="checkbox" name="butuh_cuci" value="1" checked class="rounded bg-slate-700 border-slate-600 text-blue-600">
                        <span>Butuh Cuci</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                        <input type="checkbox" name="butuh_kering" value="1" checked class="rounded bg-slate-700 border-slate-600 text-amber-600">
                        <span>Butuh Kering</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                        <input type="checkbox" name="butuh_setrika" value="1" checked class="rounded bg-slate-700 border-slate-600 text-purple-600">
                        <span>Butuh Setrika</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('add-service-modal')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold hover:bg-slate-700">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-500 shadow-lg shadow-blue-600/30">Simpan Layanan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Layanan -->
<div id="edit-service-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 rounded-3xl w-full max-w-lg p-6 shadow-2xl relative">
        <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
            <h3 class="text-base font-bold text-white">Edit Layanan Laundry</h3>
            <button onclick="closeModal('edit-service-modal')" class="text-slate-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="edit-service-form" action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Kategori</label>
                <select id="edit_category_id" name="category_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Layanan</label>
                <input type="text" id="edit_name" name="name" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Tarif Dasar (Rp)</label>
                    <input type="number" id="edit_base_price" name="base_price" required min="0" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Satuan</label>
                    <select id="edit_unit" name="unit" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                        <option value="kg">kg (Kilogram)</option>
                        <option value="pcs">pcs (Satuan)</option>
                        <option value="pasang">pasang (Sepatu)</option>
                        <option value="meter">meter</option>
                    </select>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-800/80 border border-slate-700">
                <div class="text-xs font-bold text-white mb-2">Tahapan Kerja Produksi:</div>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                        <input type="checkbox" id="edit_butuh_cuci" name="butuh_cuci" value="1" class="rounded bg-slate-700 border-slate-600 text-blue-600">
                        <span>Butuh Cuci</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                        <input type="checkbox" id="edit_butuh_kering" name="butuh_kering" value="1" class="rounded bg-slate-700 border-slate-600 text-amber-600">
                        <span>Butuh Kering</span>
                    </label>
                    <label class="flex items-center space-x-2 text-slate-300 cursor-pointer">
                        <input type="checkbox" id="edit_butuh_setrika" name="butuh_setrika" value="1" class="rounded bg-slate-700 border-slate-600 text-purple-600">
                        <span>Butuh Setrika</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="flex items-center space-x-2 text-xs text-slate-300 cursor-pointer">
                    <input type="checkbox" id="edit_is_active" name="is_active" value="1" class="rounded bg-slate-700 border-slate-600 text-emerald-600">
                    <span>Layanan Aktif (Tampil di POS Kasir)</span>
                </label>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('edit-service-modal')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold hover:bg-slate-700">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-500 shadow-lg shadow-blue-600/30">Perbarui Layanan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Addon -->
<div id="add-addon-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 rounded-3xl w-full max-w-sm p-6 shadow-2xl relative">
        <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
            <h3 class="text-base font-bold text-white">Tambah Add-on Baru</h3>
            <button onclick="closeModal('add-addon-modal')" class="text-slate-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('owner.layanan.addon.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Add-on</label>
                <input type="text" name="name" required placeholder="Contoh: Anti Bau Apek" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Harga Tambahan (Rp)</label>
                <input type="number" name="price" required min="0" placeholder="3000" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('add-addon-modal')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.remove('hidden');
            el.classList.add('flex');
            if (window.createLucideIcons) window.createLucideIcons();
        }
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('hidden');
            el.classList.remove('flex');
        }
    }

    function editService(svc) {
        document.getElementById('edit-service-form').action = '/owner/layanan/' + svc.id;
        document.getElementById('edit_category_id').value = svc.category_id;
        document.getElementById('edit_name').value = svc.name;
        document.getElementById('edit_base_price').value = Math.round(svc.base_price);
        document.getElementById('edit_unit').value = svc.unit;
        document.getElementById('edit_butuh_cuci').checked = Boolean(svc.butuh_cuci);
        document.getElementById('edit_butuh_kering').checked = Boolean(svc.butuh_kering);
        document.getElementById('edit_butuh_setrika').checked = Boolean(svc.butuh_setrika);
        document.getElementById('edit_is_active').checked = Boolean(svc.is_active);

        openModal('edit-service-modal');
    }
</script>
@endsection
