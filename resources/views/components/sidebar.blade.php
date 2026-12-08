@php
    $isHome = request()->routeIs('index_main', 'index_main_home');
    $isFormacion = request()->routeIs('web_courses', 'web_search_courses', 'web_course_description', 'course_url_slug')
        || request()->is('cursos', 'cursos/*', 'curso/*', 'buscar-cursos');
    $isSuscripciones = request()->routeIs('web_subscriptions') || request()->is('planes-de-suscripcion');
    $isBlog = request()->routeIs('blog_principal', 'blog_article_by_url', 'blog_stories_article_by_url', 'blog_stories_policies')
        || request()->is('blog', 'blog/*', 'article/*', 'stories/*');
    $isPublicacion = request()->routeIs('web_book_amauta') || request()->is('el-amauta-de-las-niif');
@endphp
<div>
    <div class="sidebar-wrapper" data-layout="stroke-svg">
        <div>
            <div class="logo-wrapper">
                <a href="{{ route('index_main') }}">
                    <img class="img-fluid"
                        src="{{ asset('themes/webpage/images/Logo_isotipo_negativo.png') }}" alt="">
                </a>
                <div class="back-btn"><i class="fa fa-angle-left"> </i></div>
            </div>
            <nav class="sidebar-main">
                <div id="sidebar-menu">
                    <ul class="sidebar-links" id="simple-bar">
                        <li class="back-btn">
                            <a href=""></a>
                            <div class="mobile-back text-end"><span>Back</span><i class="fa fa-angle-right ps-2"
                                    aria-hidden="true"></i></div>
                        </li>
                        <li class="sidebar-main-title">
                            <div></div>
                        </li>
                        <li class="sidebar-list {{ $isHome ? 'is-active' : '' }}" style="padding: 15px 0px;">
                            <a class="sidebar-link sidebar-title" href="{{ route('index_main') }}" @if ($isHome) aria-current="page" @endif>
                                <span class="sb-item">
                                    <span class="sb-icon-box"><i class="fa fa-home" aria-hidden="true" style="font-size: 20px;" ></i></span>
                                    Home
                                </span>
                            </a>
                        </li>
                        <li class="sidebar-list {{ $isFormacion ? 'is-active' : '' }}" style="padding: 15px 0px;">
                            <a class="sidebar-link sidebar-title" href="javascript:void(0)">
                                <span class="sb-item">
                                    <span class="sb-icon-box"><i class="fa fa-graduation-cap" aria-hidden="true" style="font-size: 20px;" ></i></span>
                                    Formación
                                </span>
                            </a>
                            <ul class="sidebar-submenu custom-scrollbar">
                                <li class="sidebar-head">Formación</li>
                                @foreach ($types as $type)
                                    <li class="main-submenu">
                                        <a class="d-flex sidebar-menu" href="javascript:void(0)">
                                            <svg class="stroke-icon">
                                                <use
                                                    href="{{ asset('themes/webpage/assets/svg/icon-sprite.svg#stroke-others') }}">
                                                </use>
                                            </svg>
                                            <svg class="fill-icon">
                                                <use
                                                    href="{{ asset('themes/webpage/assets/svg/icon-sprite.svg#stroke-others') }}">
                                                </use>
                                            </svg>{{ $type == 'Programas de Especialización' ? 'Especialización' : $type }}
                                            <svg class="arrow">
                                                <use
                                                    href="{{ asset('themes/webpage/assets/svg/icon-sprite.svg#Arrow-right') }}">
                                                </use>
                                            </svg>
                                        </a>
                                        <ul class="submenu-wrapper">
                                            @php
                                                $x = 0;
                                            @endphp
                                            @foreach ($courses as $course)
                                                @if (strtolower($course->additional) == strtolower($type) && $x < $p)
                                                    <li>
                                                        @php
                                                            $landing = $course->course?->landing;
                                                            $hasPublishedLanding = filled($landing?->url_slug) && ($landing?->is_published ?? false);
                                                        @endphp
                                                        <a class="truncated-link"
                                                            href="{{ $hasPublishedLanding ? route('course_url_slug', $landing->url_slug) : route('web_course_description', $course->id) }}"
                                                            title="{{ $course->name }}">{{ $course->name }}</a>
                                                    </li>
                                                    @php
                                                        $x++;
                                                    @endphp
                                                @endif
                                            @endforeach
                                            <li>
                                                <div class="btn-showcase" style="text-align: center;">
                                                    <a href="{{ route('web_courses') }}">
                                                        <button class="btn btn-pill btn-primary btn-air-primary btn-sm"
                                                            type="button"
                                                            data-bs-original-title="btn btn-pill btn-primary btn-air-primary btn-sm">
                                                            <i class="fa fa-graduation-cap" aria-hidden="true"
                                                                style="font-size: 18px;"></i>
                                                            &nbsp; Ver Todos
                                                        </button>
                                                    </a>
                                                </div>
                                            </li>
                                        </ul>
                                    </li>
                                @endforeach

                            </ul>
                        </li>
                        <li class="sidebar-list {{ $isSuscripciones ? 'is-active' : '' }}" style="padding: 15px 0px;">
                            <a class="sidebar-link sidebar-title" href="{{ route('web_subscriptions') }}" @if ($isSuscripciones) aria-current="page" @endif>
                                <span class="sb-item">
                                    <span class="sb-icon-box"><i class="fa fa-id-card" aria-hidden="true" style="font-size: 20px;" ></i></span>
                                    Suscripciones
                                </span>
                            </a>
                        </li>

                        {{-- ENLACE DE BLOG --}}
                        {{-- <li class="sidebar-list" style="padding: 15px 0px;">
                            <a class="sidebar-link sidebar-title" href="{{ route('blog_principal') }}">
                                <span class="sb-item">
                                    <span class="sb-icon-box">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><line x1="2" y1="10" x2="22" y2="10"/><line x1="8" y1="4" x2="8" y2="8"/><line x1="12" y1="4" x2="12" y2="8"/><line x1="16" y1="4" x2="16" y2="8"/></svg>
                                    </span>
                                    Blog
                                </span>
                            </a>
                        </li> --}}
                        <li class="sidebar-list {{ $isBlog ? 'is-active' : '' }}" style="padding: 15px 0px;">
                            <a class="sidebar-link sidebar-title" href="{{ route('blog_principal') }}" @if ($isBlog) aria-current="page" @endif>
                                <span class="sb-item">
                                    <span class="sb-icon-box"><i class="fa fa-blog" aria-hidden="true" style="font-size: 20px;" ></i></span>
                                    Blog
                                </span>
                            </a>
                        </li>
                        <li class="sidebar-list {{ $isPublicacion ? 'is-active' : '' }}" style="padding: 15px 0px;">
                            <a class="sidebar-link sidebar-title" href="{{ route('web_book_amauta') }}" @if ($isPublicacion) aria-current="page" @endif>
                                <span class="sb-item">
                                    <span class="sb-icon-box"><i class="fa fa-book" aria-hidden="true" style="font-size: 20px;" ></i></span>
                                    Publicación
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>
    </div>
    <style>
        /* Clase principal para truncar el texto */
        .truncated-link:first-letter {
            display: block;
            max-height: {{ 1.2 * $lines }}em;
            /* Altura de 2 líneas (1.2em * 2) */
            line-height: 1.2em;
            overflow: hidden;
            position: relative;
            text-decoration: none;
            color: inherit;
            /* Agrega la transición a la altura máxima para una animación suave */
            transition: max-height 0.2s ease-in-out;
            text-transform: uppercase;
        }

        /* Pseudo-elemento para los puntos suspensivos */
        .truncated-link::after {
            content: "...";
            position: absolute;
            bottom: 0;
            right: 0;
            padding: 0 5px;
            background: transparent;
            color: inherit;
            transition: opacity 0.2s ease-in-out;
            opacity: 1;
        }

        /* Clase para mostrar el texto completo */
        .truncated-link.show-full {
            max-height: 200px;
            /* Un valor lo suficientemente grande para mostrar todo el texto */
            overflow: visible;
        }

        /* Oculta los puntos suspensivos y les da una transición suave cuando el texto se muestra completo */
        .truncated-link.show-full::after {
            content: none;
            opacity: 0;
        }
        /* =========================================
           ICONOS DEL RAIL (Home / Formación / Publicación)
           ========================================= */
        /* El sitio carga Font Awesome desde varios orígenes (CDN 4.7, app.css del
           tema y el bundle de Vite) y todos declaran la familia "FontAwesome"
           apuntando a archivos distintos. Según cuál gane la cascade, el glifo del
           rail se dibuja con FA4 o con FA6 y cambia de forma/tamaño entre páginas.
           Se fija una familia propia con ruta estable para que las 3 tarjetas del
           rail se vean idénticas en todo el sitio. */
        @font-face {
            font-family: 'CpaRailIcons';
            src: url('{{ asset('themes/personalLanding/assets/font/webfonts/fa-solid-900.woff2') }}') format('woff2'),
                 url('{{ asset('themes/personalLanding/assets/font/webfonts/fa-solid-900.ttf') }}') format('truetype');
            font-style: normal;
            font-weight: 400;
            font-display: block;
        }
        .sidebar-list .sb-icon-box i {
            font-family: 'CpaRailIcons' !important;
            font-weight: 400 !important;
        }
        .sidebar-list > a.sidebar-link { text-decoration: none !important; }
        /* Fondo del rail: el casi negro (#1d1d1b) de la referencia. El tema
           pinta cada .sidebar-list de navy (#1f2f3e) en compact-small. */
        .page-wrapper .page-body-wrapper div.sidebar-wrapper,
        .page-wrapper .page-body-wrapper div.sidebar-wrapper .sidebar-main .sidebar-links .sidebar-list {
            background-color: #1d1d1b !important;
        }
        /* La franja del isotipo y el resto del rail (simplebar) también traen
           navy del tema: se igualan al fondo oscuro. */
        .page-wrapper .sidebar-wrapper .logo-wrapper,
        .page-wrapper.compact-sidebar .simplebar-wrapper .simplebar-mask .simplebar-content-wrapper .simplebar-content {
            background-color: #1d1d1b !important;
        }
        .page-wrapper.compact-small .sidebar-list {
            border-top-color: rgba(255, 255, 255, 0.07);
        }
        /* El tema (compact-sidebar) deja el enlace y el span como block: se
           fuerza el bloque (tile + texto) a ocupar todo el ancho del rail. */
        .sidebar-list > a.sidebar-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding-left: 0;
            padding-right: 0;
        }
        .sidebar-list .sb-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            gap: 8px;
            text-align: center;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.2px;
            color: rgba(255, 255, 255, 0.78) !important; /* el rail es casi negro en ambos modos */
            transition: color 0.2s ease;
        }
        .sidebar-list .sb-icon-box {
            /* Con el span en block, sin este margen el tile se pega a la
               izquierda del rail en vez de quedar centrado. */
            margin: 0 auto;
            flex: 0 0 auto;
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            /* Tiles inactivos de la referencia: cuadro oscuro, apenas más claro
               que el rail, con borde sutil e icono claro. */
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.92) !important; /* gana al 'span' blanco del tema (.compact-small) */
            font-size: 20px;
            transition: all 0.2s ease;
        }
        /* Hover con el mismo rojo del estado activo */
        .sidebar-list > a.sidebar-link:hover .sb-item { color: #ffffff !important; }
        /* El tema fuerza blanco sobre los <i>/<svg> del sidebar: el tile manda */
        .sidebar-wrapper .sidebar-list .sb-icon-box i,
        .sidebar-wrapper .sidebar-list .sb-icon-box svg { color: inherit !important; }
        .sidebar-list > a.sidebar-link:hover .sb-icon-box {
            background: #c7121b;
            border-color: #c7121b;
            color: #ffffff !important;
            transform: translateY(-3px);
            box-shadow: 0 8px 18px rgba(199, 18, 27, 0.35);
        }

        /* Estado activo: rojo de la referencia con icono y texto en blanco */
        .sidebar-list.is-active > a.sidebar-link { position: relative; }
        .sidebar-list.is-active > a.sidebar-link::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: #c7121b;
        }
        .sidebar-list.is-active .sb-icon-box {
            background: #c7121b;
            border-color: #c7121b;
            color: #ffffff !important;
            box-shadow: 0 8px 18px rgba(199, 18, 27, 0.35);
        }
        .sidebar-list.is-active .sb-item,
        .sidebar-list.is-active > a.sidebar-link:hover .sb-item {
            color: #ffffff !important;
        }
        .sidebar-list.is-active > a.sidebar-link:hover .sb-icon-box {
            background: #c7121b;
            border-color: #c7121b;
            color: #ffffff !important;
            transform: translateY(-3px);
            box-shadow: 0 10px 22px rgba(199, 18, 27, 0.42);
        }

        /* El rail mantiene su casi negro en ambos modos: mismo tratamiento */
        body.dark-only .sidebar-list .sb-item { color: rgba(255, 255, 255, 0.78) !important; }
        body.dark-only .sidebar-list .sb-icon-box {
            background: rgba(255, 255, 255, 0.07);
            border-color: rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.92) !important;
        }
        body.dark-only .sidebar-list > a.sidebar-link:hover .sb-item { color: #ffffff !important; }
        body.dark-only .sidebar-list > a.sidebar-link:hover .sb-icon-box {
            background: #c7121b;
            border-color: #c7121b;
            color: #ffffff !important;
            box-shadow: 0 8px 18px rgba(199, 18, 27, 0.35);
        }
        body.dark-only .sidebar-list.is-active .sb-icon-box,
        body.dark-only .sidebar-list.is-active > a.sidebar-link:hover .sb-icon-box {
            background: #c7121b;
            border-color: #c7121b;
            color: #ffffff !important;
        }
        body.dark-only .sidebar-list.is-active .sb-item,
        body.dark-only .sidebar-list.is-active > a.sidebar-link:hover .sb-item {
            color: #ffffff !important;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Selecciona todos los elementos que tengan la clase 'truncated-link'
            const links = document.querySelectorAll('.truncated-link');

            links.forEach(link => {
                link.addEventListener('mouseenter', () => {
                    // Agrega la clase 'show-full' al pasar el mouse
                    link.classList.add('show-full');
                });

                link.addEventListener('mouseleave', () => {
                    // Elimina la clase 'show-full' al salir el mouse
                    link.classList.remove('show-full');
                });
            });
        });
    </script>
</div>
