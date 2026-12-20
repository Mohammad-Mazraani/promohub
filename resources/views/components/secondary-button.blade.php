<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex h-11 items-center justify-center gap-2 rounded-ui border border-line bg-surface px-[18px] text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
