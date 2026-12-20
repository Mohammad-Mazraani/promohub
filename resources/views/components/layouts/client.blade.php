@props(['title' => null])

{{-- Customer pages (cart, checkout, orders, invoices) sit inside the storefront header and footer --}}
<x-layouts.public :title="$title">
    {{ $slot }}
</x-layouts.public>
