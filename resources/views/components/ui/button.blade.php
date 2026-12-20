@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button'])

@php
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-ui border font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-50';
    $sizes = [
        'sm' => 'h-10 px-3.5 text-[13px]',
        'md' => 'h-11 px-[18px] text-sm',
        'lg' => 'h-[52px] px-6 text-[15px]',
    ];
    $variants = [
        'primary' => 'border-primary bg-primary text-on-primary hover:opacity-90',
        'secondary' => 'border-line bg-surface text-ink hover:bg-surface-2',
        'soft' => 'border-primary-soft bg-primary-soft text-primary-strong hover:opacity-90',
        'ghost' => 'border-transparent bg-transparent text-ink-2 hover:bg-surface-2',
        'danger' => 'border-danger bg-danger text-white hover:opacity-90 dark:text-canvas',
    ];
    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
