<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $username, string $role, bool $active = true): User
    {
        return User::query()->create([
            'username' => $username,
            'name' => ucfirst($role).' Uji',
            'email' => $username.'@ujmk.ac.id',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    public function test_guest_is_redirected_from_dashboards_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/dosen/dashboard')->assertRedirect('/login');
        $this->get('/mahasiswa/dashboard')->assertRedirect('/login');
    }

    public function test_password_is_stored_as_hash_not_plaintext(): void
    {
        $user = $this->makeUser('admin_test', User::ROLE_ADMIN);

        $this->assertNotSame('Password123!', $user->password);
        $this->assertTrue(Hash::check('Password123!', $user->password));
    }

    public function test_each_role_redirects_to_own_dashboard_after_login(): void
    {
        $this->makeUser('adm01', User::ROLE_ADMIN);
        $this->post('/login', ['username' => 'adm01', 'password' => 'Password123!'])
            ->assertRedirect('/admin/dashboard');
        $this->post('/logout');

        $this->makeUser('dsn01', User::ROLE_DOSEN);
        $this->post('/login', ['username' => 'dsn01', 'password' => 'Password123!'])
            ->assertRedirect('/dosen/dashboard');
        $this->post('/logout');

        $this->makeUser('mhs01', User::ROLE_MAHASISWA);
        $this->post('/login', ['username' => 'mhs01', 'password' => 'Password123!'])
            ->assertRedirect('/mahasiswa/dashboard');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->makeUser('adm02', User::ROLE_ADMIN);

        $this->from('/login')
            ->post('/login', ['username' => 'adm02', 'password' => 'SalahTotal'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $this->makeUser('nonaktif_uji', User::ROLE_MAHASISWA, false);

        $this->from('/login')
            ->post('/login', ['username' => 'nonaktif_uji', 'password' => 'Password123!'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_role_access_is_enforced_server_side(): void
    {
        $mahasiswa = $this->makeUser('mhs_rbac', User::ROLE_MAHASISWA);
        $this->actingAs($mahasiswa)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/dosen/dashboard')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/mahasiswa/dashboard')->assertOk();

        $dosen = $this->makeUser('dsn_rbac', User::ROLE_DOSEN);
        $this->actingAs($dosen)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($dosen)->get('/dosen/dashboard')->assertOk();

        $admin = $this->makeUser('adm_rbac', User::ROLE_ADMIN);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_logout_invalidates_session(): void
    {
        $user = $this->makeUser('mhs_out', User::ROLE_MAHASISWA);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/mahasiswa/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_change_password(): void
    {
        $user = $this->makeUser('mhs_pw', User::ROLE_MAHASISWA);

        $this->actingAs($user)
            ->put('/password', [
                'current_password' => 'Password123!',
                'password' => 'BaruAman2026',
                'password_confirmation' => 'BaruAman2026',
            ])
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('BaruAman2026', $user->password));
    }
}
