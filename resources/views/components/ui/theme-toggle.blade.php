{{-- Switches between light (design A) and dark (design B) and remembers the choice --}}
<button type="button"
        x-data="{ dark: document.documentElement.classList.contains('dark') }"
        x-on:click="dark = !dark; document.documentElement.classList.toggle('dark', dark); try { localStorage.setItem('theme', dark ? 'dark' : 'light') } catch (e) {}"
        x-bind:aria-label="dark ? @js(__('Switch to light mode')) : @js(__('Switch to dark mode'))"
        x-bind:title="dark ? @js(__('Light mode')) : @js(__('Dark mode'))"
        aria-label="{{ __('Switch theme') }}"
        {{ $attributes->merge(['class' => 'flex h-11 w-11 items-center justify-center rounded-ui border border-line bg-surface text-ink hover:bg-surface-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40']) }}>
    <x-ui.icon name="moon" class="h-[19px] w-[19px] dark:hidden" />
    <x-ui.icon name="sun" class="hidden h-[19px] w-[19px] dark:block" />
</button>
