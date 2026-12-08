@props(['landing', 'durationFaq' => null])

@php
    $faqSection = $landing->faq_section ?? null;

    // Pregunta fija de la landing: la respuesta se calcula con la duracion del curso
    // y sus sesiones en vivo, no se guarda en faq_section. Va siempre arriba.
    $faqs = [];

    if (filled($durationFaq['answer'] ?? null)) {
        $faqs[] = [
            'question' => $durationFaq['question'],
            'answer' => $durationFaq['answer'],
        ];
    }

    foreach ($faqSection['items'] ?? [] as $faq) {
        if (! (bool) ($faq['visible'] ?? false)) {
            continue;
        }

        $faqs[] = [
            'question' => $faq['question'] ?? '',
            'answer' => $faq['answer'] ?? '',
        ];
    }
@endphp

@if (filled($faqSection) || filled($faqs))
    <style>
        .fq-section {
            background: transparent;
            padding: 0;
        }

        .fq-header {
            text-align: center;
            margin-bottom: 34px;
        }

        .fq-badge {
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

        .fq-badge i {
            font-size: 11px;
        }

        .fq-title {
            font-size: 30px;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: normal;
            color: #111111;
            text-transform: none;
            margin: 0 0 10px;
        }

        .fq-text {
            font-size: 13.8px;
            line-height: 1.65;
            color: #6b7280;
            max-width: 720px;
            margin: 0 auto;
        }

        .fq-list {
            max-width: 880px;
            margin: 0 auto;
        }

        .fq-item {
            background: #ffffff;
            border: 1px solid #ececec;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            overflow: hidden;
            margin-bottom: 14px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .fq-item:hover {
            border-color: #dedee0;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.07);
        }

        .fq-question {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 18px;
            cursor: pointer;
            font-size: 13.5px;
            font-weight: 700;
            line-height: 1.4;
            color: #111111;
            background: #ffffff;
        }

        .fq-question i {
            color: #111111;
            font-size: 11px;
            transition: transform 0.3s ease;
        }

        .fq-answer {
            display: none;
            padding: 0 18px 16px;
            font-size: 13px;
            line-height: 1.7;
            color: #6b7280;
            background: #ffffff;
        }

        .fq-help {
            max-width: 880px;
            margin: 26px auto 0;
            padding: 26px 22px;
            text-align: center;
            background: #ffffff;
            border: 1px solid #efeff1;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }

        .fq-help-title {
            font-size: 17px;
            font-weight: 700;
            color: #111111;
            margin: 0 0 14px;
        }

        .fq-help-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #fdeaea;
            border: 1px solid #fbdcdd;
            color: #c7121b !important;
            border-radius: 999px;
            padding: 12px 24px;
            font-size: 12.5px;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            box-shadow: none;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .fq-help-btn:hover {
            background: #fbdcdc;
            border-color: #f7cbcd;
            color: #a70f17 !important;
        }

        .fq-help-btn svg {
            width: 13px;
            height: 13px;
            fill: currentColor;
            flex-shrink: 0;
        }

        :is(.dark, .dark-only) .fq-help-btn {
            background: rgba(199, 18, 27, 0.16);
            border-color: rgba(199, 18, 27, 0.35);
            color: #ff8f8f !important;
        }

        :is(.dark, .dark-only) .fq-title,
        :is(.dark, .dark-only) .fq-question,
        :is(.dark, .dark-only) .fq-help-title {
            color: #f6f7fb;
        }

        :is(.dark, .dark-only) .fq-text,
        :is(.dark, .dark-only) .fq-answer {
            color: #b4b7c5;
        }

        :is(.dark, .dark-only) .fq-item,
        :is(.dark, .dark-only) .fq-question,
        :is(.dark, .dark-only) .fq-answer,
        :is(.dark, .dark-only) .fq-help {
            background: #1d273a;
            border-color: #374558;
        }

        :is(.dark, .dark-only) .fq-question i {
            color: #f6f7fb;
        }
    </style>

    <div class="container-fluid fq-section aos-animate mt-5" data-aos="fade-up">
        <div class="fq-header">
            <span class="fq-badge">
                <i class="fa fa-magic"></i> {{ $faqSection['name'] ?? 'Preguntas Frecuentes' }}
            </span>
            @if (filled($faqSection['title'] ?? null))
                <h2 class="fq-title">{{ $faqSection['title'] }}</h2>
            @endif
            @if (filled($faqSection['description'] ?? null))
                <p class="fq-text">{{ $faqSection['description'] }}</p>
            @endif
        </div>

        <div class="faq-manual fq-list" id="faqManual">
            @foreach ($faqs as $faq)
                <div class="fq-item" onmouseenter="toggleFaq({{ $loop->index }})"
                    onmouseleave="toggleFaq({{ $loop->index }})">
                    <div class="fq-question">
                        <span>{{ $faq['question'] }}</span>
                        <i id="faq-icon-{{ $loop->index }}" class="fa fa-chevron-down"></i>
                    </div>
                    <div id="faq-answer-{{ $loop->index }}" class="fq-answer">
                        {!! \App\Support\LazyContent::process($faq['answer']) !!}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="fq-help">
            <p class="fq-help-title">¿Aún tienes dudas específicas?</p>
            <a href="{{ $landing->whatsapp_link }}" class="fq-help-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" aria-hidden="true">
                    <path
                        d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z" />
                </svg>
                Hablar con un Asesor
            </a>
        </div>
    </div>

    <script>
        function toggleFaq(index) {
            const answer = document.getElementById(`faq-answer-${index}`);
            const icon = document.getElementById(`faq-icon-${index}`);
            if (answer.style.display === "none" || answer.style.display === "") {
                answer.style.display = "block";
                icon.style.transform = "rotate(180deg)";
            } else {
                answer.style.display = "none";
                icon.style.transform = "rotate(0deg)";
            }
        }
    </script>
@endif
