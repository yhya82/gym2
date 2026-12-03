@php
    $currency = \App\Models\ApplicationSetting::current()->currency;
    $field = 'mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp

<x-app-layout :title="__('Plans')">
    <div class="space-y-4" x-data="{ showCreate: {{ $errors->hasAny(['plan_name', 'duration_days', 'price']) || request()->boolean('create') ? 'true' : 'false' }}, editing: null, confirm: null }">
        <x-page-intro :heading="__('Membership plans')" :description="__('The plans members can join, with their length and price.')">
            <button type="button" @click="showCreate = ! showCreate" class="inline-flex min-h-[44px] items-center gap-2 bg-indigo-600 px-4 text-sm font-bold text-white hover:bg-indigo-700">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('Add plan') }}
            </button>
        </x-page-intro>

        <div class="flex flex-wrap items-center gap-2.5">
            <x-list.search :action="route('plans.index')" :placeholder="__('Search plans…')" />
        </div>

        <x-slide-over title="{{ __('New Plan') }}">
            <form method="POST" action="{{ route('plans.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Plan Name') }}</label>
                    <input type="text" name="plan_name" class="{{ $field }}">
                    @error('plan_name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Duration (days)') }}</label>
                    <input type="number" name="duration_days" class="{{ $field }}">
                    @error('duration_days') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Price') }}</label>
                    <input type="number" step="0.01" name="price" class="{{ $field }}">
                    @error('price') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <button type="submit" class="min-h-[44px] bg-indigo-600 px-4 text-sm font-bold text-white hover:bg-indigo-700">{{ __('Create Plan') }}</button>
                </div>
            </form>
        </x-slide-over>

        <x-list.table :label="__('Plans')" actions min="560px"
            :columns="[['label' => __('Plan'), 'w' => '2fr'], ['label' => __('Duration'), 'w' => '1fr'], ['label' => __('Price'), 'w' => '1fr', 'align' => 'right']]"
            :empty="request('search') ? __('No plans match this search.') : __('No plans yet. Add your first plan to start registering members.')">
            @foreach ($plans as $plan)
                <x-list.row>
                    <x-list.cell primary>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $plan->plan_name }}</span>
                    </x-list.cell>
                    <x-list.cell :label="__('Duration')" class="text-gray-700 dark:text-gray-200">{{ trans_choice(':count day|:count days', $plan->duration_days) }}</x-list.cell>
                    <x-list.cell :label="__('Price')" align="right" class="whitespace-nowrap font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $currency }} {{ number_format($plan->price, 2) }}</x-list.cell>
                    <x-list.cell actions>
                        <x-row-menu :label="__('Actions for :name', ['name' => $plan->plan_name])">
                            <x-row-menu.item x-on:click="editing = {{ $plan->id }}">{{ __('Edit plan') }}</x-row-menu.item>
                            <x-row-menu.divider />
                            <x-row-menu.item danger x-on:click="confirm = {{ $plan->id }}">{{ __('Delete plan…') }}</x-row-menu.item>
                        </x-row-menu>
                    </x-list.cell>
                </x-list.row>

                <x-list.confirm :key="$plan->id" :action="route('plans.destroy', $plan)"
                                :title="__('Delete the :name plan?', ['name' => $plan->plan_name])" :cta="__('Delete plan')"
                                :note="__('Members already on :name keep it until their membership ends.', ['name' => $plan->plan_name])">
                    {{ __('It will no longer be offered when registering or renewing members.') }}
                </x-list.confirm>
            @endforeach
        </x-list.table>

        {{ $plans->links() }}

        {{-- One slide-over per row, gated on its own row id rather than the
             shared `showCreate` the New Plan panel uses. --}}
        @foreach ($plans as $plan)
            <x-slide-over
                title="{{ __('Edit :name', ['name' => $plan->plan_name]) }}"
                show="editing === {{ $plan->id }}"
                close="editing = null"
            >
                <form method="POST" action="{{ route('plans.update', $plan) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Plan Name') }}</label>
                        <input type="text" name="plan_name" value="{{ $plan->plan_name }}" class="{{ $field }}">
                        @error('plan_name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Duration (days)') }}</label>
                        <input type="number" name="duration_days" value="{{ $plan->duration_days }}" class="{{ $field }}">
                        @error('duration_days') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Price') }}</label>
                        <input type="number" step="0.01" name="price" value="{{ $plan->price }}" class="{{ $field }}">
                        @error('price') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <button type="submit" class="min-h-[44px] bg-indigo-600 px-4 text-sm font-bold text-white hover:bg-indigo-700">{{ __('Save Changes') }}</button>
                    </div>
                </form>
            </x-slide-over>
        @endforeach
    </div>
</x-app-layout>
