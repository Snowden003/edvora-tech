<?php

namespace Tests\Feature;

use App\Http\Middleware\BlockSensitivePaths;
use Illuminate\Http\Request;
use Tests\TestCase;

class SecurityPathTraversalTest extends TestCase
{
    public function test_traversal_and_dotfile_paths_are_rejected_by_middleware(): void
    {
        $middleware = new BlockSensitivePaths;

        $paths = [
            '/.env',
            '/index.php/../.env',
            '/index.php/%2e%2e/.env',
            '/index.php/..%2f.env',
            '/index.php/%252e%252e/.env',
            '/.git/config',
            '/index.php/../.git/config',
            '/index.php/../composer.json',
            '/index.php/../artisan',
            "/index.php/..%00/.env",
        ];

        foreach ($paths as $path) {
            $request = Request::create($path, 'GET');
            $response = $middleware->handle($request, fn () => response('ok'));

            $this->assertSame(404, $response->getStatusCode(), "Path should be blocked: {$path}");
            $this->assertSame('Not Found', $response->getContent());
        }
    }

    public function test_normal_paths_and_well_known_are_allowed(): void
    {
        $middleware = new BlockSensitivePaths;

        foreach (['/', '/courses/laravel-basics', '/sitemap.xml', '/.well-known/acme-challenge/token'] as $path) {
            $request = Request::create($path, 'GET');
            $response = $middleware->handle($request, fn () => response('ok'));

            $this->assertSame(200, $response->getStatusCode(), "Path should be allowed: {$path}");
        }
    }

    public function test_fallback_never_serves_files_outside_public_directory(): void
    {
        $response = $this->get('/index.php/../.env');

        $response->assertStatus(404);
        $this->assertStringNotContainsString('APP_KEY', $response->getContent());
    }
}
