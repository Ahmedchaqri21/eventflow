<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_customer_space(): void
    {
        $response = $this->get('/customer/orders');

        $response->assertRedirect('/login');
    }

    public function test_guest_is_redirected_to_login_from_organizer_dashboard(): void
    {
        $response = $this->get('/organizer/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_customer_cannot_access_organizer_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $response = $this->actingAs($customer)->get('/organizer/dashboard');

        $response->assertStatus(403);
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $response = $this->actingAs($customer)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    public function test_organizer_can_access_organizer_dashboard(): void
    {
        $organizer = User::factory()->create([
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $response = $this->actingAs($organizer)->get('/organizer/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Espace Organisateur');
    }

    public function test_organizer_cannot_access_admin_dashboard(): void
    {
        $organizer = User::factory()->create([
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $response = $this->actingAs($organizer)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee("Console d'Administration", false);
    }

    public function test_inactive_user_is_blocked_by_role_middleware(): void
    {
        $inactive = User::factory()->create([
            'role' => 'customer',
            'is_active' => false,
        ]);

        $response = $this->actingAs($inactive)->get('/customer/orders');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
