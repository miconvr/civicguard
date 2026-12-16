<x-app-layout>
    <x-slot name="headerWidth">max-w-4xl</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="cg-card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            @if ($user->isStaff())
                <div class="cg-card p-4 sm:p-8">
                    <div class="max-w-xl">
                        @include('profile.partials.staff-sms-preferences')
                    </div>
                </div>
            @endif

            @if ($user->role === 'admin')
                <div class="cg-card p-4 sm:p-8">
                    <div class="max-w-3xl">
                        @include('profile.partials.admin-data-reset-form')
                    </div>
                </div>
            @endif

            @if ($user->role === 'resident')
                <div class="cg-card p-4 sm:p-8">
                    <div class="max-w-xl">
                        @include('profile.partials.residence-verification-form', ['verification' => $user->residentVerification])
                    </div>
                </div>
            @endif

            <div class="cg-card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="cg-card p-4 sm:p-8">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
