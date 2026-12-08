@php
    $communeOptions = $communes->map(fn ($commune): array => [
        'id' => $commune->id,
        'quartiers' => $commune->quartiers->map(fn ($quartier): array => ['id' => $quartier->id, 'name' => $quartier->name])->values(),
    ])->values();
@endphp
<x-layouts.app :title="__('Ajouter une pharmacie — Utapata')">
    <div class="mx-auto max-w-2xl px-4 pt-5 pb-16">
        <a href="{{ route('home') }}" class="text-sm font-semibold text-lake-700 hover:underline">← {{ __('Toutes les pharmacies') }}</a>
        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-lake-900">{{ __('Ajouter une pharmacie') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ __('Seuls le nom, la ville et la commune sont obligatoires. La fiche est publiée tout de suite, puis vérifiée par notre équipe.') }}</p>

        <form method="POST" action="{{ route('businesses.store') }}" class="mt-6 flex flex-col gap-5" novalidate
              x-data="addBusinessForm(@js(['communes' => $communeOptions, 'communeId' => old('commune_id'), 'quartierId' => old('quartier_id'), 'lat' => old('latitude'), 'lng' => old('longitude')]))">
            @csrf
            {{-- Bouton par défaut pour la touche Entrée : ne doit jamais confirmer un doublon. --}}
            <button type="submit" class="hidden" tabindex="-1" aria-hidden="true"></button>
            <input type="hidden" name="category_id" value="{{ $category->id }}">
            <div class="hidden" aria-hidden="true">
                <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            @if ($duplicates->isNotEmpty())
                <section class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-4" role="alert">
                    <h2 class="font-bold text-amber-900">{{ __('Cette pharmacie existe peut-être déjà') }}</h2>
                    <p class="mt-1 text-sm text-amber-900">{{ __('Une fiche au nom proche se trouve tout près. Vérifiez avant de créer un doublon.') }}</p>
                    <ul class="mt-3 flex flex-col gap-2">
                        @foreach ($duplicates as $duplicate)
                            <li class="flex items-center justify-between gap-3 rounded-xl bg-white p-3">
                                <span>
                                    <span class="block font-semibold">{{ $duplicate->name }}</span>
                                    <span class="block text-sm text-muted">{{ collect([$duplicate->quartier?->name, $duplicate->commune->name])->filter()->implode(' · ') }}</span>
                                </span>
                                <a href="{{ $duplicate->publicUrl() }}" class="btn-ghost shrink-0">{{ __('C’est celle-ci') }}</a>
                            </li>
                        @endforeach
                    </ul>
                    <button type="submit" name="confirm_new" value="1" class="btn-ghost mt-3">{{ __('Non, c’est une autre pharmacie : créer quand même') }}</button>
                </section>
            @endif

            <label>
                <span class="field-label">{{ __('Nom de la pharmacie') }} <span class="text-red-700">*</span></span>
                <input type="text" name="name" value="{{ old('name') }}" class="field" required maxlength="120" placeholder="{{ __('Ex. : Pharmacie La Grâce') }}">
                @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label>
                    <span class="field-label">{{ __('Ville') }} <span class="text-red-700">*</span></span>
                    <input type="text" name="city" value="{{ old('city', 'Bukavu') }}" class="field" required maxlength="60">
                    @error('city') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </label>
                <label>
                    <span class="field-label">{{ __('Commune') }} <span class="text-red-700">*</span></span>
                    <select name="commune_id" class="field" required x-model="communeId">
                        <option value="">{{ __('Choisir…') }}</option>
                        @foreach ($communes as $commune)
                            <option value="{{ $commune->id }}" @selected((string) old('commune_id') === (string) $commune->id)>{{ $commune->name }}</option>
                        @endforeach
                    </select>
                    @error('commune_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </label>
                <label>
                    <span class="field-label">{{ __('Quartier') }}</span>
                    <select name="quartier_id" class="field" x-model="quartierId" x-bind:disabled="quartiers.length === 0">
                        <option value="">{{ __('Choisir…') }}</option>
                        <template x-for="quartier in quartiers" x-bind:key="quartier.id">
                            <option x-bind:value="quartier.id" x-text="quartier.name" x-bind:selected="String(quartier.id) === String(quartierId)"></option>
                        </template>
                    </select>
                    @error('quartier_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </label>
                <label>
                    <span class="field-label">{{ __('Avenue') }}</span>
                    <input type="text" name="avenue" value="{{ old('avenue') }}" class="field" maxlength="120">
                    @error('avenue') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </label>
            </div>

            <label>
                <span class="field-label">{{ __('Repère') }}</span>
                <input type="text" name="landmark" value="{{ old('landmark') }}" class="field" maxlength="160" placeholder="{{ __('Ex. : en face de la paroisse, à côté du marché…') }}">
                <span class="mt-1 block text-xs text-muted">{{ __('Très utile : le GPS est parfois imprécis à Bukavu.') }}</span>
                @error('landmark') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </label>

            <fieldset class="rounded-2xl border border-line bg-white p-4">
                <legend class="px-1 text-sm font-semibold">{{ __('Position') }}</legend>
                <p class="text-sm text-muted">{{ __('Sur place ? Appuyez sur le bouton. Sinon, touchez la carte pour placer le point.') }}</p>
                <button type="button" class="btn-primary mt-3" x-on:click="useMyPosition()" x-bind:disabled="locating">
                    <span x-text="locating ? strings.locating : @js(__('Prendre ma position'))">{{ __('Prendre ma position') }}</span>
                </button>
                <p x-cloak x-show="locationError" x-text="locationError" class="mt-2 text-sm text-amber-800"></p>
                <p x-cloak x-show="accuracy" class="mt-2 text-xs text-muted">{{ __('Précision') }} : ± <span x-text="accuracy"></span> m</p>
                <div x-ref="map" class="mt-3 h-64 overflow-hidden rounded-xl border border-line bg-lake-50">
                    <p class="p-4 text-sm text-muted" x-text="mapMessage"></p>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <label>
                        <span class="field-label text-xs">{{ __('Latitude') }}</span>
                        <input type="text" inputmode="decimal" name="latitude" x-model="lat" class="field text-sm" value="{{ old('latitude') }}">
                    </label>
                    <label>
                        <span class="field-label text-xs">{{ __('Longitude') }}</span>
                        <input type="text" inputmode="decimal" name="longitude" x-model="lng" class="field text-sm" value="{{ old('longitude') }}">
                    </label>
                </div>
                @error('latitude') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                @error('longitude') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <label>
                    <span class="field-label">{{ __('Téléphone') }}</span>
                    <input type="tel" name="phone" value="{{ old('phone') }}" class="field" placeholder="+243 …" autocomplete="off">
                    @error('phone') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </label>
                <label>
                    <span class="field-label">WhatsApp</span>
                    <input type="tel" name="whatsapp" value="{{ old('whatsapp') }}" class="field" placeholder="+243 …" autocomplete="off">
                    @error('whatsapp') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </label>
            </div>

            @error('website') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

            <button type="submit" class="btn-primary self-start px-6 py-3 text-base">{{ __('Publier la fiche') }}</button>
        </form>
    </div>
</x-layouts.app>
