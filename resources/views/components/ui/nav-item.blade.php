@props(['href' => '#', 'icon' => 'home', 'active' => false, 'badge' => null])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif
   {{ $attributes->merge(['class' => 'flex min-h-[44px] items-center gap-3 rounded-ui px-3 text-sm font-semibold '.($active ? 'bg-primary-soft text-primary-strong' : 'text-ink-2 hover:bg-surface-2 hover:text-ink')]) }}>
    <x-ui.icon :name="$icon" class="h-[18px] w-[18px]" />
    <span>{{ $slot }}</span>
    @if ($badge)
        <span class="ms-auto rounded-full bg-hot px-2 text-xs font-bold text-white dark:text-canvas">{{ $badge }}</span>
    @endif
</a>
