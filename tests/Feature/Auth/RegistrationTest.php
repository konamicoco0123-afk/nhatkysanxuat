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

        $response->assertOk()->assertSee('Tên nông hộ');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'farm_name' => 'Nông hộ thử nghiệm',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('farmer', $user->role);
        $this->assertNotNull($user->farm_id);
        $this->assertDatabaseHas('farms', [
            'id' => $user->farm_id,
            'name' => 'Nông hộ thử nghiệm',
        ]);

        $this->get(route('farmer.plots.index'))->assertOk();
    }

    public function test_registration_requires_a_farm_name_before_creating_records(): void
    {
        $this->from('/register')
            ->post('/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['farm_name' => 'tên nông hộ là bắt buộc.']);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('farms', 0);
    }
}
