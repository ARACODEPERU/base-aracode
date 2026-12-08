/**
 * Gestor de consentimiento de cookies (CPA Academy).
 *
 * - Guarda la decision en la cookie `cpa_consent` (180 dias) y en localStorage.
 * - API publica: window.CpaConsent { get, hasDecision, open, acceptAll, rejectAll, save }.
 * - Actualiza el modo de consentimiento de Google (todo denegado por defecto en
 *   el layout; aqui solo se envia el "update" con lo aceptado).
 * - Ejecuta los <template data-cpa-consent="analytics|marketing"> solo cuando el
 *   visitante acepta esa categoria. Esos templates los genera el panel de
 *   parametros: P000034 (GA4), P000035 (Meta Pixel), P000036 (OpenAI Ads) y
 *   P000037 (Microsoft Clarity).
 *
 * Si el visitante retira un consentimiento ya dado se borran las cookies de
 * medicion de primera parte y se recarga la pagina, para que las etiquetas ya
 * inyectadas dejen de ejecutarse. El consentimiento caduca a los 180 dias.
 */
(function () {
    'use strict';

    var VERSION = 1;
    var COOKIE_NAME = 'cpa_consent';
    var STORAGE_KEY = 'cpa_consent';
    var LEGACY_KEY = 'cpa_cookies_accepted';
    var MAX_AGE_SECONDS = 60 * 60 * 24 * 180;

    // Cookies de medicion de primera parte que se borran al retirar el permiso.
    var TRACKING_COOKIES = [
        '_ga', '_gid', '_gat', '_fbp', '_clck', '_clsk',
        '__obref', '__oppref', 'CLID', 'MR', 'SM', 'ANONCHK', 'MUID'
    ];

    var state = null;
    var banner = null;
    var panel = null;
    var analyticsInput = null;
    var marketingInput = null;
    var configButton = null;

    function blank() {
        return { necessary: true, analytics: false, marketing: false, version: VERSION, date: null };
    }

    function normalize(raw) {
        if (!raw || typeof raw !== 'object' || Number(raw.version) !== VERSION) {
            return null;
        }

        return {
            necessary: true,
            analytics: raw.analytics === true,
            marketing: raw.marketing === true,
            version: VERSION,
            date: raw.date || null
        };
    }

    function readCookie() {
        var parts = document.cookie ? document.cookie.split('; ') : [];

        for (var i = 0; i < parts.length; i++) {
            var index = parts[i].indexOf('=');

            if (index === -1 || parts[i].slice(0, index) !== COOKIE_NAME) {
                continue;
            }

            try {
                return normalize(JSON.parse(decodeURIComponent(parts[i].slice(index + 1))));
            } catch (error) {
                return null;
            }
        }

        return null;
    }

    function readStorage() {
        try {
            return normalize(JSON.parse(window.localStorage.getItem(STORAGE_KEY)));
        } catch (error) {
            return null;
        }
    }

    function persist(value) {
        state = value;

        var json = JSON.stringify(value);

        document.cookie = COOKIE_NAME + '=' + encodeURIComponent(json)
            + '; path=/; max-age=' + MAX_AGE_SECONDS + '; SameSite=Lax'
            + (window.location.protocol === 'https:' ? '; Secure' : '');

        try {
            window.localStorage.setItem(STORAGE_KEY, json);
        } catch (error) {
            // Sin almacenamiento disponible la cookie sigue siendo la fuente.
        }
    }

    function isExpired(value) {
        if (!value.date) {
            return false;
        }

        var savedAt = Date.parse(value.date);

        return !isNaN(savedAt) && (Date.now() - savedAt) > (MAX_AGE_SECONDS * 1000);
    }

    function load() {
        var saved = readCookie() || readStorage();

        if (saved && !isExpired(saved)) {
            return saved;
        }

        if (saved) {
            try {
                window.localStorage.removeItem(STORAGE_KEY);
            } catch (error) {
                // Sin almacenamiento: basta con ignorar el valor caducado.
            }
        }

        // Migracion del aviso anterior (un solo boton "Aceptar"): se interpreta
        // como aceptacion de todas las categorias para no volver a preguntar.
        try {
            if (window.localStorage.getItem(LEGACY_KEY) === 'true') {
                var migrated = blank();
                migrated.analytics = true;
                migrated.marketing = true;
                migrated.date = new Date().toISOString();
                persist(migrated);

                // Se elimina la marca antigua para que no vuelva a migrarse
                // cuando el consentimiento caduque.
                window.localStorage.removeItem(LEGACY_KEY);

                return migrated;
            }
        } catch (error) {
            // Sin almacenamiento: se mostrara el aviso.
        }

        return null;
    }

    function updateConsentMode(value) {
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            window.dataLayer.push(arguments);
        }

        gtag('consent', 'update', {
            ad_storage: value.marketing ? 'granted' : 'denied',
            ad_user_data: value.marketing ? 'granted' : 'denied',
            ad_personalization: value.marketing ? 'granted' : 'denied',
            analytics_storage: value.analytics ? 'granted' : 'denied'
        });

        window.dataLayer.push({
            event: 'cpa_consent_update',
            cpa_analytics: value.analytics ? 'granted' : 'denied',
            cpa_marketing: value.marketing ? 'granted' : 'denied'
        });
    }

    function runTemplate(template) {
        if (template.getAttribute('data-cpa-loaded') === '1') {
            return;
        }

        template.setAttribute('data-cpa-loaded', '1');

        var nodes = Array.prototype.slice.call(template.content.childNodes);

        for (var i = 0; i < nodes.length; i++) {
            inject(nodes[i]);
        }
    }

    function inject(node) {
        if (node.nodeType !== 1) {
            return;
        }

        var tag = node.tagName.toLowerCase();

        if (tag === 'script') {
            var script = document.createElement('script');

            for (var i = 0; i < node.attributes.length; i++) {
                script.setAttribute(node.attributes[i].name, node.attributes[i].value);
            }

            script.text = node.textContent;
            document.head.appendChild(script);

            return;
        }

        // <noscript> se guarda como texto: se vuelve a parsear y se inserta su
        // contenido (por ejemplo el <img> de Meta o un <iframe>).
        if (tag === 'noscript') {
            var holder = document.createElement('template');
            holder.innerHTML = node.textContent || '';

            var children = Array.prototype.slice.call(holder.content.childNodes);

            for (var j = 0; j < children.length; j++) {
                inject(children[j]);
            }

            return;
        }

        document.body.appendChild(node.cloneNode(true));
    }

    function activate(category) {
        var templates = document.querySelectorAll('template[data-cpa-consent="' + category + '"]');

        for (var i = 0; i < templates.length; i++) {
            runTemplate(templates[i]);
        }
    }

    function signalClarityConsent(attempt) {
        // Clarity exige una senal de consentimiento (EEA/UK/CH desde 2025).
        // Si la etiqueta entra por GTM puede tardar: se reintenta unos segundos.
        if (typeof window.clarity === 'function') {
            try {
                window.clarity('consent');
            } catch (error) {
                // Se reintenta en la proxima llamada.
            }

            return;
        }

        if ((attempt || 0) < 20) {
            window.setTimeout(function () {
                signalClarityConsent((attempt || 0) + 1);
            }, 500);
        }
    }

    function apply(value) {
        updateConsentMode(value);

        if (value.analytics) {
            activate('analytics');
            signalClarityConsent(0);
        }

        if (value.marketing) {
            activate('marketing');
        }

        try {
            document.dispatchEvent(new CustomEvent('cpa:consent', { detail: value }));
        } catch (error) {
            // Navegadores antiguos: sin evento, el estado ya quedo guardado.
        }
    }

    function syncPanel() {
        var current = state || blank();

        if (analyticsInput) {
            analyticsInput.checked = current.analytics === true;
        }

        if (marketingInput) {
            marketingInput.checked = current.marketing === true;
        }
    }

    function showPanel(open) {
        if (!panel) {
            return;
        }

        panel.hidden = !open;

        if (configButton) {
            configButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    function showBanner(openPanel) {
        if (!banner) {
            return;
        }

        syncPanel();
        banner.hidden = false;
        showPanel(openPanel === true);
    }

    function hideBanner() {
        if (!banner) {
            return;
        }

        banner.hidden = true;
        showPanel(false);
    }

    function clearTrackingCookies() {
        var names = TRACKING_COOKIES.slice();
        var parts = document.cookie ? document.cookie.split('; ') : [];

        for (var i = 0; i < parts.length; i++) {
            var name = parts[i].split('=')[0];

            if (name.indexOf('_ga_') === 0 || name.indexOf('_gcl_') === 0) {
                names.push(name);
            }
        }

        for (var j = 0; j < names.length; j++) {
            document.cookie = names[j] + '=; path=/; max-age=0; SameSite=Lax';
        }
    }

    function decide(analytics, marketing) {
        var previous = state || blank();
        var revoked = (previous.analytics && analytics !== true)
            || (previous.marketing && marketing !== true);

        var value = blank();
        value.analytics = analytics === true;
        value.marketing = marketing === true;
        value.date = new Date().toISOString();

        persist(value);
        apply(value);
        hideBanner();

        // Al retirar un permiso ya concedido hay que descargar las etiquetas:
        // se borran sus cookies y se recarga sin ellas.
        if (revoked) {
            clearTrackingCookies();
            window.location.reload();
        }
    }

    function bind() {
        document.addEventListener('click', function (event) {
            var target = event.target;

            if (!target || !target.closest) {
                return;
            }

            var opener = target.closest('[data-cpa-consent-open]');

            if (opener) {
                event.preventDefault();
                showBanner(true);

                return;
            }

            var action = target.closest('[data-cpa-action]');

            if (!action) {
                return;
            }

            switch (action.getAttribute('data-cpa-action')) {
                case 'accept-all':
                    decide(true, true);
                    break;
                case 'reject-all':
                    decide(false, false);
                    break;
                case 'configure':
                    showPanel(panel ? panel.hidden : true);
                    break;
                case 'save':
                    decide(
                        analyticsInput ? analyticsInput.checked : false,
                        marketingInput ? marketingInput.checked : false
                    );
                    break;
            }
        });
    }

    function init() {
        banner = document.getElementById('cpaConsent');
        panel = document.getElementById('cpaConsentPanel');
        analyticsInput = document.getElementById('cpaConsentAnalytics');
        marketingInput = document.getElementById('cpaConsentMarketing');
        configButton = document.querySelector('[data-cpa-action="configure"]');

        bind();

        state = load();

        if (state) {
            apply(state);
        } else {
            showBanner(false);
        }
    }

    window.CpaConsent = {
        get: function () {
            return state ? Object.assign({}, state) : blank();
        },
        hasDecision: function () {
            return state !== null;
        },
        open: function () {
            showBanner(true);
        },
        acceptAll: function () {
            decide(true, true);
        },
        rejectAll: function () {
            decide(false, false);
        },
        save: function (preferences) {
            preferences = preferences || {};
            decide(preferences.analytics === true, preferences.marketing === true);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
