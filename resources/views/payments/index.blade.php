@php $currency = \App\Models\ApplicationSetting::current()->currency; @endphp

<x-app-layout :title="__('Payments')">
    <div class="space-y-4">
        <x-page-intro :heading="__('Payment history')" :description="__('Every payment recorded, newest first. Payments can’t be edited or deleted.')" />

        <div class="flex flex-wrap items-center gap-2.5">
            <x-list.search :action="route('payments.index')" :placeholder="__('Search by member name…')" :keep="['period' => $period === 'all' ? null : $period]" />
            <x-list.chips param="period" :current="$period" :label="__('Filter by date')" :chips="[
                'all' => [__('All'), $counts['all']],
                'today' => [__('Today'), $counts['today']],
                'month' => [__('This month'), $counts['month']],
                '30d' => [__('Last 30 days'), $counts['30d']],
            ]" />
        </div>

        {{-- No Actions column: payments are never edited or deleted. --}}
        <x-list.table :label="__('Payments')" min="560px"
            :columns="[['label' => __('Date'), 'w' => '1fr'], ['label' => __('Member'), 'w' => '1.6fr'], ['label' => __('Amount'), 'w' => '1fr', 'align' => 'right'], ['label' => __('Received by'), 'w' => '1.3fr']]"
            :empty="request('search') || $period !== 'all' ? __('No payments match this search or period.') : __('No payments recorded yet.')">
            @foreach ($payments as $payment)
                <x-list.row>
                    <x-list.cell :label="__('Date')" class="order-2 whitespace-nowrap text-gray-700 dark:text-gray-200 md:order-none">{{ $payment->payment_date->format('j M Y') }}</x-list.cell>
                    <x-list.cell primary class="order-1 md:order-none">
                        <a href="{{ route('members.show', $payment->member_id) }}" wire:navigate class="font-semibold text-gray-900 hover:text-indigo-700 dark:text-gray-100 dark:hover:text-indigo-300">{{ $payment->member->full_name }}</a>
                        @if ($payment->member->trashed())
                            <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">({{ __('archived') }})</span>
                        @endif
                    </x-list.cell>
                    <x-list.cell :label="__('Amount')" align="right" class="order-3 whitespace-nowrap font-semibold tabular-nums text-gray-900 dark:text-gray-100 md:order-none">{{ $currency }} {{ number_format($payment->amount, 2) }}</x-list.cell>
                    <x-list.cell :label="__('Received by')" class="order-4 truncate text-gray-700 dark:text-gray-200 md:order-none">{{ $payment->receivedBy->name }}</x-list.cell>
                </x-list.row>
            @endforeach
        </x-list.table>

        {{ $payments->links() }}
    </div>
</x-app-layout>
