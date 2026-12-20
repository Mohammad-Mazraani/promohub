@props(['name', 'label' => null, 'id' => null, 'value' => null, 'rows' => 4])

@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1.5']) }}>
    @if ($label)
        <label for="{{ $id }}" class="text-[13px] font-semibold text-ink-2">{{ $label }}</label>
    @endif

    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
              @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
              {{ $attributes->except('class')->merge(['class' => 'w-full rounded-ui border bg-surface-2 px-3.5 py-2.5 text-sm text-ink placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-primary/40 '.($hasError ? 'border-danger' : 'border-line focus:border-primary')]) }}>{{ old($name, $value) }}</textarea>

    @error($name)
        <p id="{{ $id }}-error" class="text-xs font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
