@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-11 rounded-ui border-line bg-surface-2 text-ink shadow-sm placeholder:text-muted focus:border-primary focus:ring-primary']) }}>
