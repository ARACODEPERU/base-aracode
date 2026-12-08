@props(['landing', 'colors'])

@if (filled($landing->results_section ?? null))
    @php
        $palette = filled($colors) ? (array) $colors : ['#ff010b', '#575555'];
    @endphp

    <style>
        /* Asegurar renderizado de iconos Font Awesome 6 */
        .fa-solid, .fas {
            font-family: "Font Awesome 6 Free" !important;
            font-weight: 900 !important;
        }

        .rs-header { margin-bottom: 34px; }

        .rs-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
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

        .rs-title {
            font-size: 30px;
            font-weight: 700;
            line-height: 1.2;
            color: #111111;
            text-transform: none;
            letter-spacing: normal;
            margin: 0 0 10px;
        }

        .rs-text {
            font-size: 13.8px;
            line-height: 1.65;
            color: #6b7280;
            max-width: 720px;
            margin: 0 auto;
        }

        .rs-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 22px;
            align-items: stretch;
        }

        @media (max-width: 1199.98px) {
            .rs-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 991.98px) {
            .rs-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575.98px) {
            .rs-grid { grid-template-columns: 1fr; }
        }

        .rs-card {
            position: relative;
            height: 100%;
            background: #ffffff;
            border: 1px solid #ececec;
            border-top: 4px solid var(--rs-accent, #ff010b);
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            padding: 26px 20px 26px;
            text-align: center;
            transition: transform 0.35s ease, box-shadow 0.35s ease;
        }

        .rs-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.09);
        }

        .rs-glow {
            position: absolute;
            top: -42px;
            right: -34px;
            width: 130px;
            height: 130px;
            border-radius: 50%;
            opacity: 0.1;
            pointer-events: none;
        }

        .rs-icon {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 62px;
            height: 62px;
            margin: 8px auto 18px;
            border-radius: 50%;
            background: #ffffff;
            border: 1px solid #f1f1f1;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        }

        .rs-icon i { font-size: 1.45rem; }

        .rs-card-title {
            position: relative;
            font-size: 15px;
            font-weight: 700;
            line-height: 1.35;
            color: #111111;
            text-transform: none;
            margin: 0 0 8px;
        }

        .rs-card-text {
            position: relative;
            font-size: 12.5px;
            line-height: 1.65;
            color: #6b7280;
            margin: 0;
        }

        :is(.dark, .dark-only) .rs-title { color: #f6f7fb; }
        :is(.dark, .dark-only) .rs-text { color: #b4b7c5; }
        :is(.dark, .dark-only) .rs-card { background: #1d273a; border-color: #374558; }
        :is(.dark, .dark-only) .rs-icon { background: #1d273a; border-color: #374558; }
        :is(.dark, .dark-only) .rs-card-title { color: #f6f7fb; }
        :is(.dark, .dark-only) .rs-card-text { color: #cbd5e1; }
    </style>

    <div class="container-fluid card border-0 shadow-sm">
        <div class="row">
            <div class="col-md-12">
                <div class="card-body p-4 p-lg-5">
                    <div class="text-center rs-header">
                        <span class="rs-badge">
                            <i class="fa-solid fa-circle-check"></i> {{ $landing->results_section['name'] }}
                        </span>
                        <h2 class="rs-title">{{ $landing->results_section['title'] }}</h2>
                        <p class="rs-text">{{ $landing->results_section['description'] }}</p>
                    </div>

                    @if (filled($landing->results_section['items'] ?? null))
                        <div class="rs-grid">
                            @foreach ($landing->results_section['items'] as $item)
                                @php $accent = $palette[$loop->index % count($palette)]; @endphp
                                <div class="rs-card" style="--rs-accent: {{ $accent }};" data-aos="fade-up"
                                    data-aos-delay="{{ 100 * ($loop->index + 1) }}">

                                    {{-- Círculo decorativo de fondo --}}
                                    <span class="rs-glow" style="background-color: {{ $accent }};"></span>

                                    <span class="rs-icon">
                                        <i class="fa-solid fa-{{ str_replace('fa-', '', $item['icon']) }}"
                                            style="color: {{ $accent }};"></i>
                                    </span>

                                    <h4 class="rs-card-title">{{ $item['title'] }}</h4>
                                    <p class="rs-card-text">{{ $item['description'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
