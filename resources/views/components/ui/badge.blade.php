@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-surface-2 text-ink-2',
        'primary' => 'bg-primary-soft text-primary-strong',
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'hot' => 'bg-hot-soft text-hot',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold dark:rounded-ui '.($tones[$tone] ?? $tones['neutral'])]) }}>{{ $slot }}</span>
