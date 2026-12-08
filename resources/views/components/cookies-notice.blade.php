{{--
    Aviso de cookies con tres salidas: aceptar todas, rechazar o configurar.
    La decision se guarda en la cookie `cpa_consent` (180 dias) mediante
    public/js/cpa-consent.js. El enlace del pie con [data-cpa-consent-open]
    vuelve a abrir este aviso.
--}}
<style>
    #cpaConsent {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        /* Por debajo del modal de Bootstrap (1055) para no tapar sus botones;
           por encima del contenido y del header. */
        z-index: 1049;
        background-color: #111827;
        color: #d1d5db;
        border-top: 3px solid #e30613;
        box-shadow: 0 -6px 24px rgba(0, 0, 0, 0.25);
        font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        font-size: 0.9rem;
        line-height: 1.55;
        max-height: 100vh;
        overflow-y: auto;
    }

    #cpaConsent .cpa-consent__inner,
    #cpaConsent .cpa-consent__panel-inner {
        max-width: 1140px;
        margin: 0 auto;
        padding: 18px 20px;
    }

    #cpaConsent .cpa-consent__inner {
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
    }

    #cpaConsent .cpa-consent__text {
        flex: 1 1 420px;
        min-width: 260px;
    }

    #cpaConsent .cpa-consent__text p {
        margin: 0 0 4px;
    }

    #cpaConsent .cpa-consent__text strong {
        color: #ffffff;
    }

    #cpaConsent .cpa-consent__hint {
        color: #9ca3af;
        font-size: 0.8rem;
    }

    #cpaConsent a.cpa-consent__link {
        color: #ffffff;
        text-decoration: underline;
    }

    #cpaConsent a.cpa-consent__link:hover {
        color: #e30613;
    }

    #cpaConsent .cpa-consent__actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    #cpaConsent .cpa-btn {
        border-radius: 50px;
        padding: 10px 22px;
        font-weight: 600;
        font-size: 0.88rem;
        cursor: pointer;
        transition: all 0.25s ease;
        white-space: nowrap;
        font-family: inherit;
    }

    #cpaConsent .cpa-btn--primary {
        background-color: #e30613;
        color: #ffffff;
        border: 1px solid #e30613;
        box-shadow: 0 4px 15px rgba(227, 6, 19, 0.3);
    }

    #cpaConsent .cpa-btn--primary:hover {
        background-color: #c00510;
        border-color: #c00510;
        transform: translateY(-2px);
    }

    #cpaConsent .cpa-btn--ghost {
        background-color: transparent;
        color: #e5e7eb;
        border: 1px solid #4b5563;
    }

    #cpaConsent .cpa-btn--ghost:hover {
        border-color: #e5e7eb;
        color: #ffffff;
    }

    #cpaConsent .cpa-btn--link {
        background: none;
        border: none;
        color: #d1d5db;
        text-decoration: underline;
        padding: 10px 6px;
    }

    #cpaConsent .cpa-btn--link:hover {
        color: #ffffff;
    }

    #cpaConsent .cpa-consent__panel {
        border-top: 1px solid rgba(255, 255, 255, 0.12);
        background-color: #0b1220;
    }

    #cpaConsent .cpa-consent__option {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 10px 0;
        cursor: pointer;
    }

    #cpaConsent .cpa-consent__option input {
        margin-top: 4px;
        width: 18px;
        height: 18px;
        accent-color: #e30613;
        flex: 0 0 18px;
    }

    #cpaConsent .cpa-consent__option strong {
        display: block;
        color: #ffffff;
    }

    #cpaConsent .cpa-consent__option small {
        display: block;
        color: #9ca3af;
        font-size: 0.78rem;
        line-height: 1.45;
    }

    #cpaConsent .cpa-consent__option--locked {
        cursor: default;
        opacity: 0.85;
    }

    #cpaConsent .cpa-consent__panel-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 10px;
    }

    @media (max-width: 575px) {
        #cpaConsent .cpa-consent__inner,
        #cpaConsent .cpa-consent__panel-inner {
            padding: 16px;
        }

        #cpaConsent .cpa-consent__actions {
            width: 100%;
        }

        #cpaConsent .cpa-consent__actions .cpa-btn--primary,
        #cpaConsent .cpa-consent__actions .cpa-btn--ghost {
            flex: 1 1 140px;
        }

        #cpaConsent .cpa-consent__panel-actions .cpa-btn {
            flex: 1 1 100%;
        }
    }
</style>

<div id="cpaConsent" role="dialog" aria-live="polite" aria-label="Consentimiento de cookies" hidden>
    <div class="cpa-consent__inner">
        <div class="cpa-consent__text">
            <p>
                <strong>Usamos cookies.</strong>
                Utilizamos cookies propias y de terceros para el correcto funcionamiento del sitio, analizar el tráfico
                y medir nuestras campañas. Puedes aceptarlas todas, rechazar las no necesarias o configurarlas.
                Más información en nuestra
                <a href="{{ route('politicas_cookies') }}" class="cpa-consent__link">Política de cookies</a>.
            </p>
            <p class="cpa-consent__hint">Las cookies necesarias se mantienen siempre activas.</p>
        </div>
        <div class="cpa-consent__actions">
            <button type="button" class="cpa-btn cpa-btn--primary" data-cpa-action="accept-all">Aceptar todas</button>
            <button type="button" class="cpa-btn cpa-btn--ghost" data-cpa-action="reject-all">Rechazar</button>
            <button type="button" class="cpa-btn cpa-btn--link" data-cpa-action="configure"
                aria-expanded="false" aria-controls="cpaConsentPanel">Configurar</button>
        </div>
    </div>

    <div id="cpaConsentPanel" class="cpa-consent__panel" hidden>
        <div class="cpa-consent__panel-inner">
            <label class="cpa-consent__option cpa-consent__option--locked">
                <input type="checkbox" checked disabled>
                <span>
                    <strong>Necesarias</strong>
                    <small>Imprescindibles para navegar, mantener la sesión y procesar el carrito y las inscripciones.</small>
                </span>
            </label>
            <label class="cpa-consent__option">
                <input type="checkbox" id="cpaConsentAnalytics">
                <span>
                    <strong>Analíticas</strong>
                    <small>Google Analytics y Microsoft Clarity: miden el uso del sitio de forma agregada para mejorarlo.</small>
                </span>
            </label>
            <label class="cpa-consent__option">
                <input type="checkbox" id="cpaConsentMarketing">
                <span>
                    <strong>Marketing</strong>
                    <small>Meta Pixel y OpenAI Ads: miden campañas y permiten mostrarte anuncios relevantes.</small>
                </span>
            </label>
            <div class="cpa-consent__panel-actions">
                <button type="button" class="cpa-btn cpa-btn--primary" data-cpa-action="save">Guardar preferencias</button>
                <button type="button" class="cpa-btn cpa-btn--ghost" data-cpa-action="accept-all">Aceptar todas</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('js/cpa-consent.js') }}" defer></script>
