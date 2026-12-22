@php
    $currentRoute = request()->route();
    $alternateUrls = collect(\App\Http\Middleware\SetLocale::SUPPORTED)->mapWithKeys(fn (string $label, string $code): array => [
        $code => $currentRoute?->getName() && request()->isMethod('GET')
            ? route($currentRoute->getName(), [...$currentRoute->parameters(), 'locale' => $code])
            : url($code),
    ]);
    $supportWhatsappUrl = \App\Models\Setting::supportWhatsappUrl(__('Bonjour Utapata, voici mon avis ou ma plainte :').' ');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f6f7e">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ route('manifest') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Utapata">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title>{{ $title ?? 'Utapata' }}</title>
    <meta name="description" content="{{ $description ?? __('Trouvez une pharmacie près de vous à Bukavu : distance, itinéraire, téléphone et WhatsApp.') }}">
    <link rel="canonical" href="{{ $alternateUrls[app()->getLocale()] }}">
    @foreach ($alternateUrls as $code => $url)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
    @endforeach
    <script>
        window.utapata = @js([
            'locale' => app()->getLocale(),
            'strings' => [
                'locating' => __('Localisation…'),
                'locationDenied' => __('Position refusée. Activez la localisation pour trier par distance.'),
                'locationUnavailable' => __('Position introuvable. Réessayez dehors ou près d’une fenêtre.'),
                'youAreHere' => __('Vous êtes ici'),
                'directions' => __('Itinéraire'),
                'details' => __('Voir la fiche'),
                'call' => __('Appeler'),
                'verified' => __('Vérifiée'),
                'unverified' => __('Non vérifiée'),
                'mapLoading' => __('Chargement de la carte…'),
                'mapOffline' => __('La carte demande une connexion internet.'),
            ],
        ])
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh font-sans">
    <header class="sticky top-0 z-[1000] border-b border-line bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2.5">
            <a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="Utapata — {{ __('accueil') }}">
                {{-- Logo Utapata : repère de carte avec un « u » (docs/brand/CHARTE.md). --}}
                <svg class="size-9 text-lake-600" viewBox="0 0 64 64" aria-hidden="true">
                    <path fill="currentColor" d="M32 4C19.8 4 10 13.6 10 25.6 10 41 32 60 32 60s22-19 22-34.4C54 13.6 44.2 4 32 4Z"/>
                    <path fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" d="M23 16v10a9 9 0 0 0 18 0V16"/>
                </svg>
                <span class="leading-none">
                    <span class="block text-lg font-extrabold tracking-tight text-lake-800">utapata</span>
                    <span class="block text-[11px] text-muted">{{ __('Pharmacies de Bukavu') }}</span>
                </span>
            </a>

            <nav class="flex items-center gap-1 text-sm" aria-label="{{ __('Langue') }}">
                @foreach (\App\Http\Middleware\SetLocale::SUPPORTED as $code => $label)
                    <a href="{{ $alternateUrls[$code] }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ $label }}"
                       @class([
                           'rounded-full px-2.5 py-1 font-semibold uppercase',
                           'bg-lake-600 text-white' => app()->getLocale() === $code,
                           'text-muted hover:text-lake-700' => app()->getLocale() !== $code,
                       ])
                       @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $code }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    {{-- Bandeaux PWA : hors ligne, installation (Android/Chrome), tutoriel iPhone. --}}
    <div x-data="appShell(@js(now()->toIso8601String()))" class="mx-auto max-w-6xl px-4">
        <p x-cloak x-show="!online" role="status"
           class="mt-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
            {{ __('Hors ligne : vous voyez la dernière version enregistrée sur votre téléphone') }}<span x-show="savedAtLabel"> (<span x-text="savedAtLabel"></span>)</span>.
        </p>

        <div x-cloak x-show="canInstall" class="mt-3 flex items-center gap-3 rounded-xl border border-lake-200 bg-white px-4 py-3">
            <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="size-9 shrink-0">
            <p class="grow text-sm">{{ __('Installez Utapata sur votre téléphone : accès rapide, même sans internet.') }}</p>
            <button type="button" class="btn-primary shrink-0" x-on:click="install()">{{ __('Installer') }}</button>
            <button type="button" class="shrink-0 p-1 text-xl leading-none text-muted" x-on:click="dismiss()" aria-label="{{ __('Fermer') }}">×</button>
        </div>

        <div x-cloak x-show="showIosHint" class="mt-3 flex items-start gap-3 rounded-xl border border-lake-200 bg-white px-4 py-3">
            <img src="{{ asset('images/logo-mark.svg') }}" alt="" class="size-9 shrink-0">
            <p class="grow text-sm">
                <span class="font-semibold">{{ __('Installer sur iPhone') }} :</span>
                {{ __('touchez') }}
                <svg class="inline size-5 align-text-bottom text-lake-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-label="{{ __('Partager') }}"><path d="M12 3v12M8 7l4-4 4 4"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg>
                {{ __('Partager, puis « Sur l’écran d’accueil ».') }}
            </p>
            <button type="button" class="shrink-0 p-1 text-xl leading-none text-muted" x-on:click="dismiss()" aria-label="{{ __('Fermer') }}">×</button>
        </div>
    </div>

    @if (session('status'))
        <div class="mx-auto mt-3 max-w-6xl px-4" role="status">
            <p class="rounded-xl border border-lake-200 bg-lake-50 px-4 py-3 text-sm font-medium text-lake-800">{{ session('status') }}</p>
        </div>
    @endif

    <main>
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-6xl px-4 pt-8 pb-20 text-xs text-muted">
        @if ($supportWhatsappUrl)
            <p class="mb-2 pr-36 text-sm">{{ __('Un avis, une plainte ?') }} <a class="font-semibold text-lake-700 underline" href="{{ $supportWhatsappUrl }}" target="_blank" rel="noopener">{{ __('Écrivez-nous sur WhatsApp') }}</a></p>
        @endif
        <p>© {{ date('Y') }} Utapata · {{ __('Carte') }} © <a class="underline" href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap</a></p>
    </footer>

    {{-- Assistance (avis et plaintes), toujours visible : sur l'accueil, le bouton se place au-dessus de « Ajouter une pharmacie ». --}}
    @if ($supportWhatsappUrl)
        <a href="{{ $supportWhatsappUrl }}" target="_blank" rel="noopener"
           aria-label="{{ __('Assistance WhatsApp : donner un avis ou une plainte') }}" title="{{ __('Assistance WhatsApp : donner un avis ou une plainte') }}"
           @class([
               'fixed right-4 z-[1000] inline-flex h-12 items-center gap-2 rounded-full bg-[#25d366] pr-4 pl-2.5 text-sm font-bold text-ink shadow-lg transition hover:bg-[#1ebe5a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-lake-600',
               'bottom-[calc(4.75rem+env(safe-area-inset-bottom))]' => request()->routeIs('home'),
               'bottom-[calc(1rem+env(safe-area-inset-bottom))]' => ! request()->routeIs('home'),
           ])>
            <svg class="size-7 text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
            {{ __('Assistance') }}
        </a>
    @endif
</body>
</html>
