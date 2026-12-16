<x-app-layout>
    @php
        $initialReportMode = $errors->any()
            ? 'form'
            : (in_array(request()->query('report_mode'), ['assistant', 'form'], true) ? request()->query('report_mode') : null);
    @endphp

    <x-slot name="headerWidth">max-w-6xl</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            {{ __('Report an Incident') }}
        </h2>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="mx-auto max-w-6xl px-2 sm:px-6 lg:px-8">
            <div x-cloak class="cg-page-enter cg-card p-0 sm:p-5 lg:p-8" :class="[reportMode ? 'cg-report-card-bare' : '', motionReady ? '' : 'cg-report-page-no-panel-motion']" x-data="{ reportMode: {{ Js::from($initialReportMode) }}, chatOpen: {{ Js::from($initialReportMode === 'assistant') }}, panelLeaving: false, panelExitTimer: null, motionReady: false, setReportMode(mode) { window.clearTimeout(this.panelExitTimer); this.panelExitTimer = null; this.panelLeaving = false; this.reportMode = mode; const url = new URL(window.location.href); if (mode) url.searchParams.set('report_mode', mode); else url.searchParams.delete('report_mode'); window.history.replaceState({}, '', url); }, leavePanel() { if (this.panelLeaving) return; if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.setReportMode(null); return; } this.panelLeaving = true; const rawDuration = getComputedStyle(document.documentElement).getPropertyValue('--cg-motion-interaction').trim(); const duration = rawDuration.endsWith('ms') ? Number.parseFloat(rawDuration) : rawDuration.endsWith('s') ? Number.parseFloat(rawDuration) * 1000 : 240; this.panelExitTimer = window.setTimeout(() => this.finishPanelExit(), duration + 50); }, finishPanelExit() { if (!this.panelLeaving) return; window.clearTimeout(this.panelExitTimer); this.panelExitTimer = null; this.panelLeaving = false; this.setReportMode(null); } }" x-init="if (reportMode && !new URLSearchParams(window.location.search).has('report_mode')) setReportMode(reportMode); requestAnimationFrame(() => requestAnimationFrame(() => motionReady = true))">

                <section x-show="!reportMode" @if ($initialReportMode !== null) x-cloak @endif x-transition:enter="cg-report-panel-transition" x-transition:enter-start="cg-report-panel-enter-start" x-transition:enter-end="cg-report-panel-enter-end" class="p-3 sm:p-0" aria-labelledby="report-method-heading">
                    <h3 id="report-method-heading" class="mb-2 text-lg font-semibold text-gray-900 dark:text-gray-100">{{ __('How would you like to report?') }}</h3>
                    <p class="mb-5 text-sm text-gray-600 dark:text-gray-400">{{ __('Choose the option that feels easiest. You can review everything before submitting.') }}</p>
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] sm:items-stretch">
                        <button type="button" @click="setReportMode('assistant'); chatOpen = true" class="cg-surface cg-card-hover flex min-h-28 w-full items-start gap-3 rounded-xl border border-gray-300 p-4 text-left transition hover:border-maroon-700/30 hover:bg-stone-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon-700 dark:border-gray-600 dark:hover:bg-white/5">
                            <span class="cg-surface-raised flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full border border-gray-300 dark:border-gray-600" aria-hidden="true">@include('chatbot.mascot')</span>
                            <span><span class="block font-semibold text-gray-900 dark:text-gray-100">{{ __('Get help from CivicGuard AI') }}</span><span class="mt-1 block text-sm leading-5 text-gray-600 dark:text-gray-300">{{ __('Chat about what happened. The assistant prepares your details for you to review and submit.') }}</span></span>
                        </button>
                        <span class="cg-surface-raised mx-auto flex h-9 w-9 items-center justify-center rounded-full border border-gray-300 text-xs font-bold text-gray-600 dark:border-gray-600 dark:text-gray-300 sm:self-center" aria-hidden="true">{{ __('OR') }}</span>
                        <button type="button" @click="setReportMode('form')" class="cg-surface cg-card-hover flex min-h-28 w-full items-start gap-3 rounded-xl border border-gray-300 p-4 text-left transition hover:border-maroon-700/30 hover:bg-stone-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon-700 dark:border-gray-600 dark:hover:bg-white/5">
                            <span class="cg-surface-raised flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-gray-300 text-gray-600 dark:border-gray-600 dark:text-gray-300" aria-hidden="true">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 6h12M8 12h12M8 18h12M3.5 6h.01M3.5 12h.01M3.5 18h.01"/></svg>
                            </span>
                            <span><span class="block font-semibold text-gray-900 dark:text-gray-100">{{ __('Fill out the form myself') }}</span><span class="mt-1 block text-sm leading-5 text-gray-600 dark:text-gray-300">{{ __('Enter the details directly, add a photo, or pin your location.') }}</span></span>
                        </button>
                    </div>
                </section>

                <section x-show="reportMode === 'assistant'" @if ($initialReportMode !== 'assistant') x-cloak @endif x-transition:enter="cg-report-panel-transition" x-transition:enter-start="cg-report-panel-enter-start" x-transition:enter-end="cg-report-panel-enter-end" class="cg-report-mode-panel" :class="panelLeaving ? 'is-leaving' : ''" @transitionend.self="if ($event.propertyName === 'opacity') finishPanelExit()" aria-label="{{ __('AI report assistant') }}">
                    <button type="button" @click="leavePanel()" class="mx-3 mt-3 mb-0 inline-flex min-h-11 items-center gap-2 text-sm font-medium text-maroon-700 hover:underline dark:text-[#c27872] sm:mx-0 sm:mt-0">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6M9 12h12"/></svg>
                        {{ __('Choose another way to report') }}
                    </button>
                    @include('chatbot.inline')
                </section>

                <section x-show="reportMode === 'form'" @if ($initialReportMode !== 'form') x-cloak @endif x-transition:enter="cg-report-panel-transition" x-transition:enter-start="cg-report-panel-enter-start" x-transition:enter-end="cg-report-panel-enter-end" class="cg-report-mode-panel px-3 pb-3 sm:px-0 sm:pb-0" :class="panelLeaving ? 'is-leaving' : ''" @transitionend.self="if ($event.propertyName === 'opacity') finishPanelExit()" aria-label="{{ __('Incident report form') }}">
                    <button type="button" @click="leavePanel()" class="mb-3 inline-flex min-h-11 items-center gap-2 text-sm font-medium text-maroon-700 hover:underline dark:text-[#c27872]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6M9 12h12"/></svg>
                        {{ __('Choose another way to report') }}
                    </button>
                <form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" class="space-y-6"
                      x-data="{ cat: {{ Js::from((string) old('category_id', '')) }}, curfewCategoryId: {{ Js::from((string) ($categories->firstWhere('name', 'Curfew Violation')?->id ?? '')) }}, descs: {{ Js::from($categories->pluck('description', 'id')) }}, len: {{ strlen(old('description', '')) }}, preview: null, tooBig: false, suggested: false, suggestionError: false, timer: null,
                          pick(e) { const f = e.target.files[0]; this.tooBig = f ? f.size > 5242880 : false; if (this.tooBig) { e.target.value = ''; return; } if (!f) return; if (this.preview) URL.revokeObjectURL(this.preview); this.preview = URL.createObjectURL(f); e.target.removeAttribute('capture'); },
                          clearPhoto() { if (this.preview) URL.revokeObjectURL(this.preview); this.preview = null; this.tooBig = false; const i = document.getElementById('photo'); if (i) { i.value = ''; i.removeAttribute('capture'); } },
                          suggest(text) { if (this.cat || text.length < 20) return; clearTimeout(this.timer); this.suggestionError = false; this.timer = setTimeout(async () => { try { const r = await fetch('{{ route('reports.suggestCategory') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, body: JSON.stringify({ description: text }) }); if (!r.ok) throw new Error('Category suggestion request failed'); const d = await r.json(); if (d.category_id && !this.cat) { this.cat = String(d.category_id); this.suggested = true; } } catch (e) { this.suggestionError = true; } }, 1200); } }">
                    @csrf

                    <div>
                        <label for="description" class="cg-label">{{ __('What happened?') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                        <textarea id="description" name="description" rows="5" required maxlength="2000" x-on:input="len = $event.target.value.length; suggest($event.target.value)" class="cg-input" placeholder="{{ __('Say what happened, and when it happened.') }}">{{ old('description', '') }}</textarea>
                        <p class="mt-1 text-right text-sm text-gray-600 dark:text-gray-400"><span x-text="len"></span> / 2000</p>
                        @error('description') <p class="cg-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category_id" class="cg-label">{{ __('Category') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                        <select id="category_id" name="category_id" x-model="cat" x-on:change="suggested = false" required class="cg-input min-h-[44px]">
                            <option value="" disabled>{{ __('Choose a category') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400" x-show="cat && descs[cat]" x-text="descs[cat]"></p>
                        <p class="mt-1 text-sm text-amber-800 dark:text-amber-200" x-show="cat && cat === curfewCategoryId" x-cloak role="note">{{ __("For curfew reports, describe only what you observed and where. Do not include a minor's name or identifying details, or attach a photo that identifies them.") }}</p>
                        <p class="mt-1 text-sm font-medium text-maroon-700 dark:text-[#c27872]" x-show="suggested" x-cloak>{{ __('Suggested from your description. Change it if it is not right.') }}</p>
                        <p class="mt-1 text-sm text-amber-700 dark:text-amber-300" x-show="suggestionError" x-cloak role="status">{{ __('AI category suggestion is unavailable. Please choose a category yourself.') }}</p>
                        @error('category_id') <p class="cg-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="location_text" class="cg-label">{{ __('Location') }} <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="location_text" type="text" name="location_text" value="{{ old('location_text', '') }}" required placeholder="{{ __('Enter the purok, street, or a nearby landmark') }}" class="cg-input min-h-[44px] w-full">
                        @error('location_text') <p class="cg-error" role="alert">{{ $message }}</p> @enderror
                        <input type="hidden" name="latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" value="{{ old('longitude') }}">
                        <button type="button" id="use-location" class="mt-2 inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-60 transition">
                            <svg class="h-4 w-4 text-maroon-700 dark:text-[#c27872]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            <span id="use-location-label">{{ __('Use current location') }}</span>
                        </button>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Required. Helps staff find the spot.') }}</p>
                        <p id="location-status" class="mt-1 text-sm text-gray-600 dark:text-gray-400" aria-live="polite"></p>
                        @error('latitude') <p class="cg-error" role="alert">{{ $message }}</p> @enderror
                        @error('longitude') <p class="cg-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <span class="cg-label">{{ __('Photo (optional)') }}</span>
                        <div class="mt-1 flex flex-wrap gap-2">
                            <input id="photo" x-ref="reportPhoto" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-label="{{ __('Choose photo') }}" x-on:change="pick($event)" class="sr-only">
                            <button type="button" id="report-choose-photo" x-on:click="$refs.reportPhoto.removeAttribute('capture'); $refs.reportPhoto.click()" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon-700 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15V4m0 0L8 8m4-4 4 4M5 14v5h14v-5"/></svg>
                                {{ __('Choose photo') }}
                            </button>
                            <button type="button" id="report-take-photo" x-on:click="$refs.reportPhoto.setAttribute('capture', 'environment'); $refs.reportPhoto.click()" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-maroon-700 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z"/><circle cx="12" cy="13" r="3"/></svg>
                                {{ __('Take photo') }}
                            </button>
                        </div>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('Images only, up to 5 MB') }}</p>
                        <p class="cg-error" role="alert" x-show="tooBig" x-cloak>{{ __('That photo is larger than 5 MB. Please choose a smaller one.') }}</p>
                        <div x-show="preview" x-cloak class="relative mt-3 inline-block">
                            <img :src="preview" alt="{{ __('Photo preview') }}" class="max-h-48 rounded-lg border border-gray-200 dark:border-gray-700">
                            <x-image-remove-button x-on:click="clearPhoto()" placement="absolute -right-1 -top-1" />
                        </div>
                        @error('photo') <p class="cg-error" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('Only barangay staff can see your report. You will be notified when its status changes.') }}</p>
                    <div class="pt-2">
                        <button type="submit" id="submit-report-btn" class="cg-btn min-h-[48px] w-full sm:w-auto" data-loading-btn data-loading-text="{{ __('Submitting...') }}">
                            <span id="submit-report-label">{{ __('Submit Report') }}</span>
                            <svg id="submit-report-spinner" class="hidden animate-spin h-4 w-4 ml-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                        </button>
                        
                    </div>
                </form>
                </section>

            </div>
        </div>
    </div>

    <script nonce="{{ Vite::cspNonce() }}">
        const msg = {{ Js::from([
            'unsupported' => __('Location is not supported by this browser. Please type the location above.'),
            'insecure' => __('Location access needs a secure connection (HTTPS). Please type the location above.'),
            'asking' => __('Finding your location...'),
            'ok' => __('Location saved. Please still describe the place above so staff can find it.'),
            'denied' => __('Location permission was denied. Allow location access in your browser settings, then try again.'),
            'unavailable' => __('Your location is unavailable. Turn on location services and try again.'),
            'timeout' => __('Finding your location took too long. Move to an open area and try again.'),
            'failed' => __('We could not get your location. Please type it in the box above instead.'),
        ]) }};

        document.getElementById('use-location')?.addEventListener('click', (e) => {
            const btn = e.currentTarget;
            const status = document.getElementById('location-status');
            if (!navigator.geolocation) { status.textContent = msg.unsupported; return; }
            if (!window.isSecureContext) { status.textContent = msg.insecure; return; }
            btn.disabled = true;
            status.textContent = msg.asking;
            const latitude = document.querySelector('input[name="latitude"]');
            const longitude = document.querySelector('input[name="longitude"]');
            const finishWithError = (error) => {
                status.textContent = error?.code === error.PERMISSION_DENIED ? msg.denied
                    : error?.code === error.POSITION_UNAVAILABLE ? msg.unavailable
                    : error?.code === error.TIMEOUT ? msg.timeout
                    : msg.failed;
                btn.disabled = false;
            };
            const savePosition = (position) => {
                latitude.value = position.coords.latitude.toFixed(7);
                longitude.value = position.coords.longitude.toFixed(7);
                status.textContent = msg.ok;
                btn.disabled = false;
            };

            navigator.geolocation.getCurrentPosition(savePosition, (error) => {
                if (error.code === error.PERMISSION_DENIED) {
                    finishWithError(error);
                    return;
                }

                // Some phones cannot get a high-accuracy GPS fix indoors. Retry using
                // the network or cached location before asking the resident to type it.
                navigator.geolocation.getCurrentPosition(savePosition, finishWithError, {
                    enableHighAccuracy: false,
                    maximumAge: 120000,
                    timeout: 20000,
                });
            }, {
                enableHighAccuracy: true,
                maximumAge: 30000,
                timeout: 15000,
            });
        });
    </script>
</x-app-layout>
