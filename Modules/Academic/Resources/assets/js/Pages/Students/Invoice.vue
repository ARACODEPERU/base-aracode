<script setup>
    import AppLayout from "@/Layouts/Vristo/AppLayout.vue";
    import { ref, computed, onMounted, watch } from 'vue';
    import InputError from "@/Components/InputError.vue";
    import IconX from '@/Components/vristo/icon/icon-x.vue';
    import IconSave from '@/Components/vristo/icon/icon-save.vue';
    import { useForm, Link, router } from "@inertiajs/vue3";
    import Swal2 from 'sweetalert2';
    import { faMagnifyingGlass } from "@fortawesome/free-solid-svg-icons";
    import SearchClients from './Partials/SearchClients.vue';
    import ModalLarge from '@/Components/ModalLarge.vue';
    import TextInput from '@/Components/TextInput.vue';
    import InputLabel from '@/Components/InputLabel.vue';
    import { useAppStore } from '@/stores/index';
    import { calcularMontosPorCuota } from 'Modules/Sales/Resources/assets/js/utilities/paymentCalculations';
    import SuccessButton from '@/Components/SuccessButton.vue';

    const store = useAppStore();

    const props = defineProps({
        student: {
            type: Object,
            default: () => ({}),
        },
        payments: {
            type: Object,
            default: () => ({}),
        },
        saleDocumentTypes: {
            type: Object,
            default: () => ({}),
        },
        services: {
            type: Object,
            default: () => ({}),
        },
        courses: {
            type: Object,
            default: () => ({}),
        },
        taxes: {
            type: Object,
            default: () => ({}),
        },
        registrationCourses: {
            type: Object,
            default: () => ({}),
        },
        subscriptions: {
            type: Object,
            default: () => ({}),
        },
        standardIdentityDocument: {
            type: Object,
            default: () => ({}),
        },
        departments: {
            type: Object,
            default: () => ({}),
        },
        subscriptionsReactivated: {
            type: Object,
            default: () => ({}),
        },
        multiCurrency: {
            type: Object,
            default: () => ({ enabled: false, currencies: [] }),
        },
    });


    const series = ref([]);

    const form = useForm({
        client_id: props.student.person.id,
        client_name: props.student.person.number+"-"+props.student.person.full_name,
        client_rzn_social: props.student.person.full_name,
        client_ubigeo: props.student.person.ubigeo,
        client_dti: props.student.person.document_type_id,
        client_number: props.student.person.number,
        client_ubigeo_description: props.student.person.ubigeo_description,
        client_direction: props.student.person.address,
        client_phone: props.student.person.telephone,
        client_email: props.student.person.email,
        sale_documenttype_id: 2,
        student_id: props.student.id,
        serie: null,
        number: null,
        payments: [
            {
                type: 1,
                reference: null,
                amount: 0
            }
        ],
        additional_Information: null,
        date_end: null,
        date_issue: null,
        items:[],
        total_discount: 0,
        total_igv: 0,
        percentage_igv: 0,
        total: 0,
        total_taxed: 0,
        additional_description: null,
        forma_pago: 'Contado',
        currency: 'PEN',
        quotas: {
            number: 1,
            days: 15,
            amounts: [],
            end_month: false,
            amount: null
        }
    });

    // ===== Moneda del comprobante (PTM0004) =====
    // Los precios de cursos, servicios y suscripciones viven en soles: al
    // elegir dólares se convierten con el TC vigente y el comprobante se
    // guarda en la moneda elegida (el servidor resuelve el TC al guardar).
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
        return forCurrency.length ? forCurrency : list;
    });

    // Convierte un precio entre monedas (rate null = moneda base PEN).
    const convertPrice = (value, rateFrom, rateTo) => {
        let v = parseFloat(value) || 0;
        const inSoles = rateFrom ? v * rateFrom : v;
        const converted = rateTo ? inSoles / rateTo : inSoles;
        return rateFrom || rateTo ? parseFloat(converted.toFixed(2)) : converted;
    };

    // Convierte un monto en soles a la moneda del comprobante.
    const convertFromBase = (value) => {
        const rate = activeExchangeRate.value;
        if (!rate || isBaseCurrency.value) {
            return parseFloat(value) || 0;
        }
        return convertPrice(value, null, rate);
    };

    const onCurrencyChange = () => {
        const next = selectedCurrency.value;
        const prev = previousCurrency.value;
        if (next === prev) {
            return;
        }

        const nextCurrency = currentCurrency.value;
        if (!nextCurrency.base && !nextCurrency.exchange_rate) {
            window.alertaSistema('Tipo de cambio no disponible', 'No hay tipo de cambio vigente para dólares. Usa el botón «Cambio de moneda» del header para consultarlo a SUNAT.', 'warning');
            selectedCurrency.value = prev;
            return;
        }

        const rateFrom = prev === baseCurrency.code
            ? null
            : ((props.multiCurrency?.currencies || []).find((c) => c.code === prev)?.exchange_rate || null);
        const rateTo = nextCurrency.base ? null : nextCurrency.exchange_rate;

        form.items.forEach((item) => {
            item.amount = convertPrice(item.amount, rateFrom, rateTo);
            item.discount = convertPrice(item.discount, rateFrom, rateTo);
        });

        previousCurrency.value = next;
        form.currency = next;
        recalculateAllTotals();

        // Si el medio elegido no pertenece a la nueva moneda, se limpia.
        const validIds = new Set(availablePayments.value.map((payment) => payment.id));
        form.payments.forEach((pago) => {
            if (pago.type && !validIds.has(pago.type)) {
                pago.type = null;
            }
        });
        form.payments[0].amount = form.total;
    };

    const getSeriesByDocumentType = () => {
        let did = form.sale_documenttype_id;
        axios.get(route('sale_document_series',did)).then((res) => {
            if (res.data.status) {
                series.value = res.data.series;
                form.serie = series.value[0].id;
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

    const addItem = (data,ttp) => {
        // 1 = servicio 2 = course

        let price = 0;
        let is_product = false;
        let description = data.description;
        let xItemId = data.id
        let unitType = null;
        if(ttp == 1){
            document.getElementById('service_checkbox-' + data.id).disabled = true;
            price = JSON.parse(data.sale_prices).high;
            is_product = data.is_product;
            unitType = data.type_unit_measure_id;
        }else if (ttp == 2){
            document.getElementById('course_checkbox-' + data.id).disabled = true;
            price = data.price;
            unitType = 'ZZ';
        }else if(ttp == 3){
            document.getElementById('regCou_checkbox-' + data.id).disabled = true;
            if(data.amount_paid){
                price = data.amount_paid - data.advancement;
            }else{
                price = data.course.price;
            }

            description = data.course.description;
            xItemId = data.course.id
            unitType = 'ZZ';
        }else if(ttp == 4){
            document.getElementById('subs_checkbox-' + data.id).disabled = true;
            if(data.amount_paid){
                price = data.amount_paid - data.advancement;
            }else{
                price = data.amount;
            }
            description = data.subscription.description;
            xItemId = data.subscription.id
            unitType = 'ZZ';
        }else if(ttp == 5){
            document.getElementById('subsRe_checkbox-' + data.id).disabled = true;
            price = data.amount;
            description = data.subscription.description;
            xItemId = data.subscription.id
            unitType = 'ZZ';
        }

        // El catálogo está en soles: se convierte a la moneda del comprobante.
        price = convertFromBase(price);

        const ddata = {
            id: xItemId,
            mode: ttp,
            title: description,
            description: description,
            rate: 0,
            quantity: 1,
            amount: price,
            discount: 0,
            m_igv: 0,
            total: 0,
            v_sale: 0,
            afe_igv: 10,
            icbper: false,
            is_product: is_product,
            originId: data.id,
            unit_type: unitType
        };

        calculateTotals(ddata)
    };

    const removeItem = (data, index) => {
        removeCalculateTotals(index);
        if(data.mode == 1){
            let cbx = document.getElementById('service_checkbox-' + data.originId);
            cbx.disabled = false;
            cbx.checked = false;
        }else if(data.mode == 2){
            let cbx = document.getElementById('course_checkbox-' + data.originId);
            cbx.disabled = false
            cbx.checked = false;
        }else if(data.mode == 3){
            let cbx = document.getElementById('regCou_checkbox-' + data.originId);
            cbx.disabled = false
            cbx.checked = false;
        }else if(data.mode == 4){
            let cbx = document.getElementById('subs_checkbox-' + data.originId);
            cbx.disabled = false
            cbx.checked = false;
        }else if(data.mode == 5){
            let cbx = document.getElementById('subsRe_checkbox-' + data.originId);
            cbx.disabled = false
            cbx.checked = false;
        }
        // Los items manuales (mode == 'manual') no tienen checkbox que re-habilitar

        form.items.splice(index,1);
    };

    // Tipos de unidad SUNAT para items manuales
    const unitTypes = [
        { code: 'NIU', name: 'Unidades' },
        { code: 'ZZ', name: 'Servicio' },
        { code: 'BX', name: 'Caja' },
        { code: 'KGM', name: 'Kilos' },
        { code: 'LTR', name: 'Litros' },
        { code: 'MTR', name: 'Metros' },
        { code: 'HUR', name: 'Hora' },
        { code: 'GLL', name: 'Galones' },
        { code: 'GRM', name: 'Gramos' },
        { code: 'FOT', name: 'Pies' },
        { code: 'INH', name: 'Pulgadas' },
        { code: 'YRD', name: 'Yardas' },
    ];

    // Agregar item manual
    const newItems = () => {
        let item = {
            id: null,
            mode: 'manual',  // Identificador para items manuales
            title: '',
            description: '',
            rate: 0,
            quantity: 1,
            amount: 0,
            discount: 0,
            m_igv: 0,
            total: 0,
            v_sale: 0,
            afe_igv: 10,
            icbper: false,
            is_product: false,
            originId: null,
            unit_type: 'ZZ'
        };
        form.items.push(item);
    };

    // Recalcular todos los totales
    const recalculateAllTotals = () => {
        let total = 0;
        let totalDiscount = 0;
        let totalTaxed = 0;
        let totalIgv = 0;

        form.items.forEach((item, index) => {
            let c = parseFloat(item.quantity) || 0;
            let p = parseFloat(item.amount) || 0;
            let d = parseFloat(item.discount) || 0;

            let vu = p / taxes.value.nfactorIGV;
            let fa = p > 0 ? ((d * 100) / p) / 100 : 0;
            let md = fa * vu * c;
            let bi = (vu * c) - md;
            let mi = bi * taxes.value.rfactorIGV;
            let st = ((vu * c) - md) + mi;
            let vs = (vu * c) - md;

            // Verificar NaN
            if (isNaN(st)) st = 0;
            if (isNaN(mi)) mi = 0;
            if (isNaN(vs)) vs = 0;
            if (isNaN(md)) md = 0;

            form.items[index].m_igv = mi.toFixed(2);
            form.items[index].total = st.toFixed(2);
            form.items[index].v_sale = vs.toFixed(2);

            total += parseFloat(st);
            totalDiscount += parseFloat(md);
            totalTaxed += parseFloat(vs);
            totalIgv += parseFloat(mi);
        });

        form.total = total.toFixed(2);
        form.total_discount = totalDiscount.toFixed(2);
        form.total_taxed = totalTaxed.toFixed(2);
        form.total_igv = totalIgv.toFixed(2);
        form.payments[0].amount = total.toFixed(2);
    };
    const xasset = assetUrl;

    const getUrlImage = (path) => {
        return xasset+'storage/'+path;
    }

    const addPayment = () => {
        let ar = {
            type: 1,
            reference: null,
            amount: 0
        };
        form.payments.push(ar);
    };

    const removePayment = (index) => {
        if(index>0){
            form.payments.splice(index,1);
        }
    };


    const normalizeString = (str) => {
      return str
        .normalize('NFD') // Descompone caracteres acentuados en sus componentes base
        .replace(/[\u0300-\u036f]/g, '') // Elimina los diacríticos
        .toLowerCase(); // Convierte a minúsculas
    }

    const coursesQuery = ref([]);
    const coursesInput = ref(null);
    const servicesQuery = ref([]);
    const servicesInput = ref(null);

    const searchCourses = () => {
        if (coursesInput.value) {
            const normalizedQuery = normalizeString(coursesInput.value);
            coursesQuery.value = props.courses.filter(item =>
            normalizeString(item.description).includes(normalizedQuery)
            );
        } else {
            coursesQuery.value = props.courses;
        }
    }

    const searchServices = () => {
      if (servicesInput.value) {
        const normalizedQuery = normalizeString(servicesInput.value);
        servicesQuery.value = props.services.filter(item =>
          normalizeString(item.description).includes(normalizedQuery)
        );
      } else {
        servicesQuery.value = props.courses;
      }
    }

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

    onMounted(() => {
        getSeriesByDocumentType();
        getCurrentDate();
        startTaxes();
        coursesQuery.value = props.courses;
        servicesQuery.value = props.services;
    });

    const getCurrentDate = () => {
        const currentDate = new Date();
        const year = currentDate.getFullYear();
        const month = String(currentDate.getMonth() + 1).padStart(2, '0'); // Los meses son base 0, por eso se suma 1
        const day = String(currentDate.getDate()).padStart(2, '0');

        // Formato de fecha: YYYY-MM-DD
        form.date_issue = `${year}-${month}-${day}`;
        form.date_end = `${year}-${month}-${day}`;

    };

    const calculateTotals = (data) => {

        let c = parseFloat(data.quantity) ?? 0;
        let p = parseFloat(data.amount) ?? 0;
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

        let tt = parseFloat(form.total) + st;
        let td = parseFloat(form.total_discount) + md;
        let tx = parseFloat(form.total_taxed) + vs;
        let ti = parseFloat(form.total_igv) + mi;
        // Calcular la suma de los totales de todos los items

        form.total = tt.toFixed(2);
        form.total_discount = td.toFixed(2);
        form.total_taxed = tx.toFixed(2);
        form.total_igv = ti.toFixed(2);
        form.items.push(data);
        form.payments[0].amount = form.total;
    }

    const calculateTotalsInputs = (key) => {

        let c = parseFloat(form.items[key].quantity) ?? 0;
        let p = parseFloat(form.items[key].amount) ?? 0;
        let d = parseFloat(form.items[key].discount) ?? 0;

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

        form.items[key].m_igv = mi.toFixed(2);
        form.items[key].total = st.toFixed(2);
        form.items[key].v_sale = vs.toFixed(2);

        // Calcular la suma de los totales de todos los items
        form.total = form.items.reduce((acc, item) => acc + parseFloat(item.total), 0).toFixed(2);
        form.total_discount = form.items.reduce((acc, item) => acc + (parseFloat(item.discount)*c), 0).toFixed(2);
        form.total_taxed = form.items.reduce((acc, item) => acc + parseFloat(item.v_sale), 0).toFixed(2);
        form.total_igv = form.items.reduce((acc, item) => acc + parseFloat(item.m_igv), 0).toFixed(2);
        form.payments[0].amount = form.total;
    }

    const removeCalculateTotals = (key) => {

        form.total = (parseFloat(form.total) - parseFloat(form.items[key].total)).toFixed(2);
        form.total_discount = (parseFloat(form.total_discount) - parseFloat(form.items[key].discount)).toFixed(2);
        form.total_taxed = (parseFloat(form.total_taxed) - parseFloat(form.items[key].v_sale)).toFixed(2);
        form.total_igv = (parseFloat(form.total_igv) - parseFloat(form.items[key].m_igv)).toFixed(2);
        form.payments[0].amount = form.total;

    }

    const saveDocument = () => {

        form.processing = true

        if(form.serie){
            if(form.client_dti != 6 && form.sale_documenttype_id == 1){
                Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                    title: 'Información Importante',
                    text: "El cliente debe tener ruc para emitir una factura",
                    icon: 'error',
                }));
                form.processing = false
                return;

            }

            axios.post(route('aca_student_invoice_store'), form ).then((res) => {
                form.sale_documenttype_id = 2,
                form.type_operation = props.type_operation,
                form.serie = null
                form.items = [];
                form.total_discount = 0;
                form.total_igv = 0;
                form.total = 0;
                form.total_taxed = 0;
                form.payments = [{
                    type:1,
                    reference: null,
                    amount:0
                }];
                form.currency = 'PEN';
                selectedCurrency.value = 'PEN';
                previousCurrency.value = 'PEN';
                getSeriesByDocumentType();
                form.processing =  false;
                form.forma_pago = 'Contado;'
                Swal2.fire({
                    title: 'Comprobante creado con éxito',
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
                    router.visit(route('aca_student_invoice',props.student.id), {
                        method: 'get',
                        replace: true,
                        preserveState: false,
                        preserveScroll: false
                    });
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
            form.processing = false
            return;
        }
    }

    const setFormError = (error) => {
        let validationErrors = error.response.data.errors;

        if(error.status == 422 && validationErrors){
            if (validationErrors.corelative) {
                const corelativeErrors = validationErrors.corelative;
                for (let i = 0; i < corelativeErrors.length; i++) {
                    form.setError('corelative', corelativeErrors[i]);
                }
            }
            if (validationErrors.serie) {
                const serieErrors = validationErrors.serie;
                for (let i = 0; i < serieErrors.length; i++) {
                    form.setError('serie', serieErrors[i]);
                }
            }
            if (validationErrors.client_number) {
                const client_numberErrors = validationErrors.client_number;
                for (let i = 0; i < client_numberErrors.length; i++) {
                    form.setError('client_number', client_numberErrors[i]);
                }
            }
            if (validationErrors.total) {
                const totalErrors = validationErrors.total;
                for (let i = 0; i < totalErrors.length; i++) {
                    form.setError('total', totalErrors[i]);
                }
            }

            if (validationErrors.client_rzn_social) {
                const client_rzn_socialErrors = validationErrors.client_rzn_social;
                for (let i = 0; i < client_rzn_socialErrors.length; i++) {
                    form.setError('client_rzn_social', client_rzn_socialErrors[i]);
                }
            }

            if (validationErrors.items) {
                const itemsErrors = validationErrors.items;

                for (let i = 0; i < itemsErrors.length; i++) {
                    form.setError('items.'+index+'.quantity', itemsErrors[i]);
                }
            }
            if (validationErrors.payments) {
                const paymentsErrors = validationErrors.payments;

                for (let i = 0; i < paymentsErrors.length; i++) {
                    form.setError('payments.'+index+'.amount', paymentsErrors[i]);
                }
            }
            if (validationErrors.date_issue) {
                const dateissueErrors = validationErrors.date_issue;

                for (let i = 0; i < dateissueErrors.length; i++) {
                    form.setError('date_issue', dateissueErrors[i]);
                }
            }
            if (validationErrors.date_end) {
                const dateEndErrors = validationErrors.date_end;

                for (let i = 0; i < dateEndErrors.length; i++) {
                    form.setError('date_end', dateEndErrors[i]);
                }
            }

            showAlertMessage('Faltan ingresar datos importantes','error');
        }else if(error.status == 500){
            showAlertMessage(error.message,'error');
        }
        form.processing =  false;
    }

    const showAlertMessage = async (msg, xicon = 'success') => {

        const toast = Swal2.mixin({
            toast: true,
            position: 'top',
            showConfirmButton: false,
            timer: 5000,
        });
        toast.fire({
            icon: xicon,
            title: msg,
            padding: '10px 20px',
        });
    }

    const downloadDocument = (id,type,file) => {
        let url = route('saledocuments_download',[id, type,file])
        window.open(url, "_blank");
    }

    const isEdit = ref(false);

    const displayModalClientSearch = ref(false);
    const saleDocumentTypesId = ref({});

    const openModalClientSearch = () => {
        displayModalClientSearch.value = true;
        saleDocumentTypesId.value = form.sale_documenttype_id
    }
    const closeModalClientSearch = () => {
        saleDocumentTypesId.value =  null;
        displayModalClientSearch.value = false;
    }

    const getDataClient = async (data) => {
        if(form.sale_documenttype_id == 2){
            //form.client_id = data.id;
            form.client_name = data.number+"-"+data.full_name;
            form.client_rzn_social = data.full_name;
            form.client_ubigeo_description = data.city;
            form.client_ubigeo = data.ubigeo;
            form.client_direction = data.address;
            form.client_dti = data.document_type_id;
            form.client_number = data.number;
            form.client_phone = data.telephone;
            form.client_email = data.email;
        }else{
            if(data.document_type_id == '6'){
                //form.client_id = data.id;
                form.client_name = data.number+"-"+data.full_name;
                form.client_ubigeo_description = data.city;
                form.client_ubigeo = data.ubigeo;
                form.client_direction = data.address;
                form.client_dti = data.document_type_id;
                form.client_number = data.number;
                form.client_phone = data.telephone;
                form.client_email = data.email;
                form.client_rzn_social = data.full_name;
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

    const sendSunatDocumentCreated = (document) => {
        Swal2.fire({
            title: document.invoice_serie+'-'+document.number,
            text: 'Enviar documento',
            showCancelButton: true,
            confirmButtonText: 'Enviar',
            showLoaderOnConfirm: true,
            clickOutside: false,
            padding: '2em',
            customClass: 'sweet-alerts',
            preConfirm: () => {
                return axios.get(route('saledocuments_send', [document.id,document.invoice_type_doc])).then((res) => {
                    if (!res.data.success) {
                        var cadena = `Error código: ${res.data.code}<br>Descripción:${res.data.message}`;
                        let notes = res.data.notes;
                        if (notes) {
                            cadena += `<br>Nota: ${notes}`;
                        }
                        Swal2.showValidationMessage(cadena)
                        router.visit(route('aca_student_invoice_list',props.student.id), { replace: true });
                    }
                    return res
                });
            },
            allowOutsideClick: () => !Swal2.isLoading()
        }).then((result) => {
            if (result.isConfirmed) {
                var cadena = "";
                let array = JSON.parse(result.value.data.notes);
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

    const displayModalQuotas = ref();

    const openModalQuotas = () => {
        if(form.forma_pago == 'Credito' && form.total > 0){
            displayModalQuotas.value = true;
            form.quotas.amount = form.total;
        } else {
            displayModalQuotas.value = false;
        }
    }

    const closeModalQuotas = () => {
        displayModalQuotas.value = false;
    }
    // Watcher para recalcular las cuotas cuando cambian las dependencias
    watch(() => [
        form.total,
        form.quotas.number,
        form.quotas.end_month,
        form.quotas.days,
        form.date_issue,
        form.forma_pago
    ], ([newTotal, newNumber, newEndMonth, newDays, newDateIssue, newFormaPago]) => {
        if (newFormaPago === 'Credito') {
            form.quotas.amounts = calcularMontosPorCuota(
                newTotal,
                newNumber,
                newDateIssue,
                newEndMonth,
                newDays
            );
        } else {
            form.quotas.amounts = []; // Limpiar cuotas si no es a crédito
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
                            ${form.quotas.number } pagos cada ${form.quotas.end_month ? 'fin de mes' : form.quotas.days +' días'}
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

    const clientDefault = ref(null);
</script>

<template>
    <AppLayout title="Cobrar">
        <div>
        <div class="flex xl:flex-row flex-col">
            <div class="panel px-0 flex-1 py-6 ltr:xl:mr-6 rtl:xl:ml-6">
                <div class="flex justify-between flex-wrap px-4">
                    <div class="mb-6 lg:w-1/2 w-full">
                        <div class="flex items-center text-black dark:text-white shrink-0">
                            <img :src="getUrlImage($page.props.company.logo)" alt="" style="width: 180px;" />
                        </div>
                        <div class="space-y-1 mt-6 text-gray-500 dark:text-gray-400">
                            <div>{{ $page.props.company.fiscal_address }}</div>
                            <div>{{ $page.props.company.ruc }}</div>
                            <div>{{ $page.props.company.email }}</div>
                            <div>{{ $page.props.company.phone }}</div>
                        </div>
                    </div>
                    <div class="lg:w-1/2 w-full lg:max-w-fit space-y-4">
                        <div class="items-center">
                            <!-- <label for="sale_documenttype_id" class="sm:col-span-1">Tipo </label> -->
                            <div >
                                <select @change="getSeriesByDocumentType" v-model="form.sale_documenttype_id" id="sale_documenttype_id" class="w-full appearance-none text-3xl rounded-xl text-center font-extrabold text-blue-800 border-4  py-6 px-4 bg-green-100">
                                    <option v-for="(type, index) in saleDocumentTypes" :value="type.id"> {{  type.description  }}</option>
                                </select>
                                <div class="flex-1 ">
                                    <InputError :message="form.errors.sale_documenttype_id" class="mt-2" />
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-4 items-center">
                            <label for="serie" class="sm:col-span-1">Serie </label>
                            <div class="sm:col-span-2">
                                <select @change="getSeriesByDocumentType" v-model="form.serie" id="serie" class="form-select text-white-dark">
                                    <option v-for="(serie, index) in series" :value="serie.id"> {{  serie.description  }}</option>
                                </select>
                                <div class="flex-1 ">
                                    <InputError :message="form.errors.serie" class="mt-2" />
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-4 items-center">
                            <label for="startDate" class="sm:col-span-1">fecha de emisión</label>
                            <div class="sm:col-span-2">
                                <input id="startDate" type="date" name="inv-date" class="form-input" v-model="form.date_issue" />
                                <InputError :message="form.errors.date_issue" class="mt-2" />
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-4 items-center">
                            <label for="dueDate" class="sm:col-span-1">Fecha de vencimiento</label>
                            <div class="sm:col-span-2">

                                <input id="dueDate" type="date" name="due-date" class="form-input" v-model="form.date_end" />
                                <InputError :message="form.errors.date_end" class="mt-2" />

                            </div>
                        </div>
                    </div>
                </div>
                <hr class="border-[#e0e6ed] dark:border-[#1b2e4b] my-6" />
                <div class="mt-8 px-4">
                    <div class="flex justify-between items-center">
                        <div class="w-full ltr:lg:mr-6 rtl:lg:ml-6 mb-6">
                            <div class="text-xl">Cliente</div>
                        </div>
                        <button @click="openModalClientSearch" type="button" class="btn btn-danger btn-sm text-xs uppercase">BUSCAR</button>
                        <SearchClients
                            :display="displayModalClientSearch"
                            :closeModalClient="closeModalClientSearch"
                            @clientId="getDataClient"
                            :clientDefault="clientDefault"
                            :documentTypes="standardIdentityDocument"
                            :saleDocumentTypes="saleDocumentTypesId"
                            :ubigeo="departments"
                        />
                    </div>
                    <div class="grid sm:grid-cols-2 gap-6">
                        <div class="">
                            <div class="mt-4 flex items-center">
                                <label for="client_number" class="ltr:mr-2 rtl:ml-2 w-1/3 mb-0">Tipo identificacion</label>
                                <div class="flex-1 ">
                                    <select v-model="form.client_dti" class="form-select form-select-sm">
                                        <template v-for="(typ, kio) in standardIdentityDocument">
                                            <option :value="typ.id" :selected="typ.id == student.person.document_type_id">{{ typ.description }}</option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center">
                                <label for="client_name" class="ltr:mr-2 rtl:ml-2 w-1/3 mb-0">Nombre</label>
                                <div class="flex-1 ">
                                    <input
                                        id="client_name"
                                        type="text"
                                        name="client_name"
                                        class="form-input form-input-sm"
                                        v-model="form.client_rzn_social"
                                    />
                                    <InputError :message="form.errors.client_rzn_social" class="mt-2" />
                                </div>
                            </div>
                            <div class="mt-4 flex items-center">
                                <label for="client_direction" class="ltr:mr-2 rtl:ml-2 w-1/3 mb-0">Dirección</label>
                                <input
                                    id="client_direction"
                                    type="text"
                                    name="client_direction"
                                    class="form-input flex-1 form-input-sm"
                                    v-model="form.client_direction"
                                />
                            </div>

                        </div>
                        <div class="">
                            <div class="mt-4 flex items-center">
                                <label for="client_number" class="ltr:mr-2 rtl:ml-2 w-1/3 mb-0">Num. identificación</label>
                                <div class="flex-1">
                                    <input
                                        id="client_number"
                                        type="text"
                                        name="client_number"
                                        class="form-input form-input-sm"
                                        v-model="form.client_number"
                                    />
                                    <InputError :message="form.errors.client_rzn_social" class="mt-2" />
                                </div>
                            </div>
                            <div class="mt-4 flex items-center">
                                <label for="client_email" class="ltr:mr-2 rtl:ml-2 w-1/3 mb-0">Email</label>
                                <input
                                    id="client_email"
                                    type="email"
                                    name="client_email"
                                    class="form-input flex-1 form-input-sm"
                                    v-model="form.client_email"
                                />
                            </div>
                            <div class="mt-4 flex items-center">
                                <label for="client_phone" class="ltr:mr-2 rtl:ml-2 w-1/3 mb-0">Número de teléfono</label>
                                <input
                                    id="client_phone"
                                    type="text"
                                    name="client_phone"
                                    class="form-input flex-1 form-input-sm"
                                    v-model="form.client_phone"
                                />
                            </div>
                        </div>
                    </div>
                </div>
                <hr class="border-[#e0e6ed] dark:border-[#1b2e4b] my-6" />
                <div class="mt-8">
                    <div class="flex justify-between lg:flex-row flex-col">
                        <div class="w-full ltr:lg:mr-6 rtl:lg:ml-6 mb-6">
                            <div class="text-xl px-4">Cobros pendientes </div>
                        </div>
                    </div>
                    <div class="relative max-h-[300px] overflow-y-auto custom-scroll shadow-sm">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead class="sticky top-0 z-20 bg-gray-50/95 dark:bg-[#1a2234]/95 backdrop-blur-sm dark:border-gray-700">
                                <tr>
                                    <th class="w-1 bg-[#db8883]"></th>
                                    <th class="bg-[#db8883]">Item</th>
                                    <th class="w-1 bg-[#db8883]">Cantidad</th>
                                    <th class="w-1 bg-[#db8883]">Precio</th>
                                    <th class="w-1 bg-[#db8883]">Precio Acordado</th>
                                    <th class="w-1 bg-[#db8883]">Monto Pagado</th>
                                    <th class="bg-[#db8883]">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template v-for="(regCou, ix) in registrationCourses" :key="ix">
                                    <tr class="align-top">
                                        <td class="text-danger">
                                            <input :id="`regCou_checkbox-${regCou.id}`" @change="addItem(regCou, 3)" type="checkbox" class="form-checkbox" />
                                        </td>
                                        <td class="text-danger">
                                            <span>{{ regCou.course.description }}</span>
                                            <!-- <textarea class="form-textarea mt-4" placeholder="Enter Description" v-model="item.description"></textarea> -->
                                        </td>
                                        <td class="text-danger text-right">1</td>
                                        <td class="text-danger text-right">{{ regCou.course.price }}</td>
                                        <td class="text-danger text-right">{{ regCou.amount_paid > 0 ? regCou.amount_paid : '' }}</td>
                                        <td class="text-danger text-right">{{ regCou.advancement > 0 ? regCou.advancement : '' }}</td>
                                        <td v-if="regCou.amount_paid > 0" class="text-danger text-right">S/. {{ (regCou.amount_paid - regCou.advancement).toFixed(2) }}</td>
                                        <td v-else class="text-danger text-right">S/. {{ (regCou.course.price * 1).toFixed(2) }}</td>
                                    </tr>
                                </template>
                                <template v-for="(subs, ix) in subscriptions" :key="ix">
                                    <tr class="align-top">
                                        <td class="text-danger">
                                            <input :id="`subs_checkbox-${subs.id}`" @change="addItem(subs, 4)" type="checkbox" class="form-checkbox" />
                                        </td>
                                        <td class="text-danger">
                                            <span>{{ subs.subscription.description }}</span>
                                            <!-- <textarea class="form-textarea mt-4" placeholder="Enter Description" v-model="item.description"></textarea> -->
                                        </td>
                                        <td class="text-danger text-right">1</td>
                                        <td class="text-danger text-right">{{ subs.amount }}</td>
                                        <td class="text-danger text-right">{{ subs.amount_paid }}</td>
                                        <td class="text-danger text-right">{{ subs.advancement }}</td>
                                        <td v-if="subs.amount_paid" class="text-danger text-right">S/. {{ ((subs.amount_paid - subs.advancement) * 1).toFixed(2) }}</td>
                                        <td v-else class="text-danger text-right">S/. {{ ((subs.amount_paid ?? subs.amount) * 1).toFixed(2) }}</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="mt-8">
                    <div class="flex justify-between lg:flex-row flex-col">
                        <div class="w-full ltr:lg:mr-6 rtl:lg:ml-6 mb-6">
                            <div class="flex items-center justify-between px-4">
                                <div class="text-xl">Detalles de la compra</div>
                                <button @click="newItems" class="btn btn-success btn-sm flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                    Agregar Item
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="w-full text-sm text-left rtl:text-right">
                            <thead class="text-xs text-white uppercase dark:text-white">
                                <tr>
                                    <th class="w-16 bg-blue-600 px-2"></th>
                                    <th class="bg-blue-600">Item</th>
                                    <th class="w-32 bg-blue-600 text-center">Tipo</th>
                                    <th class="w-24 bg-blue-600">Und.</th>
                                    <th class="w-20 bg-blue-600 text-right">Cantidad</th>
                                    <th class="w-40 bg-blue-600 text-right">Precio Unit.</th>
                                    <th class="w-32 bg-blue-600 text-right">Dto.</th>
                                    <th class="w-28 bg-blue-600 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-if="form.items.length <= 0">
                                    <tr>
                                        <td colspan="8" class="!text-center font-semibold text-primary py-4">Ningún artículo disponible</td>
                                    </tr>
                                </template>
                                <template v-for="(item, i) in form.items" :key="i">
                                    <tr class="align-center" :class="{'bg-yellow-50 dark:bg-yellow-900/10': item.mode === 'manual'}">
                                        <td class="border-b border-blue-400 px-2">
                                            <div class="flex items-center gap-2">
                                                <span v-if="item.mode === 'manual'" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                                    Manual
                                                </span>
                                                <button type="button" @click="removeItem(item, i)" class="text-primary p-0 hover:text-red-500">
                                                    <icon-x class="w-5 h-5" />
                                                </button>
                                            </div>
                                        </td>
                                        <td class="text-primary border-b border-blue-400">
                                            <textarea class="form-textarea text-primary" placeholder="Descripción del item" v-model="item.description"></textarea>
                                        </td>
                                        <td class="border-b border-blue-400 text-center">
                                            <select v-model="item.is_product" @change="recalculateAllTotals()" class="form-select form-select-sm text-xs w-20">
                                                <option :value="true">Prod.</option>
                                                <option :value="false">Serv.</option>
                                            </select>
                                        </td>
                                        <td class="border-b border-blue-400">
                                            <select v-model="item.unit_type" @change="recalculateAllTotals()" class="form-select form-select-sm text-xs">
                                                <option v-for="ut in unitTypes" :key="ut.code" :value="ut.code">{{ ut.code }}</option>
                                            </select>
                                        </td>
                                        <td class="border-b border-blue-400">
                                            <input v-model="item.quantity" @input="recalculateAllTotals()" type="number" min="1" class="form-input form-input-sm text-right w-16" />
                                        </td>
                                        <td class="border-b border-blue-400">
                                            <input v-model="item.amount" @input="recalculateAllTotals()" type="number" step="0.01" min="0" class="form-input form-input-sm text-right w-32" placeholder="0.00" />
                                        </td>
                                        <td class="border-b border-blue-400">
                                            <input v-model="item.discount" @input="recalculateAllTotals()" type="number" step="0.01" min="0" class="form-input form-input-sm text-right w-24" placeholder="0" />
                                        </td>
                                        <td class="text-primary text-right border-b border-blue-400 font-semibold">
                                            {{ currencySymbol }} {{ item.total || '0.00' }}
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex justify-end sm:flex-row flex-col mt-6 px-4 text-primary">
                        <div class="sm:w-2/5">
                            <div class="flex items-center justify-between">
                                <div>Subtotal</div>
                                <div>{{ currencySymbol }} {{ form.total_taxed }}</div>
                            </div>
                            <div class="flex items-center justify-between mt-4">
                                <div>IGV</div>
                                <div>{{ currencySymbol }} {{ form.total_igv }}</div>
                            </div>
                            <!-- <div class="flex items-center justify-between mt-4">
                                <div>Descuento</div>
                                <div>S/. {{ form.total_discount }}</div>
                            </div> -->
                            <div class="flex items-center justify-between mt-4 font-semibold">
                                <div>Total</div>
                                <div>{{ currencySymbol }} {{ form.total }}</div>
                            </div>
                            <InputError :message="form.errors.total" class="mt-2" />
                        </div>
                    </div>
                </div>
                <div class="mt-8 px-4">
                    <div>
                        <label for="additional_Information">Informacion Adicional</label>
                        <textarea id="additional_Information" name="additional_Information" class="form-textarea min-h-[130px]" v-model="form.additional_Information"></textarea>
                    </div>
                </div>
            </div>
            <div class="xl:w-96 w-full xl:mt-0 mt-6">
                <div v-if="services.length > 0" class="panel mb-5">
                    <h4 class="font-bold mb-4">SERVICIOS</h4>
                    <div v-if="services.length > 20" class="flex items-center max-w-lg mx-auto my-4">
                        <label for="services-search" class="sr-only">Search</label>
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none">
                                <font-awesome-icon :icon="faMagnifyingGlass" />
                            </div>
                            <input v-model="servicesInput" @input="searchServices" @keyup.enter="searchServices" type="text" id="services-search" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full ps-10 p-2.5  dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder="Buscar..." required />
                        </div>
                    </div>
                    <perfect-scrollbar
                        :options="{
                            swipeEasing: true,
                            wheelPropagation: false,
                        }"
                        class="h-[calc(50vh-40px)] relative"
                    >
                        <div class="flex flex-col rounded-md border border-[#e0e6ed] dark:border-[#1b2e4b]">
                            <div v-for="(service, co) in servicesQuery" class="flex space-x-4 rtl:space-x-reverse border-b border-[#e0e6ed] dark:border-[#1b2e4b] px-4 py-2.5 hover:bg-[#eee] dark:hover:bg-[#eee]/10">
                                <input :id="`service_checkbox-${service.id}`" @change="addItem(service,1)" type="checkbox" class="form-checkbox" />
                                <label :for="`service_checkbox-${service.id}`" class="mb-0 cursor-pointer flex justify-between w-full">
                                    <span>{{ service.description }}</span>
                                    <span class="badge bg-secondary my-auto ltr:ml-3 rtl:mr-3 hover:top-0 ml-auto">S/. {{ JSON.parse(service.sale_prices).high }}</span>
                                </label>
                            </div>
                        </div>
                    </perfect-scrollbar>
                </div>
                <div class="panel mb-5">
                    <h4 class="font-bold mb-4">Cursos</h4>
                    <div v-if="courses.length > 20" class="flex items-center max-w-lg mx-auto my-4">
                        <label for="voice-search-course" class="sr-only">Search</label>
                        <div class="relative w-full">
                            <div class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none">
                                <font-awesome-icon :icon="faMagnifyingGlass" />
                            </div>
                            <input v-model="coursesInput" @input="searchCourses" @keyup.enter="searchCourses"  type="text" id="voice-search-course" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full ps-10 p-2.5  dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder="Buscar..." required />
                        </div>
                    </div>
                    <perfect-scrollbar
                        :options="{
                            swipeEasing: true,
                            wheelPropagation: false,
                        }"
                        class="h-[calc(50vh-40px)] relative"
                    >
                        <div class="flex flex-col rounded-md border border-[#e0e6ed] dark:border-[#1b2e4b]">
                            <div v-for="(course, ix) in coursesQuery" class="flex space-x-4 rtl:space-x-reverse border-b border-[#e0e6ed] dark:border-[#1b2e4b] px-4 py-2.5 hover:bg-[#eee] dark:hover:bg-[#eee]/10">
                                <input :id="`course_checkbox-${course.id}`" @change="addItem(course,2)" type="checkbox" class="form-checkbox" />
                                <label :for="`course_checkbox-${course.id}`" class="mb-0 cursor-pointer flex justify-between w-full">
                                    <span>{{ course.description }}</span>
                                    <span class="badge bg-secondary my-auto ltr:ml-3 rtl:mr-3 hover:top-0 ml-auto">S/. {{ course.price ?? 0 }}</span>
                                </label>
                            </div>
                        </div>
                    </perfect-scrollbar>
                </div>
                <div v-if="multiCurrency.enabled" class="panel mb-5">
                    <h4 class="font-bold uppercase mb-4">Tipo de moneda</h4>
                    <select v-model="selectedCurrency" @change="onCurrencyChange" class="form-select">
                        <option v-for="currency in multiCurrency.currencies" :key="currency.code" :value="currency.code">
                            {{ currency.label }} ({{ currency.symbol }})
                        </option>
                    </select>
                    <div v-if="!isBaseCurrency" class="mt-3 ml-auto w-fit max-w-full rounded-lg border border-blue-300 bg-blue-50 dark:bg-blue-900/20 dark:border-blue-800 px-4 py-3 flex items-center gap-3">
                        <svg class="w-7 h-7 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="leading-tight text-right">
                            <div class="text-xs uppercase tracking-wide text-blue-700 dark:text-blue-300">Tipo de cambio aplicado</div>
                            <div class="text-xl font-bold text-blue-900 dark:text-blue-100">S/ {{ activeExchangeRate }} <span class="text-xs font-normal text-blue-700 dark:text-blue-300">por US$ 1.00</span></div>
                            <div class="text-xs text-blue-700 dark:text-blue-300">
                                Fecha SUNAT: {{ currentCurrency.rate_date || 'n/d' }}<template v-if="currentCurrency.is_stale"> · TC del último día disponible</template>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="panel mb-5">
                    <h4 class="font-bold">Medio de Pago <span @click="addPayment" class="text-primary italic" style="cursor: pointer;">(+) agregar</span></h4>
                    <div v-for="(pay, key) in form.payments" class="border rounded p-4 mt-4">
                        <div class="grid sm:grid-cols-3 grid-cols-1 gap-4">
                            <div>
                                <label for="reference">Tipo </label>
                                <select id="type" name="type" class="form-select" v-model="pay.type">
                                    <option :value="null" disabled>Seleccione medio de pago</option>
                                    <template v-for="(payment, i) in availablePayments" :key="i">
                                        <option :value="payment.id">{{ payment.description }}</option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label for="reference">Referencia </label>
                                <input v-model="pay.reference" id="reference" type="number" name="reference" class="form-input" />
                            </div>
                            <div>
                                <label for="amount">Monto </label>
                                <input v-model="pay.amount" id="amount" type="number" name="amount" class="form-input" />
                            </div>
                            <div v-if="key > 0" class="col-span-1 sm:col-span-3 flex justify-end">
                                <button @click="removePayment(key)" type="button">
                                    <icon-x class="w-5 h-5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="panel mb-5">
                    <h4 class="font-bold uppercase mb-4">Forma de pago</h4>
                    <div>
                        <select @change="openModalQuotas" v-model="form.forma_pago" class="form-select">
                            <option value="Contado">Al contado</option>
                            <option value="Credito">Al crédito</option>
                        </select>
                    </div>
                </div>
                <div class="panel">
                    <div class="grid xl:grid-cols-1 lg:grid-cols-4 sm:grid-cols-2 grid-cols-1 gap-4">
                        <button @click="saveDocument" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" type="button" class="btn btn-success w-full gap-2">

                            <svg v-if="form.processing" aria-hidden="true" role="status" class="inline w-4 h-4 mr-2 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                                <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                            </svg>
                            <icon-save v-else class="ltr:mr-2 rtl:ml-2 shrink-0" />
                            Generar
                        </button>

                        <Link :href="route('aca_students_list')" class="btn btn-primary w-full gap-2">
                            <icon-x class="ltr:mr-2 rtl:ml-2 shrink-0" />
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
                            <select v-model="form.quotas.number" id="small-range" class="form-select text-white-dark w-full">
                                <option v-for="n in 36" :key="n" :value="n">
                                    {{ n }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <InputLabel>Número de días / Cada fin de mes <input v-model="form.quotas.end_month" type="checkbox" class="form-checkbox" /></InputLabel>
                            <select
                                v-model="form.quotas.days"
                                :disabled="form.quotas.end_month"
                                id="small-range"
                                class="form-select text-white-dark w-full"
                                :class="form.quotas.end_month ? 'bg-gray-200': ''"
                            >
                                <option v-for="n in 31" :key="n" :value="n">
                                    {{ n }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div v-for="(quota, index) in form.quotas.amounts" :key="quota.id" class="grid sm:grid-cols-2 gap-6">
                        <div>
                            <InputLabel>Monto de la Cuota {{ index + 1 }}:</InputLabel>
                            <TextInput v-model="form.quotas.amounts[index].amount" type="number" />
                        </div>
                        <div>
                            <InputLabel>Fecha de Vencimiento Cuota {{ index + 1 }}:</InputLabel>
                            <TextInput v-model="form.quotas.amounts[index].dueDate" type="date" />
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
<style lang="css">
    /* Estilo para navegadores basados en Webkit (Chrome, Safari, Edge) */
    .custom-scroll::-webkit-scrollbar {
        width: 6px; /* Scrollbar más delgado */
        height: 6px;
    }

    .custom-scroll::-webkit-scrollbar-track {
        background: transparent; /* Fondo invisible para que no se vea el "camino" gris */
    }

    .custom-scroll::-webkit-scrollbar-thumb {
        background-color: rgba(156, 163, 175, 0.5); /* Color gris suave con transparencia */
        border-radius: 20px; /* Bordes redondeados */
    }

    .custom-scroll::-webkit-scrollbar-thumb:hover {
        background-color: rgba(107, 114, 128, 0.8); /* Se oscurece al pasar el mouse */
    }

    /* Firefox */
    .custom-scroll {
        scrollbar-width: thin;
        scrollbar-color: rgba(156, 163, 175, 0.5) transparent;
    }
</style>
