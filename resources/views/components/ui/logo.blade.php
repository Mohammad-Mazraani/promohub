@props(['href' => null])

{{-- Light: indigo tag mark + "PromoHub" (design A). Dark: "promohub." wordmark (design B). --}}
<a href="{{ $href ?? url('/') }}" {{ $attributes->merge(['class' => 'inline-flex items-center text-ink']) }}>
    <span class="flex items-center gap-2.5 dark:hidden">
        <span class="flex h-[34px] w-[34px] items-center justify-center rounded-[10px] bg-primary text-white">
            <x-ui.icon name="tag" class="h-[18px] w-[18px]" />
        </span>
        <span class="text-xl font-extrabold tracking-tight">PromoHub</span>
    </span>
    <span class="hidden font-display text-[22px] font-bold tracking-[-0.03em] dark:inline">promohub<span class="text-primary">.</span></span>
</a>
