
<x-layouts.admin :title="__('Category management')">

    <x-ui.page-header
        :title="__('Category management')"
        :subtitle="__('Create, edit and manage product categories.')"
    >
        <x-slot:actions>
            <x-ui.button :href="route('admin.categories.create')">
                {{ __('Add category') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('success'))
        <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
    @endif

    @if (session('error'))
        <x-ui.alert tone="error">{{ session('error') }}</x-ui.alert>
    @endif

    <x-ui.card padding="p-0">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-surface-2 text-left text-muted">
                    <tr>
                        <th class="p-4">{{ __('English name') }}</th>
                        <th class="p-4">{{ __('Arabic name') }}</th>
                        <th class="p-4">{{ __('French name') }}</th>
                        <th class="p-4">{{ __('Slug') }}</th>
                        <th class="p-4">{{ __('Order') }}</th>
                        <th class="p-4">{{ __('Status') }}</th>
                        <th class="p-4">{{ __('Actions') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-line">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="p-4 font-medium">{{ $category->name_en }}</td>
                            <td class="p-4" dir="rtl">{{ $category->name_ar }}</td>
                            <td class="p-4">{{ $category->name_fr }}</td>
                            <td class="p-4 text-muted">{{ $category->slug }}</td>
                            <td class="p-4">{{ $category->sort_order }}</td>

                            <td class="p-4">
                                @if ($category->is_active)
                                    <x-ui.badge tone="success">{{ __('Active') }}</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral">{{ __('Hidden') }}</x-ui.badge>
                                @endif
                            </td>

                            <td class="p-4">
                                <div class="flex flex-wrap gap-2">

                                    <x-ui.button
                                        :href="route('admin.categories.edit', $category)"
                                        variant="secondary"
                                        size="sm"
                                    >
                                        {{ __('Edit') }}
                                    </x-ui.button>

                                    <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                        @csrf
                                        @method('PATCH')

                                        <x-ui.button type="submit" variant="secondary" size="sm">
                                            {{ $category->is_active ? __('Hide') : __('Show') }}
                                        </x-ui.button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.categories.destroy', $category) }}"
                                        onsubmit="return confirm('{{ __('Are you sure you want to delete this category?') }}')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <x-ui.button type="submit" variant="danger" size="sm">
                                            {{ __('Delete') }}
                                        </x-ui.button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-muted">
                                {{ __('No categories found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <div class="mt-4">
        {{ $categories->links() }}
    </div>

</x-layouts.admin>
