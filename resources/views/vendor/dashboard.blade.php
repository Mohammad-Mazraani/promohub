<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">{{ __('Vendor dashboard') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                @if (auth()->user()->vendor?->isApproved())
                    {{ __('Welcome, :name', ['name' => auth()->user()->name]) }}
                @else
                    {{ __('Your shop is waiting for admin approval.') }}
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
