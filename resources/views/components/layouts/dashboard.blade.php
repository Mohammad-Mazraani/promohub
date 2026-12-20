@props(['title' => null, 'roleLabel' => '', 'items' => []])

{{--
    Sidebar shell. Each item: ['label' => ..., 'icon' => ..., 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'badge' => null]
    A route that doesn't exist yet links to # and lights up by itself once it is created.
--}}
@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body class="min-h-screen bg-canvas font-sans text-sm text-ink antialiased">
<div x-data="{ menu: false }" x-on:keydown.escape.window="menu = false" class="min-h-screen lg:flex">

    {{-- Phone/tablet top bar --}}
    <div class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-line bg-surface px-4 py-3 lg:hidden">
        <x-ui.logo :href="route('dashboard')" />
        <div class="flex items-center gap-2">
            <x-ui.theme-toggle />
            <button type="button" x-on:click="menu = true" x-bind:aria-expanded="menu.toString()" aria-expanded="false" aria-controls="sidebar"
                    aria-label="{{ __('Open menu') }}"
                    class="flex h-11 w-11 items-center justify-center rounded-ui border border-line bg-surface text-ink hover:bg-surface-2">
                <x-ui.icon name="menu" />
            </button>
        </div>
    </div>

    <div x-show="menu" x-cloak x-on:click="menu = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar --}}
    <aside id="sidebar"
           x-bind:class="{ '!translate-x-0': menu }"
           class="fixed inset-y-0 start-0 z-40 flex w-[260px] -translate-x-full flex-col gap-6 overflow-y-auto border-e border-line bg-surface px-4 py-5 transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <div class="flex items-center justify-between gap-2 px-1">
            <x-ui.logo :href="route('dashboard')" />
            <button type="button" x-on:click="menu = false" aria-label="{{ __('Close menu') }}"
                    class="flex h-10 w-10 items-center justify-center rounded-ui text-muted hover:bg-surface-2 lg:hidden">
                <x-ui.icon name="x" />
            </button>
        </div>

        @if ($roleLabel)
            <x-ui.badge tone="primary" class="self-start">{{ $roleLabel }}</x-ui.badge>
        @endif

        <nav aria-label="{{ $roleLabel ? __(':role menu', ['role' => $roleLabel]) : __('Menu') }}" class="flex flex-col gap-1">
            @foreach ($items as $item)
                @php
                    $routeName = $item['route'] ?? null;
                    $href = $routeName && Route::has($routeName) ? route($routeName) : '#';
                    $active = $routeName && request()->routeIs($item['active'] ?? $routeName);
                @endphp
                <x-ui.nav-item :href="$href" :icon="$item['icon'] ?? 'home'" :active="$active" :badge="$item['badge'] ?? null">
                    {{ $item['label'] }}
                </x-ui.nav-item>
            @endforeach
        </nav>

        <div class="mt-auto flex items-center gap-2.5 rounded-ui bg-surface-2 p-3">
            <div class="flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-full bg-primary-soft text-[13px] font-bold uppercase text-primary-strong dark:rounded-ui">{{ $initials }}</div>
            <div class="min-w-0">
                <a href="{{ route('profile.edit') }}" class="block truncate text-sm font-bold text-ink hover:text-primary-strong">{{ $user->name }}</a>
                <div class="truncate text-xs text-muted">{{ $roleLabel }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="ms-auto">
                @csrf
                <button type="submit" aria-label="{{ __('Log out') }}" title="{{ __('Log out') }}"
                        class="flex h-10 w-10 items-center justify-center rounded-ui text-muted hover:bg-surface hover:text-ink">
                    <x-ui.icon name="logout" class="h-[18px] w-[18px]" />
                </button>
            </form>
        </div>
    </aside>

    {{-- Content --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <div class="hidden items-center gap-4 border-b border-line bg-surface px-8 py-4 lg:flex">
            <form role="search" action="#" class="relative min-w-0 max-w-xl flex-1">
                <label for="dash-search" class="sr-only">{{ __('Search') }}</label>
                <x-ui.icon name="search" class="pointer-events-none absolute start-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-muted" />
                <input id="dash-search" type="search" name="q" placeholder="{{ __('Search…') }}"
                       class="h-11 w-full rounded-ui border border-line bg-surface-2 pe-3.5 ps-11 text-sm text-ink placeholder:text-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
            </form>
            <div class="ms-auto flex items-center gap-2.5">
                <x-ui.theme-toggle />
            </div>
        </div>

        <main id="main" class="flex flex-col gap-6 px-4 pb-10 pt-7 sm:px-8">
            <x-ui.flash />
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
