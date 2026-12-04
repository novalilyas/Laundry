<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StaffApprovalController extends Controller
{
    public function index(): View
    {
        $applications = $this->pendingStaffQuery()->get();
        $customerApplications = $this->pendingCustomerQuery()->get();

        return view('owner.karyawan.pendaftar', compact('applications', 'customerApplications'));
    }

    public function data(): JsonResponse
    {
        $user = Auth::user();
        if (! $user
            || ! $user->is_active
            || in_array($user->approval_status, ['pending', 'rejected'], true)
            || $user->role !== User::ROLE_OWNER) {
            abort(403, 'Akses ditolak: Endpoint ini hanya untuk Owner.');
        }

        $staffApplications = $this->pendingStaffQuery()->get()->map(static fn (User $applicant): array => [
            'id' => $applicant->id,
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone' => $applicant->phone ?? '-',
            'role' => $applicant->role,
            'registered_at' => $applicant->created_at?->format('d M Y H:i') ?? '-',
            'action_url' => route('owner.staff-applications.update', $applicant, false),
        ])->values();

        $customerApplications = $this->pendingCustomerQuery()->get()->map(static fn (User $applicant): array => [
            'id' => $applicant->id,
            'name' => $applicant->name,
            'email' => $applicant->email,
            'phone' => $applicant->phone ?? '-',
            'role' => $applicant->role,
            'registered_at' => $applicant->created_at?->format('d M Y H:i') ?? '-',
            'action_url' => route('owner.customer-applications.update', $applicant, false),
        ])->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'staff_applications' => $staffApplications,
                'customer_applications' => $customerApplications,
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate(['approval_status' => ['required', 'in:approved,rejected']]);

        if (! in_array($user->role, [User::ROLE_KASIR, User::ROLE_PETUGAS], true)
            || $user->approval_status !== 'pending'
            || ! $user->email_verified_at) {
            abort(404);
        }

        $user->update(['approval_status' => $validated['approval_status']]);

        $message = $validated['approval_status'] === 'approved'
            ? 'Pendaftar karyawan disetujui dan dapat login.'
            : 'Pendaftar karyawan ditolak.';

        return back()->with('success', $message);
    }

    private function pendingStaffQuery()
    {
        return User::whereIn('role', [User::ROLE_KASIR, User::ROLE_PETUGAS])
            ->where('approval_status', 'pending')
            ->whereNotNull('email_verified_at')
            ->orderBy('created_at');
    }

    private function pendingCustomerQuery()
    {
        return User::with('customer')
            ->where('role', User::ROLE_PELANGGAN)
            ->where('approval_status', 'pending')
            ->whereNotNull('email_verified_at')
            ->orderBy('created_at');
    }
}
