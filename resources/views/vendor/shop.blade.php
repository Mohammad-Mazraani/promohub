<x-layouts.vendor>
    <x-ui.page-header
        :title="__('Shop profile')"
        :subtitle="__('Manage your store details and logo.')"
    />

    @if (session('success'))
        <x-ui.alert type="success" class="mb-4">
            {{ session('success') }}
        </x-ui.alert>
    @endif

    <x-ui.card class="rounded-card bg-surface border border-line p-6">
        <form
            method="POST"
            action="{{ route('vendor.shop.update') }}"
            enctype="multipart/form-data"
            class="space-y-5"
        >
            @csrf
            @method('PATCH')

            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="h-20 w-20 shrink-0 overflow-hidden rounded-ui border border-line bg-surface-2 flex items-center justify-center">
                    @if ($vendor->logo_path)
                        <img
                            src="{{ Storage::url($vendor->logo_path) }}"
                            alt="{{ $vendor->shop_name }}"
                            class="h-full w-full object-cover"
                        >
                    @else
                        <span class="text-xs text-muted">
                            {{ __('No logo') }}
                        </span>
                    @endif
                </div>

                <div class="flex-1 space-y-2">
                   <div class="flex flex-col gap-1.5">
                     <label for="logo" class="text-[13px] font-semibold text-ink-2">
                         {{ __('Store logo') }}
                     </label>
                     <input
                     id="logo"
                     type="file"
                     name="logo"
                     accept="image/jpeg,image/png,image/webp"
                     class="block w-full rounded-ui border border-line bg-surface-2 px-3 py-2 text-sm text-ink file:mr-4 file:rounded-ui file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-on-primary hover:file:opacity-90"
                    >
                    @error('logo')
                    <p class="text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>
                    <p class="text-xs text-muted">
                        {{ __('JPG, PNG, or WEBP up to 2 MB.') }}
                    </p>

                    @if ($vendor->logo_path)
                        <label class="inline-flex items-center gap-2 text-sm text-ink-2">
                            <input
                                type="checkbox"
                                name="remove_logo"
                                value="1"
                                class="rounded-ui border-line bg-surface-2 text-primary-strong"
                            >
                            <span>{{ __('Remove current logo') }}</span>
                        </label>
                    @endif
                </div>
            </div>

            <x-ui.input
                type="text"
                name="shop_name"
                :label="__('Shop name')"
                :value="old('shop_name', $vendor->shop_name)"
                required
            />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-ui.input
                    type="text"
                    name="phone"
                    :label="__('Phone')"
                    :value="old('phone', $vendor->phone)"
                />

                <x-ui.input
                    type="text"
                    name="address"
                    :label="__('Address')"
                    :value="old('address', $vendor->address)"
                />

                <x-ui.input
                    type="text"
                    name="city"
                    :label="__('City')"
                    :value="old('city', $vendor->city)"
                />

                <x-ui.input
                    type="email"
                    name="business_email"
                    :label="__('Business email')"
                    :value="old('business_email', $vendor->business_email)"
                />
            </div>

            <x-ui.textarea
                name="description"
                :label="__('Description')"
                :value="$vendor->description"
                rows="4"
            />

            <div class="flex items-center justify-end gap-3">
                <x-ui.button type="submit" class="bg-primary text-on-primary rounded-ui">
                    {{ __('Save changes') }}
                </x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.vendor>