<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SelfHostedFontsTest extends TestCase
{
    public function test_the_stylesheet_loads_fonts_from_the_project_not_from_a_third_party(): void
    {
        $css = file_get_contents(resource_path('css/app.css')) . file_get_contents(resource_path('css/fonts.css'));

        $this->assertStringNotContainsString('fonts.googleapis.com', $css);
        $this->assertStringNotContainsString('fonts.gstatic.com', $css);

        $this->assertStringContainsString("@import './fonts.css'", $css);
        preg_match_all('~url\([\'"]?([^\'")]+)~', file_get_contents(resource_path('css/fonts.css')), $files);
        $this->assertNotEmpty($files[1]);

        foreach ($files[1] as $file) {
            $this->assertFileExists(resource_path('css/' . $file));
        }
    }

    public function test_the_font_packages_are_declared(): void
    {
        $package = json_decode(file_get_contents(base_path('package.json')), true);
        $declared = array_merge($package['dependencies'] ?? [], $package['devDependencies'] ?? []);

        $this->assertArrayHasKey('@fontsource/inter', $declared);
        $this->assertArrayHasKey('@fontsource/plus-jakarta-sans', $declared);
    }

    public function test_no_view_loads_a_font_from_a_third_party(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $content = $file->getContents();

            foreach (['fonts.googleapis.com', 'fonts.gstatic.com', 'fonts.bunny.net'] as $host) {
                $this->assertStringNotContainsString($host, $content, $file->getRelativePathname() . ' -> ' . $host);
            }
        }
    }
}
