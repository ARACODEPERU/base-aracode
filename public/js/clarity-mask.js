/**
 * Enmascarado de contenido sensible para Microsoft Clarity.
 *
 * Clarity no sube el contenido de los elementos marcados con
 * data-clarity-mask="true". Este script lo aplica a:
 *  - todos los formularios (contacto, landings, login, etc.),
 *  - el carrito y la ficha de inscripción / checkout,
 *  - cualquier elemento marcado con [data-cpa-private],
 *  - toda la pagina en rutas sensibles (carrito, pago, aula virtual, cuenta...).
 *
 * Tambien vigila el DOM para cubrir formularios que se crean despues (modales,
 * paginas Vue/Inertia). Debe cargarse antes que Clarity y antes que
 * public/js/cpa-consent.js, que es quien inyecta la etiqueta.
 */
(function () {
    'use strict';

    var ATTRIBUTE = 'data-clarity-mask';
    var SELECTORS = 'form, #cart, .cart-table-card, .checkout-page-body, [data-cpa-private]';
    var PRIVATE_PATH = /(carrito|checkout|pagar|inscrip|matricul|aula|virtual-classroom|campus|colegio|login|registro|mi-cuenta|mi-perfil|perfil)/i;

    function mark(element) {
        if (element && element.nodeType === 1 && element.getAttribute(ATTRIBUTE) !== 'true') {
            element.setAttribute(ATTRIBUTE, 'true');
        }
    }

    function markWithin(root) {
        if (!root || !root.querySelectorAll) {
            return;
        }

        var nodes = root.querySelectorAll(SELECTORS);

        for (var i = 0; i < nodes.length; i++) {
            mark(nodes[i]);
        }
    }

    function boot() {
        // En rutas con datos personales se enmascara la pagina completa.
        if (PRIVATE_PATH.test(window.location.pathname) && document.body) {
            mark(document.body);
        }

        markWithin(document);

        if (typeof window.MutationObserver !== 'function') {
            return;
        }

        var pending = [];
        var scheduled = false;

        function flush() {
            scheduled = false;

            var batch = pending;
            pending = [];

            for (var i = 0; i < batch.length; i++) {
                var node = batch[i];

                if (node.nodeType !== 1) {
                    continue;
                }

                if (node.matches && node.matches(SELECTORS)) {
                    mark(node);
                }

                markWithin(node);
            }
        }

        new MutationObserver(function (mutations) {
            for (var i = 0; i < mutations.length; i++) {
                var added = mutations[i].addedNodes;

                for (var j = 0; j < added.length; j++) {
                    pending.push(added[j]);
                }
            }

            if (scheduled) {
                return;
            }

            scheduled = true;
            window.setTimeout(flush, 200);
        }).observe(document.documentElement, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
