<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\NotificationController;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrollmentApiController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        // The mobile "my courses" screen mirrors the web course hub filters;
        // delegate to the richer implementation.
        return app(MyCourseApiController::class)->index($request);
    }

    public function enroll(Request $request, int|string $course): JsonResponse
    {
        $courseModel = Course::find($course) ?? Course::where('slug', $course)->first();

        if (! $courseModel || $courseModel->status === 'draft') {
            return $this->fail('Course not found.', 404);
        }

        $user = $request->user();

        // Mirror the web EnrollmentController business rules.
        $profile = $user->studentProfile()->first();
        if (! $profile || ! $profile->is_complete) {
            return $this->fail('You must complete your profile details before enrolling in a course.', 403, [
                'profile' => ['profile_incomplete'],
            ]);
        }

        if ($courseModel->isEnrollmentClosed()) {
            return $this->fail('Enrollment for this course is closed.', 422, [
                'course' => ['enrollment_closed'],
            ]);
        }

        if ($courseModel->isFull()) {
            return $this->fail('This course is full. Maximum students limit reached.', 422, [
                'course' => ['course_full'],
            ]);
        }

        $existing = Enrollment::where('user_id', $user->id)->where('course_id', $courseModel->id)->first();

        if ($existing) {
            return $this->ok($this->enrollmentPayload($existing->load('course')), 'You are already enrolled in this course.');
        }

        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $courseModel->id,
            'status' => 'active',
            'progress_percentage' => 0,
        ]);

        $courseModel->increment('enrolled_count');

        if ($courseModel->teacher_id) {
            NotificationController::notifyStudentEnrolled(
                $courseModel->teacher_id,
                $user->name,
                $courseModel->title,
                $courseModel->id
            );
        }

        $message = 'Enrolled successfully.';
        if ($courseModel->shouldAutoStart()) {
            $courseModel->startCourse();
            $message = 'Enrolled successfully! The course has started automatically.';
        }

        return $this->ok($this->enrollmentPayload($enrollment->load('course')), $message, 201);
    }

    private function enrollmentPayload(Enrollment $e): array
    {
        return [
            'id' => $e->id,
            'status' => $e->status,
            'progress_percentage' => (float) ($e->progress_percentage ?? 0),
            'completed_at' => $e->completed_at?->toISOString(),
            'enrolled_at' => $e->created_at?->toISOString(),
            'course' => $e->course ? [
                'id' => $e->course->id,
                'title' => $e->course->title,
                'slug' => $e->course->slug,
                'thumbnail_url' => $e->course->thumbnail ? (str_starts_with($e->course->thumbnail, 'http') ? $e->course->thumbnail : asset('storage/' . ltrim($e->course->thumbnail, '/'))) : null,
                'level' => $e->course->level,
                'status' => $e->course->status,
            ] : null,
        ];
    }
}
