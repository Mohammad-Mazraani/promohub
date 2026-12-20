@props(['name', 'label' => null, 'id' => null])

{{-- Put the <option> tags inside: <x-ui.select name="category_id" label="Category">…</x-ui.select> --}}
@php
    $id = $id ?? $name;
    $hasError = $errors->has($name);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1.5']) }}>
    @if ($label)
        <label for="{{ $id }}" class="text-[13px] font-semibold text-ink-2">{{ $label }}</label>
    @endif

    <select id="{{ $id }}" name="{{ $name }}"
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->except('class')->merge(['class' => 'h-11 w-full rounded-ui border bg-surface-2 px-3.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/40 '.($hasError ? 'border-danger' : 'border-line focus:border-primary')]) }}>
        {{ $slot }}
    </select>

    @error($name)
        <p id="{{ $id }}-error" class="text-xs font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
