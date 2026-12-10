<script setup>
import { onMounted, ref, watch } from "vue";
import { loadMercadoPago } from "@mercadopago/sdk-js";
import { router, usePage } from '@inertiajs/vue3'

const cardPaymentBrickContainer = ref(null);

const props = defineProps({
    preference: {
        type: String,
        default: null,
    },
    publicKey: {
        type: String,
        default: null,
    },
    subscription:{
        type: Object,
        default: () => ({}),
    },
    samount: {
        type: Number,
        default: null,
    },
    personInvoice:{
        type: Array,
        default: {},
    },
    // El botón de pagar solo se habilita cuando el cliente aceptó los tres documentos legales.
    legalAccepted: {
        type: Boolean,
        default: false,
    },
});

let mp;
const page = usePage();

// Bloquea el botón de pagar del brick (vive dentro de shadow DOM) hasta aceptar los documentos.
const applySubmitState = () => {
    const container = cardPaymentBrickContainer.value;
    if (!container) {
        return;
    }

    const blocked = !props.legalAccepted;

    container.querySelectorAll('button[type="submit"]').forEach(button => {
        if (button.disabled !== blocked) {
            button.disabled = blocked;
        }
    });

    const walk = (root) => {
        root.querySelectorAll('button[type="submit"]').forEach(button => {
            if (button.disabled !== blocked) {
                button.disabled = blocked;
            }
        });

        root.querySelectorAll('*').forEach(el => {
            if (!el.shadowRoot) {
                return;
            }

            let styleEl = el.shadowRoot.querySelector('.mp-legal-block');

            if (blocked && !styleEl) {
                styleEl = document.createElement('style');
                styleEl.className = 'mp-legal-block';
                styleEl.textContent = 'button[type="submit"]{pointer-events:none !important;opacity:.55 !important;cursor:not-allowed !important;}';
                el.shadowRoot.prepend(styleEl);
            } else if (!blocked && styleEl) {
                styleEl.remove();
            }

            walk(el.shadowRoot);
        });
    };

    walk(container);
};

watch(() => props.legalAccepted, applySubmitState);

onMounted(async () => {
    console.log('MercadoPago public key:', props.publicKey);
    // Carga el SDK de MercadoPago
    await loadMercadoPago();

    // Inicializa MercadoPago
    mp = new window.MercadoPago(props.publicKey, { locale: "es" });

    const bricksBuilder = mp.bricks();

    // Renderiza el brick una vez que el DOM está disponible
    await renderCardPaymentBrick(bricksBuilder);
});

const renderCardPaymentBrick = async (bricksBuilder) => {
    const settings = {
        initialization: {
            preferenceId: props.preference,
            amount: props.samount,
        },
        customization: {
            visual: {
                style: {
                    customVariables: {
                        theme: "bootstrap",
                    },
                },
            },
            paymentMethods: {
                maxInstallments: page.props.MERCADOPAGO_MAX_INSTALLMENTS,
            },
        },
        callbacks: {
            onReady: () => {
                console.log("Brick está listo");
                applySubmitState();
            },
            onSubmit: (cardFormData) => {
                if (!props.legalAccepted) {
                    alert("Acepta los tres documentos legales para continuar con el pago.");
                    return Promise.reject(new Error("Debes aceptar los documentos legales."));
                }
                cardFormData.personInvoice = props.personInvoice
                // Adjuntar datos de tráfico (UTM, fbclid, gclid, referrer, origen) capturados en localStorage
                let _tt = {};
                try { _tt = JSON.parse(localStorage.getItem('traffic_tracking') || '{}') || {}; } catch (e) {}
                Object.assign(cardFormData, _tt);
                return axios({
                        method: 'PUT',
                        url: route("aca_mercadopago_processpayment", props.subscription.id),
                        data: cardFormData
                    }).then((response) => {
                        return response.data;
                    }).then((data) => {
                        // 'authorized' es la respuesta de los planes con cobro automático.
                        if (["approved", "authorized"].includes(data.status)) {
                            router.visit(data.url, {
                                method: 'get',
                                replace: true,
                                preserveState: false,
                                preserveScroll: false,
                            });
                        } else {
                            alert(data.message);
                            router.visit(route('academic_step_verification',props.subscription.id), {
                                method: 'get',
                            });
                        }
                    }).catch((error) => {
                        alert(error.response?.data?.error || error.message || "Error al procesar el pago.");
                        router.visit(route('academic_step_verification',props.subscription.id), {
                            method: 'get',
                        });
                    });
            },
            onError: (error) => {
                console.error("Error en Brick:", error);
            },
        },
    };

    // Asegúrate de que el contenedor existe antes de crear el brick
    const container = cardPaymentBrickContainer.value;
    if (container) {
        window.cardPaymentBrickController = await bricksBuilder.create(
            "cardPayment",
            "cardPaymentBrick_container",
            settings
        );

        applySubmitState();
        new MutationObserver(applySubmitState).observe(container, { childList: true, subtree: true });

        // El brick vuelve a dibujar su botón al cambiar de estado: mientras no estén
        // aceptados los documentos se mantiene bloqueado.
        setInterval(() => {
            if (!props.legalAccepted) {
                applySubmitState();
            }
        }, 500);
    } else {
        console.error("El contenedor 'cardPaymentBrick_container' no está disponible.");
    }
};
</script>

<template>
    <!-- Asegúrate de que el contenedor esté presente en el DOM -->
    <div id="cardPaymentBrick_container" ref="cardPaymentBrickContainer"></div>
</template>
