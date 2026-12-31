<?php

namespace App\Http\Controllers\Care\Api;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Patient;
use Illuminate\Http\Request;

/** Mobil uygulamanin hasta uclari; kurallar web ile ortak destek siniflarindadir. */
abstract class Controller extends BaseController
{
    /** Islem yapilan hasta (X-Patient-Id ile secilen cocuk ya da hesabin sahibi). */
    protected function patient(Request $request): Patient
    {
        abort_unless($request->user()->role === 'patient', 403, __('api.patients_only'));

        return $request->user()->patient ?? abort(422, __('api.complete_profile_first'));
    }
}
