<x-app-layout>
    <x-slot name="header"><h2 class="hd-page-title">{{ __('visit.patients') }}</h2></x-slot>

    @if($attention->isNotEmpty() && $filter === 'all' && $search === '')
        <section class="hd-card mb-6 p-5 sm:p-6">
            <h3 class="hd-card-title">{{ __('visit.attention_title') }}</h3>
            <p class="mb-4 mt-1 text-sm text-slate-500">{{ __('visit.attention_desc') }}</p>
            <x-attention-list :rows="$attention->take(6)" />
        </section>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <nav class="hd-tabs">
            @foreach(['all', 'upcoming', 'attention', 'away'] as $key)
                <a href="{{ route('doctor.patients', array_filter(['filter' => $key === 'all' ? null : $key, 'search' => $search])) }}" class="hd-tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}" @if($filter === $key) aria-current="page" @endif>{{ __('visit.filter_' . $key) }}</a>
            @endforeach
        </nav>
        <form method="GET" class="flex w-full gap-3 sm:w-auto">
            @if($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
            <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('visit.search') }}" aria-label="{{ __('visit.search') }}" class="hd-input min-w-0 flex-1 sm:w-72">
            <button class="hd-btn-secondary shrink-0">{{ __('doctors.search_button') }}</button>
        </form>
    </div>

    @if($filter === 'away')<p class="-mt-2 mb-5 text-sm text-slate-500">{{ __('visit.away_hint') }}</p>@endif

    @if($rows->isEmpty())
        <x-blank icon="users" :message="__('visit.no_patients')" />
    @else
        <div class="hd-fill-grid">
            @foreach($rows as $row)
                @php $patient = $row['patient']; @endphp
                <a href="{{ route('doctor.patient-history', $patient) }}" class="hd-card flex flex-col gap-5 p-5 transition-colors hover:border-teal-300">
                    <span class="flex items-center gap-4">
                        <x-avatar :name="$patient->user->name" class="h-14 w-14 text-base" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-bold text-navy-900">{{ $patient->user->name }}</span>
                            <span class="block text-sm text-slate-500">{{ __('ui.age', ['count' => \Carbon\Carbon::parse($patient->birth_date)->age]) }}, {{ __('visit.visits_count', ['count' => $row['count']]) }}</span>
                        </span>
                        <span class="text-slate-400">{{ \App\Support\Icons::svg('arrow', 'w-5 h-5', '2') }}</span>
                    </span>
                    <span class="grid grid-cols-2 gap-4 text-sm">
                        <span><span class="hd-term block">{{ __('visit.last_visit') }}</span><span class="font-mono-data font-semibold text-navy-900">{{ $row['last']?->format('d.m.Y') ?? __('visit.none_yet') }}</span></span>
                        <span><span class="hd-term block">{{ __('visit.next_visit') }}</span><span class="font-mono-data font-semibold {{ $row['next'] ? 'text-teal-700' : 'text-navy-900' }}">{{ $row['next']?->format('d.m.Y H:i') ?? __('visit.none_yet') }}</span></span>
                    </span>
                    @if($patient->chronic_conditions)<span class="mt-auto block rounded-xl bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">{{ $patient->chronic_conditions }}</span>@endif
                </a>
            @endforeach
        </div>
        <x-pager :paginator="$rows" />
    @endif
</x-app-layout>
