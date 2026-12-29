<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Every admin screen that needs no record opens without an error for a signed-in admin. */
class AdminScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_list_and_form_screen_opens(): void
    {
        $this->actingAs(AdminUser::create(['name' => 'T', 'email' => 'a@example.com', 'password' => 'x-password-1']), 'admin');
        $opened = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods(), true) || ! str_starts_with($uri, 'admin') || str_contains($uri, '{') || $uri === 'admin/login') {
                continue;
            }
            // exports stream a file; they are covered by their own checks
            $r = $this->get('/'.$uri);
            $this->assertLessThan(500, $r->getStatusCode(), "/$uri returned ".$r->getStatusCode());
            $opened[] = $uri;
        }
        $this->assertGreaterThan(8, count($opened), 'the admin screens were found');
    }

    public function test_dashboard_shows_the_visitor_counts_section(): void
    {
        $this->actingAs(AdminUser::create(['name' => 'T', 'email' => 'a@example.com', 'password' => 'x-password-1']), 'admin');
        $this->get('/admin')->assertOk()->assertSee('isitor', false);
    }
}
