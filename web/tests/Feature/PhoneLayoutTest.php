<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PhoneLayoutTest extends TestCase
{
    public function test_every_page_header_with_actions_can_wrap_on_phones(): void
    {
        $problems = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $content = file_get_contents($file->getPathname());

            if (! preg_match_all('~<x-slot name="header">.*?</x-slot>~s', $content, $slots)) {
                continue;
            }

            foreach ($slots[0] as $slot) {
                preg_match_all('~class="([^"]*)"~', $slot, $classes);

                foreach ($classes[1] as $class) {
                    $tokens = preg_split('/\s+/', trim($class));

                    if (in_array('flex', $tokens, true) && in_array('justify-between', $tokens, true) && ! in_array('flex-wrap', $tokens, true)) {
                        $problems[] = str_replace(base_path() . '/', '', $file->getPathname()) . ': ' . $class;
                    }
                }
            }
        }

        $this->assertSame([], $problems, "Telefonda tasabilecek baslik satirlari:\n" . implode("\n", $problems));
    }

    public function test_the_stylesheet_has_the_phone_rules(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach (['@media (max-width: 639px)', 'flex-direction: column', 'white-space: nowrap', 'px-4 sm:px-6', 'p-4 sm:p-6', 'text-2xl sm:text-[2rem] font-bold text-navy-900'] as $needle) {
            $this->assertStringContainsString($needle, $css, $needle);
        }
    }

    public function test_the_stat_cards_stack_their_icon_on_phones(): void
    {
        $html = Blade::render('<x-stat-card label="Etiket" value="42" icon="X" />');

        $this->assertStringContainsString('flex-col', $html);
        $this->assertStringContainsString('sm:flex-row', $html);
        $this->assertStringContainsString('h-10 w-10 sm:h-12 sm:w-12', $html);
    }
}
