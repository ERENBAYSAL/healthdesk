<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('audit.title') }}</h2>
    </x-slot>

    <div class="mb-6">
        <form method="GET" class="flex flex-wrap gap-3">
            <select name="action" class="hd-input max-w-[200px]">
                <option value="">{{ __('audit.all_actions') }}</option>
                @foreach(['created', 'updated', 'deleted', 'restored'] as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ __('audit.action_' . $action) }}</option>
                @endforeach
            </select>
            <select name="subject" class="hd-input max-w-[220px]">
                <option value="">{{ __('audit.all_records') }}</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject }}" @selected(request('subject') === $subject)>{{ __('audit.subject_' . $subject) }}</option>
                @endforeach
            </select>
            <button class="hd-btn-secondary">{{ __('audit.filter') }}</button>
        </form>
    </div>

    <div class="hd-card">
        <div class="p-6">
            @if($logs->isEmpty())
                <p class="text-gray-500 text-sm">{{ __('audit.none') }}</p>
            @else
                <div class="overflow-x-auto">
                <table class="hd-table hd-table--cards w-full">
                    <thead>
                        <tr>
                            <th>{{ __('audit.time') }}</th>
                            <th>{{ __('audit.actor') }}</th>
                            <th>{{ __('audit.role') }}</th>
                            <th>{{ __('audit.action') }}</th>
                            <th>{{ __('audit.record') }}</th>
                            <th>{{ __('audit.details') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td data-label="{{ __('audit.time') }}" class="text-gray-500 font-mono-data whitespace-nowrap">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                                <td data-label="{{ __('audit.actor') }}" class="font-semibold text-navy-900">{{ $log->user?->name ?? ($log->user_id ? '#' . $log->user_id : __('audit.system')) }}</td>
                                <td data-label="{{ __('audit.role') }}" class="text-gray-500">{{ $log->actor_role ? __('audit.role_' . $log->actor_role) : '—' }}</td>
                                <td data-label="{{ __('audit.action') }}">{{ __('audit.action_' . $log->action) }}</td>
                                <td data-label="{{ __('audit.record') }}"><span>{{ __('audit.subject_' . $log->subject_type) }} <span class="font-mono-data text-gray-400">#{{ $log->subject_id }}</span></span></td>
                                @php $lines = \App\Support\AuditDetails::lines($log); @endphp
                                <td data-label="{{ __('audit.details') }}" class="text-xs text-gray-500 {{ $lines ? '' : 'max-md:!hidden' }}">
                                    <span>@foreach($lines as $line)<span class="block">{{ $line }}</span>@endforeach</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
                <x-pager :paginator="$logs" />
            @endif
        </div>
    </div>
</x-app-layout>
