<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsernameAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_choose_username_during_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'Zahra Ahmadi',
            'username' => 'Zahra_Ahmadi',
            'email' => 'zahra@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'zahra@example.com',
            'username' => 'zahra_ahmadi',
        ]);
    }

    public function test_user_can_login_with_username(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'username' => 'login_user',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'login_user',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_user_can_still_login_with_email(): void
    {
        $user = User::factory()->create(['username' => 'email_user']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
    }

    public function test_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'taken_name']);

        $this->post('/register', [
            'name' => 'Another User',
            'username' => 'taken_name',
            'email' => 'another@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_can_update_username_from_profile(): void
    {
        $user = User::factory()->create(['username' => 'old_name']);

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'username' => 'New_Name',
            'email' => $user->email,
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $this->assertSame('new_name', $user->refresh()->username);
    }

    public function test_api_login_accepts_username(): void
    {
        User::factory()->create([
            'email' => 'mobile@example.com',
            'username' => 'mobile_user',
            'password' => bcrypt('secret123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'username' => 'mobile_user',
            'password' => 'secret123',
        ])->assertOk()
            ->assertJsonPath('data.user.username', 'mobile_user');
    }
}
