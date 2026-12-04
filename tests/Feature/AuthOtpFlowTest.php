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
        $customer = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'approved',
            'password' => Hash::make('password'),
        ]);
        $staff = User::factory()->create([
            'role' => User::ROLE_KASIR,
            'is_active' => true,
            'approval_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->from('/login')->post('/login', ['email' => $staff->email, 'password' => 'wrong-pass'])
            ->assertSessionHasErrors(['email' => 'Kombinasi email dan password tidak sesuai dengan catatan kami.']);
        $this->from('/login')->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun ini milik karyawan. Silakan gunakan halaman login karyawan.']);
        $this->from('/karyawan/login')->post('/karyawan/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun ini milik pelanggan. Silakan gunakan halaman login pelanggan.']);
    }

    public function test_auth_pages_have_clean_headers_and_no_cross_role_links(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSeeText('Masuk sebagai Pelanggan')
            ->assertSeeText('Daftar Akun Baru')
            ->assertDontSeeText('Cek Resi')
            ->assertDontSeeText('Dashboard')
            ->assertDontSeeText('Login sebagai karyawan')
            ->assertDontSeeText('Daftar sebagai karyawan')
            ->assertDontSee(route('karyawan.login'), false);

        $this->get('/karyawan/login')
            ->assertOk()
            ->assertSeeText('Masuk sebagai Karyawan')
            ->assertDontSeeText('Cek Resi')
            ->assertDontSeeText('Login sebagai pelanggan')
            ->assertDontSeeText('Daftar sebagai pelanggan')
            ->assertDontSeeText('Daftar sebagai karyawan')
            ->assertDontSee(route('login'), false)
            ->assertDontSee(route('register'), false)
            ->assertDontSee('/karyawan/register', false);

        $this->get('/register')
            ->assertOk()
            ->assertSeeText('Daftar Sebagai Pelanggan')
            ->assertSeeText('Masuk di sini')
            ->assertDontSeeText('Cek Resi')
            ->assertDontSeeText('Dashboard')
            ->assertDontSeeText('Daftar sebagai karyawan')
            ->assertDontSeeText('Login sebagai karyawan')
            ->assertDontSee('/karyawan/register', false);
    }

    public function test_customer_registration_requires_hashed_otp_and_stays_pending_until_approved(): void
    {
        Mail::fake();
        $this->post('/register', [
            'name' => 'Pelanggan Baru',
            'email' => 'baru@example.test',
            'phone' => '081234567890',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'address' => 'Jakarta',
        ])->assertRedirect(route('otp.show'));

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertSame('pending', $user->approval_status);
        $this->assertDatabaseHas('customers', ['user_id' => $user->id]);

        $code = null;
        Mail::assertQueued(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->code !== '';
        });
        $this->assertNotSame($code, $user->emailOtp->otp_hash);
        $this->assertTrue(Hash::check($code, $user->emailOtp->otp_hash));

        // Ditolak sebelum OTP diverifikasi
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        // Setelah OTP diverifikasi, akun pelanggan tetap pending dan belum login
        $this->post('/verifikasi-email', ['otp' => $code])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame('pending', $user->fresh()->approval_status);

        // Mencoba login saat masih menunggu persetujuan ditolak dengan pesan jelas
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors([
                'email' => 'Email terverifikasi. Akun pelanggan Anda masih menunggu persetujuan Kasir atau Owner.',
            ]);
        $this->assertGuest();
    }

    public function test_kasir_and_owner_can_approve_or_reject_pending_customers_while_petugas_is_forbidden(): void
    {
        $kasir = User::factory()->create([
            'role' => User::ROLE_KASIR,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        $petugas = User::factory()->create([
            'role' => User::ROLE_PETUGAS,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $pendingByKasir = User::factory()->create([
            'name' => 'Calon Member Kasir',
            'email' => 'member-kasir@example.test',
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'pending',
            'email_verified_at' => now(),
            'password' => Hash::make('secret123'),
        ]);
        $pendingByOwner = User::factory()->create([
            'name' => 'Calon Member Owner',
            'email' => 'member-owner@example.test',
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'pending',
            'email_verified_at' => now(),
            'password' => Hash::make('secret123'),
        ]);
        $pendingRejected = User::factory()->create([
            'name' => 'Calon Member Tolak',
            'email' => 'member-tolak@example.test',
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'pending',
            'email_verified_at' => now(),
            'password' => Hash::make('secret123'),
        ]);

        // Petugas tidak diizinkan menyetujui pelanggan
        $this->actingAs($petugas)
            ->patch(route('kasir.customer-applications.update', $pendingByKasir), ['approval_status' => 'approved'])
            ->assertForbidden();
        $this->actingAs($petugas)
            ->patch(route('owner.customer-applications.update', $pendingByOwner), ['approval_status' => 'approved'])
            ->assertForbidden();
        $this->assertSame('pending', $pendingByKasir->fresh()->approval_status);

        // Kasir melihat daftar tunggu di dashboard & menyetujui pelanggan
        $this->actingAs($kasir)->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSeeText('Calon Member Kasir');
        $this->actingAs($kasir)
            ->patch(route('kasir.customer-applications.update', $pendingByKasir), ['approval_status' => 'approved'])
            ->assertSessionHas('success');
        $this->assertSame('approved', $pendingByKasir->fresh()->approval_status);

        // Kasir menolak pelanggan lain
        $this->actingAs($kasir)
            ->patch(route('kasir.customer-applications.update', $pendingRejected), ['approval_status' => 'rejected'])
            ->assertSessionHas('success');
        $this->assertSame('rejected', $pendingRejected->fresh()->approval_status);

        // Owner melihat daftar tunggu di dashboard & menyetujui pelanggan
        $this->actingAs($owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSeeText('Calon Member Owner');
        $this->actingAs($owner)
            ->patch(route('owner.customer-applications.update', $pendingByOwner), ['approval_status' => 'approved'])
            ->assertSessionHas('success');
        $this->assertSame('approved', $pendingByOwner->fresh()->approval_status);

        $this->post('/logout');
        $this->assertGuest();

        // Pelanggan yang disetujui Kasir bisa login
        $this->post('/login', ['email' => $pendingByKasir->email, 'password' => 'secret123'])
            ->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($pendingByKasir->fresh());

        $this->post('/logout');
        $this->assertGuest();

        // Pelanggan yang disetujui Owner bisa login
        $this->post('/login', ['email' => $pendingByOwner->email, 'password' => 'secret123'])
            ->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($pendingByOwner->fresh());

        $this->post('/logout');
        $this->assertGuest();

        // Pelanggan yang ditolak tidak bisa login
        $this->from('/login')->post('/login', ['email' => $pendingRejected->email, 'password' => 'secret123'])
            ->assertSessionHasErrors([
                'email' => 'Pendaftaran akun pelanggan Anda ditolak oleh Kasir atau Owner.',
            ]);
        $this->assertGuest();
    }

    public function test_existing_approved_customer_accounts_can_still_login(): void
    {
        $existingActive = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'approved',
            'email_verified_at' => now()->subMonth(),
            'password' => Hash::make('password'),
        ]);

        $this->post('/login', ['email' => $existingActive->email, 'password' => 'password'])
            ->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($existingActive);

        $this->post('/logout');
        $this->assertGuest();

        $legacyUnverifiedWithoutOtp = User::factory()->unverified()->create([
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->post('/login', ['email' => $legacyUnverifiedWithoutOtp->email, 'password' => 'password'])
            ->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($legacyUnverifiedWithoutOtp);
    }

    public function test_public_employee_registration_is_closed_and_owner_creates_active_staff_from_dashboard(): void
    {
        // Route /karyawan/register publik ditutup (404) untuk GET maupun POST
        $this->get('/karyawan/register')
            ->assertNotFound()
            ->assertDontSeeText('Daftar Sebagai Karyawan');

        $this->post('/karyawan/register', [
            'name' => 'Penyusup Staf',
            'email' => 'penyusup@example.test',
            'phone' => '081234567890',
            'role' => 'kasir',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@example.test']);

        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        // Dashboard Owner menampilkan form Tambah Karyawan & membatasi role hanya kasir/petugas
        $this->actingAs($owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSeeText('Tambah Karyawan');

        $this->actingAs($owner)->from(route('owner.dashboard'))->post(route('owner.karyawan.store'), [
            'name' => 'Owner Palsu',
            'email' => 'owner-baru@example.test',
            'phone' => '081200001234',
            'role' => 'owner',
            'password' => 'secret123',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'owner-baru@example.test']);

        $this->actingAs($owner)->from(route('owner.dashboard'))->post(route('owner.karyawan.store'), [
            'name' => 'Kasir Baru Owner',
            'email' => 'kasir-baru@example.test',
            'phone' => '081200009999',
            'role' => 'kasir',
            'password' => 'secret123',
        ])->assertRedirect(route('owner.dashboard'))
            ->assertSessionHas('success');

        $createdKasir = User::where('email', 'kasir-baru@example.test')->firstOrFail();
        $this->assertTrue($createdKasir->is_active);
        $this->assertSame('approved', $createdKasir->approval_status);
        $this->assertNotNull($createdKasir->email_verified_at);

        // Persetujuan karyawan lama yang berstatus pending oleh Owner tetap berfungsi
        $legacyPendingStaff = User::factory()->create([
            'name' => 'Petugas Lama Pending',
            'email' => 'petugas-pending@example.test',
            'role' => User::ROLE_PETUGAS,
            'is_active' => true,
            'approval_status' => 'pending',
            'email_verified_at' => now(),
            'password' => Hash::make('secret123'),
        ]);
        $this->actingAs($owner)->get(route('owner.staff-applications.index'))
            ->assertOk()
            ->assertSeeText('Petugas Lama Pending');
        $this->actingAs($owner)
            ->patch(route('owner.staff-applications.update', $legacyPendingStaff), ['approval_status' => 'approved'])
            ->assertSessionHas('success');
        $this->assertSame('approved', $legacyPendingStaff->fresh()->approval_status);

        $this->post('/logout');
        $this->assertGuest();

        // Karyawan yang dibuat Owner langsung bisa login lewat /karyawan/login
        $this->post('/karyawan/login', ['email' => 'kasir-baru@example.test', 'password' => 'secret123'])
            ->assertRedirect(route('kasir.dashboard'));
        $this->assertAuthenticatedAs($createdKasir->fresh());
    }

    public function test_otp_expires_and_five_wrong_attempts_block_verification(): void
    {
        Mail::fake();
        $this->post('/register', [
            'name' => 'Pelanggan OTP',
            'email' => 'otp@example.test',
            'phone' => '081234567890',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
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
            'name' => 'Pelanggan Resend',
            'email' => 'resend@example.test',
            'phone' => '081234567890',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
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
        $this->post('/verifikasi-email', ['otp' => $newCode])->assertRedirect(route('login'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame('pending', $user->fresh()->approval_status);
    }

    public function test_owner_approval_polling_endpoint_is_owner_only_and_returns_safe_pending_lists(): void
    {
        $owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        $kasir = User::factory()->create([
            'role' => User::ROLE_KASIR,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        $petugas = User::factory()->create([
            'role' => User::ROLE_PETUGAS,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        $pelanggan = User::factory()->create([
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $pendingVerifiedCustomer = User::factory()->create([
            'name' => 'Pelanggan Pending Polling',
            'email' => 'poll-pending@example.test',
            'phone' => '081277778888',
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'pending',
            'email_verified_at' => now(),
            'password' => Hash::make('rahasia123'),
        ]);
        $pendingVerifiedCustomer->emailOtp()->create([
            'otp_hash' => Hash::make('654321'),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
            'verified_at' => now(),
        ]);

        // Belum verifikasi OTP tidak boleh masuk daftar persetujuan
        User::factory()->unverified()->create([
            'name' => 'Pelanggan Belum OTP',
            'email' => 'belum-otp@example.test',
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        $pendingVerifiedStaff = User::factory()->create([
            'name' => 'Staf Pending Polling',
            'email' => 'staf-poll@example.test',
            'phone' => '081266665555',
            'role' => User::ROLE_PETUGAS,
            'is_active' => true,
            'approval_status' => 'pending',
            'email_verified_at' => now(),
        ]);

        // Tamu, pelanggan, kasir, dan petugas wajib ditolak 403
        $this->get('/owner/pendaftar-karyawan/data')->assertForbidden();
        $this->getJson('/owner/pendaftar-karyawan/data')->assertForbidden();
        $this->actingAs($pelanggan)->getJson('/owner/pendaftar-karyawan/data')->assertForbidden();
        $this->actingAs($kasir)->getJson('/owner/pendaftar-karyawan/data')->assertForbidden();
        $this->actingAs($petugas)->getJson('/owner/pendaftar-karyawan/data')->assertForbidden();

        // Halaman persetujuan Owner memiliki penanda polling 5 detik
        $this->actingAs($owner)->get(route('owner.staff-applications.index'))
            ->assertOk()
            ->assertSee('id="owner-approvals-root"', false)
            ->assertSee('data-poll-url="'.route('owner.staff-applications.data').'"', false)
            ->assertSee('data-poll-interval="5000"', false);

        // Endpoint mengembalikan daftar pending yang benar tanpa membocorkan password/hash/OTP
        $jsonResponse = $this->actingAs($owner)->getJson('/owner/pendaftar-karyawan/data');
        $jsonResponse->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data.customer_applications')
            ->assertJsonPath('data.customer_applications.0.name', 'Pelanggan Pending Polling')
            ->assertJsonPath('data.customer_applications.0.email', 'poll-pending@example.test')
            ->assertJsonPath('data.customer_applications.0.phone', '081277778888')
            ->assertJsonPath('data.customer_applications.0.role', 'pelanggan')
            ->assertJsonCount(1, 'data.staff_applications')
            ->assertJsonPath('data.staff_applications.0.id', $pendingVerifiedStaff->id)
            ->assertJsonPath('data.staff_applications.0.name', 'Staf Pending Polling');

        $rawContent = (string) $jsonResponse->getContent();
        $this->assertStringNotContainsString('password', $rawContent);
        $this->assertStringNotContainsString('remember_token', $rawContent);
        $this->assertStringNotContainsString('otp_hash', $rawContent);
        $this->assertStringNotContainsString($pendingVerifiedCustomer->password, $rawContent);
    }

    public function test_logout_redirects_employees_to_employee_login_and_customers_to_customer_login(): void
    {
        foreach ([User::ROLE_OWNER, User::ROLE_KASIR, User::ROLE_PETUGAS] as $employeeRole) {
            $employee = User::factory()->create([
                'email' => $employeeRole.'-logout@example.test',
                'role' => $employeeRole,
                'is_active' => true,
                'approval_status' => 'approved',
                'password' => Hash::make('secret123'),
            ]);

            $this->post('/karyawan/login', [
                'email' => $employee->email,
                'password' => 'secret123',
            ])->assertRedirect();
            $this->assertAuthenticatedAs($employee);

            $this->post('/logout')
                ->assertRedirect(route('karyawan.login'));
            $this->assertGuest();
        }

        $pelanggan = User::factory()->create([
            'email' => 'pelanggan-logout@example.test',
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'approved',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $pelanggan->email,
            'password' => 'secret123',
        ])->assertRedirect(route('pelanggan.dashboard'));
        $this->assertAuthenticatedAs($pelanggan);

        $this->post('/logout')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_customer_dashboard_removes_greetings_and_sidebar_tracking_while_keeping_employee_greetings(): void
    {
        $pelanggan = User::factory()->create([
            'name' => 'Rina Pelanggan',
            'email' => 'rina-dash@example.test',
            'role' => User::ROLE_PELANGGAN,
            'is_active' => true,
            'approval_status' => 'approved',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'email' => $pelanggan->email,
            'password' => 'secret123',
        ])->assertRedirect(route('pelanggan.dashboard'));

        $customerDash = $this->get(route('pelanggan.dashboard'));
        $customerDash->assertOk()
            ->assertSeeText('Cucian & Pesanan Saya')
            ->assertSeeText('Cucian Aktif Sedang Dikerjakan')
            ->assertSeeText('Riwayat Cucian Selesai')
            ->assertSeeText('Rina Pelanggan')
            ->assertSeeText('rina-dash@example.test')
            ->assertSee('/api/pelanggan/cucian-aktif', false)
            ->assertDontSeeText('Selamat datang kembali')
            ->assertDontSeeText('Halo,')
            ->assertDontSeeText('Auto-Refresh Live Polling')
            ->assertDontSeeText('Tracking Publik')
            ->assertDontSeeText('Tautan Eksternal');

        $this->post('/logout')->assertRedirect(route('login'));

        $kasir = User::factory()->create([
            'name' => 'Dimas Kasir',
            'email' => 'dimas-dash@example.test',
            'role' => User::ROLE_KASIR,
            'is_active' => true,
            'approval_status' => 'approved',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/karyawan/login', [
            'email' => $kasir->email,
            'password' => 'secret123',
        ])->assertRedirect(route('kasir.dashboard'));

        $this->get(route('kasir.dashboard'))
            ->assertOk()
            ->assertSeeText('Selamat datang kembali, Dimas Kasir!')
            ->assertSeeText('Tracking Publik')
            ->assertSeeText('Tautan Eksternal');
    }
}
