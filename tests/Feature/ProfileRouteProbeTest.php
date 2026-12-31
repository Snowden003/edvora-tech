<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileRouteProbeTest extends TestCase
{
    use RefreshDatabase;

    public function test_probe(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        foreach (['/profile', '/student/profile', '/student/profile-details', '/profile-details'] as $url) {
            $r = $this->actingAs($student)->get($url);
            fwrite(STDERR, "STUDENT $url => ".$r->getStatusCode()." ".($r->headers->get('location') ?? '')."\n");
        }

        $teacher = User::factory()->create(['role' => 'teacher']);
        // give teacher profile so onboarding middleware passes? check
        foreach (['/profile', '/teacher/onboarding', '/student/profile'] as $url) {
            $r = $this->actingAs($teacher)->get($url);
            fwrite(STDERR, "TEACHER $url => ".$r->getStatusCode()." ".($r->headers->get('location') ?? '')."\n");
        }
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['/profile'] as $url) {
            $r = $this->actingAs($admin)->get($url);
            fwrite(STDERR, "ADMIN $url => ".$r->getStatusCode()." ".($r->headers->get('location') ?? '')."\n");
        }
        $this->assertTrue(true);
    }
}
