<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Idle sign-out, Sign in with Google, the media library, one admin user per team member. */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $email = 'a@example.com'): AdminUser
    {
        return AdminUser::create(['name' => 'T', 'email' => $email, 'password' => 'x-password-1']);
    }

    public function test_idle_admin_is_signed_out(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->withSession(['admin_last_seen' => time() - 31 * 60])->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
    }

    public function test_active_admin_stays_in_and_zero_means_never(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->withSession(['admin_last_seen' => time() - 10 * 60])->get('/admin')->assertOk();
        SiteSetting::put('admin_idle_minutes', '0');
        $this->withSession(['admin_last_seen' => time() - 5000 * 60])->get('/admin')->assertOk();
    }

    public function test_idle_time_can_be_changed_in_login_security(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->put('/admin/settings/security', ['lockout_attempts' => 5, 'lockout_minutes' => 15, 'admin_idle_minutes' => 10])->assertSessionHasNoErrors();
        $this->assertSame('10', SiteSetting::get('admin_idle_minutes'));
    }

    public function test_google_button_is_hidden_until_configured(): void
    {
        $this->page('/admin/login')->assertDontSee('Sign in with Google');
        $this->get('/admin/google')->assertNotFound();
        SiteSetting::put('google_client_id', 'cid');
        SiteSetting::putSecret('google_client_secret', 'sec');
        $this->page('/admin/login')->assertSee('Sign in with Google');
        $this->get('/admin/google')->assertRedirectContains('accounts.google.com');
    }

    private function googleSetup(): void
    {
        SiteSetting::put('google_client_id', 'cid');
        SiteSetting::putSecret('google_client_secret', 'sec');
    }

    public function test_google_signs_in_an_existing_admin_only(): void
    {
        $this->googleSetup();
        $this->admin('team@example.com');
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 't']),
            'openidconnect.googleapis.com/*' => Http::sequence()
                ->push(['email' => 'Team@Example.com', 'email_verified' => true])
                ->push(['email' => 'stranger@example.com', 'email_verified' => true])
                ->push(['email' => 'team@example.com', 'email_verified' => false]),
        ]);
        $this->withSession(['google_state' => 'abc'])->get('/admin/google/callback?state=abc&code=x')->assertRedirect('/admin');
        $this->assertAuthenticated('admin');
        $this->post('/admin/logout');
        $this->withSession(['google_state' => 'abc'])->get('/admin/google/callback?state=abc&code=x')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
        $this->withSession(['google_state' => 'abc'])->get('/admin/google/callback?state=abc&code=x')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
    }

    public function test_google_refuses_a_wrong_state(): void
    {
        $this->googleSetup();
        $this->admin('team@example.com');
        Http::fake();
        $this->withSession(['google_state' => 'abc'])->get('/admin/google/callback?state=zzz&code=x')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
        Http::assertNothingSent();
    }

    public function test_media_library_upload_describe_delete(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/media')->assertOk();
        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('beach.jpg', 900, 600)], 'alt' => 'A beach'])->assertSessionHasNoErrors();
        $m = Media::first();
        $this->assertNotNull($m);
        $this->assertSame('A beach', $m->alt);
        Storage::disk('public')->assertExists($m->path);
        $this->get('/admin/media')->assertSee('A beach');
        $this->put('/admin/media/'.$m->id, ['alt' => 'Sunny beach'])->assertSessionHasNoErrors();
        $this->assertSame('Sunny beach', $m->fresh()->alt);
        $this->delete('/admin/media/'.$m->id);
        $this->assertSame(0, Media::count());
        Storage::disk('public')->assertMissing($m->path);
    }

    public function test_media_rejects_non_images(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->post('/admin/media', ['files' => [UploadedFile::fake()->create('x.php', 5, 'text/plain')]])->assertSessionHasErrors('files.0');
    }

    public function test_each_team_member_gets_their_own_admin_user(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $pw = 'long-enough-pass-1';
        $this->post('/admin/users', ['name' => 'Sam', 'email' => 'sam@example.com', 'password' => $pw])->assertRedirect('/admin/users');
        $sam = AdminUser::where('email', 'sam@example.com')->firstOrFail();
        $this->assertDatabaseHas('revisions', ['type' => 'admin_user', 'action' => 'created', 'subject_id' => $sam->id]);
        $this->put('/admin/users/'.$sam->id, ['name' => 'Sam Two', 'email' => 'sam@example.com', 'password' => ''])->assertRedirect('/admin/users');
        $this->assertSame('Sam Two', $sam->fresh()->name);
        $this->delete('/admin/users/'.$sam->id)->assertRedirect('/admin/users');
        $this->assertSoftDeleted('admin_users', ['id' => $sam->id]);
    }

    public function test_existing_images_in_storage_can_be_added_to_the_library(): void
    {
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        foreach (['media/pic-abc-480.webp', 'media/pic-abc-1280.webp', 'content/2026/01/solo.png'] as $f) {
            Storage::disk('public')->put($f, $png);
        }
        $this->actingAs($this->admin(), 'admin');
        $this->post('/admin/media/import')->assertSessionHas('status');
        $this->assertSame(1, Media::where('path', 'like', 'media/pic%')->count());
        $this->assertSame(1, Media::where('path', 'content/2026/01/solo.png')->count());
        $site = Media::where('path', 'like', 'wp-content/uploads/%')->first();
        $this->assertNotNull($site, 'the website pictures are listed');
        $this->assertTrue($site->isSite());
        $this->assertStringStartsWith('/wp-content/uploads/', $site->url());
        $before = Media::count();
        $this->assertSame('media/pic-abc-1280.webp', Media::where('path', 'like', 'media/pic%')->first()->path);
        $this->post('/admin/media/import')->assertSessionHas('status', 'Every image in storage is already listed.');
        $this->assertSame($before, Media::count());
        $this->delete('/admin/media/'.$site->id);
        $this->assertFileExists(public_path($site->path), 'the website picture itself is kept');
    }
}
