<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ModernStyleTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const GRADIENT = 'linear-gradient(135deg, #0f2a4a 0%, #0f766e 100%)';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    public function test_no_view_keeps_the_old_boxed_styles(): void
    {
        $legacy = [
            'bg-amber-50 border-l-4 border-amber-500 text-amber-900',
            'bg-red-50 border-l-4 border-red-600 text-red-900',
            'bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900',
            'bg-white border-t-4 border-navy-700 shadow-2xl',
            'text-xs font-bold uppercase tracking-wide text-gray-400',
            'class="border border-gray-200 ',
            'class="bg-navy-900 text-white px-8 py-8 flex items-center gap-5"',
        ];
        $found = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $content = file_get_contents($file->getPathname());

            foreach ($legacy as $needle) {
                if (str_contains($content, $needle)) {
                    $found[] = $needle . ' -> ' . str_replace(base_path() . '/', '', $file->getPathname());
                }
            }
        }

        $this->assertSame([], $found, "Eski stil kalmis:\n" . implode("\n", $found));
    }

    public function test_the_patient_profile_page_shows_the_new_card(): void
    {
        $user = $this->makeUser('patient');
        $patient = $this->makePatient($user);

        // Kartta T.C. numarasi maskelenir; tam numara yalnizca kimlik bolumunde bir kez gecer.
        $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('patient.profile.show'))->assertOk()
            ->assertSee('hd-passport', false)
            ->assertSee(substr($patient->tc_no, 0, 3) . ' ••• •• ' . substr($patient->tc_no, -3));
    }

    public function test_the_doctor_profile_page_shows_the_new_card(): void
    {
        $user = $this->makeUser('doctor');
        $this->makeDoctor($user);

        $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('doctor.profile.show'))->assertOk()
            ->assertSee('hd-passport', false);
    }
}
