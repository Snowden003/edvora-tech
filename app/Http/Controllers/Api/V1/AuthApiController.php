<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Auth\EmailOtpController;
use App\Mail\PasswordResetCode as PasswordResetCodeMail;
use App\Mail\WelcomeStudent;
use App\Models\EmailVerificationCode;
use App\Models\PasswordResetCode;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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

        try {
            Mail::to($user->email)->send(new WelcomeStudent($user));
        } catch (\Throwable $e) {
            // Welcome mail must not block registration in local/dev environments.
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

    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'لطفاً ایمیل خود را وارد کنید.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
        ]);

        if ($validator->fails()) {
            return $this->fail('لطفاً ایمیل معتبر وارد کنید.', 422, $validator->errors()->toArray());
        }

        $email = Str::lower(trim($validator->validated()['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // Always answer with the same message so account existence is not leaked.
        if ($user && $user->role === 'student' && $user->status !== 'banned') {
            PasswordResetCode::where('user_id', $user->id)->delete();

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            PasswordResetCode::create([
                'user_id' => $user->id,
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes(10),
            ]);

            try {
                Mail::to($user->email)->send(new PasswordResetCodeMail($user, $code));
            } catch (\Throwable $e) {
                // Mail delivery must not block the reset request in local/dev.
                report($e);
            }
        }

        return $this->ok(
            null,
            'اگر این ایمیل در سیستم ثبت شده باشد، کد بازیابی برای شما ارسال می‌شود.',
        );
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ], [
            'email.required' => 'لطفاً ایمیل خود را وارد کنید.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'code.required' => 'لطفاً کد بازیابی را وارد کنید.',
            'code.digits' => 'کد بازیابی باید ۶ رقم باشد.',
            'password.required' => 'لطفاً رمز عبور جدید را وارد کنید.',
            'password.confirmed' => 'تکرار رمز عبور مطابقت ندارد.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
        ]);

        if ($validator->fails()) {
            return $this->fail('اطلاعات وارد شده معتبر نیست.', 422, $validator->errors()->toArray());
        }

        $validated = $validator->validated();
        $email = Str::lower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        $invalidCode = fn () => $this->fail(
            'کد بازیابی نادرست یا منقضی شده است.',
            422,
            ['code' => ['کد بازیابی نادرست یا منقضی شده است.']],
        );

        if (! $user || $user->role !== 'student' || $user->status === 'banned') {
            return $invalidCode();
        }

        $record = PasswordResetCode::where('user_id', $user->id)->latest()->first();

        if (! $record) {
            return $invalidCode();
        }

        if ($record->isExpired()) {
            PasswordResetCode::where('user_id', $user->id)->delete();

            return $this->fail(
                'کد بازیابی منقضی شده است. لطفاً کد جدید دریافت کنید.',
                422,
                ['code' => ['کد بازیابی منقضی شده است. لطفاً کد جدید دریافت کنید.']],
            );
        }

        if (! Hash::check($validated['code'], $record->code)) {
            return $invalidCode();
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        PasswordResetCode::where('user_id', $user->id)->delete();
        $user->tokens()->delete();

        event(new PasswordReset($user));

        return $this->ok(null, 'رمز عبور با موفقیت تغییر کرد. اکنون می‌توانید وارد شوید.');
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
