<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Auth\EmailOtpController;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AuthApiController extends ApiController
{
    public function register(Request $request): JsonResponse
    {
        $request->merge([
            'username' => User::normalizeUsername($request->input('username')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'] ?? User::generateUniqueUsername($validated['name'], $validated['email']),
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role' => 'student',
            'status' => 'active',
        ]);

        try {
            EmailOtpController::sendOtp($user);
        } catch (\Throwable $e) {
            // OTP mail must not block registration in local/dev environments.
            report($e);
        }

        $token = $user->createToken('flutter-app')->plainTextToken;

        return $this->ok([
            'user' => $this->userPayload($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'email_verified' => $user->hasVerifiedEmail(),
        ], 'Registered successfully. Please verify your email with the OTP code.', 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['nullable', 'required_without:username', 'string', 'max:255'],
            'username' => ['nullable', 'required_without:email', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $identifier = trim((string) ($validated['email'] ?? $validated['username']));
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $value = $field === 'username' ? User::normalizeUsername($identifier) : $identifier;

        $user = User::where($field, $value)->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return $this->fail('These credentials do not match our records.', 401, [
                $field => ['These credentials do not match our records.'],
            ]);
        }

        if (property_exists($user, 'status') && $user->status === 'banned') {
            return $this->fail('This account has been banned.', 403);
        }

        $device = $validated['device_name'] ?? $request->userAgent() ?? 'flutter-app';
        $token = $user->createToken($device)->plainTextToken;

        return $this->ok([
            'user' => $this->userPayload($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'email_verified' => $user->hasVerifiedEmail(),
        ], 'Logged in successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok($this->userPayload($request->user()));
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->ok($this->userPayload($user), 'Email already verified.');
        }

        $record = EmailVerificationCode::where('user_id', $user->id)
            ->where('code', $validated['code'])
            ->latest()
            ->first();

        if (! $record) {
            return $this->fail('The verification code is incorrect.', 422, [
                'code' => ['The verification code is incorrect.'],
            ]);
        }

        if ($record->isExpired()) {
            $record->delete();

            return $this->fail('The verification code has expired. Please request a new one.', 422, [
                'code' => ['The verification code has expired. Please request a new one.'],
            ]);
        }

        $user->markEmailAsVerified();
        $record->delete();

        return $this->ok($this->userPayload($user->fresh()), 'Email verified successfully.');
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->ok($this->userPayload($user), 'Email already verified.');
        }

        $recent = EmailVerificationCode::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMinute())
            ->exists();

        if ($recent) {
            return $this->fail('Please wait 1 minute before requesting another code.', 429);
        }

        try {
            EmailOtpController::sendOtp($user);
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->ok(null, 'A new verification code has been sent.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        return $this->ok(null, 'Logged out successfully.');
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->ok(null, 'Logged out from all devices.');
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'status' => $user->status,
            'avatar_url' => method_exists($user, 'publicAvatarUrl') ? $user->publicAvatarUrl() : $user->avatar,
            'bio' => $user->bio,
            'xp' => (int) ($user->xp ?? 0),
            'email_verified' => $user->hasVerifiedEmail(),
            'created_at' => $user->created_at?->toISOString(),
        ];
    }
}
