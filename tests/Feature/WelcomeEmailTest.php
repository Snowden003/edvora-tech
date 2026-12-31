<?php

namespace Tests\Feature;

use App\Mail\WelcomeStudent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WelcomeEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_registration_sends_welcome_email_with_chosen_username(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Zahra Ahmadi',
            'username' => 'zahra_ahmadi',
            'email' => 'zahra@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'zahra@example.com')->firstOrFail();

        Mail::assertSent(WelcomeStudent::class, function (WelcomeStudent $mail) use ($user) {
            $html = $mail->render();

            return $mail->hasTo($user->email)
                && $mail->user->is($user)
                && str_contains($html, '@zahra_ahmadi')
                && str_contains($html, 'Zahra Ahmadi');
        });
    }

    public function test_web_registration_sends_welcome_email_with_generated_username(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'Ali Reza',
            'email' => 'ali.reza@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'ali.reza@example.com')->firstOrFail();
        $this->assertNotEmpty($user->username);

        Mail::assertSent(WelcomeStudent::class, function (WelcomeStudent $mail) use ($user) {
            $html = $mail->render();

            return $mail->hasTo($user->email)
                && $mail->user->username === $user->username
                && str_contains($html, '@' . $user->username);
        });
    }

    public function test_api_registration_sends_welcome_email_with_username(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Mobile Student',
            'email' => 'mobile.student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $user = User::where('email', 'mobile.student@example.com')->firstOrFail();

        Mail::assertSent(WelcomeStudent::class, function (WelcomeStudent $mail) use ($user) {
            $html = $mail->render();

            return $mail->hasTo($user->email)
                && $mail->user->username === $user->username
                && str_contains($html, '@' . $user->username);
        });
    }
}
