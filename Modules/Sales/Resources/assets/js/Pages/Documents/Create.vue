<script setup>
 import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
    import PrimaryButton from '@/Components/PrimaryButton.vue';
    import SuccessButton from '@/Components/SuccessButton.vue';
    import SearchClients from './Partials/SearchClients.vue';
    import SearchProducts from './Partials/SearchProducts.vue';
    import { faPlus, faXmark, faMagnifyingGlass } from "@fortawesome/free-solid-svg-icons";
    import { Head, useForm } from '@inertiajs/vue3';
    import InputError from '@/Components/InputError.vue';
    import { ref, onMounted, watch, computed } from 'vue';
    import Swal2 from 'sweetalert2';
    import { Link, router } from '@inertiajs/vue3';
    import Navigation from '@/Components/vristo/layout/Navigation.vue';
    import ModalLarge from '@/Components/ModalLarge.vue';
    import TextInput from '@/Components/TextInput.vue';
    import InputLabel from '@/Components/InputLabel.vue';
    import { useAppStore } from '@/stores/index';
    import { calcularMontosPorCuota } from '../../utilities/paymentCalculations'; // Ajusta la ruta según sea necesario


    const props = defineProps({
        payments: {
            type: Object,
            default: () => ({}),
        },
        client: {
            type: Object,
            default: () => ({}),
        },
        documentTypes: {
            type: Object,
            default: () => ({}),
        },
        company:{
            type: Object,
            default: () => ({}),
        },
        saleDocumentTypes:{
            type: Object,
            default: () => ({}),
        },
        departments: {
            type: Object,
            default: () => ({}),
        },
        unitTypes: {
            type: Object,
            default: () => ({}),
        },
        type_operation: {
            type: String,
            default: () => ({}),
        },
        taxes: {
            type: Object,
            default: () => ({}),
        },
        healthBillingDraft: {
            type: Object,
            default: null,
        },
        multiCurrency: {
            type: Object,
            default: () => ({ enabled: false, currencies: [] }),
        }
    });

    const formDocument = useForm({
        client_id: props.client.id,
        client_name: props.client.number+"-"+props.client.full_name,
        client_rzn_social: props.client.full_name,
        client_ubigeo: props.client.ubigeo,
        client_dti: props.client.document_type_id,
        client_number: props.client.number,
        client_ubigeo_description: props.company.city,
        client_direction: props.company.fiscal_address,
        client_phone: props.client.telephone,
        client_email: props.client.email,
        sale_documenttype_id: 2,
        type_operation: props.type_operation,
        currency: 'PEN',
        serie: null,
        date_issue: null,
        date_end: null,
        items:[],
        total_discount: 0,
        total_igv: 0,
        percentage_igv: 0,
        total: 0,
        total_taxed: 0, //operaciones gravadas
        // Sin medio de pago preseleccionado: el cobro debe declararlo siempre.
        payments: [{
            type:null,
            reference: null,
            amount:0
        }],
        additional_description: null,
        forma_pago: 'Contado',
        // Decisión de detracción: null = todavía no se eligió.
        detraccion_auto: null,
        quotas: {
            number: 1,
            days: 15,
            amounts: [],
            end_month: false,
            amount: null
        }
    });

    const series = ref([]);

    const getSeriesByDocumentType = () => {
        let did = formDocument.sale_documenttype_id;
        axios.get(route('sale_document_series',did)).then((res) => {
            if (res.data.status) {
                series.value = res.data.series;
                formDocument.serie = series.value[0].id;
            } else {
                Swal2.fire({
                    title: 'Información Importante',
                    text: 'No existe serie para este local o tipo de documento',
                    icon: 'info',
                    showDenyButton: true,
                    showCancelButton: false,
                    confirmButtonText: 'Ok',
                    denyButtonText: `Crear serie`,
                    padding: '2em',
                    customClass: 'sweet-alerts',
                }).then((result) => {
                    if (result.isDenied) {
                        router.visit(route('establishments.index'),{
                            method: 'get'
                        });
                    }
                })
            }
        });
    }

    onMounted(() => {
        getSeriesByDocumentType();
        getCurrentDate();
        startTaxes();
        applyHealthBillingDraft();
    });

    const taxes = ref({});
    const startTaxes = () => {

        let igv = parseFloat(props.taxes.igv);
        let icbper = parseFloat(props.taxes.icbper);

        let xa = {
            nfactorIGV: (igv / 100) + 1,
            rfactorIGV: (igv / 100),
            icbper: icbper
        }
        taxes.value = xa;
    }

    // ===== Moneda del comprobante (PTM0004) =====
    // Los precios del catalogo viven en soles: en pantalla se muestran en la
    // moneda seleccionada y al servidor se envian en soles + currency
    // (el TC vigente lo resuelve el servidor con ExchangeRateService).
    const baseCurrency = (props.multiCurrency?.currencies || []).find((c) => c.base) || { code: 'PEN', symbol: 'S/', base: true };
    const selectedCurrency = ref('PEN');
    const previousCurrency = ref('PEN');
    const currentCurrency = computed(() =>
        (props.multiCurrency?.currencies || []).find((c) => c.code === selectedCurrency.value) || baseCurrency
    );
    const currencySymbol = computed(() => currentCurrency.value.symbol || 'S/');
    const isBaseCurrency = computed(() => !!currentCurrency.value.base);
    const activeExchangeRate = computed(() => (isBaseCurrency.value ? null : currentCurrency.value.exchange_rate || null));

    // Medios de pago según la moneda elegida. Con Tesorería activa cada medio
    // trae su moneda; si no viene (Tesorería desactivada), se muestra igual.
    const availablePayments = computed(() => {
        const code = String(selectedCurrency.value || 'PEN').toUpperCase();
        const list = Array.isArray(props.payments) ? props.payments : Object.values(props.payments || {});
        const forCurrency = list.filter((payment) => {
            const methodCurrency = payment?.currency_type_id;
            return !methodCurrency || String(methodCurrency).toUpperCase() === code;
        });

        // Si Tesorería no tiene cuentas en la moneda elegida (por ejemplo USD),
        // se ofrecen los medios activos igual: el cobro se registra en soles al
        // tipo de cambio del comprobante. Sin esto, el contado en dólares queda
        // bloqueado porque el selector aparece vacío.
        return forCurrency.length ? forCurrency : list;
    });

    // Convierte un precio entre monedas (rate null = moneda base PEN).
    // Solo redondea a 2 decimales cuando realmente hay conversion.
    const convertPrice = (value, rateFrom, rateTo) => {
        let v = parseFloat(value);
        if (isNaN(v)) v = 0;
        const inSoles = rateFrom ? v * rateFrom : v;
        const converted = rateTo ? inSoles / rateTo : inSoles;
        return rateFrom || rateTo ? parseFloat(converted.toFixed(2)) : converted;
    };

    const recalculateAllItems = () => {
        formDocument.items.forEach((item, index) => calculateTotals(index));
    };

    const onCurrencyChange = () => {
        const next = selectedCurrency.value;
        const prev = previousCurrency.value;
        if (next === prev) {
            return;
        }

        const nextCurrency = currentCurrency.value;
        if (!nextCurrency.base && !nextCurrency.exchange_rate) {
            Swal2.fire({
                title: 'Tipo de cambio no disponible',
                text: 'No hay tipo de cambio vigente para dólares. Usa el botón «Cambio de moneda» del header para consultarlo a SUNAT.',
                icon: 'warning',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
            selectedCurrency.value = prev;
            return;
        }

        const rateFrom = prev === baseCurrency.code
            ? null
            : ((props.multiCurrency?.currencies || []).find((c) => c.code === prev)?.exchange_rate || null);
        const rateTo = nextCurrency.base ? null : nextCurrency.exchange_rate;

        formDocument.items.forEach((item) => {
            item.unit_price = convertPrice(item.unit_price, rateFrom, rateTo);
            item.discount = convertPrice(item.discount, rateFrom, rateTo);
        });

        previousCurrency.value = next;
        recalculateAllItems();

        // Si el medio elegido no pertenece a la nueva moneda, se limpia.
        const validIds = new Set(availablePayments.value.map((payment) => payment.id));
        formDocument.payments.forEach((pago) => {
            if (pago.type && !validIds.has(pago.type)) {
                pago.type = null;
            }
        });
    };

    const applyHealthBillingDraft = () => {
        if (!props.healthBillingDraft?.items?.length) {
            return;
        }

        const client = props.healthBillingDraft.client;

        if (client) {
            formDocument.client_id = client.id;
            formDocument.client_name = `${client.number}-${client.full_name}`;
            formDocument.client_rzn_social = client.full_name;
            formDocument.client_ubigeo = client.ubigeo;
            formDocument.client_dti = client.document_type_id;
            formDocument.client_number = client.number;
            formDocument.client_direction = client.address || formDocument.client_direction;
            formDocument.client_phone = client.telephone;
            formDocument.client_email = client.email;
        }

        formDocument.items = props.healthBillingDraft.items.map((item) => ({
            ...item,
            v_sale: 0,
            m_igv: 0,
            total: 0,
        }));

        formDocument.additional_description = props.healthBillingDraft.additional_description || formDocument.additional_description;
        formDocument.items.forEach((item, index) => calculateTotals(index));
    }

    const getCurrentDate = () => {
        const currentDate = new Date();
        const year = currentDate.getFullYear();
        const month = String(currentDate.getMonth() + 1).padStart(2, '0'); // Los meses son base 0, por eso se suma 1
        const day = String(currentDate.getDate()).padStart(2, '0');

        // Formato de fecha: YYYY-MM-DD
        formDocument.date_issue = `${year}-${month}-${day}`;
        formDocument.date_end = `${year}-${month}-${day}`;
    };

    const getDataClient = async (data) => {

        if(formDocument.sale_documenttype_id == 2){
            formDocument.client_id = data.id;
            formDocument.client_name = data.number+"-"+data.full_name;
            formDocument.client_rzn_social = data.full_name;
            formDocument.client_ubigeo_description = data.ubigeo_description;
            formDocument.client_ubigeo = data.ubigeo;
            formDocument.client_direction = data.address;
            formDocument.client_dti = data.document_type_id;
            formDocument.client_number = data.number;
            formDocument.client_phone = data.telephone;
            formDocument.client_email = data.email;
        }else{
            if(data.document_type_id == '6'){
                formDocument.client_id = data.id;
                formDocument.client_name = data.number+"-"+data.full_name;
                formDocument.client_ubigeo_description = data.ubigeo_description;
                formDocument.client_ubigeo = data.ubigeo;
                formDocument.client_direction = data.address;
                formDocument.client_dti = data.document_type_id;
                formDocument.client_number = data.number;
                formDocument.client_phone = data.telephone;
                formDocument.client_email = data.email;
                formDocument.client_rzn_social = data.full_name;
            }else{
                Swal2.fire({
                    title: 'Información Importante',
                    text: "El cliente no cuenta con ruc para emitir una factura",
                    icon: 'info',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
            }
        }
        displayModalClientSearch.value = false;

    }

    const displayModalClientSearch = ref(false);
    const saleDocumentTypesId = ref({});

    const openModalClientSearch = () => {
        displayModalClientSearch.value = true;
        saleDocumentTypesId.value = formDocument.sale_documenttype_id
    }
    const closeModalClientSearch = () => {
        saleDocumentTypesId.value =  null;
        displayModalClientSearch.value = false;
    }
    const newItems = () => {
        let item = {
            id: null,
            description: null,
            is_product: true,
            unit_type: 'NIU',
            quantity: 1,
            unit_price: 0,
            discount: 0,
            total: 0,
            afe_igv: 10,
            size: null,
            m_igv: 0,
            presentations: null,
            icbper: false
        }
        formDocument.items.push(item);
    }

    const removeItem = (key) => {
        //let t = parseFloat(formDocument.items[key].total);
        //formDocument.total = parseFloat(formDocument.total) - t;
        removeCalculateTotals(key);
        formDocument.items.splice(key,1);

    }

    const calculateTotals = (key) => {
        let c = parseFloat(formDocument.items[key].quantity) ?? 0;
        let p = parseFloat(formDocument.items[key].unit_price) ?? 0;
        let d = parseFloat(formDocument.items[key].discount) ?? 0;

        let vu = p / taxes.value.nfactorIGV; //valor unitario
        let fa = ((d * 100) / p) / 100; //factor del descuento
        let md = fa * vu * c; //monto del descuento
        let bi = (vu * c) - md; //base igv
        let mi = bi * taxes.value.rfactorIGV; //total igv por item
        let st = ((vu * c) - md) + mi;
        let vs = (vu * c) - md;
        // Verificar si el resultado es NaN y asignar 0 en su lugar
        if (isNaN(st)) {
            st = 0;
        }
        if (isNaN(mi)) {
            mi = 0;
        }
        if (isNaN(vs)) {
            vs = 0;
        }

        formDocument.items[key].m_igv = mi.toFixed(2);
        formDocument.items[key].total = st.toFixed(2);
        formDocument.items[key].v_sale = vs.toFixed(2);

        // Calcular la suma de los totales de todos los items
        formDocument.total = formDocument.items.reduce((acc, item) => acc + parseFloat(item.total), 0).toFixed(2);
        formDocument.total_discount = formDocument.items.reduce((acc, item) => acc + (parseFloat(item.discount)*c), 0).toFixed(2);
        formDocument.total_taxed = formDocument.items.reduce((acc, item) => acc + parseFloat(item.v_sale), 0).toFixed(2);
        formDocument.total_igv = formDocument.items.reduce((acc, item) => acc + parseFloat(item.m_igv), 0).toFixed(2);
        formDocument.payments[0].amount = formDocument.total;

    }

    const removeCalculateTotals = (key) => {
        formDocument.payments = [];
        formDocument.total = (parseFloat(formDocument.total) - parseFloat(formDocument.items[key].total)).toFixed(2);
        formDocument.total_discount = (parseFloat(formDocument.total_discount) - parseFloat(formDocument.items[key].discount)).toFixed(2);
        formDocument.total_taxed = (parseFloat(formDocument.total_taxed) - parseFloat(formDocument.items[key].v_sale)).toFixed(2);
        formDocument.total_igv = (parseFloat(formDocument.total_igv) - parseFloat(formDocument.items[key].m_igv)).toFixed(2);

        formDocument.payments.push({
            type:null,
            reference: null,
            amount: formDocument.total
        });

    }


    const onUnitTypeChange = (row) => {
        if (row.unit_type === 'ZZ') {
            row.is_product = false;
        } else if (row.unit_type === 'NIU') {
            row.is_product = true;
        }
    }

    const onIsProductChange = (row) => {
        if (row.is_product) {
            row.unit_type = 'NIU';
        }
    }

    ////imprimir documento
    const downloadDocument = (id,type,file) => {
        let url = route('saledocuments_download',[id, type,file])
        window.open(url, "_blank");
    }

    // Factura desde S/ 700: hay que preguntar quién hará la detracción.
    const detractionThreshold = 700;
    const detractionPercent = 12;
    // El umbral y el monto de detracción se evalúan en soles: SUNAT exige la
    // detracción en PEN aunque la factura esté en dólares.
    const totalEnSoles = computed(() => {
        const total = Number(formDocument.total || 0);
        const rate = Number(activeExchangeRate.value || 0);
        return rate > 0 ? total * rate : total;
    });
    const requiresDetraction = computed(() =>
        Number(formDocument.sale_documenttype_id) === 1
        && totalEnSoles.value >= detractionThreshold
    );
    // Monto en soles al tipo de cambio del momento (S/ por US$ 1).
    const exchangeRateNumber = computed(() => Number(activeExchangeRate.value || 0));
    const isUsdInvoice = computed(() => !isBaseCurrency.value && exchangeRateNumber.value > 0);
    // Formato de importes: 1,000.00 (igual que el PDF).
    const fmt = (value) => Number(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    // Igual que el XML de SUNAT: la detracción en soles se redondea hacia
    // arriba al sol (300 USD x 3.425 x 12 % = S/ 124.00).
    const detractionRawAmount = computed(() => totalEnSoles.value * detractionPercent / 100);
    const detractionAmount = computed(() =>
        Math.ceil(Number(detractionRawAmount.value.toFixed(6)))
    );
    const detractionRoundedUp = computed(() =>
        Math.abs(detractionAmount.value - detractionRawAmount.value) > 0.000001
    );
    // Detracción llevada a la moneda del comprobante (en dólares se divide
    // entre el TC para restarla del total en dólares).
    const detractionAmountInCurrency = computed(() =>
        isUsdInvoice.value ? detractionAmount.value / exchangeRateNumber.value : detractionAmount.value
    );
    const netPaymentInCurrency = computed(() => Math.max(0,
        Number(formDocument.total || 0) - detractionAmountInCurrency.value
    ));
    // Texto del cálculo usado; se muestra en el aviso de guardado y en el bloque de detracción.
    const detractionCalculationText = computed(() => {
        const rounding = detractionRoundedUp.value ? ' (redondeada al sol superior)' : '';
        if (isUsdInvoice.value) {
            return `Total US$ ${fmt(formDocument.total)} × tipo de cambio S/ ${fmt(exchangeRateNumber.value)} = S/ ${fmt(totalEnSoles.value)}; `
                + `detracción ${detractionPercent} % = S/ ${fmt(detractionAmount.value)}${rounding}`;
        }
        return `Total S/ ${fmt(formDocument.total)} × ${detractionPercent} % = S/ ${fmt(detractionAmount.value)}${rounding}`;
    });

    const saveDocument = () => {

        formDocument.processing = true

        // El comprobante al contado no puede emitirse sin decir por dónde entró
        // el dinero: si falta el medio de pago, no llega al libro de tesorería.
        if (formDocument.forma_pago !== 'Credito' && formDocument.payments.some((pago) => !pago.type)) {
            window.alertaSistema(
                'Falta el medio de pago',
                'Selecciona el medio de pago de cada cobro antes de generar el comprobante.',
                'warning'
            );
            formDocument.processing = false;
            return;
        }

        // La factura sujeta a detracción no se emite sin decidir quién la hará.
        if (requiresDetraction.value && formDocument.detraccion_auto === null) {
            window.alertaSistema(
                'Falta decidir la detracción',
                `La factura supera S/ ${detractionThreshold} y está sujeta al ${detractionPercent} % (S/ ${detractionAmount.value.toFixed(2)}). ${detractionCalculationText.value}. Indica si el cliente depositará la detracción o si la empresa hará la auto-detracción después.`,
                'warning'
            );
            formDocument.processing = false;
            return;
        }

        formDocument.detraccion_auto = requiresDetraction.value
            ? Boolean(formDocument.detraccion_auto)
            : false;

        if(formDocument.serie){
            if(formDocument.client_dti != 6 && formDocument.sale_documenttype_id == 1){
                Swal2.fire({
                    title: 'Información Importante',
                    text: "El cliente debe tener ruc para emitir una factura",
                    icon: 'error',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                formDocument.processing = false
                return;

            }

            formDocument.currency = selectedCurrency.value;

            axios.post(route('saledocuments_store'), formDocument ).then((res) => {
                console.log(res)
                if (res.data?.success === false) {
                    Swal2.fire({
                        title: 'Error SQL / Exception 500',
                        text: res.data.message,
                        icon: 'error',
                        padding: '2em',
                        customClass: 'sweet-alerts',
                    });
                    formDocument.processing = false
                    return
                }

                formDocument.client_id = props.client.id,
                formDocument.client_name = props.client.number+"-"+props.client.full_name,
                formDocument.client_ubigeo = props.client.ubigeo,
                formDocument.client_dti = props.client.document_type_id,
                formDocument.client_number = props.client.number,
                formDocument.client_ubigeo_description = props.company.city,
                formDocument.client_direction = props.company.fiscal_address,
                formDocument.client_phone = props.client.telephone,
                formDocument.client_email = props.client.email,
                formDocument.sale_documenttype_id = 2,
                formDocument.type_operation = props.type_operation,
                formDocument.currency = 'PEN',
                selectedCurrency.value = 'PEN';
                previousCurrency.value = 'PEN';
                formDocument.serie = null
                formDocument.items = [];
                formDocument.total_discount = 0;
                formDocument.total_igv = 0;
                formDocument.total = 0;
                formDocument.total_taxed = 0;
                formDocument.payments = [{
                    type:null,
                    reference: null,
                    amount:0
                }];
                formDocument.additional_description = null;
                getSeriesByDocumentType();
                formDocument.processing =  false;
                formDocument.forma_pago = 'Contado'
                Swal2.fire({
                    title: 'Comprobante '+ res.data.invoice_serie +'-'+ res.data.invoice_correlative+ ' creado con éxito',
                    text: "¿deseas enviar a sunat y/o Imprimir?",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Enviar Ahora',
                    cancelButtonText: 'Seguir vendiendo',
                    showDenyButton: true,
                    denyButtonText: `Solo Imprimir`,
                    denyButtonColor: '#5E5A5A',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                }).then((result) => {
                    if (result.isConfirmed) {
                        if(res.data.invoice_type_doc == '01'){
                            sendSunatDocumentCreated(res.data)
                        }else{
                            Swal2.fire({
                                title: 'Información Importante',
                                text: "Las boletas se envian mediante un resumen",
                                icon: 'info',
                                padding: '2em',
                                customClass: 'sweet-alerts',
                            });
                        }
                    } else if (result.isDenied) {
                        downloadDocument(res.data.id,res.data.invoice_type_doc,'PDF')
                    }
                });
            }).catch(function (error) {
                setFormError(error);
            });
        }else{
            Swal2.fire({
                title: 'Información Importante',
                text: "Elejir serie de documento",
                icon: 'error',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
            formDocument.processing = false
            return;
        }
    }


    const setFormError = (error) => {
        let validationErrors = error.response.data.errors;

        if(error.status == 422){
            if (validationErrors && validationErrors.corelative) {
                const corelativeErrors = validationErrors.corelative;
                for (let i = 0; i < corelativeErrors.length; i++) {
                    formDocument.setError('corelative', corelativeErrors[i]);
                }
            }
            if (validationErrors && validationErrors.serie) {
                const serieErrors = validationErrors.serie;
                for (let i = 0; i < serieErrors.length; i++) {
                    formDocument.setError('serie', serieErrors[i]);
                }
            }
            if (validationErrors && validationErrors.client_name) {
                const client_nameErrors = validationErrors.client_name;
                for (let i = 0; i < client_nameErrors.length; i++) {
                    formDocument.setError('client_name', client_nameErrors[i]);
                }
            }
            if (validationErrors && validationErrors.total) {
                const totalErrors = validationErrors.total;
                for (let i = 0; i < totalErrors.length; i++) {
                    formDocument.setError('total', totalErrors[i]);
                }
            }

            if (validationErrors && validationErrors.client_rzn_social) {
                const client_rzn_socialErrors = validationErrors.client_rzn_social;
                for (let i = 0; i < client_rzn_socialErrors.length; i++) {
                    formDocument.setError('client_rzn_social', client_rzn_socialErrors[i]);
                }
            }

            if (validationErrors && validationErrors.items) {
                const itemsErrors = validationErrors.items;

                for (let i = 0; i < itemsErrors.length; i++) {
                    formDocument.setError('items.'+index+'.quantity', itemsErrors[i]);
                }
            }
            if (validationErrors && validationErrors.payments) {
                const paymentsErrors = validationErrors.payments;

                for (let i = 0; i < paymentsErrors.length; i++) {
                    formDocument.setError('payments.'+index+'.amount', paymentsErrors[i]);
                }
            }
            showAlertMessage('Faltan ingresar datos importantes','error')
        }else{
            showAlertMessage(error.message,'error')
        }
        formDocument.processing =  false;
    }

    const showAlertMessage = async (msg, xicon = 'success') => {
        const toast = Swal2.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 5000,
            padding: '2em',
            customClass: 'sweet-alerts',
        });
        toast.fire({
            icon: xicon,
            title: msg,
            padding: '2em',
            customClass: 'sweet-alerts',
        });
    }

    const addPayment = () => {
        let ar = {
            type:null,
            reference: null,
            amount:0
        };
        formDocument.payments.push(ar);
    };
    const removePayment = (index) => {
        if(index>0){
            formDocument.payments.splice(index,1);
        }
    };

    const displaySearchProducts = ref(false);
    const closeSearchProducus = () => {
        displaySearchProducts.value = false;
    }

    const getDataTable = async (data) => {
        // El catalogo trae precios en soles: si el comprobante esta en otra
        // moneda, convertimos a la moneda de visualizacion actual.
        if (!isBaseCurrency.value && activeExchangeRate.value) {
            data.unit_price = convertPrice(data.unit_price, null, activeExchangeRate.value);
            data.discount = convertPrice(data.discount ?? 0, null, activeExchangeRate.value);
        }

        let c = parseFloat(data.quantity) ?? 0;
        let p = parseFloat(data.unit_price) ?? 0;
        let d = parseFloat(data.discount) ?? 0;

        let vu = p / taxes.value.nfactorIGV; //valor unitario
        let fa = ((d * 100) / p) / 100; //factor del descuento
        let md = fa * vu * c; //monto del descuento
        let bi = (vu * c) - md; //base igv
        let mi = bi * taxes.value.rfactorIGV; //total igv por item
        let st = ((vu * c) - md) + mi;
        let vs = (vu * c) - md;

        // Verificar si el resultado es NaN y asignar 0 en su lugar
        if (isNaN(st)) {
            st = 0;
        }
        if (isNaN(mi)) {
            mi = 0;
        }
        if (isNaN(vs)) {
            vs = 0;
        }
        if (isNaN(md)) {
            md = 0;
        }
        data.m_igv = mi.toFixed(2);
        data.total = st.toFixed(2);
        data.v_sale = vs.toFixed(2);

        let tt = parseFloat(formDocument.total) + st;
        let td = parseFloat(formDocument.total_discount) + md;
        let tx = parseFloat(formDocument.total_taxed) + vs;
        let ti = parseFloat(formDocument.total_igv) + mi;
        // Calcular la suma de los totales de todos los items

        formDocument.total = tt.toFixed(2);
        formDocument.total_discount = td.toFixed(2);
        formDocument.total_taxed = tx.toFixed(2);
        formDocument.total_igv = ti.toFixed(2);
        formDocument.items.push(data);
        formDocument.payments[0].amount = formDocument.total;
        displaySearchProducts.value = false;
    }

    const sendSunatDocumentCreated = (document) => {
        Swal2.fire({
            title: document.invoice_serie+'-'+document.number,
            text: 'Enviar documento',
            showCancelButton: true,
            confirmButtonText: 'Enviar',
            showLoaderOnConfirm: true,
            padding: '2em',
            customClass: 'sweet-alerts',
            preConfirm: () => {
                return axios.get(route('saledocuments_send', [document.id,document.invoice_type_doc]), { timeout: 120000 }).then((res) => {
                    if (res.data.manual) {
                        return res;
                    }
                    if (!res.data.success) {
                        var cadena = `Error código: ${res.data.code}<br>Descripción:${res.data.message}`;
                        let notes = res.data.notes;
                        if (notes) {
                            cadena += `<br>Nota: ${notes}`;
                        }
                        Swal2.showValidationMessage(cadena)
                        router.visit(route('saledocuments_list'), { replace: true });
                    }
                    return res
                }).catch((error) => {
                    const msg = error.code === 'ECONNABORTED'
                        ? 'El envío a SUNAT está tardando demasiado. Verifica la conexión o intente de nuevo.'
                        : (error.response?.data?.message || 'No se pudo enviar el documento. Verifique la conexión con SUNAT.');
                    Swal2.showValidationMessage(msg);
                });
            },
            allowOutsideClick: () => !Swal2.isLoading(),
            backdrop: true
        }).then(async (result) => {
            const data = result.value && result.value.data;

            if (result.isConfirmed && data && data.manual) {
                await window.alertaSistema(
                    'No se pudo enviar a SUNAT',
                    data.message,
                    'error',
                    { duration: 0 }
                );

                router.visit(route('saledocuments_list'), { replace: true });

                return;
            }

            if (result.isConfirmed && data && data.success) {
                var cadena = "";
                let array = JSON.parse(result.value.data.notes || '[]');
                for (var i = 0; i < array.length; i++) {
                    cadena += array[i] + "<br>";
                }

                Swal2.fire({
                    title: `${result.value.data.message}`,
                    html: `${cadena}`,
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                }).then(() => {
                    router.visit(route('saledocuments_list'),{
                        method: 'get'
                    });
                });

            }
        });
    }
    const asetUrl = assetUrl;

    const displayModalQuotas = ref();

    const openModalQuotas = () => {
        if(formDocument.forma_pago == 'Credito' && formDocument.total > 0){
            displayModalQuotas.value = true;
            formDocument.quotas.amount = formDocument.total;
        } else {
            displayModalQuotas.value = false;
        }
    }

    const closeModalQuotas = () => {
        displayModalQuotas.value = false;
    }
    // Watcher para recalcular las cuotas cuando cambian las dependencias
    watch(() => [
        formDocument.total,
        formDocument.quotas.number,
        formDocument.quotas.end_month,
        formDocument.quotas.days,
        formDocument.date_issue,
        formDocument.forma_pago
    ], ([newTotal, newNumber, newEndMonth, newDays, newDateIssue, newFormaPago]) => {
        if (newFormaPago === 'Credito') {
            formDocument.quotas.amounts = calcularMontosPorCuota(
                newTotal,
                newNumber,
                newDateIssue,
                newEndMonth,
                newDays
            );
        } else {
            formDocument.quotas.amounts = []; // Limpiar cuotas si no es a crédito
        }
    }, { immediate: true }); // 'immediate: true' para que se ejecute la primera vez al montar el componente

    const cuotasCalculadas = () => {
        showAlert()
        displayModalQuotas.value = false;
    }

    const showAlert = async () => { // Puedes renombrarla a algo más descriptivo si quieres
        const toast = Swal2.mixin({ // Usamos Swal directamente si ya lo importaste como Swal
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            showCloseButton: true,
        });

        toast.fire({
            html: `
                <div class="flex">
                    <div class="shrink-0">
                        <svg class="size-5 text-gray-100 mt-1 dark:text-neutral-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640">
                            <path fill="currentColor" d="M192 96C156.7 96 128 124.7 128 160L128 384C128 419.3 156.7 448 192 448L544 448C579.3 448 608 419.3 608 384L608 160C608 124.7 579.3 96 544 96L192 96zM368 192C412.2 192 448 227.8 448 272C448 316.2 412.2 352 368 352C323.8 352 288 316.2 288 272C288 227.8 323.8 192 368 192zM192 216L192 168C192 163.6 195.6 160 200 160L248 160C252.4 160 256.1 163.6 255.5 168C251.9 197 228.9 219.9 200 223.5C195.6 224 192 220.4 192 216zM192 328C192 323.6 195.6 319.9 200 320.5C229 324.1 251.9 347.1 255.5 376C256 380.4 252.4 384 248 384L200 384C195.6 384 192 380.4 192 376L192 328zM536 223.5C507 219.9 484.1 196.9 480.5 168C480 163.6 483.6 160 488 160L536 160C540.4 160 544 163.6 544 168L544 216C544 220.4 540.4 224.1 536 223.5zM544 328L544 376C544 380.4 540.4 384 536 384L488 384C483.6 384 479.9 380.4 480.5 376C484.1 347 507.1 324.1 536 320.5C540.4 320 544 323.6 544 328zM80 216C80 202.7 69.3 192 56 192C42.7 192 32 202.7 32 216L32 480C32 515.3 60.7 544 96 544L488 544C501.3 544 512 533.3 512 520C512 506.7 501.3 496 488 496L96 496C87.2 496 80 488.8 80 480L80 216z"/>
                        </svg>
                    </div>
                    <div class="ms-4">
                        <h3 class="text-gray-100 font-semibold dark:text-white">
                            Cuotas programadas con éxito
                        </h3>
                        <div class="mt-1 text-sm text-gray-100 dark:text-neutral-400">
                            ${formDocument.quotas.number } pagos cada ${formDocument.quotas.end_month ? 'fin de mes' : formDocument.quotas.days +' días'}
                        </div>
                        <div class="mt-4">
                        <div class="flex gap-x-3">
                            <button id="reopenModalBtn" type="button" class="text-blue-300 decoration-2 hover:underline font-medium text-sm focus:outline-hidden focus:underline dark:text-blue-500">
                                Ver cuotas
                            </button>
                        </div>
                        </div>
                    </div>
                </div>

            `, // Usamos 'html' para insertar el botón
            padding: '2em',
            customClass: {
                // Puedes agregar clases personalizadas aquí si las necesitas para el toast en general
                // por ejemplo, para ajustar el ancho o el estilo del texto.
                // popup: 'sweet-alerts', // Si esta clase define el ancho del popup, puede afectar el toast
                title: 'text-sm' // Ejemplo para hacer el título más pequeño
            },
            didOpen: (toastElement) => {
                // Este callback se ejecuta cuando el toast está visible en el DOM
                const reopenBtn = toastElement.querySelector('#reopenModalBtn');
                if (reopenBtn) {
                    reopenBtn.addEventListener('click', () => {
                        displayModalQuotas.value = true; // Abre el modal
                        Swal2.close(); // Cierra el toast inmediatamente al hacer clic en el botón
                    });
                }
            }
        });
    };
</script>
<template>
    <AppLayout title="Punto de Ventas">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>

        <Navigation :routeModule="route('sales_dashboard')" :titleModule="'Facturación Electrónica'"
            :data="[
                {title: 'Crear Documentos'}
            ]"
        />
        <div class="mt-5">
            <div class="flex-shrink max-w-full w-full mb-6">
                <div class="panel">
                    <div class="flex justify-between items-center pb-4 border-b border-gray-200 dark:border-gray-700 mb-3">
                        <div class="flex flex-col">
                            <div class="text-3xl font-bold mb-1">
                                <img v-if="company.logo == '/img/logo176x32.png'" style="width: 242px;height: 53.2333px;" class="inline-block h-auto ltr:mr-2 rtl:ml-2" :src="company.logo">
                                <img v-else style="width: 242px;height: 53.2333px;" class="inline-block h-auto ltr:mr-2 rtl:ml-2" :src="asetUrl+'storage/'+company.logo">
                            </div>
                            <p class="text-sm"><template v-if="company.city">{{ company.city }}<br></template>{{ company.fiscal_address }}</p>
                        </div>
                        <div class="text-4xl uppercase font-bold">
                            <select @change="getSeriesByDocumentType" v-model="formDocument.sale_documenttype_id" class="w-full appearance-none text-3xl rounded-xl text-center font-extrabold text-blue-800 border-4  py-6 px-4 bg-green-100">
                                <option v-for="(type, index) in saleDocumentTypes" :value="type.id"> {{  type.description  }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-row justify-between py-2">
                        <div class="flex-1 pr-4 ">
                            <div class="grid grid-cols-3 gap-4 justify-between mb-1">
                                <div style="font-size: 14px;" class="col-span-3 sm:col-span-1 uppercase">Cliente:</div>
                                <div class="col-span-3 sm:col-span-2 ltr:text-right rtl:text-left">
                                    <input @click="openModalClientSearch" @input="openModalClientSearch" :value="formDocument.client_name" class="form-input form-input-sm" type="text" />
                                    <SearchClients
                                        :display="displayModalClientSearch"
                                        :closeModalClient="closeModalClientSearch"
                                        @clientId="getDataClient"
                                        :clientDefault="client"
                                        :documentTypes="documentTypes"
                                        :saleDocumentTypes="saleDocumentTypesId"
                                        :ubigeo="departments"
                                    />
                                   <div><InputError :message="formDocument.errors.client_id" class="mt-2" /></div>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-4 justify-between mb-1">
                                <div style="font-size: 14px;" class="col-span-3 sm:col-span-1 uppercase">Ciudad:</div>
                                <div class="col-span-3 sm:col-span-2 ltr:text-right rtl:text-left">
                                    <input :value="formDocument.client_ubigeo_description" class="form-input form-input-sm" disabled type="text" />
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-4 justify-between mb-1">
                                <div style="font-size: 14px;" class="col-span-3 sm:col-span-1 uppercase">Dirección:</div>
                                <div class="col-span-3 sm:col-span-2 ltr:text-right rtl:text-left">
                                    <input :value="formDocument.client_direction" class="form-input form-input-sm" disabled type="text" />
                                </div>
                            </div>
                        </div>
                        <div class="flex-1">
                            <div class="flex justify-between mb-1">
                                <div style="font-size: 14px;" class="flex-1 uppercase">Serie:</div>
                                <div class="flex-1 ltr:text-right rtl:text-left">
                                    <select v-model="formDocument.serie" class="form-select text-white-dark py-1.5 text-xs">
                                        <option v-for="(serie) in series" :value="serie.id" >{{ serie.description }}</option>
                                    </select>
                                    <InputError :message="formDocument.errors.serie" class="mt-2" />
                                </div>
                            </div>
                            <div class="flex justify-between mb-1">
                                <div style="font-size: 14px;" class="flex-1 uppercase">Fecha de Emisión:</div>
                                <div class="flex-1 ltr:text-right rtl:text-left">
                                    <input v-model="formDocument.date_issue" class="form-input form-input-sm" type="date" />
                                    <InputError :message="formDocument.errors.date_issue" class="mt-2" />
                                </div>
                            </div>
                            <div class="flex justify-between mb-1">
                                <div style="font-size: 14px;" class="flex-1 uppercase">Fecha de vencimiento:</div>
                                <div class="flex-1 ltr:text-right rtl:text-left">
                                    <input v-model="formDocument.date_end" class="form-input form-input-sm" type="date" />
                                    <InputError :message="formDocument.errors.date_end" class="mt-2" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="max-w-full py-2">
                        <table class="w-full ltr:text-left rtl:text-right text-gray-600">
                            <thead class="">
                                <tr class="bg-gray-100 dark:bg-gray-900 dark:bg-opacity-20">
                                    <th style="width: 60px;" class="text-right py-1">
                                        <div class="flex items-center justify-center gap-2">
                                            <button v-can="'sale_registar_producto_alvender'" @click="newItems" type="button" title="Agregar Nuevo" class="btn btn-sm btn-outline-success">
                                                <font-awesome-icon :icon="faPlus" />
                                            </button>
                                            <SearchProducts
                                                @eventdata="getDataTable"
                                                :iconSearch="faMagnifyingGlass"
                                             />
                                        </div>
                                    </th>
                                    <th class="text-left text-xs uppercase px-2 py-1 dark:text-white-dark">Item</th>
                                    <th class="text-center text-xs uppercase px-2 py-1 dark:text-white-dark">Producto</th>
                                    <th class="text-center text-xs uppercase px-2 py-1 dark:text-white-dark">Tipo de Unidad</th>
                                    <th class="text-center text-xs uppercase px-2 py-1 dark:text-white-dark">Cantidad</th>
                                    <th class="text-center text-xs uppercase px-2 py-1 dark:text-white-dark">Precio unitario ({{ currencySymbol }})</th>
                                    <th class="text-center text-xs uppercase px-2 py-1 dark:text-white-dark">Descuento</th>
                                    <th class="text-center text-xs uppercase px-2 py-1 dark:text-white-dark">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-if="formDocument.items && formDocument.items.length > 0">
                                    <template v-for="(row, key) in formDocument.items">
                                        <tr>
                                            <td class="text-right" >
                                                <button @click="removeItem(key)" type="button" class="btn btn-sm btn-outline-danger">
                                                    <font-awesome-icon :icon="faXmark"  />
                                                </button>
                                            </td>
                                            <td class="">
                                                <!-- <input v-model="row.description"
                                                :disabled="row.id ? true : false"
                                                :class="row.id ? 'bg-gray-100' : ''"
                                                :ref="'item-description-' + key"
                                                :style="row.id ? 'cursor: not-allowed': ''"
                                                class="form-input form-input-sm" type="text" /> -->

                                                <textarea v-model="row.description"
                                                    :ref="'item-description-' + key"
                                                    class="form-textarea form-input-sm">
                                                </textarea>
                                            </td>
                                            <td style="width: 80px;" class="text-center">
                                                <input v-model="row.is_product"
                                                @change="onIsProductChange(row)"
                                                :disabled="row.id ? true : false"
                                                :class="row.id ? 'bg-gray-100' : ''"
                                                :style="row.id ? 'cursor: not-allowed': ''"
                                                type="checkbox">
                                            </td>
                                            <td style="width: 110px;">
                                                <select v-model="row.unit_type"
                                                @change="onUnitTypeChange(row)"
                                                :disabled="row.id ? true : false"
                                                :class="row.id ? 'bg-gray-100' : ''"
                                                :style="row.id ? 'cursor: not-allowed': ''"
                                                class="form-select form-select-sm text-white-dark">
                                                    <template v-for="(unitType) in unitTypes">
                                                        <option :value="unitType.id" >{{ unitType.description }}</option>
                                                    </template>
                                                </select>
                                            </td>
                                            <td style="width: 70px;" class="text-center">
                                                <input v-model="row.quantity"
                                                @input="calculateTotals(key)"

                                                class="form-input form-input-sm" type="text" />
                                            </td>
                                            <td style="width: 120px;" class="text-right">
                                                <input v-model="row.unit_price"
                                                @input="calculateTotals(key)"
                                                :disabled="row.id ? true : false"
                                                :style="row.id ? 'cursor: not-allowed': ''"
                                                :class="row.id ? 'bg-gray-100' : ''"
                                                class="form-input form-input-sm text-right" type="text" />
                                            </td>
                                            <td style="width: 90px;" class="text-right">
                                                <input v-model="row.discount" @input="calculateTotals(key)"
                                                :disabled="row.id ? true : false"
                                                :class="row.id ? 'bg-gray-100' : ''"
                                                :style="row.id ? 'cursor: not-allowed': ''"
                                                class="form-input form-input-sm text-right" type="text" />
                                            </td>
                                            <td style="width: 110px;" class="text-right ">
                                                <input v-model="row.total"
                                                style="cursor: not-allowed"
                                                class="form-input form-input-sm text-right" disabled type="text" />
                                                <InputError :message="formDocument.errors[`items.${key}.total`]" class="mt-2" />
                                            </td>
                                        </tr>
                                    </template>
                                </template>
                                <template v-else>
                                    <tr>
                                        <td colspan="8">
                                            <div class="flex items-center mt-1 p-2 text-sm text-blue-800 border border-blue-300 rounded-lg bg-blue-50 dark:bg-gray-800 dark:text-blue-400 dark:border-blue-800" role="alert">
                                                <svg class="flex-shrink-0 inline w-4 h-4 mr-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
                                                </svg>
                                                <span class="sr-only">Info</span>
                                                <div class="flex">
                                                <div v-can="'sale_registar_producto_alvender'">
                                                    Click en <span class="p-1 bg-blue-700 text-white"><font-awesome-icon @click="newItems" :icon="faPlus" /></span> para agregar o
                                                </div>
                                                    Click en <span class="p-1 bg-gray-700 text-white"><font-awesome-icon :icon="faMagnifyingGlass" /></span> para buscar producto o servicio
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot class="dark:text-gray-300">
                                <tr>
                                    <td colspan="3"></td>
                                    <td colspan="4" class="text-right uppercase pt-4"><b>OP. GRAVADAS: {{ currencySymbol }}</b></td>
                                    <td class="text-right pr-8">{{ formDocument.total_taxed }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3"></td>
                                    <td colspan="4" class="text-right uppercase"><b>descuento: {{ currencySymbol }}</b></td>
                                    <td class="text-right pr-8">{{ formDocument.total_discount  }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3"></td>
                                    <td colspan="4" class="text-right uppercase"><b>IGV: {{ currencySymbol }}</b></td>
                                    <td class="text-right pr-8">{{ formDocument.total_igv }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3"></td>
                                    <td colspan="4" class="text-right uppercase pb-4"><b>TOTAL A PAGAR: {{ currencySymbol }}</b></td>
                                    <td class="text-right font-bold pr-8">
                                        {{ formDocument.total }}
                                        <InputError :message="formDocument.errors.total" class="mt-2" />
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div v-if="requiresDetraction" class="my-3 rounded-lg border border-warning/40 bg-warning/5 p-4">
                        <p class="text-sm font-semibold text-warning">Factura sujeta a detracción</p>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                            El total supera S/ {{ detractionThreshold }}. Se detraerá el {{ detractionPercent }} %:
                            <b>S/ {{ fmt(detractionAmount) }}</b>. ¿Quién hará la detracción?
                        </p>
                        <!-- Cálculo usado: en dólares se muestra el TC y la conversión a soles -->
                        <div class="mt-2 space-y-1 rounded-md border border-warning/20 bg-white/70 p-3 text-xs text-gray-700 dark:bg-gray-900/40 dark:text-gray-300">
                            <template v-if="isUsdInvoice">
                                <p>
                                    Tipo de cambio aplicado: <b>S/ {{ fmt(exchangeRateNumber) }} por US$ 1</b><template v-if="currentCurrency.rate_date"> · SUNAT: {{ currentCurrency.rate_date }}</template><template v-if="currentCurrency.is_stale"> · último tipo de cambio publicado</template>
                                </p>
                                <p>Total de la factura en soles: US$ {{ fmt(formDocument.total) }} × {{ fmt(exchangeRateNumber) }} = <b>S/ {{ fmt(totalEnSoles) }}</b></p>
                                <p>
                                    Detracción ({{ detractionPercent }} %): S/ {{ fmt(totalEnSoles) }} × {{ detractionPercent }} % = S/ {{ fmt(detractionRawAmount) }}<template v-if="detractionRoundedUp"> → redondeada al sol superior</template> = <b>S/ {{ fmt(detractionAmount) }}</b>
                                </p>
                                <p>Se deposita en soles: <b>S/ {{ fmt(detractionAmount) }}</b> (equivale a US$ {{ fmt(detractionAmountInCurrency) }})</p>
                                <p>Monto neto a pagar al cliente: US$ {{ fmt(formDocument.total) }} − US$ {{ fmt(detractionAmountInCurrency) }} = <b>US$ {{ fmt(netPaymentInCurrency) }}</b></p>
                            </template>
                            <template v-else>
                                <p>
                                    Detracción ({{ detractionPercent }} %): S/ {{ fmt(formDocument.total) }} × {{ detractionPercent }} % = S/ {{ fmt(detractionRawAmount) }}<template v-if="detractionRoundedUp"> → redondeada al sol superior</template> = <b>S/ {{ fmt(detractionAmount) }}</b>
                                </p>
                                <p>Monto neto a pagar: S/ {{ fmt(formDocument.total) }} − S/ {{ fmt(detractionAmount) }} = <b>S/ {{ fmt(netPaymentInCurrency) }}</b></p>
                            </template>
                        </div>
                        <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                            <label class="flex flex-1 cursor-pointer items-start gap-2 rounded-lg border p-2.5 text-sm"
                                :class="formDocument.detraccion_auto === false ? 'border-primary bg-primary/5' : 'border-gray-200 dark:border-gray-700'">
                                <input v-model="formDocument.detraccion_auto" type="radio" :value="false" class="form-radio mt-0.5" />
                                <span>
                                    <b>El cliente deposita</b><br />
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Paga la detracción directo a la cuenta del Banco de la Nación.</span>
                                </span>
                            </label>
                            <label class="flex flex-1 cursor-pointer items-start gap-2 rounded-lg border p-2.5 text-sm"
                                :class="formDocument.detraccion_auto === true ? 'border-primary bg-primary/5' : 'border-gray-200 dark:border-gray-700'">
                                <input v-model="formDocument.detraccion_auto" type="radio" :value="true" class="form-radio mt-0.5" />
                                <span>
                                    <b>Haremos auto-detracción</b><br />
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Cobramos el total y luego lo transferimos a Detracción desde Movimientos.</span>
                                </span>
                            </label>
                        </div>
                    </div>
                    <div class="max-w-full py-2">
                        <div class="grid sm:grid-cols-2 items-center gap-6">
                            <p style="font-size: 14px;" class="italic font-bold uppercase mb-4">Medio de Pago <button @click="addPayment()" type="button" class="inline-block px-0 py-2 bg-transparent text-blue-600 font-medium text-xs leading-tight uppercase rounded transition duration-150 ease-in-out">Agregar (+)</button></p>
                            <div class="flex sm:flex-row flex-col items-center">
                                <label  class="mb-0 sm:w-3/5 sm:ltr:mr-2 rtl:ml-2 text-right uppercase">Forma de pago</label>
                                <select @change="openModalQuotas" v-model="formDocument.forma_pago" class="form-select form-select-sm flex-1">
                                    <option value="Contado">Al contado</option>
                                    <option value="Credito">Al crédito</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="multiCurrency.enabled" class="grid sm:grid-cols-2 items-center gap-6 mt-3">
                            <div></div>
                            <div class="flex sm:flex-row flex-col items-center">
                                <label class="mb-0 sm:w-3/5 sm:ltr:mr-2 rtl:ml-2 text-right uppercase">Tipo de moneda</label>
                                <select v-model="selectedCurrency" @change="onCurrencyChange" class="form-select form-select-sm flex-1">
                                    <option v-for="currency in multiCurrency.currencies" :key="currency.code" :value="currency.code">
                                        {{ currency.label }} ({{ currency.symbol }})
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div v-if="multiCurrency.enabled && !isBaseCurrency" class="grid sm:grid-cols-2 mt-2">
                            <div></div>
                            <div class="rounded-lg border border-primary/30 bg-primary/5 px-3 py-2 text-xs text-gray-700 dark:text-gray-200 sm:ml-2">
                                <p>Tipo de cambio del momento: <b>1 {{ selectedCurrency }} = S/ {{ fmt(activeExchangeRate) }}</b><template v-if="currentCurrency.rate_date"> · SUNAT: {{ currentCurrency.rate_date }}</template></p>
                                <p v-if="currentCurrency.is_stale" class="text-warning">No hay tipo de cambio publicado para hoy: se usa el último disponible.</p>
                                <p class="mt-1 text-gray-600 dark:text-gray-300">Total a pagar: {{ currencySymbol }} {{ fmt(formDocument.total) }} = <b>S/ {{ fmt(totalEnSoles) }}</b></p>
                            </div>
                        </div>
                        <table class="w-full ltr:text-left rtl:text-right text-gray-600">
                            <tbody>
                                <tr v-for="(row, index) in formDocument.payments" v-bind:key="index">
                                    <td style="width: 70px;" class="text-right">
                                        <button @click="removePayment(index)" type="button" class="btn btn-sm btn-outline-danger">
                                            <font-awesome-icon :icon="faXmark" />
                                        </button>
                                    </td>
                                    <td >
                                        <select v-model="row.type" class="form-select text-white-dark py-1.5 text-xs">
                                            <option :value="null" disabled>Seleccione medio de pago</option>
                                            <template v-for="(payment) in availablePayments">
                                                <option :value="payment.id">{{ payment.description }}</option>
                                            </template>
                                        </select>
                                        <InputError :message="formDocument.errors[`payments.${index}.id`]" class="mt-2" />
                                    </td>
                                    <td>
                                        <input v-model="row.reference" type="text" id="first_name" class="form-input form-input-sm text-right" placeholder="Referencia">
                                        <InputError :message="formDocument.errors[`payments.${index}.reference`]" class="mt-2" />
                                    </td>
                                    <td style="width: 110px;">
                                        <input v-model="row.amount" type="text" id="first_name" class="form-input form-input-sm text-right" autofocus placeholder="Monto" required>
                                        <InputError :message="formDocument.errors[`payments.${index}.amount`]" class="mt-2" />
                                    </td>

                                </tr>
                            </tbody>
                        </table>
                        <p v-if="multiCurrency.enabled && !isBaseCurrency && availablePayments.length && !availablePayments.some((payment) => payment.currency_type_id && String(payment.currency_type_id).toUpperCase() === String(selectedCurrency).toUpperCase())"
                            class="mt-1 text-xs text-blue-600 dark:text-blue-400">
                            Tesorería no tiene cuentas en {{ selectedCurrency }}: el cobro se registrará en soles con el tipo de cambio del comprobante.
                        </p>
                    </div>
                    <div class="grid grid-cols-4 gap-4">
                        <div class="col-span-4 sm:col-span-3">
                            <label for="additional_description">Descripcion adicional (Opcional)</label>
                            <textarea v-model="formDocument.additional_description" ref="additional_description" class="form-textarea sm:w-10/12"></textarea>
                        </div>
                        <div class="col-span-4 sm:col-span-1 space-y-2">
                            <PrimaryButton @click="saveDocument" :class="{ 'opacity-25': formDocument.processing }" :disabled="formDocument.processing" class="w-full">
                                <svg v-show="formDocument.processing" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                                    <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                                </svg>
                                Generar
                            </PrimaryButton>
                            <Link :href="route('saledocuments_list')" class="btn btn-danger uppercase text-xs w-full">
                                Cancelar
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <ModalLarge :show="displayModalQuotas" :onClose="closeModalQuotas" :icon="'/img/pago.png'">
            <template #title>Programar pagos</template>
            <template #message>Gestión interna de Cuentas por Cobrar.</template>
            <template #content>
                <div class="space-y-5">
                    <div class="grid sm:grid-cols-2 gap-6">
                        <div>
                            <InputLabel for="small-range">Número de Cuota</InputLabel>
                            <select v-model="formDocument.quotas.number" id="small-range" class="form-select text-white-dark w-full">
                                <option v-for="n in 36" :key="n" :value="n">
                                    {{ n }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <InputLabel>Número de días / Cada fin de mes <input v-model="formDocument.quotas.end_month" type="checkbox" class="form-checkbox" /></InputLabel>
                            <select
                                v-model="formDocument.quotas.days"
                                :disabled="formDocument.quotas.end_month"
                                id="small-range"
                                class="form-select text-white-dark w-full"
                                :class="formDocument.quotas.end_month ? 'bg-gray-200': ''"
                            >
                                <option v-for="n in 31" :key="n" :value="n">
                                    {{ n }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div v-for="(quota, index) in formDocument.quotas.amounts" :key="quota.id" class="grid sm:grid-cols-2 gap-6">
                        <div>
                            <InputLabel>Monto de la Cuota {{ index + 1 }}:</InputLabel>
                            <TextInput v-model="formDocument.quotas.amounts[index].amount" type="number" />
                        </div>
                        <div>
                            <InputLabel>Fecha de Vencimiento Cuota {{ index + 1 }}:</InputLabel>
                            <TextInput v-model="formDocument.quotas.amounts[index].dueDate" type="date" />
                        </div>
                    </div>
                </div>
            </template>
            <template #buttons>
                <SuccessButton @click="cuotasCalculadas">Hecho</SuccessButton>
            </template>
        </ModalLarge>
    </AppLayout>
</template>
