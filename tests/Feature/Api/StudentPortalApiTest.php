<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\ClassSession;
use App\Models\CompletedLesson;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest;
use App\Models\Notification;
use App\Models\Point;
use App\Models\Quiz;
use App\Models\SessionAttendance;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPortalApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudentWithCourse(): array
    {
        $user = User::factory()->create(['xp' => 0]);
        $category = Category::firstOrCreate(['slug' => 'programming'], ['name' => 'Programming', 'description' => 'Code']);
        $course = Course::create([
            'category_id' => $category->id,
            'title' => 'Laravel API Mastery',
            'slug' => 'laravel-api-mastery',
            'description' => 'Build APIs with Laravel.',
            'level' => 'beginner',
            'duration_hours' => 10,
            'status' => 'published',
            'is_featured' => true,
        ]);
        $course->lessons()->create(['title' => 'Intro', 'video_url' => 'https://example.com/v', 'order' => 1, 'is_free' => true]);
        $course->lessons()->create(['title' => 'Routes', 'video_url' => 'https://example.com/v2', 'order' => 2, 'is_free' => false]);
        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'status' => 'active',
            'progress_percentage' => 0,
        ]);
        $token = $user->createToken('flutter-app')->plainTextToken;

        return [$user, $course, $enrollment, $token];
    }

    public function test_dashboard_returns_rich_student_data(): void
    {
        [$user, $course, $enrollment, $token] = $this->makeStudentWithCourse();
        Point::create(['user_id' => $user->id, 'amount' => 25, 'type' => 'manual', 'reason' => 'Welcome']);
        Notification::create([
            'user_id' => $user->id, 'type' => 'admin_message',
            'title' => 'Hello', 'message' => 'Welcome', 'is_read' => false,
        ]);

        $this->withToken($token)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.stats.active_courses', 1)
            ->assertJsonPath('data.stats.total_score', 25)
            ->assertJsonStructure([
                'data' => [
                    'user', 'level', 'stats', 'enrollments', 'leaderboard',
                    'weekly_progress' => ['labels', 'data'],
                    'notifications', 'unread_notifications_count',
                ],
            ]);
    }

    public function test_my_courses_and_learning_hub(): void
    {
        [$user, $course, $enrollment, $token] = $this->makeStudentWithCourse();

        $this->withToken($token)->getJson('/api/v1/enrollments')
            ->assertOk()
            ->assertJsonPath('data.0.course.slug', 'laravel-api-mastery')
            ->assertJsonPath('counts.all', 1);

        $this->withToken($token)->getJson('/api/v1/courses/laravel-api-mastery/learn')
            ->assertOk()
            ->assertJsonPath('data.stats.total_lessons', 2)
            ->assertJsonPath('data.stats.progress', 0);

        $lesson = $course->lessons()->first();
        $this->withToken($token)->postJson("/api/v1/courses/laravel-api-mastery/lessons/{$lesson->id}/toggle")
            ->assertOk()
            ->assertJsonPath('data.completed', true)
            ->assertJsonPath('data.progress_percentage', 50);
        $this->assertDatabaseHas('completed_lessons', ['user_id' => $user->id, 'lesson_id' => $lesson->id]);

        $this->withToken($token)->postJson('/api/v1/courses/laravel-api-mastery/reviews', [
            'rating' => 5, 'comment' => 'Great course ever!',
        ])->assertCreated()->assertJsonPath('data.rating', 5);

        $this->withToken($token)->getJson('/api/v1/courses/laravel-api-mastery/chat')->assertOk();
        $this->withToken($token)->postJson('/api/v1/courses/laravel-api-mastery/chat', ['body' => 'سلام'])
            ->assertCreated()->assertJsonPath('data.body', 'سلام');
    }

    public function test_quiz_take_submit_and_listing(): void
    {
        [$user, $course, $enrollment, $token] = $this->makeStudentWithCourse();
        $quiz = Quiz::create([
            'course_id' => $course->id,
            'title' => 'Quiz 1',
            'description' => 'Basics',
            'duration_minutes' => 15,
            'xp_reward' => 20,
            'max_attempts' => 2,
            'is_published' => true,
        ]);
        $question = $quiz->questions()->create([
            'question' => '2 + 2 = ?',
            'type' => 'multiple_choice',
            'options' => ['3', '4'],
            'correct_answer' => '4',
            'points' => 10,
            'order' => 1,
        ]);

        $this->withToken($token)->getJson('/api/v1/quizzes')
            ->assertOk()->assertJsonPath('data.stats.total', 1);

        $this->withToken($token)->getJson("/api/v1/quizzes/{$quiz->id}")
            ->assertOk()->assertJsonMissingPath('data.questions.0.correct_answer');

        $this->withToken($token)->getJson("/api/v1/quizzes/{$quiz->id}/take")
            ->assertOk()->assertJsonPath('data.questions.0.question', '2 + 2 = ?');

        $this->withToken($token)->postJson("/api/v1/quizzes/{$quiz->id}/submit", [
            'answers' => [$question->id => '4'],
        ])->assertCreated()
            ->assertJsonPath('data.attempt.score', 10)
            ->assertJsonPath('data.attempt.passed', true)
            ->assertJsonPath('data.attempt.earned_xp', 20);

        $this->withToken($token)->getJson('/api/v1/quizzes')
            ->assertOk()->assertJsonPath('data.quizzes.0.user_stats.status', 'passed');
    }

    public function test_certificates_leaderboard_scoring_books_and_roadmap(): void
    {
        [$user, $course, $enrollment, $token] = $this->makeStudentWithCourse();
        Point::create(['user_id' => $user->id, 'amount' => 100, 'type' => 'manual', 'reason' => 'Test']);
        Certificate::create([
            'user_id' => $user->id, 'course_id' => $course->id,
            'certificate_number' => 'EDV-000001', 'title' => 'Certificate', 'issued_at' => now(),
        ]);

        $this->withToken($token)->getJson('/api/v1/certificates')
            ->assertOk()->assertJsonPath('data.stats.total', 1);

        $this->withToken($token)->getJson('/api/v1/leaderboard?range=all_time')
            ->assertOk()->assertJsonPath('data.entries.0.is_me', true);

        $this->withToken($token)->getJson('/api/v1/scoring-help')
            ->assertOk()->assertJsonPath('data.user.total_score', 100);

        $this->getJson('/api/v1/books')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/api/v1/roadmap')->assertOk()->assertJsonPath('success', true);
    }

    public function test_notifications_delete_all_and_profile_fields(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('flutter-app')->plainTextToken;
        Notification::create([
            'user_id' => $user->id, 'type' => 'admin_message',
            'title' => 'A', 'message' => 'B', 'is_read' => false,
        ]);

        $this->withToken($token)->deleteJson('/api/v1/notifications/delete-all')->assertOk();
        $this->assertDatabaseCount('notifications', 0);

        $this->withToken($token)->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonStructure(['data' => ['user', 'student_profile', 'level', 'stats']]);
    }

    public function test_account_deletion_requires_the_correct_password(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass')]);
        $token = $user->createToken('flutter-app')->plainTextToken;

        $this->withToken($token)->deleteJson('/api/v1/profile', ['password' => 'wrong-pass'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'The password is incorrect.');
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $this->withToken($token)->deleteJson('/api/v1/profile', ['password' => 'secret-pass'])
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_chat_message_delete_rules(): void
    {
        [$user, $course, $enrollment, $token] = $this->makeStudentWithCourse();
        $other = User::factory()->create();

        $mine = $this->withToken($token)
            ->postJson('/api/v1/courses/laravel-api-mastery/chat', ['body' => 'my message'])
            ->assertCreated()
            ->json('data');

        $this->withToken($token)
            ->deleteJson("/api/v1/courses/laravel-api-mastery/chat/{$mine['id']}")
            ->assertOk();
        $this->assertDatabaseMissing('course_messages', ['id' => $mine['id']]);

        // A message from another user cannot be deleted by this student.
        $foreign = \App\Models\CourseMessage::create([
            'course_id' => $course->id, 'user_id' => $other->id, 'body' => 'not yours',
        ]);
        $this->withToken($token)
            ->deleteJson("/api/v1/courses/laravel-api-mastery/chat/{$foreign->id}")
            ->assertForbidden();
        $this->assertDatabaseHas('course_messages', ['id' => $foreign->id]);

        // A non-participant is rejected.
        $outsider = User::factory()->create();
        $outsiderToken = $outsider->createToken('flutter-app')->plainTextToken;
        $this->withToken($outsiderToken)
            ->deleteJson("/api/v1/courses/laravel-api-mastery/chat/{$foreign->id}")
            ->assertForbidden();
    }

    public function test_session_check_join_leave_and_active_class(): void
    {
        [$user, $course, $enrollment, $token] = $this->makeStudentWithCourse();

        $this->withToken($token)->getJson('/api/v1/courses/laravel-api-mastery/check-session')
            ->assertOk()->assertJsonPath('data.is_active', false);

        $this->withToken($token)->getJson('/api/v1/active-class/check')
            ->assertOk()->assertJsonPath('data.has_active_class', false);

        $session = ClassSession::create([
            'course_id' => $course->id,
            'started_by' => $course->teacher_id ?? $user->id,
            'meet_link' => 'https://meet.google.com/test-room',
            'status' => 'active',
            'started_at' => now(),
        ]);

        $this->withToken($token)->getJson('/api/v1/courses/laravel-api-mastery/check-session')
            ->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.meet_link', 'https://meet.google.com/test-room');

        $this->withToken($token)->getJson('/api/v1/active-class/check')
            ->assertOk()
            ->assertJsonPath('data.has_active_class', true)
            ->assertJsonPath('data.course_slug', 'laravel-api-mastery');

        $this->withToken($token)->postJson('/api/v1/courses/laravel-api-mastery/sessions/join')
            ->assertOk();
        $this->assertDatabaseHas('session_attendances', [
            'session_id' => $session->id, 'user_id' => $user->id, 'status' => 'present',
        ]);

        $this->withToken($token)->postJson('/api/v1/courses/laravel-api-mastery/sessions/leave')
            ->assertOk();

        $attendance = SessionAttendance::where('session_id', $session->id)->where('user_id', $user->id)->first();
        $this->assertNotNull($attendance->left_at);
    }

    public function test_enrollment_request_store_status_and_cancel(): void
    {
        [$user, $course, $enrollment, $token] = $this->makeStudentWithCourse();

        // Without a complete profile the request is refused.
        $this->withToken($token)->postJson('/api/v1/courses/laravel-api-mastery/enrollment-request')
            ->assertForbidden()
            ->assertJsonPath('errors.profile.0', 'profile_incomplete');

        StudentProfile::create([
            'user_id' => $user->id,
            'first_name' => 'Ali', 'last_name' => 'Ahmadi', 'father_name' => 'Reza',
            'gender' => 'male', 'date_of_birth' => '2000-01-01', 'national_id' => '1234567890',
            'phone_number' => '0700000000', 'province' => 'Kabul', 'district' => 'Center',
            'current_address' => 'Street 1', 'last_education_level' => 'bachelor',
            'last_school_name' => 'High School',
            'emergency_contact_name' => 'Sara', 'emergency_contact_phone' => '0700000001',
            'emergency_contact_relation' => 'sister', 'is_complete' => true,
        ]);

        // Already enrolled.
        $this->withToken($token)->postJson('/api/v1/courses/laravel-api-mastery/enrollment-request')
            ->assertOk()->assertJsonPath('data.status', 'already_enrolled');

        // Cancel the enrollment to exercise the request flow.
        $enrollment->delete();
        $course->update(['is_enrollment_closed' => true]);

        $this->withToken($token)->getJson('/api/v1/courses/laravel-api-mastery/enrollment-request')
            ->assertOk()
            ->assertJsonPath('data.is_enrollment_closed', true)
            ->assertJsonPath('data.request', null);

        $this->withToken($token)->postJson('/api/v1/courses/laravel-api-mastery/enrollment-request')
            ->assertUnprocessable()
            ->assertJsonPath('errors.course.0', 'enrollment_closed');

        $course->update(['is_enrollment_closed' => false]);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $course->update(['teacher_id' => $teacher->id]);
        $requestId = $this->withToken($token)
            ->postJson('/api/v1/courses/laravel-api-mastery/enrollment-request', ['message' => 'Please add me'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'requested')
            ->json('data.request_id');

        $this->assertDatabaseHas('enrollment_requests', [
            'id' => $requestId, 'user_id' => $user->id, 'status' => 'pending',
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => Notification::TYPE_ENROLLMENT_REQUEST, 'user_id' => $teacher->id,
        ]);

        $this->withToken($token)->getJson('/api/v1/courses/laravel-api-mastery/enrollment-request')
            ->assertOk()
            ->assertJsonPath('data.request.status', 'pending');

        // Another student cannot cancel it.
        $outsider = User::factory()->create();
        $outsiderToken = $outsider->createToken('flutter-app')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($outsiderToken)
            ->deleteJson("/api/v1/enrollment-requests/{$requestId}")
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->deleteJson("/api/v1/enrollment-requests/{$requestId}")
            ->assertOk();
        $this->assertDatabaseMissing('enrollment_requests', ['id' => $requestId]);
    }
}
