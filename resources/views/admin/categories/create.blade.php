<x-layouts.admin :title="__('Add category')">

    <x-ui.page-header
        :title="__('Add category')"
        :subtitle="__('Create a new category in English, Arabic and French.')"
    />

    <x-ui.card>
        <form method="POST" action="{{ route('admin.categories.store') }}">
            @csrf

            <div class="grid gap-5 md:grid-cols-2">

                <x-ui.input
                    name="name_en"
                    :label="__('English name')"
                    :placeholder="__('Electronics')"
                    required
                />

                <x-ui.input
                    name="name_ar"
                    :label="__('Arabic name')"
                    :placeholder="__('إلكترونيات')"
                    dir="rtl"
                    required
                />

                <x-ui.input
                    name="name_fr"
                    :label="__('French name')"
                    :placeholder="__('Électronique')"
                    required
                />

                <x-ui.input
                    name="slug"
                    :label="__('Slug')"
                    :placeholder="__('electronics')"
                    :hint="__('Use lowercase words separated by hyphens.')"
                    required
                />

                <x-ui.input
                    name="sort_order"
                    :label="__('Display order')"
                    type="number"
                    value="0"
                    min="0"
                    max="65535"
                />

            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <x-ui.button type="submit">
                    {{ __('Create category') }}
                </x-ui.button>

                <x-ui.button
                    :href="route('admin.categories.index')"
                    variant="secondary"
                >
                    {{ __('Cancel') }}
                </x-ui.button>
            </div>

        </form>
    </x-ui.card>

</x-layouts.admin>
