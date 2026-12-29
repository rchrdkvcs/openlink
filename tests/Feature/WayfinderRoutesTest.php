<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\WithConsoleEvents;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WayfinderRoutesTest extends TestCase
{
    use WithConsoleEvents;

    public function test_generated_urls_do_not_contain_the_host_of_the_build_environment(): void
    {
        $path = sys_get_temp_dir().'/wayfinder-'.uniqid();

        try {
            $this->artisan('wayfinder:generate', ['--path' => $path, '--skip-actions' => true, '--skip-database' => true])
                ->assertSuccessful();

            $loginRoutes = File::get($path.'/routes/index.ts');

            $this->assertStringContainsString("url: '/login'", $loginRoutes);
            $this->assertStringNotContainsString("url: '//", $loginRoutes);
        } finally {
            File::deleteDirectory($path);
        }
    }
}
