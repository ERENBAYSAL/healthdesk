@props(['paginator'])

@if($paginator->hasPages())
    <div class="flex items-center justify-between mt-6">
        @if($paginator->onFirstPage())
            <span></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('admin.pager_prev') }}</a>
        @endif

        <span class="text-xs text-gray-400 font-mono-data">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }} · {{ $paginator->total() }}</span>

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="hd-btn-sm hd-btn-sm--neutral">{{ __('admin.pager_next') }}</a>
        @else
            <span></span>
        @endif
    </div>
@endif
