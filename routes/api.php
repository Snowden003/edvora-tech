<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\BookApiController;
use App\Http\Controllers\Api\V1\CertificateApiController;
use App\Http\Controllers\Api\V1\CourseApiController;
use App\Http\Controllers\Api\V1\EnrollmentApiController;
use App\Http\Controllers\Api\V1\EventApiController;
use App\Http\Controllers\Api\V1\LeaderboardApiController;
use App\Http\Controllers\Api\V1\MyCourseApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\ProfileApiController;
use App\Http\Controllers\Api\V1\QuizApiController;
use App\Http\Controllers\Api\V1\RoadmapApiController;
use App\Http\Controllers\Api\V1\ScoringHelpApiController;
use App\Http\Controllers\Api\V1\StudentDashboardApiController;
use App\Http\Controllers\Api\V1\TeacherCourseApiController;
use App\Http\Controllers\Api\V1\TeacherDashboardApiController;
use App\Http\Controllers\Api\V1\TeacherEnrollmentApiController;
use App\Http\Controllers\Api\V1\TeacherQuizApiController;
use App\Http\Controllers\Api\V1\WishlistApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Flutter / mobile)
|--------------------------------------------------------------------------
| Base: /api/v1  ·  Auth: Laravel Sanctum bearer tokens.
| Envelope: { success, message, data } (+ links/meta for paginated lists).
| Public legacy endpoints GET /api/events and GET /api/widget-data
| remain defined in routes/web.php untouched.
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ---- Public -------------------------------------------------------
    Route::post('/auth/register', [AuthApiController::class, 'register'])->middleware('throttle:5,1')->name('auth.register');
    Route::post('/auth/login', [AuthApiController::class, 'login'])->middleware('throttle:5,1')->name('auth.login');
    Route::post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword'])->middleware('throttle:5,1')->name('auth.forgot-password');
    Route::post('/auth/reset-password', [AuthApiController::class, 'resetPassword'])->middleware('throttle:10,1')->name('auth.reset-password');

    Route::get('/courses', [CourseApiController::class, 'index'])->name('courses.index');
    Route::get('/courses/categories', [CourseApiController::class, 'categories'])->name('courses.categories');
    Route::get('/courses/{slug}', [CourseApiController::class, 'show'])->middleware('auth:sanctum')->name('courses.show');

    Route::get('/events', [EventApiController::class, 'index'])->name('events.index');
    Route::get('/events/{slug}', [EventApiController::class, 'show'])->name('events.show');

    Route::get('/books', [BookApiController::class, 'index'])->name('books.index');
    Route::get('/books/{slug}', [BookApiController::class, 'show'])->name('books.show');
    Route::get('/roadmap', [RoadmapApiController::class, 'index'])->name('roadmap.index');

    // ---- Authenticated (Sanctum) --------------------------------------
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthApiController::class, 'me'])->name('auth.me');
        Route::post('/auth/verify-otp', [AuthApiController::class, 'verifyOtp'])->middleware('throttle:10,1')->name('auth.verify-otp');
        Route::post('/auth/resend-otp', [AuthApiController::class, 'resendOtp'])->middleware('throttle:5,1')->name('auth.resend-otp');
        Route::post('/auth/logout', [AuthApiController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/logout-all', [AuthApiController::class, 'logoutAll'])->name('auth.logout-all');

        Route::get('/profile', [ProfileApiController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileApiController::class, 'update'])->name('profile.update');
        Route::post('/profile', [ProfileApiController::class, 'update'])->name('profile.update.post');
        Route::put('/profile/student', [ProfileApiController::class, 'updateStudentProfile'])->name('profile.student.update');
        Route::post('/profile/student', [ProfileApiController::class, 'updateStudentProfile'])->name('profile.student.update.post');
        Route::post('/profile/change-password', [ProfileApiController::class, 'changePassword'])->name('profile.change-password');
        Route::delete('/profile', [ProfileApiController::class, 'deleteAccount'])->name('profile.delete');

        // Shared notifications (students + teachers)
        Route::get('/notifications', [NotificationApiController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread-count', [NotificationApiController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::post('/notifications/mark-all-read', [NotificationApiController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('/notifications/{id}/read', [NotificationApiController::class, 'markAsRead'])->name('notifications.read');
        Route::delete('/notifications/delete-all', [NotificationApiController::class, 'destroyAll'])->name('notifications.destroy-all');
        Route::delete('/notifications/{id}', [NotificationApiController::class, 'destroy'])->name('notifications.destroy');
        Route::post('/notifications/read-all', [NotificationApiController::class, 'markAllAsRead'])->name('notifications.read-all');

        // ---- Student portal mirror (web /student/*) --------------------
        Route::middleware(['role:student', 'verified.student'])->group(function () {
            Route::get('/dashboard', [StudentDashboardApiController::class, 'index'])->name('dashboard');
            Route::get('/certificates', [CertificateApiController::class, 'index'])->name('certificates.index');
            Route::get('/leaderboard', [LeaderboardApiController::class, 'index'])->name('leaderboard.index');
            Route::get('/scoring-help', [ScoringHelpApiController::class, 'index'])->name('scoring-help.index');

            Route::post('/events/{id}/register', [EventApiController::class, 'register'])->name('events.register');

            Route::get('/enrollments', [EnrollmentApiController::class, 'index'])->name('enrollments.index');
            Route::post('/enrollments/{course}', [EnrollmentApiController::class, 'enroll'])->name('enrollments.store');

            Route::get('/wishlist', [WishlistApiController::class, 'index'])->name('wishlist.index');
            Route::post('/wishlist/{course}', [WishlistApiController::class, 'toggle'])->name('wishlist.toggle');

            // My courses + learning hub
            Route::get('/courses/{slug}/learn', [MyCourseApiController::class, 'learn'])->name('courses.learn');
            Route::post('/courses/{slug}/lessons/{lesson}/toggle', [MyCourseApiController::class, 'toggleLesson'])->name('courses.lessons.toggle');
            Route::post('/courses/{slug}/reviews', [MyCourseApiController::class, 'storeReview'])->name('courses.reviews.store');
            Route::post('/reviews/{review}/like', [MyCourseApiController::class, 'toggleReviewLike'])->name('reviews.like');
            Route::post('/courses/{slug}/sessions/join', [MyCourseApiController::class, 'joinSession'])->name('courses.sessions.join');
            Route::get('/courses/{slug}/chat', [MyCourseApiController::class, 'chatIndex'])->name('courses.chat.index');
            Route::post('/courses/{slug}/chat', [MyCourseApiController::class, 'chatStore'])->name('courses.chat.store');
            Route::delete('/courses/{slug}/chat/{messageId}', [MyCourseApiController::class, 'chatDestroy'])->name('courses.chat.destroy');

            // Live class session polling / leave / global active-class check
            Route::get('/courses/{slug}/check-session', [MyCourseApiController::class, 'checkSession'])->name('courses.check-session');
            Route::post('/courses/{slug}/sessions/leave', [MyCourseApiController::class, 'leaveSession'])->name('courses.sessions.leave');
            Route::get('/active-class/check', [MyCourseApiController::class, 'checkActiveClass'])->name('active-class.check');

            // Enrollment requests (closed / special cases)
            Route::get('/courses/{slug}/enrollment-request', [MyCourseApiController::class, 'enrollmentRequestStatus'])->name('courses.enrollment-request.status');
            Route::post('/courses/{slug}/enrollment-request', [MyCourseApiController::class, 'enrollmentRequestStore'])->name('courses.enrollment-request.store');
            Route::delete('/enrollment-requests/{requestId}', [MyCourseApiController::class, 'enrollmentRequestCancel'])->name('enrollment-requests.cancel');

            // Quizzes / exams (student attempt flow)
            Route::get('/quizzes', [QuizApiController::class, 'index'])->name('quizzes.index');
            Route::get('/quizzes/{quiz}', [QuizApiController::class, 'show'])->name('quizzes.show');
            Route::get('/quizzes/{quiz}/take', [QuizApiController::class, 'take'])->name('quizzes.take');
            Route::post('/quizzes/{quiz}/submit', [QuizApiController::class, 'submit'])->name('quizzes.submit');
        });

        // ---- Teacher portal mirror (web /teacher/*) --------------------
        Route::prefix('teacher')->name('teacher.')->middleware('role:teacher')->group(function () {
            // Dashboard + onboarding remain accessible while pending approval.
            Route::get('/dashboard', [TeacherDashboardApiController::class, 'index'])->name('dashboard');
            Route::get('/onboarding', [TeacherDashboardApiController::class, 'onboarding'])->name('onboarding');
            Route::post('/onboarding', [TeacherDashboardApiController::class, 'submitOnboarding'])->name('onboarding.submit');

            Route::get('/courses', [TeacherDashboardApiController::class, 'courses'])->name('courses.index');

            // Enrollment requests & students
            Route::prefix('enrollment-requests')->name('enrollment-requests.')->group(function () {
                Route::get('/', [TeacherEnrollmentApiController::class, 'index'])->name('index');
                Route::get('/{enrollmentRequest}/student', [TeacherEnrollmentApiController::class, 'studentProfileByRequest'])->name('student');
                Route::post('/{enrollmentRequest}/approve', [TeacherEnrollmentApiController::class, 'approve'])->name('approve');
                Route::post('/{enrollmentRequest}/reject', [TeacherEnrollmentApiController::class, 'reject'])->name('reject');
            });
            Route::get('/students/{user}/profile', [TeacherEnrollmentApiController::class, 'studentProfile'])->name('students.profile');
            Route::post('/students/{user}/points/adjust', [TeacherEnrollmentApiController::class, 'adjustPoints'])->name('students.points.adjust');

            // Course detail + actions
            Route::prefix('courses/{id}')->name('courses.')->group(function () {
                Route::get('/', [TeacherCourseApiController::class, 'show'])->name('show');
                Route::post('/toggle-enrollment', [TeacherCourseApiController::class, 'toggleEnrollment'])->name('toggle-enrollment');
                Route::post('/regenerate-referral', [TeacherCourseApiController::class, 'regenerateReferral'])->name('referral.regenerate');
                Route::post('/ai-translate', [TeacherCourseApiController::class, 'translateWithAi'])->name('ai-translate');
                Route::post('/documents', [TeacherCourseApiController::class, 'uploadDocument'])->name('documents.upload');
                Route::delete('/documents/{docId}', [TeacherCourseApiController::class, 'deleteDocument'])->name('documents.delete');
                Route::post('/sessions/start', [TeacherCourseApiController::class, 'startClass'])->name('sessions.start');
                Route::post('/sessions/end', [TeacherCourseApiController::class, 'endClass'])->name('sessions.end');
                Route::post('/sessions/activity', [TeacherCourseApiController::class, 'sessionActivity'])->name('sessions.activity');
                Route::get('/sessions/{sessionId}/participants', [TeacherCourseApiController::class, 'sessionParticipants'])->name('sessions.participants');
                Route::post('/sessions/{sessionId}/attendance', [TeacherCourseApiController::class, 'saveAttendance'])->name('sessions.attendance');
                Route::post('/notes', [TeacherCourseApiController::class, 'storeNote'])->name('notes.store');
                Route::put('/notes/{noteId}', [TeacherCourseApiController::class, 'updateNote'])->name('notes.update');
                Route::delete('/notes/{noteId}', [TeacherCourseApiController::class, 'deleteNote'])->name('notes.delete');
                Route::post('/lessons', [TeacherCourseApiController::class, 'storeLesson'])->name('lessons.store');
                Route::put('/lessons/{lessonId}', [TeacherCourseApiController::class, 'updateLesson'])->name('lessons.update');
                Route::delete('/lessons/{lessonId}', [TeacherCourseApiController::class, 'deleteLesson'])->name('lessons.delete');
                Route::post('/students/{userId}/ban', [TeacherCourseApiController::class, 'banStudent'])->name('students.ban');
                Route::post('/students/{userId}/unban', [TeacherCourseApiController::class, 'unbanStudent'])->name('students.unban');
                Route::get('/points', [TeacherCourseApiController::class, 'points'])->name('points');
                Route::post('/points', [TeacherCourseApiController::class, 'storePoints'])->name('points.store');
                Route::get('/points/students/{userId}', [TeacherCourseApiController::class, 'studentPointsHistory'])->name('points.student');
                Route::get('/chat', [TeacherCourseApiController::class, 'chatIndex'])->name('chat.index');
                Route::post('/chat', [TeacherCourseApiController::class, 'chatStore'])->name('chat.store');
                Route::delete('/chat/{messageId}', [TeacherCourseApiController::class, 'chatDestroy'])->name('chat.destroy');
                Route::post('/chat/{messageId}/pin', [TeacherCourseApiController::class, 'chatTogglePin'])->name('chat.pin');
            });

            // Quizzes / exams management
            Route::prefix('quizzes')->name('quizzes.')->group(function () {
                Route::get('/', [TeacherQuizApiController::class, 'index'])->name('index');
                Route::post('/', [TeacherQuizApiController::class, 'store'])->name('store');
                Route::get('/{quiz}', [TeacherQuizApiController::class, 'show'])->name('show');
                Route::put('/{quiz}', [TeacherQuizApiController::class, 'update'])->name('update');
                Route::delete('/{quiz}', [TeacherQuizApiController::class, 'destroy'])->name('destroy');
                Route::get('/{quiz}/questions', [TeacherQuizApiController::class, 'questions'])->name('questions');
                Route::post('/{quiz}/questions', [TeacherQuizApiController::class, 'storeQuestion'])->name('questions.store');
                Route::delete('/{quiz}/questions/{question}', [TeacherQuizApiController::class, 'destroyQuestion'])->name('questions.destroy');
                Route::post('/{quiz}/publish', [TeacherQuizApiController::class, 'publish'])->name('publish');
            });
        });
    });
});
