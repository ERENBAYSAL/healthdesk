@props(['field'])

@if($errors->has($field))
    <div class="rounded-2xl border border-red-200 bg-red-50 text-red-900 p-4 mb-6 text-sm" role="alert">
        @foreach($errors->get($field) as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
