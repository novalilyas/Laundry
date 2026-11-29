@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaction->invoice_number . ' — Klean Glass Laundry')
@section('page_title', 'Rincian Transaksi ' . $transaction->invoice_number)
@section('page_description', 'Detail item pesanan, histori pembayaran, snapshot harga, dan audit tahapan laundry')

@section('content')
<div class="space-y-6">
    <!-- Header Action Bar -->
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <span class="text-xl font-bold font-mono text-slate-900">{{ $transaction->invoice_number }}</span>
                <span class="px-2.5 py-0.5 rounded text-xs font-semibold
                    @if($transaction->laundry_status === 'masuk') bg-slate-100 text-slate-700
                    @elseif($transaction->laundry_status === 'dicuci') bg-blue-100 text-blue-800
                    @elseif($transaction->laundry_status === 'dijemur') bg-cyan-100 text-cyan-800
                    @elseif($transaction->laundry_status === 'disetrika') bg-indigo-100 text-indigo-800
                    @elseif($transaction->laundry_status === 'siap_ambil') bg-emerald-100 text-emerald-800
                    @else bg-slate-200 text-slate-700
                    @endif">
                    {{ $transaction->status_label }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                    {{ $transaction->payment_status === 'lunas' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    {{ $transaction->payment_status_label }}
                </span>
            </div>
            <div class="text-xs text-slate-500 mt-1">
                Dibuat pada {{ $transaction->created_at->isoFormat('dddd, D MMMM Y, HH:mm') }} oleh {{ $transaction->user->name ?? 'Kasir' }}
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('transactions.receipt', $transaction->id) }}" target="_blank" class="px-3.5 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition flex items-center shadow-sm">
                <i data-lucide="printer" class="w-4 h-4 mr-1.5"></i>
                Cetak Struk
            </a>
            <a href="{{ route('transactions.index') }}" class="px-3.5 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition">
                Kembali
            </a>
        </div>
    </div>

    <!-- 2 Column Layout: Order Details & Customer/Payment -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Items & Pricing Breakdown (8 Cols) -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Item Details Card -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200">
                    <h3 class="text-sm font-bold text-slate-900">Rincian Item Pakaian (Snapshot Harga)</h3>
                    <p class="text-xs text-slate-500">Harga terkunci permanen sesuai saat transaksi dibuat</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="py-3 px-4">Nama Layanan / Barang</th>
                                <th class="py-3 px-4 text-center">Qty / Berat</th>
                                <th class="py-3 px-4 text-right">Harga Satuan</th>
                                <th class="py-3 px-4 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($transaction->items as $it)
                            <tr>
                                <td class="py-3 px-4 font-medium text-slate-900">
                                    {{ $it->item_name }}
                                </td>
                                <td class="py-3 px-4 text-center font-semibold text-slate-800">
                                    {{ (float) $it->quantity }} {{ $it->unit }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    Rp {{ number_format($it->unit_price, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-right font-semibold text-slate-900">
                                    Rp {{ number_format($it->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Add-ons List if any -->
                @if($transaction->addons->isNotEmpty())
                <div class="p-4 bg-slate-50/50 border-t border-slate-200">
                    <h4 class="text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Layanan Tambahan (Add-on):</h4>
                    <div class="space-y-1.5">
                        @foreach($transaction->addons as $addon)
                        <div class="flex justify-between text-xs text-slate-700">
                            <span>• {{ $addon->addon_name }}</span>
                            <span class="font-semibold text-emerald-600">+ Rp {{ number_format($addon->price, 0, ',', '.') }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Calculation Summary -->
                <div class="p-5 border-t border-slate-200 bg-slate-50/80 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Cucian:</span>
                        <span class="font-semibold text-slate-800">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Kecepatan ({{ $transaction->multiplier_name }} - {{ $transaction->multiplier_rate }}x):</span>
                        <span class="font-semibold text-slate-800">+ Rp {{ number_format($transaction->speed_charge, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Total Add-on:</span>
                        <span class="font-semibold text-slate-800">+ Rp {{ number_format($transaction->addon_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200 flex justify-between items-baseline text-sm">
                        <span class="font-bold text-slate-900">TOTAL TAGIHAN:</span>
                        <span class="font-bold text-blue-700 text-lg">Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Total Sudah Dibayar:</span>
                        <span class="font-semibold text-emerald-600">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600 font-semibold">
                        <span>Sisa Tagihan Belum Lunas:</span>
                        <span class="{{ $transaction->remaining_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                            Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Status Timeline Audit Log -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-4">Riwayat Perubahan Status (Audit Operasional)</h3>
                <div class="relative pl-6 border-l-2 border-blue-200 space-y-4">
                    @foreach($transaction->statusHistories as $hist)
                    <div class="relative">
                        <div class="absolute -left-[31px] top-0.5 w-3.5 h-3.5 rounded-full bg-blue-600 border-2 border-white ring-2 ring-blue-100"></div>
                        <div class="text-xs font-bold text-slate-900">
                            {{ $hist->new_status_label }}
                            @if($hist->previous_status)
                            <span class="text-[11px] font-normal text-slate-500">(dari {{ $hist->previous_status_label }})</span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            {{ $hist->created_at->isoFormat('D MMM Y, HH:mm') }} • {{ $hist->user->name ?? 'Sistem' }}
                        </div>
                        @if($hist->notes)
                        <div class="text-xs text-slate-600 mt-1 italic">"{{ $hist->notes }}"</div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right: Customer & Payment / Pelunasan (4 Cols) -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Customer Card -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm space-y-3">
                <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Informasi Pelanggan</h3>
                <div>
                    <div class="text-sm font-bold text-slate-900">{{ $transaction->customer->name ?? '-' }}</div>
                    <div class="text-xs text-slate-600 font-mono mt-0.5 flex items-center">
                        <i data-lucide="phone" class="w-3.5 h-3.5 mr-1.5 text-emerald-600"></i>
                        {{ $transaction->customer->phone ?? '-' }}
                    </div>
                    @if($transaction->customer && $transaction->customer->address)
                    <div class="text-xs text-slate-500 mt-2">
                        <span class="font-medium text-slate-700">Alamat:</span> {{ $transaction->customer->address }}
                    </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $transaction->customer->phone ?? '')) }}?text=Halo%20{{ urlencode($transaction->customer->name ?? '') }},%20pesanan%20laundry%20Anda%20dengan%20nomor%20resi%20{{ $transaction->invoice_number }}%20saat%20ini%20berstatus:%20*{{ urlencode($transaction->status_label) }}*.%20Cek%20status:%20{{ url('/cek-status?resi=' . $transaction->invoice_number) }}"
                        target="_blank" class="w-full py-2 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold text-xs transition flex items-center justify-center">
                        <i data-lucide="message-circle" class="w-4 h-4 mr-1.5"></i>
                        Hubungi via WhatsApp
                    </a>
                </div>
            </div>

            <!-- Settlement / Pelunasan Card (If Belum Lunas) -->
            @if($transaction->payment_status === 'belum_lunas')
            <div class="bg-white rounded-xl p-5 border-2 border-amber-300 shadow-sm space-y-3">
                <div class="flex items-center space-x-2 text-amber-800">
                    <i data-lucide="credit-card" class="w-4 h-4 text-amber-600"></i>
                    <h3 class="text-xs font-bold uppercase tracking-wider">Pelunasan Tagihan</h3>
                </div>
                <p class="text-xs text-slate-600">
                    Pesanan ini memiliki sisa saldo tagihan sebesar:
                </p>
                <div class="text-xl font-bold text-rose-600 font-mono">
                    Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}
                </div>

                <form action="{{ route('transactions.settle', $transaction->id) }}" method="POST" class="space-y-3 pt-2">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Pelunasan</label>
                        <input type="number" name="amount" min="1" max="{{ $transaction->remaining_amount }}" value="{{ (int) $transaction->remaining_amount }}" required
                            class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Metode Pembayaran</label>
                        <select name="payment_method" class="w-full py-2 px-3 rounded-lg border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-blue-500 bg-slate-50/50">
                            <option value="cash">Tunai (Cash)</option>
                            <option value="qris">QRIS</option>
                            <option value="transfer">Transfer Bank</option>
                        </select>
                    </div>

                    <button type="submit" class="w-full py-2.5 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition flex items-center justify-center shadow-sm">
                        <i data-lucide="check" class="w-4 h-4 mr-1.5"></i>
                        Proses Pelunasan Sekarang
                    </button>
                </form>
            </div>
            @endif

            <!-- Payment Records Card -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm space-y-3">
                <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Histori Pembayaran Diterima</h3>
                <div class="space-y-2">
                    @forelse($transaction->payments as $pay)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 text-xs space-y-1">
                        <div class="flex justify-between font-semibold text-slate-900">
                            <span>{{ strtoupper($pay->payment_type) }} • {{ strtoupper($pay->payment_method) }}</span>
                            <span class="text-emerald-700">Rp {{ number_format($pay->amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 font-mono">{{ $pay->payment_code }}</div>
                        <div class="text-[10px] text-slate-400">
                            {{ $pay->paid_at->format('d/m/Y H:i') }} • Kasir: {{ $pay->user->name ?? '-' }}
                        </div>
                    </div>
                    @empty
                    <div class="text-xs text-slate-400 py-2">Belum ada pembayaran yang dicatat.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
