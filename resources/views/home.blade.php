<x-layouts.app :title="__('Pharmacies à Bukavu — Utapata')">
    <script type="application/json" id="directory-data">@json($directoryItems)</script>

    <div x-data="directory" class="mx-auto max-w-6xl px-4 pb-24">
        <section class="pt-6 pb-4">
            <h1 class="max-w-xl text-2xl font-extrabold tracking-tight text-lake-900 sm:text-3xl">
                {{ __('Trouvez une pharmacie près de vous à Bukavu') }}
            </h1>

            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                <label class="relative grow">
                    <span class="sr-only">{{ __('Rechercher') }}</span>
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.45 4.39l3.08 3.08a.75.75 0 1 1-1.06 1.06l-3.08-3.08A7 7 0 0 1 2 9Z" clip-rule="evenodd"/></svg>
                    <input type="search" x-model.debounce.150ms="query" class="field pl-11"
                           placeholder="{{ __('Nom, quartier, avenue, repère…') }}" autocomplete="off">
                </label>
                <button type="button" class="btn-primary py-2.5" x-on:click="locate()" x-bind:disabled="locating">
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="m9.69 18.93.01.01a.75.75 0 0 0 .6 0l.01-.01.02-.01.07-.04a16 16 0 0 0 1.14-.78 18.4 18.4 0 0 0 2.74-2.6C15.92 13.6 17.5 11.06 17.5 8a7.5 7.5 0 0 0-15 0c0 3.06 1.58 5.6 3.22 7.5a18.4 18.4 0 0 0 3.88 3.38l.07.04.02.01ZM10 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" clip-rule="evenodd"/></svg>
                    <span x-text="locating ? strings.locating : @js(__('Me localiser'))">{{ __('Me localiser') }}</span>
                </button>
            </div>
            <p x-cloak x-show="locationError" x-text="locationError" class="mt-2 text-sm text-amber-800"></p>

            <div class="mt-3 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="{{ __('Commune') }}">
                <button type="button" x-on:click="commune = ''" x-bind:aria-pressed="commune === ''"
                        class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-semibold"
                        x-bind:class="commune === '' ? 'border-lake-600 bg-lake-600 text-white' : 'border-line bg-white text-ink'">{{ __('Toutes') }}</button>
                @foreach ($communes as $commune)
                    <button type="button" x-on:click="commune = @js($commune->slug)" x-bind:aria-pressed="commune === @js($commune->slug)"
                            class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-semibold"
                            x-bind:class="commune === @js($commune->slug) ? 'border-lake-600 bg-lake-600 text-white' : 'border-line bg-white text-ink'">{{ $commune->name }}</button>
                @endforeach
            </div>
        </section>

        {{-- Onglets Liste / Carte, sur téléphone seulement --}}
        <div class="mb-3 grid grid-cols-2 rounded-full border border-line bg-white p-1 text-sm font-semibold lg:hidden" role="tablist">
            <button type="button" role="tab" x-on:click="showList()" x-bind:aria-selected="view === 'list'"
                    class="rounded-full py-2" x-bind:class="view === 'list' ? 'bg-lake-600 text-white' : 'text-muted'">{{ __('Liste') }}</button>
            <button type="button" role="tab" x-on:click="showMap()" x-bind:aria-selected="view === 'map'"
                    class="rounded-full py-2" x-bind:class="view === 'map' ? 'bg-lake-600 text-white' : 'text-muted'">{{ __('Carte') }}</button>
        </div>

        <div class="lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] lg:gap-6">
            <section x-bind:class="view === 'list' ? 'block' : 'hidden lg:block'" aria-live="polite">
                <p class="mb-2 text-sm text-muted">
                    <span x-text="results.length">{{ $businesses->count() }}</span>
                    <span x-text="results.length > 1 ? @js(__('pharmacies')) : @js(__('pharmacie'))">{{ __('pharmacies') }}</span>
                    <span x-cloak x-show="position">· {{ __('triées par distance') }}</span>
                </p>

                <ul class="flex flex-col gap-3">
                    <template x-for="item in visibleResults" x-bind:key="item.id">
                        <li x-bind:id="'pharmacie-' + item.id" class="rounded-2xl border bg-white p-4 shadow-xs transition-colors"
                            x-bind:class="activeId === item.id ? 'border-lake-500 ring-2 ring-lake-100' : 'border-line'"
                            x-on:mouseenter="previewOnMap(item)" x-on:mouseleave="cancelPreview()" x-on:focusin="previewOnMap(item)">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a x-bind:href="item.url" class="text-base font-bold text-ink hover:text-lake-700" x-text="item.name"></a>
                                    <p class="mt-0.5 text-sm text-muted">
                                        <span x-text="item.commune"></span><span x-show="item.quartier"> · <span x-text="item.quartier"></span></span><span x-show="item.avenue"> · <span x-text="item.avenue"></span></span>
                                    </p>
                                    <p x-show="item.landmark" class="mt-0.5 text-sm text-ink/80" x-text="item.landmark"></p>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1.5">
                                    <span x-show="item.distance !== null" class="rounded-full bg-lake-50 px-2.5 py-1 text-sm font-bold text-lake-700" x-text="formatDistance(item.distance)"></span>
                                    <span x-show="item.verified" class="badge-verified">✓ {{ __('Vérifiée') }}</span>
                                    <span x-show="!item.verified" class="badge-unverified">{{ __('Non vérifiée') }}</span>
                                </div>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a x-show="item.directions" x-bind:href="item.directions" target="_blank" rel="noopener" class="btn-primary" data-track="directions" x-bind:data-business="item.id" data-source="list">{{ __('Itinéraire') }}</a>
                                <a x-show="item.tel" x-bind:href="item.tel" class="btn-ghost" data-track="call" x-bind:data-business="item.id" data-source="list">{{ __('Appeler') }}</a>
                                <a x-show="item.whatsapp" x-bind:href="item.whatsapp" target="_blank" rel="noopener" class="btn-ghost" data-track="whatsapp" x-bind:data-business="item.id" data-source="list">WhatsApp</a>
                                <a x-bind:href="item.url" class="btn-ghost" data-busy>{{ __('Détails') }}</a>
                                <button type="button" x-show="item.lat !== null" x-on:click="openOnMap(item)" class="btn-ghost lg:hidden">{{ __('Voir sur la carte') }}</button>
                            </div>
                        </li>
                    </template>
                </ul>

                {{-- Bas de la liste : la tranche suivante s'affiche automatiquement en approchant (bouton en secours). --}}
                <div x-ref="listEnd" class="mt-3 text-center" x-cloak x-show="remainingCount > 0">
                    <button type="button" class="btn-ghost" x-on:click="showMore()">
                        <span>{{ __('Afficher plus') }} (<span x-text="remainingCount"></span>)</span>
                    </button>
                </div>

                <div x-cloak x-show="results.length === 0" class="rounded-2xl border border-dashed border-line bg-white p-6 text-center">
                    <p class="font-semibold">{{ __('Aucune pharmacie trouvée.') }}</p>
                    <p class="mt-1 text-sm text-muted">{{ __('Vous en connaissez une ? Ajoutez-la en une minute.') }}</p>
                    <a href="{{ route('businesses.create') }}" class="btn-primary mt-4" data-busy>{{ __('Ajouter une pharmacie') }}</a>
                </div>

                <noscript>
                    <ul class="flex flex-col gap-2">
                        @foreach ($businesses as $business)
                            <li><a class="font-semibold underline" href="{{ $business->publicUrl() }}">{{ $business->name }}</a> — {{ $business->commune->name }}</li>
                        @endforeach
                    </ul>
                </noscript>
            </section>

            <section x-bind:class="view === 'map' ? 'block' : 'hidden lg:block'">
                <div class="sticky top-20">
                    <div x-ref="map" class="h-[70dvh] overflow-hidden rounded-2xl border border-line bg-lake-50 lg:h-[calc(100dvh-7rem)]">
                        <p class="p-4 text-sm text-muted" x-text="mapMessage"></p>
                    </div>
                </div>
            </section>
        </div>

        <a href="{{ route('businesses.create') }}" data-busy
           class="btn-primary fixed right-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-[1000] px-5 py-3 shadow-lg">
            <span aria-hidden="true" class="text-lg leading-none">+</span> {{ __('Ajouter une pharmacie') }}
        </a>
    </div>
</x-layouts.app>
