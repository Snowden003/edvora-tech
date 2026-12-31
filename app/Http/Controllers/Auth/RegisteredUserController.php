<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Auth\EmailOtpController;
use App\Mail\WelcomeStudent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => User::normalizeUsername($request->input('username')),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'username.regex' => 'Username may only contain letters, numbers, underscores and dashes.',
            'username.unique' => 'This username is already taken.',
            'username.min' => 'Username must be at least 3 characters.',
            'username.max' => 'Username may not be longer than 30 characters.',
        ]);

        $username = $request->username ?: User::generateUniqueUsername($request->name, $request->email);

        $user = User::create([
            'name' => $request->name,
            'username' => $username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'student',
            'status' => 'active',
        ]);

        try {
            Mail::to($user->email)->send(new WelcomeStudent($user));
        } catch (\Throwable $e) {
            // Welcome mail must not block registration in local/dev environments.
            report($e);
        }

        Auth::login($user);

        // Check for teacher referral
        $refCode = session('teacher_referral_code') ?? $request->cookie('edvora_ref');
        if ($refCode) {
            $referral = \App\Models\TeacherReferral::with('course')->where('code', $refCode)->first();
            if ($referral) {
                \App\Models\TeacherReferralRecord::firstOrCreate([
                    'course_id' => $referral->course_id,
                    'user_id'   => $user->id,
                ], [
                    'teacher_referral_id' => $referral->id,
                    'teacher_id'          => $referral->teacher_id,
                    'status'              => 'registered',
                    'registered_at'       => now(),
                    'ip_address'          => $request->ip(),
                ]);

                \App\Http\Controllers\NotificationController::createStudentMessage(
                    $referral->teacher_id,
                    $user->name,
                    "{$user->name} joined Edvora using your invitation link for course '{$referral->course->title}'! 🎉",
                    $referral->course_id
                );
            }
        }

        try {
            EmailOtpController::sendOtp($user);
        } catch (\Throwable $e) {
            // OTP mail must not block registration in local/dev environments.
            report($e);
        }

        return redirect()->route('otp.show');
    }
}
