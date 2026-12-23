<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPersianVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switch_route_sets_session_and_rejects_invalid_locale(): void
    {
        $response = $this->from('/')->get('/language/fa');

        $response->assertRedirect('/');
        $response->assertSessionHas('edvora_lang', 'fa');
        $response->assertCookie('edvora_lang', 'fa');

        $invalid = $this->get('/language/fr');
        $invalid->assertNotFound();
    }

    public function test_home_page_renders_dari_version_with_rtl_when_locale_is_fa(): void
    {
        $response = $this->withSession(['edvora_lang' => 'fa'])->get('/');

        $response->assertOk();
        $response->assertSee('lang="fa" dir="rtl"', false);
        $response->assertSee('bootstrap.rtl.min.css', false);
        $response->assertSee('rtl-public.css', false);
        $response->assertSee('مهارت‌های پرطرفدار تکنالوژی را بیاموزید.');
        $response->assertSee('مشاهده کورس‌های رایگان');
        $response->assertSee('لینک‌های سریع');
        $response->assertSee(route('language.switch', 'fa'), false);
        $response->assertSee(route('language.switch', 'en'), false);
    }

    public function test_home_page_defaults_to_english_when_no_locale_is_set(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('lang="en" dir="ltr"', false);
        $response->assertSee('Master In-Demand Tech.');
        $response->assertSee('Explore Free Courses');
    }

    public function test_courses_index_ajax_and_detail_render_in_dari(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Amina',
            'role' => 'teacher',
            'status' => 'active',
        ]);
        Teacher::create(['user_id' => $teacher->id, 'is_verified' => true]);

        $category = Category::create([
            'name' => 'Web Development',
            'slug' => 'web-development',
        ]);

        $course = Course::create([
            'category_id' => $category->id,
            'teacher_id' => $teacher->id,
            'title' => 'Laravel Fundamentals',
            'slug' => 'laravel-fundamentals',
            'description' => 'Learn Laravel step by step.',
            'level' => 'beginner',
            'duration_hours' => 12,
            'status' => 'published',
            'is_featured' => true,
            'has_certificate' => true,
        ]);

        $indexResponse = $this->get('/courses?lang=fa');
        $indexResponse->assertOk();
        $indexResponse->assertSee('lang="fa" dir="rtl"', false);
        $indexResponse->assertSee('کورس‌های ما - ادوُرا تِک');
        $indexResponse->assertSee('همه کورس‌ها');
        $indexResponse->assertSee('انکشاف وب');
        $indexResponse->assertSee('مبتدی');
        $indexResponse->assertSee('Laravel Fundamentals');

        $ajaxResponse = $this->withSession(['edvora_lang' => 'fa'])
            ->get('/courses?filter=vip', ['X-Requested-With' => 'XMLHttpRequest']);
        $ajaxResponse->assertOk();
        $ajaxResponse->assertSee('برنامه‌ها و صنف‌های تخصصی ویژه (VIP)');
        $ajaxResponse->assertSee('مشاهده VIP');

        $detailResponse = $this->withSession(['edvora_lang' => 'fa'])->get('/courses/' . $course->slug);
        $detailResponse->assertOk();
        $detailResponse->assertSee('معرفی کورس');
        $detailResponse->assertSee('آنچه خواهید آموخت');
        $detailResponse->assertSee('سرفصل‌ها و نصاب کورس');
        $detailResponse->assertSee('مزایای کورس');
    }

    public function test_books_index_and_detail_render_in_dari(): void
    {
        $category = Category::create([
            'name' => 'Programming',
            'slug' => 'programming',
        ]);

        $book = Book::create([
            'title' => 'Python Guide',
            'slug' => 'python-guide',
            'description' => 'Introductory Python handbook.',
            'author' => 'Sara',
            'category_id' => $category->id,
            'is_published' => true,
        ]);

        $indexResponse = $this->withSession(['edvora_lang' => 'fa'])->get('/books');
        $indexResponse->assertOk();
        $indexResponse->assertSee('lang="fa" dir="rtl"', false);
        $indexResponse->assertSee('کتابخانه کتاب‌های رایگان');
        $indexResponse->assertSee('برنامه‌نویسی');
        $indexResponse->assertSee('مطالعه');
        $indexResponse->assertSee('دانلود');

        $showResponse = $this->withSession(['edvora_lang' => 'fa'])->get('/books/' . $book->slug);
        $showResponse->assertOk();
        $showResponse->assertSee('جزئیات کتاب');
        $showResponse->assertSee('مطالعه آنلاین');
        $showResponse->assertSee('بازگشت به کتابخانه');
    }

    public function test_teachers_index_and_detail_render_in_dari(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Zahra Instructor',
            'role' => 'teacher',
            'status' => 'active',
            'department' => 'Computer Science',
            'bio' => '',
            'experience_years' => null,
        ]);
        Teacher::create([
            'user_id' => $teacher->id,
            'is_verified' => true,
            'years_of_experience' => 4,
        ]);

        $indexResponse = $this->withSession(['edvora_lang' => 'fa'])->get('/teachers');
        $indexResponse->assertOk();
        $indexResponse->assertSee('lang="fa" dir="rtl"', false);
        $indexResponse->assertSee('آشنایی با اساتید ما');
        $indexResponse->assertSee('علوم کمپیوتر');
        $indexResponse->assertSee('مشاهده پروفایل کامل');

        $showResponse = $this->withSession(['edvora_lang' => 'fa'])->get('/teachers/' . $teacher->id);
        $showResponse->assertOk();
        $showResponse->assertSee('سطح تجربه');
        $showResponse->assertSee('کورس‌های استاد Zahra Instructor');
    }
}
