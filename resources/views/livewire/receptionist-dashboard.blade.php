{{-- Receptionists see membership only: revenue, payments history and
     expenses are Admin-only (PaymentPolicy::viewAny, ExpensePolicy), and
     so is adding plans. --}}
<div class="flex flex-col gap-3.5">
    @include('livewire.partials.dashboard-header', ['live' => __('Live · updates as members join and renew')])

    @include('livewire.partials.dashboard-members', ['stats' => $stats])

    @include('livewire.partials.dashboard-actions', ['isAdmin' => false])

    <livewire:member-form />
</div>
