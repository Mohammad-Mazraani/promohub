<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex h-11 items-center justify-center gap-2 rounded-ui border border-danger bg-danger px-[18px] text-sm font-semibold text-white transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger/40 dark:text-canvas']) }}>
    {{ $slot }}
</button>
