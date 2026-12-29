<?php

namespace Tests\Unit;

use App\Support\Brand;
use Tests\TestCase;

/** The brand orange is darkened so white text on it passes contrast; the light orange only appears where it is readable. */
class BrandTest extends TestCase
{
    public function test_old_orange_is_replaced_in_every_written_form(): void
    {
        $html = '<style>a{color:#EA9216;background:#ea921680;border:1px solid rgba(234,146,22,.4)}</style><path fill="%23ea9216"/>';
        $out = Brand::apply($html);
        $this->assertStringNotContainsStringIgnoringCase('ea9216', $out);
        $this->assertStringNotContainsString('234,146,22', $out);
        $this->assertStringContainsString('#b15a00', $out);
    }

    public function test_replacement_orange_gives_white_text_enough_contrast(): void
    {
        $lum = function (string $hex): float {
            $c = array_map(fn ($v) => ($v /= 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, sscanf($hex, '#%02x%02x%02x'));

            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        $ratio = (1.05) / ($lum(Brand::NEW) + 0.05);
        $this->assertGreaterThanOrEqual(4.5, $ratio);
    }

    public function test_every_recoloured_logo_file_exists(): void
    {
        foreach (Brand::IMAGES as $img) {
            $this->assertFileExists(dirname(__DIR__, 2).'/public'.Brand::copyPath($img), $img);
        }
    }
}
