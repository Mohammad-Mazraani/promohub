{{-- Shows session('success') / session('error') set by controllers: ->with('success', '...') --}}
@if (session('success'))
    <x-ui.alert tone="success" {{ $attributes }}>{{ session('success') }}</x-ui.alert>
@endif
@if (session('error'))
    <x-ui.alert tone="error" {{ $attributes }}>{{ session('error') }}</x-ui.alert>
@endif
