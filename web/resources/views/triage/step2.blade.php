@php $image = \App\Support\Illustrations::specialty($key === 'abdomen' ? 'Gastroenteroloji' : $category['default']); $total = count($category['questions']); @endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('triage.title') }}</h2>
    </x-slot>

    @include('triage._progress', ['step' => 2])

    <form method="POST" action="{{ route('triage.setAnswers') }}" class="mt-6" x-data="{ answers: {} }">
        @csrf

        <div class="mb-6 flex items-center gap-4">
            @if($image)<img src="{{ $image }}" alt="" class="h-16 w-16 rounded-2xl object-cover">@endif
            <div>
                <h3 class="font-display text-2xl font-extrabold tracking-tight text-navy-900">{{ $category['label'] }}</h3>
                <p class="text-sm text-slate-500">{{ __('triage.answer_prompt') }}</p>
            </div>
        </div>
        <x-input-error :messages="$errors->get('answers')" class="mb-4" />

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach($category['questions'] as $qKey => $question)
                <fieldset class="hd-card flex flex-col justify-between gap-5 p-5 transition-colors" :class="answers['{{ $qKey }}'] && 'hd-answered'">
                    <legend class="sr-only">{{ $question }}</legend>
                    <p class="font-medium leading-relaxed text-navy-900" aria-hidden="true">{{ $question }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach(['yes', 'no'] as $answer)
                            <label class="cursor-pointer rounded-2xl border py-3 text-center text-sm font-semibold transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-teal-500" :class="answers['{{ $qKey }}'] === '{{ $answer }}' ? 'border-teal-600 bg-teal-600 text-white' : 'border-slate-200 text-navy-900 hover:border-teal-400'">
                                <input type="radio" name="answers[{{ $qKey }}]" value="{{ $answer }}" x-model="answers['{{ $qKey }}']" class="sr-only" required>{{ __('triage.' . $answer) }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="hd-card mt-6 flex flex-wrap items-center justify-between gap-4 p-4 sm:px-6">
            <a href="{{ route('triage.create') }}" class="text-sm font-semibold text-slate-500 hover:text-navy-900">{{ __('triage.back') }}</a>
            <div class="flex flex-wrap items-center gap-4">
                <span class="text-sm text-slate-500" x-text="@js(__('care.answered', ['done' => '#', 'total' => $total])).replace('#', Object.keys(answers).length)"></span>
                <button class="hd-btn-primary" :class="Object.keys(answers).length < {{ $total }} && 'opacity-50'">{{ __('triage.continue') }}</button>
            </div>
        </div>
    </form>
</x-app-layout>
