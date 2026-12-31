<?php

namespace App\Providers;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AuditServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        /** @var array<class-string<Model>, mixed> $models */
        $models = (array) config('audit.models', []);

        foreach (array_keys($models) as $model) {
            $model::observe(AuditObserver::class);
        }
    }
}
