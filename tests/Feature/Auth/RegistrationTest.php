<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Rejoignez EventFlow');
    }

    public function test_new_customer_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Yassine Alami',
            'email' => 'yassine@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role' => 'customer',
            'phone' => '+212 611 223 344',
            'terms' => '1',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'yassine@example.com',
            'role' => 'customer',
            'is_active' => true,
        ]);
        $response->assertRedirect('/');
    }

    public function test_new_organizer_can_register_and_redirects_to_organizer_dashboard(): void
    {
        $response = $this->post('/register', [
            'name' => 'Festival Prod',
            'email' => 'contact@festivalprod.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role' => 'organizer',
            'terms' => '1',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'contact@festivalprod.com',
            'role' => 'organizer',
        ]);
        $response->assertRedirect(route('organizer.dashboard'));
    }

    public function test_cannot_register_with_existing_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->post('/register', [
            'name' => 'Another User',
            'email' => 'existing@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role' => 'customer',
            'terms' => '1',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_cannot_register_without_accepting_terms(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role' => 'customer',
        ]);

        $response->assertSessionHasErrors('terms');
        $this->assertGuest();
    }
}
