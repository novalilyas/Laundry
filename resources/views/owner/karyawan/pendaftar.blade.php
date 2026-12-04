@extends('layouts.app')

@section('title', 'Persetujuan Pendaftar')

@section('content')
<div id="owner-approvals-root"
     data-poll-url="{{ route('owner.staff-applications.data') }}"
     data-poll-interval="5000"
     class="space-y-6">

    <div id="approval-inline-notice" class="hidden p-4 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-300 text-sm"></div>

    <!-- Seksi Pendaftar Pelanggan -->
    <div>
        <div class="flex items-center justify-between mb-2">
            <div>
                <h2 class="text-base font-bold text-white">Persetujuan Pendaftar Pelanggan</h2>
                <p class="text-xs text-slate-400">Daftar pelanggan baru yang telah memverifikasi OTP email (pembaruan otomatis tiap 5 detik)</p>
            </div>
            <span id="customer-pending-count" class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                {{ $customerApplications->count() }} Menunggu
            </span>
        </div>

        <div id="customer-applications-list" class="bg-slate-900/80 border border-slate-700/60 rounded-2xl overflow-hidden">
            @forelse($customerApplications as $customerApplicant)
                <div data-applicant-row="customer-{{ $customerApplicant->id }}" class="p-5 border-b border-slate-800 last:border-b-0 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <div class="font-bold text-white">
                            {{ $customerApplicant->name }}
                            <span class="text-xs text-blue-300 uppercase">{{ $customerApplicant->role }}</span>
                        </div>
                        <div class="text-sm text-slate-400">{{ $customerApplicant->email }} · {{ $customerApplicant->phone ?? '-' }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Terdaftar: {{ $customerApplicant->created_at?->format('d M Y H:i') ?? '-' }}</div>
                        <div class="text-xs text-emerald-400 mt-1">Email terverifikasi</div>
                    </div>
                    <div class="flex gap-2">
                        <form data-approval-form method="POST" action="{{ route('owner.customer-applications.update', $customerApplicant, false) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="approval_status" value="approved">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition">Setujui</button>
                        </form>
                        <form data-approval-form method="POST" action="{{ route('owner.customer-applications.update', $customerApplicant, false) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="approval_status" value="rejected">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-600 text-white text-sm font-semibold transition">Tolak</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400">Belum ada pendaftar pelanggan yang menunggu persetujuan.</div>
            @endforelse
        </div>
    </div>

    <!-- Seksi Pendaftar Karyawan Lama (Bila Ada) -->
    <div>
        <div class="flex items-center justify-between mb-2">
            <div>
                <h2 class="text-base font-bold text-white">Persetujuan Pendaftar Karyawan</h2>
                <p class="text-xs text-slate-400">Tinjau pendaftar karyawan yang menunggu persetujuan Owner</p>
            </div>
            <span id="staff-pending-count" class="px-2.5 py-1 rounded-full text-xs font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">
                {{ $applications->count() }} Menunggu
            </span>
        </div>

        <div id="staff-applications-list" class="bg-slate-900/80 border border-slate-700/60 rounded-2xl overflow-hidden">
            @forelse($applications as $applicant)
                <div data-applicant-row="staff-{{ $applicant->id }}" class="p-5 border-b border-slate-800 last:border-b-0 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <div class="font-bold text-white">
                            {{ $applicant->name }}
                            <span class="text-xs text-blue-300 uppercase">{{ $applicant->role }}</span>
                        </div>
                        <div class="text-sm text-slate-400">{{ $applicant->email }} · {{ $applicant->phone ?? '-' }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Terdaftar: {{ $applicant->created_at?->format('d M Y H:i') ?? '-' }}</div>
                        <div class="text-xs text-emerald-400 mt-1">Email terverifikasi</div>
                    </div>
                    <div class="flex gap-2">
                        <form data-approval-form method="POST" action="{{ route('owner.staff-applications.update', $applicant, false) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="approval_status" value="approved">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition">Setujui</button>
                        </form>
                        <form data-approval-form method="POST" action="{{ route('owner.staff-applications.update', $applicant, false) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="approval_status" value="rejected">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-600 text-white text-sm font-semibold transition">Tolak</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400">Belum ada pendaftar karyawan yang menunggu persetujuan.</div>
            @endforelse
        </div>
    </div>
</div>

<script>
    (function () {
        const root = document.getElementById('owner-approvals-root');
        if (!root) return;

        const pollUrl = root.getAttribute('data-poll-url');
        const pollInterval = Number(root.getAttribute('data-poll-interval')) || 5000;
        const customerListEl = document.getElementById('customer-applications-list');
        const staffListEl = document.getElementById('staff-applications-list');
        const customerCountEl = document.getElementById('customer-pending-count');
        const staffCountEl = document.getElementById('staff-pending-count');
        const noticeEl = document.getElementById('approval-inline-notice');

        const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[c]));

        let lastCustomerSig = null;
        let lastStaffSig = null;
        let isPolling = false;
        let noticeTimer = null;

        function showNotice(text) {
            if (!noticeEl) return;
            noticeEl.textContent = text;
            noticeEl.classList.remove('hidden');
            if (noticeTimer) clearTimeout(noticeTimer);
            noticeTimer = setTimeout(() => {
                noticeEl.classList.add('hidden');
            }, 4000);
        }

        function buildRowsHtml(items, prefix, emptyMessage) {
            if (!Array.isArray(items) || items.length === 0) {
                return `<div class="p-8 text-center text-slate-400">${esc(emptyMessage)}</div>`;
            }

            const csrf = esc(getCsrfToken());

            return items.map((item) => `
                <div data-applicant-row="${esc(prefix)}-${esc(item.id)}" class="p-5 border-b border-slate-800 last:border-b-0 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <div class="font-bold text-white">
                            ${esc(item.name)}
                            <span class="text-xs text-blue-300 uppercase">${esc(item.role)}</span>
                        </div>
                        <div class="text-sm text-slate-400">${esc(item.email)} · ${esc(item.phone || '-')}</div>
                        <div class="text-xs text-slate-500 mt-0.5">Terdaftar: ${esc(item.registered_at || '-')}</div>
                        <div class="text-xs text-emerald-400 mt-1">Email terverifikasi</div>
                    </div>
                    <div class="flex gap-2">
                        <form data-approval-form method="POST" action="${esc(item.action_url)}">
                            <input type="hidden" name="_token" value="${csrf}">
                            <input type="hidden" name="_method" value="PATCH">
                            <input type="hidden" name="approval_status" value="approved">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition">Setujui</button>
                        </form>
                        <form data-approval-form method="POST" action="${esc(item.action_url)}">
                            <input type="hidden" name="_token" value="${csrf}">
                            <input type="hidden" name="_method" value="PATCH">
                            <input type="hidden" name="approval_status" value="rejected">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-600 text-white text-sm font-semibold transition">Tolak</button>
                        </form>
                    </div>
                </div>
            `).join('');
        }

        function renderLists(data) {
            const customers = Array.isArray(data?.customer_applications) ? data.customer_applications : [];
            const staff = Array.isArray(data?.staff_applications) ? data.staff_applications : [];

            const nextCustomerSig = JSON.stringify(customers);
            if (customerListEl && nextCustomerSig !== lastCustomerSig) {
                lastCustomerSig = nextCustomerSig;
                customerListEl.innerHTML = buildRowsHtml(
                    customers,
                    'customer',
                    'Belum ada pendaftar pelanggan yang menunggu persetujuan.'
                );
                if (customerCountEl) {
                    customerCountEl.textContent = `${customers.length} Menunggu`;
                }
            }

            const nextStaffSig = JSON.stringify(staff);
            if (staffListEl && nextStaffSig !== lastStaffSig) {
                lastStaffSig = nextStaffSig;
                staffListEl.innerHTML = buildRowsHtml(
                    staff,
                    'staff',
                    'Belum ada pendaftar karyawan yang menunggu persetujuan.'
                );
                if (staffCountEl) {
                    staffCountEl.textContent = `${staff.length} Menunggu`;
                }
            }
        }

        async function pollApprovals() {
            if (!pollUrl || isPolling) return;
            isPolling = true;
            try {
                const res = await fetch(pollUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                if (!res.ok) return;

                const json = await res.json();
                if (json?.status === 'success' && json.data) {
                    renderLists(json.data);
                }
            } catch (_) {
                // Abaikan gangguan jaringan sementara agar polling berikutnya tetap jalan tanpa error console
            } finally {
                isPolling = false;
            }
        }

        // Event delegation agar tombol Setujui/Tolak selalu aktif setelah daftar di-render ulang
        root.addEventListener('submit', async function (event) {
            const form = event.target.closest('form[data-approval-form]');
            if (!form) return;

            event.preventDefault();

            const row = form.closest('[data-applicant-row]');
            if (row) {
                row.classList.add('opacity-50', 'pointer-events-none');
            }

            const statusValue = form.querySelector('input[name="approval_status"]')?.value;

            try {
                const formData = new FormData(form);
                formData.set('_token', getCsrfToken());

                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData,
                    credentials: 'same-origin'
                });

                if (res.ok) {
                    if (row) {
                        row.remove();
                    }
                    lastCustomerSig = null;
                    lastStaffSig = null;
                    showNotice(statusValue === 'approved'
                        ? 'Pendaftar berhasil disetujui dan kini dapat login.'
                        : 'Pendaftar telah ditolak.');
                    await pollApprovals();
                } else if (row) {
                    row.classList.remove('opacity-50', 'pointer-events-none');
                }
            } catch (_) {
                if (row) {
                    row.classList.remove('opacity-50', 'pointer-events-none');
                }
            }
        });

        setInterval(pollApprovals, pollInterval);
    })();
</script>
@endsection
