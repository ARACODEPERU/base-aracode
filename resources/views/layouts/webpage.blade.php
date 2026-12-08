<!DOCTYPE html>
<html lang="es">

<head>
    @php
        $gtm = \App\Support\PageSnippet::parts();
    @endphp
    <!-- Meta tags  -->
    <meta name="facebook-domain-verification" content="3qhwpfunszdc5ag3cwum3r70v123vo" />

    {{-- Modo de consentimiento: todo denegado hasta que el visitante decida. --}}
    <x-consent-default />

    {{-- Google Tag Manager (parametro P000022) --}}
    {!! $gtm['head'] !!}


    {{-- Los pixeles viven en los parametros P000034-P000036 y se cargan tras el consentimiento. --}}
    @vite(['resources/js/webpage.js'])

    <!-- Helper de conversiones: Meta Pixel + GA4/GTM -->
    <script>
        /**
         * cpaTrack(metaEvent, params, gaEvent)
         *  - metaEvent: evento estándar de Meta ('Lead', 'CompleteRegistration', ...)
         *  - params:    parámetros opcionales (content_name, content_category, value, currency)
         *  - gaEvent:   nombre del evento para dataLayer/GA4 (por defecto, el de Meta en minúsculas)
         *
         * Se invoca ÚNICAMENTE cuando el servidor confirmó el envío del formulario,
         * nunca al hacer clic, para no contar leads que fallaron la validación.
         */
        window.cpaTrack = function(metaEvent, params, gaEvent) {
            params = params || {};

            if (typeof window.fbq === 'function') {
                window.fbq('track', metaEvent, params);
            }

            if (Array.isArray(window.dataLayer)) {
                window.dataLayer.push(Object.assign({
                    event: gaEvent || String(metaEvent).toLowerCase(),
                    meta_event: metaEvent
                }, params));
            }
        };
    </script>

    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">


    <title>CPA Academy @yield('title')</title>
    <link rel="icon" type="image/png" href="{{ asset('themes/webpage/images/Logo_isotipo.png') }}" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@10"></script>

    <!-- latest jquery-->
    <script src="{{ asset('themes/webpage/assets/js/jquery.min.js') }}"></script>

    <!-- Font Awesome 4 (ANTES de app.css) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

    <link rel="stylesheet" href="{{ asset('themes/webpage/css/app.css') }}" />

    <!-- Override FA6: forzar FA4 para .fa (DESPUES de app.css) -->
    <style>
        .fa,
        .fa-classic,
        .fa-serif {
            font-family: FontAwesome !important;
            font-weight: normal !important;
        }
    </style>


    <!-- Javascript Assets -->
    <!-- Carrito JS -->
    <script src="{{ asset('themes/webpage/js/app.js') }}" defer></script>


    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap"
        rel="stylesheet" />

    <!-- Themify icon-->
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/themify.css') }}">
    <!-- Flag icon-->
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/flag-icon.css') }}">
    <!-- Feather icon-->
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/feather-icon.css') }}">

    <!-- Plugins css start-->
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/slick.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/slick-theme.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/scrollbar.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/animate.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/datatables.css') }}">
    <link rel="stylesheet" type="text/css"
        href="{{ asset('themes/webpage/assets/css/vendors/datatable/select.dataTables.min.css') }}">

    <!-- Plugins css Ends-->

    <!-- Bootstrap css-->
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/vendors/bootstrap.css') }}">
    <!-- App css-->
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/style.css') }}">
    <link id="color" rel="stylesheet" href="{{ asset('themes/webpage/assets/css/color-1.css') }}" media="screen">
    <!-- Responsive css-->
    <link rel="stylesheet" type="text/css" href="{{ asset('themes/webpage/assets/css/responsive.css') }}">

    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />


    <script>
        /**
         * PREVENCIÓN DE PARPADEO Y SINCRONIZACIÓN DE MODO OSCURO
         */
        (function() {
            const isDark = localStorage.getItem("cion_mode") === "dark-only"
                || localStorage.getItem("_x_darkMode_on") === "true";
            document.documentElement.classList.toggle("dark", isDark);
            document.body.classList.toggle("dark-only", isDark);
            if (isDark) {
                localStorage.setItem("cion_mode", "dark-only");
                localStorage.setItem("_x_darkMode_on", "true");
            } else {
                localStorage.setItem("cion_mode", "light");
                localStorage.setItem("_x_darkMode_on", "false");
            }
        })();
    </script>
    @yield('etiquetasmeta')
    @yield('styles')

    {{-- El cliente no quiere el preloader de las paginas publicas. --}}
    <style>
        .loader-wrapper {
            display: none !important;
        }
    </style>

    {{-- Tracking de tráfico (first-touch): UTM, fbclid, gclid, referrer --}}
    <script src="{{ asset('js/traffic-tracking.js') }}"></script>
</head>

<body>

    {{-- Google Tag Manager (noscript) --}}
    {!! $gtm['body'] !!}

    @yield('content')
    <x-whatsapp />

    <div id="x-teleport-target"></div>

    <!-- Bootstrap js-->
    <script src="{{ asset('themes/webpage/assets/js/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <!-- feather icon js-->
    <script src="{{ asset('themes/webpage/assets/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('themes/webpage/assets/js/icons/feather-icon/feather-icon.js') }}"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <!-- scrollbar js-->
    <script src="{{ asset('themes/webpage/assets/js/scrollbar/simplebar.js') }}"></script>
    <script src="{{ asset('themes/webpage/assets/js/scrollbar/custom.js') }}"></script>
    <!-- Sidebar jquery-->
    <script src="{{ asset('themes/webpage/assets/js/config.js') }}"></script>
    <!-- Plugins JS start-->
    <script src="{{ asset('themes/webpage/assets/js/sidebar-menu.js') }}"></script>
    {{-- Requerido por custom-card.js --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.11/clipboard.min.js"></script>
    <script src="{{ asset('themes/webpage/assets/js/slick/slick.min.js') }}"></script>
    <script src="{{ asset('themes/webpage/assets/js/slick/slick.js') }}"></script>
    <script src="{{ asset('themes/webpage/assets/js/header-slick.js') }}"></script>

    <script src="{{ asset('themes/webpage/assets/js/custom-card/custom-card.js') }}"></script>
    <script src="{{ asset('themes/webpage/assets/js/notify/bootstrap-notify.min.js') }}"></script>

    {{-- Carga condicional recomendada para scripts de Datatables y Typeahead --}}
    @if (!Route::is(['course_url_slug', 'landing_preview']))
        <script src="{{ asset('themes/webpage/assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('themes/webpage/assets/js/animation/wow/wow.min.js') }}"></script>
    @endif

    <!-- Plugins JS Ends-->
    <!-- Theme js-->
    <script src="{{ asset('themes/webpage/assets/js/script.js') }}"></script>

    @stack('content_after')
    @yield('javascripts')

    <script src="{{ asset('themes/webpage/assets/js/modalpage/validation-modal.js') }}"></script>
    <script src="{{ asset('themes/globalcpa/carrito.js') }}" defer></script>
    @stack('modals')

    {{-- Enmascarado de Clarity: formularios, carrito, inscripcion y aula virtual. --}}
    <script src="{{ asset('js/clarity-mask.js') }}" defer></script>

    {{-- Scripts de seguimiento bloqueados hasta el consentimiento (P000034-P000037). --}}
    <x-consent-scripts />

    {{-- Aviso de cookies y panel de preferencias. --}}
    <x-cookies-notice />

</body>


</html>
