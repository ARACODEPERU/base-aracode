@extends('layouts.webpage')

@section('title', ' - ¿Por qué CPA Academy?')

@section('etiquetasmeta')
    <x-seo
        title="¿Por qué CPA Academy?"
        description="Descubre por qué elegir CPA Academy: respaldo ACCA, docentes de Big Four, metodología práctica y alumnos en más de 10 países de LATAM."
    />
@endsection

@section('content')

    <style>
        /* =========================================
           PÁGINA ¿POR QUÉ CPA ACADEMY?
           ========================================= */

        .text-navy-custom { color: #002060 !important; }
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

        .why-section { padding: 70px 0; }
        .why-section-alt { background-color: #f8f9fa; }
        :is(.dark, .dark-only) .why-section-alt { background-color: #111827; }

        /* --- Hero (mismo estilo que la portada de /capacitacion-in-company) --- */
        .why-hero {
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            background-color: #c7121b;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 62px 62px;
            color: #ffffff;
            padding: 32px 40px 40px;
        }
        .why-hero-crumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.85);
            line-height: 1.2;
        }
        .why-hero-crumb a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: inherit;
            text-decoration: none;
        }
        .why-hero-crumb a:hover { color: #ffffff; }
        .why-hero-crumb svg { width: 11px; height: 11px; fill: currentColor; flex: 0 0 auto; }
        .why-hero-crumb .why-hero-sep { color: rgba(255, 255, 255, 0.75); font-weight: 600; }
        .why-hero-title {
            margin: 20px 0 14px;
            max-width: 720px;
            font-size: clamp(1.85rem, 4.4vw, 3.25rem);
            font-weight: 700;
            line-height: 1.08;
            letter-spacing: -0.02em;
            color: #ffffff;
        }
        .why-hero-title span { display: block; color: #1d1d1b; }
        .why-hero-text {
            margin: 0 0 28px;
            max-width: 600px;
            font-size: 13.5px;
            line-height: 1.65;
            font-weight: 600;
            color: #ffffff;
        }
        .why-hero-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            color: #1d1d1b;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.2;
            padding: 11px 26px;
            border-radius: 50px;
            text-decoration: none;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.18);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .why-hero-btn svg { width: 14px; height: 14px; fill: #c7121b; flex: 0 0 auto; }
        .why-hero-btn:hover {
            color: #1d1d1b;
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(0, 0, 0, 0.24);
        }

        /* --- Diferenciales --- */
        .why-features-head h2 {
            margin: 0 0 8px;
            font-size: clamp(20px, 2.4vw, 26px);
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: #1d1d1b;
        }
        .why-features-head p {
            margin: 0 auto;
            max-width: 620px;
            font-size: 12.5px;
            line-height: 1.65;
            color: #6b7280;
        }
        .why-feature-card {
            height: 100%;
            padding: 34px 22px 30px;
            border-radius: 20px;
            text-align: center;
            background: #f7f7f8;
            border: 1px solid #f0f0f1;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        }
        .why-feature-card:hover {
            transform: translateY(-4px);
            background: #ffffff;
            box-shadow: 0 14px 30px rgba(17, 17, 17, 0.07);
        }
        .why-feature-card .feature-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #c7121b;
            color: #ffffff;
            margin-bottom: 18px;
        }
        .why-feature-card .feature-icon svg {
            width: 26px;
            height: 26px;
            display: block;
        }
        .why-feature-card h3 {
            margin: 0 0 8px;
            font-size: 13.5px;
            font-weight: 700;
            line-height: 1.35;
            color: #1d1d1b;
        }
        .why-feature-card p {
            margin: 0;
            font-size: 12px;
            line-height: 1.6;
            color: #8b8f9a;
        }
        :is(.dark, .dark-only) .why-features-head h2 { color: #f6f7fb; }
        :is(.dark, .dark-only) .why-feature-card { background: #1d273a; border-color: #374558; }
        :is(.dark, .dark-only) .why-feature-card h3 { color: #f6f7fb; }
        :is(.dark, .dark-only) .why-feature-card p { color: #9ca3af; }

        /* --- Franja de números --- */
        .why-stats-band {
            background: #1d1d1b;
            border-radius: 14px;
            padding: 34px 24px 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 14px 30px rgba(17, 17, 17, 0.14);
        }
        .why-stats-band::before {
            content: '';
            position: absolute;
            top: -80px;
            right: -60px;
            width: 340px;
            height: 340px;
            background: radial-gradient(circle, rgba(199, 18, 27, 0.35) 0%, rgba(29, 29, 27, 0) 68%);
            pointer-events: none;
        }
        .why-stat { text-align: center; color: #ffffff; }
        .why-stat .stat-ico {
            display: block;
            margin: 0 auto 10px;
            width: 26px;
            height: 26px;
            color: #e12d34;
        }
        .why-stat .stat-ico svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        .why-stat strong {
            display: block;
            font-size: clamp(23px, 2.4vw, 30px);
            font-weight: 700;
            line-height: 1.1;
            letter-spacing: -0.02em;
        }
        .why-stat span {
            display: block;
            margin-top: 4px;
            font-size: 10.5px;
            font-weight: 500;
            line-height: 1.4;
            color: rgba(255, 255, 255, 0.62);
        }

        /* --- Qué incluye / comparativa --- */
        .why-cmp-head h2 {
            margin: 0 0 8px;
            font-size: clamp(20px, 2.4vw, 26px);
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.02em;
            color: #1d1d1b;
        }
        .why-cmp-head p {
            margin: 0 auto;
            max-width: 620px;
            font-size: 12.5px;
            line-height: 1.65;
            color: #6b7280;
        }
        .why-incl-card {
            height: 100%;
            border-radius: 16px;
            padding: 26px 26px 18px;
            position: relative;
            overflow: hidden;
        }
        .why-incl-us {
            background: #1d1d1b;
            color: #ffffff;
            box-shadow: 0 16px 34px rgba(17, 17, 17, 0.16);
        }
        .why-incl-flag {
            position: absolute;
            top: 15px;
            right: -48px;
            width: 170px;
            transform: rotate(45deg);
            background: #c7121b;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-align: center;
            padding: 4px 0;
            line-height: 1;
        }
        .why-incl-them {
            background: #ffffff;
            border: 1px solid #f0f0f1;
            box-shadow: 0 12px 30px rgba(17, 17, 17, 0.06);
        }
        .why-incl-title {
            margin: 0 0 4px;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.3;
            letter-spacing: -0.01em;
        }
        .why-incl-us .why-incl-title { color: #ffffff; }
        .why-incl-them .why-incl-title { color: #1d1d1b; }
        .why-incl-sub {
            margin: 0 0 14px;
            font-size: 11.5px;
            line-height: 1.5;
        }
        .why-incl-us .why-incl-sub { color: rgba(255, 255, 255, 0.55); }
        .why-incl-them .why-incl-sub { color: #8b8f9a; }
        .why-incl-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 11px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            font-size: 12.5px;
            line-height: 1.55;
        }
        .why-incl-item:last-child { border-bottom: none; }
        .why-incl-them .why-incl-item {
            border-bottom-color: #ececee;
            color: #4b5563;
        }
        .why-incl-ico {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            flex: 0 0 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 2px;
        }
        .why-incl-ico svg { width: 8px; height: 8px; display: block; }
        .why-incl-ico-ok { background: #2fa84f; color: #ffffff; }
        .why-incl-ico-no { background: #de2b2b; color: #ffffff; }
        :is(.dark, .dark-only) .why-cmp-head h2 { color: #f6f7fb; }
        :is(.dark, .dark-only) .why-incl-them {
            background: #1d273a;
            border-color: #374558;
        }
        :is(.dark, .dark-only) .why-incl-them .why-incl-title { color: #f6f7fb; }
        :is(.dark, .dark-only) .why-incl-them .why-incl-item {
            color: #9ca3af;
            border-bottom-color: #374558;
        }

        /* --- Metodología --- */
        .why-step {
            text-align: center;
            position: relative;
            padding: 0 10px;
        }
        .why-step .step-number {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e30613 0%, #a0040d 100%);
            color: #ffffff;
            font-size: 1.5rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            box-shadow: 0 8px 20px rgba(227, 6, 19, 0.35);
            position: relative;
            z-index: 2;
        }
        .why-step h4 { font-weight: 700; font-size: 1.05rem; margin-bottom: 8px; }
        .why-step p { font-size: 0.9rem; line-height: 1.6; margin-bottom: 0; }
        @media (min-width: 768px) {
            .why-steps-row { position: relative; }
            .why-steps-row::before {
                content: '';
                position: absolute;
                top: 32px;
                left: 12%;
                right: 12%;
                height: 2px;
                background: repeating-linear-gradient(90deg, #e30613 0 10px, transparent 10px 20px);
                opacity: 0.4;
                z-index: 1;
            }
        }

        /* --- CTA final --- */
        .why-cta {
            background: #1d1d1b;
            border-radius: 16px;
            padding: 42px 40px 38px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 14px 30px rgba(17, 17, 17, 0.14);
        }
        .why-cta::before {
            content: '';
            position: absolute;
            bottom: -90px;
            left: -70px;
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, rgba(199, 18, 27, 0.4) 0%, rgba(29, 29, 27, 0) 68%);
            pointer-events: none;
        }
        .why-cta h2 {
            margin: 0 0 10px;
            font-size: clamp(21px, 2.4vw, 26px);
            font-weight: 700;
            line-height: 1.22;
            letter-spacing: -0.02em;
            color: #ffffff;
        }
        .why-cta h2 span { color: #e12d34; }
        .why-cta p {
            margin: 0 auto 22px;
            max-width: 620px;
            font-size: 12.5px;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.66);
        }
        .why-cta .btn-cta-white,
        .why-cta .btn-cta-wa {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 700;
            padding: 11px 22px;
            border-radius: 50px;
            border: none;
            line-height: 1.2;
            transition: transform 0.25s ease, box-shadow 0.25s ease, background 0.25s ease;
        }
        .why-cta .btn-cta-white svg,
        .why-cta .btn-cta-wa svg {
            width: 14px;
            height: 14px;
            flex: 0 0 auto;
            display: block;
        }
        .why-cta .btn-cta-white {
            background: #ffffff;
            color: #1d1d1b;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.18);
        }
        .why-cta .btn-cta-white svg { fill: #c7121b; }
        .why-cta .btn-cta-white:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.24);
            color: #1d1d1b;
        }
        .why-cta .btn-cta-wa {
            background: #2ecc60;
            color: #ffffff;
            box-shadow: 0 8px 18px rgba(46, 204, 96, 0.28);
        }
        .why-cta .btn-cta-wa svg { fill: #ffffff; }
        .why-cta .btn-cta-wa:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(46, 204, 96, 0.34);
            background: #26b955;
            color: #ffffff;
        }

        @media (max-width: 767.98px) {
            .why-hero { padding: 24px 22px 28px; }
            .why-hero-title { margin: 16px 0 12px; }
            .why-hero-text { margin-bottom: 22px; }
            .why-section { padding: 45px 0; }
            .why-cta { padding: 30px 22px 26px; }
            .why-incl-card { padding: 22px 20px 14px; }
            .why-stat strong { font-size: 24px; }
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
                <div class="container-fluid mt-4">
                    <div class="why-hero mb-4">
                        <nav class="why-hero-crumb" aria-label="breadcrumb">
                            <a href="{{ route('index_main') }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 12h3v9h6v-6h2v6h6v-9h3L12 3Z"/></svg>
                                Inicio
                            </a>
                            <span class="why-hero-sep" aria-hidden="true">/</span>
                            <span aria-current="page">¿Por qué CPA Academy?</span>
                        </nav>

                        <h1 class="why-hero-title">
                            Por qué los profesionales que quieren crecer
                            <span>eligen CPA Academy</span>
                        </h1>
                        <p class="why-hero-text">
                            Aprendes en vivo con quienes aplican la norma cada semana.<br>
                            En NIIF y auditoría, con un ACCA Silver Learning Partner.
                        </p>

                        <a href="{{ route('web_courses') }}" class="why-hero-btn">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 1 8l11 5 9-4.1V15h2V8L12 3ZM5 12.3V17c0 1.9 3.1 3.5 7 3.5s7-1.6 7-3.5v-4.7l-7 3.2-7-3.2Z"/></svg>
                            Ver programas
                        </a>
                    </div>
                </div>

                {{-- ============================================ --}}
                {{-- 2. DIFERENCIALES --}}
                {{-- ============================================ --}}
                <section class="why-section">
                    <div class="container">
                        <div class="why-features-head text-center mb-5" data-aos="fade-up">
                            <h2>Lo que nos hace diferentes</h2>
                            <p>
                                Seis razones por las que profesionales y empresas eligen CPA Academy para su
                                formación contable y financiera.
                            </p>
                        </div>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                            <div class="col" data-aos="fade-up" data-aos-delay="100">
                                <div class="why-feature-card">
                                    <div class="feature-icon">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 3 1 8l11 5 9-4.1V15h2V8L12 3ZM5 12.3V17c0 1.9 3.1 3.5 7 3.5s7-1.6 7-3.5v-4.7l-7 3.2-7-3.2Z"/></svg>
                                    </div>
                                    <h3>Preparación ACCA en NIIF y auditoría</h3>
                                    <p>ACCA Silver Learning Partner. Te preparamos para los exámenes de ACCA.</p>
                                </div>
                            </div>
                            <div class="col" data-aos="fade-up" data-aos-delay="200">
                                <div class="why-feature-card">
                                    <div class="feature-icon">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 4a3 3 0 0 0-3 3v1H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2h-2V7a3 3 0 0 0-3-3H9Zm0 2h6a1 1 0 0 1 1 1v1H8V7a1 1 0 0 1 1-1Zm-7 6h20v2H2v-2Z"/></svg>
                                    </div>
                                    <h3>Docentes en ejercicio</h3>
                                    <p>Socios y gerentes con trayectoria en Big Four, banca y grandes empresas.</p>
                                </div>
                            </div>
                            <div class="col" data-aos="fade-up" data-aos-delay="300">
                                <div class="why-feature-card">
                                    <div class="feature-icon">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 1h6v2H9V1Zm3 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16Zm0 2a6 6 0 1 1 0 12 6 6 0 0 1 0-12Zm-1 2v5h4v-2h-2V9h-2Z"/></svg>
                                    </div>
                                    <h3>Casos reales</h3>
                                    <p>Resuelves casos como los de tu trabajo desde la primera clase.</p>
                                </div>
                            </div>
                            <div class="col" data-aos="fade-up" data-aos-delay="100">
                                <div class="why-feature-card">
                                    <div class="feature-icon">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 5h10a3 3 0 0 1 3 3v1.2l4-2.3v10.2l-4-2.3V16a3 3 0 0 1-3 3H4a3 3 0 0 1-3-3V8a3 3 0 0 1 3-3Z"/></svg>
                                    </div>
                                    <h3>En vivo, de noche y grabado</h3>
                                    <p>Clases en vivo en horario nocturno. Si un cierre te lo impide, la clase queda grabada.</p>
                                </div>
                            </div>
                            <div class="col" data-aos="fade-up" data-aos-delay="200">
                                <div class="why-feature-card">
                                    <div class="feature-icon">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3.2 3.6 3.2 14.4 0 18M12 3c-3.2 3.6-3.2 14.4 0 18"/></g></svg>
                                    </div>
                                    <h3>Alumnos en más de 10 países</h3>
                                    <p>Conecta con profesionales y líderes financieros de toda Latinoamérica para expandir tus oportunidades.</p>
                                </div>
                            </div>
                            <div class="col" data-aos="fade-up" data-aos-delay="300">
                                <div class="why-feature-card">
                                    <div class="feature-icon">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18M7 21h10M4 7h16"/><path d="M6 7 3 13a3 3 0 0 0 6 0L6 7ZM18 7l-3 6a3 3 0 0 0 6 0l-3-6Z"/></g></svg>
                                    </div>
                                    <h3>Normativa al día e IA</h3>
                                    <p>NIIF 18, NIIF S1 y S2, cambios de SUNAT e inteligencia artificial aplicada a la contabilidad.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 4. COMPARATIVA --}}
                <section class="why-section why-section-alt">
                    <div class="container">
                        <div class="why-cmp-head text-center mb-4" data-aos="fade-up">
                            <h2>Qué incluye cada programa</h2>
                            <p>Y las preguntas que conviene hacer antes de elegir dónde estudiar.</p>
                        </div>
                        <div class="row g-3 justify-content-center" data-aos="fade-up" data-aos-delay="150">
                            <div class="col-lg-6">
                                <div class="why-incl-card why-incl-us">
                                    <span class="why-incl-flag">RECOMENDADO</span>
                                    <h3 class="why-incl-title">CPA Academy</h3>
                                    <p class="why-incl-sub">Formación con estándares internacionales</p>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-ok" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="m4 12.5 5.2 5.2L20 6.5"/></svg>
                                        </span>
                                        <span>Docentes socios y gerentes de Big Four y banca en activo</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-ok" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="m4 12.5 5.2 5.2L20 6.5"/></svg>
                                        </span>
                                        <span>Preparación ACCA en NIIF y auditoría (Silver Learning Partner)</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-ok" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="m4 12.5 5.2 5.2L20 6.5"/></svg>
                                        </span>
                                        <span>Casos prácticos reales aplicables desde el primer día</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-ok" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="m4 12.5 5.2 5.2L20 6.5"/></svg>
                                        </span>
                                        <span>Certificado con validez y verificación en línea</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-ok" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="m4 12.5 5.2 5.2L20 6.5"/></svg>
                                        </span>
                                        <span>Comunidad de profesionales en +10 países</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-ok" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="m4 12.5 5.2 5.2L20 6.5"/></svg>
                                        </span>
                                        <span>Plataforma virtual con acceso permanente</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="why-incl-card why-incl-them">
                                    <h3 class="why-incl-title">Antes de elegir, pregunta</h3>
                                    <p class="why-incl-sub">Para comparar cualquier opción</p>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-no" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                                        </span>
                                        <span>¿Los docentes ejercen hoy la profesión?</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-no" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                                        </span>
                                        <span>¿El centro está aprobado por ACCA?</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-no" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                                        </span>
                                        <span>¿Las clases parten de casos reales?</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-no" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                                        </span>
                                        <span>¿El certificado se verifica en línea?</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-no" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                                        </span>
                                        <span>¿Hay alumnos de otros países?</span>
                                    </div>
                                    <div class="why-incl-item">
                                        <span class="why-incl-ico why-incl-ico-no" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                                        </span>
                                        <span>¿Las clases quedan grabadas?</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                
                {{-- ============================================ --}}
                {{-- 3. CPA EN NÚMEROS --}}
                {{-- ============================================ --}}
                <section class="why-section pt-0">
                    <div class="container">
                        <div class="why-stats-band" data-aos="fade-up">
                            <div class="row row-cols-2 row-cols-lg-4 g-4 position-relative">
                                <div class="col why-stat">
                                    <span class="stat-ico" aria-hidden="true">
                                        <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 3 1 8l11 5 9-4.1V15h2V8L12 3ZM5 12.3V17c0 1.9 3.1 3.5 7 3.5s7-1.6 7-3.5v-4.7l-7 3.2-7-3.2Z"/></svg>
                                    </span>
                                    <strong>+1,000</strong>
                                    <span>Alumnos formados</span>
                                </div>
                                <div class="col why-stat">
                                    <span class="stat-ico" aria-hidden="true">
                                        <svg viewBox="0 0 24 24">
                                            <circle cx="12" cy="12" r="9.5" fill="currentColor"/>
                                            <path fill="#1d1d1b" d="M12 6.4a3.3 3.3 0 0 0-3.3 3.3c0 2.5 3.3 5.6 3.3 5.6s3.3-3.1 3.3-5.6A3.3 3.3 0 0 0 12 6.4Zm0 4.4a1.2 1.2 0 1 1 0-2.4 1.2 1.2 0 0 1 0 2.4Z"/>
                                        </svg>
                                    </span>
                                    <strong>+10</strong>
                                    <span>Países de LATAM</span>
                                </div>
                                <div class="col why-stat">
                                    <span class="stat-ico" aria-hidden="true">
                                        <svg viewBox="0 0 24 24">
                                            <rect x="1.6" y="6.6" width="15.4" height="12.2" rx="3" fill="none" stroke="currentColor" stroke-width="1.9"/>
                                            <path fill="currentColor" d="M6.6 9.7 11.6 12.7 6.6 15.7z"/>
                                            <path fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" d="M19.2 3.4h2.6v2.6M21.6 3.6 18 7.2"/>
                                        </svg>
                                    </span>
                                    <strong>24/7</strong>
                                    <span>Acceso a tus clases grabadas</span>
                                </div>
                                <div class="col why-stat">
                                    <span class="stat-ico" aria-hidden="true">
                                        <svg viewBox="0 0 24 24">
                                            <path fill="currentColor" d="M11 6.2C9 4.8 6.3 4.3 3.2 5.1a1 1 0 0 0-.7 1v11.6c0 .7.7 1.2 1.3.9 2.7-.7 5.1-.3 7.2 1V6.2Z"/>
                                            <path fill="currentColor" d="M13 6.2c2-1.4 4.7-1.9 7.8-1.1a1 1 0 0 1 .7 1v11.6c0 .7-.7 1.2-1.3.9-2.7-.7-5.1-.3-7.2 1V6.2Z"/>
                                        </svg>
                                    </span>
                                    <strong>+50</strong>
                                    <span>Programas de especialización</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 5. METODOLOGÍA EN 4 PASOS --}}
                {{-- ============================================ --}}
                {{-- <section class="why-section">
                    <div class="container">
                        <div class="text-center mb-5" data-aos="fade-up">
                            <h2 class="fw-bold text-navy-custom">Así aprendes en CPA Academy</h2>
                            <p class="text-muted-custom mx-auto" style="max-width: 700px;">
                                Una metodología pensada para que el conocimiento se convierta en resultados.
                            </p>
                        </div>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 why-steps-row">
                            <div class="col why-step" data-aos="fade-up" data-aos-delay="100">
                                <div class="step-number">1</div>
                                <h4 class="text-navy-custom">Aprende de expertos</h4>
                                <p class="text-muted-custom">
                                    Clases con socios y gerentes que resuelven estos desafíos a diario
                                    en las mejores firmas.
                                </p>
                            </div>
                            <div class="col why-step" data-aos="fade-up" data-aos-delay="200">
                                <div class="step-number">2</div>
                                <h4 class="text-navy-custom">Practica casos reales</h4>
                                <p class="text-muted-custom">
                                    Ejercicios basados en situaciones reales de empresas peruanas y
                                    de la región.
                                </p>
                            </div>
                            <div class="col why-step" data-aos="fade-up" data-aos-delay="300">
                                <div class="step-number">3</div>
                                <h4 class="text-navy-custom">Certifica tu logro</h4>
                                <p class="text-muted-custom">
                                    Obtén tu certificado de especialización con verificación en línea
                                    y respaldo ACCA.
                                </p>
                            </div>
                            <div class="col why-step" data-aos="fade-up" data-aos-delay="400">
                                <div class="step-number">4</div>
                                <h4 class="text-navy-custom">Aplica y crece</h4>
                                <p class="text-muted-custom">
                                    Implementa lo aprendido en tu trabajo y haz visible tu nuevo
                                    valor profesional.
                                </p>
                            </div>
                        </div>
                    </div>
                </section> --}}

                {{-- ============================================ --}}
                {{-- 6. DOCENTES EXPERTOS --}}
                {{-- ============================================ --}}
                <section class="why-section why-section-alt">
                    <div class="container-fluid" data-aos="fade-up">
                        <x-teachers />
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 7. CTA FINAL --}}
                {{-- ============================================ --}}
                <section class="why-section pt-0">
                    <div class="container">
                        <div class="why-cta text-center" data-aos="fade-up">
                            <h2>
                                Da el siguiente paso en tu <span>carrera profesional</span>
                            </h2>
                            <p>
                                Tu próximo cierre, tu próxima fiscalización o tu próximo ascenso empiezan con una decisión.<br>
                                Elige tu programa o conversa con un asesor.
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-3">
                                <a href="{{ route('web_courses') }}" class="btn-cta-white text-decoration-none">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 1 8l11 5 9-4.1V15h2V8L12 3ZM5 12.3V17c0 1.9 3.1 3.5 7 3.5s7-1.6 7-3.5v-4.7l-7 3.2-7-3.2Z"/></svg>
                                    Ver programas
                                </a>
                                <a href="https://wa.link/3aaore" target="_blank"
                                    class="btn-cta-wa text-decoration-none">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.86 9.86 0 0 0 4.79 1.21h.01c5.46 0 9.91-4.45 9.91-9.91 0-5.46-4.45-9.92-9.92-9.92Zm0 18.02h-.01a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.19 8.19 0 0 1-1.26-4.37c0-4.54 3.7-8.23 8.25-8.23 2.2 0 4.27.86 5.83 2.41a8.18 8.18 0 0 1 2.41 5.83c0 4.54-3.7 8.22-8.24 8.22Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.8-.23-.09-.39-.13-.56.12-.16.25-.64.8-.79.97-.14.16-.29.18-.54.06-.25-.13-1.05-.39-2.01-1.24-.74-.66-1.24-1.48-1.39-1.73-.14-.25-.01-.38.11-.51.11-.11.25-.29.37-.43.13-.15.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.56-1.35-.77-1.84-.2-.49-.41-.42-.56-.43h-.48c-.16 0-.43.06-.65.31-.23.25-.86.84-.86 2.05 0 1.21.88 2.37 1 2.54.13.16 1.73 2.65 4.2 3.61.59.25 1.05.4 1.4.52.59.19 1.13.16 1.55.1.47-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.1-.22-.16-.47-.28Z"/></svg>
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
        });
    </script>
@endsection
