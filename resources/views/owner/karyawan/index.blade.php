@extends('layouts.app')

@section('title', 'Manajemen Karyawan (Kasir & Petugas)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-white tracking-tight">Akun Staf Operasional</h2>
            <p class="text-xs text-slate-400 mt-0.5">Kelola akun dan kredensial login staf kasir dan tim petugas produksi</p>
        </div>
        <button onclick="openModal('add-staff-modal')" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-semibold text-xs transition shadow-lg shadow-blue-600/30">
            <i data-lucide="user-plus" class="w-4 h-4 mr-2"></i>
            Tambah Staf Baru
        </button>
    </div>

    <!-- Staff Table -->
    <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-3">Nama Lengkap</th>
                        <th class="py-3 px-3">Email Akun</th>
                        <th class="py-3 px-3">Divisi / Role</th>
                        <th class="py-3 px-3">No. Telepon</th>
                        <th class="py-3 px-3 text-center">Status Akun</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse($staff as $st)
                        <tr class="hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3 font-bold text-white flex items-center space-x-2">
                                <div class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center font-bold text-blue-400">
                                    {{ strtoupper(substr($st->name, 0, 1)) }}
                                </div>
                                <span>{{ $st->name }}</span>
                            </td>
                            <td class="py-3 px-3 text-slate-300 font-mono">{{ $st->email }}</td>
                            <td class="py-3 px-3">
                                @if($st->role === 'kasir')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Kasir</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/20 text-amber-300 border border-amber-500/30">Petugas</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-400">{{ $st->phone ?? '-' }}</td>
                            <td class="py-3 px-3 text-center">
                                @if($st->is_active)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-300">Non-Aktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="inline-flex items-center space-x-2">
                                    <button onclick="editStaff({{ json_encode($st) }})" class="p-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 transition" title="Edit Staf">
                                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <form action="{{ route('owner.karyawan.destroy', $st->id) }}" method="POST" onsubmit="return confirm('Hapus akun staf ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg bg-slate-800 hover:bg-rose-950/60 text-rose-400 border border-slate-700 hover:border-rose-800/40 transition" title="Hapus Staf">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">Belum ada karyawan</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $staff->links() }}
        </div>
    </div>
</div>

<!-- Modal Tambah Staf -->
<div id="add-staff-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 rounded-3xl w-full max-w-md p-6 shadow-2xl relative">
        <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
            <h3 class="text-base font-bold text-white">Tambah Akun Staf Baru</h3>
            <button onclick="closeModal('add-staff-modal')" class="text-slate-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('owner.karyawan.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Lengkap</label>
                <input type="text" name="name" required placeholder="Contoh: Rian Anggara" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Email Login</label>
                <input type="email" name="email" required placeholder="rian@kleanglass.com" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Divisi / Role</label>
                    <select name="role" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                        <option value="kasir">Kasir (Front Office)</option>
                        <option value="petugas">Petugas (Produksi)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">No. WhatsApp</label>
                    <input type="text" name="phone" placeholder="0812345678" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Kata Sandi Awal</label>
                <input type="password" name="password" required minlength="6" placeholder="Min. 6 Karakter" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('add-staff-modal')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-500 shadow-lg shadow-blue-600/30">Tambah Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Staf -->
<div id="edit-staff-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 rounded-3xl w-full max-w-md p-6 shadow-2xl relative">
        <div class="flex items-center justify-between mb-4 border-b border-slate-800 pb-3">
            <h3 class="text-base font-bold text-white">Edit Data Staf</h3>
            <button onclick="closeModal('edit-staff-modal')" class="text-slate-400 hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="edit-staff-form" action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Nama Lengkap</label>
                <input type="text" id="edit_staff_name" name="name" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Email Login</label>
                <input type="email" id="edit_staff_email" name="email" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Divisi / Role</label>
                    <select id="edit_staff_role" name="role" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                        <option value="kasir">Kasir</option>
                        <option value="petugas">Petugas</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">No. WhatsApp</label>
                    <input type="text" id="edit_staff_phone" name="phone" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Ganti Password (Kosongkan jika tidak diubah)</label>
                <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak diganti" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-300 mb-1">Status Keaktifan Akun</label>
                <select id="edit_staff_active" name="is_active" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    <option value="1">Aktif (Bisa Login)</option>
                    <option value="0">Non-Aktif (Blokir Akses)</option>
                </select>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2">
                <button type="button" onclick="closeModal('edit-staff-modal')" class="px-4 py-2 rounded-xl bg-slate-800 text-slate-300 text-xs font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-500 shadow-lg shadow-blue-600/30">Simpan Perubahan</button>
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

    function editStaff(st) {
        document.getElementById('edit-staff-form').action = '/owner/karyawan/' + st.id;
        document.getElementById('edit_staff_name').value = st.name;
        document.getElementById('edit_staff_email').value = st.email;
        document.getElementById('edit_staff_role').value = st.role;
        document.getElementById('edit_staff_phone').value = st.phone || '';
        document.getElementById('edit_staff_active').value = st.is_active ? '1' : '0';

        openModal('edit-staff-modal');
    }
</script>
@endsection
