@foreach ($sections as $section)
    @php($kind = $section['kind'] ?? '')

    @if ($kind === 'hero' && ($showHero ?? true))
        <header class="legal-hero">
            @if (! empty($section['eyebrow']))
                <span class="legal-hero-eyebrow">{{ $section['eyebrow'] }}</span>
            @endif
            <h1>{{ $section['title'] ?: $document->title }}</h1>
            <p class="legal-date">
                {{ $section['date_text'] ?: ($document->effective_from ? 'Vigente desde el ' . $document->effective_from->format('d/m/Y') : '') }}
            </p>
            @if (! empty($section['body']))
                <div class="legal-lead">{!! $section['body'] !!}</div>
            @endif
        </header>
    @endif
@endforeach

@foreach ($sections as $section)
    @php($kind = $section['kind'] ?? '')

    @if ($kind === 'notice')
        <div class="legal-notice legal-notice-{{ $section['tone'] ?? 'info' }}">
            @if (! empty($section['title']))
                <strong>{{ $section['title'] }}</strong>
            @endif
            {!! $section['body'] ?? '' !!}
        </div>
    @elseif ($kind === 'highlights' || $kind === 'cards')
        <div class="legal-cards">
            @foreach (($section['items'] ?? []) as $item)
                <div class="legal-card-item">
                    @if (! empty($item['value']))
                        <div class="legal-hero-eyebrow" style="color:#002060;background:#eef2f7;border-color:#e2e8f0;">{{ $item['value'] }}</div>
                    @endif
                    @if (! empty($item['title']))
                        <h3>{{ $item['title'] }}</h3>
                    @endif
                    @if (! empty($item['body']))
                        <p>{!! $item['body'] !!}</p>
                    @endif
                    @if (! empty($item['link']))
                        <a href="{{ $item['link'] }}" class="d-inline-block mt-2">{{ $item['label'] ?: 'Ver más' }}</a>
                    @endif
                </div>
            @endforeach
        </div>
    @elseif ($kind === 'rich_text')
        <div class="legal-card mb-4">
            @if (! empty($section['title']))
                <h2 style="font-size:1.12rem;color:#002060;font-weight:700;margin-bottom:12px;">{{ $section['title'] }}</h2>
            @endif
            {!! $section['body'] ?? '' !!}
        </div>
    @elseif ($kind === 'legal_sections')
        @php($items = array_values($section['items'] ?? []))

        <div class="row gy-4">
            @if (($design['show_index'] ?? true) && count($items) > 1)
                <div class="col-lg-3">
                    <nav class="legal-index" aria-label="Índice del documento">
                        <h2>Contenido</h2>
                        <ol>
                            @foreach ($items as $index => $item)
                                <li><a href="#clausula-{{ $index + 1 }}">{{ $item['title'] ?? ('Sección ' . ($index + 1)) }}</a></li>
                            @endforeach
                        </ol>
                    </nav>
                </div>
            @endif

            <div class="{{ ($design['show_index'] ?? true) && count($items) > 1 ? 'col-lg-9' : 'col-12' }}">
                <div class="legal-card">
                    @if (! empty($section['title']))
                        <h2 style="font-size:1.2rem;color:#002060;font-weight:700;margin-bottom:18px;">{{ $section['title'] }}</h2>
                    @endif

                    @foreach ($items as $index => $item)
                        <section class="legal-clause" id="clausula-{{ $index + 1 }}">
                            @if (! empty($item['title']))
                                <h2>{{ $item['title'] }}</h2>
                            @endif
                            {!! $item['body'] ?? '' !!}
                        </section>
                    @endforeach
                </div>
            </div>
        </div>
    @elseif ($kind === 'contact')
        <div class="legal-card mb-4">
            @if (! empty($section['title']))
                <h2 style="font-size:1.12rem;color:#002060;font-weight:700;margin-bottom:12px;">{{ $section['title'] }}</h2>
            @endif
            @foreach (($section['items'] ?? []) as $item)
                <p style="margin-bottom:8px;">
                    @if (! empty($item['title']))
                        <strong>{{ $item['title'] }}</strong>
                    @endif
                    {!! $item['body'] ?? '' !!}
                    @if (! empty($item['link']))
                        <a href="{{ $item['link'] }}">{{ $item['label'] ?: $item['link'] }}</a>
                    @endif
                </p>
            @endforeach
        </div>
    @elseif ($kind === 'cta')
        <div class="legal-card text-center">
            @if (! empty($section['title']))
                <h2 style="font-size:1.12rem;color:#002060;font-weight:700;margin-bottom:10px;">{{ $section['title'] }}</h2>
            @endif
            {!! $section['body'] ?? '' !!}
            @if (! empty($section['button_text']) && ! empty($section['button_link']))
                <a href="{{ $section['button_link'] }}" class="btn btn-primary mt-3">{{ $section['button_text'] }}</a>
            @endif
        </div>
    @endif
@endforeach
