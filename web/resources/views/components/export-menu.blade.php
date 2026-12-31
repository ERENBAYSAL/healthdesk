@props(['type', 'group' => 'admin'])

{{-- Excel, PDF ve CSV tek menude; ekrandaki arama ve filtre dosyaya da uygulanir. --}}
<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = ! open" :aria-expanded="open" class="hd-btn-secondary">{{ \App\Support\Icons::svg('download', 'w-5 h-5', '1.75') }} {{ __('admin.export') }}</button>
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="hd-export">
        @foreach([['export-excel', 'Excel', 'excel', '#0f8a4f'], ['export-pdf', 'PDF', 'pdf', '#d92d20'], ['export', 'CSV', 'csv', '#0a5be0']] as [$route, $name, $key, $color])
            <a href="{{ route("{$group}.{$type}.{$route}", request()->query()) }}" @click="open = false">
                <span style="background: {{ $color }}">{{ $name === 'Excel' ? 'XLS' : $name }}</span>
                <span><strong>{{ $name }}</strong><small>{{ __("admin.export_{$key}_hint") }}</small></span>
            </a>
        @endforeach
    </div>
</div>
