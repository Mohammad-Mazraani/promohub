<x-layouts.admin :title="__('Users')">
    @php
        $roles = ['' => __('All roles'), 'admin' => __('Admin'), 'vendor' => __('Vendor'), 'client' => __('Client'), 'delivery' => __('Delivery')];
        $statuses = ['' => __('All statuses'), 'active' => __('Active'), 'suspended' => __('Suspended')];
    @endphp

    <x-ui.page-header :title="__('Users')" :subtitle="__('Suspend or reactivate accounts.')" />
        <div>
        <x-ui.button :href="route('admin.users.delivery-managers.create')">{{ __('Add delivery manager') }}</x-ui.button>
    </div>

    @foreach (['role' => $roles, 'status' => $statuses] as $filter => $options)
        <nav class="flex flex-wrap gap-2">
            @foreach ($options as $key => $label)
                @php $selected = ($filter === 'role' ? $role : $status) == $key; @endphp
                <a href="{{ route('admin.users.index', array_filter(array_merge(['role' => $role, 'status' => $status], [$filter => $key]))) }}"
                   class="rounded-ui border px-3.5 py-2 text-sm font-semibold {{ $selected ? 'border-primary bg-primary text-on-primary' : 'border-line bg-surface text-ink-2 hover:bg-surface-2' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    @endforeach

    <div class="flex flex-col gap-4">
        @forelse ($users as $user)
            <x-ui.card padding="p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold">{{ $user->name }}</div>
                        <div class="text-sm text-muted">{{ $user->email }}</div>
                    </div>

                    <x-ui.badge tone="neutral">{{ $roles[$user->role->value] }}</x-ui.badge>
                    <x-ui.badge :tone="$user->status->value === 'active' ? 'success' : 'danger'">{{ $statuses[$user->status->value] }}</x-ui.badge>

                    @if ($user->status->value === 'suspended')
                        <form method="POST" action="{{ route('admin.users.reactivate', $user) }}">
                            @csrf @method('PATCH')
                            <x-ui.button type="submit" size="sm">{{ __('Reactivate') }}</x-ui.button>
                        </form>
                    @elseif (! $user->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.users.suspend', $user) }}">
                            @csrf @method('PATCH')
                            <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Suspend') }}</x-ui.button>
                        </form>
                    @endif
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <p class="text-muted">{{ __('No users found.') }}</p>
            </x-ui.card>
        @endforelse
    </div>

    {{ $users->links() }}
</x-layouts.admin>
