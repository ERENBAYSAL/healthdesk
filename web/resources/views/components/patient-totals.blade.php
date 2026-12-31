@props(['totals'])

<div class="mb-6 hidden gap-4 sm:grid sm:grid-cols-3">
    <x-stat-card :label="__('admin.total_patients')" :value="$totals['all']"><x-slot name="icon">{{ \App\Support\Icons::svg('users', 'w-6 h-6', '1.75') }}</x-slot></x-stat-card>
    <x-stat-card :label="__('admin.new_patients_week')" :value="$totals['week']" tone="blue"><x-slot name="icon">{{ \App\Support\Icons::svg('sparkle', 'w-6 h-6', '1.75') }}</x-slot></x-stat-card>
    <x-stat-card :label="__('admin.sgk_patient_count')" :value="$totals['sgk']" tone="emerald"><x-slot name="icon">{{ \App\Support\Icons::svg('shield', 'w-6 h-6', '1.75') }}</x-slot></x-stat-card>
</div>
