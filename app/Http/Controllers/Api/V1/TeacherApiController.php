<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Shared helpers for teacher-portal API controllers.
 *
 * Teacher accounts must complete the onboarding form before using the portal
 * pages, and accounts pending admin approval may only access the dashboard
 * (read-only) and onboarding/status endpoints — mirroring the web
 * `role:teacher` + `teacher.onboarded` middleware behaviour.
 */
abstract class TeacherApiController extends ApiController
{
    /**
     * Abort with a JSON 403 unless the teacher may access portal pages.
     * When $allowPending is true, pending teachers are also allowed (dashboard).
     */
    protected function ensureReady(Request $request, bool $allowPending = false): void
    {
        $user = $request->user();

        if (! $user || $user->role !== 'teacher') {
            abort(403, 'Access denied.');
        }

        if (! $user->hasSubmittedTeacherProfile()) {
            abort(403, 'Please complete your teacher profile first.');
        }

        if (! $allowPending && $user->isPendingApproval()) {
            abort(403, 'Your account is pending admin approval.');
        }
    }

    protected function ownedCourse(Request $request, int $id): Course
    {
        return Course::where('teacher_id', $request->user()->id)->findOrFail($id);
    }

    protected function avatarUrl(?User $user): ?string
    {
        if (! $user || empty($user->avatar)) {
            return null;
        }

        if (str_starts_with($user->avatar, 'http')) {
            return $user->avatar;
        }

        if (str_starts_with($user->avatar, '/storage/') || str_starts_with($user->avatar, 'storage/')) {
            return asset(ltrim($user->avatar, '/'));
        }

        return asset('storage/' . ltrim($user->avatar, '/'));
    }

    protected function userPayload(User $user): array
    {
        $teacher = $user->relationLoaded('teacher') ? $user->teacher : $user->teacher()->first();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'status' => $user->status,
            'avatar_url' => $this->avatarUrl($user),
            'bio' => $user->bio,
            'department' => $user->department,
            'experience_years' => $user->experience_years,
            'xp' => (int) ($user->xp ?? 0),
            'email_verified' => $user->hasVerifiedEmail(),
            'has_submitted_teacher_profile' => $user->hasSubmittedTeacherProfile(),
            'is_pending_approval' => $user->isPendingApproval(),
            'created_at' => $user->created_at?->toISOString(),
            'teacher_profile' => $teacher ? [
                'id' => $teacher->id,
                'specialization' => $teacher->specialization,
                'expertise' => $teacher->expertise,
                'years_of_experience' => $teacher->years_of_experience,
                'linkedin' => $teacher->linkedin,
                'github' => $teacher->github,
                'website' => $teacher->website,
                'rating' => (float) ($teacher->rating ?? 0),
                'total_students' => (int) ($teacher->total_students ?? 0),
                'total_courses' => (int) ($teacher->total_courses ?? 0),
                'is_verified' => (bool) $teacher->is_verified,
            ] : null,
        ];
    }

    protected function courseSummary(Course $course): array
    {
        return [
            'id' => $course->id,
            'title' => $course->title,
            'slug' => $course->slug,
            'description' => $course->description,
            'status' => $course->status,
            'enrolled_count' => (int) ($course->enrolled_count ?? 0),
            'rating' => round((float) ($course->rating ?? 0), 1),
            'total_reviews' => (int) ($course->total_reviews ?? 0),
            'thumbnail_url' => $this->courseThumbnailUrl($course),
            'duration_hours' => $course->duration_hours,
            'level' => $course->level,
            'is_enrollment_closed' => (bool) $course->is_enrollment_closed,
            'category' => $course->category ? [
                'id' => $course->category->id,
                'name' => $course->category->name,
                'slug' => $course->category->slug,
            ] : null,
            'lessons_count' => $course->lessons_count ?? $course->lessons()->count(),
            'created_at' => $course->created_at?->toISOString(),
        ];
    }

    protected function courseThumbnailUrl(Course $course): ?string
    {
        if (empty($course->thumbnail)) {
            return null;
        }

        if (str_starts_with($course->thumbnail, 'http')) {
            return $course->thumbnail;
        }

        if (str_starts_with($course->thumbnail, '/storage/') || str_starts_with($course->thumbnail, 'storage/')) {
            return asset(ltrim($course->thumbnail, '/'));
        }

        return asset('storage/' . ltrim($course->thumbnail, '/'));
    }

    protected function studentProfileSummary(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $profile = $user->studentProfile;

        return [
            'education_level' => $profile?->last_education_level,
            'province' => $profile?->province,
            'district' => $profile?->district,
            'skills' => $profile?->skills,
            'bio' => $profile?->about_me,
            'phone' => $profile?->whatsapp_number,
        ];
    }

    protected function studentBrief(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar_url' => $this->avatarUrl($user),
            'status' => $user->status,
            'total_score' => $user->totalScore(),
            'student_profile' => $this->studentProfileSummary($user),
        ];
    }
}
