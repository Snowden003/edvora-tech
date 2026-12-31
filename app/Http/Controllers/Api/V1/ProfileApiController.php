<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\StudentProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class ProfileApiController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['studentProfile', 'teacher']);
        $level = method_exists($user, 'level') ? $user->level() : null;
        $totalScore = method_exists($user, 'totalScore') ? $user->totalScore() : (int) ($user->xp ?? 0);

        $coverUrl = null;
        if ($user->cover_image) {
            $coverUrl = str_starts_with($user->cover_image, 'http')
                ? $user->cover_image
                : asset('storage/' . ltrim($user->cover_image, '/'));
        }

        return $this->ok([
            'user' => $this->userPayload($user),
            'student_profile' => $user->studentProfile ? $this->studentProfilePayload($user->studentProfile) : null,
            'teacher_profile' => $user->teacher ? $user->teacher->toArray() : null,
            'level' => $level,
            'total_score' => $totalScore,
            'cover_image_url' => $coverUrl,
            'member_since' => $user->created_at?->format('M Y'),
            'stats' => [
                'enrolled_courses' => $user->enrollments()->where('status', '!=', 'banned')->count(),
                'completed_courses' => $user->enrollments()->where(function ($q) {
                    $q->where('status', 'completed')->orWhere('progress_percentage', 100);
                })->count(),
                'level' => $level['level'] ?? 1,
                'level_title' => $level['title'] ?? 'Beginner',
                'progress' => $level['progress'] ?? 0,
                'next_threshold' => $level['next_threshold'] ?? 100,
                'total_xp' => $totalScore,
                'rank' => method_exists($user, 'leaderboardRank') ? $user->leaderboardRank() : null,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($request->has('username')) {
            $request->merge(['username' => \App\Models\User::normalizeUsername($request->input('username'))]);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => ['sometimes', 'nullable', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'department' => ['sometimes', 'nullable', 'string', 'max:255'],
            'experience_years' => ['sometimes', 'nullable', 'string', 'max:255'],
            'avatar' => ['sometimes', 'nullable', 'image', 'max:2048'],
            'cover_image' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar && ! str_starts_with($user->avatar, 'http')) {
                Storage::disk('public')->delete($user->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->hasFile('cover_image')) {
            if ($user->cover_image && ! str_starts_with($user->cover_image, 'http')) {
                Storage::disk('public')->delete($user->cover_image);
            }
            $validated['cover_image'] = $request->file('cover_image')->store('covers', 'public');
        }

        $emailChanged = isset($validated['email']) && $validated['email'] !== $user->email;
        $user->update($validated);

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
        }

        return $this->ok($this->userPayload($user->fresh()), 'Profile updated successfully.');
    }

    public function updateStudentProfile(Request $request): JsonResponse
    {
        // Mirrors the web StudentProfileController@store validation.
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'father_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', 'in:female'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'national_id' => ['required', 'string', 'max:50'],
            'phone_number' => ['required', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'last_education_level' => ['required', 'string', 'max:100'],
            'last_school_name' => ['nullable', 'string', 'max:200'],
            'emergency_contact_name' => ['required', 'string', 'max:100'],
            'emergency_contact_phone' => ['required', 'string', 'max:20'],
            'emergency_contact_relation' => ['required', 'string', 'max:50'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'languages' => ['nullable', 'string', 'max:500'],
            'about_me' => ['nullable', 'string', 'max:2000'],
            'profile_photo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo'] = $request->file('profile_photo')->store('student-profiles', 'public');
        }

        $validated['is_complete'] = true;
        $validated['user_id'] = $request->user()->id;

        $profile = StudentProfile::updateOrCreate(['user_id' => $request->user()->id], $validated);

        return $this->ok($this->studentProfilePayload($profile), 'Student profile saved successfully.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $request->user()->update(['password' => Hash::make($validated['password'])]);

        return $this->ok(null, 'Password changed successfully.');
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['password'], $user->password)) {
            return $this->fail('The password is incorrect.', 422, [
                'password' => ['The password is incorrect.'],
            ]);
        }

        $user->tokens()->delete();
        $user->delete();

        return $this->ok(null, 'Your account has been deleted.');
    }

    private function userPayload($user): array
    {
        $coverUrl = null;
        if ($user->cover_image) {
            $coverUrl = str_starts_with($user->cover_image, 'http')
                ? $user->cover_image
                : asset('storage/' . ltrim($user->cover_image, '/'));
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'status' => $user->status,
            'avatar_url' => method_exists($user, 'publicAvatarUrl') ? $user->publicAvatarUrl() : $user->avatar,
            'cover_image_url' => $coverUrl,
            'bio' => $user->bio,
            'department' => $user->department,
            'experience_years' => $user->experience_years,
            'xp' => (int) ($user->xp ?? 0),
            'email_verified' => $user->hasVerifiedEmail(),
            'created_at' => $user->created_at?->toISOString(),
        ];
    }

    private function studentProfilePayload(StudentProfile $p): array
    {
        return [
            'first_name' => $p->first_name,
            'last_name' => $p->last_name,
            'father_name' => $p->father_name,
            'gender' => $p->gender,
            'date_of_birth' => $p->date_of_birth?->toDateString(),
            'national_id' => $p->national_id,
            'passport_number' => $p->passport_number,
            'phone_number' => $p->phone_number,
            'whatsapp_number' => $p->whatsapp_number,
            'province' => $p->province,
            'district' => $p->district,
            'postal_code' => $p->postal_code,
            'last_education_level' => $p->last_education_level,
            'last_school_name' => $p->last_school_name,
            'emergency_contact_name' => $p->emergency_contact_name,
            'emergency_contact_phone' => $p->emergency_contact_phone,
            'emergency_contact_relation' => $p->emergency_contact_relation,
            'skills' => $p->skills,
            'languages' => $p->languages,
            'about_me' => $p->about_me,
            'profile_photo_url' => $p->profile_photo ? asset('storage/' . ltrim($p->profile_photo, '/')) : null,
            'is_complete' => (bool) $p->is_complete,
        ];
    }
}
