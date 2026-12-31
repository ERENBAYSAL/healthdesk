<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Doktorun sik yazdigi not ya da recete. Hasta bilgisi icermez. */
class DoctorTemplate extends Model
{
    public const TYPES = ['note', 'prescription'];

    public const NOTE_FIELDS = ['chief_complaint', 'findings', 'diagnosis', 'plan'];

    protected $fillable = ['doctor_id', 'type', 'name', 'content'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    /** @return Collection<int, array{id: int, name: string, content: array}> formlarda kullanilan sade liste */
    public static function options(int $doctorId, string $type): Collection
    {
        // Ayni sayfada birden cok recete penceresi olabilir; sorgu bir kez calisir.
        $memo = request()->attributes;
        $key = "doctor_templates.{$doctorId}.{$type}";

        if (! $memo->has($key)) {
            $memo->set($key, self::where('doctor_id', $doctorId)->where('type', $type)->orderBy('name')->get()
                ->map(fn (self $template) => ['id' => $template->id, 'name' => $template->name, 'content' => $template->content])->values());
        }

        return $memo->get($key);
    }
}
