<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private function makePublishedCourse(array $overrides = []): Course
    {
        $categoryId = Category::firstOrCreate(['slug' => 'programming'], [
            'name' => 'Programming', 'description' => 'Code',
        ])->id;

        return Course::create(array_merge([
            'category_id' => $categoryId,
            'title' => 'Laravel API Mastery',
            'slug' => 'laravel-api-mastery',
            'description' => 'Build APIs with Laravel.',
            'level' => 'beginner',
            'duration_hours' => 10,
            'status' => 'published',
            'is_featured' => true,
        ], $overrides));
    }

    public function test_register_returns_sanctum_token_and_creates_student(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Mobile User',
            'email' => 'mobile@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user' => ['id', 'email', 'role'], 'token', 'token_type']]);

        $this->assertDatabaseHas('users', ['email' => 'mobile@example.com', 'role' => 'student']);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'flutter-app']);
    }

    public function test_login_rejects_bad_credentials_and_accepts_good_ones(): void
    {
        User::factory()->create(['email' => 'login@example.com', 'password' => bcrypt('secret123')]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com', 'password' => 'wrong-password',
        ])->assertUnauthorized()->assertJsonPath('success', false);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com', 'password' => 'secret123', 'device_name' => 'Pixel 8',
        ])->assertOk()->assertJsonPath('success', true)
          ->assertJsonPath('data.user.email', 'login@example.com');
    }

    public function test_protected_endpoints_require_bearer_token(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
        $this->getJson('/api/v1/enrollments')->assertUnauthorized();
    }

    public function test_me_and_logout_with_token(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);
        $token = $user->createToken('flutter-app')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('data.email', 'me@example.com');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_courses_index_is_public_and_paginated(): void
    {
        $this->makePublishedCourse();
        Course::create(['category_id' => Category::first()->id, 'title' => 'Draft One', 'slug' => 'draft-one', 'description' => 'Hidden draft', 'status' => 'draft']);

        $this->getJson('/api/v1/courses')
            ->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.slug', 'laravel-api-mastery');
    }

    public function test_course_show_returns_lessons(): void
    {
        $course = $this->makePublishedCourse();
        $course->lessons()->create(['title' => 'Intro', 'video_url' => 'https://example.com/v', 'order' => 1, 'is_free' => true]);

        $token = User::factory()->create()->createToken('flutter-app')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/courses/laravel-api-mastery')
            ->assertOk()->assertJsonPath('data.lessons.0.title', 'Intro')
            ->assertJsonPath('data.is_enrolled', false);

        $this->getJson('/api/v1/courses/does-not-exist')->assertNotFound();
    }

    public function test_enrollment_requires_completed_student_profile(): void
    {
        $user = User::factory()->create();
        $course = $this->makePublishedCourse();
        $token = $user->createToken('flutter-app')->plainTextToken;

        $this->withToken($token)->postJson("/api/v1/enrollments/{$course->id}")
            ->assertForbidden()->assertJsonPath('success', false);

        StudentProfile::create(['user_id' => $user->id, 'first_name' => 'A', 'last_name' => 'B', 'father_name' => 'C', 'gender' => 'female', 'date_of_birth' => '2000-01-01', 'national_id' => '123456', 'phone_number' => '0700000000', 'province' => 'Kabul', 'district' => 'Center', 'last_education_level' => 'Bachelor', 'last_school_name' => 'Kabul University', 'emergency_contact_name' => 'Mom', 'emergency_contact_phone' => '0700000001', 'emergency_contact_relation' => 'Mother', 'is_complete' => true]);

        $this->withToken($token)->postJson("/api/v1/enrollments/{$course->id}")
            ->assertCreated()->assertJsonPath('data.course.slug', 'laravel-api-mastery');

        $this->assertDatabaseHas('enrollments', ['user_id' => $user->id, 'course_id' => $course->id]);

        $this->withToken($token)->getJson('/api/v1/enrollments')
            ->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_wishlist_toggle_and_notifications_flow(): void
    {
        $user = User::factory()->create();
        $course = $this->makePublishedCourse();
        $token = $user->createToken('flutter-app')->plainTextToken;

        $this->withToken($token)->postJson("/api/v1/wishlist/{$course->id}")
            ->assertOk()->assertJsonPath('data.wishlisted', true);
        $this->withToken($token)->postJson("/api/v1/wishlist/{$course->id}")
            ->assertOk()->assertJsonPath('data.wishlisted', false);

        $notification = Notification::create([
            'user_id' => $user->id, 'type' => 'admin_message',
            'title' => 'Hello', 'message' => 'Welcome to Edvora', 'is_read' => false,
        ]);

        $this->withToken($token)->getJson('/api/v1/notifications/unread-count')
            ->assertOk()->assertJsonPath('data.count', 1);

        $this->withToken($token)->postJson("/api/v1/notifications/{$notification->id}/read")
            ->assertOk()->assertJsonPath('data.is_read', true);

        $this->withToken($token)->getJson('/api/v1/notifications')
            ->assertOk()->assertJsonPath('meta.unread_count', 0);
    }

    public function test_other_users_notification_cannot_be_modified(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $owner->id, 'type' => 'admin_message',
            'title' => 'Private', 'message' => 'Mine only', 'is_read' => false,
        ]);
        $token = $stranger->createToken('flutter-app')->plainTextToken;

        $this->withToken($token)->postJson("/api/v1/notifications/{$notification->id}/read")
            ->assertNotFound();
    }
}
