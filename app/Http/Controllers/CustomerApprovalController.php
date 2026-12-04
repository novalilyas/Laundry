<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerApprovalController extends Controller
{
    public function update(Request $request, User $user): RedirectResponse
    {
        if (! Auth::check() || ! in_array(Auth::user()->role, [User::ROLE_OWNER, User::ROLE_KASIR], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'approval_status' => ['required', 'in:approved,rejected'],
        ]);

        if ($user->role !== User::ROLE_PELANGGAN
            || $user->approval_status !== 'pending'
            || ! $user->email_verified_at) {
            abort(404);
        }

        $user->update(['approval_status' => $validated['approval_status']]);

        $message = $validated['approval_status'] === 'approved'
            ? 'Pendaftar pelanggan '.$user->name.' disetujui dan dapat login.'
            : 'Pendaftar pelanggan '.$user->name.' ditolak.';

        return back()->with('success', $message);
    }
}
