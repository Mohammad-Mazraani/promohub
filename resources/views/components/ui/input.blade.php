@props(['name', 'label' => null, 'type' => 'text', 'id' => null, 'value' => null, 'hint' => null])

@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1.5']) }}>
    @if ($label)
        <label for="{{ $id }}" class="text-[13px] font-semibold text-ink-2">{{ $label }}</label>
    @endif

    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
           @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
           {{ $attributes->except('class')->merge(['class' => 'h-11 w-full rounded-ui border bg-surface-2 px-3.5 text-sm text-ink placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-primary/40 '.($hasError ? 'border-danger' : 'border-line focus:border-primary')]) }}>

    @if ($hint && ! $hasError)
        <p class="text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($name)
        <p id="{{ $id }}-error" class="text-xs font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
