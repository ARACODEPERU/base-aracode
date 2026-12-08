@extends('layouts.webpage')

@section('title', ' - Testimonios')

@section('etiquetasmeta')
    <x-seo title="Testimonios - CPA Academy"
        description="Historias reales de profesionales que transformaron su carrera con CPA Academy. Conoce los testimonios de nuestros egresados en LATAM." />
@endsection

@section('content')

    {{-- Schema markup (JSON-LD): organizacion con valoracion agregada y resenas --}}
    @if (!empty($schema))
        <script type="application/ld+json">
            {!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
    @endif

    <style>
        /* =========================================
               PÁGINA TESTIMONIOS
               ========================================= */

        .text-navy-custom {
            color: #1d1d1b !important;
        }

        :is(.dark, .dark-only) .text-navy-custom {
            color: #f6f7fb !important;
        }

        .text-muted-custom {
            color: #6b7280;
        }

        :is(.dark, .dark-only) .text-muted-custom {
            color: #9ca3af !important;
        }

        .bg-card-custom {
            background-color: #ffffff !important;
            border: 1px solid #eef2f7;
        }

        :is(.dark, .dark-only) .bg-card-custom {
            background-color: #1d273a !important;
            border-color: #374558 !important;
        }

        .tst-section {
            padding: 70px 0;
        }

        .tst-section-alt {
            background-color: #f8f9fa;
        }

        :is(.dark, .dark-only) .tst-section-alt {
            background-color: #111827;
        }

        /* --- Hero (mismo estilo que /por-que-cpa-academy) --- */
        .tst-hero {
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

        .tst-hero-crumb {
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

        .tst-hero-crumb a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: inherit;
            text-decoration: none;
        }

        .tst-hero-crumb a:hover {
            color: #ffffff;
        }

        .tst-hero-crumb svg {
            width: 11px;
            height: 11px;
            fill: currentColor;
            flex: 0 0 auto;
        }

        .tst-hero-crumb .tst-hero-sep {
            color: rgba(255, 255, 255, 0.75);
            font-weight: 600;
        }

        .tst-hero-title {
            margin: 22px 0 16px;
            max-width: 520px;
            font-size: clamp(1.85rem, 4.4vw, 3.25rem);
            font-weight: 700;
            line-height: 1.06;
            letter-spacing: -0.025em;
            color: #ffffff;
        }

        .tst-hero-title span {
            display: block;
            color: #1d1d1b;
        }

        .tst-hero-text {
            margin: 0 0 28px;
            max-width: 520px;
            font-size: 13.5px;
            line-height: 1.65;
            font-weight: 600;
            color: #ffffff;
        }

        .tst-hero-pills {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .tst-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border-radius: 9px;
            background: rgba(0, 0, 0, 0.16);
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 700;
            line-height: 1.2;
        }

        .tst-hero-pill svg {
            width: 13px;
            height: 13px;
            fill: currentColor;
            flex: 0 0 auto;
        }

        @media (max-width: 767.98px) {
            .tst-hero {
                padding: 24px 22px 28px;
            }

            .tst-hero-title {
                margin: 16px 0 12px;
            }

            .tst-hero-text {
                margin-bottom: 22px;
            }
        }

        /* --- Franja de estadísticas --- */
        .tst-stats-band {
            background: #1d1d1b;
            border-radius: 16px;
            padding: 22px;
            position: relative;
            overflow: hidden;
        }

        .tst-stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            padding: 10px 10px 22px;
        }

        .tst-stat {
            text-align: center;
            color: #ffffff;
        }

        .tst-stat svg {
            width: 20px;
            height: 20px;
            fill: #f0b429;
            display: block;
            margin: 0 auto 8px;
        }

        .tst-stat strong {
            display: block;
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1.1;
            color: #ffffff;
        }

        .tst-stat span {
            font-size: 11px;
            color: #b9b6b1;
            font-weight: 600;
        }

        .tst-band-cta {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            background: #2a2927;
            padding: 16px;
            text-align: center;
        }

        .tst-band-cta::before {
            content: '';
            position: absolute;
            left: -60px;
            bottom: -110px;
            width: 340px;
            height: 230px;
            background: radial-gradient(closest-side, rgba(199, 18, 27, 0.6), rgba(199, 18, 27, 0));
            pointer-events: none;
        }

        .tst-band-btn {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            color: #1d1d1b;
            border-radius: 22px;
            padding: 9px 20px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
        }

        .tst-band-btn svg {
            width: 14px;
            height: 14px;
            fill: currentColor;
            flex: 0 0 auto;
        }

        .tst-band-btn:hover {
            background: #f2f2f2;
            color: #1d1d1b;
        }

        /* --- Testimonio destacado --- */
        .tst-featured {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            padding: 26px 34px 30px;
            color: #ffffff;
            background-color: #1d1d1b;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.055) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.055) 1px, transparent 1px);
            background-size: 62px 62px;
        }

        .tst-featured::before {
            content: '\201C';
            position: absolute;
            top: -8px;
            left: 16px;
            font-size: 5.5rem;
            font-weight: 800;
            color: rgba(255, 255, 255, 0.18);
            font-family: Georgia, serif;
            line-height: 1;
            pointer-events: none;
        }

        .tst-featured::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 32%;
            height: 100%;
            background: #d3121d;
            clip-path: polygon(100% 0, 100% 100%, 0 100%);
            pointer-events: none;
        }

        .tst-featured-inner {
            position: relative;
            z-index: 1;
            max-width: 660px;
            padding-left: 14px;
        }

        .tst-featured-program {
            margin: 30px 0 10px;
            font-size: 11.5px;
            font-weight: 700;
            line-height: 1.55;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #ffffff;
        }

        .tst-featured-stars {
            display: flex;
            align-items: center;
            gap: 4px;
            margin-bottom: 16px;
            color: #e5242c;
        }

        .tst-featured-stars svg {
            width: 11px;
            height: 11px;
            fill: currentColor;
        }

        .tst-featured-stars svg.is-off {
            fill: rgba(255, 255, 255, 0.2);
        }

        .tst-featured blockquote {
            font-size: 13.5px;
            line-height: 1.95;
            font-weight: 500;
            font-style: italic;
            margin-bottom: 22px;
            position: relative;
            z-index: 1;
            /* Reset del estilo de blockquote del tema */
            background: transparent !important;
            border: none !important;
            padding: 0 !important;
            margin-top: 0;
            color: #ffffff;
        }

        .tst-featured-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .tst-featured-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.85);
            flex: 0 0 auto;
        }

        .tst-featured-name {
            font-weight: 700;
            font-size: 12.5px;
            margin-bottom: 2px;
            color: #ffffff;
        }

        .tst-featured-role {
            font-size: 11px;
            color: #a8a5a0;
        }

        /* --- Muro de testimonios --- */
        .tst-card {
            height: 100%;
            border-radius: 20px;
            padding: 30px 28px;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .tst-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 15px 35px rgba(0, 32, 96, 0.12);
        }

        .tst-card .tst-quote-mark {
            color: #e30613;
            font-size: 2rem;
            line-height: 1;
            font-family: Georgia, serif;
            margin-bottom: 10px;
        }

        .tst-card .tst-text {
            font-size: 0.98rem;
            line-height: 1.7;
            color: #4b5563;
            flex: 1;
            font-style: italic;
        }

        :is(.dark, .dark-only) .tst-card .tst-text {
            color: #9ca3af;
        }

        .tst-card .tst-stars {
            color: #ffc107;
            font-size: 0.85rem;
            margin-bottom: 15px;
        }

        .tst-card .tst-author {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed rgba(128, 128, 128, 0.25);
        }

        .tst-card .tst-avatar {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #002060;
            flex-shrink: 0;
        }

        .tst-card .tst-name {
            font-weight: 700;
            font-size: 0.98rem;
            margin-bottom: 2px;
        }

        .tst-card .tst-role {
            font-size: 0.82rem;
        }

        /* El titulo (producto, servicio o curso) abre la tarjeta, antes del comentario. */
        .tst-card .tst-card-title {
            font-size: 1.02rem;
            font-weight: 800;
            line-height: 1.35;
            color: #1d1d1b;
            margin-bottom: 14px;
        }

        :is(.dark, .dark-only) .tst-card .tst-card-title {
            color: #93c5fd;
        }

        .tst-mini-card .tst-mini-title {
            font-weight: 700;
            font-size: 0.82rem;
            line-height: 1.3;
            color: #1d1d1b;
            margin-bottom: 8px;
        }

        :is(.dark, .dark-only) .tst-mini-card .tst-mini-title {
            color: #93c5fd;
        }

        /* --- Marquee --- */
        .tst-marquee-viewport {
            overflow: hidden;
            padding: 10px 0;
            width: 100%;
        }

        .tst-marquee-track {
            display: flex;
            gap: 30px;
            width: max-content;
            animation: tst-scroll 50s linear infinite;
        }

        .tst-marquee-viewport:hover .tst-marquee-track {
            animation-play-state: paused;
        }

        @keyframes tst-scroll {
            0% {
                transform: translateX(0);
            }

            50% {
                transform: translateX(-50%);
            }
        }

        .tst-mini-card {
            width: 320px;
            flex-shrink: 0;
            border-radius: 15px;
            padding: 25px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 180px;
        }

        .tst-mini-card .tst-mini-quote {
            font-size: 0.92rem;
            line-height: 1.6;
            font-style: italic;
            margin-bottom: 15px;
        }

        .tst-mini-card .tst-mini-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .tst-mini-card .tst-mini-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e30613;
        }

        .tst-mini-card .tst-mini-name {
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 1px;
        }

        .tst-mini-card .tst-mini-role {
            font-size: 0.78rem;
        }

        /* --- Video / portada de la tarjeta --- */
        .tst-card-media {
            position: relative;
            height: 165px;
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 18px;
            background: linear-gradient(135deg, #002060 0%, #004080 100%);
        }

        .tst-card-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .tst-play {
            position: absolute;
            inset: 0;
            margin: auto;
            width: 54px;
            height: 54px;
            border-radius: 50%;
            border: none;
            background: rgba(227, 6, 19, 0.92);
            color: #ffffff;
            font-size: 19px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.3);
            transition: transform 0.25s ease, background 0.25s ease;
        }

        .tst-play:hover {
            transform: scale(1.08);
            background: #e30613;
            color: #ffffff;
        }

        .tst-video-tag {
            position: absolute;
            top: 10px;
            left: 10px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 50px;
            background: rgba(0, 0, 0, 0.55);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .tst-read-more {
            background: none;
            border: none;
            padding: 0;
            margin-top: 8px;
            color: #002060;
            font-weight: 700;
            font-size: 0.82rem;
        }

        .tst-read-more:hover {
            color: #e30613;
        }

        .tst-read-more i {
            display: inline-block;
            transition: transform 0.2s ease;
        }

        .tst-read-more[aria-expanded="true"] i {
            transform: rotate(180deg);
        }

        /* Toggle CSS-only para el texto largo del testimonio (sin depender de Bootstrap). */
        .tst-quote-details {
            margin-top: 8px;
            padding: 0;
            border: 0;
            cursor: pointer;
            outline: none;
            color: #002060;
            font-weight: 700;
            font-size: 0.82rem;
        }

        .tst-quote-details .tst-quote-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 6px 0;
            cursor: pointer;
        }

        .tst-quote-details .tst-quote-summary::-webkit-details-marker {
            display: none;
        }

        .tst-quote-details .tst-read-more.tst-read-more-summary {
            background: none;
            border: none;
            padding: 0;
            margin: 0;
            color: #002060;
            font-weight: 700;
            font-size: 0.82rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s ease;
        }

        .tst-quote-details .tst-read-more.tst-read-more-summary:hover {
            color: #e30613;
        }

        .tst-quote-details .tst-read-more.tst-read-more-summary i {
            display: inline-block;
            transition: transform 0.2s ease;
        }

        .tst-quote-details[open] .tst-read-more.tst-read-more-summary i {
            transform: rotate(180deg);
        }

        :is(.dark, .dark-only) .tst-quote-details .tst-read-more.tst-read-more-summary {
            color: #93c5fd;
        }

        :is(.dark, .dark-only) .tst-quote-details .tst-read-more.tst-read-more-summary:hover {
            color: #f87171;
        }

        :is(.dark, .dark-only) .tst-read-more {
            color: #93c5fd;
        }

        .tst-featured-video {
            margin-top: 18px;
        }

        .tst-featured-video .btn {
            border-radius: 50px;
            font-weight: 700;
            padding: 9px 22px;
            background: #e30613;
            border: none;
            color: #ffffff;
        }

        .tst-featured-video .btn:hover {
            background: #c00511;
            color: #ffffff;
        }

        .modal-content {
            border: none;
            border-radius: 16px;
            overflow: hidden;
        }

        .modal-header {
            background: #002060;
            color: #ffffff;
            border-bottom: 0;
        }

        .modal-header .btn-close {
            filter: invert(1);
            opacity: 0.85;
        }

        /* Forzar que el iframe de video llene el contenedor ratio */
        .ratio {
            position: relative;
        }

        .ratio>* {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }

        /* Vimeo: eliminar espacio negro arriba y forzar dimensiones */
        .ratio iframe {
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            width: 100% !important;
            height: 100% !important;
            border: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        /* Modal header siempre legible */
        .modal-header,
        .modal-header .modal-title {
            color: #ffffff !important;
        }

        body.dark-only .modal-header {
            background: #002060 !important;
            color: #ffffff !important;
            border-color: #004080 !important;
        }

        body.dark-only .modal-header .modal-title {
            color: #ffffff !important;
        }

        body.dark-only .modal-header .btn-close {
            filter: invert(1);
            opacity: 0.85;
        }

        body.dark-only .page-wrapper .modal-content {
            background-color: #1d273a !important;
        }

        /* --- Cabecera del muro --- */
        .tst-wall-title {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #1d1d1b;
            margin-bottom: 6px;
        }

        .tst-wall-sub {
            margin: 0;
            font-size: 12.5px;
            font-weight: 500;
            color: #8a8a8a;
        }

        /* --- Filtros --- */
        .tst-filter-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            border-radius: 50px;
            border: 1px solid #e4e4e4;
            background: #ffffff;
            color: #6f6f6f;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.25s ease;
        }

        .tst-filter-chip:hover {
            border-color: #d3121d;
            color: #d3121d;
        }

        .tst-filter-chip.is-active {
            background: #d3121d;
            border-color: #d3121d;
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(211, 18, 29, 0.35);
        }

        .tst-filter-chip.is-active:hover {
            color: #ffffff;
        }

        .tst-course-select {
            width: 100%;
            padding: 10px 14px;
            font-size: 12.5px;
            color: #8a8a8a;
            background-color: #ffffff;
            border: 1px solid #e4e4e4;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        }

        :is(.dark, .dark-only) .tst-filter-chip {
            background: #1d273a;
            border-color: #374558;
            color: #cbd5e1;
        }

        :is(.dark, .dark-only) .tst-filter-chip.is-active {
            background: #e30613;
            border-color: #e30613;
            color: #ffffff;
        }

        .tst-group-title {
            font-weight: 700;
            font-size: 1.15rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        /* --- CTA final --- */
        .tst-cta {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
            padding: 42px 32px 44px;
            color: #ffffff;
            background-color: #232220;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
            background-size: 62px 62px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.18);
        }

        .tst-cta::before {
            content: '';
            position: absolute;
            left: -140px;
            bottom: -190px;
            width: 460px;
            height: 460px;
            background: radial-gradient(circle, rgba(211, 18, 29, 0.35) 0%, rgba(211, 18, 29, 0) 70%);
            pointer-events: none;
        }

        .tst-cta-title {
            position: relative;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #ffffff;
            margin-bottom: 10px;
        }

        .tst-cta-title span {
            color: #e5242c;
        }

        .tst-cta-sub {
            position: relative;
            margin: 0 auto 22px;
            max-width: 640px;
            font-size: 12.5px;
            font-weight: 500;
            color: #b9b6b1;
        }

        .tst-cta-actions {
            position: relative;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }

        .tst-cta .btn-cta-white,
        .tst-cta .btn-cta-wa {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 50px;
            border: none;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.25s ease;
        }

        .tst-cta .btn-cta-white {
            background: #ffffff;
            color: #1d1d1b;
        }

        .tst-cta .btn-cta-white:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            color: #1d1d1b;
        }

        .tst-cta .btn-cta-wa {
            background: #34c97a;
            color: #ffffff;
        }

        .tst-cta .btn-cta-wa:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(52, 201, 122, 0.35);
            background: #2bb96d;
            color: #ffffff;
        }

        .tst-cta .btn-cta-white svg,
        .tst-cta .btn-cta-wa svg {
            width: 14px;
            height: 14px;
            flex: 0 0 auto;
        }

        @media (max-width: 767.98px) {
            .tst-section {
                padding: 45px 0;
            }

            .tst-cta {
                padding: 40px 25px;
            }

            .tst-featured {
                padding: 22px 20px 26px;
            }

            .tst-featured::after {
                width: 45%;
            }

            .tst-featured-inner {
                padding-left: 0;
            }

            .tst-featured-program {
                margin-top: 26px;
            }

            .tst-featured blockquote {
                font-size: 12.5px;
            }

            .tst-stat strong {
                font-size: 1.5rem;
            }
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
                    <div class="tst-hero mb-4" data-aos="fade-in">
                        <nav class="tst-hero-crumb" aria-label="breadcrumb">
                            <a href="{{ route('index_main') }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 12h3v9h6v-6h2v6h6v-9h3L12 3Z"/></svg>
                                Inicio
                            </a>
                            <span class="tst-hero-sep" aria-hidden="true">/</span>
                            <span aria-current="page">Testimonios</span>
                        </nav>

                        <h1 class="tst-hero-title">
                            Resultados que
                            <span>se notan</span>
                        </h1>

                        <p class="tst-hero-text">
                            Ascensos, exámenes de ACCA aprobados y equipos que cerraron sin observaciones.
                            Lo cuentan nuestros egresados, con nombre y cargo.
                        </p>

                        <div class="tst-hero-pills">
                            <span class="tst-hero-pill">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm-1.2 14.6-4-4 1.5-1.5 2.5 2.5 5.1-5.1 1.5 1.5-6.6 6.6Z"/></svg>
                                {{ $stats['total'] }} testimonios
                            </span>
                            <span class="tst-hero-pill">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm6.9 9h-3a15.6 15.6 0 0 0-1.2-5.1A8 8 0 0 1 18.9 11ZM12 4.1c.8 1.1 1.7 3.1 1.9 6.9h-3.8c.2-3.8 1.1-5.8 1.9-6.9ZM4.3 13h3a15.6 15.6 0 0 0 1.2 5.1A8 8 0 0 1 4.3 13Zm3-2h-3a8 8 0 0 1 4.2-5.1A15.6 15.6 0 0 0 7.3 11ZM12 19.9c-.8-1.1-1.7-3.1-1.9-6.9h3.8c-.2 3.8-1.1 5.8-1.9 6.9Zm2.7-.8A15.6 15.6 0 0 0 15.9 13h3a8 8 0 0 1-4.2 6.1Z"/></svg>
                                +10 países de LATAM
                            </span>
                        </div>
                    </div>
                </div>

                {{-- ============================================ --}}
                {{-- 2. ESTADÍSTICAS (calculadas con testimonios reales) --}}
                {{-- ============================================ --}}
                <section class="tst-section pt-0">
                    <div class="container">
                        <div class="tst-stats-band shadow" data-aos="fade-up">
                            <div class="tst-stats-row">
                                <div class="tst-stat">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 20h2V9H2v11Zm20-10.5c0-.8-.7-1.5-1.5-1.5h-5.4l.8-3.9v-.3c0-.3-.1-.6-.3-.8L14.8 2 9.4 7.6c-.3.3-.4.6-.4 1V18c0 .8.7 1.5 1.5 1.5h6.8c.6 0 1.1-.4 1.3-1l2.3-5.5c.1-.2.1-.4.1-.5v-3Z"/></svg>
                                    <strong>+1,000</strong>
                                    <span>Profesionales formados</span>
                                </div>
                                <div class="tst-stat">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2Zm-2 14H8v-2h8v2Zm0-4H8v-2h8v2Zm0-4H8V6h8v2Z"/></svg>
                                    <strong>+50</strong>
                                    <span>Programas de especialización</span>
                                </div>
                                <div class="tst-stat">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1L12 2Z"/></svg>
                                    <strong>+10</strong>
                                    <span>Países de LATAM</span>
                                </div>
                            </div>
                            <div class="tst-band-cta">
                                <a href="{{ route('web_courses') }}" class="tst-band-btn">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 1 9l11 6 9-4.9V17h2V9L12 3Zm-7 9.2V17c0 2 3.1 3.5 7 3.5s7-1.5 7-3.5v-4.8l-7 3.8-7-3.8Z"/></svg>
                                    Ver programas
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- 3. TESTIMONIO DESTACADO --}}
                {{-- ============================================ --}}
                @if ($featured)
                    <section class="tst-section pt-0">
                        <div class="container">
                            <div class="tst-featured shadow" data-aos="zoom-in">
                                <div class="tst-featured-inner">
                                        @if ($featured['program'])
                                            <p class="tst-featured-program">
                                                {{ \Illuminate\Support\Str::limit($featured['program'], 90) }}
                                            </p>
                                        @endif
                                        <div class="tst-featured-stars" role="img"
                                            aria-label="Calificación: {{ $featured['rating'] }} de 5">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <svg viewBox="0 0 24 24" aria-hidden="true"
                                                    class="{{ $i <= $featured['rating'] ? '' : 'is-off' }}"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1L12 2Z"/></svg>
                                            @endfor
                                        </div>
                                        <blockquote>
                                            "{{ $featured['quote'] }}"
                                        </blockquote>
                                        <div class="tst-featured-author">
                                            <img decoding="async" src="{{ $featured['photo'] ?: $featured['avatar'] }}"
                                                alt="{{ $featured['author'] }}" class="tst-featured-avatar">
                                            <div>
                                                <p class="tst-featured-name mb-0">{{ $featured['author'] }}</p>
                                                <p class="tst-featured-role mb-0">{{ $featured['role'] }}</p>
                                            </div>
                                        </div>
                                        @if ($featured['video'])
                                            @php
                                                $featuredTarget = $testimonies->pluck('id')->contains($featured['id'])
                                                    ? 'tstVideo' . $featured['id']
                                                    : 'tstVideoFeatured';
                                            @endphp
                                            <div class="tst-featured-video">
                                                <button type="button" class="btn" data-bs-toggle="modal"
                                                    data-bs-target="#{{ $featuredTarget }}">
                                                    <i class="fa fa-play-circle me-2"></i>Ver video testimonio
                                                </button>
                                            </div>
                                        @endif
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- ============================================ --}}
                {{-- 4. MURO DE TESTIMONIOS (agrupado por categoría) --}}
                {{-- ============================================ --}}
                <section class="tst-section tst-section-alt">
                    <div class="container">
                        <div class="tst-wall-head text-center mb-4" data-aos="fade-up">
                            <h2 class="tst-wall-title">Egresados que ya aplican lo aprendido</h2>
                            <p class="tst-wall-sub">Lee sus historias e imagina dónde podrías estar tú dentro de seis
                                meses.</p>
                        </div>

                        @if ($categoryOptions->count() > 0)
                            <div class="d-flex flex-wrap justify-content-center gap-2 mb-3" data-aos="fade-up">
                                <a href="{{ route('web_testimonials') }}"
                                    class="tst-filter-chip {{ !$filters['categoria'] && !$filters['curso'] ? 'is-active' : '' }}">
                                    Todas las categorías
                                </a>
                                @foreach ($categoryOptions as $option)
                                    <a href="{{ route('web_testimonials', ['categoria' => $option->category]) }}"
                                        class="tst-filter-chip {{ $filters['categoria'] === $option->category ? 'is-active' : '' }}">
                                        {{ $option->category }} ({{ $option->total }})
                                    </a>
                                @endforeach
                            </div>

                            @if ($courseOptions->count() > 0)
                                <form method="GET" action="{{ route('web_testimonials') }}"
                                    class="mb-4" data-aos="fade-up">
                                    @if ($filters['categoria'])
                                        <input type="hidden" name="categoria" value="{{ $filters['categoria'] }}">
                                    @endif
                                    <select name="curso" class="form-select tst-course-select" onchange="this.form.submit()">
                                        <option value="">Todos los cursos</option>
                                        @foreach ($courseOptions as $option)
                                            @if ($option->slug)
                                                <option value="{{ $option->slug }}"
                                                    {{ $filters['curso'] === $option->slug ? 'selected' : '' }}>
                                                    {{ $option->description }} ({{ $option->total }})
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </form>
                            @endif
                        @endif

                        @if ($testimonies->count() === 0)
                            <div class="text-center py-5 bg-card-custom rounded-4" data-aos="fade-up">
                                <i class="fa fa-comments-o" style="font-size: 3rem; color: #cbd5e1;"></i>
                                <h3 class="h5 fw-bold text-navy-custom mt-3">Todavía no hay testimonios publicados</h3>
                                <p class="text-muted-custom mb-0">
                                    Los testimonios de nuestros alumnos pasan por revisión antes de publicarse.
                                </p>
                            </div>
                        @else
                            @foreach ($groups as $group)
                                <div class="mb-5" data-aos="fade-up">
                                    <h3 class="tst-group-title text-navy-custom">
                                        <i class="fa fa-folder-open text-warning"></i>
                                        {{ $group['category'] }}
                                        <span class="badge bg-secondary">{{ $group['testimonies']->count() }}</span>
                                    </h3>
                                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                                        @foreach ($group['testimonies'] as $t)
                                            @php
                                                $quote = (string) $t['quote'];
                                                $quoteLimit = 220;
                                                $isLongQuote = mb_strlen($quote) > $quoteLimit;
                                                $quoteShort = $isLongQuote
                                                    ? \Illuminate\Support\Str::substr($quote, 0, $quoteLimit)
                                                    : $quote;
                                                $quoteRest = $isLongQuote
                                                    ? \Illuminate\Support\Str::substr($quote, $quoteLimit)
                                                    : '';
                                            @endphp
                                            <div class="col">
                                                <div class="tst-card bg-card-custom shadow-sm">
                                                    @if ($t['program'])
                                                        <h3 class="tst-card-title">
                                                            {{ \Illuminate\Support\Str::limit($t['program'], 90) }}
                                                        </h3>
                                                    @endif
                                                    @if ($t['cover'] || $t['video'])
                                                        <div class="tst-card-media">
                                                            @if ($t['cover'])
                                                                <img src="{{ $t['cover'] }}"
                                                                    alt="{{ \Illuminate\Support\Str::limit($t['program'], 50) }}"
                                                                    loading="lazy" decoding="async">
                                                            @endif
                                                            @if ($t['video'])
                                                                <span class="tst-video-tag">
                                                                    <i class="fa fa-video-camera"></i> Video
                                                                </span>
                                                                <button type="button" class="tst-play"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#tstVideo{{ $t['id'] }}"
                                                                    title="Ver video testimonio">
                                                                    <i class="fa fa-play"></i>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <div class="tst-stars">
                                                            @for ($i = 1; $i <= 5; $i++)
                                                                <i
                                                                    class="fa fa-star{{ $i <= $t['rating'] ? '' : '-o' }}"></i>
                                                            @endfor
                                                        </div>
                                                        <div class="tst-quote-mark">"</div>
                                                        <p class="tst-text">
                                                            {{ $quoteShort }}@if ($isLongQuote)
                                                                <details class="tst-quote-details"
                                                                    id="tstQuote{{ $t['id'] }}" open>
                                                                    <summary class="tst-quote-summary">
                                                                        <span class="tst-text">{{ $quoteRest }}</span>
                                                                        <span class="tst-read-more tst-read-more-summary">
                                                                            <i class="fa fa-chevron-down"></i> Leer más
                                                                        </span>
                                                                    </summary>
                                                                </details>
                                                            @endif
                                                        </p>
                                                    </div>
                                                    <div class="tst-author">
                                                        <img src="{{ $t['photo'] ?: $t['avatar'] }}"
                                                            alt="{{ $t['author'] }}" class="tst-avatar" loading="lazy" decoding="async">
                                                        <div>
                                                            <p class="tst-name text-navy-custom mb-0">{{ $t['author'] }}
                                                            </p>
                                                            <p class="tst-role text-muted-custom mb-0">{{ $t['role'] }}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            @if ($hasMore)
                                <div class="text-center mt-4" data-aos="fade-up">
                                    <a href="{{ route(
                                        'web_testimonials',
                                        array_filter([
                                            'categoria' => $filters['categoria'],
                                            'curso' => $filters['curso'],
                                            'rating' => $filters['rating'],
                                            'page' => $page + 1,
                                        ]),
                                    ) }}"
                                        class="tst-filter-chip is-active" style="padding: 12px 28px;">
                                        <i class="fa fa-chevron-down"></i> Ver más testimonios
                                    </a>
                                    <p class="text-muted-custom mt-2 mb-0" style="font-size: 0.85rem;">
                                        Mostrando {{ $testimonies->count() }} de {{ $total }} testimonios.
                                    </p>
                                </div>
                            @endif
                        @endif
                    </div>
                </section>

                {{-- ============================================ --}}
                {{-- Modales de video de los testimonios --}}
                {{-- ============================================ --}}
                @php
                    $videoModals = collect();

                    foreach ($testimonies as $t) {
                        if (!empty($t['video'])) {
                            $videoModals->push(['modal_id' => 'tstVideo' . $t['id'], 'data' => $t]);
                        }
                    }

                    if (
                        $featured &&
                        !empty($featured['video']) &&
                        !$testimonies->pluck('id')->contains($featured['id'])
                    ) {
                        $videoModals->push(['modal_id' => 'tstVideoFeatured', 'data' => $featured]);
                    }
                @endphp

                @foreach ($videoModals as $videoModal)
                    <div class="modal fade" id="{{ $videoModal['modal_id'] }}" tabindex="-1"
                        aria-labelledby="{{ $videoModal['modal_id'] }}Label" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title h6" id="{{ $videoModal['modal_id'] }}Label">
                                        {{ $videoModal['data']['author'] }} ·
                                        {{ \Illuminate\Support\Str::limit($videoModal['data']['program'], 70) }}
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Cerrar"></button>
                                </div>
                                <div class="modal-body p-0 bg-black">
                                    <div class="ratio ratio-16x9">
                                        {!! \App\Support\LazyContent::process($videoModal['data']['video']) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- ============================================ --}}
                {{-- 5. CARRUSEL MARQUEE --}}
                {{-- ============================================ --}}
                @if ($testimonies->count() > 0)
                    <section class="tst-section">
                        <div class="container-fluid">
                            <div class="text-center mb-4" data-aos="fade-up">
                                <h2 class="fw-bold text-navy-custom">Palabras que nos impulsan</h2>
                            </div>
                            <div class="tst-marquee-viewport" data-aos="fade-up">
                                <div class="tst-marquee-track">
                                    @php
                                        $miniTestimonials = $testimonies->take(6);
                                        $loopSet = $miniTestimonials->concat($miniTestimonials);
                                    @endphp

                                    @foreach ($loopSet as $t)
                                        <div class="tst-mini-card bg-card-custom shadow-sm">
                                            @if ($t['program'])
                                                <p class="tst-mini-title">
                                                    {{ \Illuminate\Support\Str::limit($t['program'], 45) }}
                                                </p>
                                            @endif
                                            <p class="tst-mini-quote text-muted-custom">
                                                "{{ \Illuminate\Support\Str::limit($t['quote'], 150) }}"
                                            </p>
                                            <div class="tst-mini-author">
                                                <img src="{{ $t['photo'] ?: $t['avatar'] }}" alt="{{ $t['author'] }}"
                                                    class="tst-mini-avatar" loading="lazy" decoding="async">
                                                <div>
                                                    <p class="tst-mini-name text-navy-custom mb-0">{{ $t['author'] }}</p>
                                                    <p class="tst-mini-role text-muted-custom mb-0">
                                                        {{ \Illuminate\Support\Str::limit($t['program'], 40) }}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- ============================================ --}}
                {{-- 6. CTA FINAL --}}
                {{-- ============================================ --}}
                <section class="tst-section pt-0">
                    <div class="container">
                        <div class="tst-cta text-center" data-aos="fade-up">
                            <h2 class="tst-cta-title">Tu historia puede ser la <span>próxima</span></h2>
                            <p class="tst-cta-sub">Más de 1.000 profesionales ya transformaron su carrera con CPA
                                Academy. Empieza hoy la tuya.</p>
                            <div class="tst-cta-actions">
                                <a href="{{ route('web_courses') }}" class="btn-cta-white">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H19v15H6.5A2.5 2.5 0 0 0 4 20.5z"></path>
                                        <path d="M8 7h7"></path>
                                    </svg>
                                    Ver programas
                                </a>
                                <a href="https://wa.link/3aaore" target="_blank" class="btn-cta-wa">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.4 8.7 8.7 0 0 1-3.7-.8L3 21l1.9-5.4a8.3 8.3 0 0 1-.9-3.9A8.4 8.4 0 0 1 12.5 3 8.4 8.4 0 0 1 21 11.5z"></path>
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
        });
    </script>
@endsection
