@extends('layouts.webpage')

@section('title', ' - Preguntas Frecuentes')

@section('etiquetasmeta')
    <x-seo
        title="Preguntas Frecuentes - CPA Academy"
        description="Resuelve tus dudas sobre programas, inscripciones, pagos, certificados y más en CPA Academy. Respuestas rápidas sobre formación contable y financiera."
    />
@endsection

@section('content')

    <style>
        /* =========================================
           PÁGINA PREGUNTAS FRECUENTES (FAQ)
           ========================================= */

        .text-navy-custom { color: #1d1d1b !important; }
        :is(.dark, .dark-only) .text-navy-custom { color: #f6f7fb !important; }

        .text-muted-custom { color: #6b7280; }
        :is(.dark, .dark-only) .text-muted-custom { color: #9ca3af !important; }

        .bg-card-custom {
            background-color: #ffffff !important;
            border: 1px solid #eef2f7;
        }
        :is(.dark, .dark-only) .bg-card-custom {
            background-color: #1d273a !important;
            border-color: #374558 !important;
        }

        .faq-section { padding: 70px 0; }
        .faq-section-alt { background-color: #f8f9fa; }
        :is(.dark, .dark-only) .faq-section-alt { background-color: #111827; }

        /* --- Hero (banda roja con grilla) --- */
        .faq-hero {
            background-color: #c7121b;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 62px 62px;
            border-radius: 18px;
            border: 0;
            overflow: hidden;
            position: relative;
            color: #ffffff;
            padding: 26px 40px 30px;
        }
        .faq-hero-crumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 0;
            padding: 0;
            list-style: none;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.2;
        }
        .faq-hero-crumb a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: inherit;
            text-decoration: none;
        }
        .faq-hero-crumb a:hover { color: #ffffff; }
        .faq-hero-crumb svg { width: 11px; height: 11px; fill: currentColor; flex: 0 0 auto; }
        .faq-hero-crumb .faq-hero-sep { color: rgba(255, 255, 255, 0.7); font-weight: 600; }
        .faq-hero-title {
            margin: 16px 0 14px;
            max-width: 520px;
            font-size: clamp(1.9rem, 4.1vw, 3.1rem);
            font-weight: 700;
            line-height: 1.05;
            letter-spacing: -0.03em;
            color: #ffffff;
        }
        .faq-hero-title span { display: block; color: #1d1d1b; }
        .faq-hero-text {
            margin: 0;
            max-width: 480px;
            font-size: 13.5px;
            line-height: 1.6;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.96);
        }

        /* --- Buscador --- */
        .faq-search-box {
            background: #ffffff;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 32, 96, 0.08);
            border: 1px solid #eef2f7;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .faq-search-box:focus-within {
            border-color: #e30613;
            box-shadow: 0 10px 40px rgba(227, 6, 19, 0.1);
        }
        :is(.dark, .dark-only) .faq-search-box {
            background: #1d273a;
            border-color: #374558;
        }
        :is(.dark, .dark-only) .faq-search-input { color: #e5e7eb; }
        .faq-search-input {
            border: none;
            outline: none;
            font-size: 1rem;
            padding: 14px 20px;
            width: 100%;
            background: transparent;
            border-radius: 8px;
        }
        .faq-search-btn {
            background: linear-gradient(135deg, #e30613 0%, #a0040d 100%);
            color: #ffffff;
            border: none;
            border-radius: 50px;
            padding: 12px 28px;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .faq-search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(227, 6, 19, 0.3);
        }

        /* --- Acordeones por categoría --- */
        .faq-category-header {
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-size: 1.1rem;
            font-weight: 800;
            padding-bottom: 15px;
            margin-bottom: 20px;
            border-bottom: 3px solid #e30613;
            display: inline-block;
        }

        /* --- Tabs de categorías (escritorio: una categoría a la vez) --- */
        .faq-cat-tabs {
            display: flex;
            flex-direction: column;
            gap: 0;
        }
        .faq-cat-tab {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            margin: 2px 0;
            border-radius: 10px;
            border: none;
            background: transparent;
            color: #1d1d1b !important;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.2s ease, color 0.2s ease;
            width: 100%;
            text-align: left;
        }
        .faq-cat-tab + .faq-cat-tab:not(.active) { box-shadow: inset 0 1px 0 #f1f3f5; }
        .faq-cat-tab-icon {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            display: inline-grid;
            place-items: center;
            flex-shrink: 0;
            background: #fdf1f1;
            color: #c7121b;
        }
        .faq-cat-tab-icon svg {
            width: 15px;
            height: 15px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .faq-cat-tab .faq-cat-count {
            margin-left: auto;
            display: inline-grid;
            place-items: center;
            min-width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #f1f3f7;
            color: #6b7280;
            font-size: 0.7rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .faq-cat-tab:hover { background: #f8f9fa; }
        .faq-cat-tab.active {
            background: #1d1d1b;
            color: #ffffff !important;
            box-shadow: 0 8px 20px rgba(29, 29, 27, 0.18);
        }
        .faq-cat-tab.active .faq-cat-tab-icon { background: rgba(255, 255, 255, 0.1); color: #ffffff; }
        .faq-cat-tab.active .faq-cat-count { background: #c7121b; color: #ffffff; }
        :is(.dark, .dark-only) .faq-cat-tab { color: #d1d5db !important; }
        :is(.dark, .dark-only) .faq-cat-tab + .faq-cat-tab:not(.active) { box-shadow: inset 0 1px 0 #374558; }
        :is(.dark, .dark-only) .faq-cat-tab-icon { background: rgba(255, 255, 255, 0.06); color: #e5242c; }
        :is(.dark, .dark-only) .faq-cat-tab .faq-cat-count { background: #374558; color: #e5e7eb; }
        :is(.dark, .dark-only) .faq-cat-tab:hover { background: #232f45; }
        :is(.dark, .dark-only) .faq-cat-tab.active {
            background: #000000;
            color: #ffffff !important;
        }
        :is(.dark, .dark-only) .faq-cat-tab.active .faq-cat-count { background: #c7121b; color: #ffffff; }

        /* --- Encabezado de cada categoría --- */
        .faq-cat-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        .faq-cat-heading h3 { margin-bottom: 0; line-height: 1.2; }
        .faq-cat-heading-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #c7121b;
            color: #ffffff;
            display: inline-grid;
            place-items: center;
            flex-shrink: 0;
        }
        .faq-cat-heading-icon svg {
            width: 16px;
            height: 16px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        @media (min-width: 992px) {
            /* Escritorio: solo se muestra la categoría activa */
            .faq-cat-pane { display: none; }
            .faq-cat-pane.active { display: block; }
        }
        @media (max-width: 991.98px) {
            /* Tablet/móvil: las tabs se vuelven chips y todo se apila */
            .faq-cat-tabs { flex-direction: row; flex-wrap: wrap; gap: 8px; }
            .faq-cat-tab { flex: 1 1 calc(50% - 8px); justify-content: flex-start; }
            .faq-cat-tab:hover { transform: none; }
            .faq-cat-tab .faq-cat-count { display: none; }
        }
        @media (max-width: 575.98px) {
            .faq-cat-tab { flex: 1 1 100%; }
        }
        .faq-accordion {
            margin-bottom: 20px;
        }
        .faq-accordion-item {
            border: 1px solid #eef0f3;
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 12px;
            transition: box-shadow 0.3s ease;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(29, 29, 27, 0.03);
        }
        :is(.dark, .dark-only) .faq-accordion-item {
            background: #1d273a;
            border-color: #374558;
        }
        .faq-accordion-item:hover {
            box-shadow: 0 6px 18px rgba(29, 29, 27, 0.07);
        }
        :is(.dark, .dark-only) .faq-accordion-item:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.4);
        }
        .faq-accordion-button {
            width: 100%;
            padding: 15px 18px;
            background: transparent;
            border: none;
            border-radius: 14px;
            text-align: left;
            font-size: 0.98rem;
            font-weight: 600;
            color: #1d1d1b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .faq-accordion-button:hover { background: #fafafa; }
        :is(.dark, .dark-only) .faq-accordion-button:hover { background: #232f45; }
        .faq-accordion-button .faq-question-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #1d1d1b;
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .faq-accordion-button .faq-question-text { flex: 1; line-height: 1.5; }
        .faq-accordion-button svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            fill: none;
            color: #9ca3af;
            stroke-linecap: round;
            stroke-linejoin: round;
            transition: transform 0.3s ease, color 0.3s ease;
        }
        /* El "+" rota 45° para convertirse en "×" cuando el item está abierto.
           Manejado por CSS con la clase .collapsed de Bootstrap: siempre sincronizado. */
        .faq-accordion-button:not(.collapsed) svg {
            transform: rotate(180deg);
            color: #1d1d1b;
        }
        :is(.dark, .dark-only) .faq-accordion-button { color: #d1d5db; }

        .faq-accordion-button:not(.collapsed) {
            background: #fbfbfb;
            color: #1d1d1b;
            box-shadow: none;
        }
        .faq-accordion-button:not(.collapsed) .faq-question-number {
            background: #c7121b;
        }
        :is(.dark, .dark-only) .faq-accordion-button:not(.collapsed) {
            background: linear-gradient(135deg, #1d273a 0%, #374558 100%);
        }

        .faq-accordion-body {
            /* Bootstrap maneja el colapso (.collapse/.collapsing/.show).
               Sin max-height propio: un max-height:0 taparía la respuesta aun con .show.
               IMPORTANTE: el tema carga Tailwind, que define .collapse { visibility: collapse }.
               Eso deja el cuerpo ocupando espacio pero invisible. Forzamos visibilidad. */
            overflow: hidden;
            visibility: visible !important;
        }
        .faq-accordion-body p {
            padding: 16px 20px 20px 20px;
            font-size: 0.95rem;
            line-height: 1.7;
            color: #6b7280;
            margin: 0;
        }
        :is(.dark, .dark-only) .faq-accordion-body p { color: #9ca3af; }

        /* --- Franja de números --- */
        .faq-stats-band {
            background: #1d1d1b;
            border-radius: 24px;
            padding: 45px 30px;
            position: relative;
            overflow: hidden;
        }
        .faq-stats-band::before {
            content: '';
            position: absolute;
            bottom: -100px;
            right: -100px;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(199, 18, 27, 0.35) 0%, rgba(29, 29, 27, 0) 70%);
            pointer-events: none;
        }
        .faq-stat { text-align: center; color: #ffffff; }
        .faq-stat svg {
            width: 28px;
            height: 28px;
            margin: 0 auto 10px;
            display: block;
            fill: none;
            stroke: #e5242c;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .faq-stat strong { display: block; font-size: 2.2rem; font-weight: 800; line-height: 1.1; }
        .faq-stat span { font-size: 0.9rem; color: rgba(255, 255, 255, 0.75); font-weight: 600; }

        /* --- CTA final --- */
        .faq-cta {
            background: linear-gradient(135deg, #232321 0%, #1d1d1b 60%);
            border-radius: 24px;
            padding: 55px 40px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .faq-cta::before {
            content: '';
            position: absolute;
            bottom: -150px;
            left: -130px;
            width: 430px;
            height: 430px;
            background: radial-gradient(circle, rgba(199, 18, 27, 0.4) 0%, rgba(29, 29, 27, 0) 70%);
            pointer-events: none;
        }
        .faq-cta .faq-cta-accent { color: #e5242c; }
        .faq-cta .faq-cta-text { color: rgba(255, 255, 255, 0.62); }
        .faq-cta .btn-cta-white {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #ffffff;
            color: #1d1d1b;
            font-weight: 700;
            padding: 12px 30px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
        }
        .faq-cta .btn-cta-white:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
            color: #c7121b;
        }
        .faq-cta .btn-cta-white svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .faq-cta .btn-cta-wa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #25d366;
            color: #ffffff;
            font-weight: 700;
            padding: 12px 30px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
        }
        .faq-cta .btn-cta-wa svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            fill: currentColor;
        }
        .faq-cta .btn-cta-wa:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(37, 211, 102, 0.35);
            background: #1fb959;
            color: #ffffff;
        }

        @media (max-width: 767.98px) {
            .faq-section { padding: 45px 0; }
            .faq-cta { padding: 40px 25px; }
            .faq-stat strong { font-size: 1.7rem; }
            .faq-search-box { padding: 20px; }
            .faq-hero { padding: 22px 22px 26px; }
            .faq-hero-title { font-size: 1.85rem; }
            .faq-accordion-button { padding: 15px 16px; }
            .faq-accordion-body p { padding: 14px 16px 18px 16px; }
            /* Buscador apilado en móvil: input arriba, botón abajo ocupando el ancho */
            .faq-search-box form { flex-direction: column; }
            .faq-search-btn { width: 100%; }
        }
    </style>

    <!-- tap on top starts-->
    <div class="tap-top"><i data-feather="chevrons-up"></i></div>
    <!-- tap on tap ends-->

    <!-- page-wrapper Start-->
    <div class="page-wrapper" id="pageWrapper">
        <!-- Page Header Start-->
        <x-header />
        <!-- Page Header Ends-->

        <!-- Page Body Start-->
        <div class="page-body-wrapper">
            <!-- Page Sidebar Start-->
            <x-sidebar />
            <!-- Page Sidebar Ends-->

            <div class="page-body" style="padding-bottom: 40px;">

                {{-- ============================================ --}}
                {{-- 1. HERO --}}
                {{-- ============================================ --}}
                <div class="container-fluid mt-5">
                    <div class="faq-hero mb-4" data-aos="fade-in">
                        <nav aria-label="breadcrumb">
                            <ol class="faq-hero-crumb">
                                <li>
                                    <a href="{{ route('index_main') }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 3 2 12h3v9h6v-6h2v6h6v-9h3L12 3Z" />
                                        </svg>
                                        Inicio
                                    </a>
                                </li>
                                <li class="faq-hero-sep" aria-hidden="true">/</li>
                                <li aria-current="page">Preguntas Frecuentes</li>
                            </ol>
                        </nav>

                        <h1 class="faq-hero-title">
                            Todo lo que necesitas saber <span>antes de inscribirte</span>
                        </h1>

                        <p class="faq-hero-text">
                            Horarios, grabaciones, pagos en cuotas y certificados, respondidos en un minuto.
                            Si te falta algo, un asesor te contesta por WhatsApp.
                        </p>
                    </div>
                </div>

                {{-- ============================================ --}}
                {{-- 4. FRANJA DE ESTADÍSTICAS --}}
                {{-- ============================================ --}}
                <section class="faq-section">
                    <div class="container">
                        <div class="faq-stats-band shadow" data-aos="fade-up">
                            <div class="row row-cols-2 row-cols-lg-4 g-4 position-relative">
                                <div class="col faq-stat">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 4 2 8.6l10 4.6 8-3.7V16" />
                                        <path d="M6 11.4v4.3c0 1.9 2.7 3.3 6 3.3s6-1.4 6-3.3v-4.3" />
                                    </svg>
                                    <strong>+1,000</strong>
                                    <span>Alumnos formados</span>
                                </div>
                                <div class="col faq-stat">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9" />
                                        <ellipse cx="12" cy="12" rx="4" ry="9" />
                                        <path d="M3.5 9h17M3.5 15h17" />
                                    </svg>
                                    <strong>+10</strong>
                                    <span>Países de LATAM</span>
                                </div>
                                <div class="col faq-stat">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="2.5" y="4" width="19" height="12.5" rx="2" />
                                        <path d="M9 20.5h6M12 16.5v4" />
                                        <circle cx="15.5" cy="10.2" r="2.6" />
                                        <path d="M15.5 8.9v1.4l1 .7" />
                                        <circle cx="9" cy="9.4" r="1.6" />
                                        <path d="M6.4 13.2c0-1.3 1.2-2.2 2.6-2.2s2.6.9 2.6 2.2" />
                                    </svg>
                                    <strong>24/7</strong>
                                    <span>Acceso a tus clases grabadas</span>
                                </div>
                                <div class="col faq-stat">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M3 7.5h5V19H4a1 1 0 0 1-1-1z" />
                                        <path d="M9 4.5h5V19H9z" />
                                        <path d="M15 9h4.2a.8.8 0 0 1 .8.8V19h-5z" />
                                    </svg>
                                    <strong>+50</strong>
                                    <span>Programas de especialización</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
                {{-- ============================================ --}}
                {{-- 2. BUSCADOR --}}
                {{-- ============================================ --}}
                {{-- <section class="faq-section">
                    <div class="container">
                        <div class="faq-search-box text-center" data-aos="fade-up">
                            <h4 class="fw-bold text-navy-custom mb-3">¿Buscas algo específico?</h4>
                            <p class="text-muted-custom mb-4" style="font-size: 0.9rem; max-width: 500px; margin: 0 auto 20px;">
                                Escribe una palabra clave y encuentra la pregunta que necesitas.
                            </p>
                            <form class="d-flex gap-3 justify-content-center">
                                <input type="text"
                                    class="faq-search-input"
                                    id="faqSearchInput"
                                    placeholder="Ej: certificado, ACCA, inscripción..."
                                    aria-label="Buscar en preguntas frecuentes">
                                <button type="button" class="faq-search-btn" id="faqSearchBtn">
                                    <i class="fa fa-search me-2"></i>Buscar
                                </button>
                            </form>
                        </div>
                    </div>
                </section> --}}

                {{-- ============================================ --}}
                {{-- 3. PREGUNTAS POR CATEGORÍA --}}
                {{-- ============================================ --}}
                <section class="faq-section faq-section-alt">
                    <div class="container">

                        <div class="row g-5">
                            <div class="col-lg-4">
                                {{-- Tabs de categorías --}}
                                <div class="bg-card-custom shadow-sm rounded-4 p-3 sticky-lg-top" style="top: 20px;">
                                    <small class="text-muted-custom text-uppercase fw-bold d-block mb-2" style="font-size: 0.7rem; letter-spacing: 1px;">Categorías</small>
                                    <div class="faq-cat-tabs">
                                        <button type="button" class="faq-cat-tab active" data-faq-cat="programas">
                                            <span class="faq-cat-tab-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24">
                                                    <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H10a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H5.5A1.5 1.5 0 0 1 4 15.5z" />
                                                    <path d="M20 5.5A1.5 1.5 0 0 0 18.5 4H14a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h4.5a1.5 1.5 0 0 0 1.5-1.5z" />
                                                </svg>
                                            </span>
                                            <span>Programas y Cursos</span>
                                            <span class="faq-cat-count">4</span>
                                        </button>
                                        <button type="button" class="faq-cat-tab" data-faq-cat="certificados">
                                            <span class="faq-cat-tab-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24">
                                                    <circle cx="12" cy="9" r="5" />
                                                    <path d="M8.5 13.5 7 21l5-2.5L17 21l-1.5-7.5" />
                                                </svg>
                                            </span>
                                            <span>Certificados y Respaldo</span>
                                            <span class="faq-cat-count">3</span>
                                        </button>
                                        <button type="button" class="faq-cat-tab" data-faq-cat="inscripcion">
                                            <span class="faq-cat-tab-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24">
                                                    <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z" />
                                                    <path d="M9.5 8h5M9.5 12h5" />
                                                </svg>
                                            </span>
                                            <span>Inscripciones y Pagos</span>
                                            <span class="faq-cat-count">3</span>
                                        </button>
                                        <button type="button" class="faq-cat-tab" data-faq-cat="comunidad">
                                            <span class="faq-cat-tab-icon" aria-hidden="true">
                                                <svg viewBox="0 0 24 24">
                                                    <path d="M21 12a8 8 0 0 1-8 8H8l-5 2 1.5-4.5A8 8 0 1 1 21 12Z" />
                                                </svg>
                                            </span>
                                            <span>Comunidad y Soporte</span>
                                            <span class="faq-cat-count">2</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-8">

                                <div class="faq-cat-pane active" data-faq-pane="programas">
                                {{-- Categoría 1: Programas y Cursos --}}
                                <div id="cat-programas" class="mt-4" data-aos="fade-up">
                                    <div class="faq-cat-heading">
                                        <span class="faq-cat-heading-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H10a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H5.5A1.5 1.5 0 0 1 4 15.5z" />
                                                <path d="M20 5.5A1.5 1.5 0 0 0 18.5 4H14a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h4.5a1.5 1.5 0 0 0 1.5-1.5z" />
                                            </svg>
                                        </span>
                                        <h3 class="fw-bold text-navy-custom">Programas y Cursos</h3>
                                    </div>
                                    <h5 class="text-muted-custom fw-normal mb-4 text-sm">
                                        Respuestas sobre los programas de especialización, modalidades y estructura.
                                    </h5>

                                    <div class="faq-accordion" id="faq-section-programas">
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="100">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-programas-0" aria-expanded="false" aria-controls="faq-programas-0">
                                                <span class="faq-question-number">1</span>
                                                <span class="faq-question-text">¿Qué especializaciones ofrecen?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-programas-0">
                                                <p>Programas de alto nivel en NIIF de contabilidad, finanzas, Normas Internacionales de auditoría, tributación, habilidades humanas, legislación laboral y tecnología (IA). Diseñados con enfoque 100% práctico por reconocidos expertos.</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="150">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-programas-1" aria-expanded="false" aria-controls="faq-programas-1">
                                                <span class="faq-question-number">2</span>
                                                <span class="faq-question-text">¿Cuál es la modalidad de estudio?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-programas-1">
                                                <p>100% online en vivo. Nuestros horarios están diseñados estratégicamente para no interferir con las exigencias de tu labor profesional.</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="200">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-programas-2" aria-expanded="false" aria-controls="faq-programas-2">
                                                <span class="faq-question-number">3</span>
                                                <span class="faq-question-text">¿Necesito experiencia previa?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-programas-2">
                                                <p>Empezamos desde los fundamentos hasta llegar al nivel gerencial. No necesitas experiencia avanzada, solo conocimientos base en tu área.</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="250">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-programas-3" aria-expanded="false" aria-controls="faq-programas-3">
                                                <span class="faq-question-number">4</span>
                                                <span class="faq-question-text">¿Cómo accedo a las clases?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-programas-3">
                                                <p>Al inscribirte, ingresas a nuestro Campus Virtual donde encontrarás las clases en vivo, grabaciones y herramientas de aplicación inmediata.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>{{-- /pane programas --}}

                                <div class="faq-cat-pane" data-faq-pane="certificados">
                                {{-- Categoría 2: Certificados y Respaldo --}}
                                <div id="cat-certificados" class="mt-5" data-aos="fade-up">
                                    <div class="faq-cat-heading">
                                        <span class="faq-cat-heading-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24">
                                                <circle cx="12" cy="9" r="5" />
                                                <path d="M8.5 13.5 7 21l5-2.5L17 21l-1.5-7.5" />
                                            </svg>
                                        </span>
                                        <h3 class="fw-bold text-navy-custom">Certificados y Respaldo</h3>
                                    </div>
                                    <h5 class="text-muted-custom fw-normal mb-4 text-sm">
                                        Validez, verificación y el respaldo de ACCA detrás de cada certificado.
                                    </h5>

                                    <div class="faq-accordion" id="faq-section-certificados">
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="100">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-certificados-0" aria-expanded="false" aria-controls="faq-certificados-0">
                                                <span class="faq-question-number">1</span>
                                                <span class="faq-question-text">¿Por qué su certificado pesa más en el mercado?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-certificados-0">
                                                <p>Porque somos la única escuela en Perú reconocida como Approved Learning Partner por la ACCA. Es un estándar global exigido por las mejores corporaciones.</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="150">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-certificados-1" aria-expanded="false" aria-controls="faq-certificados-1">
                                                <span class="faq-question-number">2</span>
                                                <span class="faq-question-text">¿Qué competencias valida mi certificado?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-certificados-1">
                                                <p>Demuestra que dominas normativas internacionales (NIIF, NIA) y herramientas tecnológicas aplicables, dándote un perfil listo para el liderazgo.</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="200">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-certificados-2" aria-expanded="false" aria-controls="faq-certificados-2">
                                                <span class="faq-question-number">3</span>
                                                <span class="faq-question-text">¿Cómo verifica mi empresa que el certificado es real?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-certificados-2">
                                                <p>Cada certificado incluye un código QR único que los reclutadores pueden validar al instante en nuestra plataforma web.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>{{-- /pane certificados --}}

                                <div class="faq-cat-pane" data-faq-pane="inscripcion">
                                {{-- Categoría 3: Inscripciones y Pagos --}}
                                <div id="cat-inscripcion" class="mt-5" data-aos="fade-up">
                                    <div class="faq-cat-heading">
                                        <span class="faq-cat-heading-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M6 3h12v18l-3-2-3 2-3-2-3 2z" />
                                                <path d="M9.5 8h5M9.5 12h5" />
                                            </svg>
                                        </span>
                                        <h3 class="fw-bold text-navy-custom">Inscripciones y Pagos</h3>
                                    </div>
                                    <h5 class="text-muted-custom fw-normal mb-4 text-sm">
                                        Métodos de pago, facilidades, descuentos y comprobantes electrónicos.
                                    </h5>

                                    <div class="faq-accordion" id="faq-section-inscripcion">
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="100">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-inscripcion-0" aria-expanded="false" aria-controls="faq-inscripcion-0">
                                                <span class="faq-question-number">1</span>
                                                <span class="faq-question-text">¿Qué métodos de pago aceptan?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-inscripcion-0">
                                                <p>Tarjetas de crédito/débito, transferencias y medios internacionales a través de una pasarela 100% segura.</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="150">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-inscripcion-1" aria-expanded="false" aria-controls="faq-inscripcion-1">
                                                <span class="faq-question-number">2</span>
                                                <span class="faq-question-text">¿Tienen facilidades de pago?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-inscripcion-1">
                                                <p>Sí. Ofrecemos precios de preventa, descuentos corporativos (2 a más alumnos) y cuotas sin intereses (sujeto a tu banco).</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="200">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-inscripcion-2" aria-expanded="false" aria-controls="faq-inscripcion-2">
                                                <span class="faq-question-number">3</span>
                                                <span class="faq-question-text">¿Emiten factura para empresas?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-inscripcion-2">
                                                <p>Por supuesto. Emitimos boleta o factura electrónica al momento de tu inscripción.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>{{-- /pane inscripcion --}}

                                <div class="faq-cat-pane" data-faq-pane="comunidad">
                                {{-- Categoría 4: Comunidad y Soporte --}}
                                <div id="cat-comunidad" class="mt-5" data-aos="fade-up">
                                    <div class="faq-cat-heading">
                                        <span class="faq-cat-heading-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24">
                                                <path d="M21 12a8 8 0 0 1-8 8H8l-5 2 1.5-4.5A8 8 0 1 1 21 12Z" />
                                            </svg>
                                        </span>
                                        <h3 class="fw-bold text-navy-custom">Comunidad y Soporte</h3>
                                    </div>
                                    <h5 class="text-muted-custom fw-normal mb-4 text-sm">
                                        Estudia desde cualquier país y recibe soporte académico en tiempo real.
                                    </h5>

                                    <div class="faq-accordion" id="faq-section-comunidad">
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="100">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-comunidad-0" aria-expanded="false" aria-controls="faq-comunidad-0">
                                                <span class="faq-question-number">1</span>
                                                <span class="faq-question-text">¿Puedo estudiar desde fuera de Perú?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-comunidad-0">
                                                <p>Sí. Nuestra enseñanza se basa en normativas globales, conectando a profesionales de varios países de Latinoamérica.</p>
                                            </div>
                                        </div>
                                        <div class="faq-accordion-item" data-aos="fade-up" data-aos-delay="150">
                                            <button class="faq-accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq-comunidad-1" aria-expanded="false" aria-controls="faq-comunidad-1">
                                                <span class="faq-question-number">2</span>
                                                <span class="faq-question-text">¿A quién acudo si tengo dudas técnicas?</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                                    <path d="M4.5 6.5 8 10l3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                </svg>
                                            </button>
                                            <div class="faq-accordion-body collapse" id="faq-comunidad-1">
                                                <p>Tendrás acceso directo a un asesor académico vía WhatsApp para resolver cualquier consulta en tiempo real.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                </div>{{-- /pane comunidad --}}

                            </div>
                        </div>

                    </div>
                </section>

                

                {{-- ============================================ --}}
                {{-- 5. CTA FINAL --}}
                {{-- ============================================ --}}
                <section class="faq-section pt-0">
                    <div class="container">
                        <div class="faq-cta text-center" data-aos="fade-up">
                            <h2 class="fw-bold text-white mb-3" style="font-size: 2.2rem;">
                                ¿Todavía tienes <span class="faq-cta-accent">dudas</span>?
                            </h2>
                            <p class="faq-cta-text mx-auto mb-4" style="max-width: 640px; line-height: 1.6;">
                                Cuéntanos tu objetivo y te recomendamos el programa que te acerca más rápido a él.
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-3">
                                <a href="{{ route('web_courses') }}" class="btn-cta-white text-decoration-none">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 4 2 8.6l10 4.6 8-3.7V16" />
                                        <path d="M6 11.4v4.3c0 1.9 2.7 3.3 6 3.3s6-1.4 6-3.3v-4.3" />
                                    </svg>
                                    Ver programas
                                </a>
                                <a href="https://wa.link/3aaore" target="_blank"
                                    class="btn-cta-wa text-decoration-none">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2Zm5.4 14.2c-.2.6-1.3 1.2-1.8 1.3-.5.1-1 .2-1.7 0-.4-.1-1-.3-1.7-.6-2.9-1.2-4.8-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2.1 1-2.4c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5.2.6.9 2.1.9 2.3.1.2.1.3 0 .5-.1.2-.2.3-.3.5-.2.2-.4.4-.5.6-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.1 1 2 1.3 2.4 1.5.3.1.5.1.7-.1.2-.2.8-.9 1-1.2.2-.3.4-.2.7-.1.3.1 1.7.8 2 1 .3.1.5.2.5.3.1.2.1.9-.1 1.5Z" />
                                    </svg>
                                    Hablar con un asesor
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </div>

        <!-- footer start-->
        <x-footer />
    </div>
@endsection

@section('javascripts')
    <script>
        $(document).ready(function() {
            // Inicializar AOS si la librería está disponible
            if (window.AOS !== undefined) {
                AOS.init({
                    mirror: false,
                    duration: 800,
                    once: true
                });
                AOS.refresh();
            }

            // Inicializar Bootstrap Collapse para acordeones (si Bootstrap JS está disponible)
            if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                document.querySelectorAll('.faq-accordion-button').forEach(function(btn) {
                    const target = document.getElementById(btn.getAttribute('data-bs-target').replace('#', ''));
                    new bootstrap.Collapse(target, { parent: btn.closest('.faq-accordion'), toggle: false });
                });
            }

            // Acordeón con toggle de +/- icono
            // El icono +/× se maneja por CSS (rotación del SVG con la clase .collapsed
            // que Bootstrap alterna automáticamente). No se necesita JS.

            // Tabs de categorías: en escritorio (>=992px) muestra un panel a la vez;
            // en móvil/tablet los paneles van apilados y el botón hace scroll suave.
            const catTabs = document.querySelectorAll('.faq-cat-tab');
            const catPanes = document.querySelectorAll('.faq-cat-pane');
            if (catTabs.length && catPanes.length) {
                const faqIsDesktop = () => window.matchMedia('(min-width: 992px)').matches;
                const faqActivatePane = function(key) {
                    catPanes.forEach(function(p) {
                        p.classList.toggle('active', p.getAttribute('data-faq-pane') === key);
                    });
                    if (typeof AOS !== 'undefined') { AOS.refresh(); }
                };
                catTabs.forEach(function(tab) {
                    tab.addEventListener('click', function() {
                        const key = this.getAttribute('data-faq-cat');
                        catTabs.forEach(function(t) { t.classList.toggle('active', t === tab); });
                        if (faqIsDesktop()) {
                            faqActivatePane(key);
                        } else {
                            const pane = document.querySelector('[data-faq-pane="' + key + '"]');
                            if (pane) { pane.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
                        }
                    });
                });
                window.addEventListener('resize', function() {
                    if (faqIsDesktop()) {
                        const activeTab = document.querySelector('.faq-cat-tab.active');
                        faqActivatePane(activeTab ? activeTab.getAttribute('data-faq-cat') : catTabs[0].getAttribute('data-faq-cat'));
                    }
                });
            }

            // Buscador simple de preguntas (filtra en la vista)
            const searchInput = document.getElementById('faqSearchInput');
            const searchBtn = document.getElementById('faqSearchBtn');
            if (searchInput && searchBtn) {
                function filterQuestions(query) {
                    const accordionItems = document.querySelectorAll('.faq-accordion-item');
                    let hasVisible = false;

                    // Al buscar, muestra las 4 categorías para que los resultados
                    // sean visibles sin importar el tab activo (solo afecta escritorio).
                    if (typeof catPanes !== 'undefined' && catPanes.length) {
                        if (query.trim() !== '') {
                            catPanes.forEach(function(p) { p.classList.add('active'); });
                        } else {
                            const activeTab = document.querySelector('.faq-cat-tab.active');
                            const key = activeTab ? activeTab.getAttribute('data-faq-cat') : null;
                            if (key) {
                                catPanes.forEach(function(p) { p.classList.toggle('active', p.getAttribute('data-faq-pane') === key); });
                            }
                        }
                    }

                    accordionItems.forEach(function(item) {
                        const questionText = (item.querySelector('.faq-question-text')?.textContent || '').toLowerCase();
                        const answerText = (item.querySelector('.faq-accordion-body p')?.textContent || '').toLowerCase();
                        const match = questionText.includes(query.toLowerCase()) || answerText.includes(query.toLowerCase());

                        item.style.display = match ? '' : 'none';
                        if (match) hasVisible = true;
                    });

                    // Mensaje si no hay resultados
                    let noResultsMsg = document.getElementById('faq-no-results');
                    if (!hasVisible && query.trim() !== '') {
                        if (!noResultsMsg) {
                            noResultsMsg = document.createElement('div');
                            noResultsMsg.id = 'faq-no-results';
                            noResultsMsg.className = 'faq-no-results text-center py-4 text-muted-custom';
                            document.querySelector('.faq-section')?.prepend(noResultsMsg);
                        }
                        noResultsMsg.innerHTML = '<p class="fw-semibold">No encontramos resultados para "<strong>' + query + '</strong>". Prueba con otros términos.</p>';
                        noResultsMsg.style.display = '';
                    } else if (noResultsMsg) {
                        noResultsMsg.style.display = 'none';
                    }
                }

                searchBtn.addEventListener('click', function() {
                    const query = searchInput.value.trim();
                    if (query) {
                        filterQuestions(query);
                        document.querySelector('.faq-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });

                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        searchBtn.click();
                    }
                });

                searchInput.addEventListener('input', function() {
                    if (this.value.trim() === '') {
                        filterQuestions('');
                    }
                });
            }
        });
    </script>
@endsection
