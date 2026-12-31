<?php

namespace App\Observers;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    public function created(Model $model): void
    {
        $this->handle('created', $model);
    }

    public function updated(Model $model): void
    {
        $this->handle('updated', $model);
    }

    public function deleted(Model $model): void
    {
        $this->handle('deleted', $model);
    }

    public function restored(Model $model): void
    {
        $this->handle('restored', $model);
    }

    private function handle(string $event, Model $model): void
    {
        $rule = config('audit.models')[$model::class] ?? null;

        if ($rule === null || ! in_array($event, $rule['events'], true)) {
            return;
        }

        $changes = [];

        if ($event === 'updated') {
            $changes = $this->changes($model);

            if ($changes === []) {
                return;
            }
        }

        Audit::record($event, $rule['key'], (int) $model->getKey(), $changes);
    }

    /** @return array<string, mixed> */
    private function changes(Model $model): array
    {
        $ignored = config('audit.ignored_fields', []);
        $valueFields = config('audit.value_fields', []);
        $result = [];

        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, $ignored, true)) {
                continue;
            }

            $result[$field] = in_array($field, $valueFields, true)
                ? [$model->getRawOriginal($field), $model->getAttributes()[$field] ?? null]
                : true;
        }

        return $result;
    }
}
