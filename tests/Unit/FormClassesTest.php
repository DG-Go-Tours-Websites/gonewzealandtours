<?php

namespace Tests\Unit;

use App\Support\FormClasses;
use PHPUnit\Framework\TestCase;

class FormClassesTest extends TestCase
{
    public function test_picks_the_class_by_field_type_and_label(): void
    {
        $this->assertSame('oai-first-name', FormClasses::classFor(['type' => 'textbox', 'label' => 'First Name']));
        $this->assertSame('oai-last-name', FormClasses::classFor(['type' => 'textbox', 'label' => 'Last Name']));
        $this->assertSame('oai-email', FormClasses::classFor(['type' => 'email', 'label' => 'Email']));
        $this->assertSame('oai-phone', FormClasses::classFor(['type' => 'phone', 'label' => 'Phone']));
        $this->assertSame('oai-phone-cc', FormClasses::classFor(['type' => 'listselect', 'label' => 'Country Code']));
        $this->assertNull(FormClasses::classFor(['type' => 'textarea', 'label' => 'Message']));
        $this->assertNull(FormClasses::classFor(['type' => 'listselect', 'label' => 'Month']));
    }

    public function test_adds_class_to_embedded_form_json_and_keeps_existing_classes(): void
    {
        $fields = json_encode([
            ['type' => 'textbox', 'label' => 'First Name', 'element_class' => 'x'],
            ['type' => 'email', 'label' => 'Email', 'element_class' => ''],
            ['type' => 'textarea', 'label' => 'Message', 'element_class' => ''],
        ]);
        $html = "<script>form.id='1';form.settings={};form.fields=$fields;nfForms.push(form);</script>";
        $out = FormClasses::apply($html);
        $this->assertStringContainsString('x oai-first-name', $out);
        $this->assertStringContainsString('oai-email', $out);
        $this->assertSame($out, FormClasses::apply($out), 'running twice changes nothing');
    }
}
