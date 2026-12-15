<?php

namespace Tests\Feature;

use App\Mail\ThankYouMail;
use Tests\TestCase;

class ThankYouEmailTest extends TestCase
{
    private function html(): string
    {
        return (new ThankYouMail(['name' => 'Hailey Example']))->render();
    }

    public function test_header_has_a_solid_colour_so_the_greeting_is_readable_without_images(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('Hello Hailey Example,', $html);
        $this->assertMatchesRegularExpression('/bgcolor="#193E47"[^>]*background-color:#193E47/', $html);
    }

    public function test_header_texture_is_the_light_jpeg_from_the_cdn_with_an_outlook_fallback(): void
    {
        $html = $this->html();

        $this->assertStringContainsString("background-image:url('https://www.p23africa.com/images/thank-you-header-email.jpg')", $html);
        $this->assertStringContainsString('<v:fill type="frame" src="https://www.p23africa.com/images/thank-you-header-email.jpg" color="#193E47"', $html);
        $this->assertStringNotContainsString('thank-you-header-email.png', $html);
        $this->assertFileExists(public_path('images/thank-you-header-email.jpg'));
        $this->assertLessThan(40 * 1024, filesize(public_path('images/thank-you-header-email.jpg')));
    }

    public function test_every_image_loads_from_www_and_no_external_stylesheets_are_used(): void
    {
        $html = $this->html();

        $this->assertDoesNotMatchRegularExpression('#https://p23africa\.com/images/#', $html);
        $this->assertStringNotContainsString('bootstrap', $html);
        $this->assertStringNotContainsString('@import', $html);
        $this->assertStringNotContainsString('<link', $html);
    }

    public function test_coloured_sections_keep_a_solid_fallback_behind_gradients(): void
    {
        $html = $this->html();

        $this->assertMatchesRegularExpression('/bgcolor="#23444C"[^>]*background-color:#23444C; background-image:linear-gradient/', $html);
        $this->assertStringContainsString('bgcolor="#FCDD0A"', $html);
    }
}
