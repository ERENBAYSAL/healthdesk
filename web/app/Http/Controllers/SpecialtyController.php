<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Support\Illustrations;
use App\Support\Specialties;
use Illuminate\Http\JsonResponse;

class SpecialtyController extends Controller
{
    public function index(): JsonResponse
    {
        $counts = Doctor::selectRaw('specialty, count(*) as total')->groupBy('specialty')->pluck('total', 'specialty');

        return response()->json(collect(Specialties::keys())->map(fn (string $key) => [
            'key' => $key,
            'label' => __('specialties.' . $key),
            'doctor_count' => (int) ($counts[$key] ?? 0),
            'icon_url' => Illustrations::specialty($key),
        ])->values());
    }
}
