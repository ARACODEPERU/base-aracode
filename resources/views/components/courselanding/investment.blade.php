@props(['landing', 'onliItemId' => null, 'blocks' => []])

@php
    $investmentItems = $landing->investment_section['items'] ?? [];
    $investmentFirstPrice = isset($investmentItems[0]['price_now'])
        ? (float) $investmentItems[0]['price_now']
        : (float) ($landing->course->price ?? 0);
    $esCursoGratis = $investmentFirstPrice <= 0;
    $investmentFirstVisible = filled($investmentItems[0] ?? null)
        && ($investmentItems[0]['price_before_visible'] ?? false);
    $gratisCourseName = $landing->course->description ?? $landing->course->name ?? 'Curso';
    $gratisCourseImage = $landing->course->image ?? '';
    $gratisCourseId = $onliItemId ?? 0;
    // Recuadro "Antes de inscribirte": fechas (D) y vigencia del acceso (B).
    $beforeBlocks = collect($blocks)
        ->filter(fn ($block) => in_array($block['code'] ?? null, ['D', 'B'], true))
        ->sortBy(fn ($block) => array_search($block['code'], ['D', 'B'], true))
        ->values();
@endphp

<style>
        .text-navy-custom {
            color: #002060 !important;
        }

        :is(.dark, .dark-only) .text-navy-custom {
            color: #f6f7fb !important;
        }

        .bg-item-custom {
            background-color: #ffffff !important;
        }

        :is(.dark, .dark-only) .bg-item-custom {
            background-color: #1d273a !important;
            border-color: #374558 !important;
        }

        /* ===== Sección Inversión: bloque oscuro con retícula ===== */
        .iv-section {
            position: relative;
            background-color: #1d1d1b;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 48px 48px;
            border-radius: 16px;
            padding: 52px 18px 58px;
            overflow: hidden;
        }

        .iv-header {
            text-align: center;
            margin-bottom: 34px;
        }

        .iv-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #fdeaea;
            border: 1px solid #f9d9db;
            color: #c7121b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.2px;
            line-height: 1;
            padding: 7px 14px;
            border-radius: 999px;
            margin-bottom: 18px;
        }

        .iv-badge svg {
            width: 12px;
            height: 12px;
            fill: currentColor;
            flex-shrink: 0;
        }

        .iv-title {
            font-size: 34px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -0.3px;
            color: #ffffff;
            text-transform: none;
            margin: 0 0 10px;
        }

        .iv-text {
            font-size: 14px;
            line-height: 1.65;
            color: #b4b7c5;
            max-width: 720px;
            margin: 0 auto;
        }

        .iv-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 380px));
            justify-content: center;
            gap: 24px;
            align-items: stretch;
        }

        @media (max-width: 820px) {
            .iv-grid { grid-template-columns: minmax(0, 400px); }
            .iv-title { font-size: 28px; }
        }

        .iv-card {
            display: flex;
            flex-direction: column;
            height: 100%;
            background: #ffffff;
            border: 0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
        }

        .iv-card-head {
            background: #c7121b;
            padding: 18px 20px 16px;
            text-align: left;
        }

        .iv-card--corporate .iv-card-head {
            background: #111111;
        }

        .iv-card-tag {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            color: #c7121b;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.2px;
            line-height: 1;
            padding: 5px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        .iv-card--corporate .iv-card-tag {
            color: #111111;
        }

        .iv-card-title {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.3;
            color: #ffffff;
            text-transform: none;
            margin: 0 0 4px;
        }

        .iv-card-sub {
            font-size: 11.5px;
            line-height: 1.4;
            color: rgba(255, 255, 255, 0.88);
            margin: 0;
        }

        .iv-card-body {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 22px 20px;
        }

        .iv-price {
            display: flex;
            align-items: baseline;
            justify-content: center;
            flex-wrap: wrap;
            gap: 4px;
            margin-bottom: 4px;
        }

        .iv-price-cur {
            font-size: 20px;
            font-weight: 700;
            color: #c7121b;
            line-height: 1;
        }

        .iv-price-num {
            font-size: 42px;
            font-weight: 800;
            color: #111111;
            line-height: 1;
            letter-spacing: -1px;
        }

        .iv-price-note {
            font-size: 11.5px;
            font-weight: 600;
            color: #c7121b;
        }

        .iv-price-before {
            text-align: center;
            color: #9ca3af;
            margin-bottom: 18px;
            font-size: 11.5px;
        }

        .iv-price-before del {
            font-size: 17px;
            font-weight: 600;
        }

        .iv-before {
            background: #f6f7f9;
            border: 1px solid #e6e8ec;
            border-radius: 10px;
            padding: 12px 14px;
            margin: 0 0 16px;
            text-align: left;
        }

        .iv-before-title {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.3;
            color: #111111;
            margin: 0 0 8px;
        }

        .iv-before-title i {
            color: #c7121b;
            font-size: 11px;
        }

        .iv-before-item + .iv-before-item {
            border-top: 1px solid #e6e8ec;
            margin-top: 8px;
            padding-top: 8px;
        }

        .iv-before-label {
            display: block;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #c7121b;
            margin-bottom: 2px;
        }

        .iv-before-text {
            font-size: 11.5px;
            line-height: 1.55;
            color: #4b5563;
            margin: 0;
        }

        .iv-features {
            list-style: none;
            padding: 0;
            margin: 0 0 18px;
            text-align: left;
        }

        .iv-features li {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.5;
            color: #4b5563;
            margin-bottom: 8px;
        }

        .iv-features li i {
            color: #c7121b;
            font-size: 11px;
            margin-top: 4px;
        }

        .iv-card--corporate .iv-features li i {
            color: #111111;
        }

        /* Tarjeta corporativa: precio y beneficios centrados en el alto disponible */
        .iv-card--corporate .iv-card-body {
            padding: 26px 22px 22px;
        }

        .iv-corp-main {
            margin: auto 0;
        }

        .iv-card--corporate .iv-price {
            padding-bottom: 18px;
            margin-bottom: 18px;
            border-bottom: 1px solid #eceef2;
        }

        .iv-features--corp {
            display: grid;
            gap: 8px;
            margin: 0;
        }

        .iv-features--corp li {
            background: #f6f7f9;
            border: 1px solid #eceef2;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 0;
            color: #1f2937;
        }

        .iv-actions--corp {
            margin-top: 0;
            padding-top: 18px;
        }

        .iv-btn-corp {
            background: #111111;
            border-color: #111111;
            color: #ffffff !important;
        }

        .iv-btn-corp:hover {
            background: #c7121b;
            border-color: #c7121b;
            color: #ffffff !important;
        }

        .iv-actions {
            display: grid;
            gap: 10px;
            margin-top: auto;
        }

        .iv-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 12.5px;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }

        .iv-btn-primary {
            background: #c7121b;
            border-color: #c7121b;
            color: #ffffff !important;
            box-shadow: 0 8px 18px rgba(199, 18, 27, 0.22);
        }

        .iv-btn-primary:hover {
            background: #a70f17;
            border-color: #a70f17;
            color: #ffffff !important;
        }

        .iv-btn-outline {
            background: #ffffff;
            border-color: #d7d7d9;
            color: #111111 !important;
        }

        .iv-btn-outline:hover {
            background: #111111;
            border-color: #111111;
            color: #ffffff !important;
        }

        .iv-free {
            text-align: center;
            margin-bottom: 34px;
        }

        .iv-free .iv-btn {
            width: auto;
            min-width: 280px;
        }

        .iv-free-note {
            font-size: 12.5px;
            color: #b4b7c5;
            margin: 12px 0 0;
        }
    </style>

@if (filled($landing->investment_section ?? null))
    <div class="container-fluid aos-animate mt-5" data-aos="fade-up">
        <div class="iv-section">
            <div class="iv-header">
                <span class="iv-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" aria-hidden="true">
                        <path
                            d="M64 64C28.7 64 0 92.7 0 128L0 384c0 35.3 28.7 64 64 64l384 0c35.3 0 64-28.7 64-64l0-256c0-35.3-28.7-64-64-64L64 64zm192 96a96 96 0 1 1 0 192 96 96 0 1 1 0-192zm192 24c0 4.4-3.6 8.1-8 7.5-29-3.6-51.9-26.6-55.5-55.5-.5-4.4 3.1-8 7.5-8l48 0c4.4 0 8 3.6 8 8l0 48zM64 328c0-4.4 3.6-8.1 8-7.5 29 3.6 51.9 26.6 55.5 55.5 .5 4.4-3.1 8-7.5 8l-48 0c-4.4 0-8-3.6-8-8l0-48zm8-136.5c-4.4 .5-8-3.1-8-7.5l0-48c0-4.4 3.6-8 8-8l48 0c4.4 0 8.1 3.6 7.5 8-3.6 29-26.6 51.9-55.5 55.5zm368 129c4.4-.5 8 3.1 8 7.5l0 48c0 4.4-3.6 8-8 8l-48 0c-4.4 0-8.1-3.6-7.5-8 3.6-29 26.6-51.9 55.5-55.5z" />
                    </svg>
                    <span>{{ $landing->investment_section['name'] }}</span>
                </span>

                <h2 class="iv-title">{{ $landing->investment_section['title'] }}</h2>

                <p class="iv-text">{{ $landing->investment_section['description'] }}</p>
            </div>

            @if ($esCursoGratis && !$investmentFirstVisible)
                <div class="iv-free" data-aos="zoom-in">
                    <a href="javascript:void(0)"
                        onclick='inscribirmeGratis({ id: {{ $gratisCourseId }}, nombre: @json($gratisCourseName), precio: 0, image: @json($gratisCourseImage) })'
                        class="iv-btn iv-btn-primary">
                        <i class="fa fa-check-circle"></i> Inscribirme Gratis
                    </a>
                    <p class="iv-free-note">
                        Este curso es gratuito. Te llevaremos al carrito para completar tu inscripción sin costo.
                    </p>
                </div>
            @endif

            <div class="iv-grid">
                <!-- Plan Regular (Pronto pago)  [0] -->
                @if (filled($landing->investment_section['items'][0] ?? null))
                    @if ($landing->investment_section['items'][0]['price_before_visible'])
                        @php $item = $landing->investment_section['items'][0]; @endphp
                        <div data-aos="zoom-in" data-aos-delay="200">
                            <div class="iv-card">
                                <div class="iv-card-head">
                                    <span class="iv-card-tag">{{ $item['tag'] }}</span>
                                    <h4 class="iv-card-title">{{ $item['title'] }}</h4>
                                    <p class="iv-card-sub">La más recomendada</p>
                                </div>
                                <div class="iv-card-body">
                                    <div class="iv-price">
                                        @if ((float) ($item['price_now'] ?? 0) <= 0)
                                            <span class="iv-price-num">Gratis</span>
                                        @else
                                            <span class="iv-price-cur">S/</span>
                                            <span class="iv-price-num">{{ $item['price_now'] }}</span>
                                            <span class="iv-price-note">/
                                                {{ $item['price_now_text'] ?? '' }}</span>
                                        @endif
                                    </div>

                                    <div class="iv-price-before"
                                        @if ((float) ($item['price_now'] ?? 0) <= 0) style="display:none;" @endif>
                                        <del>S/ {{ $item['price_before'] }}</del>
                                        <span>/ {{ $item['price_before_text'] ?? '' }}</span>
                                    </div>

                                    <ul class="iv-features">
                                        @if (filled($item['features'] ?? null))
                                            @foreach ($item['features'] as $feature)
                                                <li><i class="fa-solid fa-check"></i><span>{{ $feature }}</span></li>
                                            @endforeach
                                        @endif
                                    </ul>

                                    @if ($beforeBlocks->isNotEmpty())
                                        <div class="iv-before">
                                            <p class="iv-before-title">
                                                <i class="fa-solid fa-circle-info"></i>
                                                <span>Antes de inscribirte</span>
                                            </p>
                                            @foreach ($beforeBlocks as $block)
                                                <div class="iv-before-item">
                                                    @if (filled($block['name'] ?? null))
                                                        <span class="iv-before-label">{{ $block['name'] }}</span>
                                                    @endif
                                                    <p class="iv-before-text">{{ $block['body'] }}</p>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="iv-actions">
                                        @if ($esCursoGratis)
                                            <a href="javascript:void(0)"
                                                onclick='inscribirmeGratis({ id: {{ $gratisCourseId }}, nombre: @json($gratisCourseName), precio: 0, image: @json($gratisCourseImage) })'
                                                class="iv-btn iv-btn-primary">
                                                <i class="fa fa-check-circle"></i> Inscribirme Gratis
                                            </a>
                                        @else
                                            <a href="javascript:void(0)" onclick="procederInscripcion()"
                                                class="iv-btn iv-btn-primary">
                                                <i class="fa fa-shopping-cart"></i> Inscribirse ahora
                                            </a>
                                        @endif
                                        <button type="button" data-bs-toggle="modal"
                                            data-bs-target="#modalFinanciamiento" class="iv-btn iv-btn-outline">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="14"
                                                height="14" style="flex-shrink: 0; fill: currentColor;">
                                                <path
                                                    d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z" />
                                            </svg>
                                            <span>Resolver mis consultas</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif

                <!-- Plan Corporativo -->
                @if (filled($landing->investment_section['items'][1] ?? null))
                    @if ($landing->investment_section['items'][1]['price_before_visible'])
                        @php $item = $landing->investment_section['items'][1]; @endphp
                        <div data-aos="zoom-in" data-aos-delay="300">
                            <div class="iv-card iv-card--corporate">
                                <div class="iv-card-head">
                                    <h4 class="iv-card-title">{{ $item['tag'] }}</h4>
                                    <p class="iv-card-sub">{{ $item['title'] }}</p>
                                </div>
                                <div class="iv-card-body">
                                    <div class="iv-corp-main">
                                        <div class="iv-price">
                                            @if ((float) ($item['price_now'] ?? 0) <= 0)
                                                <span class="iv-price-num">Gratis</span>
                                            @else
                                                <span class="iv-price-cur">S/</span>
                                                <span class="iv-price-num">{{ $item['price_now'] }}</span>
                                                <span class="iv-price-note">/
                                                    {{ $item['price_now_text'] ?? '' }}</span>
                                            @endif
                                        </div>

                                        <ul class="iv-features iv-features--corp">
                                            @if (filled($item['features'] ?? null))
                                                @foreach ($item['features'] as $feature)
                                                    <li><i class="fa-solid fa-check"></i><span>{{ $feature }}</span></li>
                                                @endforeach
                                            @endif
                                        </ul>
                                    </div>

                                    <div class="iv-actions iv-actions--corp">
                                        <a href="{{ $landing->corporate_contact_link ?? '#pageContactForm' }}"
                                            target="_blank" class="iv-btn iv-btn-corp">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="14"
                                                height="14" style="flex-shrink: 0; fill: currentColor;">
                                                <path
                                                    d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z" />
                                            </svg>
                                            <span>Contactar con un Asesor</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@elseif ($esCursoGratis)
    <div class="container-fluid aos-animate mt-5" data-aos="fade-up">
        <div class="iv-section">
            <div class="iv-header">
                <h2 class="iv-title">Inscríbete gratis</h2>
                <p class="iv-text">
                    Este curso es gratuito. Agrégalo a tu carrito y completa tu inscripción sin costo.
                </p>
            </div>
            <div class="iv-free">
                <a href="javascript:void(0)"
                    onclick='inscribirmeGratis({ id: {{ $gratisCourseId }}, nombre: @json($gratisCourseName), precio: 0, image: @json($gratisCourseImage) })'
                    class="iv-btn iv-btn-primary">
                    <i class="fa fa-check-circle"></i> Inscribirme Gratis
                </a>
            </div>
        </div>
    </div>
@endif

{{-- Modal de Financiamiento --}}
<style>
    #modalFinanciamiento {
        background-color: #c7121b;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.35) 2px, transparent 2px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.35) 2px, transparent 2px);
        background-size: 50px 50px;
        height: 100vh !important;
    }

    #modalFinanciamiento .mf-dialog {
        max-width: 420px !important;
    }

    .mf-card {
        background: #ffffff !important;
        border-radius: 14px !important;
        border: 0 !important;
        overflow: hidden;
    }

    .mf-card .modal-header {
        padding: 16px 20px 0 !important;
    }

    .mf-card .modal-body {
        padding: 0 22px 24px !important;
    }

    .mf-title {
        font-size: 20px;
        font-weight: 700;
        line-height: 1.3;
        color: #111111;
        text-transform: none;
        margin: 0 0 10px;
    }

    .mf-text {
        font-size: 12.5px;
        line-height: 1.65;
        color: #6b7280;
        margin: 0 auto;
        max-width: 390px;
    }

    .mf-card .form-label {
        font-size: 11.5px;
        font-weight: 700;
        color: #111111 !important;
        margin-bottom: 6px;
    }

    .mf-card .input-group {
        background: #f4f4f5;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: none !important;
    }

    .mf-card .input-group-text {
        background: #f4f4f5 !important;
        border: 0 !important;
        color: #c7121b !important;
        padding: 0 4px 0 12px;
        font-size: 12px;
    }

    .mf-card .input-group-text .text-muted {
        color: #c7121b !important;
    }

    .mf-card .form-control,
    .mf-card .form-select {
        background: #f4f4f5 !important;
        border: 0 !important;
        border-radius: 8px !important;
        font-size: 12.5px;
        color: #111111 !important;
        box-shadow: none !important;
        padding: 9px 12px;
    }

    .mf-card .form-control::placeholder {
        color: #9ca3af;
        opacity: 1;
    }

    .mf-card .form-control:focus,
    .mf-card .form-select:focus {
        background: #efeff1 !important;
        box-shadow: 0 0 0 2px rgba(199, 18, 27, 0.15) !important;
    }

    .mf-note {
        font-size: 11px;
        color: #9ca3af;
        text-align: center;
        margin: 16px 0 14px;
    }

    .mf-note i {
        font-size: 10px;
        margin-right: 4px;
    }

    .mf-submit {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        background: #c7121b;
        border: 0;
        border-radius: 8px;
        color: #ffffff !important;
        font-size: 13px;
        font-weight: 700;
        padding: 13px 16px;
        box-shadow: 0 8px 18px rgba(199, 18, 27, 0.22);
        transition: background 0.2s ease;
    }

    .mf-submit:hover,
    .mf-submit:focus {
        background: #a70f17;
        color: #ffffff !important;
    }

    .mf-submit svg {
        fill: currentColor;
        flex-shrink: 0;
    }
</style>

<div class="modal fade" id="modalFinanciamiento" tabindex="-1" aria-labelledby="modalFinanciamientoLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mf-dialog">
        <div class="modal-content mf-card border-0 shadow-lg rounded-4 bg-item-custom">
            <div class="modal-header border-0">
                <button type="button" class="btn-close dark:btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-4 text-center">
                    <h2 class="mf-title">
                        Estás muy cerca de asegurar tu vacante
                    </h2>
                    <p class="mf-text">
                        Completa tus datos y un asesor de CPA Academy se comunicará contigo por WhatsApp para
                        resolver tus consultas y ayudarte a acceder a la Preventa Exclusiva.
                    </p>
                </div>
                <form id="modalContactForm">
                    @csrf
                    <input type="hidden" name="flow_id" value="{{ $landing->flow_id ?? null }}">
                    <input type="hidden" name="subject" value="{{ $landing->course->description ?? 'Curso' }}">
                    <input type="hidden" name="message" value="Desde Landing - Modal Financiamiento">

                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy-custom">Nombres y Apellidos</label>
                        <div class="input-group shadow-sm">
                            <span
                                class="input-group-text bg-gray-50 dark:bg-gray-700 border-end-0 text-muted dark:text-gray-400"><i
                                    class="fa-solid fa-user"></i></span>
                            <input type="text" name="full_name"
                                class="form-control border-start-0 ps-0 dark:bg-gray-700 dark:text-white dark:border-gray-600 bg-white"
                                placeholder="Ingresa tu nombre completo" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-navy-custom">País</label>
                            <div class="input-group shadow-sm">
                                <span class="input-group-text bg-white dark:bg-gray-700 border-end-0"><i
                                        class="fa fa-flag text-muted"></i></span>
                                <select name="country_phone" id="modalCountryPhoneSelect"
                                    class="form-select border-start-0 ps-0 dark:bg-gray-700 dark:text-white dark:border-gray-600 bg-white"
                                    required>
                                    <option value="+51" data-code="pe" selected>Perú (+51)</option>
                                    <option value="+54" data-code="ar">Argentina (+54)</option>
                                    <option value="+591" data-code="bo">Bolivia (+591)</option>
                                    <option value="+56" data-code="cl">Chile (+56)</option>
                                    <option value="+57" data-code="co">Colombia (+57)</option>
                                    <option value="+593" data-code="ec">Ecuador (+593)</option>
                                    <option value="+52" data-code="mx">México (+52)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-navy-custom">WhatsApp</label>
                            <div class="input-group shadow-sm">
                                <span
                                    class="input-group-text bg-gray-50 dark:bg-gray-700 border-end-0 text-gray-600 dark:text-gray-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"
                                        style="width: 16px; height: 16px;" fill="currentColor" class="opacity-75">
                                        <path
                                            d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z" />
                                    </svg>
                                </span>
                                <input type="text" name="phone"
                                    class="form-control border-start-0 ps-0 dark:bg-gray-700 dark:text-white dark:border-gray-600 bg-white"
                                    placeholder="955 555 555" inputmode="numeric" pattern="[0-9]*" minlength="8"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy-custom">Correo Electrónico</label>
                        <div class="input-group shadow-sm">
                            <span
                                class="input-group-text bg-gray-50 dark:bg-gray-700 border-end-0 text-muted dark:text-gray-400"><i
                                    class="fa-solid fa-envelope"></i></span>
                            <input type="email" name="email"
                                class="form-control border-start-0 ps-0 dark:bg-gray-700 dark:text-white dark:border-gray-600 bg-white"
                                placeholder="ejemplo@correo.com" required>
                        </div>
                    </div>
                    <p class="mf-note mb-3"><i class="fa-solid fa-lock"></i> Tu información será tratada de forma
                        confidencial.</p>

                    <x-form-consent class="mb-3" />

                    <button type="submit" id="submitModalContactButton" class="mf-submit">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="20" height="20"
                            style="flex-shrink: 0; fill: currentColor;">
                            <path
                                d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z" />
                        </svg>
                        <span>Resolver mis últimas consultas</span>
                    </button>
                    <div id="messageModalContact" class="mt-3"></div>
                </form>
            </div>
        </div>
    </div>
</div>
