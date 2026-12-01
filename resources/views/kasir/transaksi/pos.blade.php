@extends('layouts.app')

@section('title', 'Kasir POS — Entri Penerimaan Pakaian')

@section('content')
<form action="{{ route('kasir.transaksi.store') }}" method="POST" id="pos-form" class="space-y-6">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Customer & Items (2 Columns) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Customer Card -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-bold text-white flex items-center">
                        <i data-lucide="user" class="w-4 h-4 mr-2 text-blue-400"></i>
                        Data Pelanggan
                    </h2>
                    <div class="flex items-center space-x-2 text-xs">
                        <label class="cursor-pointer">
                            <input type="radio" name="customer_mode" value="existing" checked onchange="toggleCustomerMode(this.value)" class="text-blue-600 bg-slate-800 border-slate-700">
                            <span class="ml-1 text-slate-300">Pelanggan Terdaftar</span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="customer_mode" value="new" onchange="toggleCustomerMode(this.value)" class="text-blue-600 bg-slate-800 border-slate-700">
                            <span class="ml-1 text-slate-300">Pelanggan Baru (Walk-in)</span>
                        </label>
                    </div>
                </div>

                <!-- Existing Customer Mode -->
                <div id="existing-customer-section">
                    <label class="block text-xs font-semibold text-slate-400 mb-1">Pilih Pelanggan</label>
                    <select name="customer_id" id="customer_id" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Cari / Pilih Pelanggan --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- New Customer Section -->
                <div id="new-customer-section" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Nama Lengkap</label>
                        <input type="text" name="new_customer_name" id="new_customer_name" placeholder="Nama Pelanggan" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">No. WhatsApp / HP</label>
                        <input type="text" name="new_customer_phone" id="new_customer_phone" placeholder="08xxxxxxxx" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Email Akun Pelanggan (Opsional)</label>
                        <input type="email" name="new_customer_email" id="new_customer_email" value="{{ old('new_customer_email') }}" placeholder="pelanggan@email.com (untuk sinkronisasi portal)" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Alamat (Opsional)</label>
                        <input type="text" name="new_customer_address" id="new_customer_address" placeholder="Alamat tinggal pelanggan" class="w-full px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                    </div>
                </div>
            </div>

            <!-- Order Type & Speed Multiplier -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-white mb-1.5 flex items-center">
                            <i data-lucide="tag" class="w-4 h-4 mr-1.5 text-blue-400"></i>
                            Jenis Pesanan
                        </label>
                        <select name="order_type" id="order_type" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                            <option value="kiloan">Laundry Kiloan</option>
                            <option value="satuan">Laundry Satuan</option>
                            <option value="campuran">Campuran (Kiloan & Satuan)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-white mb-1.5 flex items-center">
                            <i data-lucide="zap" class="w-4 h-4 mr-1.5 text-amber-400"></i>
                            Kecepatan Layanan
                        </label>
                        <select name="service_multiplier_id" id="service_multiplier_id" onchange="calculateGrandTotal()" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs">
                            @foreach($multipliers as $m)
                                <option value="{{ $m->id }}" data-rate="{{ $m->multiplier }}" {{ $m->code === 'REG' ? 'selected' : '' }}>
                                    {{ $m->name }} (x{{ $m->multiplier }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Items Builder Table -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-white flex items-center">
                        <i data-lucide="layers" class="w-4 h-4 mr-2 text-blue-400"></i>
                        Daftar Layanan / Cucian
                    </h2>
                    <button type="button" onclick="addItemRow()" class="px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow-lg shadow-blue-600/30 transition flex items-center">
                        <i data-lucide="plus" class="w-3.5 h-3.5 mr-1"></i> Tambah Item
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs" id="items-table">
                        <thead>
                            <tr class="border-b border-slate-800 text-slate-400 uppercase tracking-wider text-[10px]">
                                <th class="py-2.5 px-2">Layanan & Tahapan</th>
                                <th class="py-2.5 px-2 w-28">Tarif Dasar</th>
                                <th class="py-2.5 px-2 w-24">Jumlah</th>
                                <th class="py-2.5 px-2 w-32 text-right">Subtotal</th>
                                <th class="py-2.5 px-2 w-10 text-center">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="items-body" class="divide-y divide-slate-800/60">
                            <!-- Dynamic Rows will be placed here -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Addons -->
            <div class="bg-slate-900/70 backdrop-blur-xl border border-slate-800/80 rounded-2xl p-5 shadow-lg">
                <h2 class="text-sm font-bold text-white mb-2 flex items-center">
                    <i data-lucide="sparkles" class="w-4 h-4 mr-2 text-indigo-400"></i>
                    Add-on Tambahan (Opsional)
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach($addons as $ad)
                        <label class="p-3 rounded-xl bg-slate-800/60 border border-slate-700/60 flex items-center justify-between text-xs cursor-pointer hover:bg-slate-800 transition">
                            <div class="flex items-center space-x-2.5">
                                <input type="checkbox" name="addons[]" value="{{ $ad->id }}" data-price="{{ $ad->price }}" onchange="calculateGrandTotal()" class="rounded bg-slate-700 border-slate-600 text-blue-600">
                                <div>
                                    <div class="font-bold text-white">{{ $ad->name }}</div>
                                    <div class="text-[10px] text-emerald-400">+ Rp {{ number_format($ad->price, 0, ',', '.') }}</div>
                                </div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right: Summary & Payment Box (1 Column) -->
        <div class="space-y-6">
            <div class="bg-slate-900/90 backdrop-blur-2xl border border-slate-700/80 rounded-3xl p-6 shadow-2xl sticky top-20">
                <h2 class="text-base font-extrabold text-white tracking-tight mb-4 flex items-center">
                    <i data-lucide="calculator" class="w-5 h-5 mr-2 text-blue-400"></i>
                    Ringkasan Tagihan
                </h2>

                <div class="space-y-3 border-b border-slate-800 pb-4 text-xs">
                    <div class="flex justify-between text-slate-300">
                        <span>Subtotal Cucian:</span>
                        <span class="font-semibold text-white" id="display-subtotal">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-300">
                        <span>Biaya Kecepatan:</span>
                        <span class="font-semibold text-amber-400" id="display-speed">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-300">
                        <span>Tambahan Add-on:</span>
                        <span class="font-semibold text-indigo-300" id="display-addon">Rp 0</span>
                    </div>
                </div>

                <div class="py-4 border-b border-slate-800">
                    <div class="text-xs text-slate-400 font-semibold uppercase tracking-wider mb-1">Total Tagihan (Grand Total)</div>
                    <div class="text-3xl font-black text-white tracking-tight" id="display-grand-total">Rp 0</div>
                </div>

                <!-- Payment Inputs -->
                <div class="space-y-4 pt-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1">Metode Pembayaran</label>
                        <select name="payment_method" id="payment_method" onchange="onPaymentMethodChange()" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs focus:ring-2 focus:ring-blue-500">
                            <option value="tunai">Tunai / Cash</option>
                            <option value="qris">QRIS (Otomatis Midtrans)</option>
                            <option value="transfer">Transfer Bank VA (BCA / BNI / BRI / Permata / CIMB)</option>
                            <option value="ewallet">E-Wallet Lainnya (QRIS)</option>
                        </select>
                    </div>

                    <div id="cash-paid-wrapper">
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-xs font-semibold text-slate-300">Jumlah Dibayar Tunai (Rp)</label>
                            <button type="button" id="pay-exact-btn" onclick="payExact()" class="text-[11px] text-blue-400 hover:text-blue-300 font-bold">Bayar Pas</button>
                        </div>
                        <input type="number" name="paid_amount" id="paid_amount" value="0" min="0" oninput="calculateGrandTotal()" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-white text-base font-bold text-right focus:ring-2 focus:ring-blue-500">
                        <p id="non-cash-hint" class="hidden text-[11px] text-blue-300 mt-1.5">
                            QRIS Midtrans dengan nominal otomatis akan ditampilkan setelah tombol simpan ditekan.
                        </p>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-800/80 border border-slate-700/80 text-xs">
                        <div class="flex justify-between items-center text-slate-400 mb-1">
                            <span>Sisa Tagihan:</span>
                            <span class="font-bold text-rose-400" id="display-remaining">Rp 0</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-400">
                            <span>Status Bayar:</span>
                            <span class="font-bold uppercase text-[10px] px-2 py-0.5 rounded-full" id="display-status-badge">Belum Lunas</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1">Catatan Struk (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Catatan khusus pakaian atau permintaan pelanggan..." class="w-full px-3 py-2 rounded-xl bg-slate-800 border border-slate-700 text-white text-xs"></textarea>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-black text-sm tracking-wide shadow-xl shadow-blue-600/30 transition transform active:scale-[0.98]">
                        Simpan Transaksi & Cetak Struk
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

@php
    $servicesJson = json_encode($categories->flatMap->services);
@endphp

<script>
    const availableServices = {!! $servicesJson !!};
    let itemCounter = 0;

    function toggleCustomerMode(mode) {
        if (mode === 'new') {
            document.getElementById('existing-customer-section').classList.add('hidden');
            document.getElementById('new-customer-section').classList.remove('hidden');
            document.getElementById('customer_id').removeAttribute('required');
            document.getElementById('new_customer_name').setAttribute('required', 'required');
            document.getElementById('new_customer_phone').setAttribute('required', 'required');
        } else {
            document.getElementById('existing-customer-section').classList.remove('hidden');
            document.getElementById('new-customer-section').classList.add('hidden');
            document.getElementById('customer_id').setAttribute('required', 'required');
            document.getElementById('new_customer_name').removeAttribute('required');
            document.getElementById('new_customer_phone').removeAttribute('required');
        }
    }

    function addItemRow(serviceId = null, qty = 1) {
        itemCounter++;
        const tbody = document.getElementById('items-body');
        const tr = document.createElement('tr');
        tr.id = 'item-row-' + itemCounter;
        tr.className = 'hover:bg-slate-800/40 transition';

        let optionsHtml = '<option value="">-- Pilih Layanan --</option>';
        availableServices.forEach(s => {
            const isSelected = serviceId && serviceId == s.id ? 'selected' : '';
            const flags = [];
            if (s.butuh_cuci) flags.push('Cuci');
            if (s.butuh_kering) flags.push('Kering');
            if (s.butuh_setrika) flags.push('Setrika');
            const flagsStr = flags.length ? ` (${flags.join(' + ')})` : '';

            optionsHtml += `<option value="${s.id}" data-price="${s.base_price}" data-unit="${s.unit}" ${isSelected}>
                ${s.name} - Rp ${parseInt(s.base_price).toLocaleString('id-ID')}/${s.unit} ${flagsStr}
            </option>`;
        });

        tr.innerHTML = `
            <td class="py-2.5 px-2">
                <select name="items[${itemCounter}][service_id]" required onchange="onServiceChange(${itemCounter})" class="w-full px-2.5 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-white text-xs service-select">
                    ${optionsHtml}
                </select>
            </td>
            <td class="py-2.5 px-2 font-mono text-slate-300" id="unit-price-${itemCounter}">
                Rp 0
            </td>
            <td class="py-2.5 px-2">
                <div class="flex items-center space-x-1">
                    <input type="number" step="0.1" min="0.1" name="items[${itemCounter}][quantity]" value="${qty}" oninput="calculateItemSubtotal(${itemCounter})" required class="w-16 px-2 py-1 rounded-lg bg-slate-800 border border-slate-700 text-white text-xs text-right qty-input">
                    <span class="text-[10px] text-slate-400 font-semibold unit-label" id="unit-label-${itemCounter}">kg</span>
                </div>
            </td>
            <td class="py-2.5 px-2 text-right font-bold text-white subtotal-cell" id="subtotal-${itemCounter}">
                Rp 0
            </td>
            <td class="py-2.5 px-2 text-center">
                <button type="button" onclick="removeItemRow(${itemCounter})" class="text-slate-500 hover:text-rose-400 p-1">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        if (window.createLucideIcons) window.createLucideIcons();
        if (serviceId) {
            onServiceChange(itemCounter);
        }
    }

    function removeItemRow(id) {
        const row = document.getElementById('item-row-' + id);
        if (row) {
            row.remove();
            calculateGrandTotal();
        }
    }

    function onServiceChange(id) {
        const row = document.getElementById('item-row-' + id);
        const select = row.querySelector('.service-select');
        const selectedOpt = select.options[select.selectedIndex];
        const price = parseFloat(selectedOpt.getAttribute('data-price')) || 0;
        const unit = selectedOpt.getAttribute('data-unit') || 'kg';

        document.getElementById('unit-price-' + id).textContent = 'Rp ' + price.toLocaleString('id-ID');
        document.getElementById('unit-label-' + id).textContent = unit;

        calculateItemSubtotal(id);
    }

    function calculateItemSubtotal(id) {
        const row = document.getElementById('item-row-' + id);
        if (!row) return;

        const select = row.querySelector('.service-select');
        const selectedOpt = select.options[select.selectedIndex];
        const price = parseFloat(selectedOpt.getAttribute('data-price')) || 0;
        const qty = parseFloat(row.querySelector('.qty-input').value) || 0;

        const subtotal = price * qty;
        row.setAttribute('data-subtotal', subtotal);
        document.getElementById('subtotal-' + id).textContent = 'Rp ' + subtotal.toLocaleString('id-ID');

        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        let subtotal = 0;
        document.querySelectorAll('#items-body tr').forEach(tr => {
            subtotal += parseFloat(tr.getAttribute('data-subtotal')) || 0;
        });

        // Speed Multiplier
        const multSelect = document.getElementById('service_multiplier_id');
        const multRate = parseFloat(multSelect.options[multSelect.selectedIndex]?.getAttribute('data-rate')) || 1.0;
        const speedCharge = multRate > 1.0 ? subtotal * (multRate - 1.0) : 0;

        // Addons
        let addonTotal = 0;
        document.querySelectorAll('input[name="addons[]"]:checked').forEach(chk => {
            addonTotal += parseFloat(chk.getAttribute('data-price')) || 0;
        });

        const grandTotal = subtotal + speedCharge + addonTotal;
        const method = document.getElementById('payment_method')?.value || 'tunai';
        const paidInput = document.getElementById('paid_amount');
        const paidAmount = method === 'tunai' ? (parseFloat(paidInput.value) || 0) : 0;
        const remaining = Math.max(0, grandTotal - paidAmount);

        document.getElementById('display-subtotal').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
        document.getElementById('display-speed').textContent = 'Rp ' + speedCharge.toLocaleString('id-ID');
        document.getElementById('display-addon').textContent = 'Rp ' + addonTotal.toLocaleString('id-ID');
        document.getElementById('display-grand-total').textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
        document.getElementById('display-remaining').textContent = 'Rp ' + remaining.toLocaleString('id-ID');

        const statusBadge = document.getElementById('display-status-badge');
        if (method === 'tunai' && paidAmount >= grandTotal && grandTotal > 0) {
            statusBadge.textContent = 'Lunas';
            statusBadge.className = 'font-bold uppercase text-[10px] px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30';
        } else if (method !== 'tunai') {
            statusBadge.textContent = 'Menunggu Midtrans';
            statusBadge.className = 'font-bold uppercase text-[10px] px-2 py-0.5 rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/30';
        } else {
            statusBadge.textContent = 'Belum Lunas';
            statusBadge.className = 'font-bold uppercase text-[10px] px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/30';
        }
    }

    function onPaymentMethodChange() {
        const method = document.getElementById('payment_method')?.value || 'tunai';
        const paidInput = document.getElementById('paid_amount');
        const exactBtn = document.getElementById('pay-exact-btn');
        const hint = document.getElementById('non-cash-hint');

        if (method !== 'tunai') {
            paidInput.value = 0;
            paidInput.setAttribute('readonly', 'readonly');
            paidInput.classList.add('opacity-60', 'cursor-not-allowed');
            exactBtn?.classList.add('hidden');
            hint?.classList.remove('hidden');
        } else {
            paidInput.removeAttribute('readonly');
            paidInput.classList.remove('opacity-60', 'cursor-not-allowed');
            exactBtn?.classList.remove('hidden');
            hint?.classList.add('hidden');
        }
        calculateGrandTotal();
    }

    function payExact() {
        let subtotal = 0;
        document.querySelectorAll('#items-body tr').forEach(tr => {
            subtotal += parseFloat(tr.getAttribute('data-subtotal')) || 0;
        });

        const multSelect = document.getElementById('service_multiplier_id');
        const multRate = parseFloat(multSelect.options[multSelect.selectedIndex]?.getAttribute('data-rate')) || 1.0;
        const speedCharge = multRate > 1.0 ? subtotal * (multRate - 1.0) : 0;

        let addonTotal = 0;
        document.querySelectorAll('input[name="addons[]"]:checked').forEach(chk => {
            addonTotal += parseFloat(chk.getAttribute('data-price')) || 0;
        });

        const grandTotal = subtotal + speedCharge + addonTotal;
        document.getElementById('paid_amount').value = Math.round(grandTotal);
        calculateGrandTotal();
    }

    // Initialize with 1 item row
    document.addEventListener('DOMContentLoaded', () => {
        if (availableServices.length > 0) {
            addItemRow(availableServices[0].id, 3);
        } else {
            addItemRow();
        }
    });
</script>
@endsection
