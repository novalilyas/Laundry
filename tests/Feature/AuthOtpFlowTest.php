<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthOtpFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_pages_reject_the_other_account_type_only_after_valid_credentials(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_PELANGGAN, 'password' => Hash::make('password')]);
        $staff = User::factory()->create(['role' => User::ROLE_KASIR, 'password' => Hash::make('password')]);

        $this->from('/login')->post('/login', ['email' => $staff->email, 'password' => 'wrong-pass'])
            ->assertSessionHasErrors(['email' => 'Kombinasi email dan password tidak sesuai dengan catatan kami.']);
        $this->from('/login')->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun ini milik karyawan. Silakan gunakan halaman login karyawan.']);
        $this->from('/karyawan/login')->post('/karyawan/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun ini milik pelanggan. Silakan gunakan halaman login pelanggan.']);
    }

    public function test_customer_registration_requires_and_accepts_hashed_otp(): void
    {
        Mail::fake();
        $this->post('/register', [
            'name' => 'Pelanggan Baru', 'email' => 'baru@example.test', 'phone' => '081234567890',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'address' => 'Jakarta',
        ])->assertRedirect(route('otp.show'));

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertSame('approved', $user->approval_status);
        $this->assertDatabaseHas('customers', ['user_id' => $user->id]);

        $code = null;
        Mail::assertQueued(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->code !== '';
        });
        $this->assertNotSame($code, $user->emailOtp->otp_hash);
        $this->assertTrue(Hash::check($code, $user->emailOtp->otp_hash));

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->post('/verifikasi-email', ['otp' => $code])->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($user->fresh());
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_existing_unverified_account_without_an_otp_record_can_still_login(): void
    {
        $legacy = User::factory()->unverified()->create([
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->post('/login', ['email' => $legacy->email, 'password' => 'password'])
            ->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($legacy);
    }

    public function test_employee_registration_whitelists_roles_and_requires_owner_approval(): void
    {
        Mail::fake();
        $base = [
            'name' => 'Staff Baru', 'email' => 'staff@example.test', 'phone' => '081234567890',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ];
        $this->from('/karyawan/register')->post('/karyawan/register', $base + ['role' => 'owner'])
            ->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'staff@example.test']);

        $this->post('/karyawan/register', $base + ['role' => 'petugas'])->assertRedirect(route('otp.show'));
        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $this->assertSame('pending', $staff->approval_status);

        $code = null;
        Mail::assertQueued(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });
        $this->post('/verifikasi-email', ['otp' => $code])->assertRedirect(route('karyawan.login'));
        $this->post('/karyawan/login', ['email' => $staff->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $owner = User::factory()->create(['role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->actingAs($owner)->get(route('owner.staff-applications.index'))->assertOk()->assertSee('Staff Baru');
        $this->patch(route('owner.staff-applications.update', $staff), ['approval_status' => 'approved'])
            ->assertSessionHas('success');
        $this->assertSame('approved', $staff->fresh()->approval_status);
    }

    public function test_otp_expires_and_five_wrong_attempts_block_verification(): void
    {
        Mail::fake();
        $this->post('/register', [
            'name' => 'Pelanggan OTP', 'email' => 'otp@example.test', 'phone' => '081234567890',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('otp.show'));
        $user = User::where('email', 'otp@example.test')->firstOrFail();
        $code = null;
        Mail::assertQueued(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/verifikasi-email', ['otp' => '000000'])->assertSessionHasErrors('otp');
        }
        $this->travel(61)->seconds();
        $this->post('/verifikasi-email', ['otp' => $code])->assertSessionHasErrors('otp');
        $this->assertSame(5, $user->emailOtp->fresh()->attempts);

        $user->emailOtp->update(['attempts' => 0, 'expires_at' => now()->subSecond()]);
        $this->post('/verifikasi-email', ['otp' => $code])->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_obeys_cooldown_and_replaces_previous_otp(): void
    {
        Mail::fake();
        $this->post('/register', [
            'name' => 'Pelanggan Resend', 'email' => 'resend@example.test', 'phone' => '081234567890',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('otp.show'));
        $user = User::where('email', 'resend@example.test')->firstOrFail();
        $oldHash = $user->emailOtp->otp_hash;
        $oldCode = null;
        Mail::assertQueued(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$oldCode) {
            $oldCode = $mail->code;

            return true;
        });
        $this->post('/verifikasi-email/kirim-ulang')->assertSessionHasErrors('otp');

        $this->travel(61)->seconds();
        $this->post('/verifikasi-email/kirim-ulang')->assertSessionHas('success');
        $this->assertNotSame($oldHash, $user->emailOtp->fresh()->otp_hash);
        $this->assertSame(0, $user->emailOtp->fresh()->attempts);
        $newCode = null;
        Mail::assertQueued(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$newCode, $oldCode) {
            if ($mail->code === $oldCode) {
                return false;
            }

            $newCode = $mail->code;

            return true;
        });
        $this->post('/verifikasi-email', ['otp' => $oldCode])->assertSessionHasErrors('otp');
        $this->post('/verifikasi-email', ['otp' => $newCode])->assertRedirect(route('pelanggan.dashboard'));
    }
}
