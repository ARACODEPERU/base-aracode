@extends('layouts.webpage')

@section('title', ' - Capacitación In Company')

@section('etiquetasmeta')
    <x-seo
        title="Capacitación In Company - CPA Academy"
        description="Programas de capacitación corporativa a la medida de tu equipo: tributación, NIIF, auditoría, IA y automatización contable, con casos reales de tu empresa."
    />
@endsection

@section('content')

<style>
    /* =========================================
       CAPACITACIÓN IN COMPANY
       Mismo sistema visual que la landing de curso (/curso/{slug}).
       Todo va prefijado con .incx para no chocar con el tema (Bootstrap).
       ========================================= */
    .incx {
        font-family: "Nunito Sans", sans-serif;
        color: #15152E;
        padding: 22px 4px 46px;
    }
    .incx *,
    .incx *::before,
    .incx *::after { box-sizing: border-box; }
    .incx h1 { margin: 0; line-height: 1.08; font-weight: 700; letter-spacing: -0.01em; overflow-wrap: break-word; }
    .incx p { margin: 0; }
    .incx-wrap { max-width: 1160px; margin: 0 auto; }

    /* Portada */
    .incx-hero {
        position: relative;
        overflow: hidden;
        border-radius: 18px;
        background-color: #c7121b;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
        background-size: 62px 62px;
        color: #FFFFFF;
        padding: 40px;
    }
    .incx-hero-in {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
        gap: 36px;
        align-items: center;
    }
    .incx-badges {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .incx-badge {
        display: inline-block;
        background: #FFFFFF;
        color: #1d1d1b;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.4px;
        line-height: 1.2;
        padding: 5px 14px;
        border-radius: 50px;
    }
    .incx-stars {
        color: #FFFFFF;
        font-size: 15px;
        letter-spacing: 2px;
        line-height: 1;
    }
    .incx-hero h1 {
        font-size: clamp(1.65rem, 3.2vw, 2.6rem);
        margin-top: 18px;
        max-width: 610px;
        color: #FFFFFF;
        line-height: 1.1;
    }
    .incx-hero h1 em { font-style: normal; color: #FFFFFF; }
    .incx-note {
        list-style: none;
        margin: 22px 0 0;
        padding: 0;
        display: grid;
        gap: 8px;
    }
    .incx-note li {
        position: relative;
        padding-left: 20px;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.5;
        color: #FFFFFF;
    }
    .incx-note li::before {
        content: "";
        position: absolute;
        left: 0;
        top: 4px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #FFFFFF;
    }
    .incx-note li::after {
        content: "";
        position: absolute;
        left: 4.5px;
        top: 7px;
        width: 2px;
        height: 4px;
        background: #c7121b;
        border-radius: 1px;
    }
    .incx-media {
        position: relative;
        overflow: hidden;
        border-radius: 190px 190px 10px 10px;
        background: #101010;
        aspect-ratio: 1.15 / 1;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25);
    }
    .incx-media::before {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(90% 80% at 50% 100%, rgba(199, 18, 27, 0.55), transparent 72%);
    }
    .incx-media img {
        position: relative;
        z-index: 1;
        height: 96%;
        width: auto;
        max-width: 100%;
        object-fit: contain;
        object-position: bottom center;
        filter: drop-shadow(0 10px 20px rgba(0, 0, 0, 0.35));
    }

    /* Encabezados de sección */
    .incx-tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #FDEBEC;
        color: #c7121b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.02em;
        line-height: 1;
        padding: 6px 12px;
        border-radius: 30px;
    }
    .incx-tag svg { width: 10px; height: 10px; }
    .incx-head { text-align: center; }
    .incx-head h2 {
        font-size: clamp(24px, 2.4vw, 30px);
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: -0.01em;
        margin: 14px auto 0;
        max-width: 930px;
        color: #1d1d1b;
    }
    .incx-head h2 em { font-style: normal; color: #c7121b; }
    .incx-head p {
        margin: 12px auto 0;
        max-width: 900px;
        font-size: 13.8px;
        line-height: 1.75;
        color: #8b8f9a;
    }

    /* Bloques claros (mismo contenedor que la landing de curso) */
    .incx-card {
        background: #FFFFFF;
        border: 1px solid #ECECEF;
        border-radius: 14px;
        margin-top: 20px;
        padding: 34px 30px 40px;
    }

    /* Diseñamos el programa */
    .incx-design {
        background: #FFFFFF;
        border: 1px solid #ECECEF;
        border-radius: 14px;
        margin-top: 20px;
        padding: 34px 30px 40px;
    }
    .incx-design .incx-head p {
        font-size: 13.8px;
        color: #4b4e58;
    }
    .incx-design-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 46px;
        max-width: 640px;
        margin: 38px auto 0;
    }
    .incx-feat {
        display: flex;
        gap: 16px;
        align-items: center;
    }
    .incx-feat-icon {
        flex: 0 0 auto;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(224, 64, 122, 0.1);
        color: #E0407A;
    }
    .incx-feat-icon--blue { background: rgba(43, 169, 206, 0.13); color: #2BA9CE; }
    .incx-feat-icon svg { width: 22px; height: 22px; }
    .incx-feat h3 {
        margin: 0;
        font-size: 13.5px;
        font-weight: 700;
        color: #1d1d1b;
        line-height: 1.35;
    }
    .incx-feat p {
        margin: 5px 0 0;
        max-width: 235px;
        font-size: 12.5px;
        line-height: 1.65;
        color: #8b8f9a;
    }

    /* El reto de tu área */
    .incx-reto {
        position: relative;
        overflow: hidden;
        margin-top: 20px;
        border-radius: 14px;
        background-color: #161616;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.045) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.045) 1px, transparent 1px);
        background-size: 74px 74px;
        padding: 26px 30px 34px;
        color: #FFFFFF;
    }
    .incx-reto .incx-tag { background: #FFFFFF; }
    .incx-reto .incx-head h2 { color: #FFFFFF; max-width: 940px; }
    .incx-reto .incx-head p { color: #B9BBC4; max-width: 720px; font-size: 13.8px; }
    .incx-reto-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 19px;
        margin-top: 30px;
        max-width: 1050px;
        margin-left: auto;
        margin-right: auto;
    }
    .incx-pain {
        position: relative;
        background: #1C1C1C;
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 10px;
        padding: 26px 18px 32px;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-height: 258px;
    }
    .incx-pain::before {
        content: "";
        position: absolute;
        top: -1px;
        left: -1px;
        right: -1px;
        height: 4px;
        background: #ED1B26;
        border-radius: 10px 10px 0 0;
    }
    .incx-pain-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        color: #EE1F2A;
        margin-bottom: 14px;
    }
    .incx-pain-icon svg { width: 44px; height: 44px; }
    .incx-pain h3 {
        margin: 0;
        max-width: 170px;
        font-size: 13.5px;
        font-weight: 700;
        color: #FFFFFF;
        line-height: 1.35;
    }
    .incx-pain p {
        margin: 10px auto 0;
        max-width: 270px;
        font-size: 12.5px;
        line-height: 1.65;
        color: #B9BBC4;
    }

    /* Programa de la capacitación */
    .incx-plan {
        display: block;
    }
    .incx-plan .incx-tag {
        gap: 6px;
        padding: 5px 12px;
        margin-bottom: 14px;
        border: 1px solid #f9d9db;
        background: #fdeaea;
        color: #c7121b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.2px;
        line-height: 1.2;
        border-radius: 50px;
    }
    .incx-plan .incx-tag svg { width: 9px; height: 9px; }
    .incx-plan .incx-head h2 {
        color: #111111;
        font-size: clamp(1.4rem, 2.2vw, 1.65rem);
        font-weight: 700;
        line-height: 1.25;
        letter-spacing: -0.3px;
        max-width: 720px;
        margin: 0 auto 8px;
    }
    .incx-plan .incx-head p {
        color: #6b7280;
        font-size: 0.86rem;
        line-height: 1.65;
        max-width: 620px;
        margin: 0 auto;
    }
    .incx-plan-grid {
        display: grid;
        grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
        gap: 48px;
        align-items: center;
        max-width: 1000px;
        margin: 44px auto 0;
    }
    .incx-plan-media {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        border: 8px solid #F5F5F5;
        background: #F5F5F5;
        box-shadow: 0 18px 40px rgba(17, 17, 17, 0.12);
    }
    .incx-plan-media img {
        display: block;
        width: 100%;
        aspect-ratio: 4 / 5;
        object-fit: cover;
        border-radius: 4px;
    }
    .incx-plan-tag {
        position: absolute;
        left: 22px;
        bottom: 22px;
        background: #e30613;
        color: #FFFFFF;
        font-size: 11px;
        font-weight: 700;
        padding: 7px 12px;
        border-radius: 6px;
    }
    .incx-step {
        display: flex;
        gap: 14px;
        align-items: flex-start;
        margin-bottom: 22px;
    }
    .incx-step:last-child { margin-bottom: 0; }
    .incx-step-num {
        flex: 0 0 auto;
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
        line-height: 1;
    }
    .incx-step h3 {
        margin: 0 0 3px;
        color: #111111;
        font-size: 13.5px;
        font-weight: 700;
        line-height: 1.35;
    }
    .incx-step p {
        margin: 0;
        font-size: 13px;
        line-height: 1.55;
        color: #6b7280;
    }

    /* Quién lo dicta */
    .incx-team-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 20px;
        max-width: 880px;
        margin: 32px auto 0;
    }
    .incx-tcard {
        background: #FFFFFF;
        border: 1px solid #ececec;
        border-radius: 14px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
        overflow: hidden;
        transition: transform 0.35s ease, box-shadow 0.35s ease;
    }
    .incx-tcard:hover {
        transform: translateY(-4px);
        box-shadow: 0 16px 32px rgba(0, 0, 0, 0.09);
    }
    .incx-tcard-media {
        padding: 0;
        background: #FFFFFF;
    }
    .incx-tcard-media img {
        display: block;
        width: 100%;
        height: auto;
        aspect-ratio: 1 / 1;
        object-fit: cover;
        object-position: center center;
        border-radius: 0;
        background: #FFFFFF;
    }
    .incx-tcard-ph {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 180px;
        border-radius: 10px;
        background-color: #1d1d1b;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.06) 1px, transparent 1px);
        background-size: 30px 30px;
        color: #FFFFFF;
        font-size: 30px;
        font-weight: 700;
        letter-spacing: 0.06em;
    }
    .incx-tcard-body {
        padding: 14px 16px 18px;
        text-align: center;
    }
    .incx-tcard h3 {
        margin: 0 0 5px;
        font-size: 13.5px;
        font-weight: 700;
        color: #1d1d1b;
        line-height: 1.35;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .incx-tcard p {
        margin: 0;
        font-size: 12.5px;
        line-height: 1.55;
        color: #8b8f9a;
    }

    /* Resultados */
    .incx-out-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        max-width: 980px;
        margin: 32px auto 0;
    }
    .incx-ocard {
        position: relative;
        height: 100%;
        background: #FFFFFF;
        border: 1px solid #ececec;
        border-top: 4px solid var(--incx-accent, #c7121b);
        border-radius: 14px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
        padding: 24px 18px;
        text-align: center;
        overflow: hidden;
        transition: transform 0.35s ease, box-shadow 0.35s ease;
    }
    .incx-ocard:hover {
        transform: translateY(-4px);
        box-shadow: 0 16px 32px rgba(0, 0, 0, 0.09);
    }
    .incx-oglow {
        position: absolute;
        top: -42px;
        right: -34px;
        width: 130px;
        height: 130px;
        border-radius: 50%;
        opacity: 0.08;
        background: var(--incx-accent, #c7121b);
        pointer-events: none;
    }
    .incx-oicon {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 54px;
        height: 54px;
        margin: 2px auto 14px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 1px solid #f1f1f1;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        color: var(--incx-accent, #c7121b);
    }
    .incx-oicon svg { width: 24px; height: 24px; }
    .incx-ocard h3 {
        position: relative;
        margin: 0 0 6px;
        font-size: 13.5px;
        font-weight: 700;
        color: #1d1d1b;
        line-height: 1.35;
    }
    .incx-ocard p {
        position: relative;
        margin: 0;
        font-size: 12.5px;
        line-height: 1.65;
        color: #8b8f9a;
    }

    /* Testimonios (marquesina) */
    .incx-quotes { padding: 34px 0 40px; overflow: hidden; }
    .incx-quotes .incx-head { padding: 0 30px; }
    .incx-quotes-vp {
        overflow: hidden;
        margin-top: 30px;
        padding: 6px 0 10px;
        position: relative;
    }
    .incx-quotes-track {
        display: flex;
        gap: 18px;
        width: max-content;
        animation: incx-marquee 46s linear infinite;
    }
    .incx-quotes-vp:hover .incx-quotes-track { animation-play-state: paused; }
    @keyframes incx-marquee {
        0% { transform: translateX(0); }
        100% { transform: translateX(calc(-50% - 9px)); }
    }
    .incx-quote {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        flex: 0 0 auto;
        width: 320px;
        min-height: 170px;
        background: #FFFFFF;
        border: 1px solid #ececec;
        border-radius: 14px;
        padding: 22px 20px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
    }
    .incx-quote-mark {
        font-family: Georgia, serif;
        font-size: 22px;
        line-height: 1;
        color: #e30613;
        margin-bottom: 8px;
    }
    .incx-quote p {
        font-size: 13px;
        line-height: 1.7;
        color: #4b5563;
        font-style: italic;
    }
    .incx-quote-author {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px dashed rgba(0, 0, 0, 0.12);
    }
    .incx-quote-av {
        flex: 0 0 auto;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #FDEBEC;
        color: #c7121b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        font-weight: 800;
    }
    .incx-quote-name {
        font-size: 13.5px;
        font-weight: 700;
        color: #1d1d1b;
        line-height: 1.3;
    }
    .incx-quote-role {
        font-size: 12.5px;
        color: #8b8f9a;
        line-height: 1.4;
    }

    /* Modalidades e inversión */
    .incx-inv {
        position: relative;
        overflow: hidden;
        margin-top: 20px;
        border-radius: 16px;
        background-color: #1d1d1b;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
        background-size: 48px 48px;
        padding: 44px 18px 50px;
        color: #FFFFFF;
    }
    .incx-inv .incx-tag { background: #FFFFFF; }
    .incx-inv .incx-head h2 { color: #FFFFFF; }
    .incx-inv .incx-head p { color: #b4b7c5; }
    .incx-inv-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 380px));
        justify-content: center;
        gap: 24px;
        margin-top: 32px;
    }
    .incx-inv-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        background: #FFFFFF;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
    }
    .incx-inv-head {
        background: #c7121b;
        padding: 18px 20px 16px;
    }
    .incx-inv-head--center { text-align: center; }
    .incx-inv-pill {
        display: inline-flex;
        align-items: center;
        background: #FFFFFF;
        color: #c7121b;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.2px;
        line-height: 1;
        padding: 5px 10px;
        border-radius: 999px;
        margin-bottom: 10px;
    }
    .incx-inv-head h3 {
        margin: 0 0 3px;
        font-size: 13.5px;
        font-weight: 700;
        color: #FFFFFF;
        line-height: 1.3;
    }
    .incx-inv-head p {
        margin: 0;
        font-size: 12.5px;
        line-height: 1.4;
        color: rgba(255, 255, 255, 0.88);
    }
    .incx-inv-body {
        display: flex;
        flex-direction: column;
        flex: 1;
        padding: 20px;
    }
    .incx-inv-price { margin: 0 0 18px; text-align: center; }
    .incx-inv-price-main {
        display: block;
        font-size: 38px;
        font-weight: 800;
        line-height: 1;
        letter-spacing: -0.01em;
        color: #1d1d1b;
    }
    .incx-inv-price-main small {
        font-size: 20px;
        font-weight: 800;
        letter-spacing: 0;
        margin-right: 4px;
    }
    .incx-inv-price-red {
        display: block;
        margin-top: 8px;
        font-size: 10.5px;
        font-weight: 800;
        color: #c7121b;
    }
    .incx-inv-price-note {
        display: block;
        margin-top: 8px;
        font-size: 10.5px;
        font-weight: 600;
        color: #8b8f9a;
    }
    .incx-inv-list {
        list-style: none;
        margin: 0 0 18px;
        padding: 0;
        text-align: left;
    }
    .incx-inv-list li {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.5;
        color: #4b5563;
        margin-bottom: 8px;
    }
    .incx-inv-list li:last-child { margin-bottom: 0; }
    .incx-inv-list li svg {
        flex: 0 0 auto;
        width: 11px;
        height: 11px;
        margin-top: 3px;
        color: #6b7280;
    }
    .incx-inv-actions {
        display: grid;
        gap: 10px;
        margin-top: auto;
    }
    .incx-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        border-radius: 8px;
        padding: 11px 16px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.2;
        text-decoration: none;
        border: 1px solid transparent;
        transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease;
    }
    .incx-btn svg { width: 14px; height: 14px; fill: currentColor; flex: 0 0 auto; }
    .incx-btn--red {
        background: #e30613;
        border-color: #e30613;
        color: #FFFFFF !important;
        box-shadow: 0 10px 22px rgba(227, 6, 19, 0.35);
    }
    .incx-btn--red:hover { background: #c7121b; border-color: #c7121b; color: #FFFFFF !important; }
    .incx-btn--outline { background: #FFFFFF; border-color: #d7d7d9; color: #111111 !important; }
    .incx-btn--outline:hover { background: #111111; border-color: #111111; color: #FFFFFF !important; }
    .incx-btn--soft { background: #FDEBEC; border-color: #fbdcdd; color: #c7121b !important; }
    .incx-btn--soft:hover { background: #fbdcdc; border-color: #f7cbcd; color: #a70f17 !important; }

    /* Preguntas frecuentes */
    .incx-faq-list { max-width: 820px; margin: 30px auto 0; }
    .incx-faq-item {
        background: #FFFFFF;
        border: 1px solid #f0f0f0;
        border-radius: 9px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        overflow: hidden;
        margin-bottom: 12px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .incx-faq-item:hover { border-color: #e6e6e6; box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06); }
    .incx-faq-q {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        width: 100%;
        padding: 13px 16px;
        background: none;
        border: 0;
        cursor: pointer;
        text-align: left;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        line-height: 1.4;
        color: #2e2e2e;
    }
    .incx-faq-q svg {
        flex: 0 0 auto;
        width: 13px;
        height: 13px;
        color: #1d1d1b;
        transition: transform 0.3s ease;
    }
    .incx-faq-item.is-open .incx-faq-q svg { transform: rotate(180deg); }
    .incx-faq-a {
        display: none;
        padding: 0 16px 14px;
        font-size: 13px;
        line-height: 1.75;
        color: #8b8f9a;
    }
    .incx-faq-item.is-open .incx-faq-a { display: block; }
    .incx-faq-help {
        max-width: 820px;
        margin: 26px auto 0;
        padding: 24px 20px;
        text-align: center;
        background: #fafafa;
        border: 1px solid #efefef;
        border-radius: 12px;
        box-shadow: none;
    }
    .incx-faq-help h3 {
        margin: 0 0 14px;
        font-size: 12.5px;
        font-weight: 800;
        color: #1d1d1b;
    }
    .incx-faq-help .incx-btn {
        width: auto;
        min-width: 220px;
        border-radius: 999px;
        padding: 12px 24px;
    }

    /* Formulario de propuesta */
    .incx-form {
        margin-top: 20px;
        background: #c7121b;
        border-radius: 18px;
        padding: 52px 16px;
    }
    .incx-form-card {
        width: 100%;
        max-width: 440px;
        margin: 0 auto;
        background: #FFFFFF;
        border-radius: 14px;
        box-shadow: 0 18px 42px rgba(0, 0, 0, 0.18);
        padding: 26px 22px 24px;
    }
    .incx-form-card h2 {
        margin: 0 0 10px;
        font-size: 19px;
        font-weight: 700;
        line-height: 1.35;
        color: #1d1d1b;
        text-align: center;
    }
    .incx-form-card > p {
        margin: 0 auto 20px;
        max-width: 380px;
        font-size: 13px;
        line-height: 1.65;
        color: #6b7280;
        text-align: center;
    }
    .incx-field { margin-bottom: 12px; }
    .incx-field label {
        display: block;
        margin-bottom: 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: #1d1d1b;
    }
    .incx-field input,
    .incx-field select {
        width: 100%;
        background: #f4f4f5;
        border: 0;
        border-radius: 8px;
        padding: 10px 12px;
        font-family: inherit;
        font-size: 13px;
        color: #111111;
        box-shadow: none;
        outline: none;
        height: auto;
    }
    .incx-field input:focus,
    .incx-field select:focus {
        background: #efeff1;
        box-shadow: 0 0 0 2px rgba(199, 18, 27, 0.15);
    }
    .incx-field input::placeholder { color: #9ca3af; opacity: 1; }
    .incx-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    .incx-form-note {
        margin: 14px 0;
        font-size: 11.5px;
        color: #9ca3af;
        text-align: center;
    }
    .incx-form-note svg {
        width: 11px;
        height: 11px;
        margin-right: 4px;
        vertical-align: -1px;
        fill: currentColor;
    }
    .incx-form-submit {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        background: #c7121b;
        border: 0;
        border-radius: 8px;
        color: #FFFFFF;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        padding: 13px 16px;
        cursor: pointer;
        box-shadow: 0 8px 18px rgba(199, 18, 27, 0.22);
        transition: background 0.2s ease;
    }
    .incx-form-submit:hover { background: #a70f17; }
    .incx-form-submit svg { width: 16px; height: 16px; fill: currentColor; }
    .incx-form-msg {
        display: none;
        margin-top: 12px;
        font-size: 12.5px;
        line-height: 1.6;
        text-align: center;
    }
    .incx-form-msg.is-ok { display: block; color: #1a7f37; }
    .incx-form-msg.is-err { display: block; color: #c7121b; }

    /* Certificación */
    .incx-cert-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 0.9fr);
        gap: 36px;
        align-items: center;
        max-width: 960px;
        margin: 0 auto;
    }
    .incx-cert h2 {
        margin: 0 0 12px;
        font-size: clamp(19px, 2.2vw, 25px);
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: -0.01em;
        color: #1d1d1b;
    }
    .incx-cert h2 em { font-style: normal; color: #c7121b; }
    .incx-cert p {
        margin: 0;
        max-width: 420px;
        font-size: 13.8px;
        line-height: 1.65;
        color: #8b8f9a;
    }
    .incx-cert-media img {
        display: block;
        width: 100%;
        border-radius: 10px;
        border: 1px solid #ececec;
    }
    .incx-cert-media span {
        display: block;
        margin-top: 8px;
        font-size: 9px;
        color: #9ca3af;
        text-align: center;
        letter-spacing: 0.02em;
    }

    @media (max-width: 991px) {
        .incx-hero { padding: 28px 22px 30px; border-radius: 16px; }
        .incx-hero-in { grid-template-columns: 1fr; gap: 24px; }
        .incx-media { max-width: 380px; margin: 0 auto; width: 100%; }
        .incx-design { padding: 28px 20px 26px; }
        .incx-design-grid { grid-template-columns: 1fr; gap: 20px; }
        .incx-reto { padding: 28px 20px; }
        .incx-reto-grid { grid-template-columns: 1fr; }
        .incx-card { padding: 28px 20px 30px; }
        .incx-plan-grid { grid-template-columns: 1fr; gap: 24px; }
        .incx-plan-media { max-width: 380px; margin: 0 auto; }
        .incx-plan-media img { aspect-ratio: 16 / 11; }
        .incx-team-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .incx-out-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .incx-card.incx-quotes { padding: 28px 0 30px; }
        .incx-quotes .incx-head { padding: 0 20px; }
        .incx-inv { padding: 32px 16px 36px; }
        .incx-inv-grid { grid-template-columns: minmax(0, 400px); }
        .incx-form { padding: 34px 14px; }
        .incx-cert-grid { grid-template-columns: 1fr; gap: 22px; }
        .incx-cert p { max-width: none; }
        .incx-cert-media { max-width: 420px; margin: 0 auto; }
    }

    @media (max-width: 575px) {
        .incx-team-grid { grid-template-columns: 1fr; }
        .incx-out-grid { grid-template-columns: 1fr; }
        .incx-form-row { grid-template-columns: 1fr; }
        .incx-quote { width: 280px; }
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
        <div class="page-body">
            <div class="container-fluid pt-4">
                <div class="incx">
                    <section class="incx-hero" id="inicio">
                        <div class="incx-wrap incx-hero-in">
                            <div>
                                <div class="incx-badges">
                                    <span class="incx-badge">In company</span>
                                    <span class="incx-stars" aria-label="5 de 5">★★★★★</span>
                                </div>
                                <h1>Capacitación in company<br>para tu área contable y<br><em>financiera</em></h1>
                                <ul class="incx-note">
                                    <li>Presencial en Lima o virtual en Perú y Latinoamérica · sin mínimo de participantes</li>
                                    <li>Español</li>
                                </ul>
                            </div>
                            <div class="incx-media">
                                <img src="{{ asset('themes/webpage/images/equipo-solucion.png') }}"
                                    alt="Equipo contable y financiero capacitado por CPA Academy">
                            </div>
                        </div>
                    </section>

                    <!-- Diseñamos el programa -->
                    <section class="incx-design">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 3 2 8l10 5 10-5-10-5Zm-8 8.5V16c0 1.7 3.6 3 8 3s8-1.3 8-3v-4.5l-8 4-8-4Z"/></svg>
                                Capacitación in company
                            </span>
                            <h2>Diseñamos el programa con los casos, las normas y los plazos de tu empresa</h2>
                            <p>
                                Lo dictan socios y gerentes en ejercicio, en vivo y en los horarios de tu
                                equipo. Si tu empresa ya es cliente de Global CPA, lo coordinamos con tu socio
                                a cargo.
                            </p>
                        </div>
                        <div class="incx-design-grid">
                            <div class="incx-feat">
                                <span class="incx-feat-icon">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7 4a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm0 2a1 1 0 1 1 0 2 1 1 0 0 1 0-2Zm10 8a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm0 2a1 1 0 1 1 0 2 1 1 0 0 1 0-2ZM18.3 4.3 5.3 17.3l1.4 1.4L19.7 5.7l-1.4-1.4Z"/></svg>
                                </span>
                                <div>
                                    <h3>A la medida de tu industria</h3>
                                    <p>Casos construidos con operaciones como las de tu empresa, no ejemplos genéricos</p>
                                </div>
                            </div>
                            <div class="incx-feat">
                                <span class="incx-feat-icon incx-feat-icon--blue">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.2a2.9 2.9 0 1 0 0 5.8 2.9 2.9 0 0 0 0-5.8ZM12 9.4c-3.4 0-5.6 2-5.6 4.5v.8h11.2v-.8c0-2.5-2.2-4.5-5.6-4.5Zm-7 7.1h2.7v4.6H5v-4.6Zm4.7 2.6h2.7v2H9.7v-2Zm4.7-1.4H17v3.4h-2.6v-3.4Z"/></svg>
                                </span>
                                <div>
                                    <h3>Control para la gerencia</h3>
                                    <p>Asistencia, evaluación de entrada y salida, e informe final por participante</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- El reto de tu área -->
                    <section class="incx-reto">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2 1 21h22L12 2Zm1 15h-2v2h2v-2Zm0-7h-2v5h2v-5Z"/></svg>
                                El reto de tu área
                            </span>
                            <h2>La norma cambia más rápido que el calendario de cierre.</h2>
                            <p>Y cada desactualización se paga en observaciones de auditoría, contingencias tributarias o reprocesos.</p>
                        </div>
                        <div class="incx-reto-grid">
                            <article class="incx-pain">
                                <span class="incx-pain-icon">
                                    <svg viewBox="0 0 48 48" fill="currentColor" aria-hidden="true"><g stroke="#1C1C1C" stroke-width="2.5"><ellipse cx="24" cy="12" rx="17" ry="6.5"/><ellipse cx="24" cy="24" rx="17" ry="6.5"/><ellipse cx="24" cy="36" rx="17" ry="6.5"/></g></svg>
                                </span>
                                <h3>Cambios sin pausa</h3>
                                <p>NIIF 18 desde 2027, NIIF S1 y S2, y criterios de SUNAT y del Tribunal Fiscal que se mueven cada mes.</p>
                            </article>
                            <article class="incx-pain">
                                <span class="incx-pain-icon">
                                    <svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="19" fill="currentColor"/><path d="M17 27c1.5 2.6 4 4 7 4s5.5-1.4 7-4" fill="none" stroke="#161616" stroke-width="2.6" stroke-linecap="round"/><path d="M17.5 18.5h5M25.5 18.5h5" stroke="#161616" stroke-width="2.6" stroke-linecap="round"/></svg>
                                </span>
                                <h3>Equipos con niveles distintos</h3>
                                <p>Un analista que recién empieza y un jefe con quince años no necesitan la misma clase.</p>
                            </article>
                            <article class="incx-pain">
                                <span class="incx-pain-icon">
                                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="5" aria-hidden="true"><circle cx="24" cy="24" r="16"/><path d="M13 35 35 13" stroke-linecap="round"/></svg>
                                </span>
                                <h3>Poco tiempo para capacitarse</h3>
                                <p>Entre cierres, declaraciones y auditorías, un curso abierto rara vez encaja en la agenda de todo el equipo.</p>
                            </article>
                        </div>
                    </section>

                    <!-- Programa de la capacitación -->
                    <section class="incx-card incx-plan" id="programa">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 5h16v2H4V5Zm0 6h16v2H4v-2Zm0 6h10v2H4v-2Z"/></svg>
                                Temas
                            </span>
                            <h2>Temas que dominan nuestros docentes, adaptados a tu operación</h2>
                            <p>
                                Partimos de estas áreas y armamos con el jefe del área el temario y el nivel que su
                                equipo necesita. No trabajamos con una lista cerrada.
                            </p>
                        </div>
                        <div class="incx-plan-grid">
                            <div class="incx-plan-media">
                                <img src="{{ asset('themes/webpage/images/temario-docente.jpg') }}"
                                    alt="Docente de Global CPA explicando el temario en una pizarra">
                                <span class="incx-plan-tag">Temario 100 % a medida</span>
                            </div>
                            <div>
                                <div class="incx-step">
                                    <span class="incx-step-num">1</span>
                                    <div>
                                        <h3>NIIF y reporte financiero</h3>
                                        <p>Cualquier norma de NIIF plenas, NIIF para PYMES o NICSP, del reconocimiento y la medición a la consolidación y las revelaciones, con los casos de tu empresa.</p>
                                    </div>
                                </div>
                                <div class="incx-step">
                                    <span class="incx-step-num">2</span>
                                    <div>
                                        <h3>Auditoría y control interno</h3>
                                        <p>Auditoría financiera e interna, control interno, riesgos y cumplimiento, aplicados a los procesos y controles de tu organización.</p>
                                    </div>
                                </div>
                                <div class="incx-step">
                                    <span class="incx-step-num">3</span>
                                    <div>
                                        <h3>Tributación empresarial</h3>
                                        <p>Impuestos directos e indirectos, fiscalizaciones y cualquier frente tributario que hoy preocupe a tu área, con la normativa vigente.</p>
                                    </div>
                                </div>
                                <div class="incx-step">
                                    <span class="incx-step-num">4</span>
                                    <div>
                                        <h3>Finanzas corporativas</h3>
                                        <p>Planeamiento, presupuestos, valorización, inversión, financiamiento y riesgos, trabajados con los números de tu propia operación.</p>
                                    </div>
                                </div>
                                <div class="incx-step">
                                    <span class="incx-step-num">5</span>
                                    <div>
                                        <h3>IA y automatización</h3>
                                        <p>Inteligencia artificial, automatización y análisis de datos para cualquier proceso contable, financiero, de auditoría o de gestión.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Quién lo dicta -->
                    <section class="incx-card incx-team" id="docentes">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-3.3 0-6 1.8-6 4v2h12v-2c0-2.2-2.7-4-6-4Zm7.5-2a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm0 2c-1.1 0-2.1.2-3 .5 1.6 1 2.5 2.4 2.5 3.9V19h6.5v-2c0-2.2-2.7-4-6-4Z"/></svg>
                                Docentes
                            </span>
                            <h2>Docentes que aplican la norma en su trabajo diario</h2>
                            <p>
                                Elegimos a cada docente según el tema de tu programa: socios, gerentes y
                                directores con trayectoria en Big Four, banca y grandes empresas.
                            </p>
                        </div>
                        <div class="incx-team-grid">
                            <article class="incx-tcard">
                                <div class="incx-tcard-media">
                                    <img src="{{ asset('img/suscripcion/d_godoy.webp') }}"
                                        alt="Roberto Godoy, Socio Director de Risk Consulting en Global CPA">
                                </div>
                                <div class="incx-tcard-body">
                                    <h3>Roberto Godoy</h3>
                                    <p>Socio Director de Risk Consulting en Global CPA</p>
                                </div>
                            </article>
                            <article class="incx-tcard">
                                <div class="incx-tcard-media">
                                    <img src="{{ asset('img/suscripcion/f_velarde.webp') }}"
                                        alt="Andrés Velarde, Gerente de Auditoría en una firma Big Four del Perú">
                                </div>
                                <div class="incx-tcard-body">
                                    <h3>Andrés Velarde</h3>
                                    <p>Gerente de Auditoría en una firma Big Four del Perú</p>
                                </div>
                            </article>
                            <article class="incx-tcard">
                                <div class="incx-tcard-media">
                                    <img src="{{ asset('img/suscripcion/f_palian.webp') }}"
                                        alt="Jaime Palian, Gerente Senior en una firma Big Four en EE. UU.">
                                </div>
                                <div class="incx-tcard-body">
                                    <h3>Jaime Palian</h3>
                                    <p>Gerente Senior en una firma Big Four en EE. UU.</p>
                                </div>
                            </article>
                        </div>
                    </section>

                    <!-- Resultados -->
                    <section class="incx-card incx-out" id="resultados">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M6 3a2 2 0 1 1 0 4 2 2 0 0 1 0-4Zm0 7a2 2 0 1 1 0 4 2 2 0 0 1 0-4Zm0 7a2 2 0 1 1 0 4 2 2 0 0 1 0-4Zm4-5h10v2H10v-2Z"/></svg>
                                Cómo trabajamos
                            </span>
                            <h2>De la necesidad al informe de resultados</h2>
                            <p>
                                Tres pasos y una sola persona de contacto para tu empresa.
                            </p>
                        </div>
                        <div class="incx-out-grid">
                            <article class="incx-ocard" style="--incx-accent: #c7121b;">
                                <span class="incx-oglow"></span>
                                <span class="incx-oicon">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 18.5 15.6 6.9H10V4.5h9.5V14h-2.4V8.4L5.4 20 4 18.5Z"/></svg>
                                </span>
                                <h3>1. Diagnóstico sin costo</h3>
                                <p>Una reunión de 30 minutos con el jefe del área para identificar brechas, normas críticas y perfiles</p>
                            </article>
                            <article class="incx-ocard" style="--incx-accent: #1d1d1b;">
                                <span class="incx-oglow"></span>
                                <span class="incx-oicon">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 1 0 10 10h-8V2Zm2 0v8h8A10 10 0 0 0 14 2Z"/></svg>
                                </span>
                                <h3>2. Propuesta y ejecución</h3>
                                <p>Temario, docentes, calendario e inversión cerrada. Sesiones en vivo con casos de tu industria y grabaciones</p>
                            </article>
                            <article class="incx-ocard" style="--incx-accent: #c7121b;">
                                <span class="incx-oglow"></span>
                                <span class="incx-oicon">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 20V10h3v10H4Zm6.5 0V4h3v16h-3ZM17 20v-7h3v7h-3Z"/></svg>
                                </span>
                                <h3>3. Medición</h3>
                                <p>Evaluación de entrada y salida, control de asistencia e informe final con recomendaciones por participante</p>
                            </article>
                        </div>
                    </section>

                    <!-- Testimonios -->
                    <section class="incx-card incx-quotes" id="testimonios">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 5v6H6.5c0 2.2 1.1 3.4 3.1 3.9L9 17.5C5.6 16.8 3.5 14 3.5 10.4V5H9Zm10.5 0v6H17c0 2.2 1.1 3.4 3.1 3.9l-.6 2.6c-3.4-.7-5.5-3.5-5.5-7.1V5h5Z"/></svg>
                                Testimonios
                            </span>
                            <h2>Lo que dicen las áreas que <em>ya se capacitaron</em></h2>
                            <p>
                                Comentarios de gerentes de administración y finanzas que llevaron el programa
                                a su equipo.
                            </p>
                        </div>
                        <div class="incx-quotes-vp">
                            <div class="incx-quotes-track">
                                @php
                                    $incxQuotes = [
                                        [
                                            'text' => 'Llegamos al cierre sin las dudas de siempre. El equipo aplicó lo de la primera sesión esa misma semana.',
                                            'name' => 'María Quispe',
                                            'role' => 'Gerente de Administración y Finanzas',
                                            'initials' => 'MQ',
                                        ],
                                        [
                                            'text' => 'Armaron el temario con nuestras cuentas. Nada de ejemplos que no se parecían a lo que hacemos todos los días.',
                                            'name' => 'Jorge Ramírez',
                                            'role' => 'Contador General',
                                            'initials' => 'JR',
                                        ],
                                        [
                                            'text' => 'La gerencia por fin entendió el impacto de NIIF 18 antes de que lo pidiera la auditoría.',
                                            'name' => 'Carla Mendoza',
                                            'role' => 'CFO',
                                            'initials' => 'CM',
                                        ],
                                    ];
                                @endphp
                                @foreach (array_merge($incxQuotes, $incxQuotes) as $quote)
                                    <article class="incx-quote">
                                        <div>
                                            <span class="incx-quote-mark">&ldquo;</span>
                                            <p>{{ $quote['text'] }}</p>
                                        </div>
                                        <div class="incx-quote-author">
                                            <span class="incx-quote-av">{{ $quote['initials'] }}</span>
                                            <div>
                                                <div class="incx-quote-name">{{ $quote['name'] }}</div>
                                                <div class="incx-quote-role">{{ $quote['role'] }}</div>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    </section>

                    <!-- Modalidades e inversión -->
                    <section class="incx-inv" id="modalidades">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20.6 11.6 12 3H4v8l8.6 8.6a2 2 0 0 0 2.8 0l5.2-5.2a2 2 0 0 0 0-2.8ZM7.5 8.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2Z"/></svg>
                                Inversión
                            </span>
                            <h2>Elige el formato que mejor encaja con tu equipo</h2>
                            <p>
                                Constancia de asistencia para RR. HH. e informe final de la
                                capacitación para la gerencia.
                            </p>
                        </div>
                        <div class="incx-inv-grid">
                            <article class="incx-inv-card">
                                <div class="incx-inv-head">
                                    <span class="incx-inv-pill">A medida</span>
                                    <h3>Programa in company</h3>
                                    <p>Sin mínimo de participantes</p>
                                </div>
                                <div class="incx-inv-body">
                                    <div class="incx-inv-price">
                                        <span class="incx-inv-price-main">A medida</span>
                                        <span class="incx-inv-price-red">según alcance</span>
                                    </div>
                                    <ul class="incx-inv-list">
                                        <li>
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9.5 17 4 11.5l1.4-1.4 4.1 4.1 8.1-8.1L19 7.5 9.5 17Z"/></svg>
                                            <span>Temario, horario y casos diseñados para tu empresa. Inversión según horas, participantes y modalidad.</span>
                                        </li>
                                    </ul>
                                    <div class="incx-inv-actions">
                                        <a href="#propuesta" class="incx-btn incx-btn--red">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 5h16a1 1 0 0 1 1 1v3.2a2.8 2.8 0 0 0 0 5.6V19a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-4.2a2.8 2.8 0 0 0 0-5.6V6a1 1 0 0 1 1-1Zm8 2.4v1.8h2V7.4h-2Zm0 3.6v1.8h2v-1.8h-2Zm0 3.6v1.8h2v-1.8h-2Z"/></svg>
                                            Solicitar propuesta
                                        </a>
                                        <a href="https://wa.me/51921008708?text=Hola%2C%20quiero%20informaci%C3%B3n%20sobre%20capacitaci%C3%B3n%20in%20company"
                                            target="_blank" rel="noopener" class="incx-btn incx-btn--outline">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 1.8a8.2 8.2 0 1 1-4.2 15.2l-.4-.2-2.9.8.8-2.8-.2-.4A8.2 8.2 0 0 1 12 3.8Zm-3.2 3.7c-.2 0-.4 0-.6.2-.3.2-.8.7-.8 1.7 0 1 .7 1.9 1 2.3.3.4 1.7 2.5 4.1 3.4 1.9.8 2.3.6 2.8.6.4 0 1.3-.5 1.5-1.1.2-.5.2-1 .1-1.1l-.2-.2-1.5-.7c-.2-.1-.4 0-.5.1l-.7.9c-.1.2-.3.2-.5.1-.2-.1-.9-.3-1.7-1.1-.6-.6-1-1.3-1.2-1.5-.1-.2 0-.3.1-.4l.4-.5c.1-.1.2-.3.2-.5l-.6-1.5c-.1-.4-.3-.4-.4-.4h-.4Z"/></svg>
                                            Hablar con un asesor
                                        </a>
                                    </div>
                                </div>
                            </article>

                            <article class="incx-inv-card">
                                <div class="incx-inv-head incx-inv-head--center">
                                    <h3>Suscripción para equipos</h3>
                                    <p>Plan Equipo (2 usuarios) o Empresa (5 usuarios)</p>
                                </div>
                                <div class="incx-inv-body">
                                    <div class="incx-inv-price">
                                        <span class="incx-inv-price-main"><small>S/</small> 2,950</span>
                                        <span class="incx-inv-price-note">al año, plan Equipo</span>
                                    </div>
                                    <ul class="incx-inv-list">
                                        <li>
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9.5 17 4 11.5l1.4-1.4 4.1 4.1 8.1-8.1L19 7.5 9.5 17Z"/></svg>
                                            <span>Formación continua todo el año: cursos en vivo, videoteca, consultas a especialistas y agentes de IA.</span>
                                        </li>
                                    </ul>
                                    <div class="incx-inv-actions">
                                        <a href="{{ route('web_subscriptions') }}" class="incx-btn incx-btn--outline">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 7V6a4 4 0 0 1 8 0v1h3.5l-1 13H5.5l-1-13H8Zm2 0h4V6a2 2 0 0 0-4 0v1Z"/></svg>
                                            Ver planes
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                    <!-- Preguntas frecuentes -->
                    <section class="incx-card incx-faq" id="faq">
                        <div class="incx-head">
                            <span class="incx-tag">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M3 17.25V21h3.75L17.8 9.94l-3.75-3.75L3 17.25Zm17.7-10.21a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83Z"/></svg>
                                Preguntas Frecuentes
                            </span>
                            <h2>Preguntas de las empresas</h2>
                            <p>Lo que nos preguntan los jefes de área antes de contratar.</p>
                        </div>

                        <div class="incx-faq-list">
                            <div class="incx-faq-item">
                                <button type="button" class="incx-faq-q" aria-expanded="false">
                                    <span>¿Hay un número mínimo de participantes?</span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 15.5 5.5 9l1.4-1.4L12 12.7l5.1-5.1L18.5 9 12 15.5Z"/></svg>
                                </button>
                                <div class="incx-faq-a">
                                    No. Armamos el programa para un área completa o para un grupo pequeño; la inversión se ajusta a la cantidad de participantes.
                                </div>
                            </div>
                            <div class="incx-faq-item">
                                <button type="button" class="incx-faq-q" aria-expanded="false">
                                    <span>¿Pueden trabajar con los casos de nuestra empresa?</span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 15.5 5.5 9l1.4-1.4L12 12.7l5.1-5.1L18.5 9 12 15.5Z"/></svg>
                                </button>
                                <div class="incx-faq-a">
                                    Sí. Antes de la primera sesión revisamos con el jefe del área un caso real de la empresa y lo usamos como hilo conductor del temario.
                                </div>
                            </div>
                            <div class="incx-faq-item">
                                <button type="button" class="incx-faq-q" aria-expanded="false">
                                    <span>¿Las clases son presenciales o virtuales?</span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 15.5 5.5 9l1.4-1.4L12 12.7l5.1-5.1L18.5 9 12 15.5Z"/></svg>
                                </button>
                                <div class="incx-faq-a">
                                    Las dos. Presencial en tu oficina en Lima y principales ciudades, o en vivo por Zoom o Teams para equipos de varias sedes.
                                </div>
                            </div>
                            <div class="incx-faq-item">
                                <button type="button" class="incx-faq-q" aria-expanded="false">
                                    <span>¿Quiénes dictan las clases?</span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 15.5 5.5 9l1.4-1.4L12 12.7l5.1-5.1L18.5 9 12 15.5Z"/></svg>
                                </button>
                                <div class="incx-faq-a">
                                    Socios, gerentes y directores con trayectoria en Big Four, banca y grandes empresas. Elegimos al docente según el tema del programa.
                                </div>
                            </div>
                            <div class="incx-faq-item">
                                <button type="button" class="incx-faq-q" aria-expanded="false">
                                    <span>¿Cómo medimos el avance de nuestro equipo?</span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 15.5 5.5 9l1.4-1.4L12 12.7l5.1-5.1L18.5 9 12 15.5Z"/></svg>
                                </button>
                                <div class="incx-faq-a">
                                    Con una evaluación de entrada y otra de salida por participante, más un informe final para la gerencia con los resultados del equipo.
                                </div>
                            </div>
                            <div class="incx-faq-item">
                                <button type="button" class="incx-faq-q" aria-expanded="false">
                                    <span>¿Cuándo podemos empezar?</span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 15.5 5.5 9l1.4-1.4L12 12.7l5.1-5.1L18.5 9 12 15.5Z"/></svg>
                                </button>
                                <div class="incx-faq-a">
                                    Con dos semanas de anticipación alcanza para el diagnóstico y el diseño del temario. Para fechas más ajustadas lo vemos con tu equipo.
                                </div>
                            </div>
                            <div class="incx-faq-item">
                                <button type="button" class="incx-faq-q" aria-expanded="false">
                                    <span>¿Los participantes reciben certificado?</span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 15.5 5.5 9l1.4-1.4L12 12.7l5.1-5.1L18.5 9 12 15.5Z"/></svg>
                                </button>
                                <div class="incx-faq-a">
                                    Sí. Cada participante recibe una constancia de asistencia y la empresa un informe final de la capacitación para la gerencia.
                                </div>
                            </div>
                        </div>

                        <div class="incx-faq-help">
                            <h3>¿Prefieres conversarlo?</h3>
                            <a href="https://wa.me/51921008708?text=Hola%2C%20quiero%20informaci%C3%B3n%20sobre%20capacitaci%C3%B3n%20in%20company"
                                target="_blank" rel="noopener" class="incx-btn incx-btn--soft">
                                <svg viewBox="0 0 448 512" aria-hidden="true"><path fill="currentColor" d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z"/></svg>
                                Hablar con un asesor
                            </a>
                        </div>
                    </section>

                    <!-- Formulario de propuesta -->
                    <section class="incx-form" id="propuesta">
                        <div class="incx-form-card">
                            <h2>Solicita una propuesta para tu equipo</h2>
                            <p>
                                Cuéntanos cuántas personas capacitar y qué necesitan resolver. Te enviamos
                                el programa y el presupuesto en menos de 48 horas.
                            </p>

                            <form id="incxPropuestaForm" action="{{ route('apisubscriber') }}" method="POST">
                                @csrf
                                <div class="incx-field">
                                    <label for="incxName">Nombres y apellidos</label>
                                    <input type="text" id="incxName" name="full_name"
                                        placeholder="Ingresa tu nombre completo" required>
                                </div>

                                <div class="incx-field">
                                    <label for="incxCompany">Empresa</label>
                                    <input type="text" id="incxCompany" name="company"
                                        placeholder="Razón social o nombre comercial" required>
                                </div>

                                <div class="incx-form-row">
                                    <div class="incx-field">
                                        <label for="incxCountry">País</label>
                                        <select id="incxCountry" name="country_phone" required>
                                            <option value="+51" selected>Perú (+51)</option>
                                            <option value="+54">Argentina (+54)</option>
                                            <option value="+591">Bolivia (+591)</option>
                                            <option value="+56">Chile (+56)</option>
                                            <option value="+57">Colombia (+57)</option>
                                            <option value="+593">Ecuador (+593)</option>
                                            <option value="+52">México (+52)</option>
                                            <option value="+1">Estados Unidos (+1)</option>
                                            <option value="+34">España (+34)</option>
                                        </select>
                                    </div>
                                    <div class="incx-field">
                                        <label for="incxPhone">WhatsApp</label>
                                        <input type="text" id="incxPhone" name="phone" placeholder="955 555 555"
                                            inputmode="numeric" pattern="[0-9 ]*" minlength="6"
                                            oninput="this.value = this.value.replace(/[^0-9 ]/g, '')" required>
                                    </div>
                                </div>

                                <div class="incx-form-row">
                                    <div class="incx-field">
                                        <label for="incxEmail">Correo</label>
                                        <input type="email" id="incxEmail" name="email"
                                            placeholder="ejemplo@correo.com" required>
                                    </div>
                                    <div class="incx-field">
                                        <label for="incxParticipants">Participantes</label>
                                        <input type="number" id="incxParticipants" name="participants" min="1"
                                            placeholder="12" required>
                                    </div>
                                </div>

                                <p class="incx-form-note">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a5 5 0 0 1 5 5v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h1V7a5 5 0 0 1 5-5Zm0 2a3 3 0 0 0-3 3v3h6V7a3 3 0 0 0-3-3Z"/></svg>
                                    Tu información será tratada de forma confidencial.
                                </p>

                                <x-form-consent class="mb-3" />

                                <button type="submit" class="incx-form-submit">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 11h12.2l-4.6-4.6L13 5l7 7-7 7-1.4-1.4 4.6-4.6H4v-2Z"/></svg>
                                    Solicitar propuesta
                                </button>

                                <div class="incx-form-msg" id="incxFormMsg" role="status" aria-live="polite"></div>
                            </form>
                        </div>
                    </section>

                    <!-- Certificación -->
                    <section class="incx-card incx-cert" id="certificacion">
                        <div class="incx-cert-grid">
                            <div>
                                <h2>Certifica el conocimiento de tu equipo y <em>eleva su perfil profesional</em></h2>
                                <p>
                                    Cada participante recibe un certificado digital verificable de CPA Academy
                                    que respalda las competencias trabajadas y fortalece su posicionamiento
                                    frente a empleadores, clientes y equipos de trabajo.
                                </p>
                            </div>
                            <div class="incx-cert-media">
                                <img src="{{ asset('themes/webpage/images/certificado.jpg') }}"
                                    alt="Certificado digital de CPA Academy">
                                <span>* IMAGEN REFERENCIAL</span>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>

    <x-footer />
</div>

<script>
    (function () {
        // Acordeón de preguntas frecuentes
        document.querySelectorAll('.incx .incx-faq-q').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var item = btn.closest('.incx-faq-item');
                if (!item) return;
                var open = item.classList.toggle('is-open');
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });

        // Formulario de propuesta -> endpoint existente de suscriptores
        var form = document.getElementById('incxPropuestaForm');
        if (!form) return;

        var msg = document.getElementById('incxFormMsg');
        var submit = form.querySelector('.incx-form-submit');

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            msg.className = 'incx-form-msg';
            msg.textContent = '';

            var data = new FormData(form);
            var prefix = (data.get('country_phone') || '').toString();
            var code = prefix.replace(/[^0-9]/g, '');
            var phone = (data.get('phone') || '').toString().replace(/[^0-9]/g, '');

            while (code && phone.indexOf(code) === 0) {
                phone = phone.slice(code.length);
            }

            data.set('phone', prefix + phone);
            data.set('subject', 'Capacitación in company');
            data.set('message', 'Empresa: ' + (data.get('company') || '—')
                + ' · Participantes: ' + (data.get('participants') || '—')
                + ' · desde página Capacitación In Company');

            submit.disabled = true;
            submit.style.opacity = 0.6;

            fetch(form.getAttribute('action'), {
                method: 'POST',
                body: data,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
                .then(function (response) {
                    return response.json().then(function (body) {
                        return { ok: response.ok, data: body };
                    }).catch(function () {
                        return { ok: response.ok, data: {} };
                    });
                })
                .then(function (result) {
                    if (result.ok) {
                        msg.className = 'incx-form-msg is-ok';
                        msg.textContent = 'Recibimos tus datos. Un asesor te escribirá en menos de 48 horas.';
                        form.reset();
                        return;
                    }

                    var text = 'Revisa los datos ingresados e inténtalo otra vez.';
                    if (result.data && result.data.errors) {
                        var first = Object.keys(result.data.errors)[0];
                        if (first) text = result.data.errors[first][0];
                    }
                    msg.className = 'incx-form-msg is-err';
                    msg.textContent = text;
                })
                .catch(function () {
                    msg.className = 'incx-form-msg is-err';
                    msg.textContent = 'No pudimos enviar el formulario. Escríbenos por WhatsApp.';
                })
                .finally(function () {
                    submit.disabled = false;
                    submit.style.opacity = 1;
                });
        });
    })();
</script>

@endsection
