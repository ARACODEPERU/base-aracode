@props(['blocks' => []])

{{-- Textos base de Configuraciones → Textos base que acompanan a la compra:
     D fechas (con los datos del curso), B vigencia del acceso y A titular. --}}
@if (filled($blocks))
    <style>
        .lnd-notes {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
        }

        .lnd-notes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px 32px;
        }

        .lnd-notes-title {
            color: #002060;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.2px;
            line-height: 1.3;
            margin: 0 0 6px;
        }

        .lnd-notes-text {
            color: #6b7280;
            font-size: 13px;
            line-height: 1.7;
            margin: 0;
        }

        /* El titular es la nota legal: va en letra mas pequena. */
        .lnd-notes-item--legal .lnd-notes-text {
            color: #8a8f9a;
            font-size: 11.5px;
            line-height: 1.65;
        }

        :is(.dark, .dark-only) .lnd-notes {
            background: #1d273a;
            box-shadow: none;
        }

        :is(.dark, .dark-only) .lnd-notes-title {
            color: #f6f7fb;
        }

        :is(.dark, .dark-only) .lnd-notes-text,
        :is(.dark, .dark-only) .lnd-notes-item--legal .lnd-notes-text {
            color: #b4b7c5;
        }
    </style>

    <div class="container-fluid">
        <div class="lnd-notes card border-0 shadow-sm mb-4" data-aos="fade-up">
            <div class="card-body p-4 p-lg-5">
                <div class="lnd-notes-grid">
                    @foreach ($blocks as $block)
                        <div class="lnd-notes-item {{ $block['code'] === 'A' ? 'lnd-notes-item--legal' : '' }}">
                            @if (filled($block['name'] ?? null))
                                <h3 class="lnd-notes-title">{{ $block['name'] }}</h3>
                            @endif
                            <p class="lnd-notes-text">{{ $block['body'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
