<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\HealthCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class HealthToolsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const QUERY = ['sex' => 'male', 'age' => 30, 'height' => 180, 'weight' => 80, 'activity' => 'moderate'];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function patientUser(): User
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        return $user;
    }

    private function doctorUser(): User
    {
        $user = $this->makeUser('doctor');
        $this->makeDoctor($user);

        return $user;
    }

    public function test_bmi_and_its_categories(): void
    {
        $this->assertSame(22.9, HealthCalculator::bmi(70, 175));

        foreach ([[18.4, 'underweight'], [18.5, 'normal'], [24.9, 'normal'], [25.0, 'overweight'], [29.9, 'overweight'],
            [30.0, 'obese_1'], [34.9, 'obese_1'], [35.0, 'obese_2'], [39.9, 'obese_2'], [40.0, 'obese_3']] as [$bmi, $category]) {
            $this->assertSame($category, HealthCalculator::bmiCategory($bmi), (string) $bmi);
        }
    }

    public function test_the_healthy_weight_range_follows_the_height(): void
    {
        $this->assertSame([56.7, 76.3], HealthCalculator::healthyRange(175));
        $this->assertSame([59.9, 80.7], HealthCalculator::healthyRange(180));
    }

    public function test_basal_rate_and_daily_calories(): void
    {
        $this->assertSame(1780, HealthCalculator::bmr('male', 80, 180, 30));
        $this->assertSame(1320, HealthCalculator::bmr('female', 60, 165, 30));

        $this->assertSame(2136, HealthCalculator::dailyCalories(1780, 'sedentary'));
        $this->assertSame(2759, HealthCalculator::dailyCalories(1780, 'moderate'));
        $this->assertSame(3382, HealthCalculator::dailyCalories(1780, 'very_active'));
    }

    public function test_ideal_weight_by_the_devine_formula(): void
    {
        $this->assertSame(75.0, HealthCalculator::idealWeight('male', 180));
        $this->assertSame(56.9, HealthCalculator::idealWeight('female', 165));
        $this->assertSame(50.0, HealthCalculator::idealWeight('male', 150));
        $this->assertSame(45.5, HealthCalculator::idealWeight('female', 150));
    }

    public function test_only_patients_and_doctors_can_open_the_page(): void
    {
        $this->get(route('health-tools'))->assertRedirect(route('login'));
        $this->actingAs($this->makeUser('admin'))->get(route('health-tools'))->assertForbidden();
        $this->actingAs($this->patientUser())->get(route('health-tools'))->assertOk();
        $this->actingAs($this->doctorUser())->get(route('health-tools'))->assertOk();
    }

    public function test_the_patient_profile_prefills_the_form(): void
    {
        $user = $this->makeUser('patient');
        $patient = $this->makePatient($user);
        $patient->forceFill(['height_cm' => 170, 'weight_kg' => 65, 'birth_date' => '1990-05-20'])->save();

        $age = Carbon::parse('1990-05-20')->age;

        $this->actingAs($user)->get(route('health-tools'))->assertOk()
            ->assertSee('value="170"', false)
            ->assertSee('value="65"', false)
            ->assertSee('value="' . $age . '"', false);
    }

    public function test_the_results_are_calculated_and_shown(): void
    {
        $this->actingAs($this->patientUser())->get(route('health-tools', self::QUERY))->assertOk()
            ->assertSee('24.7')
            ->assertSee(__('health.bmi_normal'))
            ->assertSee('59.9')
            ->assertSee('80.7')
            ->assertSee('1780')
            ->assertSee('2759')
            ->assertSee('75.0')
            ->assertSee(__('health.calories_result', ['kcal' => 2759, 'bmr' => 1780]));
    }

    public function test_a_second_example_for_a_woman_and_a_doctor_user(): void
    {
        $this->actingAs($this->doctorUser())
            ->get(route('health-tools', ['sex' => 'female', 'age' => 30, 'height' => 165, 'weight' => 60, 'activity' => 'light']))
            ->assertOk()
            ->assertSee('22.0')
            ->assertSee('1320')
            ->assertSee('56.9');
    }

    public function test_invalid_input_shows_errors_and_no_results(): void
    {
        $user = $this->patientUser();

        $this->actingAs($user)->get(route('health-tools', ['sex' => 'x'] + self::QUERY))->assertOk()
            ->assertViewHas('errors', fn ($errors) => $errors->has('sex'))
            ->assertDontSee(__('health.bmi_title'));

        $this->get(route('health-tools', ['sex' => 'male']))->assertOk()
            ->assertViewHas('errors', fn ($errors) => $errors->has('age') && $errors->has('height') && $errors->has('weight') && $errors->has('activity'));

        $this->get(route('health-tools', ['height' => 20] + self::QUERY))->assertOk()
            ->assertViewHas('errors', fn ($errors) => $errors->has('height'));
    }

    public function test_children_get_a_notice_instead_of_numbers(): void
    {
        foreach ([12, 17] as $age) {
            $this->actingAs($this->patientUser())->get(route('health-tools', ['age' => $age] + self::QUERY))->assertOk()
                ->assertSee(__('health.under18'))
                ->assertDontSee(__('health.bmi_title'))
                ->assertDontSee('2759');
        }
    }

    public function test_adults_from_eighteen_get_results(): void
    {
        $this->actingAs($this->patientUser())->get(route('health-tools', ['age' => 18] + self::QUERY))->assertOk()
            ->assertSee(__('health.bmi_title'))
            ->assertDontSee(__('health.under18'));
    }

    public function test_the_sidebar_links_to_the_page_for_patients_and_doctors_only(): void
    {
        $this->actingAs($this->patientUser())->get(route('dashboard'))->assertOk()->assertSee(route('health-tools'), false);
        $this->actingAs($this->doctorUser())->get(route('dashboard'))->assertOk()->assertSee(route('health-tools'), false);
        $this->actingAs($this->makeUser('admin'))->get(route('admin.patients'))->assertOk()->assertDontSee(route('health-tools'), false);
    }

    public function test_the_page_works_in_every_language(): void
    {
        $user = $this->patientUser();

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            $this->withSession(['locale' => $locale])->actingAs($user->fresh())->get(route('health-tools', self::QUERY))
                ->assertOk()
                ->assertSee(trans('health.title', [], $locale))
                ->assertSee(trans('health.disclaimer', [], $locale));
        }
    }

    public function test_the_translations_exist_in_every_language(): void
    {
        $keys = ['title', 'intro', 'sex', 'female', 'male', 'age', 'height', 'weight', 'activity',
            'activity_sedentary', 'activity_light', 'activity_moderate', 'activity_active', 'activity_very_active', 'calculate',
            'bmi_title', 'bmi_underweight', 'bmi_normal', 'bmi_overweight', 'bmi_obese_1', 'bmi_obese_2', 'bmi_obese_3',
            'healthy_range', 'calories_title', 'calories_result', 'ideal_title', 'ideal_result', 'disclaimer', 'under18'];
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach ($keys as $key) {
                if (! Lang::hasForLocale("health.{$key}", $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
