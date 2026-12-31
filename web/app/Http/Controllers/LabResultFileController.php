<?php

namespace App\Http\Controllers;

use App\Models\LabResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LabResultFileController extends Controller
{
    public function show(Request $request, LabResult $labResult): StreamedResponse
    {
        Gate::authorize('view', $labResult);

        $path = $labResult->file_path;
        $disk = Storage::disk('local');

        abort_if(! $path || ! str_starts_with($path, 'lab-reports/') || ! $disk->exists($path), 404);

        return $disk->response($path, $labResult->file_original_name ?: 'rapor.pdf');
    }
}
