<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The HandL UTM Grabber plugin is replaced by the filler in public/nz-site/site.js. */
class UtmCaptureTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_plugin_scripts_are_removed_from_served_pages(): void
    {
        $html = $this->page('/contact-us/')->getContent();
        $this->assertStringNotContainsString('handl-utm-grabber', $html);
        $this->assertStringNotContainsString('handl_utm', $html);
        $this->assertStringContainsString('/nz-site/site.js', $html, 'the replacement script is on the page');
    }

    public function test_the_plugin_is_shown_again_with_the_off_switch(): void
    {
        $this->assertStringContainsString('handl-utm-grabber', $this->page('/contact-us/?nzoff=utm')->getContent());
    }

    public function test_the_filler_covers_every_utm_hidden_field_of_the_saved_forms(): void
    {
        $js = file_get_contents(public_path('nz-site/site.js'));
        $forms = json_decode((string) file_get_contents(resource_path('mirror-snippets/nf-forms.json')), true);
        $labels = [];
        foreach ($forms as $form) {
            foreach ($form['fields'] as $f) {
                if ($f['type'] === 'hidden' && stripos($f['label'], 'utm') === 0) { $labels[strtolower(trim($f['label']))] = true; }
            }
        }
        $this->assertNotEmpty($labels);
        foreach (array_keys($labels) as $label) {
            $this->assertStringContainsString("'$label'", $js, "site.js fills the '$label' field");
        }
    }
}
