@props(['landing'])

@if (filled($landing->study_plan_section ?? null))
    <style>
        .sp-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            margin-bottom: 14px;
            border-radius: 50px;
            background: #fdeaea;
            border: 1px solid #f9d9db;
            color: #c7121b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.2px;
            line-height: 1.2;
        }

        .sp-badge i {
            font-size: 9px;
        }

        .sp-title {
            color: #111111;
            font-size: clamp(1.4rem, 2.2vw, 1.65rem);
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -0.3px;
            max-width: 720px;
            margin: 0 auto 8px;
        }

        .sp-text {
            color: #6b7280;
            font-size: 0.86rem;
            line-height: 1.65;
            max-width: 620px;
            margin: 0 auto;
        }

        .sp-media {
            border-radius: 12px;
            overflow: hidden;
            border: 8px solid #f5f5f5;
            box-shadow: 0 18px 40px rgba(17, 17, 17, 0.12);
            background: #f5f5f5;
        }

        .sp-media img {
            display: block;
            width: 100%;
            height: auto;
            border-radius: 4px;
        }

        .sp-media-tag {
            position: absolute;
            left: 22px;
            bottom: 22px;
            background: #e30613;
            color: #ffffff;
            font-size: 11.5px;
            font-weight: 700;
            padding: 7px 12px;
            border-radius: 6px;
        }

        .sp-item {
            display: flex;
            gap: 14px;
            align-items: flex-start;
            margin-bottom: 22px;
        }

        .sp-item:last-child {
            margin-bottom: 0;
        }

        .sp-num {
            flex-shrink: 0;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: #fdeaea;
            color: #c7121b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 600;
            margin-top: 2px;
        }

        .sp-item-title {
            color: #111111;
            font-size: 15px;
            font-weight: 700;
            line-height: 1.35;
            margin-bottom: 3px;
        }

        .sp-item-text {
            color: #6b7280;
            font-size: 12.5px;
            line-height: 1.55;
            margin-bottom: 0;
        }

        :is(.dark, .dark-only) .sp-title,
        :is(.dark, .dark-only) .sp-item-title {
            color: #f6f7fb;
        }

        :is(.dark, .dark-only) .sp-text,
        :is(.dark, .dark-only) .sp-item-text {
            color: #b4b7c5;
        }
    </style>

    <div class="container-fluid card aos-animate border-0 shadow-sm" data-aos="fade-up">
        <div class="row">
            <div class="col-md-12">
                <div class="card-body p-4 p-lg-5">
                    <!-- Header de Sección -->
                    <div class="text-center mb-5">
                        <span class="sp-badge">
                            <i class="fa-solid fa-list-ul"></i> {{ $landing->study_plan_section['name'] }}
                        </span>
                        <h2 class="sp-title">{{ $landing->study_plan_section['title'] }}</h2>
                        <p class="sp-text">{{ $landing->study_plan_section['description'] }}</p>
                    </div>

                    <div class="row align-items-center g-4 g-lg-5">
                        <!-- Columna de Imagen -->
                        <div class="col-lg-5 mb-4 mb-lg-0" data-aos="fade-right">
                            <div class="position-relative sp-media">
                                <img loading="lazy" decoding="async"
                                    src="{{ asset('storage/' . $landing->study_plan_section['image']) }}"
                                    alt="Temario Especializado">
                                <div class="sp-media-tag shadow-sm">Módulos 100% Actualizados</div>
                            </div>
                        </div>

                        <!-- Columna de Temas -->
                        <div class="col-lg-7" data-aos="fade-left">
                            <div class="ps-lg-4">

                                @foreach ($landing->study_plan_section['items'] ?? [] as $item)
                                    <div class="sp-item">
                                        <span class="sp-num">{{ $loop->iteration }}</span>
                                        <div>
                                            <h5 class="sp-item-title">{{ $item['title'] }}</h5>
                                            <p class="sp-item-text">{{ $item['description'] }}</p>
                                        </div>
                                    </div>
                                @endforeach

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
