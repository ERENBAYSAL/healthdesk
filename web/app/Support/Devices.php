<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Hesabin acik oldugu cihazlar: web oturumlari ve mobil uygulama belirtecleri. */
class Devices
{
    /** @return Collection<int, covariant array{key: string, name: string, ip: string|null, at: \Carbon\Carbon|null, current: bool, app: bool}> */
    public static function for(Request $request): Collection
    {
        $user = $request->user();
        $current = self::key($request->session()->getId());

        return self::sessions($user)
            ->map(fn (\stdClass $row) => [
                'key' => self::key($row->id),
                'name' => self::name((string) $row->user_agent),
                'ip' => $row->ip_address,
                'at' => Carbon::createFromTimestamp($row->last_activity, config('app.timezone')),
                'current' => self::key($row->id) === $current,
                'app' => false,
            ])
            ->concat($user->tokens()->get()->map(fn ($token) => [
                'key' => self::key('token-' . $token->id),
                'name' => (string) __('account.session_app'),
                'ip' => null,
                'at' => $token->last_used_at ?? $token->created_at,
                'current' => false,
                'app' => true,
            ]))
            ->sortByDesc(fn (array $row) => [$row['current'], $row['at']?->timestamp])
            ->values();
    }

    public static function close(Request $request, string $key): bool
    {
        $user = $request->user();
        $session = self::sessions($user)->first(fn (\stdClass $row) => hash_equals(self::key($row->id), $key));

        if ($session !== null && $session->id !== $request->session()->getId()) {
            self::table()->where('user_id', $user->id)->where('id', $session->id)->delete();
            self::forgetRememberedDevices($user);

            return true;
        }

        $token = $user->tokens()->get()->first(fn ($token) => hash_equals(self::key('token-' . $token->id), $key));

        return $token !== null && (bool) $token->delete();
    }

    public static function closeOthers(Request $request): void
    {
        $user = $request->user();
        $user->tokens()->delete();

        if (self::usesDatabase()) {
            self::table()->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        self::forgetRememberedDevices($user);
    }

    /** "Beni hatirla" cerezi kapatilan cihazi yeniden iceri almasin. */
    private static function forgetRememberedDevices(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    /** @return Collection<int, \stdClass> */
    private static function sessions(User $user): Collection
    {
        if (! self::usesDatabase()) {
            return collect();
        }

        return self::table()->where('user_id', $user->id)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);
    }

    private static function usesDatabase(): bool
    {
        return config('session.driver') === 'database';
    }

    private static function table(): Builder
    {
        return DB::connection(config('session.connection'))->table(config('session.table'));
    }

    /** Oturum kimligi sayfaya yazilmaz; yerine geri cevrilemeyen ozeti kullanilir. */
    private static function key(string $id): string
    {
        return hash_hmac('sha256', $id, (string) config('app.key'));
    }

    public static function name(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Firefox/') || str_contains($agent, 'FxiOS') => 'Firefox',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };

        $system = match (true) {
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Mac OS X') => 'macOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };

        return implode(', ', array_filter([$browser, $system])) ?: __('account.session_unknown');
    }
}
