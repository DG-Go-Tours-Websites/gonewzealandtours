<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The saved site's forms post to /wp-admin/admin-ajax.php and become enquiries. */
class EnquiryFormTest extends TestCase
{
    use RefreshDatabase;

    private function submit(int $formId, array $fields)
    {
        $payload = ['id' => $formId, 'fields' => array_map(fn ($id, $v) => ['id' => $id, 'value' => $v], array_keys($fields), $fields)];

        return $this->post('/wp-admin/admin-ajax.php', ['action' => 'nf_ajax_submit', 'formData' => json_encode($payload)]);
    }

    public function test_contact_form_creates_an_enquiry(): void
    {
        $r = $this->submit(1, [336 => 'Ann', 337 => 'Lee', 2 => 'Ann@Example.com', 3 => 'Hello there']);
        $r->assertOk()->assertJsonPath('errors', false);
        $e = Enquiry::first();
        $this->assertSame('ann@example.com', $e->email);
        $this->assertSame('Ann', $e->first_name);
        $this->assertSame('Hello there', $e->message);
        $this->assertSame('Contact Me', $e->form_name);
    }

    public function test_quote_form_sends_the_visitor_to_the_thank_you_page(): void
    {
        $this->submit(21, [258 => 'Ann', 260 => 'ann@example.com'])->assertJsonPath('data.actions.redirect', '/thank-you/');
        $this->assertSame(1, Enquiry::count());
    }

    public function test_markup_in_answers_is_stripped(): void
    {
        $this->submit(1, [336 => '<script>alert(1)</script>Ann', 2 => 'ann@example.com']);
        $this->assertStringNotContainsString('<script', Enquiry::first()->first_name);
    }

    public function test_submission_without_email_or_phone_is_not_saved(): void
    {
        $this->submit(1, [336 => 'Ann', 3 => 'no contact details'])->assertJsonPath('errors', true);
        $this->assertSame(0, Enquiry::count());
    }

    public function test_unknown_form_and_wrong_action_are_refused(): void
    {
        $this->submit(9999, [1 => 'x'])->assertJsonPath('errors.form.form', 'This form is not available.');
        $this->post('/wp-admin/admin-ajax.php', ['action' => 'something_else'])->assertStatus(400);
        $this->assertSame(0, Enquiry::count());
    }

    public function test_rate_limit_stops_a_flood(): void
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = $this->submit(1, [2 => "a$i@example.com"])->getStatusCode();
        }
        $this->assertContains(429, $codes);
    }
}
