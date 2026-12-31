# Edvora Mobile API (v1) — ready for Flutter

Laravel Sanctum (bearer tokens) on top of the existing Inertia web app.

## Base URL

- Local dev: `http://127.0.0.1:8000/api/v1` (Android emulator: `http://10.0.2.2:8000/api/v1`)
- Production: `https://edvoratech.com/api/v1`

## Conventions

- All responses: `{ "success": bool, "message": string|null, "data": mixed }`.
  Validation errors return `422` with `errors` keyed by field. All API errors are JSON (never HTML redirects).
- Paginated lists add `links` + `meta` (`current_page`, `last_page`, `per_page`, `total`).
  Notifications `meta` also includes `unread_count`.
- Auth header: `Authorization: Bearer <token>`; token is returned by register/login and stored in Flutter secure storage.
- Enrollment mirrors web rules: student profile must be complete first (`403 profile_incomplete` otherwise).

## Endpoints

### Public
| Method | Path | Description |
|---|---|---|
<<<<<<< HEAD
| POST | `/auth/register` | `{name,username?,email,password,password_confirmation,phone?}` → `201 {user,token,token_type,email_verified}` + welcome mail (with username) + OTP mail (username is auto-generated if omitted) |
| POST | `/auth/login` | `{email,password,device_name?}` or `{username,password,device_name?}` → `{user,token,token_type,email_verified}` (401 bad creds, 403 banned; `email_verified=false` means the app must open the OTP screen) |
| POST | `/auth/forgot-password` | `{email}` → sends 6-digit reset code (valid 10 min); always returns generic success |
| POST | `/auth/reset-password` | `{email,code,password,password_confirmation}` → resets password, revokes existing tokens |
| GET | `/courses?filter=all\|vip\|upcoming\|finished\|popular&search=&category=<slug>&level=&sort=newest\|popular\|rating&page=&per_page=` | published courses, paginated |
| GET | `/courses/categories` | categories with `courses_count` |
| GET | `/events?category=&search=` | upcoming active events (same semantics as web `apiIndex`) |
| GET | `/events/{slug}` | event detail |
| GET | `/books?search=&category=&page=&per_page=` | published library books, paginated |
| GET | `/books/{slug}` | book detail + related books |
| GET | `/roadmap` | active roadmap stages |

### Authenticated (`auth:sanctum`)
> Newly registered students receive a 6-digit OTP by email. Until `POST /auth/verify-otp` succeeds, student-portal endpoints (dashboard, enrollments, courses, quizzes, etc.) return `403` with `success: false`. Auth endpoints (`/auth/me`, `/auth/verify-otp`, `/auth/resend-otp`, `/auth/logout`, `/auth/logout-all`) remain accessible so the app can verify the account.

| Method | Path | Description |
|---|---|---|
| GET | `/courses/{slug}` | detail + lessons + `is_enrolled`/`is_wishlisted` flags |
| GET | `/auth/me` | current user |
| POST | `/auth/verify-otp` | `{code}` (6 digits) → marks email verified |
| POST | `/auth/resend-otp` | throttle 1 min |
| POST | `/auth/logout` | revoke current token |
| POST | `/auth/logout-all` | revoke all tokens |
| GET | `/profile` | user + student/teacher profile + level/score |
| PUT/POST | `/profile` | update name/username/email/phone/bio/department/avatar/cover (multipart ok) |
| DELETE | `/profile` | delete my account `{password}` |
| PUT/POST | `/profile/student` | complete student profile (required before enrollment) |
| POST | `/profile/change-password` | `{current_password,password,password_confirmation}` |
| GET | `/dashboard` | full student dashboard (hero, stats, score hub, weekly activity, course/exam stats, active courses, leaderboard, achievements, certificates, events, notifications, activities, score history) |
| GET | `/enrollments?status=in_progress\|completed\|banned&search=&category=&page=&per_page=` | my courses + counts/avg_progress/categories (web `yourCourses`) |
| GET | `/courses/{slug}/learn` | learning hub: lessons, documents, class notes, sessions, quizzes, stats, reviews, active session |
| POST | `/courses/{slug}/lessons/{lessonId}/toggle` | mark/unmark lesson complete, recalculates progress |
| POST | `/courses/{slug}/reviews` | create/update own course review `{rating, comment}` |
| POST | `/reviews/{reviewId}/like` | toggle like/dislike `{type: like\|dislike}` |
| POST | `/courses/{slug}/sessions/join` | join the active live class session |
| POST | `/courses/{slug}/sessions/leave` | leave the active live class session (records left_at) |
| GET | `/courses/{slug}/check-session` | poll whether a live class is active for this course |
| GET | `/active-class/check` | global check for a running class in any enrolled course |
| GET/POST | `/courses/{slug}/chat` | list / send course chat messages (participants only) |
| DELETE | `/courses/{slug}/chat/{messageId}` | delete a chat message (own message, course teacher, or admin) |
| GET | `/courses/{slug}/enrollment-request` | enrollment state + latest request (pending/approved/rejected) |
| POST | `/courses/{slug}/enrollment-request` | submit (or re-submit) an enrollment request `{message?}` |
| DELETE | `/enrollment-requests/{requestId}` | cancel my pending enrollment request |
| GET | `/quizzes` | enrolled-course quizzes with user stats + summary stats |
| GET | `/quizzes/{id}` | quiz detail (questions without correct answers, leaderboard, attempts) |
| GET | `/quizzes/{id}/take` | start attempt payload with questions |
| POST | `/quizzes/{id}/submit` | submit `{answers: {questionId: value}}`, scores + awards XP |
| GET | `/certificates` | official certificates + completed-course fallback + stats |
| GET | `/leaderboard?range=weekly\|monthly\|all_time&course_id=` | top 20 leaderboard, podium, my rank/XP |
| GET | `/scoring-help` | scoring rules + current level/score progress |
| POST | `/events/{id}/register` | register for an active open event |
| POST | `/enrollments/{courseIdOrSlug}` | enroll (403 if profile incomplete, 422 if closed/full) |
| GET | `/wishlist` | wishlisted courses, paginated |
| POST | `/wishlist/{courseId}` | toggle wishlist |
| GET | `/notifications?unread_only=&type=&page=&per_page=` | my notifications, paginated |
| GET | `/notifications/unread-count` | `{count}` |
| POST | `/notifications/{id}/read` | mark one read (owner only, else 404) |
| POST | `/notifications/mark-all-read` (also `/notifications/read-all`) | mark all read |
| DELETE | `/notifications/delete-all` | delete all my notifications |
| DELETE | `/notifications/{id}` | delete (owner only) |


### Teacher portal (`auth:sanctum` + `role:teacher` + onboarding/pending gates)
Most `/teacher/*` endpoints require a submitted teacher profile (`403 Please complete your teacher profile first.`). Pending-approval teachers may only use `GET /teacher/dashboard` and `GET/POST /teacher/onboarding`; other endpoints return `403 Your account is pending admin approval.`.

| Method | Path | Description |
|---|---|---|
| GET | `/teacher/dashboard?search=&course_id=&status=&page=` | onboarding/pending flags, hero user, stats (students, active courses, avg rating, referrals, enrollments, points awarded), courses, course status/students-per-course chart data, today's sessions, recent enrollments, notifications, paginated enrolled students |
| GET | `/teacher/onboarding` | current teacher profile + departments/specializations options |
| POST | `/teacher/onboarding` | submit teaching profile `{name,bio,department,experience_years,specialization,expertise,phone?,linkedin?,github?,website?}` |
| GET | `/teacher/courses?search=&category=&page=` | my courses with stats, categories and pagination |
| GET | `/teacher/courses/{id}` | course detail with all tabs: enrollments, reviews, documents, active/past sessions, attendance summary, class notes, lessons, scoring rules, course points, referral/link + records, stats |
| POST | `/teacher/courses/{id}/toggle-enrollment` | open/close enrollment |
| POST | `/teacher/courses/{id}/regenerate-referral` | regenerate referral invite link |
| POST | `/teacher/courses/{id}/ai-translate` | `{include_lessons?, save?}` → AI translate course title/description/lessons |
| POST | `/teacher/courses/{id}/documents` | multipart upload PDF `{title, description?, lesson_id?, file}` |
| DELETE | `/teacher/courses/{id}/documents/{docId}` | delete document |
| POST | `/teacher/courses/{id}/sessions/start` | `{meet_link, lesson_id?}` start live class |
| POST | `/teacher/courses/{id}/sessions/end` | `{attendees_count?, note?}` end live class (completes lesson + notifies students) |
| POST | `/teacher/courses/{id}/sessions/activity` | `{session_id, count?}` update participant activity timestamp/count |
| GET | `/teacher/courses/{id}/sessions/{sessionId}/participants` | session participant list |
| POST | `/teacher/courses/{id}/sessions/{sessionId}/attendance` | `{attendance: {userId: present\|late\|absent}}` save attendance + attendance points |
| POST/PUT/DELETE | `/teacher/courses/{id}/notes[/{noteId}]` | class notes CRUD `{class_date, title?, content}` |
| POST/PUT/DELETE | `/teacher/courses/{id}/lessons[/{lessonId}]` | curriculum lessons CRUD `{title, description?, duration_minutes?, order?, is_free?}` |
| POST | `/teacher/courses/{id}/students/{userId}/ban` | `{reason?}` ban student from course |
| POST | `/teacher/courses/{id}/students/{userId}/unban` | unban student |
| GET/POST | `/teacher/courses/{id}/points` | course points overview (students + history + rules) / add points `{user_id, amount, reason, type?}` |
| GET | `/teacher/courses/{id}/points/students/{userId}` | a student's points history in the course |
| GET/POST | `/teacher/courses/{id}/chat` | course chat list / send `{body}` |
| DELETE | `/teacher/courses/{id}/chat/{messageId}` | delete own message |
| POST | `/teacher/courses/{id}/chat/{messageId}/pin` | toggle pin on a message |
| GET | `/teacher/enrollment-requests?tab=requests\|enrolled&course_id=&status=&search=&page=` | enrollment requests + enrolled students with stats and filters |
| POST | `/teacher/enrollment-requests/{id}/approve` | approve request (enrolls student + notifies) |
| POST | `/teacher/enrollment-requests/{id}/reject` | `{reason}` reject request |
| GET | `/teacher/enrollment-requests/{id}/student` | full student profile attached to a request |
| GET | `/teacher/students/{userId}/profile?course_id=` | full student profile (personal, academic, enrollments, points history) |
| POST | `/teacher/students/{userId}/points/adjust` | `{amount, reason, course_id?}` manual points adjustment |
| GET/POST | `/teacher/quizzes` | my quizzes with stats / create quiz `{course_id, title, description?, duration_minutes?, xp_reward?, max_attempts?, lesson_id?}` |
| GET/PUT/DELETE | `/teacher/quizzes/{quiz}` | quiz detail with questions/stats/recent attempts / update / delete |
| GET/POST | `/teacher/quizzes/{quiz}/questions` | list / add question (`multiple_choice`, `true_false`, `short_answer`, `fill_in_blank`) |
| DELETE | `/teacher/quizzes/{quiz}/questions/{question}` | delete question |
| POST | `/teacher/quizzes/{quiz}/publish` | publish quiz + notify enrolled students |

Legacy public endpoints `/api/events` and `/api/widget-data` (web.php) are untouched.

## Flutter quick start

```dart
// pubspec: dio, flutter_secure_storage, (riverpod or bloc)
final dio = Dio(BaseOptions(baseUrl: 'http://10.0.2.2:8000/api/v1'));
dio.interceptors.add(InterceptorsWrapper(onRequest: (o, h) async {
  o.headers['Accept'] = 'application/json';
  final t = await storage.read(key: 'token');
  if (t != null) o.headers['Authorization'] = 'Bearer $t';
  h.next(o);
}));
// login:
final r = await dio.post('/auth/login', data: {'email': e, 'password': p, 'device_name': 'android'});
await storage.write(key: 'token', value: r.data['data']['token']);
```

## Mobile student portal (Flutter)

`mobile_app/lib/features/` now mirrors the Laravel web student portal:

- `dashboard/` — rich student dashboard (`DashboardTab`) + `StudentShell` bottom tabs, notification badge and drawer; the dashboard polls `active-class/check` and shows a live-class banner, and each enrolled course opens a progress sheet.
- `courses/` — My Courses (filters, counts, average progress, categories) and Course Learning (lessons toggle, documents, class notes, sessions join/leave + 30s session polling, quizzes, reviews/likes, chat send/delete).
- `quizzes/` — quizzes list, quiz detail (with attempt history) and quiz-taking screen (timer, question types, auto-submit, result).
- `certificates/` — official certificates + completed-course fallback.
- `leaderboard/` — weekly/monthly/all-time/course leaderboard and scoring help.
- `notifications/` — list, mark one/all read, delete one/all.
- `explore/` — explore courses (detail sheet with enroll, enrollment request/cancel, wishlist, curriculum), events (detail sheet, register), library books (detail sheet, read/download), roadmap.
- `wishlist/` — wishlisted courses page.
- `profile/` — profile overview (avatar upload, edit, password change, account deletion), profile details (with photo upload), logout.

Auth robustness: the Dio client clears the stored token on any `401` and the auth state resets to unauthenticated, so expired sessions return to the login screen instead of erroring on every page.

Routes: `/my-courses`, `/courses/:slug/learn`, `/quizzes`, `/quizzes/:id`, `/quizzes/:id/take`,
`/certificates`, `/leaderboard`, `/scoring-help`, `/notifications`, `/wishlist`, `/profile-details`,
`/explore`, `/events`, `/books`, `/roadmap`.

## Mobile teacher portal (Flutter)

`mobile_app/lib/features/teacher/` mirrors the Laravel web teacher area (role-aware auth + router):
teachers sign in through the same login screen and land on `/teacher/dashboard`; student accounts are kept out of `/teacher/*` and vice versa.

- `data/teacher_repository.dart` — Dio gateway for every `/teacher/*` endpoint above.
- `presentation/teacher_shell.dart` + `teacher_dashboard_screen.dart` — drawer/bottom-nav teacher shell, pending-approval banner, welcome hero + stat tiles, quick actions, course status chart, students-per-course chart, My Courses table, today's schedule, recent enrollments, notifications and enrolled-students list with filters/pagination.
- `teacher_onboarding_screen.dart` — onboarding / pending-profile form (bio, department, experience, specialization, up to 10 skills, links).
- `teacher_courses_screen.dart` + `teacher_course_detail_screen.dart` — your-courses filters/stats/grid and course detail with 11 tabs (syllabus + live class start/end/participants, students + ban/unban, referral invite link, points, reviews, documents upload/delete, session history, attendance summary + per-session marking, class notes CRUD, course chat with pin/delete, curriculum lessons CRUD) plus open/close enrollment and AI translate.
- `teacher_enrollment_requests_screen.dart` + `teacher_student_profile_screen.dart` — enrollment requests (approve/reject/profile) and enrolled students (ban/unban, profile, points adjust).
- `teacher_points_screen.dart` — course points management, per-student points history, manual add/adjust.
- `teacher_quizzes_screen.dart` + `teacher_quiz_detail_screen.dart` — quizzes CRUD, questions (all four types), publish and recent attempts.

Routes: `/teacher/dashboard`, `/teacher/onboarding`, `/teacher/courses`, `/teacher/courses/:id`,
`/teacher/enrollment-requests`, `/teacher/points/:courseId`, `/teacher/points/:courseId/students/:userId`,
`/teacher/students/:userId/profile`, `/teacher/quizzes`, `/teacher/quizzes/:id`, `/teacher/notifications`.

Flutter checks: `flutter analyze` (no issues) and `flutter test` (10 tests incl. student + teacher portal rendering and teacher routing).

## Tests

`php artisan test tests/Feature/Api` — 24 tests covering auth, courses, enrollment,
wishlist, notifications, student dashboard/learning/quizzes/certificates/leaderboard/scoring/profile,
public books/roadmap endpoints, and teacher portal access control, onboarding, dashboard, course tabs/actions,
sessions/attendance/points, enrollment requests, student profiles and quizzes.
