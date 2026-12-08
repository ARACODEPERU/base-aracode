<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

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
    <link rel="icon" href="{{ asset('img/isotipo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
    <link rel="stylesheet" href="{{ asset('themes/personalLanding/assets/font/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/personalLanding/assets/css/aos.min.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/personalLanding/assets/css/owl.carousel.min.css') }}">
    <link rel="stylesheet" href="{{ asset('themes/personalLanding/assets/css/jquery.fancybox.min.css') }}">

    <!-- main style -->
    <link rel="stylesheet" href="{{ asset('themes/personalLanding/assets/css/style.css') }}">
</head>

<body class="overflow-x-hidden">
    {{-- Google Tag Manager (noscript) --}}
    {!! $gtm['body'] !!}
    @inertia

    {{-- Enmascarado de Clarity: formularios, carrito, inscripcion y aula virtual. --}}
    <script src="{{ asset('js/clarity-mask.js') }}" defer></script>

    {{-- Scripts de seguimiento bloqueados hasta el consentimiento (P000034-P000037). --}}
    <x-consent-scripts />

    {{-- Aviso de cookies y panel de preferencias. --}}
    <x-cookies-notice />
    <script>
        window.assetUrl = @json(asset(''));
    </script>

</body>

</html>
