<div>
    @if ($standalone)
        <div class="max-w-xl">
            @include('livewire.partials.member-form-fields')
        </div>
    @else
        <x-slide-over name="member-form-modal" title="{{ $memberId ? __('Edit Member') : __('Create Member') }}">
            @include('livewire.partials.member-form-fields')
        </x-slide-over>
    @endif
</div>
