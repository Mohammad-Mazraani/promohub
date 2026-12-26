<x-layouts.admin :title="__('Edit category')">

    <x-ui.page-header
        :title="__('Edit category')"
        :subtitle="__('Update the category information.')"
    />

    <x-ui.card>
        <form method="POST" action="{{ route('admin.categories.update', $category) }}">
            @csrf
            @method('PUT')

            <div class="grid gap-5 md:grid-cols-2">

                <x-ui.input
                    name="name_en"
                    :label="__('English name')"
                    :value="$category->name_en"
                    required
                />

                <x-ui.input
                    name="name_ar"
                    :label="__('Arabic name')"
                    :value="$category->name_ar"
                    dir="rtl"
                    required
                />

                <x-ui.input
                    name="name_fr"
                    :label="__('French name')"
                    :value="$category->name_fr"
                    required
                />

                <x-ui.input
                    name="slug"
                    :label="__('Slug')"
                    :value="$category->slug"
                    required
                />

                <x-ui.input
                    name="sort_order"
                    :label="__('Display order')"
                    type="number"
                    :value="$category->sort_order"
                    min="0"
                    max="65535"
                />

            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <x-ui.button type="submit">
                    {{ __('Save changes') }}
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
