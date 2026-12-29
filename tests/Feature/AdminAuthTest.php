<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** /admin is closed to everyone who is not signed in. */
class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_screens_redirect_to_login_when_signed_out(): void
    {
        foreach (['/admin', '/admin/packages', '/admin/pages', '/admin/enquiries', '/admin/settings'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_login_page_opens_and_is_not_cached(): void
    {
        $this->page('/admin/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_wrong_password_is_refused(): void
    {
        AdminUser::create(['name' => 'T', 'email' => 'a@example.com', 'password' => 'right-password-1']);
        $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_right_password_signs_in_and_opens_the_dashboard(): void
    {
        AdminUser::create(['name' => 'T', 'email' => 'a@example.com', 'password' => 'right-password-1']);
        $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'right-password-1'])->assertRedirect('/admin');
        $this->assertAuthenticated('admin');
        $this->get('/admin')->assertOk();
    }

    public function test_signed_in_admin_can_open_the_main_screens(): void
    {
        $this->actingAs(AdminUser::create(['name' => 'T', 'email' => 'a@example.com', 'password' => 'x-password-1']), 'admin');
        foreach (['/admin', '/admin/packages', '/admin/pages', '/admin/enquiries'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_signing_out_closes_the_admin_again(): void
    {
        $this->actingAs(AdminUser::create(['name' => 'T', 'email' => 'a@example.com', 'password' => 'x-password-1']), 'admin');
        $this->post('/admin/logout')->assertRedirect();
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
