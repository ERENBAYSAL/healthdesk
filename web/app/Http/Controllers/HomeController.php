<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Ana sayfadaki dort buyuk kart; fonu temizlenmis fotografi olan doktorlar (public/images/home/doctor-<id>.webp). */
    private const FEATURED = [22, 5, 13, 18];

    public function __invoke(): View
    {
        $doctors = Doctor::with('user')->orderBy('id')->get();
        $featured = $doctors->whereIn('id', self::FEATURED)->sortBy(fn (Doctor $doctor) => array_search($doctor->id, self::FEATURED, true));

        return view('welcome', [
            'doctorCount' => $doctors->count(),
            'featured' => $featured->concat($doctors->whereNotIn('id', self::FEATURED))->take(4)->values(),
            'specialties' => $this->specialties($doctors),
        ]);
    }

    /** Gercek sayilar gosterilir; config/landing.php'de vitrin sayisi tanimliysa buyuk olan kullanilir. */
    private function specialties(Collection $doctors): Collection
    {
        $display = (array) config('landing.doctor_counts', []);

        return $doctors->groupBy('specialty')
            ->map(fn (Collection $group, string $specialty) => (object) [
                'specialty' => $specialty,
                'doctor_count' => max($group->count(), (int) ($display[$specialty] ?? 0)),
            ])
            ->sortByDesc('doctor_count')->values();
    }
}
