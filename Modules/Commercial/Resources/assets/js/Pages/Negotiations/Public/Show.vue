<script setup>
import GuestLayout from "@/Layouts/Vristo/AuthLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import IconLoader from "@/Components/vristo/icon/icon-loader.vue";
import Multiselect from "@suadelabs/vue3-multiselect";
import SelectCities from '@/Components/SelectCities.vue';
import "@suadelabs/vue3-multiselect/dist/vue3-multiselect.css";
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch, nextTick } from "vue";
import { loadMercadoPago } from "@mercadopago/sdk-js";
import { Select } from "ant-design-vue";
import Swal2 from "sweetalert2";
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome";
import { faCheckCircle, faCircleInfo, faFileImage, faMagnifyingGlass, faUpload, faXmark, faXmarkCircle } from "@fortawesome/free-solid-svg-icons";
import SummaryModal from "./Partials/SummaryModal.vue";
import { useEmailAccountCheck } from "./composables/useEmailAccountCheck.js";
import { useDniReniecCheck } from "./composables/useDniReniecCheck.js";
import { useRucSunatCheck } from "./composables/useRucSunatCheck.js";
import { useVerifiedIdentityLocks } from "./composables/useVerifiedIdentityLocks.js";
import { isFreeNegotiation, totalPriceLabel } from "../Support/freeNegotiation.js";

const props = defineProps({
    negotiation: { type: Object, default: () => ({}) },
    identityDocumentTypes: { type: Array, default: () => [] },
    industries: { type: Array, default: () => [] },
    occupations: { type: Array, default: () => [] },
    professions: { type: Array, default: () => [] },
    countries: { type: Array, default: () => [] },
    ubigeo: { type: Array, default: () => [] },
    paymentMethodCatalog: { type: Array, default: () => [] },
    bankAccounts: { type: Array, default: () => [] },
    // Cuenta que el asesor marco como Recomendada para la transferencia.
    recommendedBankAccountId: { type: Number, default: null },
    // TC vigente para mostrar el equivalente en soles cuando la negociacion es USD.
    multiCurrencyEnabled: { type: Boolean, default: false },
    exchangeRate: { type: Number, default: null },
    // Casillas legales visibles, configuradas en Configuraciones > Textos base
    // (bloque F): texto, enlace y si se muestran en la ficha.
    legal_checks: { type: Array, default: () => [] },
    // Datos de cada curso de la negociacion (inicio, fin, sesiones y brochure). Una
    // entrada por curso; las suscripciones no llevan fechas y no aparecen aqui.
    course_details: { type: Array, default: () => [] },
    // Textos base editables en Configuraciones > Textos base, ya sin bloques vacios.
    base_texts: { type: Object, default: () => ({}) },
});

// Casillas legales visibles, configuradas en Configuraciones > Textos base (bloque F).
// Cada una trae su texto (con la parte que se enlaza entre corchetes) y su enlace.
const legalChecks = computed(() => props.legal_checks ?? []);

// La casilla de privacidad habilita las consultas de identidad (RENIEC, SUNAT y
// correo). Si el negocio la oculta, esas consultas ya no la esperan.
const privacyRequired = computed(() =>
    legalChecks.value.some((check) => check.field === "accepted_privacidad")
);

/**
 * Separa el texto de una casilla: lo que va antes del corchete, el texto entre
 * corchetes (que se enlaza al documento) y lo que sigue después.
 */
const labelParts = (label) => {
    const text = String(label ?? "");
    const match = text.match(/\[([^\]]+)\]/);

    if (! match) {
        return { before: "", link: text, after: "" };
    }

    const index = text.indexOf(match[0]);

    return {
        before: text.slice(0, index),
        link: match[1],
        after: text.slice(index + match[0].length),
    };
};

// Mensaje de la primera casilla visible que el servidor rechazó.
const legalError = computed(() =>
    legalChecks.value.map((check) => form.errors[check.field]).find((message) => message) ?? null
);

// Sin las aceptaciones visibles no se envia ni se guarda nada: se le dice al cliente
// que documentos le faltan revisar.
const validateLegalChecks = () => {
    const faltantes = legalChecks.value.filter((check) => !form[check.field]);

    if (faltantes.length === 0) {
        return true;
    }

    Swal2.fire({
        title: "Debes aceptar los documentos",
        html: `<p style="text-align:left;">Para continuar, marca las siguientes casillas:</p><ul style="text-align:left;margin-top:8px;">${faltantes
            .map((check) => `<li>${escapeHtml(labelParts(check.label).link)}</li>`)
            .join("")}</ul>`,
        icon: "warning",
        padding: "2em",
        customClass: "sweet-alerts",
    });

    return false;
};

/**
 * Pide las aceptaciones legales dentro de un modal. Las casillas viven al final del
 * formulario y quedan fuera de la vista cuando el cliente usa los botones de busqueda
 * (RENIEC, SUNAT o "ya es alumno"), asi que se le muestran aqui las mismas casillas: al
 * confirmar quedan marcadas tambien en el formulario y el envio las valida igual.
 *
 * Resuelve true si se acepto la politica de privacidad, que es la que habilita las
 * consultas de identidad. Si esa casilla esta oculta en Textos base, resuelve true sin
 * abrir el modal: el negocio decidio no pedirla.
 */
const requestLegalAcceptance = () => {
    if (! privacyRequired.value) {
        return Promise.resolve(true);
    }

    const casillas = legalChecks.value.map((check) => {
        const parts = labelParts(check.label);
        const enlace = check.url
            ? `<a href="${escapeHtml(check.url)}" target="_blank" rel="noopener noreferrer" style="text-decoration:underline;">${escapeHtml(parts.link)}</a>`
            : escapeHtml(parts.link);

        return `
            <label for="legal-modal-${check.field}" style="display:flex;align-items:flex-start;gap:10px;text-align:left;margin:0 0 12px;cursor:pointer;">
                <input type="checkbox" id="legal-modal-${check.field}" ${form[check.field] ? "checked" : ""} style="flex:none;width:16px;height:16px;margin:3px 0 0;" />
                <span style="font-size:13px;line-height:1.4;">
                    ${escapeHtml(parts.before)}${enlace}${escapeHtml(parts.after)}
                </span>
            </label>
        `;
    }).join("");

    return Swal2.fire({
        title: "Acepta la Política de Privacidad",
        html: `
            <p style="text-align:left;font-size:13px;margin:0 0 12px;">
                Para buscar tus datos necesitamos tu aceptación. Marca la Política de Privacidad para continuar;
                lo que marques aquí quedará marcado también en el formulario.
            </p>
            ${casillas}
        `,
        icon: "info",
        showCancelButton: true,
        confirmButtonText: "Aceptar y continuar",
        cancelButtonText: "Cancelar",
        focusConfirm: false,
        padding: "2em",
        customClass: "sweet-alerts",
        preConfirm: () => {
            const marcadas = {};

            legalChecks.value.forEach((check) => {
                marcadas[check.field] = Boolean(document.getElementById(`legal-modal-${check.field}`)?.checked);
            });

            if (! marcadas.accepted_privacidad) {
                Swal2.showValidationMessage("Marca la Política de Privacidad para continuar.");
                return false;
            }

            return marcadas;
        },
    }).then((result) => {
        if (! result.isConfirmed || ! result.value) return false;

        // Las casillas del modal son las mismas del formulario: lo marcado (o desmarcado)
        // aqui se refleja en la seccion de documentos legales de abajo.
        legalChecks.value.forEach((check) => {
            form[check.field] = Boolean(result.value[check.field]);
        });

        form.clearErrors(legalChecks.value.map((check) => check.field));

        return true;
    });
};

const company = usePage().props.company;
const baseUrl = assetUrl;

const accepted = ref(false);
const searchLoading = ref(false);
const fileInput = ref(null);
const voucherPreview = ref(null);

const form = useForm({
    accepted: false,
    // Aceptaciones obligatorias de los documentos legales.
    accepted_terminos: false,
    accepted_devoluciones: false,
    accepted_privacidad: false,
    invoice_type: "boleta",
    document_type_id: "1",
    number: null,
    full_name: null,
    names: null,
    father_lastname: null,
    mother_lastname: null,
    gender: "M",
    email: null,
    telephone: null,
    ocupacion: null,
    profesion: null,
    company: null,
    industry_id: null,
    birthdate: null,
    address: null,
    ubigeo: null,
    ubigeo_description: null,
    foreign_country_id: null,
    foreign_state: null,
    foreign_city: null,
    ruc: null,
    invoice_razon_social: null,
    invoice_direccion: null,
    invoice_estado: null,
    invoice_condicion: null,
    invoice_ubigeo: null,
    invoice_distrito: null,
    invoice_provincia: null,
    invoice_departamento: null,
    boleta_documento_tipo: "1",
    boleta_numero: null,
    boleta_nombre: null,
    voucher: null,
    // Banco desde el que el cliente hizo la transferencia (requerido si el medio es transferencia).
    transfer_origin_bank: null,
    // Mercado Pago: 'card' (pagar ahora con tarjeta) o 'evidence' (el cliente ya
    // pago por fuera y adjunta la captura). El metodo de pago sigue siendo mercadopago.
    payment_option: "card",
});

const rucLoading = ref(false);
const rucValidated = ref(false);
const rucNotice = ref("");

// Boleta a nombre de una tercera persona.
const boletaTercero = ref(false);
const boletaDniLoading = ref(false);
const boletaDniValidated = ref(false);
const boletaDniSearched = ref(false);
const boletaDniNotice = ref("");

// Campos de identidad que quedan de solo lectura porque su valor lo trajo una consulta
// verificada (RENIEC, SUNAT, la ficha de la busqueda interna o la cuenta de un correo
// registrado). Solo se bloquea el campo que la consulta llego a llenar: si no devolvio
// ese dato, el cliente lo escribe a mano.
const { lockFields, unlockFields, isLocked } = useVerifiedIdentityLocks();
// Campos que bloqueo cada origen: hay que soltarlos cuando el dato deja de valer.
const fichaLockedFields = ref([]);
const facturaLockedFields = ref([]);
const boletaLockedFields = ref([]);

/** Suelta los campos de identidad que bloqueo la ficha cargada (otro documento). */
const releaseFichaLocks = () => {
    unlockFields(fichaLockedFields.value);
    fichaLockedFields.value = [];
};

/** Suelta los datos que bloqueo la ultima consulta de la factura. */
const releaseFacturaLocks = () => {
    unlockFields(facturaLockedFields.value);
    facturaLockedFields.value = [];
};

/** Suelta el nombre que bloqueo la ultima consulta de la boleta a tercero. */
const releaseBoletaLocks = () => {
    unlockFields(boletaLockedFields.value);
    boletaLockedFields.value = [];
};

const isRuc = computed(() => String(form.document_type_id) === "6");
const isDni = computed(() => String(form.document_type_id) === "1");
// La identidad del cliente ya quedo confirmada por una consulta verificada.
const clientIdentityValidated = computed(() => (isRuc.value ? rucClientValidated.value : dniValidated.value));
// Alguno de los datos de identidad del cliente esta bloqueado por una consulta.
const identityLocked = computed(() =>
    ["names", "father_lastname", "mother_lastname", "full_name"].some((field) => isLocked(field))
);
const isBoleta = computed(() => form.invoice_type === "boleta");
const isFactura = computed(() => form.invoice_type === "factura");
const rucLengthOk = computed(() => Boolean(form.ruc) && String(form.ruc).length === 11);
const isApproved = computed(() => props.negotiation.status === "aprobada");
const isCancelled = computed(() => props.negotiation.status === "cancelada");
const isExpired = computed(() => props.negotiation.status === "sin_respuesta");
const isConfirmed = computed(() => props.negotiation.status === "confirmada");
const isRejected = computed(() => props.negotiation.status === "rechazada");
const isCompleting = ["completada"].includes(props.negotiation.status);
const showForm = computed(() => !isApproved.value && !isCancelled.value && !isExpired.value && !isConfirmed.value && props.negotiation.status !== "completada");

const isMercadoPago = computed(() => props.negotiation.payment_method === "mercadopago");
const paymentData = computed(() => props.negotiation.mercado_payment_data || null);
const cardPaymentBrickContainer = ref(null);
const mpBrickController = ref(null);
let marketplaceMp = null;

// Modalidad dentro de Mercado Pago: pagar con tarjeta o declarar el pago ya hecho.
const mpPaymentMode = ref("card");
const isMercadoPagoEvidence = computed(() => isMercadoPago.value && mpPaymentMode.value === "evidence");

// Negociacion gratuita: se entregan cursos o suscripciones con costo, pero el precio
// acordado es 0. El cliente solo completa sus datos: no hay medio de pago que mostrar ni
// voucher que adjuntar.
const isFree = computed(() => isFreeNegotiation(props.negotiation.total_price));

// El bloque de voucher (imagen) se usa en todos los medios de pago, incluido Mercado Pago
// cuando el cliente declara que ya pago por fuera. En una negociacion gratuita no aplica.
const showVoucherUpload = computed(() =>
    !isFree.value && (props.negotiation.payment_method !== "mercadopago" || isMercadoPagoEvidence.value)
);

// El boton de enviar no puede depender del voucher: en una negociacion gratuita no hay nada
// que adjuntar, pero el cliente igual tiene que poder enviar sus datos.
const showSubmitButton = computed(() => isFree.value || showVoucherUpload.value);

// El envio queda bloqueado hasta que el cliente acepte todos los documentos legales
// visibles (terminos y condiciones, politica de devoluciones y politica de privacidad).
// Si en Textos base se oculta alguna casilla, no se exige: no se puede marcar lo que no
// se muestra, y el servidor tampoco la pide.
const legalAccepted = computed(() => legalChecks.value.every((check) => Boolean(form[check.field])));

const documentTypeOptions = computed(() => {
    const seen = new Set();
    const options = [];

    for (const item of props.identityDocumentTypes) {
        const label = (item.description || '').trim().toLowerCase();
        if (seen.has(label)) continue;
        seen.add(label);
        options.push({ value: String(item.id), label: item.description });
    }

    return options;
});

const filterOption = (input, option) => option.label.toLowerCase().includes(input.toLowerCase());

// Tipo de documento elegido por el cliente (el backend indica si exige ubicacion extranjera).
const selectedDocumentType = computed(() =>
    props.identityDocumentTypes.find((item) => String(item.id) === String(form.document_type_id)) ?? null
);

// Documentos extranjeros (OTROS, CARNET EXT., PASAPORTE): piden Pais / Depto.-Estado / Ciudad
// en lugar del ubigeo peruano.
const isForeignLocation = computed(() => Boolean(selectedDocumentType.value?.requires_foreign_location));

const countryOptions = computed(() =>
    (props.countries ?? []).map((country) => ({ value: country.id, label: country.description ?? "" }))
);

const yapeNumber = computed(() => {
    const method = props.paymentMethodCatalog.find((item) => /yape/i.test(item.description));
    return method?.number || null;
});

// Total visible: "Gratis" cuando el precio acordado es 0, para no mostrar un monto en cero.
const totalAmount = computed(() => totalPriceLabel(props.negotiation.currency, props.negotiation.total_price));

const itemsSum = computed(() => {
    const items = props.negotiation.items || [];
    return items.reduce((acc, item) => acc + (Number(item.price) || 0), 0);
});

const showItemPrices = computed(() => {
    const total = Number(props.negotiation.total_price || 0);
    return Math.abs(itemsSum.value - total) < 0.01;
});

const scheduleCount = computed(() => (props.negotiation.schedule || []).length || '--');

// Bloque D: fechas de cada curso. El servidor ya reemplazo los marcadores del texto
// configurable con los datos de cada curso (o "por confirmar" cuando el curso todavia
// no tiene el dato), asi que aqui solo se cruza cada fila del acuerdo con el detalle de
// su curso. La llave es item_id: dos cursos pueden tener el mismo titulo.
const courseDetailsByItem = computed(() => {
    const map = new Map();

    (props.course_details ?? []).forEach((detail) => {
        map.set(String(detail.item_id), detail);
    });

    return map;
});

const itemDetails = (item) => {
    if (item?.item_type !== "course" || item?.item_id === undefined) return null;

    return courseDetailsByItem.value.get(String(item.item_id)) ?? null;
};

// Bloques que acompanan a las fechas: E y C (si tienen texto), luego B y al final A,
// que se muestra en letra pequena.
const detailTexts = computed(() => {
    const texts = props.base_texts || {};

    return {
        e: texts.E || null,
        c: texts.C || null,
        b: texts.B || null,
        a: texts.A || null,
    };
});

// Monto a cobrar en linea (Mercado Pago): en cuotas se cobra la primera cuota.
const mercadoAmount = computed(() => {
    const total = Number(props.negotiation.total_price || 0);

    if (props.negotiation.payment_type === 'installments') {
        const schedule = props.negotiation.schedule || [];
        const first = Number(schedule[0]?.amount || 0);
        if (first > 0) return first;
    }

    return total;
});

const mercadoAmountLabel = computed(() => `${props.negotiation.currency} ${mercadoAmount.value.toFixed(2)}`);

// Equivalente en soles: cuando la negociacion esta en dolares el cliente debe
// ver a cuanto equivale lo que va a pagar (total y primera cuota en cuotas).
const isUsdNegotiation = computed(() => String(props.negotiation.currency || '').toUpperCase() === 'USD');
const hasValidRate = computed(() => Number(props.exchangeRate) > 0);
const totalInSoles = computed(() => {
    if (isFree.value || !isUsdNegotiation.value || !hasValidRate.value) return null;
    return (Number(props.negotiation.total_price || 0) * Number(props.exchangeRate)).toFixed(2);
});
const firstInstallmentInSoles = computed(() => {
    if (!isUsdNegotiation.value || !hasValidRate.value) return null;
    if (props.negotiation.payment_type !== 'installments') return null;
    const first = Number(props.negotiation.schedule?.[0]?.amount || 0);
    return first > 0 ? (first * Number(props.exchangeRate)).toFixed(2) : null;
});

const onlyNumbers = () => {
    form.number = form.number ? String(form.number).replace(/\D/g, "") : null;
};

// Carga la ficha de una persona (busqueda interna o cuenta existente). Sus datos
// quedan verificados al venir de una fuente confiable, asi que no se pide RENIEC.
const loadVerifiedPerson = (person) => {
    form.document_type_id = String(person.document_type_id ?? form.document_type_id);
    form.number = person.number ?? person.document_number ?? form.number;
    form.full_name = person.full_name ?? person.razon_social ?? form.full_name;
    form.names = person.names ?? null;
    form.father_lastname = person.father_lastname ?? null;
    form.mother_lastname = person.mother_lastname ?? null;
    form.gender = person.gender ?? form.gender;
    // El correo que el cliente ya escribio manda: la ficha puede tener otro (el del
    // aviso de la negociacion, por ejemplo) y ese no debe pisar el del formulario,
    // que es con el que se registra su cuenta. Solo se precarga si el campo esta vacio.
    form.email = form.email || person.email;
    form.telephone = person.telephone ?? form.telephone;
    // El cargo se muestra por id contra el catalogo: si la persona lo tiene como
    // texto libre viejo (sin occupation_id) el campo queda vacio para que elija.
    // La respuesta de RENIEC no trae datos de cargo, asi que no se toca.
    if ("occupation_id" in person) {
        form.ocupacion = props.occupations.find(
            (item) => Number(item.id) === Number(person.occupation_id)
        ) ?? null;
    }
    // La profesion se precarga igual que el cargo: por id contra el catalogo.
    if ("profession_id" in person) {
        form.profesion = props.professions.find(
            (item) => Number(item.id) === Number(person.profession_id)
        ) ?? null;
    }
    form.company = person.company ?? form.company;
    form.industry_id = person.industry_id ? { id: person.industry_id, description: person.industry } : form.industry_id;
    form.birthdate = person.birthdate ? String(person.birthdate).slice(0, 10) : form.birthdate;
    form.address = person.address ?? form.address;

    if (person.foreign_country_id || person.foreign_state || person.foreign_city) {
        form.foreign_country_id = person.foreign_country_id ?? form.foreign_country_id;
        form.foreign_state = person.foreign_state ?? form.foreign_state;
        form.foreign_city = person.foreign_city ?? form.foreign_city;
    } else if (person.ubigeo) {
        form.ubigeo = person.ubigeo;
        form.ubigeo_description = person.ubigeo_description ?? form.ubigeo_description;
    }

    // La verificacion se aplica un tick despues: si la ficha trae otro tipo de documento,
    // el watch de `form.document_type_id` corre antes y reinicia los chequeos, y esos
    // datos cargados quedarian como "sin verificar" sin poder enviarse.
    nextTick(() => {
        markPersonVerified();
        // La ficha cargada viene de una fuente confiable (busqueda interna o cuenta
        // existente): con RUC no hace falta volver a consultar SUNAT.
        markClientVerified();

        // Los datos de identidad que trajo la ficha quedan de solo lectura, igual que los
        // de RENIEC/SUNAT. El contacto (telefono, direccion, cargo) si se puede corregir.
        releaseFichaLocks();
        fichaLockedFields.value = lockFields(
            ["names", "father_lastname", "mother_lastname", "full_name"].filter((field) => form[field])
        );
    });
};

// Verificaciones de identidad del cliente: cada una vive en su propio composable.
const {
    dniLoading,
    dniValidated,
    dniSearched,
    dniNotice,
    dniHint,
    onNumberInput,
    validateDni,
    resetDniCheck,
    markPersonVerified,
} = useDniReniecCheck({
    form,
    token: props.negotiation.token,
    isDni,
    normalizeNumber: onlyNumbers,
    // La longitud del numero la define el catalogo (8 en L.E/DNI) para autodisparar la consulta.
    numberLength: () => selectedDocumentType.value?.number_characters,
    locks: { lockFields, unlockFields },
    // Con la politica sin aceptar se muestra el modal de aceptacion y la consulta sigue.
    requestPrivacyConsent: requestLegalAcceptance,
    // Si la casilla de privacidad esta oculta en Textos base, la consulta no la espera.
    privacyRequired: () => privacyRequired.value,
});

const {
    rucClientLoading,
    rucClientValidated,
    rucClientSearched,
    rucClientNotice,
    validateClientRuc,
    onRucClientInput,
    resetClientRucCheck,
    markClientVerified,
} = useRucSunatCheck({
    form,
    token: props.negotiation.token,
    locks: { lockFields, unlockFields },
    // Con la politica sin aceptar se muestra el modal de aceptacion y la consulta sigue.
    requestPrivacyConsent: requestLegalAcceptance,
    // Si la casilla de privacidad esta oculta en Textos base, la consulta no la espera.
    privacyRequired: () => privacyRequired.value,
});

// El numero del documento cambio: se descarta la consulta anterior y la ficha que se
// hubiera cargado antes, porque son de otro documento.
const onDocumentNumberInput = () => {
    releaseFichaLocks();

    if (isRuc.value) {
        onRucClientInput();
        return;
    }

    onNumberInput();
};

const {
    accountNotice,
    markSubmitting,
    markEmailCheckAvailable,
    checkEmailAccount,
} = useEmailAccountCheck({
    form,
    token: props.negotiation.token,
    loadPerson: loadVerifiedPerson,
    // Si la casilla de privacidad esta oculta en Textos base, no se espera.
    privacyRequired: () => privacyRequired.value,
});

const searchPerson = () => {
    if (searchLoading.value) return;

    // La busqueda manda el documento al servidor: no sale del navegador hasta que
    // el titular acepta la politica de privacidad. La aceptacion se pide en el modal
    // (las casillas estan al final del formulario) y, al aceptarla, la busqueda sigue.
    if (privacyRequired.value && ! form.accepted_privacidad) {
        requestLegalAcceptance().then((accepted) => {
            if (accepted) searchPerson();
        });
        return;
    }

    onlyNumbers();
    form.clearErrors();
    searchLoading.value = true;

    axios.post(route("comm_negotiations_public_search", props.negotiation.token), {
        document_type_id: form.document_type_id,
        number: form.number,
    }).then((res) => {
        if (!res.data.status) {
            Swal2.fire({
                title: "Sin resultados",
                text: res.data.message,
                icon: "warning",
                padding: "2em",
                customClass: "sweet-alerts",
            });
            return;
        }

        loadVerifiedPerson(res.data.person);

        Swal2.fire({
            title: "Cliente encontrado",
            text: "Se cargaron tus datos desde la base de datos.",
            icon: "success",
            padding: "2em",
            customClass: "sweet-alerts",
        });
    }).finally(() => {
        searchLoading.value = false;
    });
};

const onRucInput = () => {
    form.ruc = form.ruc ? String(form.ruc).replace(/\D/g, "") : null;
    rucValidated.value = false;
    rucNotice.value = "";
    // Otro RUC: los datos fiscales que trajo la consulta anterior ya no sirven.
    releaseFacturaLocks();
    form.invoice_razon_social = null;
    form.invoice_direccion = null;
    form.invoice_estado = null;
    form.invoice_condicion = null;
    form.invoice_ubigeo = null;
    form.invoice_distrito = null;
    form.invoice_provincia = null;
    form.invoice_departamento = null;
};

const validateRuc = () => {
    if (rucLoading.value) return;

    if (!rucLengthOk.value) {
        Swal2.fire({
            title: "RUC invalido",
            text: "El RUC debe tener 11 digitos.",
            icon: "warning",
            padding: "2em",
            customClass: "sweet-alerts",
        });
        return;
    }

    form.clearErrors(["ruc", "invoice_razon_social", "invoice_direccion", "invoice_estado", "invoice_condicion"]);
    rucLoading.value = true;
    rucNotice.value = "";

    axios.post(route("comm_negotiations_public_validate_ruc", props.negotiation.token), {
        ruc: form.ruc,
    }).then((res) => {
        if (!res.data || !res.data.success) {
            rucValidated.value = false;
            rucNotice.value = res.data?.error || "No se pudo validar el RUC.";
            return;
        }

        const person = res.data.person || {};
        form.invoice_razon_social = person.razon_social || null;
        form.invoice_direccion = person.direccion && person.direccion !== "-" ? person.direccion : null;
        form.invoice_estado = person.estado || null;
        form.invoice_condicion = person.condicion || null;
        form.invoice_ubigeo = person.ubigeo || null;
        form.invoice_distrito = person.distrito || null;
        form.invoice_provincia = person.provincia || null;
        form.invoice_departamento = person.departamento || null;

        // Los datos fiscales que SUNAT devolvio quedan bloqueados; los que no trajo se
        // pueden escribir a mano.
        releaseFacturaLocks();
        facturaLockedFields.value = lockFields(
            ["invoice_razon_social", "invoice_direccion"].filter((field) => form[field])
        );

        const activo = String(form.invoice_estado).toUpperCase() === "ACTIVO";
        const habido = String(form.invoice_condicion).toUpperCase() === "HABIDO";
        rucValidated.value = activo && habido;

        if (rucValidated.value) {
            rucNotice.value = "";
            return;
        }

        rucNotice.value = "El RUC no esta ACTIVO y HABIDO. Estos datos son obligatorios; verifica o intenta con otro RUC.";
    }).finally(() => {
        rucLoading.value = false;
    });
};

watch(() => form.invoice_type, (value) => {
    if (value === "boleta") {
        // Reinicia la boleta a terceros al volver a boleta normal.
        boletaTercero.value = false;
        form.boleta_documento_tipo = "1";
        form.boleta_numero = null;
        form.boleta_nombre = null;
        boletaDniValidated.value = false;
        boletaDniSearched.value = false;
        boletaDniNotice.value = "";
        releaseBoletaLocks();

        form.ruc = null;
        form.invoice_razon_social = null;
        form.invoice_direccion = null;
        form.invoice_estado = null;
        form.invoice_condicion = null;
        form.invoice_ubigeo = null;
        form.invoice_distrito = null;
        form.invoice_provincia = null;
        form.invoice_departamento = null;
        rucValidated.value = false;
        rucNotice.value = "";
        releaseFacturaLocks();
    }
});

// Al cambiar el tipo de documento se limpia la ubicacion que ya no corresponde.
watch(() => form.document_type_id, (current, previous) => {
    if (String(current) === String(previous)) return;

    resetDniCheck();
    resetClientRucCheck();
    // El documento cambio: los datos de identidad que bloqueo una ficha quedan editables.
    releaseFichaLocks();

    if (isForeignLocation.value) {
        form.ubigeo = null;
        form.ubigeo_description = null;
    } else {
        form.foreign_country_id = null;
        form.foreign_state = null;
        form.foreign_city = null;
    }
});

// La aceptacion de la politica habilita las consultas de identidad. Si el cliente ya
// habia escrito su documento antes de marcarla, la consulta pendiente se lanza al
// aceptarla: asi el formulario no queda bloqueado esperando una verificacion que, por
// el corte anterior, nunca llego a correr.
watch(() => form.accepted_privacidad, (accepted) => {
    if (! privacyRequired.value || ! accepted) return;

    if (isRuc.value) {
        if (! rucClientSearched.value && String(form.number || "").length === 11) {
            validateClientRuc();
        }
    } else {
        const longitud = Number(selectedDocumentType.value?.number_characters) || 8;

        if (! dniSearched.value && String(form.number || "").length === longitud) {
            validateDni();
        }
    }

    // El correo tambien se consulta recien con la aceptacion puesta.
    checkEmailAccount();
});

const acceptAgreement = () => {
    Swal2.fire({
        title: "Confirmar acuerdo",
        text: "Al continuar confirmas que aceptas las condiciones de la negociacion y envias tus datos de contacto.",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Si, aceptar",
        cancelButtonText: "Cancelar",
        padding: "2em",
        customClass: "sweet-alerts",
    }).then((result) => {
        if (result.isConfirmed) {
            accepted.value = true;
            form.clearErrors("accepted");
        }
    });
};

const selectVoucher = (event) => {
    const file = event.target.files[0] ?? null;
    form.voucher = file;

    if (file) {
        voucherPreview.value = URL.createObjectURL(file);
    } else {
        voucherPreview.value = null;
    }
};

const clearVoucher = () => {
    form.voucher = null;
    voucherPreview.value = null;
    if (fileInput.value) fileInput.value.value = null;
};

const openVoucherSelector = () => {
    fileInput.value?.click();
};

// Cambio de modalidad en Mercado Pago. Al salir de la tarjeta se desmonta el ladrillo
// para no dejar un formulario de pago a medias; al volver, el watch lo vuelve a crear.
const setMpPaymentMode = (mode) => {
    if (mpPaymentMode.value === mode) return;

    if (mode === "evidence" && mpBrickController.value) {
        mpBrickController.value.unmount();
        mpBrickController.value = null;
    }

    mpPaymentMode.value = mode;
    form.payment_option = mode;
    form.clearErrors("voucher");
};

// Envio: el resumen previo (SummaryModal) es el ultimo paso antes de registrar la
// negociacion.
const summaryModal = ref(null);

const submit = () => {
    if (!validateLegalChecks()) return;
    if (!validateRucBeforeSubmit()) return;
    if (!validateDniBeforeSubmit()) return;
    if (!validateClientRucBeforeSubmit()) return;
    if (!validateBoletaTerceroBeforeSubmit()) return;

    // Enviar silencia el aviso del correo (el resumen toma el foco; con el boton pulsado
    // ya se silencio) y deja el correo enfocado: el resumen devuelve el foco al campo que
    // estaba activo al abrirse, asi que al volver el formulario queda listo para corregir.
    markSubmitting();
    document.getElementById("email")?.focus();
    summaryModal.value?.show();
};

// Consulta el DNI de la tercera persona para la boleta.
const validateBoletaDni = () => {
    if (boletaDniLoading.value) return;

    if (!form.boleta_numero || String(form.boleta_numero).length !== 8) {
        Swal2.fire({
            title: "DNI invalido",
            text: "El DNI debe tener 8 digitos.",
            icon: "warning",
            padding: "2em",
            customClass: "sweet-alerts",
        });
        return;
    }

    boletaDniLoading.value = true;
    boletaDniNotice.value = "";

    axios.post(route("comm_negotiations_public_validate_dni", props.negotiation.token), {
        dni: form.boleta_numero,
    }).then((res) => {
        // La consulta ya se hizo: aunque no traiga el nombre, el cliente puede enviar.
        boletaDniSearched.value = true;

        if (!res.data?.success) {
            boletaDniValidated.value = false;
            boletaDniNotice.value = res.data?.error || "No se pudo validar el DNI. Intenta nuevamente.";
            return;
        }

        const person = res.data.person || {};
        const nombre = person.full_name
            || [person.names, person.father_lastname, person.mother_lastname].filter(Boolean).join(" ");

        releaseBoletaLocks();

        // Si RENIEC devolvio el nombre, el campo queda de solo lectura.
        if (nombre) {
            form.boleta_nombre = nombre;
            boletaLockedFields.value = lockFields(["boleta_nombre"]);
        }

        boletaDniValidated.value = Boolean(nombre);
        boletaDniNotice.value = "";
    }).catch(() => {
        boletaDniSearched.value = true;
        boletaDniValidated.value = false;
        boletaDniNotice.value = "No se pudo validar el DNI en este momento. Intenta nuevamente.";
    }).finally(() => {
        boletaDniLoading.value = false;
    });
};

const onBoletaNumeroInput = () => {
    form.boleta_numero = form.boleta_numero ? String(form.boleta_numero).replace(/\D/g, "") : null;
    boletaDniValidated.value = false;
    boletaDniSearched.value = false;
    boletaDniNotice.value = "";

    // Otro DNI: se descarta el nombre que habia traido RENIEC.
    if (isLocked("boleta_nombre")) {
        form.boleta_nombre = null;
    }

    releaseBoletaLocks();
};

const toggleBoletaTercero = (checked) => {
    boletaTercero.value = checked;

    if (checked) {
        // Precarga con los datos del cliente (o se reemplazan por otro DNI). El nombre
        // completo se arma concatenando nombres + apellido paterno + apellido materno de
        // los datos ya verificados del cliente.
        form.boleta_documento_tipo = "1";
        form.boleta_numero = form.number;
        form.boleta_nombre = [form.names, form.father_lastname, form.mother_lastname].filter(Boolean).join(" ")
            || form.full_name
            || null;
        // Si el cliente ya verifico su identidad y es la misma persona, el nombre tambien
        // queda verificado (y bloqueado, igual que en sus propios datos).
        const mismoCliente = clientIdentityValidated.value && String(form.number) === String(form.boleta_numero);

        boletaDniValidated.value = mismoCliente;
        boletaDniSearched.value = mismoCliente;

        releaseBoletaLocks();

        if (mismoCliente && form.boleta_nombre) {
            boletaLockedFields.value = lockFields(["boleta_nombre"]);
        }
    } else {
        form.boleta_documento_tipo = "1";
        form.boleta_numero = null;
        form.boleta_nombre = null;
        boletaDniValidated.value = false;
        boletaDniSearched.value = false;
        boletaDniNotice.value = "";
        releaseBoletaLocks();
    }
};

// Los mensajes de validacion son texto del servidor: se escapan antes de inyectarlos
// en el HTML del aviso.
const escapeHtml = (value) => String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");

/** Avisa al cliente por que no se pudo enviar: sin esto el resumen se cierra en silencio. */
const notifySubmitError = (errors) => {
    const mensajes = Object.values(errors ?? {}).filter(Boolean);

    Swal2.fire({
        title: "No se pudo enviar",
        // Un error puede caer en un campo que el cliente no tiene a la vista (el voucher
        // de una negociacion gratuita, por ejemplo): se listan los mensajes para que
        // siempre sepa que corregir en vez de volver al formulario sin ninguna pista.
        html: mensajes.length
            ? `<p style="text-align:left;margin-bottom:8px;">Revisa lo siguiente y vuelve a intentarlo:</p><ul style="text-align:left;margin:0;padding-left:18px;">${mensajes.map((mensaje) => `<li>${escapeHtml(mensaje)}</li>`).join("")}</ul>`
            : "No se pudo enviar la confirmacion. Vuelve a intentarlo o avisa a tu asesor.",
        icon: "error",
        padding: "2em",
        customClass: "sweet-alerts",
    });
};

const confirmNegotiation = () => {
    // El pago con tarjeta llega aqui directo (el ladrillo de Mercado Pago llama a esta
    // funcion al aprobarse el cobro): se revisan igual las aceptaciones legales para
    // que nunca se guarde sin los tres documentos.
    if (!validateLegalChecks()) return;

    form.accepted = true;
    onlyNumbers();

    form.post(route("comm_negotiations_public_store", props.negotiation.token), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            Swal2.fire({
                title: "Enviado",
                text: "Tu acuerdo fue enviado correctamente. El asesor lo revisara.",
                icon: "success",
                padding: "2em",
                customClass: "sweet-alerts",
            }).then(() => {
                window.location.reload();
            });
        },
        // El envio puede fallar (datos rechazados por el servidor, sesion vencida, error
        // del servidor): el cliente tiene que ver el motivo.
        onError: notifySubmitError,
    });
};

const validateRucBeforeSubmit = () => {
    if (isFactura.value && !rucValidated.value) {
        Swal2.fire({
            title: "RUC no validado",
            text: rucNotice.value || "Debes validar el RUC y confirmar que este ACTIVO y HABIDO para continuar.",
            icon: "warning",
            padding: "2em",
            customClass: "sweet-alerts",
        });
        return false;
    }
    return true;
};

// El DNI del cliente principal debe haberse consultado con la API antes de enviar. Si la
// consulta no devolvio datos, los escribe el cliente a mano.
const validateDniBeforeSubmit = () => {
    if (isDni.value && !dniSearched.value) {
        Swal2.fire({
            title: "DNI sin consultar",
            text: dniNotice.value || "Debes consultar tu DNI con RENIEC para continuar (el boton RENIEC junto al numero de documento).",
            icon: "warning",
            padding: "2em",
            customClass: "sweet-alerts",
        });
        return false;
    }
    return true;
};

// El RUC del cliente (cuando ese es su tipo de documento) debe haberse consultado en SUNAT
// antes de enviar. Si la consulta no devolvio datos, los escribe el cliente a mano.
const validateClientRucBeforeSubmit = () => {
    if (isRuc.value && !rucClientSearched.value) {
        Swal2.fire({
            title: "RUC sin consultar",
            text: rucClientNotice.value || "Debes consultar tu RUC en SUNAT para continuar (el boton Buscar en SUNAT junto al numero de documento).",
            icon: "warning",
            padding: "2em",
            customClass: "sweet-alerts",
        });
        return false;
    }
    return true;
};

// Si la boleta va a nombre de otra persona, su DNI tambien debe estar validado.
const validateBoletaTerceroBeforeSubmit = () => {
    if (isBoleta.value && boletaTercero.value) {
        if (!form.boleta_numero || !form.boleta_nombre) {
            Swal2.fire({
                title: "Datos incompletos",
                text: "Completa el DNI y el nombre de la persona a nombre de quien se emitira la boleta.",
                icon: "warning",
                padding: "2em",
                customClass: "sweet-alerts",
            });
            return false;
        }

        if (!boletaDniSearched.value) {
            Swal2.fire({
                title: "DNI sin consultar",
                text: boletaDniNotice.value || "Debes consultar el DNI de la persona para la boleta (boton Buscar en reniec).",
                icon: "warning",
                padding: "2em",
                customClass: "sweet-alerts",
            });
            return false;
        }
    }
    return true;
};

const showAlertToast = async (msg, type = null) => {
    const toast = Swal2.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 4000,
        padding: '2em',
        customClass: 'sweet-alerts',
    });
    toast.fire({
        icon: type,
        title: msg,
        padding: '2em',
        customClass: 'sweet-alerts',
    });
};

const renderCardPaymentBrick = async (bricksBuilder) => {
    if (!cardPaymentBrickContainer.value) return;

    const tot = mercadoAmount.value;

    const settings = {
        initialization: {
            amount: tot,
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
                maxInstallments: usePage().props.MERCADOPAGO_MAX_INSTALLMENTS || 12,
            },
        },
        callbacks: {
            onReady: () => {},
            onSubmit: (cardFormData) => {
                cardFormData.transaction_amount = tot;
                return axios({
                    method: "POST",
                    url: route("comm_negotiations_public_mercadopago_process", props.negotiation.token),
                    data: cardFormData,
                }).then((response) => {
                    return response.data;
                }).then((data) => {
                    if (data.status === "approved") {
                        showAlertToast("El pago se realizo correctamente. Enviando tu confirmacion ...", "success");
                        if (!validateRucBeforeSubmit()) return;
                        confirmNegotiation();
                    } else {
                        showAlertToast(data.message || "El pago no fue aprobado.", "error");
                        reloadBrick();
                    }
                }).catch((error) => {
                    const msxg = error.response?.data?.error || error.response?.data?.message || error.message || "Error al procesar el pago.";
                    showAlertToast(msxg, "error");
                    reloadBrick();
                });
            },
            onError: (error) => {
                showAlertToast(error?.message || "Error en el formulario de pago.", "error");
            },
        },
    };

    mpBrickController.value = await bricksBuilder.create(
        "cardPayment",
        "cardPaymentBrick_container",
        settings
    );
};

const reloadBrick = async () => {
    mpBrickController.value?.unmount();
    mpBrickController.value = null;
    await initBrick();
};

const brickFormVisible = computed(() => isMercadoPago.value && mpPaymentMode.value === "card" && (accepted.value || isRejected.value));

const initBrick = async () => {
    if (mpBrickController.value) return;
    if (!cardPaymentBrickContainer.value) return;

    await nextTick();
    await loadMercadoPago();
    marketplaceMp = new window.MercadoPago(usePage().props.MERCADOPAGO_KEY, { locale: "es" });
    await renderCardPaymentBrick(marketplaceMp.bricks());
};

watch(brickFormVisible, async (visible) => {
    if (!visible) return;
    await nextTick();
    await initBrick();
}, { immediate: true });

</script>

<template>
    <GuestLayout
        :title="negotiation?.title
            ? `${negotiation.title} | ARACODE Smart Solutions`
            : 'Propuesta | ARACODE Smart Solutions'"
    >
        <div class="min-h-screen bg-gray-100 px-4 py-8 dark:bg-[#060818] sm:px-6">
            <div class="mx-auto max-w-4xl">
                <div class="mb-6 flex items-center gap-3">
                    <img
                        v-if="company.logo"
                        :src="company.logo.startsWith('/') ? company.logo : `${baseUrl}storage/${company.logo}`"
                        alt="Logo"
                        class="h-10 w-auto"
                    />
                    <div>
                        <h1 class="text-xl font-bold dark:text-white">{{ negotiation.title }}</h1>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Propuesta comercial</p>
                    </div>
                </div>

                <div v-if="isApproved" class="panel p-8 text-center">
                    <FontAwesomeIcon :icon="faCheckCircle" class="mx-auto mb-4 h-16 w-16 text-emerald-500" />
                    <h2 class="mb-2 text-2xl font-bold dark:text-white">Acuerdo aprobado</h2>
                    <p class="text-gray-600 dark:text-gray-400">
                        Esta negociacion ya fue aprobada. Gracias por tu preferencia.
                    </p>
                </div>

                <div v-else-if="isCancelled" class="panel p-8 text-center">
                    <h2 class="mb-2 text-2xl font-bold dark:text-white">Negociacion no disponible</h2>
                    <p class="text-gray-600 dark:text-gray-400">
                        Esta negociacion fue cancelada y ya no acepta envios.
                    </p>
                </div>

                <div v-else-if="isExpired" class="panel p-8 text-center">
                    <h2 class="mb-2 text-2xl font-bold dark:text-white">Enlace expirado</h2>
                    <p class="text-gray-600 dark:text-gray-400">
                        El plazo para confirmar esta negociacion ya vencio. Contacta al asesor para generar un nuevo enlace.
                    </p>
                </div>

                <div v-else-if="isConfirmed" class="panel p-8 text-center">
                    <FontAwesomeIcon :icon="faCheckCircle" class="mx-auto mb-4 h-16 w-16 text-emerald-500" />
                    <h2 class="mb-2 text-2xl font-bold dark:text-white">¡Tu inscripción ha sido registrada con éxito!</h2>
                    <p v-if="isFree" class="text-gray-600 dark:text-gray-400">
                        Hemos recibido tus datos. Nuestro equipo validará la información y en breve recibirás un correo con la confirmación final y tus accesos. <b>¡Gracias por elegir a CPA Academy!</b>
                    </p>
                    <p v-else class="text-gray-600 dark:text-gray-400">
                        Hemos recibido tus datos y constancia de pago. Nuestro equipo validará la información y en breve recibirás un correo con la confirmación final y tus accesos y comprobante de pago. <b>¡Gracias por elegir a CPA Academy!</b>
                    </p>
                </div>

                <div v-else-if="isCompleting" class="panel p-8 text-center">
                    <FontAwesomeIcon :icon="faCheckCircle" class="mx-auto mb-4 h-16 w-16 text-emerald-500" />
                    <h2 class="mb-2 text-2xl font-bold dark:text-white">Proceso finalizado</h2>
                    <p class="text-gray-600 dark:text-gray-400">
                        Esta negociacion ya fue procesada. <b>¡Gracias por elegir a CPA Academy!</b>
                    </p>
                </div>

                <template v-else>
                    <div v-if="isRejected" class="mb-4">
                        <div class="rounded-md border border-red-200 border-l-4 border-l-red-500 bg-red-50 p-4 dark:border-red-900/60 dark:border-l-red-400 dark:bg-red-950/30">
                            <p class="font-semibold text-red-800 dark:text-red-200">Pago no acreditado</p>
                            <p v-if="negotiation.rejected_reason" class="text-sm text-red-700 dark:text-red-300">{{ negotiation.rejected_reason }}</p>
                            <p class="mt-1 text-sm text-red-700 dark:text-red-300">Puedes volver a enviar un nuevo voucher de pago.</p>
                        </div>
                    </div>

                    <div class="panel mb-4">
                        <div class="mb-4 flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-semibold dark:text-white">Detalle del acuerdo</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Revisa las condiciones antes de confirmar.</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Total</p>
                                <p class="text-2xl font-bold text-primary">{{ totalAmount }}</p>
                                <p v-if="totalInSoles" class="text-xs text-gray-500 dark:text-gray-400">
                                    ≈ S/ {{ totalInSoles }} <span class="whitespace-nowrap">(TC: {{ Number(props.exchangeRate).toFixed(4) }})</span>
                                </p>
                                <p v-if="firstInstallmentInSoles" class="text-xs text-gray-500 dark:text-gray-400">
                                    1ra cuota ≈ S/ {{ firstInstallmentInSoles }}
                                </p>
                            </div>
                        </div>

                        <div v-if="negotiation.body" class="prose-sm max-w-none text-sm dark:text-gray-300" v-html="negotiation.body"></div>

                        <div class="mt-4 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-800">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Concepto</th>
                                        <th v-if="showItemPrices" class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Monto</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-900">
                                    <tr v-for="(item, index) in negotiation.items" :key="index">
                                        <td class="px-4 py-3 text-sm">
                                            <p>{{ item.title }}</p>
                                            <p
                                                v-if="itemDetails(item)?.dates_text"
                                                class="mt-1 whitespace-pre-line text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                {{ itemDetails(item).dates_text }}
                                            </p>
                                            <a
                                                v-if="itemDetails(item)?.brochure_url"
                                                :href="itemDetails(item).brochure_url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="mt-1 inline-block text-xs font-semibold text-primary hover:underline"
                                            >
                                                Ver brochure (PDF)
                                            </a>
                                        </td>
                                        <td v-if="showItemPrices" class="px-4 py-3 text-right text-sm">
                                            {{ item.price !== null ? `${negotiation.currency} ${item.price}` : '--' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/40">
                                <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Modalidad</p>
                                <p class="mt-1 text-sm font-semibold dark:text-white">
                                    {{ negotiation.payment_type === 'installments' ? 'Cuotas' : 'Pago unico' }}
                                </p>
                            </div>
                            <div class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/40">
                                <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">
                                    {{ negotiation.payment_type === 'installments' ? 'Cuotas' : 'Plazo de pago' }}
                                </p>
                                <p class="mt-1 text-sm font-semibold dark:text-white">
                                    {{ negotiation.payment_type === 'installments' ? `${scheduleCount} cuotas` : `${negotiation.single_payment_days ?? '--'} dias` }}
                                </p>
                            </div>
                        </div>

                        <div v-if="negotiation.payment_type === 'installments' && negotiation.schedule?.length" class="mt-4 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-800">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Cuota</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Vencimiento</th>
                                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">Monto</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-900">
                                    <tr v-for="(row, index) in negotiation.schedule" :key="index">
                                        <td class="px-4 py-3 text-sm">{{ index + 1 }}</td>
                                        <td class="px-4 py-3 text-sm">{{ row.due_date }}</td>
                                        <td class="px-4 py-3 text-right text-sm">{{ negotiation.currency }} {{ row.amount }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p class="px-4 py-2 text-xs text-gray-500">Cronograma provisional; el cronograma final se define al aprobarse.</p>
                        </div>

                        <!-- Bloques textuales del acuerdo: E, C, B y A. Las fechas del
                             bloque D no van aqui: cada curso muestra las suyas junto a su
                             nombre en la tabla de conceptos. -->
                        <div
                            v-if="detailTexts.e || detailTexts.c || detailTexts.b || detailTexts.a"
                            class="mt-5 space-y-3 border-t border-gray-200 pt-4 dark:border-gray-700"
                        >
                            <p v-if="detailTexts.e" class="whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">
                                {{ detailTexts.e }}
                            </p>
                            <p v-if="detailTexts.c" class="whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">
                                {{ detailTexts.c }}
                            </p>
                            <p v-if="detailTexts.b" class="whitespace-pre-line text-sm text-gray-600 dark:text-gray-300">
                                {{ detailTexts.b }}
                            </p>
                            <p v-if="detailTexts.a" class="whitespace-pre-line text-xs text-gray-500 dark:text-gray-400">
                                {{ detailTexts.a }}
                            </p>
                        </div>
                    </div>

                    <div v-if="!accepted && !isRejected" class="panel mb-4 p-6 text-center">
                        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                            Para continuar debes aceptar las condiciones de la negociacion.
                        </p>
                        <button type="button" class="btn btn-primary" @click="acceptAgreement">
                            Entendido, comenzar
                        </button>
                    </div>

                    <form v-if="accepted || isRejected" class="panel" @submit.prevent="submit">
                        <h2 class="mb-4 text-lg font-semibold dark:text-white">Tus datos</h2>
                        <InputError :message="form.errors.accepted" class="mb-3" />

                        <div class="grid grid-cols-6 gap-4">
                            <div class="col-span-6 sm:col-span-2">
                                <InputLabel value="Tipo de documento" />
                                <Select
                                    v-model:value="form.document_type_id"
                                    :options="documentTypeOptions"
                                    style="width: 100%"
                                />
                                <InputError :message="form.errors.document_type_id" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-2">
                                <InputLabel for="number" value="Numero de documento *" />
                                <div v-if="isDni || isRuc" class="flex">
                                    <TextInput id="number" v-model="form.number" type="text" inputmode="numeric" pattern="[0-9]*" class="ltr:rounded-r-none rtl:rounded-l-none" @input="onDocumentNumberInput()" />
                                    <button v-if="isDni" type="button" class="btn btn-secondary ltr:rounded-l-none rtl:rounded-r-none" :class="{ 'opacity-50': dniLoading }" :disabled="dniLoading" @click="validateDni()">
                                        <IconLoader v-if="dniLoading" class="w-4 h-4 mr-2 animate-spin" />
                                        <FontAwesomeIcon v-else :icon="faMagnifyingGlass" class="mr-2 h-4 w-4" />
                                        RENIEC
                                    </button>
                                    <button v-else type="button" class="btn btn-secondary ltr:rounded-l-none rtl:rounded-r-none" :class="{ 'opacity-50': rucClientLoading }" :disabled="rucClientLoading" @click="validateClientRuc">
                                        <IconLoader v-if="rucClientLoading" class="w-4 h-4 mr-2 animate-spin" />
                                        <FontAwesomeIcon v-else :icon="faMagnifyingGlass" class="mr-2 h-4 w-4" />
                                        Buscar en SUNAT
                                    </button>
                                </div>
                                <TextInput v-else id="number" v-model="form.number" type="text" inputmode="numeric" pattern="[0-9]*" @input="onlyNumbers" />
                                <InputError :message="form.errors.number" class="mt-1" />
                                <p v-if="isDni && dniHint" class="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">
                                    {{ dniHint }}
                                </p>
                                <p v-if="isDni && dniNotice" class="mt-1 text-xs text-danger">{{ dniNotice }}</p>
                                <p v-if="isRuc && rucClientNotice" class="mt-1 text-xs text-danger">{{ rucClientNotice }}</p>
                            </div>

                            <div class="col-span-6 sm:col-span-2">
                                <div class="mt-6">
                                    <button type="button" class="btn btn-secondary w-full" :class="{ 'opacity-50': searchLoading }" :disabled="searchLoading" @click="searchPerson">
                                        <IconLoader v-if="searchLoading" class="w-4 h-4 mr-2 animate-spin" />
                                        <FontAwesomeIcon v-else :icon="faMagnifyingGlass" class="mr-2 h-4 w-4" />
                                        Buscar si ya es alumno
                                    </button>
                                </div>
                            </div>

                            <template v-if="isRuc">
                                <div class="col-span-6">
                                    <InputLabel for="full_name" value="Razon social *" />
                                    <TextInput id="full_name" v-model="form.full_name" type="text" :disabled="isLocked('full_name')" />
                                    <p v-if="isLocked('full_name')" class="mt-1 text-xs text-gray-500">Razon social verificada: no editable. Si esta incorrecta, vuelve a buscar tu RUC.</p>
                                    <InputError :message="form.errors.full_name" class="mt-1" />
                                </div>
                            </template>
                            <template v-else>
                                <div class="col-span-6 sm:col-span-2">
                                    <InputLabel for="names" value="Nombres *" />
                                    <TextInput id="names" v-model="form.names" type="text" :disabled="isLocked('names')" />
                                    <InputError :message="form.errors.names" class="mt-1" />
                                </div>
                                <div class="col-span-6 sm:col-span-2">
                                    <InputLabel for="father_lastname" value="Apellido paterno *" />
                                    <TextInput id="father_lastname" v-model="form.father_lastname" type="text" :disabled="isLocked('father_lastname')" />
                                    <InputError :message="form.errors.father_lastname" class="mt-1" />
                                </div>
                                <div class="col-span-6 sm:col-span-2">
                                    <InputLabel for="mother_lastname" value="Apellido materno *" />
                                    <TextInput id="mother_lastname" v-model="form.mother_lastname" type="text" :disabled="isLocked('mother_lastname')" />
                                    <InputError :message="form.errors.mother_lastname" class="mt-1" />
                                </div>
                                <p v-if="identityLocked" class="col-span-6 -mt-2 text-xs text-gray-500">
                                    Tus datos ya estan verificados: no se pueden editar. Si estan incorrectos, vuelve a buscar tu DNI.
                                </p>
                            </template>

                            <div class="col-span-6 sm:col-span-2">
                                <InputLabel value="Genero" />
                                <div class="flex gap-4 mt-2">
                                    <label class="inline-flex items-center">
                                        <input v-model="form.gender" type="radio" value="M" class="form-radio" />
                                        <span>Masculino</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input v-model="form.gender" type="radio" value="F" class="form-radio text-success" />
                                        <span>Femenino</span>
                                    </label>
                                </div>
                                <InputError :message="form.errors.gender" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-2">
                                <InputLabel for="email" value="Email" />
                                <TextInput id="email" v-model="form.email" type="email" @blur="checkEmailAccount" />
                                <InputError :message="form.errors.email" class="mt-1" />
                                <p v-if="accountNotice" class="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">{{ accountNotice }}</p>
                            </div>

                            <div class="col-span-6 sm:col-span-2">
                                <InputLabel for="telephone" value="Telefono" />
                                <TextInput id="telephone" v-model="form.telephone" type="text" />
                                <InputError :message="form.errors.telephone" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-3">
                                <InputLabel for="ocupacion" value="Cargo u Ocupación" />
                                <multiselect
                                    id="ocupacion"
                                    v-model="form.ocupacion"
                                    :options="occupations"
                                    class="custom-multiselect"
                                    :searchable="true"
                                    placeholder="Buscar cargo u ocupación"
                                    selected-label="seleccionado"
                                    select-label="Elegir"
                                    deselect-label="Quitar"
                                    label="description"
                                    track-by="id"
                                ></multiselect>
                                <InputError :message="form.errors.ocupacion || form.errors['ocupacion.id']" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-3">
                                <InputLabel for="profesion" value="Profesión" />
                                <multiselect
                                    id="profesion"
                                    v-model="form.profesion"
                                    :options="professions"
                                    class="custom-multiselect"
                                    :searchable="true"
                                    placeholder="Buscar profesión"
                                    selected-label="seleccionada"
                                    select-label="Elegir"
                                    deselect-label="Quitar"
                                    label="description"
                                    track-by="id"
                                ></multiselect>
                                <InputError :message="form.errors.profesion || form.errors['profesion.id']" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-3">
                                <InputLabel for="company" value="Empresa (donde labora)" />
                                <TextInput id="company" v-model="form.company" type="text" />
                                <InputError :message="form.errors.company" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-3">
                                <InputLabel for="industry_id" value="Industria" />
                                <multiselect
                                    id="industry_id"
                                    v-model="form.industry_id"
                                    :options="industries"
                                    class="custom-multiselect"
                                    :searchable="true"
                                    placeholder="Buscar sector"
                                    selected-label="seleccionado"
                                    select-label="Elegir"
                                    deselect-label="Quitar"
                                    label="description"
                                    track-by="id"
                                ></multiselect>
                                <p class="mt-1 text-xs text-gray-500">Sector al que se dedica la empresa donde labora.</p>
                                <InputError :message="form.errors.industry_id" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-3">
                                <InputLabel for="birthdate" value="Fecha de nacimiento" />
                                <TextInput id="birthdate" v-model="form.birthdate" type="date" />
                                <InputError :message="form.errors.birthdate" class="mt-1" />
                            </div>

                            <div class="col-span-6 sm:col-span-3">                                    <InputLabel for="address" value="Direccion" />
                                    <TextInput id="address" v-model="form.address" type="text" :disabled="isLocked('address')" />
                                    <InputError :message="form.errors.address" class="mt-1" />
                                    <p v-if="isLocked('address')" class="mt-1 text-xs text-gray-500">Direccion de SUNAT: no editable. Si esta incorrecta, vuelve a buscar tu RUC.</p>
                            </div>

                            <template v-if="!isForeignLocation">
                                <div class="col-span-6 sm:col-span-3">
                                    <SelectCities
                                        v-model="form.ubigeo"
                                        v-model:description="form.ubigeo_description"
                                        :options="ubigeo"
                                        label="Ciudad"
                                        required
                                        :error="form.errors.ubigeo"
                                    />
                                </div>
                            </template>

                            <template v-else>
                                <div class="col-span-6 sm:col-span-3">
                                    <InputLabel for="foreign_country_id" value="Pais *" />
                                    <Select
                                        v-model:value="form.foreign_country_id"
                                        :options="countryOptions"
                                        style="width: 100%"
                                        show-search
                                        placeholder="Selecciona tu pais"
                                    />
                                    <InputError :message="form.errors.foreign_country_id" class="mt-1" />
                                </div>

                                <div class="col-span-6 sm:col-span-3">
                                    <InputLabel for="foreign_state" value="Depto./Estado *" />
                                    <TextInput id="foreign_state" v-model="form.foreign_state" type="text" placeholder="Ej: California" />
                                    <InputError :message="form.errors.foreign_state" class="mt-1" />
                                </div>

                                <div class="col-span-6 sm:col-span-3">
                                    <InputLabel for="foreign_city" value="Ciudad *" />
                                    <TextInput id="foreign_city" v-model="form.foreign_city" type="text" placeholder="Ej: Los Angeles" />
                                    <InputError :message="form.errors.foreign_city" class="mt-1" />
                                </div>
                            </template>

                            <!-- Negociacion gratuita: no se emite comprobante, asi que el cliente
                                 no elige el tipo (ni boleta a terceros ni datos de factura). -->
                            <div v-if="!isFree" class="col-span-6 mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
                                <InputLabel value="Tipo de comprobante *" />
                                <div class="flex flex-wrap gap-4 mt-2">
                                    <label class="inline-flex items-center">
                                        <input v-model="form.invoice_type" type="radio" value="boleta" class="form-radio" />
                                        <span>Boleta electronica</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input v-model="form.invoice_type" type="radio" value="factura" class="form-radio text-success" />
                                        <span>Factura electronica</span>
                                    </label>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ isFactura ? 'Ademas de tus datos personales, ingresa el RUC de la empresa y validalo; son obligatorios para la factura.' : 'Por defecto la boleta usa tus datos. Si quieres que salga a nombre de otra persona, activa la opcion debajo.' }}
                                </p>
                                <InputError :message="form.errors.invoice_type" class="mt-1" />
                            </div>

                            <template v-if="!isFree && isBoleta">
                                <div class="col-span-6">
                                    <div class="rounded-md border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/40">
                                        <label class="inline-flex cursor-pointer items-center gap-3">
                                            <input
                                                type="checkbox"
                                                class="form-checkbox"
                                                :checked="boletaTercero"
                                                @change="toggleBoletaTercero($event.target.checked)"
                                            />
                                            <span class="text-sm font-semibold dark:text-white">Emitir boleta a nombre de otra persona</span>
                                        </label>

                                        <template v-if="boletaTercero">
                                            <div class="mt-4 grid grid-cols-6 gap-4">
                                                <div class="col-span-6 sm:col-span-3">
                                                    <InputLabel for="boleta_numero" value="DNI de la persona *" />
                                                    <div class="flex">
                                                        <TextInput id="boleta_numero" v-model="form.boleta_numero" type="text" inputmode="numeric" pattern="[0-9]*" class="ltr:rounded-r-none rtl:rounded-l-none" placeholder="DNI" @input="onBoletaNumeroInput" />
                                                        <button type="button" class="btn btn-secondary ltr:rounded-l-none rtl:rounded-r-none" :class="{ 'opacity-50': boletaDniLoading }" :disabled="boletaDniLoading" @click="validateBoletaDni">
                                                            <IconLoader v-if="boletaDniLoading" class="w-4 h-4 mr-2 animate-spin" />
                                                            <FontAwesomeIcon v-else :icon="faMagnifyingGlass" class="mr-2 h-4 w-4" />
                                                            Buscar en reniec
                                                        </button>
                                                    </div>
                                                    <InputError :message="form.errors.boleta_numero" class="mt-1" />
                                                    <p v-if="boletaDniNotice" class="mt-1 text-xs text-danger">{{ boletaDniNotice }}</p>
                                                    <p v-else class="mt-1 text-xs text-gray-500">Si RENIEC devuelve el nombre, el campo queda bloqueado; si no, lo escribes a mano.</p>
                                                </div>

                                                <div class="col-span-6 sm:col-span-3">
                                                    <InputLabel for="boleta_nombre" value="Nombre completo *" />
                                                    <TextInput id="boleta_nombre" v-model="form.boleta_nombre" type="text" :disabled="isLocked('boleta_nombre')" />
                                                    <p v-if="isLocked('boleta_nombre')" class="mt-1 text-xs text-gray-500">Nombre de RENIEC: no editable. Si esta incorrecto, vuelve a buscar el DNI.</p>
                                                    <p v-else class="mt-1 text-xs text-gray-500">Escribelo a mano o buscalo en RENIEC para completarlo.</p>
                                                    <InputError :message="form.errors.boleta_nombre" class="mt-1" />
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <template v-if="!isFree && isFactura">
                                <div class="col-span-6 pt-2">
                                    <h3 class="font-semibold dark:text-white">Datos de la factura</h3>
                                    <p class="text-xs text-gray-500">Estos datos se usaran solo para la factura electronica.</p>
                                </div>

                                <div class="col-span-6 sm:col-span-3">
                                    <InputLabel for="ruc" value="RUC *" />
                                    <div class="flex">
                                        <TextInput id="ruc" v-model="form.ruc" type="text" inputmode="numeric" pattern="[0-9]*" class="ltr:rounded-r-none rtl:rounded-l-none" placeholder="Ingresa tu RUC" @input="onRucInput" />
                                        <button type="button" class="btn btn-secondary ltr:rounded-l-none rtl:rounded-r-none" :class="{ 'opacity-50': rucLoading }" :disabled="rucLoading" @click="validateRuc">
                                            <IconLoader v-if="rucLoading" class="w-4 h-4 mr-2 animate-spin" />
                                            <FontAwesomeIcon v-else :icon="faMagnifyingGlass" class="mr-2 h-4 w-4" />
                                            Buscar en sunat
                                        </button>
                                    </div>
                                    <InputError :message="form.errors.ruc" class="mt-1" />
                                </div>

                                <div class="col-span-6 sm:col-span-3">
                                    <InputLabel for="invoice_razon_social" value="Razon social *" />
                                    <TextInput id="invoice_razon_social" v-model="form.invoice_razon_social" type="text" :disabled="isLocked('invoice_razon_social')" />
                                    <InputError :message="form.errors.invoice_razon_social" class="mt-1" />
                                    <p v-if="isLocked('invoice_razon_social')" class="mt-1 text-xs text-gray-500">Razon social de SUNAT: no editable. Si esta incorrecta, vuelve a buscar el RUC.</p>
                                </div>

                                <div class="col-span-6 sm:col-span-4">
                                    <InputLabel for="invoice_direccion" value="Direccion fiscal" />
                                    <TextInput id="invoice_direccion" v-model="form.invoice_direccion" type="text" :disabled="isLocked('invoice_direccion')" />
                                    <InputError :message="form.errors.invoice_direccion" class="mt-1" />
                                    <p v-if="isLocked('invoice_direccion')" class="mt-1 text-xs text-gray-500">Direccion de SUNAT: no editable. Si esta incorrecta, vuelve a buscar el RUC.</p>
                                </div>

                                <div class="col-span-6 sm:col-span-2">
                                    <InputLabel value="Estado del RUC" />
                                    <div class="flex flex-wrap gap-2 mt-2">
                                        <span v-if="form.invoice_estado" class="badge" :class="form.invoice_estado === 'ACTIVO' ? 'bg-success' : 'bg-danger'">
                                            <FontAwesomeIcon :icon="form.invoice_estado === 'ACTIVO' ? faCheckCircle : faXmarkCircle" class="mr-1 h-3 w-3" />
                                            {{ form.invoice_estado }}
                                        </span>
                                        <span v-if="form.invoice_condicion" class="badge" :class="form.invoice_condicion === 'HABIDO' ? 'bg-success' : 'bg-danger'">
                                            <FontAwesomeIcon :icon="form.invoice_condicion === 'HABIDO' ? faCheckCircle : faXmarkCircle" class="mr-1 h-3 w-3" />
                                            {{ form.invoice_condicion }}
                                        </span>
                                    </div>
                                    <p v-if="rucNotice" class="mt-1 text-xs text-danger">{{ rucNotice }}</p>
                                </div>
                            </template>
                        </div>

                        <!-- Negociacion gratuita: no hay nada que cobrar, asi que el cliente no ve
                             ningun medio de pago ni se le pide voucher. -->
                        <div v-if="isFree" class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
                            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200">
                                <p class="font-semibold">Inscripcion gratuita</p>
                                <p class="mt-1">
                                    El precio de este acuerdo es <strong>0</strong>: no necesitas realizar ningun pago,
                                    adjuntar voucher ni elegir comprobante. Solo completa tus datos para registrar tu
                                    inscripcion.
                                </p>
                            </div>
                        </div>

                        <div v-else class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
                            <h3 class="mb-3 font-semibold dark:text-white">Como realizar el pago</h3>

                            <div v-if="negotiation.payment_method === 'transferencia'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div
                                    v-for="account in bankAccounts"
                                    :key="account.id"
                                    class="rounded-md border p-3"
                                    :class="account.id === recommendedBankAccountId
                                        ? 'border-2 border-primary bg-primary/5 shadow-md dark:bg-primary/10'
                                        : 'border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800/40'"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-sm font-semibold dark:text-white">{{ account.bank?.short_name || 'Banco' }} - {{ account.description }}</p>
                                        <span v-if="account.id === recommendedBankAccountId" class="shrink-0 rounded bg-primary px-2 py-0.5 text-xs font-bold text-white">Recomendada</span>
                                    </div>
                                    <p class="text-xs text-gray-500">Cuenta: {{ account.number }}</p>
                                    <p v-if="account.cci" class="text-xs text-gray-500">CCI: {{ account.cci }}</p>
                                </div>
                            </div>

                            <div v-else-if="negotiation.payment_method === 'billetera_digital'" class="space-y-4">
                                <div
                                    v-for="billetera in negotiation.company_billeteras"
                                    :key="billetera.id"
                                    class="flex flex-col items-center gap-4 rounded-md border border-gray-200 bg-gray-50 p-5 text-center dark:border-gray-700 dark:bg-gray-800/40"
                                >
                                    <div>
                                        <p class="text-2xl font-bold dark:text-white">{{ billetera.nombre }}</p>
                                        <p class="text-lg font-medium text-gray-700 dark:text-gray-300">Titular: {{ billetera.titular || '--' }}</p>
                                    </div>
                                    <img
                                        v-if="billetera.qr_url"
                                        :src="billetera.qr_url"
                                        :alt="billetera.nombre"
                                        class="h-[350px] w-[350px] max-w-full rounded-md border border-gray-200 object-contain dark:border-gray-700"
                                    />
                                    <!-- Enlace de pago: solo si la billetera lo permite y la negociacion tiene enlace;
                                         puede mostrarse junto al QR. El icono de ayuda (tooltip) explica que el pago
                                         se hace en la pagina del enlace y que al volver hay que enviar la evidencia. -->
                                    <div
                                        v-if="billetera.tiene_enlace_pago && negotiation.payment_link"
                                        class="flex items-center justify-center gap-2"
                                    >
                                        <a
                                            :href="negotiation.payment_link"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-primary btn-sm"
                                        >
                                            Pagar mediante enlace
                                        </a>
                                        <button
                                            type="button"
                                            aria-label="Como pagar con el enlace"
                                            class="flex h-8 w-8 shrink-0 cursor-help items-center justify-center rounded-full border border-primary/40 text-primary transition duration-150 hover:bg-primary/10 focus:outline-none focus:ring-2 focus:ring-primary/40"
                                            v-tippy="{
                                                content: 'Dale click a Pagar mediante enlace para redirigirte a la página donde se hará el pago correspondiente. Verifica los datos antes de pagar; luego regresa aquí y envía la evidencia del pago.',
                                                placement: 'bottom',
                                                maxWidth: 320,
                                            }"
                                        >
                                            <FontAwesomeIcon :icon="faCircleInfo" class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                                <p class="text-sm text-gray-500">Elige cualquiera de los medios, escanea el codigo QR y adjunta el voucher o captura del pago.</p>
                            </div>

                            <div v-else-if="negotiation.payment_method === 'enlace'" class="rounded-md border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/40">
                                <p class="text-sm font-semibold dark:text-white">Pago en linea</p>
                                <p class="mt-1 text-xs text-gray-500">Realiza tu pago en el siguiente enlace y adjunta la captura del comprobante.</p>
                                <a v-if="negotiation.payment_link" :href="negotiation.payment_link" target="_blank" class="btn btn-primary btn-sm mt-2">
                                    Ir a pagar
                                </a>
                            </div>

                            <div v-else-if="negotiation.payment_method === 'mercadopago'" class="rounded-md border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/40">
                                <p class="text-sm font-semibold dark:text-white">Pago con Mercado Pago</p>
                                <p class="mt-1 text-xs text-gray-500">Elige como quieres completar el pago de <strong>{{ mercadoAmountLabel }}</strong>.</p>

                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <button
                                        type="button"
                                        class="rounded-md border p-3 text-left transition"
                                        :class="mpPaymentMode === 'card'
                                            ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                            : 'border-gray-300 bg-white hover:border-primary dark:border-gray-700 dark:bg-gray-900/40'"
                                        @click="setMpPaymentMode('card')"
                                    >
                                        <span class="flex items-center gap-2 text-sm font-semibold dark:text-white">
                                            <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border" :class="mpPaymentMode === 'card' ? 'border-primary' : 'border-gray-400'">
                                                <span v-if="mpPaymentMode === 'card'" class="h-2 w-2 rounded-full bg-primary"></span>
                                            </span>
                                            Pagar ahora con tarjeta
                                        </span>
                                        <span class="mt-1 block text-xs text-gray-500">Ingresa los datos de tu tarjeta y el pago se confirma al instante.</span>
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-md border p-3 text-left transition"
                                        :class="mpPaymentMode === 'evidence'
                                            ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                            : 'border-gray-300 bg-white hover:border-primary dark:border-gray-700 dark:bg-gray-900/40'"
                                        @click="setMpPaymentMode('evidence')"
                                    >
                                        <span class="flex items-center gap-2 text-sm font-semibold dark:text-white">
                                            <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border" :class="mpPaymentMode === 'evidence' ? 'border-primary' : 'border-gray-400'">
                                                <span v-if="mpPaymentMode === 'evidence'" class="h-2 w-2 rounded-full bg-primary"></span>
                                            </span>
                                            Ya hice el pago, enviar evidencia
                                        </span>
                                        <span class="mt-1 block text-xs text-gray-500">Si ya pagaste por Mercado Pago, adjunta la captura o el comprobante.</span>
                                    </button>
                                </div>

                                <template v-if="mpPaymentMode === 'card'">
                                    <p class="mt-3 text-xs text-gray-500">Ingresa los datos de tu tarjeta. Al aprobarse el pago, tu confirmacion se envia automaticamente.</p>
                                    <div id="cardPaymentBrick_container" ref="cardPaymentBrickContainer" class="mt-3"></div>
                                </template>

                                <p v-else class="mt-3 text-xs text-gray-600 dark:text-gray-300">
                                    Ya pagaste por Mercado Pago: adjunta la captura o el comprobante de tu pago y el asesor lo verificara. Recibiras tu confirmacion por correo.
                                </p>
                            </div>

                            <p v-if="showVoucherUpload" class="mt-2 text-xs text-gray-500">Despues de realizar el pago, adjunta el voucher o captura para que el asesor lo verifique.</p>
                        </div>

                        <div v-if="showVoucherUpload && negotiation.payment_method === 'transferencia'" class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
                            <InputLabel for="transfer_origin_bank" value="Banco desde el que hiciste la transferencia *" />
                            <select
                                id="transfer_origin_bank"
                                v-model="form.transfer_origin_bank"
                                class="form-select mt-1 w-full"
                            >
                                <option :value="null" disabled>Selecciona el banco</option>
                                <option v-for="account in bankAccounts" :key="account.id" :value="account.bank?.short_name || account.bank?.full_name || 'Banco'">
                                    {{ account.bank?.short_name || account.bank?.full_name || 'Banco' }}
                                </option>
                            </select>
                            <p class="mt-2 text-xs text-amber-600 dark:text-amber-400">Debe coincidir con el banco de la transferencia que hiciste, o el asesor no podra validar tu pago.</p>
                            <InputError :message="form.errors.transfer_origin_bank" class="mt-2" />
                        </div>

                        <div v-if="showVoucherUpload" class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
                            <InputLabel for="voucher" :value="isMercadoPagoEvidence ? 'Evidencia de pago *' : 'Voucher de pago *'" />
                            <input ref="fileInput" id="voucher" type="file" accept="image/*" class="hidden" @input="selectVoucher" />

                            <div class="mt-2 rounded-md border border-dashed border-gray-300 bg-gray-50 p-4 transition hover:border-primary dark:border-gray-700 dark:bg-gray-900/40">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
                                            <FontAwesomeIcon :icon="faFileImage" class="h-5 w-5" />
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-gray-800 dark:text-white">
                                                {{ form.voucher?.name || 'Selecciona una imagen' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                Imagen JPG, PNG o WEBP, maximo 5 MB.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" class="btn btn-outline-primary" @click="openVoucherSelector">
                                            <FontAwesomeIcon :icon="faUpload" class="mr-2 h-4 w-4" />
                                            {{ form.voucher ? 'Cambiar' : 'Subir voucher' }}
                                        </button>
                                        <button v-if="form.voucher" type="button" class="btn btn-outline-danger" @click="clearVoucher">
                                            <FontAwesomeIcon :icon="faXmark" class="mr-2 h-4 w-4" />
                                            Quitar
                                        </button>
                                    </div>
                                </div>

                                <img v-if="voucherPreview" :src="voucherPreview" alt="Voucher" class="mt-3 max-h-48 rounded-md border border-gray-200 object-contain dark:border-gray-700" />
                            </div>
                            <InputError :message="form.errors.voucher" class="mt-2" />
                        </div>

                        <!-- Casillas legales visibles, configuradas en Configuraciones > Textos base -->
                        <div v-if="legalChecks.length" class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
                            <p class="mb-1 text-sm font-semibold text-gray-800 dark:text-white">
                                Documentos legales
                            </p>
                            <p class="mb-3 text-xs text-gray-500 dark:text-gray-400">
                                Debes leer y aceptar las casillas para enviar tus datos.
                            </p>

                            <div class="space-y-3">
                                <div v-for="check in legalChecks" :key="check.field" class="flex items-start gap-3">
                                    <input
                                        :id="check.field"
                                        v-model="form[check.field]"
                                        type="checkbox"
                                        class="form-checkbox mt-0.5 shrink-0 text-primary"
                                    />
                                    <label :for="check.field" class="text-sm text-gray-600 dark:text-gray-300">
                                        <template v-if="check.url">
                                            {{ labelParts(check.label).before }}<a
                                                :href="check.url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="hover:underline"
                                            >{{ labelParts(check.label).link }}</a>{{ labelParts(check.label).after }}
                                        </template>
                                        <template v-else>{{ check.label }}</template>
                                    </label>
                                </div>
                            </div>

                            <InputError :message="legalError" class="mt-2" />
                        </div>

                        <div v-if="showSubmitButton" class="mt-6 flex flex-col items-end gap-2">
                            <p
                                v-if="! legalAccepted"
                                class="text-xs text-amber-600 dark:text-amber-400"
                            >
                                Acepta los documentos legales para habilitar el envio.
                            </p>
                            <button
                                type="submit"
                                class="btn btn-primary"
                                :class="{ 'opacity-50': form.processing || ! legalAccepted }"
                                :disabled="form.processing || ! legalAccepted"
                                @mousedown="markSubmitting"
                            >
                                <IconLoader v-if="form.processing" class="w-4 h-4 mr-2 animate-spin" />
                                {{ isRejected ? "Reenviar confirmacion" : "Enviar confirmacion" }}
                            </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
        <SummaryModal
            :total-soles-label="totalInSoles ? `≈ S/ ${totalInSoles}` : null"
            :first-installment-soles-label="firstInstallmentInSoles ? `≈ S/ ${firstInstallmentInSoles}` : null"
            ref="summaryModal"
            :form="form"
            :negotiation="negotiation"
            :document-type-options="documentTypeOptions"
            :countries="countries"
            :foreign-location="isForeignLocation"
            :boleta-tercero="boletaTercero"
            :payment-evidence="isMercadoPagoEvidence"
            :total-label="totalAmount"
            @confirm="confirmNegotiation"
            @cancel="markEmailCheckAvailable"
        />
    </GuestLayout>
</template>
