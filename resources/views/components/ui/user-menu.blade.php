{{-- Avatar button with Dashboard / Profile / Log out (logged-in users) --}}
@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('');
@endphp

<div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
    <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="true"
            aria-label="{{ __('Account menu') }}"
            class="flex h-10 w-10 items-center justify-center rounded-full bg-primary-soft text-sm font-bold uppercase text-primary-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 dark:rounded-ui">
        {{ $initials }}
    </button>

    <div x-show="open" x-cloak x-transition.origin.top.right
         class="absolute end-0 z-30 mt-2 w-60 rounded-card border border-line bg-surface p-2 shadow-lg">
        <div class="px-3 py-2">
            <div class="truncate text-sm font-bold">{{ $user->name }}</div>
            <div class="truncate text-xs text-muted">{{ $user->email }}</div>
        </div>
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-ui px-3 py-2.5 text-sm font-semibold text-ink-2 hover:bg-surface-2">
            <x-ui.icon name="chart" class="h-[18px] w-[18px]" />{{ __('Dashboard') }}
        </a>
        @if ($user->isClient())
            <a href="{{ route('client.orders.index') }}" class="flex items-center gap-2.5 rounded-ui px-3 py-2.5 text-sm font-semibold text-ink-2 hover:bg-surface-2">
                <x-ui.icon name="package" class="h-[18px] w-[18px]" />{{ __('My orders') }}
            </a>
        @endif
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-ui px-3 py-2.5 text-sm font-semibold text-ink-2 hover:bg-surface-2">
            <x-ui.icon name="user" class="h-[18px] w-[18px]" />{{ __('Profile') }}
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-2.5 rounded-ui px-3 py-2.5 text-start text-sm font-semibold text-ink-2 hover:bg-surface-2">
                <x-ui.icon name="logout" class="h-[18px] w-[18px]" />{{ __('Log out') }}
            </button>
        </form>
    </div>
</div>
