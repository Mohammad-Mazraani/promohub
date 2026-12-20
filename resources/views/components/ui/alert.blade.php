@props(['tone' => 'info'])

@php
    $tones = [
        'info' => ['bg-primary-soft text-primary-strong', 'alert'],
        'success' => ['bg-success-soft text-success', 'check'],
        'warning' => ['bg-warning-soft text-warning', 'alert'],
        'error' => ['bg-danger-soft text-danger', 'alert'],
    ];
    [$classes, $icon] = $tones[$tone] ?? $tones['info'];
@endphp

<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-ui px-4 py-3 text-sm font-medium $classes"]) }}>
    <x-ui.icon :name="$icon" class="mt-0.5 h-[18px] w-[18px]" />
    <div>{{ $slot }}</div>
</div>
