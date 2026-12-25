<x-layouts.admin :title="__('Vendor approvals')">
    @php
        $tabs = [
            'pending' => __('Pending'),
            'approved' => __('Approved'),
            'rejected' => __('Rejected'),
            'suspended' => __('Suspended'),
        ];
        $badgeTones = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'suspended' => 'neutral'];
    @endphp

    <x-ui.page-header :title="__('Vendor approvals')" :subtitle="__('Review new shop registrations before they can sell.')" />

    {{-- Status tabs with counts --}}
    <nav aria-label="{{ __('Vendor status') }}" class="flex flex-wrap gap-2">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.vendors.index', ['status' => $key]) }}"
               @if ($status === $key) aria-current="page" @endif
               class="inline-flex h-10 items-center gap-2 rounded-ui border px-3.5 text-sm font-semibold {{ $status === $key ? 'border-primary bg-primary text-on-primary' : 'border-line bg-surface text-ink-2 hover:bg-surface-2' }}">
                {{ $label }}
                <span class="rounded-full px-2 text-xs font-bold {{ $status === $key ? 'bg-surface/20' : 'bg-surface-2 text-muted' }}">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <x-ui.alert tone="info">{{ __('Pending, rejected and suspended vendors cannot publish promotions.') }}</x-ui.alert>

    @if ($errors->reject->any())
        <x-ui.alert tone="error">{{ $errors->reject->first('rejection_reason') }}</x-ui.alert>
    @endif

    {{-- Vendor cards --}}
    <div class="flex flex-col gap-4">
        @forelse ($vendors as $vendor)
            @php
                $initials = collect(explode(' ', $vendor->shop_name))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('');
                $vendorStatus = $vendor->status->value;
            @endphp

            <x-ui.card padding="p-5" x-data="{ details: false, rejecting: false }">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-soft text-sm font-bold uppercase text-primary-strong dark:rounded-ui">{{ $initials }}</div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold">{{ $vendor->shop_name }}</h2>
                            <x-ui.badge :tone="$badgeTones[$vendorStatus]">{{ $tabs[$vendorStatus] }}</x-ui.badge>
                        </div>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-muted">
                            <span>{{ $vendor->user->name }}</span>
                            <span>{{ $vendor->user->email }}</span>
                            @if ($vendor->address)<span>{{ $vendor->address }}</span>@endif
                            <span>{{ __('Registered :date', ['date' => $vendor->created_at->format('d M Y')]) }}</span>
                        </div>
                        @if ($vendor->rejection_reason && $vendorStatus === 'rejected')
                            <p class="mt-2 text-sm text-danger">{{ __('Reason') }}: {{ $vendor->rejection_reason }}</p>
                        @endif
                    </div>

                    {{-- Actions depend on the status --}}
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="secondary" size="sm" x-on:click="details = !details" x-bind:aria-expanded="details.toString()">
                            {{ __('View details') }}
                        </x-ui.button>

                        @if ($vendorStatus === 'pending')
                            <x-ui.button variant="secondary" size="sm" x-on:click="rejecting = !rejecting" class="text-danger">{{ __('Reject') }}</x-ui.button>
                        @endif

                        @if ($vendorStatus === 'approved')
                            <form method="POST" action="{{ route('admin.vendors.suspend', $vendor) }}">
                                @csrf @method('PATCH')
                                <x-ui.button type="submit" variant="secondary" size="sm">{{ __('Suspend') }}</x-ui.button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.vendors.approve', $vendor) }}">
                                @csrf @method('PATCH')
                                <x-ui.button type="submit" size="sm">
                                    <x-ui.icon name="check" class="h-4 w-4" />
                                    {{ $vendorStatus === 'suspended' ? __('Reactivate') : __('Approve') }}
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Details --}}
                <div x-show="details" x-cloak class="mt-4 grid gap-3 rounded-ui bg-surface-2 p-4 text-sm sm:grid-cols-3">
                    <div><div class="text-xs font-semibold text-muted">{{ __('Phone') }}</div>{{ $vendor->phone ?: '—' }}</div>
                    <div><div class="text-xs font-semibold text-muted">{{ __('Address') }}</div>{{ $vendor->address ?: '—' }}</div>
                    <div><div class="text-xs font-semibold text-muted">{{ __('Store URL') }}</div>/{{ $vendor->slug }}</div>
                    <div class="sm:col-span-3"><div class="text-xs font-semibold text-muted">{{ __('Description') }}</div>{{ $vendor->description ?: '—' }}</div>
                </div>

                {{-- Reject with a reason --}}
                @if ($vendorStatus === 'pending')
                    <form x-show="rejecting" x-cloak method="POST" action="{{ route('admin.vendors.reject', $vendor) }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf @method('PATCH')
                        <x-ui.input name="rejection_reason" :id="'reason-'.$vendor->id" :label="__('Reason the vendor will see')"
                                    required maxlength="255" class="min-w-[260px] flex-1" />
                        <x-ui.button type="submit" variant="danger">{{ __('Confirm rejection') }}</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card>
                <p class="text-muted">{{ __('No :status vendors.', ['status' => mb_strtolower($tabs[$status])]) }}</p>
            </x-ui.card>
        @endforelse
    </div>

    {{ $vendors->links() }}
</x-layouts.admin>
