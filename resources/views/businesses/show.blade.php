@php
    $address = collect([$business->avenue, $business->quartier?->name, $business->commune->name, $business->city])->filter()->implode(', ');
    $structuredData = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Pharmacy',
        'name' => $business->name,
        'url' => $business->publicUrl(),
        'telephone' => $business->telUrl() ? substr($business->telUrl(), 4) : null,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $business->avenue,
            'addressLocality' => $business->city,
            'addressRegion' => 'Sud-Kivu',
            'addressCountry' => 'CD',
        ],
        'geo' => $business->latitude !== null ? [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $business->latitude,
            'longitude' => (float) $business->longitude,
        ] : null,
    ]);
@endphp
<x-layouts.app
    :title="__(':name — pharmacie à :commune, Bukavu', ['name' => $business->name, 'commune' => $business->commune->name])"
    :description="__(':name, pharmacie à :address. Itinéraire, téléphone et WhatsApp sur Utapata.', ['name' => $business->name, 'address' => $address])">
    @push('head')
        <script type="application/ld+json">@json($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endpush

    <article class="mx-auto max-w-3xl px-4 pt-5 pb-16"
             x-data="businessPage(@js(['lat' => $business->latitude !== null ? (float) $business->latitude : null, 'lng' => $business->longitude !== null ? (float) $business->longitude : null, 'name' => $business->name, 'verified' => $business->status === \App\Enums\BusinessStatus::Verified]))">
        <a href="{{ route('home') }}" class="text-sm font-semibold text-lake-700 hover:underline">← {{ __('Toutes les pharmacies') }}</a>

        <header class="mt-3">
            <div class="flex flex-wrap items-center gap-2">
                @if ($business->status === \App\Enums\BusinessStatus::Verified)
                    <span class="badge-verified">✓ {{ __('Vérifiée') }}</span>
                @else
                    <span class="badge-unverified" title="{{ __('Ajoutée par la communauté, pas encore vérifiée par notre équipe.') }}">{{ __('Non vérifiée') }}</span>
                @endif
                <span x-cloak x-show="distance !== null" class="rounded-full bg-lake-50 px-2.5 py-0.5 text-sm font-bold text-lake-700" x-text="formatDistance(distance)"></span>
            </div>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-lake-900 sm:text-3xl">{{ $business->name }}</h1>
            <p class="mt-1 text-muted">{{ $address }}</p>
            @if ($business->landmark)
                <p class="mt-2 rounded-xl bg-white px-3 py-2 text-sm"><span class="font-semibold">{{ __('Repère') }} :</span> {{ $business->landmark }}</p>
            @endif
        </header>

        <div class="mt-5 flex flex-wrap gap-2">
            @if ($business->directionsUrl())
                <a href="{{ $business->directionsUrl() }}" target="_blank" rel="noopener" class="btn-primary px-5 py-2.5" data-track="directions" data-business="{{ $business->id }}" data-source="page">{{ __('Itinéraire') }}</a>
            @endif
            @if ($business->telUrl())
                <a href="{{ $business->telUrl() }}" class="btn-ghost px-5 py-2.5" data-track="call" data-business="{{ $business->id }}" data-source="page">{{ __('Appeler') }}</a>
            @endif
            @if ($business->whatsappUrl())
                <a href="{{ $business->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-ghost px-5 py-2.5" data-track="whatsapp" data-business="{{ $business->id }}" data-source="page">WhatsApp</a>
            @endif
            <button type="button" class="btn-ghost px-5 py-2.5" x-on:click="share()" x-text="shared ? @js(__('Lien copié')) : @js(__('Partager'))">{{ __('Partager') }}</button>
        </div>
        @if ($business->geoUri())
            <p class="mt-2 text-sm"><a href="{{ $business->geoUri() }}" class="text-lake-700 underline" data-track="directions" data-business="{{ $business->id }}" data-source="page">{{ __('Ouvrir dans une autre appli de cartes') }}</a></p>
        @endif

        @if ($business->latitude !== null)
            <div x-ref="map" class="mt-5 h-64 overflow-hidden rounded-2xl border border-line bg-lake-50 sm:h-80">
                <p class="p-4 text-sm text-muted" x-text="mapMessage"></p>
            </div>
        @else
            <p class="mt-5 rounded-2xl border border-dashed border-line bg-white p-4 text-sm text-muted">{{ __('La position GPS de cette pharmacie n’est pas encore connue.') }}</p>
        @endif

        <dl class="mt-6 grid gap-4 rounded-2xl border border-line bg-white p-4 sm:grid-cols-2">
            @if ($business->phone)
                <div><dt class="text-xs font-semibold text-muted uppercase">{{ __('Téléphone') }}</dt><dd class="mt-0.5">{{ $business->phone }}</dd></div>
            @endif
            @if ($business->whatsapp)
                <div><dt class="text-xs font-semibold text-muted uppercase">WhatsApp</dt><dd class="mt-0.5">{{ $business->whatsapp }}</dd></div>
            @endif
            @if (! empty($business->opening_hours))
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-muted uppercase">{{ __('Horaires') }}</dt>
                    <dd class="mt-1">
                        <ul class="text-sm">
                            @foreach ($business->opening_hours as $day => $hours)
                                <li><span class="font-semibold">{{ $day }}</span> : {{ $hours }}</li>
                            @endforeach
                        </ul>
                    </dd>
                </div>
            @endif
            @if ($business->description)
                <div class="sm:col-span-2"><dt class="text-xs font-semibold text-muted uppercase">{{ __('Description') }}</dt><dd class="mt-0.5 text-sm">{{ $business->description }}</dd></div>
            @endif
            <div class="sm:col-span-2 text-xs text-muted">{{ __('Mise à jour le :date', ['date' => $business->updated_at->locale(app()->getLocale())->isoFormat('LL')]) }}</div>
        </dl>

        <details class="group mt-6 rounded-2xl border border-line bg-white p-4" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer list-none font-semibold text-ink">
                ⚑ {{ __('Signaler un problème') }}
                <span class="block text-sm font-normal text-muted">{{ __('Fermée, mauvais emplacement, informations fausses…') }}</span>
            </summary>
            <form method="POST" action="{{ route('businesses.report', ['business' => $business]) }}" class="mt-4 flex flex-col gap-3">
                @csrf
                <fieldset>
                    <legend class="field-label">{{ __('Motif') }}</legend>
                    <div class="flex flex-col gap-1.5">
                        @foreach ($reportReasons as $reason)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="radio" name="reason" value="{{ $reason->value }}" class="accent-lake-600" @checked(old('reason') === $reason->value) required>
                                {{ __($reason->label()) }}
                            </label>
                        @endforeach
                    </div>
                    @error('reason') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </fieldset>
                <label>
                    <span class="field-label">{{ __('Commentaire (facultatif)') }}</span>
                    <textarea name="comment" rows="2" maxlength="500" class="field">{{ old('comment') }}</textarea>
                    @error('comment') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </label>
                <button type="submit" class="btn-primary self-start">{{ __('Envoyer le signalement') }}</button>
            </form>
        </details>
    </article>
</x-layouts.app>
