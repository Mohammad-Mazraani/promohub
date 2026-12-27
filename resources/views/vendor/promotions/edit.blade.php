<x-layouts.vendor :title="__('Edit promotion')">

    <x-ui.page-header :title="__('Edit promotion')">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('vendor.promotions.index')">
                {{ __('Back to my promotions') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form action="{{ route('vendor.promotions.update', $promotion) }}"
          method="POST"
          enctype="multipart/form-data"
          class="space-y-6">

        @csrf
        @method('PATCH')

        {{-- Basic information --}}
        <x-ui.card :title="__('Basic information')">

            <div class="space-y-4">

                <x-ui.input
                    name="title"
                    :label="__('Promotion title')"
                    :value="$promotion->title"
                    maxlength="150"
                    required
                />

                <x-ui.textarea
                    name="description"
                    :label="__('Description')"
                    :value="$promotion->description"
                    maxlength="10000"
                    required
                />

                <x-ui.select
                    name="category_id"
                    :label="__('Category')"
                    required
                >
                    <option value="">
                        {{ __('Select a category') }}
                    </option>

                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected(old('category_id', $promotion->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach

                </x-ui.select>

            </div>

        </x-ui.card>

        {{-- Pricing and stock --}}
        <x-ui.card :title="__('Pricing and stock')">

            <div class="space-y-4"
                 x-data="{
                    price: @js(old('original_price', $promotion->original_price)),
                    discount: @js(old('discount_percent', $promotion->discount_percent))
                 }">

                <div class="grid gap-4 sm:grid-cols-2">

                    <x-ui.input
                        name="original_price"
                        type="number"
                        :label="__('Original price')"
                        :value="$promotion->original_price"
                        min="0.01"
                        max="99999999.99"
                        step="0.01"
                        x-model="price"
                        required
                    />

                    <x-ui.input
                        name="discount_percent"
                        type="number"
                        :label="__('Discount (%)')"
                        :value="$promotion->discount_percent"
                        min="1"
                        max="99"
                        step="1"
                        x-model="discount"
                        required
                    />

                </div>

                <div class="rounded-ui bg-primary-soft p-4">

                    <p class="text-sm text-primary-strong">
                        {{ __('Final price') }}
                    </p>

                    <p class="mt-1 text-2xl font-bold text-primary-strong"
                       x-text="price > 0 && discount >= 1 && discount <= 99
                        ? (Math.round(Math.round(price * 100) * (100 - discount) / 100) / 100).toFixed(2)
                        : '—'">
                    </p>

                </div>

                <x-ui.input
                    name="stock_quantity"
                    type="number"
                    :label="__('Stock quantity')"
                    :value="$promotion->stock_quantity"
                    min="0"
                    max="4294967295"
                    step="1"
                    required
                />

            </div>

        </x-ui.card>

        {{-- Promotion dates --}}
        <x-ui.card :title="__('Promotion dates')">

            <div class="grid gap-4 sm:grid-cols-2">

                <x-ui.input
                    name="start_date"
                    type="date"
                    :label="__('Start date')"
                    :value="$promotion->start_date->format('Y-m-d')"
                    required
                />

                <x-ui.input
                    name="end_date"
                    type="date"
                    :label="__('End date')"
                    :value="$promotion->end_date->format('Y-m-d')"
                    required
                />

            </div>

        </x-ui.card>

        {{-- Promotion image --}}
        <x-ui.card :title="__('Promotion image')">

            <div class="space-y-4">

                @if ($promotion->image_path)
                    <img
                        src="{{ asset('storage/'.$promotion->image_path) }}"
                        alt="{{ $promotion->title }}"
                        class="h-40 w-40 rounded-ui object-cover"
                    >
                @endif

                <x-ui.input
                    name="image"
                    type="file"
                    :label="__('Replace image')"
                    accept=".jpg,.jpeg,.png"
                    :hint="__('JPG or PNG, maximum 2 MB. Leave empty to keep the current image.')"
                />

            </div>

        </x-ui.card>

        @error('status')
            <x-ui.alert tone="error">
                {{ $message }}
            </x-ui.alert>
        @enderror

        {{-- Submission buttons --}}
        <div class="flex flex-wrap justify-end gap-3">

            <x-ui.button
                type="submit"
                variant="secondary"
                name="status"
                value="draft"
            >
                {{ __('Save as draft') }}
            </x-ui.button>

            <x-ui.button
                type="submit"
                variant="secondary"
                name="status"
                value="inactive"
            >
                {{ __('Save as inactive') }}
            </x-ui.button>

            <x-ui.button
                type="submit"
                name="status"
                value="active"
            >
                {{ __('Save and publish') }}
            </x-ui.button>

        </div>

    </form>

</x-layouts.vendor>
