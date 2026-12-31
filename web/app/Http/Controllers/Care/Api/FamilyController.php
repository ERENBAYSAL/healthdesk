<?php

namespace App\Http\Controllers\Care\Api;

use App\Models\Patient;
use App\Support\FamilyAccounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FamilyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->children($this->own($request)));
    }

    public function store(Request $request): JsonResponse
    {
        $own = $this->own($request);
        FamilyAccounts::register($own, $request->all());

        return response()->json($this->children($own), 201);
    }

    public function destroy(Request $request, Patient $child): JsonResponse
    {
        $own = $this->own($request);
        abort_unless($child->guardian_id === $own->id, 403, __('api.forbidden'));
        abort_unless(FamilyAccounts::remove($child), 422, __('care.child_has_records'));

        return response()->json($this->children($own));
    }

    private function own(Request $request): Patient
    {
        $this->patient($request);

        return $request->user()->ownPatient();
    }

    /** @return list<array<string, mixed>> */
    private function children(Patient $own): array
    {
        return $own->children()->with('user')->orderBy('birth_date')->get()->map(fn (Patient $child) => [
            'id' => $child->id,
            'name' => $child->user->name,
            'birth_date' => $child->birth_date,
            'is_minor' => $child->isMinor(),
        ])->values()->all();
    }
}
