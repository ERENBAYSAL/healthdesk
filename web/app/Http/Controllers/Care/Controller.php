<?php

namespace App\Http\Controllers\Care;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Patient;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

abstract class Controller extends BaseController
{
    /** Islem yapilan hasta (veli cocuk profiline gectiyse cocuk). Saglik profili yoksa once o doldurulur. */
    protected function patient(Request $request): Patient
    {
        return $request->user()->patient
            ?? throw new HttpResponseException(redirect()->route('patient.profile.create')->with('status', __('flash.complete_profile_first')));
    }
}
