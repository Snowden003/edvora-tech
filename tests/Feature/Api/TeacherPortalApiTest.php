<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\ClassSession;
use App\Models\ClassNote;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\EnrollmentRequest;
use App\Models\Lesson;
use App\Models\Point;
use App\Models\Quiz;
use App\Models\SessionAttendance;
use App\Models\StudentProfile;
use App\Models\Teacher;
use App\Models\TeacherReferral;
use App\Models\TeacherReferralRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherPortalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function makeTeacher(array $userOverrides = [], ?array $teacherOverrides = null): array
    {
        $user = User::factory()->create(array_merge([
            'role' => 'teacher',
            'status' => 'active',
        ], $userOverrides));

        if ($teacherOverrides !== null) {
            Teacher::updateOrCreate(['user_id' => $user->id], array_merge([
                'specialization' => 'Backend Development',
                'expertise' => 'Laravel, PHP',
                'years_of_experience' => 5,
                'is_verified' => true,
            ], $teacherOverrides));
        }

        return [$user, $user->createToken('flutter-app')->plainTextToken];
    }

    private function makeCourse(User $teacher, array $overrides = []): Course
    {
        $category = Category::firstOrCreate(['slug' => 'programming'], [
            'name' => 'Programming', 'description' => 'Code',
        ]);

        return Course::create(array_merge([
            'category_id' => $category->id,
            'teacher_id' => $teacher->id,
            'title' => 'Laravel Mastery',
            'slug' => 'laravel-mastery-' . uniqid(),
            'description' => 'Learn Laravel deeply.',
            'level' => 'intermediate',
            'duration_hours' => 12,
            'status' => 'published',
            'enrolled_count' => 0,
            'rating' => 4.5,
            'total_reviews' => 1,
        ], $overrides));
    }

    private function makeStudent(array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'role' => 'student',
            'status' => 'active',
        ], $overrides));

        StudentProfile::create([
            'user_id' => $user->id,
            'first_name' => 'Ali',
            'last_name' => 'Ahmadi',
            'father_name' => 'Hassan',
            'gender' => 'male',
            'date_of_birth' => '2000-01-01',
            'national_id' => '123456',
            'phone_number' => '0700000000',
            'province' => 'Kabul',
            'district' => 'Center',
            'last_education_level' => 'Bachelor',
            'last_school_name' => 'Kabul University',
            'emergency_contact_name' => 'Mom',
            'emergency_contact_phone' => '0700000001',
            'emergency_contact_relation' => 'Mother',
            'skills' => 'PHP, Laravel',
            'about_me' => 'Eager learner',
            'is_complete' => true,
        ]);

        return $user;
    }

    // ---- Access control & onboarding --------------------------------------

    public function test_teacher_endpoints_require_teacher_role_and_token(): void
    {
        $this->getJson('/api/v1/teacher/dashboard')->assertUnauthorized();

        [$student, $studentToken] = $this->makeTeacher(['role' => 'student']);
        $student->update(['role' => 'student']);

        $this->withToken($studentToken)->getJson('/api/v1/teacher/dashboard')->assertForbidden();
        $this->withToken($studentToken)->getJson('/api/v1/teacher/courses')->assertForbidden();
        $this->withToken($studentToken)->getJson('/api/v1/teacher/enrollment-requests')->assertForbidden();
        $this->withToken($studentToken)->getJson('/api/v1/teacher/quizzes')->assertForbidden();

        [$teacher, $teacherToken] = $this->makeTeacher([], []);
        $this->app['auth']->forgetGuards();
        $this->withToken($teacherToken)->getJson('/api/v1/dashboard')->assertForbidden();
    }

    public function test_teacher_without_profile_sees_onboarding_and_can_submit_it(): void
    {
        [$teacher, $token] = $this->makeTeacher([], null);

        $this->withToken($token)->getJson('/api/v1/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('data.needs_onboarding', true)
            ->assertJsonPath('data.has_submitted_profile', false);

        $this->withToken($token)->getJson('/api/v1/teacher/onboarding')
            ->assertOk()
            ->assertJsonPath('data.needs_onboarding', true)
            ->assertJsonStructure(['data' => ['departments', 'specializations', 'meta']]);

        // Gated pages are blocked until onboarding is submitted.
        $this->withToken($token)->getJson('/api/v1/teacher/courses')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/teacher/enrollment-requests')->assertForbidden();

        $this->withToken($token)->postJson('/api/v1/teacher/onboarding', [
            'name' => 'Dr. Sara',
            'bio' => str_repeat('Experienced instructor with a passion for teaching modern web development. ', 2),
            'department' => 'Web Development',
            'experience_years' => '5 years',
            'specialization' => 'Backend Development',
            'expertise' => 'PHP, Laravel, MySQL',
            'phone' => '+93700000000',
            'linkedin' => 'https://linkedin.com/in/sara',
        ])->assertCreated()
            ->assertJsonPath('data.has_submitted_profile', true)
            ->assertJsonPath('data.is_pending', true);

        $this->assertDatabaseHas('teachers', ['user_id' => $teacher->id, 'specialization' => 'Backend Development']);
        $this->assertDatabaseHas('users', ['id' => $teacher->id, 'status' => 'pending', 'department' => 'Web Development']);

        // Pending teacher can still open dashboard (with pending flag) but not other pages.
        $this->withToken($token)->getJson('/api/v1/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('data.needs_onboarding', false)
            ->assertJsonPath('data.is_pending', true);
        $this->withToken($token)->getJson('/api/v1/teacher/courses')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/teacher/quizzes')->assertForbidden();
    }

    public function test_teacher_onboarding_rejects_more_than_ten_skills(): void
    {
        [$teacher, $token] = $this->makeTeacher([], null);

        $this->withToken($token)->postJson('/api/v1/teacher/onboarding', [
            'name' => 'Dr. Sara',
            'bio' => str_repeat('Experienced instructor with a passion for teaching modern web development. ', 2),
            'department' => 'Web Development',
            'experience_years' => '5 years',
            'specialization' => 'Backend Development',
            'expertise' => implode(', ', array_map(fn ($i) => "Skill {$i}", range(1, 11))),
        ])->assertStatus(422)->assertJsonPath('success', false);
    }

    // ---- Dashboard & courses ----------------------------------------------

    public function test_dashboard_returns_stats_courses_students_charts_and_sessions(): void
    {
        [$teacher, $token] = $this->makeTeacher([], []);
        $course = $this->makeCourse($teacher, ['title' => 'Flutter Pro', 'status' => 'published', 'enrolled_count' => 2, 'rating' => 4.5]);
        $course2 = $this->makeCourse($teacher, ['title' => 'Draft Course', 'status' => 'draft', 'enrolled_count' => 0, 'rating' => 0]);
        $student = $this->makeStudent(['name' => 'Ali Student', 'email' => 'ali@example.com']);
        $student2 = $this->makeStudent(['name' => 'Sara Student', 'email' => 'sara@example.com']);

        $firstEnrollment = Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'progress_percentage' => 40]);
        $secondEnrollment = Enrollment::create(['user_id' => $student2->id, 'course_id' => $course->id, 'status' => 'completed', 'progress_percentage' => 100]);
        $firstEnrollment->forceFill(['created_at' => now()->subDay()])->save();
        $secondEnrollment->forceFill(['created_at' => now()])->save();
        Point::create(['user_id' => $student->id, 'course_id' => $course->id, 'amount' => 30, 'type' => 'manual', 'reason' => 'Bonus']);
        $referral = TeacherReferral::create([
            'teacher_id' => $teacher->id, 'course_id' => $course->id, 'code' => 'TESTREF1',
        ]);
        TeacherReferralRecord::create([
            'teacher_referral_id' => $referral->id, 'teacher_id' => $teacher->id, 'course_id' => $course->id,
            'user_id' => $student->id, 'status' => 'enrolled',
        ]);

        $session = ClassSession::create([
            'course_id' => $course->id, 'started_by' => $teacher->id,
            'meet_link' => 'https://meet.google.com/abc-defg-hij',
            'room_name' => 'Google Meet', 'status' => 'active', 'started_at' => now(),
        ]);

        $this->withToken($token)->getJson('/api/v1/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.needs_onboarding', false)
            ->assertJsonPath('data.is_pending', false)
            ->assertJsonPath('data.stats.total_courses', 2)
            ->assertJsonPath('data.stats.active_courses', 1)
            ->assertJsonPath('data.stats.enrolled_total_count', 2)
            ->assertJsonPath('data.stats.active_enrolled_count', 1)
            ->assertJsonPath('data.stats.completed_count', 1)
            ->assertJsonPath('data.stats.total_points_awarded', 30)
            ->assertJsonPath('data.stats.total_students', 2)
            ->assertJsonPath('data.stats.total_referrals', 1)
            ->assertJsonPath('data.chart_data.status_counts.active', 1)
            ->assertJsonPath('data.chart_data.status_counts.draft', 1)
            ->assertJsonCount(2, 'data.chart_data.students')
            ->assertJsonCount(1, 'data.today_sessions')
            ->assertJsonPath('data.today_sessions.0.id', $session->id)
            ->assertJsonPath('data.recent_enrollments.0.student_name', 'Sara Student')
            ->assertJsonPath('data.enrolled_students.meta.total', 2)
            ->assertJsonStructure(['data' => ['user', 'courses', 'notifications', 'stats', 'chart_data', 'enrolled_students' => ['data', 'meta']]])
            ->assertJsonPath('data.enrolled_students.data.0.user.student_profile.education_level', 'Bachelor');

        // Filter by search + status
        $this->withToken($token)->getJson('/api/v1/teacher/dashboard?search=Ali&status=active')
            ->assertOk()
            ->assertJsonPath('data.enrolled_students.meta.total', 1)
            ->assertJsonPath('data.enrolled_students.data.0.user.name', 'Ali Student');

        // Your courses page
        $this->withToken($token)->getJson('/api/v1/teacher/courses')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.stats.total_courses', 2)
            ->assertJsonPath('data.stats.total_students', 2)
            ->assertJsonPath('data.stats.active_courses', 0)
            ->assertJsonCount(2, 'data.courses');

        $this->withToken($token)->getJson('/api/v1/teacher/courses?search=Flutter')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.courses.0.title', 'Flutter Pro');
    }

    public function test_course_detail_returns_all_tabs_and_isolates_other_teachers(): void
    {
        [$teacher, $token] = $this->makeTeacher([], []);
        [$otherTeacher] = $this->makeTeacher([], []);
        $course = $this->makeCourse($teacher);
        $otherCourse = $this->makeCourse($otherTeacher);

        $student = $this->makeStudent();
        $enrollment = Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'progress_percentage' => 25]);
        $lesson = $course->lessons()->create(['title' => 'Intro', 'description' => 'First lesson', 'order' => 1, 'is_free' => true]);

        ClassNote::create(['course_id' => $course->id, 'teacher_id' => $teacher->id, 'class_date' => now()->toDateString(), 'title' => 'Note 1', 'content' => 'Remember X']);

        $this->withToken($token)->getJson("/api/v1/teacher/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('data.course.id', $course->id)
            ->assertJsonPath('data.lessons.0.title', 'Intro')
            ->assertJsonPath('data.enrollments.0.user_id', $student->id)
            ->assertJsonPath('data.progress.total_lessons', 1)
            ->assertJsonPath('data.class_notes.0.title', 'Note 1')
            ->assertJsonStructure(['data' => [
                'course', 'enrollments', 'reviews', 'documents', 'active_session', 'past_sessions',
                'attendance_summary', 'class_notes', 'lessons', 'progress', 'scoring_rules',
                'course_points', 'referral' => ['code', 'invite_url'], 'referral_records', 'stats',
            ]]);

        $this->withToken($token)->getJson("/api/v1/teacher/courses/{$otherCourse->id}")->assertNotFound();

        // Actions on other teacher's course are rejected
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$otherCourse->id}/toggle-enrollment")->assertNotFound();
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$otherCourse->id}/lessons", ['title' => 'X'])->assertNotFound();
    }

    // ---- Course actions ----------------------------------------------------

    public function test_course_settings_lessons_notes_documents_and_referral_actions(): void
    {
        Storage::fake('public');
        [$teacher, $token] = $this->makeTeacher([], []);
        $course = $this->makeCourse($teacher);

        // Toggle enrollment
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/toggle-enrollment")
            ->assertOk()->assertJsonPath('data.is_enrollment_closed', true);
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/toggle-enrollment")
            ->assertOk()->assertJsonPath('data.is_enrollment_closed', false);

        // Referral code
        $originalCode = TeacherReferral::where('course_id', $course->id)->value('code');
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/regenerate-referral")
            ->assertOk()
            ->assertJsonStructure(['data' => ['code', 'invite_url', 'url']]);
        $this->assertNotSame($originalCode, TeacherReferral::where('course_id', $course->id)->value('code'));

        // Lessons CRUD
        $lessonId = $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/lessons", [
            'title' => 'Lesson One', 'description' => 'Desc', 'duration_minutes' => 45, 'is_free' => true,
        ])->assertCreated()->json('data.id');

        $this->withToken($token)->putJson("/api/v1/teacher/courses/{$course->id}/lessons/{$lessonId}", [
            'title' => 'Lesson One Updated', 'duration_minutes' => 60, 'order' => 2,
        ])->assertOk()->assertJsonPath('data.title', 'Lesson One Updated');

        // Notes CRUD
        $noteId = $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/notes", [
            'class_date' => now()->toDateString(), 'title' => 'Session 1', 'content' => 'Covered basics.',
        ])->assertCreated()->json('data.id');

        $this->withToken($token)->putJson("/api/v1/teacher/courses/{$course->id}/notes/{$noteId}", [
            'class_date' => now()->toDateString(), 'title' => 'Session 1 edited', 'content' => 'Covered basics + exercises.',
        ])->assertOk()->assertJsonPath('data.title', 'Session 1 edited');

        $this->withToken($token)->deleteJson("/api/v1/teacher/courses/{$course->id}/notes/{$noteId}")->assertOk();
        $this->assertDatabaseMissing('class_notes', ['id' => $noteId]);

        // Documents upload + delete
        $file = UploadedFile::fake()->create('slides.pdf', 120, 'application/pdf');
        $docId = $this->withToken($token)->post("/api/v1/teacher/courses/{$course->id}/documents", [
            'title' => 'Week 1 Slides', 'description' => 'Intro slides', 'lesson_id' => $lessonId, 'file' => $file,
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        $doc = \App\Models\CourseDocument::findOrFail($docId);
        Storage::disk('public')->assertExists($doc->file_path);

        $this->withToken($token)->deleteJson("/api/v1/teacher/courses/{$course->id}/documents/{$docId}")->assertOk();
        $this->assertDatabaseMissing('course_documents', ['id' => $docId]);

        $this->withToken($token)->deleteJson("/api/v1/teacher/courses/{$course->id}/lessons/{$lessonId}")->assertOk();
        $this->assertDatabaseMissing('lessons', ['id' => $lessonId]);
    }

    public function test_session_lifecycle_attendance_points_ban_and_unban(): void
    {
        [$teacher, $token] = $this->makeTeacher([], []);
        $course = $this->makeCourse($teacher);
        $student = $this->makeStudent();
        $enrollment = Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active', 'progress_percentage' => 0]);
        $lesson = $course->lessons()->create(['title' => 'Live Lesson', 'order' => 1]);
        $course->lessons()->create(['title' => 'Second Lesson', 'order' => 2]);

        // Start class
        $sessionId = $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/sessions/start", [
            'meet_link' => 'meet.google.com/abc-defg-hij', 'lesson_id' => $lesson->id,
        ])->assertCreated()
            ->assertJsonPath('data.session.status', 'active')
            ->assertJsonPath('data.session.meet_link', 'https://meet.google.com/abc-defg-hij')
            ->json('data.session.id');

        SessionAttendance::create(['session_id' => $sessionId, 'user_id' => $student->id, 'status' => 'present', 'joined_at' => now()]);

        $this->withToken($token)->getJson("/api/v1/teacher/courses/{$course->id}/sessions/{$sessionId}/participants")
            ->assertOk()->assertJsonPath('data.count', 1);

        // Participant activity heartbeat updates participants_count + last_participant_at
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/sessions/activity", [
            'session_id' => $sessionId,
        ])->assertOk()
            ->assertJsonPath('data.session_id', $sessionId)
            ->assertJsonPath('data.participants_count', 1);
        $this->assertNotNull(ClassSession::find($sessionId)->last_participant_at);

        // End class → lesson completed + progress synced
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/sessions/end", [
            'attendees_count' => 1, 'note' => 'Great session',
        ])->assertOk()
            ->assertJsonPath('data.lesson_completed', true)
            ->assertJsonPath('data.completed_count', 2);

        $this->assertDatabaseHas('completed_lessons', ['user_id' => $student->id, 'lesson_id' => $lesson->id]);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'progress_percentage' => 50, 'status' => 'active']);

        // Save attendance for ended session (awards points)
        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/sessions/{$sessionId}/attendance", [
            'attendance' => [$student->id => 'present'],
        ])->assertOk()
            ->assertJsonPath('data.summary.0.present', 1)
            ->assertJsonPath('data.overall_rate', 100);

        $this->assertDatabaseHas('session_attendances', ['session_id' => $sessionId, 'user_id' => $student->id, 'status' => 'present']);
        $this->assertDatabaseHas('points', ['user_id' => $student->id, 'type' => 'attendance_on_time', 'course_id' => $course->id]);

        // Manual points via course points endpoint
        $this->withToken($token)->getJson("/api/v1/teacher/courses/{$course->id}/points")
            ->assertOk()
            ->assertJsonPath('data.students.0.id', $student->id)
            ->assertJsonStructure(['data' => ['course', 'students', 'points', 'meta', 'rules']]);

        $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/points", [
            'user_id' => $student->id, 'amount' => 15, 'reason' => 'Great participation',
        ])->assertCreated()
            ->assertJsonPath('data.new_score', 25)
            ->assertJsonPath('data.new_total', 25);

        $this->withToken($token)->getJson("/api/v1/teacher/courses/{$course->id}/points/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('data.student.total_score', 25)
            ->assertJsonPath('data.student.earned_points', 25);

        // Ban / unban — MySQL enum includes "banned"; SQLite's original create-table
        // CHECK constraint predates that enum extension, so persistence is only verified
        // on MySQL-compatible drivers.
        if (\Illuminate\Support\Facades\DB::connection()->getDriverName() !== 'sqlite') {
            $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/students/{$student->id}/ban", [
                'reason' => 'Policy violation',
            ])->assertOk()->assertJsonPath('data.status', 'banned');
            $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'banned']);
            $this->assertDatabaseHas('users', ['id' => $student->id, 'status' => 'banned']);

            $this->withToken($token)->postJson("/api/v1/teacher/courses/{$course->id}/students/{$student->id}/unban")
                ->assertOk()->assertJsonPath('data.status', 'active');
            $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id, 'status' => 'active']);
            $this->assertDatabaseHas('users', ['id' => $student->id, 'status' => 'active']);
        }
    }

    // ---- Enrollment requests & students -----------------------------------

    public function test_enrollment_requests_approve_reject_profile_and_points_adjust(): void
    {
        [$teacher, $token] = $this->makeTeacher([], []);
        $course = $this->makeCourse($teacher);
        $student = $this->makeStudent(['name' => 'Request Student']);
        $student2 = $this->makeStudent(['name' => 'Second Student']);
        $request = EnrollmentRequest::create([
            'user_id' => $student->id, 'course_id' => $course->id,
            'student_message' => 'Please accept me', 'status' => 'pending',
        ]);
        $request2 = EnrollmentRequest::create([
            'user_id' => $student2->id, 'course_id' => $course->id,
            'student_message' => 'Me too', 'status' => 'pending',
        ]);

        $this->withToken($token)->getJson('/api/v1/teacher/enrollment-requests?tab=requests')
            ->assertOk()
            ->assertJsonPath('data.active_tab', 'requests')
            ->assertJsonPath('data.stats.pending_count', 2)
            ->assertJsonPath('data.requests.meta.total', 2)
            ->assertJsonPath('data.requests.data.0.user.student_profile.education_level', 'Bachelor');

        // Full student profile by request
        $this->withToken($token)->getJson("/api/v1/teacher/enrollment-requests/{$request->id}/student")
            ->assertOk()
            ->assertJsonPath('data.name', 'Request Student')
            ->assertJsonPath('data.education_level', 'Bachelor')
            ->assertJsonPath('data.profile_complete', true);

        // Approve
        $this->withToken($token)->postJson("/api/v1/teacher/enrollment-requests/{$request->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.request.status', 'approved')
            ->assertJsonPath('data.enrollment.status', 'active');

        $this->assertDatabaseHas('enrollments', ['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active']);
        $this->assertDatabaseHas('enrollment_requests', ['id' => $request->id, 'status' => 'approved']);

        // Double approve rejected
        $this->withToken($token)->postJson("/api/v1/teacher/enrollment-requests/{$request->id}/approve")
            ->assertStatus(422)->assertJsonPath('success', false);

        // Reject another request (requires reason)
        $this->withToken($token)->postJson("/api/v1/teacher/enrollment-requests/{$request2->id}/reject", [])
            ->assertStatus(422);
        $this->withToken($token)->postJson("/api/v1/teacher/enrollment-requests/{$request2->id}/reject", [
            'reason' => 'Course is already full for this cohort',
        ])->assertOk()->assertJsonPath('data.request.status', 'rejected');
        $this->assertDatabaseHas('enrollment_requests', ['id' => $request2->id, 'status' => 'rejected']);

        // Profile by user + points adjust
        $this->withToken($token)->getJson("/api/v1/teacher/students/{$student->id}/profile")
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.points_history', []);

        $this->withToken($token)->postJson("/api/v1/teacher/students/{$student->id}/points/adjust", [
            'amount' => 20, 'reason' => 'Welcome bonus', 'course_id' => $course->id,
        ])->assertOk()
            ->assertJsonPath('data.new_score', 20)
            ->assertJsonPath('data.new_total', 20)
            ->assertJsonPath('data.point.amount', 20);

        // Unrelated student cannot be viewed or adjusted
        $stranger = $this->makeStudent();
        $this->withToken($token)->getJson("/api/v1/teacher/students/{$stranger->id}/profile")->assertForbidden();
        $this->withToken($token)->postJson("/api/v1/teacher/students/{$stranger->id}/points/adjust", [
            'amount' => 5, 'reason' => 'Nope',
        ])->assertForbidden();
    }

    public function test_teacher_cannot_manage_another_teachers_enrollment_requests(): void
    {
        [$teacher, $token] = $this->makeTeacher([], []);
        [$otherTeacher] = $this->makeTeacher([], []);
        $otherCourse = $this->makeCourse($otherTeacher);
        $student = $this->makeStudent();
        $request = EnrollmentRequest::create([
            'user_id' => $student->id, 'course_id' => $otherCourse->id, 'status' => 'pending',
        ]);

        $this->withToken($token)->postJson("/api/v1/teacher/enrollment-requests/{$request->id}/approve")->assertForbidden();
        $this->withToken($token)->postJson("/api/v1/teacher/enrollment-requests/{$request->id}/reject", ['reason' => 'Not allowed at all'])->assertForbidden();
        $this->withToken($token)->getJson("/api/v1/teacher/enrollment-requests/{$request->id}/student")->assertForbidden();
    }

    // ---- Teacher quizzes ---------------------------------------------------

    public function test_teacher_quiz_crud_questions_publish_and_isolation(): void
    {
        [$teacher, $token] = $this->makeTeacher([], []);
        [$otherTeacher, $otherToken] = $this->makeTeacher([], []);
        $course = $this->makeCourse($teacher);
        $otherCourse = $this->makeCourse($otherTeacher);
        $lesson = $course->lessons()->create(['title' => 'Intro', 'order' => 1]);
        $student = $this->makeStudent();
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'active']);

        // Cannot create quiz for another teacher's course
        $this->withToken($token)->postJson('/api/v1/teacher/quizzes', [
            'course_id' => $otherCourse->id, 'title' => 'Illegal', 'xp_reward' => 10, 'max_attempts' => 1,
        ])->assertStatus(422);

        $quizId = $this->withToken($token)->postJson('/api/v1/teacher/quizzes', [
            'course_id' => $course->id, 'lesson_id' => $lesson->id,
            'title' => 'Midterm Quiz', 'description' => 'Chapters 1-2',
            'duration_minutes' => 30, 'xp_reward' => 50, 'max_attempts' => 2,
        ])->assertCreated()
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('data.status', 'draft')
            ->json('data.id');

        // Publishing without questions fails
        $this->withToken($token)->postJson("/api/v1/teacher/quizzes/{$quizId}/publish")
            ->assertStatus(422);

        // Add questions
        $questionId = $this->withToken($token)->postJson("/api/v1/teacher/quizzes/{$quizId}/questions", [
            'question' => 'What is 2 + 2?',
            'type' => 'multiple_choice',
            'options' => ['3', '4', '5'],
            'correct_answer' => '4',
        ])->assertCreated()->assertJsonPath('data.points', 1)->json('data.id');

        // NB: SQLite's original enum check does not include fill_in_blank (MySQL does),
        // so the second question uses short_answer in this test suite.
        $this->withToken($token)->postJson("/api/v1/teacher/quizzes/{$quizId}/questions", [
            'question' => 'Explain what Laravel is in one word.',
            'type' => 'short_answer',
            'correct_answer' => 'Framework',
        ])->assertCreated()->assertJsonPath('data.correct_answer', 'Framework');

        $this->withToken($token)->getJson("/api/v1/teacher/quizzes/{$quizId}/questions")
            ->assertOk()->assertJsonCount(2, 'data.questions');

        // Update + publish
        $this->withToken($token)->putJson("/api/v1/teacher/quizzes/{$quizId}", [
            'title' => 'Midterm Quiz Updated', 'description' => 'Chapters 1-3',
            'duration_minutes' => 45, 'xp_reward' => 60, 'max_attempts' => 3,
        ])->assertOk()->assertJsonPath('data.title', 'Midterm Quiz Updated');

        $this->withToken($token)->postJson("/api/v1/teacher/quizzes/{$quizId}/publish")
            ->assertOk()->assertJsonPath('data.is_published', true)
            ->assertJsonPath('data.status', 'published');

        $this->assertDatabaseHas('notifications', ['user_id' => $student->id, 'type' => 'exam_published']);

        // Index & show
        $this->withToken($token)->getJson('/api/v1/teacher/quizzes')
            ->assertOk()
            ->assertJsonPath('data.stats.total', 1)
            ->assertJsonPath('data.stats.published', 1)
            ->assertJsonPath('data.quizzes.0.questions_count', 2)
            ->assertJsonPath('data.courses.0.id', $course->id);

        $this->withToken($token)->getJson("/api/v1/teacher/quizzes/{$quizId}")
            ->assertOk()
            ->assertJsonPath('data.stats.questions_count', 2)
            ->assertJsonPath('data.questions.0.correct_answer', '4');

        // Ownership isolation
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson("/api/v1/teacher/quizzes/{$quizId}")->assertForbidden();
        $this->withToken($otherToken)->putJson("/api/v1/teacher/quizzes/{$quizId}", [
            'title' => 'Hacked', 'xp_reward' => 1, 'max_attempts' => 1,
        ])->assertForbidden();
        $this->withToken($otherToken)->deleteJson("/api/v1/teacher/quizzes/{$quizId}")->assertForbidden();
        $this->withToken($otherToken)->getJson('/api/v1/teacher/quizzes')->assertOk()->assertJsonPath('data.stats.total', 0);

        // Delete question + delete quiz
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->deleteJson("/api/v1/teacher/quizzes/{$quizId}/questions/{$questionId}")->assertOk();
        $this->withToken($token)->getJson("/api/v1/teacher/quizzes/{$quizId}/questions")
            ->assertOk()->assertJsonCount(1, 'data.questions');

        $this->withToken($token)->deleteJson("/api/v1/teacher/quizzes/{$quizId}")->assertOk();
        $this->assertDatabaseMissing('quizzes', ['id' => $quizId]);
    }
}
