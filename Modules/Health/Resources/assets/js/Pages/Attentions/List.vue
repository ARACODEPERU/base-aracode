<script setup>
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import Pagination from '@/Components/Pagination.vue';
import ModalLarge from '@/Components/ModalLarge.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import IconSearch from '@/Components/vristo/icon/icon-search.vue';
import IconPlus from '@/Components/vristo/icon/icon-plus.vue';
import IconPencil from '@/Components/vristo/icon/icon-pencil.vue';
import IconEye from '@/Components/vristo/icon/icon-eye.vue';
import IconTrash from '@/Components/vristo/icon/icon-trash.vue';
import IconTooth from '@/Components/vristo/icon/icon-tooth.vue';
import IconHeart from '@/Components/vristo/icon/icon-heart.vue';
import IconGlasses from '@/Components/vristo/icon/icon-glasses.vue';
import IconNotes from '@/Components/vristo/icon/icon-notes.vue';
import IconFilePdf from '@/Components/vristo/icon/icon-file-pdf.vue';
import { serviceTypeOption } from '@/Components/Health/healthOptions.js';
import PendingSignatureReminder from '../../Components/PendingSignatureReminder.vue';
import EstablishmentBadge from '../../Components/EstablishmentBadge.vue';

const props = defineProps({
    attentions: {
        type: Object,
        default: () => ({}),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    doctors: {
        type: Array,
        default: () => [],
    },
    pendingSignatures: {
        type: Array,
        default: () => [],
    },
});

// Filtros del listado. Cada cambio vuelve a pedir la lista al servidor, sin perder el estado de la página.
const filtros = reactive({
    search: props.filters.search ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    doctor_id: props.filters.doctor_id ?? '',
    signature: props.filters.signature ?? '',
});

const aplicarFiltros = () => {
    const parametros = Object.fromEntries(
        Object.entries(filtros).filter(([, valor]) => valor !== '' && valor !== null)
    );

    router.get(route('heal_attentions_list'), parametros, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

// Espera 300 ms tras la última tecla antes de buscar por paciente.
let temporizadorBusqueda = null;
const buscarConEspera = () => {
    clearTimeout(temporizadorBusqueda);
    temporizadorBusqueda = setTimeout(aplicarFiltros, 300);
};

const hayFiltrosActivos = computed(() => Object.values(filtros).some((valor) => valor !== ''));

const limpiarFiltros = () => {
    Object.keys(filtros).forEach((clave) => (filtros[clave] = ''));
    aplicarFiltros();
};

const displayPrescriptionModal = ref(false);
const selectedAttention = ref(null);

const selectedPharmacologicalTreatments = computed(() => {
    return (selectedAttention.value?.treatments || [])
        .filter((treatment) => treatment.treatment_type === 'farmacologica')
        .map((treatment) => ({
            ...treatment,
            pharmacological_data: treatment.pharmacological_data || {},
        }));
});

const hasPrescriptionIndications = computed(() => {
    return selectedPharmacologicalTreatments.value.some((treatment) => treatment.pharmacological_data?.administration_indications);
});

// Solo las recetas con tratamiento farmacológico tienen algo que mostrar.
const tieneReceta = (attention) => (attention.treatments || []).some((treatment) => treatment.treatment_type === 'farmacologica');

const formatDate = (value) => {
    if (!value) {
        return '';
    }

    return new Intl.DateTimeFormat('es-PE', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};

const patientAge = (attention) => {
    const birthdate = attention?.patient?.person?.birthdate;

    if (!birthdate) {
        return '-';
    }

    const birth = new Date(birthdate);
    const today = new Date();

    if (Number.isNaN(birth.getTime()) || birth > today) {
        return '-';
    }

    let years = today.getFullYear() - birth.getFullYear();
    let months = today.getMonth() - birth.getMonth();

    if (today.getDate() < birth.getDate()) {
        months -= 1;
    }

    if (months < 0) {
        years -= 1;
        months += 12;
    }

    return `${years}a ${months}m`;
};

const openPrescriptionModal = (attention) => {
    selectedAttention.value = attention;
    displayPrescriptionModal.value = true;
};

const closePrescriptionModal = () => {
    displayPrescriptionModal.value = false;
};

// Eliminación de una atención sin firmar, con confirmación del sistema.
const deleteAttention = async (attention) => {
    if (attention.signed_at) {
        window.alertaSistema(
            'Atención firmada',
            'Las atenciones firmadas no pueden eliminarse.',
            'info'
        );
        return;
    }

    const borrar = async () => {
        await axios.delete(route('heal_attentions_destroy', attention.id));
        router.reload({ only: ['attentions'] });

        return { message: 'La atención fue eliminada correctamente.', type: 'success' };
    };

    const result = await window.alertaSistema(
        'Eliminar atención',
        'No podrás revertir esta acción.',
        'warning',
        {
            duration: 0,
            showCancelButton: true,
            confirmButtonText: 'Eliminar',
            cancelButtonText: 'Cancelar',
            loadingText: 'Eliminando atención...',
            showLoaderOnConfirm: true,
            onConfirm: borrar,
            preConfirm: borrar,
        }
    );

    if (!result?.isConfirmed) return;
    if (window.alertaSistema.enAracodito?.()) return;
    if (result.value) {
        window.alertaSistema('Eliminado', result.value.message, 'success');
    }
};
</script>

<template>
    <AppLayout title="Atenciones">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>
        <PendingSignatureReminder :items="pendingSignatures" />

        <div class="flex items-center justify-between">
            <Navigation :routeModule="route('health_dashboard')" :titleModule="'Salud'">
                <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                    <span>Atenciones</span>
                </li>
            </Navigation>
            <EstablishmentBadge />
        </div>

        <div class="pt-5">
            <div class="flex items-center justify-between flex-wrap gap-4">
                <h2 class="text-xl">Atenciones</h2>
                <Link v-can="'heal_atenciones_nuevo'" :href="route('heal_attentions_create')" class="btn btn-primary">
                    <IconPlus class="w-4 h-4 ltr:mr-2 rtl:ml-2" />
                    Nueva atención
                </Link>
            </div>

            <!-- Filtros: fecha, doctor, estado de firma y paciente -->
            <div class="panel mt-5 p-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 items-end">
                    <div>
                        <label for="filtro-desde" class="mb-1 block text-sm font-semibold">Desde</label>
                        <input id="filtro-desde" v-model="filtros.date_from" type="date" class="form-input" @change="aplicarFiltros" />
                    </div>
                    <div>
                        <label for="filtro-hasta" class="mb-1 block text-sm font-semibold">Hasta</label>
                        <input id="filtro-hasta" v-model="filtros.date_to" type="date" class="form-input" @change="aplicarFiltros" />
                    </div>
                    <div v-if="doctors.length">
                        <label for="filtro-doctor" class="mb-1 block text-sm font-semibold">Doctor</label>
                        <select id="filtro-doctor" v-model="filtros.doctor_id" class="form-select" @change="aplicarFiltros">
                            <option value="">Todos los doctores</option>
                            <option v-for="doctor in doctors" :key="doctor.code" :value="doctor.code">{{ doctor.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="filtro-firma" class="mb-1 block text-sm font-semibold">Estado</label>
                        <select id="filtro-firma" v-model="filtros.signature" class="form-select" @change="aplicarFiltros">
                            <option value="">Todas</option>
                            <option value="pending">Pendientes de firma</option>
                            <option value="signed">Firmadas</option>
                        </select>
                    </div>
                    <div>
                        <label for="filtro-paciente" class="mb-1 block text-sm font-semibold">Paciente</label>
                        <div class="relative">
                            <input
                                id="filtro-paciente"
                                v-model="filtros.search"
                                type="text"
                                placeholder="Nombre o DNI"
                                class="form-input ltr:pr-11 rtl:pl-11"
                                @input="buscarConEspera"
                                @keyup.enter="aplicarFiltros"
                            />
                            <div class="absolute ltr:right-[11px] rtl:left-[11px] top-1/2 -translate-y-1/2 pointer-events-none">
                                <IconSearch class="mx-auto" />
                            </div>
                        </div>
                    </div>
                </div>
                <div v-if="hayFiltrosActivos" class="mt-3 text-right">
                    <button type="button" class="btn btn-outline-primary btn-sm" @click="limpiarFiltros">Limpiar filtros</button>
                </div>
            </div>

            <div class="panel p-0 border-0 overflow-hidden mt-5">
                <Pagination :data="attentions">
                    <div class="table-responsive">
                        <table class="table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="!text-center">Acciones</th>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Estado</th>
                                    <th>Paciente</th>
                                    <th>Historia</th>
                                    <th>Doctor</th>
                                    <th class="max-w-[280px]">Relato</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="attention in attentions.data" :key="attention.id">
                                    <td>
                                        <div class="flex gap-1 items-center justify-center">
                                            <!-- Una sola acción: "Editar" si está abierta, "Ver" si está firmada (solo lectura). -->
                                            <Link
                                                v-if="!attention.signed_at"
                                                v-can="'heal_atenciones_editar'"
                                                :href="route('heal_attentions_edit', attention.id)"
                                                class="btn btn-sm btn-primary"
                                                v-tippy="{ content: 'Editar', placement: 'bottom' }"
                                                aria-label="Editar atención"
                                            >
                                                <IconPencil class="w-4 h-4 text-white" />
                                            </Link>
                                            <Link
                                                v-else
                                                :href="route('heal_attentions_edit', attention.id)"
                                                class="btn btn-sm btn-info"
                                                v-tippy="{ content: 'Ver atención firmada', placement: 'bottom' }"
                                                aria-label="Ver atención firmada"
                                            >
                                                <IconEye class="w-4 h-4 text-white" />
                                            </Link>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-success inline-flex items-center gap-1"
                                                :disabled="!tieneReceta(attention)"
                                                :class="{ 'opacity-50 cursor-not-allowed': !tieneReceta(attention) }"
                                                v-tippy="{ content: tieneReceta(attention) ? 'Ver receta' : 'Sin tratamientos registrados', placement: 'bottom' }"
                                                @click="openPrescriptionModal(attention)"
                                            >
                                                <IconNotes class="w-4 h-4 text-white" />
                                                Receta
                                            </button>
                                            <button
                                                v-if="!attention.signed_at"
                                                v-can="'heal_atenciones_eliminar'"
                                                type="button"
                                                class="btn btn-sm btn-danger"
                                                v-tippy="{ content: 'Eliminar', placement: 'bottom' }"
                                                aria-label="Eliminar atención"
                                                @click="deleteAttention(attention)"
                                            >
                                                <IconTrash class="w-4 h-4 text-white" />
                                            </button>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap">{{ formatDate(attention.attention_at) }}</td>
                                    <td>
                                        <span v-if="serviceTypeOption(attention.service_type).dental" class="badge bg-info inline-flex items-center gap-1">
                                            <IconTooth class="w-4 h-4" />
                                            {{ serviceTypeOption(attention.service_type).label }}
                                        </span>
                                        <span v-else-if="attention.service_type === 'oftalmologia'" class="badge bg-primary inline-flex items-center gap-1">
                                            <IconGlasses class="w-4 h-4" />
                                            {{ serviceTypeOption(attention.service_type).label }}
                                        </span>
                                        <span v-else class="badge bg-primary inline-flex items-center gap-1">
                                            <IconHeart class="w-4 h-4" />
                                            {{ serviceTypeOption(attention.service_type).label }}
                                        </span>
                                    </td>
                                    <td>
                                        <span v-if="attention.signed_at" class="badge badge-outline-success">Firmada</span>
                                        <span v-else class="badge badge-outline-warning">Pendiente de firma</span>
                                    </td>
                                    <td>{{ attention.patient?.person?.full_name }}</td>
                                    <td>{{ attention.history?.history_code }}</td>
                                    <td>{{ attention.doctor?.person?.full_name }}</td>
                                    <td class="max-w-[280px] truncate">{{ attention.patient_story }}</td>
                                </tr>
                                <tr v-if="!attentions.data?.length">
                                    <td colspan="8" class="text-center py-8 text-white-dark">
                                        <template v-if="hayFiltrosActivos">No hay atenciones que coincidan con los filtros.</template>
                                        <template v-else>Aún no hay atenciones registradas.</template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Pagination>
            </div>
        </div>

        <ModalLarge :show="displayPrescriptionModal" :onClose="closePrescriptionModal">
            <template #title>
                Receta médica
            </template>
            <template #message>
                {{ selectedAttention?.patient?.person?.full_name || 'Paciente sin nombre' }}
            </template>
            <template #content>
                <div v-if="selectedAttention" class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded border border-gray-200 bg-white p-3 dark:border-gray-600 dark:bg-gray-800">
                            <div class="text-xs font-semibold uppercase text-white-dark">Paciente</div>
                            <div class="mt-1 font-semibold">{{ selectedAttention.patient?.person?.full_name || '-' }}</div>
                            <div class="mt-1 text-sm text-white-dark">Edad: {{ patientAge(selectedAttention) }}</div>
                        </div>
                        <div class="rounded border border-gray-200 bg-white p-3 dark:border-gray-600 dark:bg-gray-800">
                            <div class="text-xs font-semibold uppercase text-white-dark">Doctor</div>
                            <div class="mt-1 font-semibold">{{ selectedAttention.doctor?.person?.full_name || '-' }}</div>
                            <div class="mt-1 text-sm text-white-dark">{{ selectedAttention.doctor?.specialty || '-' }}</div>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <div class="mb-2 text-sm font-semibold text-primary">Terapia farmacológica</div>
                            <div v-if="selectedPharmacologicalTreatments.length" class="space-y-2">
                                <div
                                    v-for="treatment in selectedPharmacologicalTreatments"
                                    :key="treatment.id"
                                    class="rounded border border-gray-200 bg-white p-3 dark:border-gray-600 dark:bg-gray-800"
                                >
                                    <div class="font-semibold">
                                        <template v-if="treatment.pharmacological_data.active_ingredient && treatment.pharmacological_data.brand">
                                            {{ treatment.pharmacological_data.active_ingredient }} ({{ treatment.pharmacological_data.brand }})
                                        </template>
                                        <template v-else>
                                            {{ treatment.pharmacological_data.active_ingredient || treatment.pharmacological_data.brand || treatment.name || treatment.description || 'Medicamento' }}
                                        </template>
                                    </div>
                                    <div class="mt-1 text-sm text-white-dark">
                                        {{ treatment.pharmacological_data.dosage || 'Dosis no registrada' }}
                                    </div>
                                    <div v-if="treatment.pharmacological_data.frequency" class="mt-1 text-sm text-white-dark">
                                        {{ treatment.pharmacological_data.frequency }}
                                    </div>
                                </div>
                            </div>
                            <div v-else class="rounded border border-dashed border-gray-300 p-4 text-sm text-white-dark dark:border-gray-600">
                                No se indicaron medicamentos.
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 text-sm font-semibold text-primary">Indicaciones</div>
                            <div v-if="hasPrescriptionIndications || selectedAttention.non_pharmacological_indications" class="space-y-2">
                                <template v-for="treatment in selectedPharmacologicalTreatments" :key="`indication-${treatment.id}`">
                                    <div
                                        v-if="treatment.pharmacological_data.administration_indications"
                                        class="rounded border border-gray-200 bg-white p-3 dark:border-gray-600 dark:bg-gray-800"
                                    >
                                        <div class="text-sm font-semibold">
                                            {{ treatment.pharmacological_data.active_ingredient || treatment.pharmacological_data.brand || treatment.name || 'Medicamento' }}
                                        </div>
                                        <div class="mt-1 whitespace-pre-line text-sm text-white-dark">
                                            {{ treatment.pharmacological_data.administration_indications }}
                                        </div>
                                    </div>
                                </template>
                                <div
                                    v-if="selectedAttention.non_pharmacological_indications"
                                    class="rounded border border-gray-200 bg-white p-3 dark:border-gray-600 dark:bg-gray-800"
                                >
                                    <div class="text-sm font-semibold">Indicaciones no farmacológicas</div>
                                    <div class="mt-1 whitespace-pre-line text-sm text-white-dark">
                                        {{ selectedAttention.non_pharmacological_indications }}
                                    </div>
                                </div>
                            </div>
                            <div v-else class="rounded border border-dashed border-gray-300 p-4 text-sm text-white-dark dark:border-gray-600">
                                Sin indicaciones registradas.
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <template #buttons>
                <a
                    v-if="selectedAttention"
                    :href="route('heal_attentions_prescription', { id: selectedAttention.id, download: 1 })"
                    class="btn btn-primary inline-flex items-center gap-2"
                >
                    <IconFilePdf class="h-5 w-5" />
                    Ver PDF
                </a>
            </template>
        </ModalLarge>
    </AppLayout>
</template>
