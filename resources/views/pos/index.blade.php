@extends('layouts.app')

@section('title', 'Kasir (POS) — Klean Glass Laundry')
@section('page_title', 'Point of Sale (Kasir)')
@section('page_description', 'Form penerimaan pakaian pelanggan, pemilihan layanan kiloan & satuan, add-on, dan pembayaran')

@section('content')
<form id="pos-form" action="{{ route('pos.store') }}" method="POST">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Side: Order Inputs (8 Cols) -->
        <div class="lg:col-span-8 space-y-5">
            <!-- 1. Customer Selection / Input Card -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div class="flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">1</span>
                        <h3 class="text-sm font-bold text-slate-900">Data Pelanggan</h3>
                    </div>
                    <div class="flex items-center space-x-2 text-xs">
                        <button type="button" id="btn-select-existing" onclick="toggleCustomerMode('existing')" class="px-2.5 py-1 rounded-md font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                            Pilih Pelanggan Terdaftar
                        </button>
                        <button type="button" id="btn-input-new" onclick="toggleCustomerMode('new')" class="px-2.5 py-1 rounded-md font-medium text-slate-600 hover:bg-slate-100">
                            + Pelanggan Baru
                        </button>
                    </div>
                </div>

                <!-- Mode Existing Customer -->
                <div id="mode-existing-cust" class="space-y-3">
                    <label class="block text-xs font-semibold text-slate-700">Pilih dari Database Pelanggan</label>
                    <select id="customer_id" name="customer_id" class="w-full py-2.5 px-3 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                        <option value="">-- Pilih Pelanggan --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" data-phone="{{ $c->phone }}" data-address="{{ $c->address }}">
                                {{ $c->name }} ({{ $c->phone }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Mode New Customer -->
                <div id="mode-new-cust" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Pelanggan <span class="text-rose-500">*</span></label>
                        <input type="text" id="customer_name" name="customer_name" placeholder="cth: Ibu Ani" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp <span class="text-rose-500">*</span></label>
                        <input type="tel" id="customer_phone" name="customer_phone" placeholder="08xxxxxxxxxx" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat (Opsional)</label>
                        <input type="text" id="customer_address" name="customer_address" placeholder="Jl. Melati No. 12" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    </div>
                </div>
            </div>

            <!-- 2. Laundry Service Category Tabs -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <div class="flex items-center space-x-2">
                        <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">2</span>
                        <h3 class="text-sm font-bold text-slate-900">Pilih Jenis Layanan</h3>
                    </div>

                    <!-- Hidden input for order_type -->
                    <input type="hidden" name="order_type" id="order_type" value="kiloan">

                    <div class="flex items-center space-x-1 bg-slate-100 p-1 rounded-lg text-xs font-semibold">
                        <button type="button" onclick="setOrderType('kiloan')" id="tab-kiloan" class="px-3 py-1.5 rounded-md bg-white text-blue-700 shadow-xs transition">
                            Layanan Kiloan
                        </button>
                        <button type="button" onclick="setOrderType('satuan')" id="tab-satuan" class="px-3 py-1.5 rounded-md text-slate-600 hover:text-slate-900 transition">
                            Layanan Satuan
                        </button>
                        <button type="button" onclick="setOrderType('campuran')" id="tab-campuran" class="px-3 py-1.5 rounded-md text-slate-600 hover:text-slate-900 transition">
                            Campuran (Kiloan + Satuan)
                        </button>
                    </div>
                </div>

                <!-- Section: Kiloan Input -->
                <div id="section-kiloan" class="space-y-4">
                    <div class="p-3 bg-blue-50/50 border border-blue-100 rounded-lg text-xs text-blue-900 flex items-center justify-between">
                        <span>Layanan cuci pakaian ditimbang kiloan. Tarif otomatis dihitung berdasarkan berat.</span>
                        <span class="font-bold">Formula: Berat (kg) × Tarif/kg</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pilihan Paket Kiloan</label>
                            <select id="kiloan_service_id" name="kiloan_service_id" onchange="recalculate()" class="w-full py-2.5 px-3 rounded-lg border border-slate-200 text-sm focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                                @foreach($kiloanServices as $ks)
                                    <option value="{{ $ks->id }}" data-price="{{ $ks->base_price }}">
                                        {{ $ks->name }} — Rp {{ number_format($ks->base_price, 0, ',', '.') }}/kg
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Berat Timbangan (Kg)</label>
                            <div class="relative">
                                <input type="number" step="0.1" min="0" id="weight" name="weight" value="3.0" oninput="recalculate()" placeholder="0.0"
                                    class="w-full py-2.5 px-3 pr-10 rounded-lg border border-slate-200 text-sm font-semibold text-slate-900 focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                                <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs font-bold text-slate-400">KG</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Satuan Items Selection -->
                <div id="section-satuan" class="hidden space-y-4 pt-2">
                    <div class="p-3 bg-emerald-50/50 border border-emerald-100 rounded-lg text-xs text-emerald-900 flex items-center justify-between">
                        <span>Pilih jenis item satuan dan tentukan jumlah pcs yang dicuci.</span>
                        <span class="font-bold">Formula: Σ (Qty × Harga Satuan)</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 max-h-72 overflow-y-auto p-1">
                        @foreach($satuanServices as $idx => $ss)
                        <div class="p-3 rounded-lg border border-slate-200 bg-white hover:border-blue-300 transition flex flex-col justify-between">
                            <div>
                                <div class="text-xs font-bold text-slate-900 leading-tight">{{ $ss->name }}</div>
                                <div class="text-[11px] text-blue-600 font-semibold mt-0.5">Rp {{ number_format($ss->base_price, 0, ',', '.') }} / {{ $ss->unit }}</div>
                            </div>
                            <div class="flex items-center justify-between mt-3 pt-2 border-t border-slate-100">
                                <span class="text-[11px] text-slate-500">Jumlah:</span>
                                <div class="flex items-center space-x-1.5">
                                    <button type="button" onclick="adjustItemQty({{ $idx }}, -1)" class="w-6 h-6 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold flex items-center justify-center text-xs">-</button>
                                    <input type="hidden" name="items[{{ $idx }}][service_id]" value="{{ $ss->id }}">
                                    <input type="number" min="0" id="item-qty-{{ $idx }}" name="items[{{ $idx }}][quantity]" value="0" data-price="{{ $ss->base_price }}" oninput="recalculate()"
                                        class="w-12 py-0.5 text-center text-xs font-bold rounded border border-slate-200 focus:outline-none">
                                    <button type="button" onclick="adjustItemQty({{ $idx }}, 1)" class="w-6 h-6 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold flex items-center justify-center text-xs">+</button>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 3. Speed Multiplier & Add-ons -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Speed Multiplier -->
                <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
                    <div class="flex items-center space-x-2 pb-3 border-b border-slate-100 mb-3">
                        <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">3</span>
                        <h3 class="text-sm font-bold text-slate-900">Kecepatan Pengerjaan</h3>
                    </div>

                    <div class="space-y-2">
                        @foreach($multipliers as $m)
                        <label class="flex items-center justify-between p-3 rounded-lg border border-slate-200 hover:border-blue-400 cursor-pointer transition has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/40">
                            <div class="flex items-center space-x-2.5">
                                <input type="radio" name="service_multiplier_id" value="{{ $m->id }}" data-multiplier="{{ $m->multiplier }}" {{ $m->code === 'reguler' ? 'checked' : '' }} onchange="recalculate()"
                                    class="w-4 h-4 text-blue-600 border-slate-300 focus:ring-blue-500">
                                <div>
                                    <div class="text-xs font-bold text-slate-900">{{ $m->name }}</div>
                                    <div class="text-[10px] text-slate-500">Estimasi pengerjaan: {{ $m->estimated_hours }} jam</div>
                                </div>
                            </div>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                                {{ $m->multiplier }}x
                            </span>
                        </label>
                        @endforeach
                    </div>
                </div>

                <!-- Add-ons Selection -->
                <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
                    <div class="flex items-center space-x-2 pb-3 border-b border-slate-100 mb-3">
                        <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">4</span>
                        <h3 class="text-sm font-bold text-slate-900">Layanan Tambahan (Add-on)</h3>
                    </div>

                    <div class="space-y-2">
                        @foreach($addons as $ad)
                        <label class="flex items-center justify-between p-3 rounded-lg border border-slate-200 hover:border-blue-400 cursor-pointer transition has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/40">
                            <div class="flex items-center space-x-2.5">
                                <input type="checkbox" name="addon_ids[]" value="{{ $ad->id }}" data-price="{{ $ad->price }}" onchange="recalculate()"
                                    class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                                <span class="text-xs font-bold text-slate-900">{{ $ad->name }}</span>
                            </div>
                            <span class="text-xs font-semibold text-emerald-600">
                                + Rp {{ number_format($ad->price, 0, ',', '.') }}
                            </span>
                        </label>
                        @endforeach
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Khusus Pesanan</label>
                        <input type="text" name="notes" placeholder="cth: Jangan pakai pewangi berlebihan, baju luntur dipisah" class="w-full py-1.5 px-3 rounded-lg border border-slate-200 text-xs focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Billing & Payment Summary (4 Cols sticky) -->
        <div class="lg:col-span-4 sticky top-4 space-y-4">
            <div class="bg-white rounded-xl border border-slate-200 shadow-md p-5 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Rincian Perhitungan Biaya</h3>
                    <span class="text-[10px] font-semibold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                        Otomatis Backend
                    </span>
                </div>

                <!-- Breakdown List -->
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Layanan:</span>
                        <span id="disp-subtotal" class="font-semibold text-slate-800">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Pengali Kecepatan (<span id="disp-mult-rate">1.0</span>x):</span>
                        <span id="disp-speed-charge" class="font-semibold text-slate-800">+ Rp 0</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Total Add-on:</span>
                        <span id="disp-addon-total" class="font-semibold text-slate-800">+ Rp 0</span>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex justify-between items-baseline">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-800">Total Tagihan:</span>
                        <span id="disp-grand-total" class="text-xl font-bold text-blue-700">Rp 0</span>
                    </div>
                </div>

                <!-- Payment Selection -->
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Metode Pembayaran Kasir</label>
                        <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
                            <label class="p-2.5 rounded-lg border border-slate-200 text-center cursor-pointer hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/50">
                                <input type="radio" name="payment_type" value="lunas" checked onchange="togglePaymentMode('lunas')" class="hidden">
                                <div>Bayar Lunas</div>
                            </label>
                            <label class="p-2.5 rounded-lg border border-slate-200 text-center cursor-pointer hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/50">
                                <input type="radio" name="payment_type" value="dp" onchange="togglePaymentMode('dp')" class="hidden">
                                <div>Uang Muka (DP)</div>
                            </label>
                        </div>
                    </div>

                    <!-- DP Input Area (Visible if DP selected) -->
                    <div id="dp-input-container" class="hidden p-3 bg-amber-50/60 border border-amber-200 rounded-lg space-y-2">
                        <label class="block text-xs font-semibold text-amber-900">Nominal Uang Muka (DP) Diterima</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-500">Rp</span>
                            <input type="number" id="paid_amount" name="paid_amount" min="0" value="0" oninput="updateDpRemaining()"
                                class="w-full pl-9 pr-3 py-1.5 rounded border border-amber-300 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500 bg-white">
                        </div>
                        <div class="flex justify-between text-[11px] text-amber-900 pt-1">
                            <span>Sisa Tagihan Belum Lunas:</span>
                            <span id="disp-remaining-amount" class="font-bold text-rose-600">Rp 0</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kanal Pembayaran</label>
                        <select name="payment_method" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                            <option value="cash">Tunai (Cash)</option>
                            <option value="qris">QRIS (GoPay/OVO/Dana/BCA)</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" id="btn-submit" class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-sm shadow-md transition flex items-center justify-center">
                    <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                    Simpan Transaksi & Cetak Struk
                </button>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    let currentGrandTotal = 0;

    function toggleCustomerMode(mode) {
        const existDiv = document.getElementById('mode-existing-cust');
        const newDiv = document.getElementById('mode-new-cust');
        const btnExist = document.getElementById('btn-select-existing');
        const btnNew = document.getElementById('btn-input-new');
        const custId = document.getElementById('customer_id');
        const custName = document.getElementById('customer_name');
        const custPhone = document.getElementById('customer_phone');

        if (mode === 'existing') {
            existDiv.classList.remove('hidden');
            newDiv.classList.add('hidden');
            btnExist.className = 'px-2.5 py-1 rounded-md font-semibold bg-blue-50 text-blue-700 border border-blue-200';
            btnNew.className = 'px-2.5 py-1 rounded-md font-medium text-slate-600 hover:bg-slate-100';
            custName.value = '';
            custPhone.value = '';
        } else {
            existDiv.classList.add('hidden');
            newDiv.classList.remove('hidden');
            btnNew.className = 'px-2.5 py-1 rounded-md font-semibold bg-blue-50 text-blue-700 border border-blue-200';
            btnExist.className = 'px-2.5 py-1 rounded-md font-medium text-slate-600 hover:bg-slate-100';
            custId.value = '';
        }
    }

    function setOrderType(type) {
        document.getElementById('order_type').value = type;
        const secKiloan = document.getElementById('section-kiloan');
        const secSatuan = document.getElementById('section-satuan');

        const tabKiloan = document.getElementById('tab-kiloan');
        const tabSatuan = document.getElementById('tab-satuan');
        const tabCampuran = document.getElementById('tab-campuran');

        // Reset styling
        [tabKiloan, tabSatuan, tabCampuran].forEach(t => {
            t.className = 'px-3 py-1.5 rounded-md text-slate-600 hover:text-slate-900 transition';
        });

        if (type === 'kiloan') {
            tabKiloan.className = 'px-3 py-1.5 rounded-md bg-white text-blue-700 shadow-xs transition font-semibold';
            secKiloan.classList.remove('hidden');
            secSatuan.classList.add('hidden');
        } else if (type === 'satuan') {
            tabSatuan.className = 'px-3 py-1.5 rounded-md bg-white text-blue-700 shadow-xs transition font-semibold';
            secKiloan.classList.add('hidden');
            secSatuan.classList.remove('hidden');
        } else {
            tabCampuran.className = 'px-3 py-1.5 rounded-md bg-white text-blue-700 shadow-xs transition font-semibold';
            secKiloan.classList.remove('hidden');
            secSatuan.classList.remove('hidden');
        }

        recalculate();
    }

    function adjustItemQty(idx, delta) {
        const input = document.getElementById(`item-qty-${idx}`);
        let current = parseInt(input.value) || 0;
        current = Math.max(0, current + delta);
        input.value = current;
        recalculate();
    }

    function togglePaymentMode(mode) {
        const dpContainer = document.getElementById('dp-input-container');
        const paidAmountInput = document.getElementById('paid_amount');

        if (mode === 'dp') {
            dpContainer.classList.remove('hidden');
            // default DP to 50%
            if (parseFloat(paidAmountInput.value) <= 0 && currentGrandTotal > 0) {
                paidAmountInput.value = Math.round(currentGrandTotal / 2);
            }
            updateDpRemaining();
        } else {
            dpContainer.classList.add('hidden');
            paidAmountInput.value = currentGrandTotal;
        }
    }

    function updateDpRemaining() {
        const paid = parseFloat(document.getElementById('paid_amount').value) || 0;
        const remaining = Math.max(0, currentGrandTotal - paid);
        document.getElementById('disp-remaining-amount').textContent = 'Rp ' + remaining.toLocaleString('id-ID');
    }

    function recalculate() {
        const orderType = document.getElementById('order_type').value;
        let subtotal = 0;

        // Kiloan calculation
        if (orderType === 'kiloan' || orderType === 'campuran') {
            const kiloanSelect = document.getElementById('kiloan_service_id');
            const selectedOpt = kiloanSelect.options[kiloanSelect.selectedIndex];
            const pricePerKg = parseFloat(selectedOpt ? selectedOpt.dataset.price : 0) || 0;
            const weight = parseFloat(document.getElementById('weight').value) || 0;
            subtotal += (weight * pricePerKg);
        }

        // Satuan calculation
        if (orderType === 'satuan' || orderType === 'campuran') {
            const itemInputs = document.querySelectorAll('[id^="item-qty-"]');
            itemInputs.forEach(inp => {
                const qty = parseFloat(inp.value) || 0;
                const price = parseFloat(inp.dataset.price) || 0;
                subtotal += (qty * price);
            });
        }

        // Multiplier
        const checkedMultiplier = document.querySelector('input[name="service_multiplier_id"]:checked');
        const multiplierRate = parseFloat(checkedMultiplier ? checkedMultiplier.dataset.multiplier : 1.0) || 1.0;
        const speedCharge = subtotal * (multiplierRate - 1.0);
        const serviceTotal = subtotal * multiplierRate;

        // Add-ons
        let addonTotal = 0;
        const checkedAddons = document.querySelectorAll('input[name="addon_ids[]"]:checked');
        checkedAddons.forEach(ad => {
            addonTotal += (parseFloat(ad.dataset.price) || 0);
        });

        currentGrandTotal = Math.round(serviceTotal + addonTotal);

        // Update displays
        document.getElementById('disp-subtotal').textContent = 'Rp ' + Math.round(subtotal).toLocaleString('id-ID');
        document.getElementById('disp-mult-rate').textContent = multiplierRate.toFixed(1);
        document.getElementById('disp-speed-charge').textContent = '+ Rp ' + Math.round(speedCharge).toLocaleString('id-ID');
        document.getElementById('disp-addon-total').textContent = '+ Rp ' + Math.round(addonTotal).toLocaleString('id-ID');
        document.getElementById('disp-grand-total').textContent = 'Rp ' + currentGrandTotal.toLocaleString('id-ID');

        const isDp = document.querySelector('input[name="payment_type"]:checked').value === 'dp';
        if (isDp) {
            updateDpRemaining();
        } else {
            document.getElementById('paid_amount').value = currentGrandTotal;
        }
    }

    // Initial calculation on page load
    document.addEventListener('DOMContentLoaded', () => {
        recalculate();
    });
</script>
@endpush
@endsection
