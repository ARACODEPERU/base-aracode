@extends('layouts.webpage')

@section('title', ' - Nosotros')

@section('etiquetasmeta')
    <x-seo
        title="Nosotros - CPA Academy"
        description="Conoce CPA Academy: escuela de negocios con respaldo ACCA, formando contadores y financieros líderes en más de 10 países de LATAM."
    />
@endsection

@section('content')

    <style>
        /* =========================================
           PÁGINA NOSOTROS
           ========================================= */

        /* Texto navy institucional (compatible modo oscuro) */
        .text-navy-custom { color: #1d1d1b !important; }
        :is(.dark, .dark-only) .text-navy-custom { color: #f6f7fb !important; }

        .text-muted-custom { color: #6b7280; }
        :is(.dark, .dark-only) .text-muted-custom { color: #9ca3af !important; }

        /* Fondo de tarjetas claras (compatible modo oscuro) */
        .bg-card-custom {
            background-color: #ffffff !important;
            border: 1px solid #eef2f7;
        }
        :is(.dark, .dark-only) .bg-card-custom {
            background-color: #1d273a !important;
            border-color: #374558 !important;
        }

        /* Secciones alternadas */
        .nos-section { padding: 70px 0; }
        .nos-section-alt {
            background-color: #f8f9fa;
        }
        :is(.dark, .dark-only) .nos-section-alt {
            background-color: #111827;
        }

        /* --- Hero (banda roja con grilla) --- */
        .nos-hero {
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            border: 0;
            background-color: #c7121b;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 62px 62px;
            color: #ffffff;
            padding: 26px 40px 30px;
        }
        .nos-hero-grid {
            display: flex;
            align-items: center;
            gap: 32px;
        }
        .nos-hero-copy {
            flex: 1 1 auto;
        }
        .nos-hero-crumb {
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
        .nos-hero-crumb a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: inherit;
            text-decoration: none;
        }
        .nos-hero-crumb a:hover { color: #ffffff; }
        .nos-hero-crumb svg { width: 11px; height: 11px; fill: currentColor; flex: 0 0 auto; }
        .nos-hero-crumb .nos-hero-sep { color: rgba(255, 255, 255, 0.7); font-weight: 600; }
        .nos-hero-title {
            margin: 16px 0 14px;
            max-width: 470px;
            font-size: clamp(1.9rem, 4.1vw, 3.1rem);
            font-weight: 700;
            line-height: 1.05;
            letter-spacing: -0.03em;
            color: #ffffff;
        }
        .nos-hero-title span { color: #1d1d1b; }
        .nos-hero-text {
            margin: 0;
            max-width: 480px;
            font-size: 13.5px;
            line-height: 1.6;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.96);
        }
        .nos-hero-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
            max-width: 520px;
        }
        .nos-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 50px;
            background: rgba(60, 0, 4, 0.28);
            color: #ffecec;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.01em;
            line-height: 1.2;
        }
        .nos-hero-badge svg { width: 14px; height: 14px; fill: currentColor; opacity: 0.85; flex: 0 0 auto; }
        .nos-hero-logo {
            flex: 0 0 300px;
            max-width: 300px;
            text-align: center;
        }
        .nos-hero-logo img {
            max-width: 100%;
            height: auto;
            opacity: 0.97;
        }
        @media (max-width: 991.98px) {
            .nos-hero-grid { display: block; }
            .nos-hero-logo { display: none; }
        }
        @media (max-width: 767.98px) {
            .nos-hero { padding: 22px 22px 26px; }
            .nos-hero-title { font-size: 1.85rem; }
        }

        /* --- Quiénes somos: tarjeta flotante de datos --- */
        .nos-image-frame {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0, 32, 96, 0.25);
        }
        .nos-image-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .nos-stats-float {
            position: absolute;
            left: 20px;
            bottom: 20px;
            right: 20px;
            display: flex;
            gap: 15px;
        }
        .nos-stats-float .float-stat {
            flex: 1;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 14px;
            padding: 14px 10px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        .nos-stats-float .float-stat strong {
            display: block;
            font-size: 1.4rem;
            font-weight: 800;
            color: #e30613;
            line-height: 1.2;
        }
        .nos-stats-float .float-stat span {
            font-size: 0.78rem;
            color: #4b5563;
            font-weight: 600;
        }
        :is(.dark, .dark-only) .nos-stats-float .float-stat {
            background: rgba(17, 24, 39, 0.92);
        }
        :is(.dark, .dark-only) .nos-stats-float .float-stat span {
            color: #d1d5db;
        }

        /* --- Misión / Visión / Valores --- */
        .nos-value-card {
            height: 100%;
            padding: 35px 28px;
            border-radius: 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .nos-value-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 15px 35px rgba(0, 32, 96, 0.12);
        }
        .nos-value-card .value-icon {
            width: 74px;
            height: 74px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #ffffff;
            margin-bottom: 20px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.18);
        }
        .nos-value-card h3 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .nos-value-card p {
            font-size: 0.95rem;
            line-height: 1.65;
            margin-bottom: 0;
        }

                /* --- CPA Academy en cifras --- */
        .nos-counter {
            text-align: center;
            padding: 22px 12px 20px;
            border-radius: 14px;
            height: 100%;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
        }
        .nos-counter svg {
            width: 30px;
            height: 30px;
            margin-bottom: 12px;
            display: inline-block;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .nos-counter strong {
            display: block;
            font-size: 2.2rem;
            font-weight: 800;
            line-height: 1.1;
        }
        .nos-counter span {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .nos-counter.red { color: #c7121b; }
        .nos-counter.navy { color: #1d1d1b; }
        :is(.dark, .dark-only) .nos-counter.navy { color: #f6f7fb; }

        /* --- Banda ACCA --- */
        .nos-acca {
            display: flex;
            align-items: center;
            gap: 25px;
            padding: 35px;
            border-radius: 20px;
        }
        .nos-acca img {
            width: 150px;
            flex-shrink: 0;
        }

        /* --- CTA final --- */
        .nos-cta {
            background: #1d1d1b;
            border-radius: 24px;
            padding: 55px 40px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .nos-cta::before {
            content: '';
            position: absolute;
            bottom: -100px;
            left: -100px;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(199, 18, 27, 0.35) 0%, rgba(29, 29, 27, 0) 70%);
            pointer-events: none;
        }
        .nos-cta h2 span {
            color: #e5242c;
        }
        .nos-cta .btn-cta-white {
            background: #ffffff;
            color: #1d1d1b;
            font-weight: 700;
            padding: 12px 30px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
        }
        .nos-cta .btn-cta-white:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.25);
            color: #e30613;
        }
        .nos-cta .btn-cta-wa {
            background: #25d366;
            color: #ffffff;
            font-weight: 700;
            padding: 12px 30px;
            border-radius: 50px;
            border: none;
            transition: all 0.3s ease;
        }
        .nos-cta .btn-cta-wa:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(37, 211, 102, 0.35);
            background: #1fb959;
            color: #ffffff;
        }

        @media (max-width: 767.98px) {
            .nos-section { padding: 45px 0; }
            .nos-acca { flex-direction: column; text-align: center; }
            .nos-cta { padding: 40px 25px; }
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
                    <div class="nos-hero" data-aos="fade-in">
                        <div class="nos-hero-grid">
                            <div class="nos-hero-copy">
                                <nav class="nos-hero-crumb" aria-label="breadcrumb">
                                    <a href="{{ route('index_main') }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 3 2 12h3v9h6v-6h2v6h6v-9h3L12 3Z" />
                                        </svg>
                                        Inicio
                                    </a>
                                    <span class="nos-hero-sep" aria-hidden="true">/</span>
                                    <span aria-current="page">Nosotros</span>
                                </nav>

                                <h1 class="nos-hero-title">
                                    Formamos al profesional que las empresas <span>quieren retener</span>
                                </h1>

                                <p class="nos-hero-text">
                                    Somos una escuela de formación contable, financiera y tributaria con sede en Lima.
                                    Socios y gerentes en ejercicio preparan aquí a profesionales de Perú y Latinoamérica
                                    para asumir más responsabilidad, y ser mejor reconocidos por ello.
                                </p>

                                <div class="nos-hero-badges">
                                    <span class="nos-hero-badge">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M12 2 4 5v6c0 5 3.4 9.3 8 11 4.6-1.7 8-6 8-11V5l-8-3Zm-1.2 13.4-3-3 1.5-1.5 1.5 1.5 4.4-4.4 1.5 1.5-5.9 5.9Z" />
                                        </svg>
                                        ACCA Silver Learning Partner
                                    </span>
                                    <span class="nos-hero-badge">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4Zm-8 1a3 3 0 1 0-3-3 3 3 0 0 0 3 3Zm0 2c-2.7 0-6 1.3-6 4v3h8v-3c0-1.2.6-2.3 1.6-3.1A11 11 0 0 0 8 14Zm8 0c-3.3 0-7 1.6-7 4.6V22h14v-3.4c0-3-3.7-4.6-7-4.6Z" />
                                        </svg>
                                        +1,900 profesionales formados
                                    </span>
                                    <span class="nos-hero-badge">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M17 10.5V7a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-3.5l4 3V7.5l-4 3Z" />
                                        </svg>
                                        Acceso en vivo y a las grabaciones
                                    </span>
                                </div>
                            </div>

                            <div class="nos-hero-logo">
                                <img loading="lazy" decoding="async"
                                    src="{{ asset('themes/webpage/images/Logo_cpa_blanco.png') }}" alt="CPA Academy">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============================================ --}}
                {{-- 2. QUIÉNES SOMOS --}}
                {{-- ============================================ --}}
                <section class="nos-section">
                    <div class="container">
                        <div class="row align-items-center g-5">
                            <div class="col-lg-6" data-aos="fade-right">
                                <h2 class="fw-bold text-navy-custom mb-4">
                                    Lo que aprendes el martes, lo aplicas el miércoles
                                </h2>
                                <p class="text-muted-custom" style="line-height: 1.8; font-size: 1.02rem;">
                                    Aquí no estudias teoría para un examen: aprendes lo que un socio de auditoría o un
                                    gerente tributario resolvió esta semana, y lo llevas a tu empresa al día siguiente.
                                </p>
                                <p class="text-muted-custom" style="line-height: 1.8; font-size: 1.02rem;">
                                    En NIIF y auditoría te preparas con un <b>ACCA Silver Learning Partner</b>, junto a
                                    profesionales de más de 10 países.
                                </p>
                            </div>
                            <div class="col-lg-6" data-aos="fade-left">
                                <div class="nos-image-frame" style="min-height: 380px;">
                                    <img loading="lazy" decoding="async" src="{{ asset('themes/webpage/images/alumnos.jpeg') }}"
                                        alt="Equipo de profesionales de CPA Academy">
                                    {{-- <div class="nos-stats-float">
                                        <div class="float-stat">
                                            <strong>+10</strong>
                                            <span>Años formando profesionales</span>
                                        </div>
                                        <div class="float-stat">
                                            <strong>+10</strong>
                                            <span>Países de LATAM</span>
                                        </div>
                                    </div> --}}
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 3. MISIÓN, VISIÓN Y VALORES --}}
                {{-- ============================================ --}}
                {{-- <section class="nos-section nos-section-alt">
                    <div class="container">
                        <div class="text-center mb-5" data-aos="fade-up">
                            <h2 class="fw-bold text-navy-custom">Misión, Visión y Valores</h2>
                            <p class="text-muted-custom mx-auto" style="max-width: 700px;">
                                Los principios que guían cada programa, cada clase y cada logro de nuestra comunidad.
                            </p>
                        </div>
                        <div class="row row-cols-1 row-cols-md-3 g-4">
                            <div class="col" data-aos="fade-up" data-aos-delay="100">
                                <div class="nos-value-card bg-card-custom shadow-sm">
                                    <div class="value-icon" style="background: linear-gradient(135deg, #e30613 0%, #a0040d 100%);">
                                        <i class="fa fa-bullseye"></i>
                                    </div>
                                    <h3 class="text-navy-custom">Misión</h3>
                                    <p class="text-muted-custom">
                                        Formar profesionales de clase mundial en contabilidad, finanzas y auditoría,
                                        con programas prácticos y estándares internacionales que generan impacto
                                        inmediato en su carrera y en sus organizaciones.
                                    </p>
                                </div>
                            </div>
                            <div class="col" data-aos="fade-up" data-aos-delay="200">
                                <div class="nos-value-card bg-card-custom shadow-sm">
                                    <div class="value-icon" style="background: linear-gradient(135deg, #002060 0%, #004080 100%);">
                                        <i class="fa fa-eye"></i>
                                    </div>
                                    <h3 class="text-navy-custom">Visión</h3>
                                    <p class="text-muted-custom">
                                        Ser la escuela de negocios de referencia en Latinoamérica para la formación
                                        del talento contable y financiero, reconocida por la excelencia académica y
                                        el respaldo de organismos internacionales.
                                    </p>
                                </div>
                            </div>
                            <div class="col" data-aos="fade-up" data-aos-delay="300">
                                <div class="nos-value-card bg-card-custom shadow-sm">
                                    <div class="value-icon" style="background: linear-gradient(135deg, #2c3e50 0%, #4b6584 100%);">
                                        <i class="fa fa-handshake"></i>
                                    </div>
                                    <h3 class="text-navy-custom">Valores</h3>
                                    <p class="text-muted-custom">
                                        Excelencia académica, compromiso con el alumno, ética profesional,
                                        innovación constante y aprendizaje aplicable que convierte el conocimiento
                                        en resultados reales.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section> --}}

                {{-- ============================================ --}}
                {{-- 4. CPA EN NÚMEROS --}}
                {{-- ============================================ --}}
                <section class="nos-section">
                    <div class="container">
                        <div class="text-center mb-5" data-aos="fade-up">
                            <h2 class="fw-bold text-navy-custom">CPA Academy en cifras</h2>
                        </div>
                        <div class="row row-cols-2 row-cols-lg-4 g-4">
                            <div class="col" data-aos="zoom-in" data-aos-delay="100">
                                <div class="nos-counter bg-card-custom red">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 4 2 8.6l10 4.6 8-3.7V16" />
                                        <path d="M6 11.4v4.3c0 1.9 2.7 3.3 6 3.3s6-1.4 6-3.3v-4.3" />
                                    </svg>
                                    <strong>+1,000</strong>
                                    <span class="text-muted-custom">Alumnos formados</span>
                                </div>
                            </div>
                            <div class="col" data-aos="zoom-in" data-aos-delay="200">
                                <div class="nos-counter bg-card-custom navy">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9" />
                                        <ellipse cx="12" cy="12" rx="4" ry="9" />
                                        <path d="M3.5 9h17M3.5 15h17" />
                                    </svg>
                                    <strong>+10</strong>
                                    <span class="text-muted-custom">Países en LATAM</span>
                                </div>
                            </div>
                            <div class="col" data-aos="zoom-in" data-aos-delay="300">
                                <div class="nos-counter bg-card-custom red">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="2.5" y="4" width="19" height="12.5" rx="2" />
                                        <path d="M9 20.5h6M12 16.5v4" />
                                        <circle cx="15.5" cy="10.2" r="2.6" />
                                        <path d="M15.5 8.9v1.4l1 .7" />
                                        <circle cx="9" cy="9.4" r="1.6" />
                                        <path d="M6.4 13.2c0-1.3 1.2-2.2 2.6-2.2s2.6.9 2.6 2.2" />
                                    </svg>
                                    <strong>24/7</strong>
                                    <span class="text-muted-custom">Acceso a tus clases grabadas</span>
                                </div>
                            </div>
                            <div class="col" data-aos="zoom-in" data-aos-delay="400">
                                <div class="nos-counter bg-card-custom navy">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M3 7.5h5V19H4a1 1 0 0 1-1-1z" />
                                        <path d="M9 4.5h5V19H9z" />
                                        <path d="M15 9h4.2a.8.8 0 0 1 .8.8V19h-5z" />
                                    </svg>
                                    <strong>+50</strong>
                                    <span class="text-muted-custom">Programas académicos</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 5. EQUIPO DIRECTIVO --}}
                {{-- ============================================ --}}
                <section class="nos-section nos-section-alt">
                    <div class="container-fluid" data-aos="fade-up">
                        <x-visionaries />
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 6. RESPALDO Y ALIANZAS --}}
                {{-- ============================================ --}}
                <section class="nos-section">
                    <div class="container">
                        <div class="nos-acca bg-card-custom shadow-sm mb-5" data-aos="fade-up">
                            <img loading="lazy" decoding="async" style="width: 280px;" src="{{ asset('themes/webpage/images/acca.png') }}" alt="ACCA Approved Learning Partner">
                            <div>
                                <h3 class="fw-bold text-navy-custom mb-2">
                                    {{-- <i class="fa fa-certificate" style="color: #e30613;"></i> --}}
                                    ACCA Silver Learning Partner
                                </h3>
                                <p class="text-muted-custom mb-0" style="line-height: 1.7;">
                                    Somos ACCA Silver Learning Partner: la
                                    <strong>Association of Chartered Certified Accountants (ACCA)</strong>
                                    nos reconoce para preparar a sus estudiantes. En NIIF y auditoría te
                                    preparamos para sus exámenes.
                                </p>
                            </div>
                        </div>

                        <x-clients-logo />
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 7. CTA FINAL --}}
                {{-- ============================================ --}}
                <section class="nos-section pt-0">
                    <div class="container">
                        <div class="nos-cta text-center" data-aos="fade-up">
                            <h2 class="fw-bold text-white mb-3" style="font-size: 2.2rem;">
                                Impulsa tu carrera con <span>CPA Academy</span>
                            </h2>
                            <p class="text-white-50 mx-auto mb-4" style="max-width: 640px;">
                                Únete a los profesionales que se actualizan con nosotros en NIIF, auditoría,
                                tributación, finanzas e IA.
                            </p>
                            <div class="d-flex flex-wrap justify-content-center gap-3">
                                <a href="{{ route('web_courses') }}" class="btn-cta-white text-decoration-none">
                                    <i class="fa fa-graduation-cap me-2"></i>Ver programas
                                </a>
                                <a href="https://wa.link/3aaore" target="_blank"
                                    class="btn-cta-wa text-decoration-none">
                                    <i class="fa-brands fa-whatsapp me-2"></i>Hablar con un asesor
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
