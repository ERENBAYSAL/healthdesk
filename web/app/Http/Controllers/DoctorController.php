<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Support\DoctorPortrait;
use App\Support\Specialties;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DoctorController extends Controller
{
    public function storeProfile(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'doctor') {
            return response()->json(['message' => __('api.doctors_only')], 403);
        }

        $validator = Validator::make($request->all(), [
            'specialty' => ['required', 'string', Rule::in(Specialties::keys())],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $doctor = Doctor::updateOrCreate(
            ['user_id' => $user->id],
            ['specialty' => $request->specialty]
        );

        return response()->json($doctor, 201);
    }

    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $specialty = in_array($request->query('specialty'), Specialties::keys(), true) ? $request->query('specialty') : null;

        $doctors = Doctor::with('user:id,name')
            ->when($specialty, fn ($query, $value) => $query->where('specialty', $value))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('specialty', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('specialty')
            ->orderBy('id')
            ->get()
            ->map(fn (Doctor $doctor) => [
                'id' => $doctor->id,
                'name' => $doctor->user?->name,
                'specialty' => $doctor->specialty,
                'specialty_label' => __('specialties.' . $doctor->specialty),
                'bio' => $doctor->bio,
                'photo_url' => $doctor->photo_url,
                'portrait_url' => DoctorPortrait::url($doctor),
            ]);

        return response()->json($doctors);
    }
}
