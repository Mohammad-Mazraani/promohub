{{-- <x-ui.table><x-slot:head><th>Name</th>…</x-slot:head><tr><td>…</td></tr></x-ui.table> --}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-card border border-line bg-surface']) }}>
    <table class="ui-table w-full min-w-[420px] border-collapse text-sm">
        @isset($head)
            <thead><tr>{{ $head }}</tr></thead>
        @endisset
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
