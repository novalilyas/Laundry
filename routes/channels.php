<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('operasional', function (User $user): bool {
    if (! $user->is_active || $user->approval_status !== 'approved') {
        return false;
    }

    if ($user->emailOtp()->whereNull('verified_at')->exists()) {
        return false;
    }

    return in_array($user->role, [
        User::ROLE_OWNER,
        User::ROLE_KASIR,
        User::ROLE_PETUGAS,
    ], true);
});

Broadcast::channel('pelanggan.{userId}', function (User $user, int|string $userId): bool {
    if (! $user->is_active || $user->approval_status !== 'approved') {
        return false;
    }

    if ($user->emailOtp()->whereNull('verified_at')->exists()) {
        return false;
    }

    return $user->role === User::ROLE_PELANGGAN && (int) $user->id === (int) $userId;
});
