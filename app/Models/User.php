<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'status', 'avatar', 'cover_image', 'bio', 'xp', 'phone', 'department', 'experience_years', 'cv_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'status', 'avatar', 'cover_image', 'bio', 'xp',
        'phone', 'department', 'experience_years', 'cv_path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Normalize a username before storing or comparing it.
     */
    public static function normalizeUsername(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::lower($value);
    }

    /**
     * Build a unique, login-safe username from a name or email address.
     */
    public static function generateUniqueUsername(?string $name = null, ?string $email = null): string
    {
        $raw = Str::before((string) $email, '@');
        if ($raw === '') {
            $raw = (string) $name;
        }

        $base = preg_replace('/[^a-z0-9_-]+/', '', Str::lower($raw));
        if (strlen($base) < 3) {
            $base = 'user';
        }
        $base = substr($base, 0, 24);

        $username = $base;
        $suffix = 1;
        while (static::where('username', $username)->exists()) {
            $tail = (string) $suffix++;
            $username = substr($base, 0, 30 - strlen($tail)) . $tail;
        }

        return $username;
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function teacher()
    {
        return $this->hasOne(Teacher::class);
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    public function studentProfile()
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function wishlistedCourses()
    {
        return $this->belongsToMany(Course::class, 'wishlists')->withTimestamps();
    }

    public function achievements()
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
                    ->withPivot('earned_at')
                    ->withTimestamps();
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function points()
    {
        return $this->hasMany(Point::class, 'user_id')->latest();
    }

    public function leaderboard()
    {
        return $this->hasOne(Leaderboard::class);
    }

    public function eventRegistrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function registeredEvents()
    {
        return $this->belongsToMany(Event::class, 'event_registrations')
            ->withPivot('status', 'created_at')
            ->withTimestamps();
    }

    public function hasSubmittedTeacherProfile(): bool
    {
        return $this->teacher()->exists();
    }

    public function isPendingApproval(): bool
    {
        return $this->status === 'pending';
    }

    public function isActiveTeacher(): bool
    {
        return $this->role === 'teacher' && $this->status === 'active';
    }

    public function dashboardRoute(): string
    {
        return match($this->role) {
            'teacher' => route('teacher.dashboard'),
            'admin'   => route('admin.dashboard'),
            default   => route('student.dashboard'),
        };
    }

    public function totalScore(): int
    {
        return (int) $this->points()->sum('amount');
    }

    public function earnedPoints(): int
    {
        return (int) $this->points()->where('amount', '>', 0)->sum('amount');
    }

    public function deductedPoints(): int
    {
        return (int) abs($this->points()->where('amount', '<', 0)->sum('amount'));
    }

    public function currentScore(): int
    {
        return $this->totalScore();
    }

    public function leaderboardRank(?int $courseId = null): ?int
    {
        $myScore = (int) Point::where('user_id', $this->id)
            ->when($courseId, fn($q) => $q->where('course_id', $courseId))
            ->sum('amount');

        if ($myScore <= 0) {
            return null;
        }

        $higherUsers = \Illuminate\Support\Facades\DB::table('points')
            ->selectRaw('user_id, SUM(amount) as total')
            ->when($courseId, fn($q) => $q->where('course_id', $courseId))
            ->groupBy('user_id')
            ->having('total', '>', $myScore)
            ->get()
            ->count();

        return $higherUsers + 1;
    }

    /**
     * Simple level progression based on total score.
     */
    public function level(): array
    {
        $score = $this->totalScore();
        $level = (int) floor($score / 100) + 1;
        $progress = $score % 100;
        $nextThreshold = $level * 100;

        return [
            'level' => $level,
            'progress' => $progress,
            'next_threshold' => $nextThreshold,
            'title' => match(true) {
                $level >= 10 => 'Master',
                $level >= 7 => 'Expert',
                $level >= 4 => 'Skilled',
                default => 'Beginner',
            },
        ];
    }

    public function completedLessons()
    {
        return $this->hasMany(CompletedLesson::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function publicAvatarUrl(): string
    {
        if (!$this->avatar) {
            return 'https://ui-avatars.com/api/?name=' . urlencode($this->name ?: 'Teacher') . '&size=300&background=2563eb&color=fff';
        }

        if (str_starts_with($this->avatar, 'http')) {
            return $this->avatar;
        }

        if (str_starts_with($this->avatar, '/storage/') || str_starts_with($this->avatar, 'storage/')) {
            return asset(ltrim($this->avatar, '/'));
        }

        return asset('storage/' . $this->avatar);
    }

    public function hasCompleteTeacherPublicProfile(): bool
    {
        $teacherProfile = $this->relationLoaded('teacher')
            ? $this->teacher
            : $this->teacher()->first();

        if (!$teacherProfile) {
            return false;
        }

        return filled($this->name)
            && filled($this->department)
            && filled($this->bio)
            && mb_strlen(trim(strip_tags($this->bio))) >= 30
            && filled($teacherProfile->specialization)
            && filled($teacherProfile->expertise);
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }
}
