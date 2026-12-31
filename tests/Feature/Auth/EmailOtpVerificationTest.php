<?php

namespace Tests\Feature\Auth;

use App\Mail\StudentEmailVerification;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailOtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_registration_gets_otp_and_is_redirected_to_verification(): void
    {
        Mail::fake();

        $this->post('/register', [
            'name' => 'New Student',
            'username' => 'new_student',
            'email' => 'new.student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('otp.show', absolute: false));

        $user = User::where('email', 'new.student@example.com')->firstOrFail();

        $this->assertFalse($user->hasVerifiedEmail());
        $code = EmailVerificationCode::where('user_id', $user->id)->firstOrFail();

        Mail::assertSent(StudentEmailVerification::class, function (StudentEmailVerification $mail) use ($user, $code) {
            return $mail->hasTo($user->email) && $mail->code === $code->code;
        });
    }

    public function test_unverified_student_cannot_access_protected_pages(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/student/dashboard')
            ->assertRedirect(route('otp.show'));

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect(route('otp.show'));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_student_login_redirects_to_otp_page(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create(['password' => bcrypt('password')]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('otp.show'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_student_can_verify_with_valid_otp_code(): void
    {
        $user = User::factory()->unverified()->create();
        EmailVerificationCode::create([
            'user_id' => $user->id,
            'code' => '123456',
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($user)
            ->post('/verify-otp', ['code' => '123456'])
            ->assertRedirect(route('student.dashboard'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);
    }

    public function test_student_cannot_verify_with_invalid_otp_code(): void
    {
        $user = User::factory()->unverified()->create();
        EmailVerificationCode::create([
            'user_id' => $user->id,
            'code' => '123456',
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($user)
            ->from('/verify-otp')
            ->post('/verify-otp', ['code' => '000000'])
            ->assertRedirect('/verify-otp')
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_api_blocks_unverified_student_until_otp_verified(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create();
        $token = $user->createToken('flutter-app')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email_verified', false);

        $this->withToken($token)
            ->getJson('/api/v1/enrollments')
            ->assertForbidden()
            ->assertJsonPath('success', false);

        EmailVerificationCode::create([
            'user_id' => $user->id,
            'code' => '654321',
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/auth/verify-otp', ['code' => '654321'])
            ->assertOk()
            ->assertJsonPath('data.email_verified', true);

        $this->withToken($token)
            ->getJson('/api/v1/enrollments')
            ->assertOk();
    }
}
