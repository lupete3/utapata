@php
    $currentRoute = request()->route();
    $alternateUrls = collect(\App\Http\Middleware\SetLocale::SUPPORTED)->mapWithKeys(fn (string $label, string $code): array => [
        $code => $currentRoute?->getName() && request()->isMethod('GET')
            ? route($currentRoute->getName(), [...$currentRoute->parameters(), 'locale' => $code])
            : url($code),
    ]);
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

    @if (session('status'))
        <div class="mx-auto mt-3 max-w-6xl px-4" role="status">
            <p class="rounded-xl border border-lake-200 bg-lake-50 px-4 py-3 text-sm font-medium text-lake-800">{{ session('status') }}</p>
        </div>
    @endif

    <main>
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-6xl px-4 py-8 text-xs text-muted">
        <p>© {{ date('Y') }} Utapata · {{ __('Carte') }} © <a class="underline" href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap</a></p>
    </footer>
</body>
</html>
