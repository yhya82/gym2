{{-- Receptionists see membership only: revenue, payments history and
     expenses are Admin-only (PaymentPolicy::viewAny, ExpensePolicy), and
     so is adding plans. --}}
<div class="flex flex-col gap-3.5">
    @include('livewire.partials.dashboard-header')

    @include('livewire.partials.dashboard-members', ['stats' => $stats])

    @include('livewire.partials.dashboard-actions', ['isAdmin' => false])

    <livewire:member-form />
    <livewire:record-payment-modal />
    {{-- "Renew instead" from the payment box, for an expired member --}}
    <livewire:renewal-modal />
</div>
