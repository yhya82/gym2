<x-app-layout :title="__('Profile')">
    <div class="max-w-3xl space-y-6">
        <x-page-intro :heading="__('Your account')" :description="__('Your account details and password.')" />

        <livewire:profile-details />

        {{-- No self-service "Delete account": deactivating staff is
             Admin-only (§3.2), done under Users, where UserPolicy also
             stops the last Admin from being removed. --}}
    </div>

    <livewire:change-password-modal />
</x-app-layout>
