@php
    $currency = \App\Models\ApplicationSetting::current()->currency;
    $field = 'mt-1 block w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $btnPrimary = 'inline-flex min-h-[44px] items-center gap-2 bg-indigo-600 px-4 text-sm font-bold text-white hover:bg-indigo-700';
    $btnOutline = 'inline-flex min-h-[44px] items-center gap-2 border border-gray-300 bg-white px-4 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700';

    $chips = ['all' => [__('All'), $total]];
    foreach ($categories as $c) {
        $chips[(string) $c->id] = [$c->name, (int) ($categoryCounts[$c->id] ?? 0)];
    }
@endphp

<x-app-layout :title="__('Expenses')">
    <div class="space-y-4" x-data="{
        showCreate: {{ $errors->hasAny(['expense_category_id', 'amount', 'expense_date']) || request()->boolean('create') ? 'true' : 'false' }},
        categoriesOpen: {{ $errors->has('name') ? 'true' : 'false' }},
        editing: null,
        editingCategory: null,
        confirm: null,
    }">
        <x-page-intro :heading="__('Spending')" :description="__('Money spent, grouped by category.')">
            <button type="button" @click="categoriesOpen = true" class="{{ $btnOutline }}">
                <x-icon name="plans" class="h-4 w-4" />
                {{ __('Manage categories') }}
            </button>
            <button type="button" @click="showCreate = true" class="{{ $btnPrimary }}">
                <x-icon name="plus" class="h-4 w-4" />
                {{ __('Log expense') }}
            </button>
        </x-page-intro>

        <div class="flex flex-wrap items-center gap-2.5">
            <x-list.search :action="route('expenses.index')" :placeholder="__('Search by category…')" :keep="['category' => $category]" />
            @if ($categories->isNotEmpty())
                <x-list.chips param="category" :current="$category ? (string) $category : 'all'" :label="__('Filter by category')" :chips="$chips" />
            @endif
        </div>

        <x-list.table :label="__('Expenses')" actions min="560px"
            :columns="[['label' => __('Date'), 'w' => '1fr'], ['label' => __('Category'), 'w' => '1.4fr'], ['label' => __('Amount'), 'w' => '1fr', 'align' => 'right']]"
            :empty="request('search') || $category ? __('No expenses match this search or category.') : __('No expenses logged yet.')">
            @foreach ($expenses as $expense)
                @php $categoryName = $expense->category?->name ?? '—'; @endphp
                <x-list.row>
                    <x-list.cell :label="__('Date')" class="order-2 whitespace-nowrap text-gray-700 dark:text-gray-200 md:order-none">{{ $expense->expense_date->format('j M Y') }}</x-list.cell>
                    <x-list.cell primary class="order-1 md:order-none"><span class="font-semibold text-gray-900 dark:text-gray-100">{{ $categoryName }}</span></x-list.cell>
                    <x-list.cell :label="__('Amount')" align="right" class="order-3 whitespace-nowrap font-semibold tabular-nums text-gray-900 dark:text-gray-100 md:order-none">{{ $currency }} {{ number_format($expense->amount, 2) }}</x-list.cell>
                    <x-list.cell actions>
                        <x-row-menu :label="__('Actions for the :category expense on :date', ['category' => $categoryName, 'date' => $expense->expense_date->format('j M Y')])">
                            <x-row-menu.item x-on:click="editing = {{ $expense->id }}">{{ __('Edit expense') }}</x-row-menu.item>
                            <x-row-menu.divider />
                            <x-row-menu.item danger x-on:click="confirm = 'expense-{{ $expense->id }}'">{{ __('Delete expense…') }}</x-row-menu.item>
                        </x-row-menu>
                    </x-list.cell>
                </x-list.row>

                <x-list.confirm :key="'expense-'.$expense->id" :action="route('expenses.destroy', $expense)"
                                :title="__('Delete this :category expense?', ['category' => mb_strtolower($categoryName)])" :cta="__('Delete expense')">
                    {{ __(':amount on :date comes off the expense totals and the dashboard.', ['amount' => $currency.' '.number_format($expense->amount, 2), 'date' => $expense->expense_date->format('j M Y')]) }}
                </x-list.confirm>
            @endforeach
        </x-list.table>

        {{ $expenses->links() }}

        {{-- Log expense --}}
        <x-slide-over title="{{ __('New Expense') }}">
            <form method="POST" action="{{ route('expenses.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Category') }}</label>
                    <select name="expense_category_id" class="{{ $field }}">
                        <option value="">{{ __('Select a category…') }}</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected((string) old('expense_category_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Amount') }}</label>
                    <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Date') }}</label>
                    <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" class="{{ $field }}">
                </div>
                <div>
                    @foreach (['expense_category_id', 'amount', 'expense_date'] as $name)
                        @error($name) <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    @endforeach
                </div>
                @if ($categories->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('Add a category first, under Manage categories.') }}</p>
                @endif
                <button type="submit" class="{{ $btnPrimary }}">{{ __('Log Expense') }}</button>
            </form>
        </x-slide-over>

        {{-- Edit expense (one panel per row) --}}
        @foreach ($expenses as $expense)
            <x-slide-over title="{{ __('Edit expense') }}" show="editing === {{ $expense->id }}" close="editing = null">
                <form method="POST" action="{{ route('expenses.update', $expense) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Category') }}</label>
                        <select name="expense_category_id" class="{{ $field }}">
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected($c->id === $expense->expense_category_id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Amount') }}</label>
                        <input type="number" step="0.01" name="amount" value="{{ $expense->amount }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('Date') }}</label>
                        <input type="date" name="expense_date" value="{{ $expense->expense_date->toDateString() }}" class="{{ $field }}">
                    </div>
                    <button type="submit" class="{{ $btnPrimary }}">{{ __('Save Changes') }}</button>
                </form>
            </x-slide-over>
        @endforeach

        {{-- Manage categories: add, rename, delete --}}
        <x-slide-over title="{{ __('Expense categories') }}" show="categoriesOpen" close="categoriesOpen = false">
            <form method="POST" action="{{ route('expense-categories.store') }}" class="flex items-end gap-2">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="new-category" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('New category') }}</label>
                    <input id="new-category" type="text" name="name" value="{{ old('name') }}" class="{{ $field }}">
                </div>
                <button type="submit" class="{{ $btnPrimary }}">{{ __('Add') }}</button>
            </form>
            @error('name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

            <ul class="mt-5 divide-y divide-gray-200 border-y border-gray-200 dark:divide-gray-700 dark:border-gray-700">
                @forelse ($categories as $c)
                    <li class="py-2.5">
                        <div class="flex items-center justify-between gap-3" x-show="editingCategory !== {{ $c->id }}">
                            <span class="min-w-0 truncate font-semibold text-gray-900 dark:text-gray-100">
                                {{ $c->name }}
                                <span class="ml-1 text-xs font-normal text-gray-500 dark:text-gray-400">{{ trans_choice(':count expense|:count expenses', (int) ($categoryCounts[$c->id] ?? 0)) }}</span>
                            </span>
                            <span class="flex shrink-0 gap-1.5">
                                <button type="button" @click="editingCategory = {{ $c->id }}" class="min-h-[36px] border border-gray-300 px-3 text-xs font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-100 dark:hover:bg-gray-700">{{ __('Rename') }}</button>
                                <button type="button" @click="confirm = 'category-{{ $c->id }}'" class="min-h-[36px] border border-red-200 px-3 text-xs font-semibold text-red-700 hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10">{{ __('Delete') }}</button>
                            </span>
                        </div>
                        <form method="POST" action="{{ route('expense-categories.update', $c) }}" class="flex items-center gap-2" x-show="editingCategory === {{ $c->id }}" x-cloak>
                            @csrf @method('PUT')
                            <label class="sr-only" for="cat-{{ $c->id }}">{{ __('Category name') }}</label>
                            <input id="cat-{{ $c->id }}" type="text" name="name" value="{{ $c->name }}" class="min-w-0 flex-1 border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            <button type="submit" class="min-h-[36px] bg-indigo-600 px-3 text-xs font-bold text-white hover:bg-indigo-700">{{ __('Save') }}</button>
                            <button type="button" @click="editingCategory = null" class="min-h-[36px] px-2 text-xs font-semibold text-gray-600 dark:text-gray-300">{{ __('Cancel') }}</button>
                        </form>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-gray-600 dark:text-gray-300">{{ __('No categories yet.') }}</li>
                @endforelse
            </ul>
        </x-slide-over>

        @foreach ($categories as $c)
            <x-list.confirm :key="'category-'.$c->id" :action="route('expense-categories.destroy', $c)"
                            :title="__('Delete the :name category?', ['name' => $c->name])" :cta="__('Delete category')"
                            :note="__('Expenses already logged under :name keep their category.', ['name' => $c->name])">
                {{ __('It will no longer be offered when logging expenses.') }}
            </x-list.confirm>
        @endforeach
    </div>
</x-app-layout>
