<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $company = \App\Models\Company::first();
@endphp
<head>
    @php
        $gtm = \App\Support\PageSnippet::parts();
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    {{-- Modo de consentimiento: todo denegado hasta que el visitante decida. --}}
    <x-consent-default />

    {{-- Google Tag Manager (parametro P000022) --}}
    {!! $gtm['head'] !!}

    <title inertia>{{ config('app.name', 'Laravel') }}</title>
    @if($company && $company->isotipo)
        <link rel="icon" href="{{ asset('storage/' . $company->isotipo) }}">
    @else
        <link rel="icon" href="{{ asset('img/isotipo.png') }}">
    @endif
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap"
        rel="stylesheet" />

    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Tracking de tráfico (first-touch): UTM, fbclid, gclid, referrer --}}
    <script src="{{ asset('js/traffic-tracking.js') }}"></script>
    <!-- Scripts -->
    @routes
    @php
        $parts = explode('::', $page['component']);
    @endphp
    @if (count($parts) > 1)
        @vite(['resources/js/app.js', "Modules/{$parts[0]}/Resources/assets/js/Pages/{$parts[1]}.vue"])
    @else
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @endif
    @inertiaHead

    {{-- Enmascarado de Clarity: formularios, carrito, inscripcion y aula virtual. --}}
    <script src="{{ asset('js/clarity-mask.js') }}" defer></script>

    <style>
        .swal2-container {
            z-index: 99999999 !important;
        }
    </style>
</head>

<body>
    {{-- Google Tag Manager (noscript) --}}
    {!! $gtm['body'] !!}
    @inertia
    <script>
        window.assetUrl = @json(asset(''));
    </script>

    @guest
        {{-- Paginas publicas de Inertia (login, registro, precios): aviso y scripts.
             El panel interno no muestra el aviso: su consentimiento queda denegado. --}}
        <x-consent-scripts />
        <x-cookies-notice />
    @endguest

</body>

</html>
