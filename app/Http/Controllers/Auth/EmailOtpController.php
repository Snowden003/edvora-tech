<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\StudentEmailVerification;
use App\Models\EmailVerificationCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class EmailOtpController extends Controller
{
    public function show(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect($user->dashboardRoute());
        }

        // Make sure every unverified user arriving here has an active code.
        $hasActiveCode = EmailVerificationCode::where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->exists();

        if (! $hasActiveCode) {
            try {
                self::sendOtp($user);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return view('auth.verify-otp', ['email' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect($user->dashboardRoute());
        }

        $record = EmailVerificationCode::where('user_id', $user->id)
            ->where('code', $request->code)
            ->latest()
            ->first();

        if (! $record) {
            return back()->withErrors(['code' => 'The verification code is incorrect.']);
        }

        if ($record->isExpired()) {
            $record->delete();
            return back()->withErrors(['code' => 'The verification code has expired. Please request a new one.']);
        }

        if ($user->markEmailAsVerified()) {
            event(new \Illuminate\Auth\Events\Verified($user));
        }
        $record->delete();

        return redirect()->intended($user->dashboardRoute())->with('verified', true);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect($user->dashboardRoute());
        }

        $throttle = EmailVerificationCode::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMinute())
            ->exists();

        if ($throttle) {
            return back()->withErrors(['code' => 'Please wait 1 minute before requesting another code.']);
        }

        try {
            self::sendOtp($user);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['code' => 'We could not send the verification code. Please try again.']);
        }

        return back()->with('status', 'otp-sent');
    }

    public static function sendOtp(\App\Models\User $user): void
    {
        EmailVerificationCode::where('user_id', $user->id)->delete();

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = EmailVerificationCode::create([
            'user_id'    => $user->id,
            'code'       => $code,
            'expires_at' => now()->addMinutes(10),
        ]);

        try {
            Mail::to($user->email)->send(new StudentEmailVerification($user, $code));
        } catch (\Throwable $e) {
            // Do not leave an unusable code behind if delivery failed.
            $record->delete();
            throw $e;
        }
    }
}
