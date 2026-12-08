<style>
    .tch-hero {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background-color: #c7121b;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
        background-size: 62px 62px;
        color: #ffffff;
        padding: 32px 40px 36px;
    }
    .tch-hero-inner {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 24px;
    }
    .tch-hero-copy {
        position: relative;
        z-index: 2;
        flex: 1 1 auto;
        max-width: 620px;
    }
    .tch-hero-crumb {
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
    .tch-hero-crumb a {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: inherit;
        text-decoration: none;
    }
    .tch-hero-crumb a:hover { color: #ffffff; }
    .tch-hero-crumb svg { width: 11px; height: 11px; fill: currentColor; flex: 0 0 auto; }
    .tch-hero-crumb .tch-hero-sep { color: rgba(255, 255, 255, 0.75); font-weight: 600; }
    .tch-hero-title {
        margin: 22px 0 16px;
        max-width: 500px;
        font-size: clamp(1.85rem, 4.4vw, 3.25rem);
        font-weight: 700;
        line-height: 1.06;
        letter-spacing: -0.025em;
        color: #ffffff;
    }
    .tch-hero-text {
        margin: 0;
        max-width: 500px;
        font-size: 13.5px;
        line-height: 1.65;
        font-weight: 600;
        color: #ffffff;
    }
    .tch-hero-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px 28px;
        margin-top: 26px;
    }
    .tch-hero-meta span {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        font-weight: 700;
        color: rgba(255, 255, 255, 0.95);
    }
    .tch-hero-meta svg { width: 14px; height: 14px; fill: currentColor; flex: 0 0 auto; }

    .tch-hero-cloud {
        position: relative;
        flex: 0 0 420px;
        width: 420px;
        height: 300px;
        z-index: 1;
    }
    .tch-av {
        position: absolute;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        background: #ffffff;
        padding: 4px;
        box-shadow: 0 12px 26px rgba(0, 0, 0, 0.22);
        overflow: hidden;
    }
    .tch-av { display: flex; align-items: center; justify-content: center; }
    .tch-av-ini {
        position: absolute;
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 0.02em;
        color: #c7121b;
    }
    .tch-av img {
        position: relative;
        z-index: 1;
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center bottom;
        border-radius: 50%;
        display: block;
    }
    .tch-av-1 { width: 122px; height: 122px; left: 46%; top: 40%; }
    .tch-av-2 { width: 86px; height: 86px; left: 10%; top: 30%; }
    .tch-av-3 { width: 68px; height: 68px; left: 24%; top: 6%; }
    .tch-av-4 { width: 90px; height: 90px; left: 80%; top: 14%; }
    .tch-av-5 { width: 72px; height: 72px; left: 86%; top: 60%; }
    .tch-av-6 { width: 78px; height: 78px; left: 66%; top: 82%; }
    .tch-av-7 { width: 66px; height: 66px; left: 18%; top: 80%; }
    .tch-av-8 { width: 72px; height: 72px; left: 74%; top: 46%; }

    @media (max-width: 1199.98px) {
        .tch-hero-cloud { flex-basis: 350px; width: 350px; }
    }
    @media (max-width: 991.98px) {
        .tch-hero-inner { display: block; }
        .tch-hero-cloud { display: none; }
        .tch-hero-copy { max-width: none; }
        .tch-hero-title, .tch-hero-text { max-width: none; }
    }
    @media (max-width: 767.98px) {
        .tch-hero { padding: 24px 22px 28px; }
        .tch-hero-title { margin: 16px 0 12px; }
        .tch-hero-meta { margin-top: 20px; }
    }
</style>

<div class="container-fluid mt-5">
    <div class="tch-hero">
        <div class="tch-hero-inner">
            <div class="tch-hero-copy">
                <nav class="tch-hero-crumb" aria-label="breadcrumb">
                    <a href="{{ route('index_main') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 12h3v9h6v-6h2v6h6v-9h3L12 3Z"/></svg>
                        Inicio
                    </a>
                    <span class="tch-hero-sep" aria-hidden="true">/</span>
                    <span aria-current="page">Docentes</span>
                </nav>

                <h1 class="tch-hero-title">Aprende de quienes lo hacen cada semana</h1>

                <p class="tch-hero-text">
                    Socios, gerentes y especialistas en NIIF, auditoría, tributación, finanzas e IA que hoy
                    firman, auditan y asesoran. En clase te cuentan lo que funcionó, lo que no y por qué.
                </p>

                <div class="tch-hero-meta">
                    <span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4h6a2 2 0 0 1 2 2v2h3a1 1 0 0 1 1 1v3h-8v-1h-2v1H3V9a1 1 0 0 1 1-1h3V6a2 2 0 0 1 2-2Zm6 4V6H9v2h6ZM3 13h7v1h4v-1h7v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Z"/></svg>
                        Big Four, banca y grandes empresas
                    </span>
                    <span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm3.6 13.6L11 12.4V6.5h2v4.9l3.9 2.3-1.3 1.9Z"/></svg>
                        Casos reales en cada clase
                    </span>
                </div>
            </div>

            <div class="tch-hero-cloud" aria-hidden="true">
                @foreach ($teachers as $k => $teacher)
                    @php
                        $teacherName = trim(strip_tags($teacher->item->items[0]->content ?? ''));
                        $teacherParts = preg_split('/\s+/', $teacherName);
                        $teacherIni = mb_strtoupper(mb_substr($teacherParts[0] ?? '', 0, 1) . mb_substr($teacherParts[1] ?? '', 0, 1));
                    @endphp
                    <div class="tch-av tch-av-{{ $k + 1 }}">
                        <span class="tch-av-ini">{{ $teacherIni }}</span>
                        <img loading="lazy" decoding="async"
                            src="{{ asset('storage/' . $teacher->item->items[3]->content) }}"
                            alt="">
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
