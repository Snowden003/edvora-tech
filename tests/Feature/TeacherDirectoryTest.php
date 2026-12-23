<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_verified_teachers_are_shown_with_partial_profiles(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Saved Teacher',
            'role' => 'teacher',
            'status' => 'active',
            'department' => null,
            'bio' => null,
            'experience_years' => null,
        ]);

        Teacher::create([
            'user_id' => $teacher->id,
            'specialization' => null,
            'expertise' => null,
            'is_verified' => true,
        ]);

        $response = $this->get('/teachers');

        $response->assertOk();
        $response->assertSee('Saved Teacher');
        $response->assertSee('General');
        $response->assertSee('More profile details will be available soon.');
        $response->assertSee(route('teachers.show', $teacher->id), false);
        $response->assertDontSee('No complete teacher profiles yet');
    }

    public function test_teacher_with_an_experience_range_has_a_filterable_year_value(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Range Teacher',
            'role' => 'teacher',
            'status' => 'active',
            'experience_years' => '1-2',
        ]);

        Teacher::create([
            'user_id' => $teacher->id,
            'years_of_experience' => 1,
            'is_verified' => true,
        ]);

        $response = $this->get('/teachers');

        $response->assertOk();
        $response->assertSee('Range Teacher');
        $response->assertSee('data-experience="1"', false);
        $response->assertSee('1-2');
    }

    public function test_unverified_or_inactive_teachers_are_not_public(): void
    {
        $unverified = User::factory()->create([
            'name' => 'Unverified Teacher',
            'role' => 'teacher',
            'status' => 'active',
        ]);
        Teacher::create(['user_id' => $unverified->id, 'is_verified' => false]);

        $inactive = User::factory()->create([
            'name' => 'Inactive Teacher',
            'role' => 'teacher',
            'status' => 'pending',
        ]);
        Teacher::create(['user_id' => $inactive->id, 'is_verified' => true]);

        $response = $this->get('/teachers');

        $response->assertOk();
        $response->assertDontSee('Unverified Teacher');
        $response->assertDontSee('Inactive Teacher');
    }

    public function test_public_teacher_profile_is_accessible_for_partial_profiles(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Public Profile Teacher',
            'role' => 'teacher',
            'status' => 'active',
        ]);
        Teacher::create(['user_id' => $teacher->id, 'is_verified' => true]);

        $response = $this->get('/teachers/'.$teacher->id);

        $response->assertOk();
        $response->assertSee('Public Profile Teacher');
        $response->assertSee('General');
        $response->assertSee('More profile details will be available soon.');
    }
}
