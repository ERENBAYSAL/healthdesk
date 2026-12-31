<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPanelLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_side_panel_uses_the_homepage_style_and_both_forms_still_work(): void
    {
        foreach (['/login', '/register'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            $this->assertStringContainsString('hm-hero hm-side', $html, $path);
            $this->assertStringContainsString(asset('images/home/doctor-11.webp'), $html, $path);
            $this->assertStringContainsString('action="' . route('login') . '"', $html, $path);
            $this->assertStringContainsString('action="' . route('register') . '"', $html, $path);
        }
    }
}
