<?php

namespace App\Support;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Velinin yonettigi cocuk kayitlari. Cocugun ayri hasta kaydi olur, ama hesabina kimse giris yapamaz. */
class FamilyAccounts
{
    public const ADULT_AGE = 18;

    private const MAX_CHILDREN = 10;

    private const DOMAIN = '@aile.healthdesk.invalid';

    /** Formu dogrular ve cocugu ekler; web ve mobil uygulama ortak kullanir. @param array<string, mixed> $input */
    public static function register(Patient $guardian, array $input): Patient
    {
        abort_if($guardian->children()->count() >= self::MAX_CHILDREN, 422);

        $data = Validator::make($input, [
            'name' => 'required|string|max:255',
            'tc_no' => 'required|digits:11|unique:patients,tc_no',
            'birth_date' => ['required', 'date', 'before:tomorrow', 'after:' . today()->subYears(self::ADULT_AGE)->toDateString()],
            'gender' => 'nullable|in:female,male,other',
            'blood_type' => 'nullable|string|max:5',
            'chronic_conditions' => 'nullable|string|max:1000',
            'guardian_confirm' => 'accepted',
        ], ['birth_date.after' => __('care.child_must_be_minor'), 'guardian_confirm.accepted' => __('care.guardian_required')])->validate();

        return self::create($guardian, $data);
    }

    /** Yanlislikla eklenen kayit silinir. Randevusu olan cocugun saglik gecmisi vardir, silinmez. */
    public static function remove(Patient $child): bool
    {
        if ($child->appointments()->exists()) {
            return false;
        }

        DB::transaction(function () use ($child) {
            $user = $child->user;
            $child->forceDelete();
            $user?->forceDelete();
        });

        return true;
    }

    /** @param array<string, mixed> $data */
    public static function create(Patient $guardian, array $data): Patient
    {
        return DB::transaction(function () use ($guardian, $data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::uuid() . self::DOMAIN,
                'password' => Str::random(64),
                'role' => 'patient',
                'terms_accepted_at' => now(),
            ]);

            return Patient::create([
                'user_id' => $user->id,
                'guardian_id' => $guardian->id,
                'tc_no' => $data['tc_no'],
                'birth_date' => $data['birth_date'],
                'gender' => $data['gender'] ?? null,
                'blood_type' => $data['blood_type'] ?? null,
                'chronic_conditions' => $data['chronic_conditions'] ?? null,
                'phone' => $guardian->phone,
                'address' => $guardian->address,
                'has_sgk' => (bool) $guardian->has_sgk,
                'emergency_contact_name' => $guardian->user->name,
                'emergency_contact_phone' => $guardian->phone,
            ]);
        });
    }

    public static function isPlaceholder(?string $email): bool
    {
        return $email !== null && str_ends_with($email, self::DOMAIN);
    }

    /** Hesap silinirken cocuk kayitlari da ayni anda cop kutusuna gider. */
    public static function delete(Patient $patient): void
    {
        foreach ($patient->children()->with('user')->get() as $child) {
            $child->user?->delete();
            $child->delete();
        }
    }

    public static function restore(Patient $patient): void
    {
        foreach ($patient->children()->onlyTrashed()->get() as $child) {
            $child->restore();
            $child->user?->restore();
        }
    }

    /** @return list<int> hesap sahibi ve cocuklari */
    public static function ids(Patient $patient): array
    {
        return [$patient->id, ...$patient->children()->pluck('id')->all()];
    }
}
