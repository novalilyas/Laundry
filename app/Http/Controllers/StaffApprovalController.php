<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffApprovalController extends Controller
{
    public function index(): View
    {
        $applications = User::whereIn('role', [User::ROLE_KASIR, User::ROLE_PETUGAS])
            ->where('approval_status', 'pending')
            ->whereNotNull('email_verified_at')
            ->orderBy('created_at')
            ->get();

        return view('owner.karyawan.pendaftar', compact('applications'));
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
}
