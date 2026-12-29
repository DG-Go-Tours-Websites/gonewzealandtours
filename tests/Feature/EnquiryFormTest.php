<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The saved site's forms post to /wp-admin/admin-ajax.php and become enquiries; required answers are checked on the server too. */
class EnquiryFormTest extends TestCase
{
    use RefreshDatabase;

    private function submit(int $formId, array $fields)
    {
        $payload = ['id' => $formId, 'fields' => array_map(fn ($id, $v) => ['id' => $id, 'value' => $v], array_keys($fields), $fields)];

        return $this->post('/wp-admin/admin-ajax.php', ['action' => 'nf_ajax_submit', 'formData' => json_encode($payload)]);
    }

    /** a complete, valid submission for each form: field id => value */
    private static function complete(int $form): array
    {
        return match ($form) {
            1 => [336 => 'Ann', 337 => 'Lee', 2 => 'ann@example.com', 3 => 'Hello there'],
            3 => [23 => 'Ann', 24 => 'Lee', 25 => 'ann@example.com', 26 => '2125550100', 28 => 'Window seat please'],
            4 => [34 => 'ann@example.com'],
            12 => [121 => 'Ann', 122 => 'Lee', 123 => 'ann@example.com', 124 => '2125550100', 126 => '2027-03-01'],
            21 => [258 => 'Ann', 259 => 'Lee', 260 => 'ann@example.com', 261 => '2125550100', 263 => '2027-03-01'],
            23 => [338 => 'Ann', 339 => 'Lee', 340 => 'ann@example.com', 341 => '2125550100', 343 => '2027-03-01'],
        };
    }

    public static function forms(): array
    {
        return array_map(fn ($f) => [$f], [1, 3, 4, 12, 21, 23]);
    }

    /** the fields each form cannot do without: label => ids to blank (all of them, or the one phone/date) */
    public static function required(): array
    {
        return [
            'contact: first name' => [1, 336], 'contact: last name' => [1, 337], 'contact: email' => [1, 2],
            'quiz: first name' => [3, 23], 'quiz: last name' => [3, 24], 'quiz: email' => [3, 25], 'quiz: phone' => [3, 26],
            'newsletter: email' => [4, 34],
            'enquire: first name' => [12, 121], 'enquire: last name' => [12, 122], 'enquire: email' => [12, 123], 'enquire: phone' => [12, 124], 'enquire: preferred date' => [12, 126],
            'quote: first name' => [21, 258], 'quote: last name' => [21, 259], 'quote: email' => [21, 260], 'quote: phone' => [21, 261], 'quote: preferred date' => [21, 263],
            'escorted quote: first name' => [23, 338], 'escorted quote: last name' => [23, 339], 'escorted quote: email' => [23, 340], 'escorted quote: phone' => [23, 341], 'escorted quote: preferred date' => [23, 343],
        ];
    }

    /** @dataProvider forms */
    #[\PHPUnit\Framework\Attributes\DataProvider('forms')]
    public function test_a_complete_submission_is_saved(int $form): void
    {
        $this->submit($form, self::complete($form))->assertOk()->assertJsonPath('errors', false);
        $this->assertSame(1, Enquiry::count());
        $this->assertSame('ann@example.com', Enquiry::first()->email);
    }

    /** @dataProvider required */
    #[\PHPUnit\Framework\Attributes\DataProvider('required')]
    public function test_each_required_answer_is_needed(int $form, int $field): void
    {
        $fields = self::complete($form);
        $this->assertArrayHasKey($field, $fields);
        unset($fields[$field]);
        $r = $this->submit($form, $fields)->assertOk();
        $this->assertNotFalse($r->json('errors'), "form $form without field $field must be refused");
        $r->assertJsonPath("errors.fields.$field.slug", 'required-error');
        $this->assertSame(0, Enquiry::count(), 'nothing is saved');
    }

    /** @dataProvider required */
    #[\PHPUnit\Framework\Attributes\DataProvider('required')]
    public function test_a_blank_answer_counts_as_missing(int $form, int $field): void
    {
        $fields = self::complete($form);
        $fields[$field] = '   ';
        $this->submit($form, $fields)->assertJsonPath("errors.fields.$field.slug", 'required-error');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_email_must_look_like_an_email(): void
    {
        $f = self::complete(1);
        $f[2] = 'not-an-email';
        $this->submit(1, $f)->assertJsonPath('errors.fields.2.slug', 'invalid-email');
        $this->assertSame(0, Enquiry::count());
    }

    public function test_contact_form_phone_stays_optional(): void
    {
        $this->submit(1, self::complete(1))->assertJsonPath('errors', false);
        $this->assertSame(1, Enquiry::count());
    }

    public function test_quiz_date_stays_optional(): void
    {
        $this->submit(3, self::complete(3))->assertJsonPath('errors', false);
    }

    public function test_every_missing_answer_is_reported_at_once(): void
    {
        $r = $this->submit(21, [260 => 'ann@example.com']);
        foreach ([258, 259, 261, 263] as $id) {
            $r->assertJsonPath("errors.fields.$id.slug", 'required-error');
        }
        $r->assertJsonMissingPath('errors.fields.260');
    }

    public function test_either_phone_field_satisfies_the_phone_requirement(): void
    {
        $f = self::complete(21);
        unset($f[261]);
        $f[279] = '+447700900123'; // the outside-US phone field
        $this->submit(21, $f)->assertJsonPath('errors', false);
        $this->assertStringContainsString('+447700900123', (string) Enquiry::first()->phone);
    }

    public function test_contact_form_creates_the_expected_enquiry(): void
    {
        $this->submit(1, self::complete(1));
        $e = Enquiry::first();
        $this->assertSame('Ann', $e->first_name);
        $this->assertSame('Lee', $e->last_name);
        $this->assertSame('Hello there', $e->message);
        $this->assertSame('Contact Me', $e->form_name);
    }

    public function test_quote_form_sends_the_visitor_to_the_thank_you_page(): void
    {
        $this->submit(21, self::complete(21))->assertJsonPath('data.actions.redirect', '/thank-you/');
    }

    public function test_markup_in_answers_is_stripped(): void
    {
        $f = self::complete(1);
        $f[336] = '<script>alert(1)</script>Ann';
        $this->submit(1, $f);
        $this->assertStringNotContainsString('<script', Enquiry::first()->first_name);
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
            $f = self::complete(4);
            $f[34] = "a$i@example.com";
            $codes[] = $this->submit(4, $f)->getStatusCode();
        }
        $this->assertContains(429, $codes);
    }
}
