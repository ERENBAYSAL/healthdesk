<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HowItWorksImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_three_step_images_are_different_files(): void
    {
        $hashes = [];

        foreach ([1, 2, 3] as $step) {
            $files = glob(public_path("images/illustrations/how-{$step}.*")) ?: [];
            $this->assertNotEmpty($files, "how-{$step} dosyasi yok");
            $hashes[] = md5_file($files[0]);
        }

        $this->assertCount(3, array_unique($hashes), 'Uc adim gorselinden bazilari ayni dosya');
    }
}
