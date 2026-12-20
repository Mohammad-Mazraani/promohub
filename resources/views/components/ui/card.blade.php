@props(['title' => null, 'padding' => 'p-6'])

<div {{ $attributes->merge(['class' => "rounded-card border border-line bg-surface shadow-sm $padding"]) }}>
    @if ($title)
        <h2 class="mb-4 text-[17px] font-bold">{{ $title }}</h2>
    @endif
    {{ $slot }}
</div>
