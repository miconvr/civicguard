<x-app-layout>
    @php
        $settingsSections = [
            ['id' => 'profile-information', 'label' => __('Profile Information')],
        ];

        if ($user->isStaff()) {
            $settingsSections[] = ['id' => 'sms-alerts', 'label' => __('SMS case alerts')];
        }

        if ($user->role === 'admin') {
            $settingsSections[] = ['id' => 'admin-data-reset', 'label' => __('Reset test data')];
        }

        if ($user->role === 'resident') {
            $settingsSections[] = ['id' => 'residence-verification', 'label' => __('Verify Maimpis residency')];
        }

        $settingsSections[] = ['id' => 'security', 'label' => __('Update Password')];

        if ($user->role === 'resident') {
            $settingsSections[] = ['id' => 'account-deletion', 'label' => __('Delete Account')];
        }
    @endphp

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
                <details id="settings-sections-mobile" class="group rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-[#1b1919] lg:hidden">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 px-4 text-sm font-semibold text-gray-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-maroon-700 dark:text-gray-100">
                        {{ __('Settings sections') }}
                        <svg class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </summary>
                    <nav aria-label="{{ __('Settings sections') }}" class="border-t border-gray-200 px-2 py-2 dark:border-gray-700">
                        @foreach ($settingsSections as $section)
                            <a href="#{{ $section['id'] }}" class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                                {{ $section['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </details>

                <nav aria-label="{{ __('Settings sections') }}" class="hidden lg:sticky lg:top-6 lg:flex lg:flex-col">
                    <p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Settings sections') }}</p>
                    @foreach ($settingsSections as $section)
                        <a href="#{{ $section['id'] }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon-700 dark:text-gray-200 dark:hover:bg-white/5">
                            {{ $section['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="min-w-0 space-y-6">
                    <div id="profile-information" class="cg-card scroll-mt-24 p-4 sm:p-8">
                        <div class="max-w-xl">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                    </div>

                    @if ($user->isStaff())
                        <div class="cg-card scroll-mt-24 p-4 sm:p-8">
                            <div class="max-w-xl">
                                @include('profile.partials.staff-sms-preferences')
                            </div>
                        </div>
                    @endif

                    @if ($user->role === 'admin')
                        <div id="admin-data-reset" class="cg-card scroll-mt-24 p-4 sm:p-8">
                            <div class="max-w-3xl">
                                @include('profile.partials.admin-data-reset-form')
                            </div>
                        </div>
                    @endif

                    @if ($user->role === 'resident')
                        <div class="cg-card scroll-mt-24 p-4 sm:p-8">
                            <div class="max-w-xl">
                                @include('profile.partials.residence-verification-form', ['verification' => $user->residentVerification])
                            </div>
                        </div>
                    @endif

                    <div id="security" class="cg-card scroll-mt-24 p-4 sm:p-8">
                        <div class="max-w-xl">
                            @include('profile.partials.update-password-form')
                        </div>
                    </div>

                    @if ($user->role === 'resident')
                        <div id="account-deletion" class="cg-card scroll-mt-24 p-4 sm:p-8">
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
