<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_when_accessing_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_guest_cannot_logout(): void
    {
        $response = $this->post('/admin/logout');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_login_page_can_be_rendered_with_no_store_header(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('Login Admin');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_admin_can_login_with_valid_username_and_password(): void
    {
        $admin = User::factory()->create([
            'username' => 'panitia_ketua',
            'password' => Hash::make('rahasia-aman-123'),
        ]);

        $response = $this->post('/admin/login', [
            'username' => 'panitia_ketua',
            'password' => 'rahasia-aman-123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'username' => 'panitia_ketua',
            'password' => Hash::make('rahasia-aman-123'),
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'username' => 'panitia_ketua',
            'password' => 'salah-password',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_authenticated_admin_can_access_dashboard_and_is_redirected_from_login(): void
    {
        $admin = User::factory()->create();
        Setting::current();

        $this->actingAs($admin)
            ->get('/admin/login')
            ->assertRedirect(route('admin.dashboard'));

        $dashboardResponse = $this->actingAs($admin)->get('/admin/dashboard');
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('Dashboard Admin');
        $this->assertStringContainsString('no-store', (string) $dashboardResponse->headers->get('Cache-Control'));
    }

    public function test_admin_can_logout_and_session_is_invalidated(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);
        $oldToken = session()->token();

        $response = $this->post('/admin/logout');

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->assertNotSame($oldToken, session()->token());
    }

    public function test_login_rate_limiter_blocks_excessive_attempts(): void
    {
        User::factory()->create([
            'username' => 'panitia_ketua',
            'password' => Hash::make('rahasia-aman-123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'username' => 'panitia_ketua',
                'password' => 'salah-password',
            ])->assertSessionHasErrors('username');
        }

        $this->post('/admin/login', [
            'username' => 'panitia_ketua',
            'password' => 'salah-password',
        ])->assertStatus(429);
    }
}
