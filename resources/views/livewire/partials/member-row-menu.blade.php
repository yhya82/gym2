{{-- The ⋯ menu for one member (table row and phone card alike). --}}
@php $isAdmin = auth()->user()->role === \App\Enums\UserRole::Admin; @endphp

<x-row-menu :label="__('Actions for :name', ['name' => $member->full_name])">
    <x-row-menu.item :href="route('members.show', $member)" wire:navigate>{{ __('View profile') }}</x-row-menu.item>
    @if (! $member->trashed())
        @if ($member->status === \App\Enums\MembershipStatus::Active)
            <x-row-menu.item x-on:click="$dispatch('record-payment', { memberId: {{ $member->id }} })">{{ __('Record payment…') }}</x-row-menu.item>
        @endif
        <x-row-menu.item x-on:click="$dispatch('edit-member', { memberId: {{ $member->id }} })">{{ __('Edit details') }}</x-row-menu.item>
        {{-- An active membership can't be renewed (MembershipRenewalService). --}}
        @if ($member->status !== \App\Enums\MembershipStatus::Active)
            <x-row-menu.item x-on:click="$dispatch('renew-member', { memberId: {{ $member->id }} })">{{ __('Renew membership') }}</x-row-menu.item>
        @endif
        @if ($isAdmin)
            <x-row-menu.divider />
            <x-row-menu.item danger wire:click="askArchive({{ $member->id }})">{{ __('Archive member…') }}</x-row-menu.item>
        @endif
    @elseif ($isAdmin)
        <x-row-menu.item wire:click="restore({{ $member->id }})">{{ __('Restore member') }}</x-row-menu.item>
    @endif
</x-row-menu>
