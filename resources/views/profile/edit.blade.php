<x-app-layout>
    <x-slot name="headerWidth">max-w-6xl</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
                {{ __('Settings') }}
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Manage your profile and account settings here.') }}</p>
        </div>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-start gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]">
                <nav aria-label="{{ __('Settings sections') }}" class="flex flex-wrap gap-2 lg:sticky lg:top-6 lg:flex-col">
                    <p class="w-full px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Settings sections') }}</p>
                    <a href="#profile-information" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                        {{ __('Profile Information') }}
                    </a>
                    @if ($user->isStaff())
                        <a href="#sms-alerts" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                            {{ __('SMS case alerts') }}
                        </a>
                    @endif
                    @if ($user->role === 'admin')
                        <a href="#admin-data-reset" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                            {{ __('Reset test data') }}
                        </a>
                    @endif
                    @if ($user->role === 'resident')
                        <a href="#residence-verification" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                            {{ __('Verify Maimpis residency') }}
                        </a>
                    @endif
                    <a href="#security" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                        {{ __('Update Password') }}
                    </a>
                    @if ($user->role === 'resident')
                        <a href="#account-deletion" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                            {{ __('Delete Account') }}
                        </a>
                    @endif
                </nav>

                <div class="min-w-0 space-y-6">
                    <div id="profile-information" class="cg-card scroll-mt-6 p-4 sm:p-8">
                        <div class="max-w-xl">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                    </div>

                    @if ($user->isStaff())
                        <div class="cg-card scroll-mt-6 p-4 sm:p-8">
                            <div class="max-w-xl">
                                @include('profile.partials.staff-sms-preferences')
                            </div>
                        </div>
                    @endif

                    @if ($user->role === 'admin')
                        <div id="admin-data-reset" class="cg-card scroll-mt-6 p-4 sm:p-8">
                            <div class="max-w-3xl">
                                @include('profile.partials.admin-data-reset-form')
                            </div>
                        </div>
                    @endif

                    @if ($user->role === 'resident')
                        <div class="cg-card scroll-mt-6 p-4 sm:p-8">
                            <div class="max-w-xl">
                                @include('profile.partials.residence-verification-form', ['verification' => $user->residentVerification])
                            </div>
                        </div>
                    @endif

                    <div id="security" class="cg-card scroll-mt-6 p-4 sm:p-8">
                        <div class="max-w-xl">
                            @include('profile.partials.update-password-form')
                        </div>
                    </div>

                    @if ($user->role === 'resident')
                        <div id="account-deletion" class="cg-card scroll-mt-6 p-4 sm:p-8">
                            <div class="max-w-xl">
                                @include('profile.partials.delete-user-form')
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
