<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationOtpMail;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return view('auth.login');
    }

    public function showEmployeeLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return view('auth.karyawan-login');
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->authenticate($request, false);
    }

    public function employeeLogin(Request $request): RedirectResponse
    {
        return $this->authenticate($request, true);
    }

    private function authenticate(Request $request, bool $employee): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => 'Kombinasi email dan password tidak sesuai dengan catatan kami.',
            ]);
        }

        $isEmployee = in_array($user->role, [User::ROLE_OWNER, User::ROLE_KASIR, User::ROLE_PETUGAS], true);
        if ($isEmployee !== $employee) {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => $employee
                    ? 'Akun ini milik pelanggan. Silakan gunakan halaman login pelanggan.'
                    : 'Akun ini milik karyawan. Silakan gunakan halaman login karyawan.',
            ]);
        }

        if (! $user->is_active) {
            return back()->withErrors(['email' => 'Akun Anda dinonaktifkan. Silakan hubungi manajemen Klean Glass Laundry.']);
        }

        if ($user->emailOtp()->whereNull('verified_at')->exists()) {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => 'Email belum diverifikasi. Masukkan kode OTP yang dikirim saat pendaftaran.',
            ]);
        }

        if ($user->approval_status === 'pending') {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => $isEmployee
                    ? 'Email terverifikasi. Akun karyawan Anda masih menunggu persetujuan Owner.'
                    : 'Email terverifikasi. Akun pelanggan Anda masih menunggu persetujuan Kasir atau Owner.',
            ]);
        }

        if ($user->approval_status === 'rejected') {
            return back()->withInput($request->only('email', 'remember'))->withErrors([
                'email' => $isEmployee
                    ? 'Pendaftaran akun karyawan Anda ditolak oleh Owner.'
                    : 'Pendaftaran akun pelanggan Anda ditolak oleh Kasir atau Owner.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectBasedOnRole($user->role)
            ->with('success', 'Selamat datang kembali, '.$user->name.'!');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        return $this->createAccount($request, User::ROLE_PELANGGAN);
    }

    private function createAccount(Request $request, string $role): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
        if ($role === User::ROLE_PELANGGAN) {
            $rules['address'] = ['nullable', 'string', 'max:500'];
        } else {
            $rules['role'] = ['required', 'string', 'in:kasir,petugas'];
        }

        $validated = $request->validate($rules);
        $accountRole = $role === User::ROLE_PELANGGAN ? User::ROLE_PELANGGAN : $validated['role'];

        try {
            DB::transaction(function () use ($validated, $accountRole, &$user) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'password' => Hash::make($validated['password']),
                    'role' => $accountRole,
                    'is_active' => true,
                    'approval_status' => 'pending',
                ]);

                if ($accountRole === User::ROLE_PELANGGAN) {
                    Customer::create([
                        'user_id' => $user->id,
                        'name' => $user->name,
                        'phone' => $user->phone,
                        'address' => $validated['address'] ?? null,
                    ]);
                }

                $this->issueOtp($user);
            });
        } catch (\Throwable $e) {
            Log::error('Registration Error: '.$e->getMessage());

            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->with('error', 'Terjadi kesalahan sistem saat memproses registrasi. Silakan coba kembali.');
        }

        $request->session()->put('pending_otp_user_id', $user->id);

        return redirect()->route('otp.show')->with('success', 'Kode OTP 6 digit telah dikirim ke email Anda. Kode berlaku selama 5 menit.');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        $user = User::find($request->session()->get('pending_otp_user_id'));
        if (! $user) {
            return redirect()->route('register')->with('error', 'Silakan daftar terlebih dahulu untuk menerima kode OTP.');
        }

        return view('auth.verify-otp', compact('user'));
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate(['otp' => ['required', 'digits:6']]);
        $user = User::find($request->session()->get('pending_otp_user_id'));
        $otp = $user?->emailOtp;

        if (! $user || ! $otp || $otp->verified_at || $otp->expires_at->isPast() || $otp->attempts >= 5) {
            return back()->withErrors(['otp' => 'Kode OTP tidak berlaku. Silakan kirim ulang kode.']);
        }

        if (! Hash::check($request->string('otp')->toString(), $otp->otp_hash)) {
            $otp->increment('attempts');

            return back()->withErrors(['otp' => $otp->attempts >= 5
                ? 'Batas percobaan tercapai. Silakan kirim ulang kode OTP.'
                : 'Kode OTP tidak sesuai.']);
        }

        DB::transaction(function () use ($user, $otp) {
            $otp->update(['verified_at' => now()]);
            $user->update(['email_verified_at' => now()]);
        });
        $request->session()->forget('pending_otp_user_id');

        if ($user->role === User::ROLE_PELANGGAN) {
            if ($user->approval_status === 'approved') {
                Auth::login($user);
                $request->session()->regenerate();

                return redirect()->route('pelanggan.dashboard')->with('success', 'Email berhasil diverifikasi. Selamat datang di Klean Glass Laundry.');
            }

            return redirect()->route('login')->with('success', 'Email berhasil diverifikasi. Akun pelanggan Anda sedang menunggu persetujuan Kasir atau Owner.');
        }

        return redirect()->route('karyawan.login')->with('success', 'Email berhasil diverifikasi. Akun menunggu persetujuan Owner.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = User::find($request->session()->get('pending_otp_user_id'));
        if (! $user) {
            return redirect()->route('register')->with('error', 'Silakan daftar terlebih dahulu untuk menerima kode OTP.');
        }

        $otp = $user->emailOtp;
        if ($otp && $otp->last_sent_at && now()->lt($otp->last_sent_at->addSeconds(60))) {
            return back()->withErrors(['otp' => 'Tunggu 60 detik sebelum meminta kode OTP baru.']);
        }

        $this->issueOtp($user);

        return back()->with('success', 'Kode OTP baru telah dikirim. Kode sebelumnya tidak berlaku.');
    }

    private function issueOtp(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        $user->emailOtp()->updateOrCreate([], [
            'otp_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
            'verified_at' => null,
        ]);

        Mail::to($user->email)->queue(new RegistrationOtpMail($user->name, $code));
    }

    public function logout(Request $request): RedirectResponse
    {
        $role = Auth::user()?->role;
        $isEmployee = in_array($role, [User::ROLE_OWNER, User::ROLE_KASIR, User::ROLE_PETUGAS], true);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $targetRoute = $isEmployee ? 'karyawan.login' : 'login';

        return redirect()->route($targetRoute)->with('success', 'Anda telah berhasil logout.');
    }

    protected function redirectBasedOnRole(string $role): RedirectResponse
    {
        return match ($role) {
            User::ROLE_OWNER => redirect()->route('owner.dashboard'),
            User::ROLE_KASIR => redirect()->route('kasir.dashboard'),
            User::ROLE_PETUGAS => redirect()->route('petugas.dashboard'),
            User::ROLE_PELANGGAN => redirect()->route('pelanggan.dashboard'),
            default => redirect()->route('login'),
        };
    }
}
