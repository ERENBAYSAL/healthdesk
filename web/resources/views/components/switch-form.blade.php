@props(['action', 'on', 'label'])

{{-- JavaScript gerektirmeyen ac/kapat dugmesi: bastiginda karsi degeri gonderir. --}}
<form method="POST" action="{{ $action }}" class="shrink-0">
    @csrf @method('PATCH')
    <input type="hidden" name="allowed" value="{{ $on ? 0 : 1 }}">
    <button role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $label }}" class="relative inline-flex h-7 w-12 items-center rounded-full transition-colors {{ $on ? 'bg-teal-600' : 'hd-switch-off' }}">
        <span class="inline-block h-5 w-5 rounded-full shadow-sm transition-transform {{ $on ? 'translate-x-6' : 'translate-x-1' }}" style="background:#fff;"></span>
    </button>
</form>
