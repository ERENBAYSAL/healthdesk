<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Acik sayfanin "bir sey degisti mi" sorusu: randevu veya odeme degisince surum degisir. */
class LiveFeed
{
    public const ROLES = ['doctor', 'staff', 'admin'];

    /** @return array{version: string, last: int} */
    public static function state(User $user): array
    {
        $visits = self::visits($user)->toBase()->selectRaw('count(*) as total, max(id) as last, max(updated_at) as at')->first();
        $bills = $user->role === 'doctor' ? null : Invoice::toBase()->selectRaw('count(*) as total, max(updated_at) as at')->first();

        return [
            'version' => substr(hash('sha256', json_encode([$visits, $bills, $user->unreadNotifications()->count(), today()->toDateString()], JSON_THROW_ON_ERROR)), 0, 16),
            'last' => (int) $visits->last,
        ];
    }

    /** @return list<string> verilen kayittan sonra alinan randevularin kisa duyurulari */
    public static function news(User $user, int $after): array
    {
        return self::visits($user)->with('patient.user')->where('id', '>', $after)->orderByDesc('id')->limit(3)->get()
            ->map(fn (Appointment $visit) => __('notifications.live_new', [
                'name' => $visit->patient?->user->name ?? '—',
                'date' => $visit->scheduled_at->translatedFormat('j F, H:i'),
            ]))->all();
    }

    /** @return Builder<Appointment> */
    private static function visits(User $user): Builder
    {
        return Appointment::query()->when($user->role === 'doctor', fn (Builder $query) => $query->where('doctor_id', $user->doctor->id ?? 0));
    }
}
