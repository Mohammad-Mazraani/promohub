@props(['label', 'value', 'hint' => null, 'hintTone' => 'muted', 'icon' => null])

@php
    $hintColors = ['muted' => 'text-muted', 'success' => 'text-success', 'warning' => 'text-warning', 'danger' => 'text-danger'];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-card border border-line bg-surface p-5 shadow-sm']) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-[13px] font-semibold text-muted">{{ $label }}</span>
        @if ($icon)
            <span class="flex h-9 w-9 items-center justify-center rounded-ui bg-primary-soft text-primary-strong">
                <x-ui.icon :name="$icon" class="h-[18px] w-[18px]" />
            </span>
        @endif
    </div>
    <div class="mt-1.5 font-display text-[28px] font-bold tracking-tight">{{ $value }}</div>
    @if ($hint)
        <span class="text-[13px] font-semibold {{ $hintColors[$hintTone] ?? 'text-muted' }}">{{ $hint }}</span>
    @endif
</div>
