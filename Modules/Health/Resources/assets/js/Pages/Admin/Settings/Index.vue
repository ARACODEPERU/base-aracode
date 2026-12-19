<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';

const props = defineProps({
    settings: {
        type: Object,
        default: () => ({}),
    },
    // Opciones de facturación de los cobros y catálogos SUNAT para elegirlas.
    billingOptions: {
        type: Object,
        default: () => ({}),
    },
    affectations: {
        type: Array,
        default: () => [],
    },
    unitTypes: {
        type: Array,
        default: () => [],
    },
});

// Si el catálogo SUNAT no estuviera disponible se ofrecen las tres afectaciones
// estándar, para que la pantalla siga siendo usable.
const affectationsList = computed(() => (props.affectations.length
    ? props.affectations
    : [
        { id: '10', description: 'Gravado - Operación Onerosa' },
        { id: '20', description: 'Exonerado - Operación Onerosa' },
        { id: '30', description: 'Inafecto - Operación Onerosa' },
    ]));

const unitTypesList = computed(() => (props.unitTypes.length
    ? props.unitTypes
    : [{ id: 'ZZ', symbol: null, description: 'Servicio' }]));

const page = usePage();
const extra = computed(() => props.settings?.settings || {});

const establishmentLogo = ref(props.settings?.establishment_logo ? `/storage/${props.settings.establishment_logo}` : null);
const uploadingLogo = ref(false);
const testDataSummary = ref(null);
const testDataProcessing = ref(false);

const workingHours = ref(
    props.settings?.working_hours?.length
        ? props.settings.working_hours.map((r) => ({ ...r }))
        : [{ start: '08:00', end: '14:00' }, { start: '16:00', end: '20:00' }]
);

const form = useForm({
    establishment_name: props.settings?.establishment_name || 'Mi Consultorio',
    representative: props.settings?.representative || '',
    notification_email: props.settings?.notification_email || '',
    phone: props.settings?.phone || '',
    address: props.settings?.address || '',
    // Extra settings stored in JSON
    primary_color: extra.value?.primary_color || '#4361ee',
    secondary_color: extra.value?.secondary_color || '#805dca',
    ruc: extra.value?.ruc || '',
    print_footer: extra.value?.print_footer || '',
    recipe_template: extra.value?.recipe_template || '',
    // Cobros y comprobantes (grupo `billing` de heal_settings.settings).
    igv_affectation: props.billingOptions?.igv_affectation || '10',
    unit_type: props.billingOptions?.unit_type || 'ZZ',
    billing_description: props.billingOptions?.billing_description || '',
    consultation_recobro_months: props.billingOptions?.consultation_recobro_months ?? 2,
    allow_cancel_with_document: Boolean(props.billingOptions?.allow_cancel_with_document),
});

const addTimeRange = () => {
    workingHours.value.push({ start: '08:00', end: '17:00' });
};

const removeTimeRange = (index) => {
    if (workingHours.value.length <= 1) {
        window.alertaSistema('Debe haber al menos un rango', 'Se requiere al menos un rango de horario de atención.', 'warning');
        return;
    }
    workingHours.value.splice(index, 1);
};

const submit = () => {
    form
        .transform((data) => ({
            ...data,
            working_hours: workingHours.value,
        }))
        .post(route('heal_settings_update'), {
            preserveScroll: true,
            onSuccess: () => {
                window.alertaSistema('Configuración guardada', 'Los cambios se aplicarán en toda la aplicación.', 'success');
            },
            onError: (errors) => {
                const message = Object.values(errors).flat().join(' ');
                window.alertaSistema('Error', message || 'No se pudo guardar la configuración.', 'error');
            },
        });
};

const handleLogoUpload = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    uploadingLogo.value = true;
    const formData = new FormData();
    formData.append('logo', file);

    axios.post(route('heal_settings_upload_logo'), formData)
        .then((response) => {
            establishmentLogo.value = response.data.logo_url;
            window.alertaSistema('Logo actualizado', 'El logo se actualizó correctamente.', 'success');
        })
        .catch((error) => {
            const message = error.response?.data?.message || 'No se pudo subir el logo.';
            window.alertaSistema('Error', message, 'error');
        })
        .finally(() => {
            uploadingLogo.value = false;
        });
};

const removeLogo = () => {
    axios.post(route('heal_settings_delete_logo'))
        .then(() => {
            establishmentLogo.value = null;
        })
        .catch((error) => {
            const message = error.response?.data?.message || 'No se pudo eliminar el logo.';
            window.alertaSistema('Error', message, 'error');
        });
};

const refreshTestDataSummary = () => {
    axios.get(route('heal_test_data_status'))
        .then((response) => {
            testDataSummary.value = response.data;
        })
        .catch(() => {
            testDataSummary.value = {
                records: 0,
                batches: 0,
                doctors: 0,
                patients: 0,
                appointments: 0,
                attentions: 0,
                odontograms: 0,
            };
        });
};

// Formulario propio de confirmación con contraseña (Aracodito no admite
// campos de entrada). Se usa antes de generar o eliminar datos de prueba.
const passwordDialog = reactive({
    show: false,
    title: '',
    text: '',
    confirmButtonText: '',
    tone: 'btn-primary',
    password: '',
    error: '',
    resolve: null,
});

const confirmPassword = (title, text, confirmButtonText, confirmButtonClass) => new Promise((resolve) => {
    Object.assign(passwordDialog, {
        show: true,
        title,
        text,
        confirmButtonText,
        tone: confirmButtonClass,
        password: '',
        error: '',
        resolve,
    });
});

const closePasswordDialog = () => {
    passwordDialog.show = false;
    passwordDialog.resolve?.(null);
    passwordDialog.resolve = null;
};

const submitPasswordDialog = () => {
    if (!passwordDialog.password) {
        passwordDialog.error = 'Ingresa tu contraseña.';
        return;
    }

    const resolve = passwordDialog.resolve;
    passwordDialog.show = false;
    passwordDialog.resolve = null;
    resolve?.(passwordDialog.password);
    passwordDialog.password = '';
};

const generateTestData = async () => {
    const password = await confirmPassword(
        'Generar datos de prueba',
        'Se crearan doctores, pacientes, citas, atenciones, tratamientos, examenes y odontogramas de prueba.',
        'Generar',
        'btn-primary'
    );

    if (!password) return;

    testDataProcessing.value = true;
    axios.post(route('heal_test_data_generate'), { password })
        .then((response) => {
            testDataSummary.value = response.data.summary;
            window.alertaSistema('Datos generados', response.data.message, 'success');
        })
        .catch((error) => {
            const message = error.response?.data?.message
                || Object.values(error.response?.data?.errors || {}).flat().join(' ')
                || 'No se pudieron generar los datos de prueba.';
            window.alertaSistema('Error', message, 'error');
        })
        .finally(() => {
            testDataProcessing.value = false;
        });
};

const destroyTestData = async () => {
    const password = await confirmPassword(
        'Eliminar datos de prueba',
        'Se eliminaran solo los registros creados por el boton Test del modulo Health.',
        'Eliminar',
        'btn-danger'
    );

    if (!password) return;

    testDataProcessing.value = true;
    axios.delete(route('heal_test_data_destroy'), { data: { password } })
        .then((response) => {
            testDataSummary.value = response.data.summary;
            window.alertaSistema('Datos eliminados', response.data.message, 'success');
        })
        .catch((error) => {
            const message = error.response?.data?.message
                || Object.values(error.response?.data?.errors || {}).flat().join(' ')
                || 'No se pudieron eliminar los datos de prueba.';
            window.alertaSistema('Error', message, 'error');
        })
        .finally(() => {
            testDataProcessing.value = false;
        });
};

const hoursLabel = computed(() => {
    return workingHours.value
        .map((r) => `${r.start} - ${r.end}`)
        .join(' y ');
});

const canSave = computed(() => {
    return workingHours.value.every((r) => r.start && r.end && r.start < r.end);
});

refreshTestDataSummary();
</script>

<template>
    <AppLayout title="Configuración">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>
        <Navigation :routeModule="route('health_dashboard')" :titleModule="'Salud'">
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Configuración</span>
            </li>
        </Navigation>

        <div class="pt-5 space-y-5">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl">Configuración del Establecimiento</h2>
                    <p class="text-sm text-white-dark">
                        Administra la configuración general del módulo Salud.
                        <span class="text-warning">Solo visible para administradores.</span>
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    <!-- Left: Establishment Info + Extra Settings -->
                    <div class="space-y-4 lg:col-span-2">
                        <!-- Establishment Name -->
                        <div class="panel">
                            <div class="mb-4 font-semibold">Información del Establecimiento</div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Nombre del Establecimiento</label>
                                    <input v-model="form.establishment_name" type="text" class="form-input" placeholder="Ej: Centro Médico Salud" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">RUC</label>
                                    <input v-model="form.ruc" type="text" class="form-input" placeholder="Ej: 20123456789" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Correo para notificaciones</label>
                                    <input v-model="form.notification_email" type="email" class="form-input" placeholder="Ej: notificaciones@clinica.com" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Representante</label>
                                    <input v-model="form.representative" type="text" class="form-input" placeholder="Nombre del representante legal" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Teléfono</label>
                                    <input v-model="form.phone" type="text" class="form-input" placeholder="Ej: +51 999 888 777" />
                                </div>
                                <div class="md:col-span-2">
                                    <label class="mb-1 block text-sm font-semibold">Dirección</label>
                                    <textarea v-model="form.address" rows="2" class="form-textarea" placeholder="Dirección del establecimiento"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Working Hours -->
                        <div class="panel">
                            <div class="mb-4 flex items-center justify-between">
                                <div>
                                    <div class="font-semibold">Horarios de Atención</div>
                                    <p class="text-xs text-white-dark">
                                        Define los rangos horarios en que se atiende normalmente.
                                        Las citas fuera de estos horarios se marcarán como "Fuera de hora" en la agenda,
                                        pero aún se pueden agendar. No afecta atenciones de emergencia.
                                    </p>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" @click="addTimeRange">
                                    + Agregar rango
                                </button>
                            </div>

                            <div class="space-y-3">
                                <div
                                    v-for="(range, index) in workingHours"
                                    :key="index"
                                    class="flex flex-wrap items-end gap-3 rounded border border-[#e0e6ed] p-3 dark:border-[#1b2e4b]"
                                >
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold">Desde</label>
                                        <input v-model="range.start" type="time" class="form-input w-36" />
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold">Hasta</label>
                                        <input v-model="range.end" type="time" class="form-input w-36" />
                                    </div>
                                    <div class="flex items-center gap-1 text-xs text-white-dark">
                                        <svg class="h-4 w-4 text-primary" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        {{ range.start }} - {{ range.end }}
                                    </div>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger p-1.5"
                                        @click="removeTimeRange(index)"
                                    >
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div v-if="workingHours.length" class="mt-3 flex items-center gap-2 text-sm">
                                <span class="font-semibold">Vista previa:</span>
                                <span class="rounded bg-primary/10 px-2 py-0.5 text-primary">{{ hoursLabel }}</span>
                            </div>
                            <p v-if="!canSave" class="mt-2 text-xs text-danger">
                                Verifica que cada rango tenga hora de inicio <strong>anterior</strong> a la hora de fin.
                            </p>
                        </div>

                        <!-- Branding Colors -->
                        <div class="panel">
                            <div class="mb-4 font-semibold">Colores Corporativos</div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Color Primario</label>
                                    <div class="flex items-center gap-3">
                                        <input v-model="form.primary_color" type="color" class="form-input w-14 h-10 p-1 cursor-pointer" />
                                        <input v-model="form.primary_color" type="text" class="form-input flex-1" placeholder="#4361ee" maxlength="7" />
                                    </div>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Color Secundario</label>
                                    <div class="flex items-center gap-3">
                                        <input v-model="form.secondary_color" type="color" class="form-input w-14 h-10 p-1 cursor-pointer" />
                                        <input v-model="form.secondary_color" type="text" class="form-input flex-1" placeholder="#805dca" maxlength="7" />
                                    </div>
                                </div>
                            </div>
                            <div class="mt-3 flex items-center gap-3">
                                <span class="text-xs text-white-dark">Vista previa:</span>
                                <span class="h-6 w-6 rounded-full border" :style="{ backgroundColor: form.primary_color }"></span>
                                <span class="h-6 w-6 rounded-full border" :style="{ backgroundColor: form.secondary_color }"></span>
                            </div>
                        </div>

                        <!-- Print & PDF Templates -->
                        <div class="panel">
                            <div class="mb-4 font-semibold">Documentos y Reportes PDF</div>
                            <div class="space-y-4">
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Pie de página para documentos impresos</label>
                                    <input v-model="form.print_footer" type="text" class="form-input" placeholder="Documento generado por el sistema de gestión de salud." />
                                    <p class="mt-1 text-xs text-white-dark">Aparecerá al pie de cada PDF generado.</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Plantilla de receta médica (texto base)</label>
                                    <textarea v-model="form.recipe_template" rows="3" class="form-textarea" placeholder="Texto que aparecerá por defecto en las recetas..."></textarea>
                                    <p class="mt-1 text-xs text-white-dark">Texto predefinido para recetas médicas. Se puede editar al generar.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Cobros y comprobantes -->
                        <div class="panel">
                            <div class="mb-4">
                                <div class="font-semibold">Cobros y comprobantes</div>
                                <p class="text-xs text-white-dark">
                                    Cómo se convierten los cobros de Procedimientos/cobros en el documento de venta.
                                </p>
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Afectación del IGV de los cobros</label>
                                    <select v-model="form.igv_affectation" class="form-select">
                                        <option v-for="affectation in affectationsList" :key="affectation.id" :value="String(affectation.id)">
                                            {{ affectation.id }} - {{ affectation.description }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-xs text-white-dark">
                                        Los servicios médicos y odontológicos suelen ir exonerados (20).
                                        Con gravado (10) cada boleta o factura suma 18% de IGV.
                                    </p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Unidad de medida SUNAT del cobro</label>
                                    <select v-model="form.unit_type" class="form-select">
                                        <option v-for="unit in unitTypesList" :key="unit.id" :value="unit.id">
                                            {{ unit.id }} - {{ unit.description }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-xs text-white-dark">
                                        ZZ (servicio) es lo habitual para consultas y tratamientos.
                                    </p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Meses para volver a sugerir la consulta</label>
                                    <input v-model="form.consultation_recobro_months" type="number" min="1" max="60" class="form-input" />
                                    <p class="mt-1 text-xs text-white-dark">
                                        Si el paciente no viene desde hace más de estos meses, se sugiere cobrar consulta otra vez.
                                    </p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-semibold">Texto del documento de venta</label>
                                    <input v-model="form.billing_description" type="text" class="form-input" placeholder="Cobros generados desde Salud. Revisar antes de emitir." />
                                    <p class="mt-1 text-xs text-white-dark">
                                        Acompaña al comprobante que se arma desde Procedimientos/cobros.
                                    </p>
                                </div>
                                <label class="flex items-start gap-2 md:col-span-2">
                                    <input v-model="form.allow_cancel_with_document" type="checkbox" class="form-checkbox mt-1" />
                                    <span class="text-sm">
                                        Permitir anular un cobro que ya generó un comprobante vigente
                                        <span class="block text-xs text-white-dark">
                                            No se recomienda: la venta y la tesorería quedan descuadradas.
                                            Lo normal es anular o acreditar primero el documento en Sales.
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="panel">
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div class="font-semibold">Datos de prueba</div>
                                    <p class="text-xs text-white-dark">
                                        Genera o elimina registros de prueba trazados por el modulo Health.
                                    </p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-sm"
                                        :disabled="testDataProcessing"
                                        @click="generateTestData"
                                    >
                                        Test
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-outline-danger btn-sm"
                                        :disabled="testDataProcessing || !(testDataSummary?.records > 0)"
                                        @click="destroyTestData"
                                    >
                                        Eliminar datos de prueba
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
                                <div class="rounded border border-[#e0e6ed] p-3 dark:border-[#1b2e4b]">
                                    <div class="text-xs text-white-dark">Doctores</div>
                                    <div class="text-lg font-semibold">{{ testDataSummary?.doctors || 0 }}</div>
                                </div>
                                <div class="rounded border border-[#e0e6ed] p-3 dark:border-[#1b2e4b]">
                                    <div class="text-xs text-white-dark">Pacientes</div>
                                    <div class="text-lg font-semibold">{{ testDataSummary?.patients || 0 }}</div>
                                </div>
                                <div class="rounded border border-[#e0e6ed] p-3 dark:border-[#1b2e4b]">
                                    <div class="text-xs text-white-dark">Citas</div>
                                    <div class="text-lg font-semibold">{{ testDataSummary?.appointments || 0 }}</div>
                                </div>
                                <div class="rounded border border-[#e0e6ed] p-3 dark:border-[#1b2e4b]">
                                    <div class="text-xs text-white-dark">Odontogramas</div>
                                    <div class="text-lg font-semibold">{{ testDataSummary?.odontograms || 0 }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Logo & Summary -->
                    <div class="space-y-4">
                        <div class="panel">
                            <div class="mb-4 font-semibold">Logo del Establecimiento</div>
                            <div class="flex flex-col items-center gap-4">
                                <!-- Logo preview -->
                                <div
                                    class="flex h-40 w-full items-center justify-center rounded-lg border-2 border-dashed border-[#e0e6ed] bg-[#fbfbfb] dark:border-[#1b2e4b] dark:bg-[#121c2c]"
                                >
                                    <img v-if="establishmentLogo" :src="establishmentLogo" alt="Logo" class="max-h-36 max-w-full rounded object-contain" />
                                    <div v-else class="text-center text-white-dark">
                                        <svg class="mx-auto mb-2 h-12 w-12 opacity-50" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        <p class="text-xs">Sin logo</p>
                                    </div>
                                </div>

                                <!-- Upload button -->
                                <div class="flex w-full gap-2">
                                    <label class="btn btn-outline-primary btn-sm w-full cursor-pointer">
                                        <svg class="h-4 w-4 ltr:mr-2 rtl:ml-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        {{ uploadingLogo ? 'Subiendo...' : 'Subir logo' }}
                                        <input type="file" accept="image/*" class="hidden" @change="handleLogoUpload" :disabled="uploadingLogo" />
                                    </label>
                                    <button
                                        v-if="establishmentLogo"
                                        type="button"
                                        class="btn btn-outline-danger btn-sm"
                                        @click="removeLogo"
                                    >
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </div>
                                <p class="text-xs text-white-dark">Formatos: JPEG, PNG, GIF, SVG, WebP. Máx 2MB.</p>
                            </div>
                        </div>

                        <!-- Summary -->
                        <div class="panel">
                            <div class="mb-4 font-semibold">Resumen</div>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-white-dark">Establecimiento</span>
                                    <span class="font-semibold">{{ form.establishment_name || '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-white-dark">RUC</span>
                                    <span class="font-semibold">{{ form.ruc || '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-white-dark">Representante</span>
                                    <span class="font-semibold">{{ form.representative || '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-white-dark">Email</span>
                                    <span class="font-semibold">{{ form.notification_email || '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-white-dark">Teléfono</span>
                                    <span class="font-semibold">{{ form.phone || '—' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-white-dark">Horarios</span>
                                    <span class="text-right font-semibold">{{ hoursLabel }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="mt-5 flex justify-end gap-3">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing || !canSave">
                        <svg v-if="form.processing" class="inline-block h-4 w-4 animate-spin ltr:mr-2 rtl:ml-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-dasharray="31.4 31.4" stroke-linecap="round"/></svg>
                        Guardar configuración
                    </button>
                </div>
            </form>
        </div>
        <!-- Confirmación con contraseña para los datos de prueba -->
        <Modal :show="passwordDialog.show" max-width="md" @close="closePasswordDialog">
            <form class="p-5" @submit.prevent="submitPasswordDialog">
                <div class="flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-warning/10 text-warning">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 9v4" />
                            <path d="M12 17h.01" />
                            <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-semibold">{{ passwordDialog.title }}</h3>
                        <p class="mt-1 text-sm text-white-dark">{{ passwordDialog.text }}</p>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="mb-1 block text-sm font-medium" for="settings-confirm-password">Confirma con tu contraseña</label>
                    <input
                        id="settings-confirm-password"
                        v-model="passwordDialog.password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Contraseña"
                        class="form-input"
                        :class="{ 'border-danger': passwordDialog.error }"
                        @input="passwordDialog.error = ''"
                    />
                    <p v-if="passwordDialog.error" class="mt-1 text-xs text-danger">{{ passwordDialog.error }}</p>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn btn-outline-dark" @click="closePasswordDialog">Cancelar</button>
                    <button type="submit" class="btn" :class="passwordDialog.tone">{{ passwordDialog.confirmButtonText }}</button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
