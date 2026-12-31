<?php

namespace App\Http\Requests;

use App\Support\AllergyCheck;
use Illuminate\Validation\Validator;

/** Ilac hastanin alerji notuyla eslesiyorsa doktorun gordugunu onaylamasi istenir. */
trait ConfirmsAllergies
{
    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->boolean('allergy_ack')) {
                return;
            }

            $patient = $this->route('appointment')->patient;

            foreach (array_filter((array) $this->input('medicine_name', []), 'is_string') as $medicine) {
                if (AllergyCheck::source($patient, $medicine) !== null) {
                    $validator->errors()->add('allergy_ack', __('visit.allergy_required'));

                    return;
                }
            }
        }];
    }
}
