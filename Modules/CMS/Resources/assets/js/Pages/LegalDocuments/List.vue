<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import Keypad from '@/Components/Keypad.vue';
import Pagination from '@/Components/Pagination.vue';
import {
    faFileContract,
    faFileShield,
    faCookieBite,
    faScaleBalanced,
    faBookOpen,
    faRotateLeft,
    faPlus,
    faPenToSquare,
    faClone,
    faBullhorn,
    faTrashAlt,
    faSearch,
    faCircleCheck,
    faTriangleExclamation,
} from '@fortawesome/free-solid-svg-icons';

const props = defineProps({
    documents: {
        type: Object,
        default: () => ({ data: [] }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    selectedType: {
        type: String,
        default: 'terms',
    },
    types: {
        type: Object,
        default: () => ({}),
    },
    counts: {
        type: Object,
        default: () => ({}),
    },
    activeVersions: {
        type: Object,
        default: () => ({}),
    },
});

const busqueda = ref(props.filters.search || '');
const procesando = ref(false);

const versionVigente = computed(() => props.activeVersions?.[props.selectedType] || null);

// Icono de cada pestaña según el tipo de documento legal.
const iconoTipo = (tipo) => {
    if (tipo === 'refunds') return faRotateLeft;
    if (tipo === 'privacy') return faFileShield;
    if (tipo === 'cookies') return faCookieBite;
    if (tipo === 'legal_notice') return faScaleBalanced;
    if (tipo === 'complaints_book') return faBookOpen;
    return faFileContract;
};

const irATipo = (tipo) => {
    router.get(route('cms_legal_documents_list'), { type: tipo }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const buscar = () => {
    router.get(route('cms_legal_documents_list'), {
        type: props.selectedType,
        search: busqueda.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const formatDate = (value) => {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '—';
    return new Intl.DateTimeFormat('es-PE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(date);
};

const formatDateTime = (value) => {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '—';
    return new Intl.DateTimeFormat('es-PE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

const estadoTexto = (document) => {
    if (document.is_active) return 'Publicada';
    return document.published_at ? 'Histórica' : 'Borrador';
};

const estadoClase = (document) => {
    if (document.is_active) {
        return 'bg-emerald-100 text-emerald-800 border-emerald-400 dark:bg-gray-700 dark:text-emerald-400';
    }
    if (document.published_at) {
        return 'bg-gray-100 text-gray-700 border-gray-300 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600';
    }
    return 'bg-amber-100 text-amber-800 border-amber-400 dark:bg-gray-700 dark:text-amber-400';
};

/**
 * Confirmación con proceso asíncrono: la alerta no se cierra hasta que el
 * backend responde. Aracodito mantiene su loader; SweetAlert2 usa preConfirm.
 */
const confirmarConProceso = async ({ title, text, icon, confirmButtonText, loadingText, successTitle, proceso }) => {
    if (procesando.value) return;
    procesando.value = true;

    try {
        const result = await window.alertaSistema(title, text, icon, {
            duration: 0,
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: 'Cancelar',
            loadingText,
            showLoaderOnConfirm: true,
            onConfirm: proceso,
            preConfirm: proceso,
        });

        if (!result?.isConfirmed) return;

        router.reload({ only: ['documents', 'counts', 'activeVersions', 'filters'] });

        // Aracodito ya mostró el resultado en su burbuja.
        if (window.alertaSistema.enAracodito?.()) return;

        window.alertaSistema(
            successTitle,
            result.value?.message || 'La operación se completó correctamente.',
            'success'
        );
    } finally {
        procesando.value = false;
    }
};

const publicar = (document) => confirmarConProceso({
    title: 'Publicar versión',
    text: `La versión v${document.version} quedará vigente para «${props.types[document.type]}» y se desactivará la versión publicada actualmente.`,
    icon: 'question',
    confirmButtonText: 'Sí, publicar',
    loadingText: 'Publicando la versión...',
    successTitle: 'Versión publicada',
    proceso: async () => {
        const { data } = await axios.post(route('cms_legal_documents_activate', document.id));
        if (!data?.success) throw new Error(data?.message || 'No se pudo publicar la versión.');
        return { message: data.message, type: 'success' };
    },
});

const clonar = (document) => confirmarConProceso({
    title: 'Crear nueva versión',
    text: `Se copiará la versión v${document.version} de «${props.types[document.type]}» en una versión nueva con la fecha de hoy. La copia queda como borrador hasta que la publiques.`,
    icon: 'question',
    confirmButtonText: 'Sí, clonar',
    loadingText: 'Creando la nueva versión...',
    successTitle: 'Versión creada',
    proceso: async () => {
        const { data } = await axios.post(route('cms_legal_documents_duplicate', document.id));
        if (!data?.success) throw new Error(data?.message || 'No se pudo clonar la versión.');
        return { message: data.message, type: 'success' };
    },
});

const eliminar = (document) => confirmarConProceso({
    title: 'Eliminar versión',
    text: `Se eliminará la versión v${document.version} de «${props.types[document.type]}». Esta acción no se puede deshacer.`,
    icon: 'warning',
    confirmButtonText: 'Sí, eliminar',
    loadingText: 'Eliminando la versión...',
    successTitle: 'Versión eliminada',
    proceso: async () => {
        const { data } = await axios.delete(route('cms_legal_documents_destroy', document.id));
        if (!data?.success) throw new Error(data?.message || 'No se pudo eliminar la versión.');
        return { message: data.message, type: 'success' };
    },
});
</script>

<template>
    <AppLayout title="Documentos Legales">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>

        <Navigation :routeModule="route('cms_dashboard')" :titleModule="'CMS'">
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Documentos Legales</span>
            </li>
        </Navigation>

        <div class="pt-5">
            <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
                <div>
                    <h2 class="text-xl font-semibold text-black dark:text-white">Documentos legales</h2>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
                        Versiones de los textos legales que se publican en la web. Vigente y visible solo puede haber una versión por tipo.
                    </p>
                </div>
                <Keypad>
                    <template #botones>
                        <Link v-can="'cms_documentos_legales_nuevo'"
                              :href="route('cms_legal_documents_create', { type: selectedType })"
                              class="btn btn-primary inline-flex items-center gap-2 text-xs uppercase">
                            <font-awesome-icon :icon="faPlus" />
                            Nueva versión
                        </Link>
                    </template>
                </Keypad>
            </div>

            <!-- Pestañas por tipo de documento -->
            <div class="mb-4 flex flex-wrap gap-2">
                <button v-for="(label, key) in types"
                        :key="key"
                        type="button"
                        @click="irATipo(key)"
                        class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-left text-sm font-semibold transition"
                        :class="key === selectedType
                            ? 'border-blue-900 bg-blue-900 text-white'
                            : 'border-gray-300 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'">
                    <font-awesome-icon :icon="iconoTipo(key)" />
                    <span>{{ label }}</span>
                    <span class="inline-flex min-w-[22px] items-center justify-center rounded-full px-1.5 text-xs font-bold"
                          :class="key === selectedType
                              ? 'bg-white/20 text-white'
                              : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'">
                        {{ counts[key] || 0 }}
                    </span>
                </button>
            </div>

            <!-- Versión vigente del tipo seleccionado -->
            <div v-if="versionVigente"
                 class="panel mb-4 border border-emerald-300 bg-emerald-50/60 dark:border-emerald-700 dark:bg-emerald-900/10">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                        <font-awesome-icon :icon="faCircleCheck" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                            Versión vigente en la web
                        </p>
                        <p class="mt-0.5 font-semibold text-black dark:text-white">
                            v{{ versionVigente.version }} · {{ versionVigente.title }}
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            Vigente desde el {{ formatDate(versionVigente.effective_from) }}
                            <span v-if="versionVigente.published_at"> · publicada el {{ formatDateTime(versionVigente.published_at) }}</span>
                        </p>
                    </div>
                </div>
            </div>
            <div v-else
                 class="panel mb-4 border border-amber-300 bg-amber-50/60 dark:border-amber-700 dark:bg-amber-900/10">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                        <font-awesome-icon :icon="faTriangleExclamation" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-300">
                            Sin versión publicada
                        </p>
                        <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-300">
                            Ninguna versión de «{{ types[selectedType] }}» está vigente. Crea una versión, revísala y publícala.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Búsqueda -->
            <div class="panel mb-4">
                <form class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" @submit.prevent="buscar">
                    <div class="relative w-full sm:max-w-md">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                            <font-awesome-icon :icon="faSearch" />
                        </span>
                        <input v-model="busqueda"
                               type="text"
                               class="form-input w-full pl-10"
                               placeholder="Buscar por título"
                               aria-label="Buscar por título" />
                    </div>
                    <button type="submit" class="btn btn-primary text-xs uppercase">Buscar</button>
                </form>
            </div>

            <!-- Tabla de versiones -->
            <div class="panel overflow-hidden p-0">
                <Pagination :data="documents">
                    <div class="table-responsive">
                        <table class="table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Versión</th>
                                    <th>Título</th>
                                    <th>Vigente desde</th>
                                    <th>Publicada</th>
                                    <th>Estado</th>
                                    <th>Creada por</th>
                                    <th>Última edición</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="document in documents.data" :key="document.id">
                                    <td>
                                        <span class="inline-flex items-center rounded-md border border-blue-300 bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-800 dark:border-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                            v{{ document.version }}
                                        </span>
                                    </td>
                                    <td class="max-w-xs">
                                        <span class="block font-medium">{{ document.title }}</span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ types[document.type] }}</span>
                                    </td>
                                    <td class="whitespace-nowrap">{{ formatDate(document.effective_from) }}</td>
                                    <td class="whitespace-nowrap">{{ document.published_at ? formatDateTime(document.published_at) : '—' }}</td>
                                    <td>
                                        <span class="rounded border px-2.5 py-0.5 text-xs font-medium" :class="estadoClase(document)">
                                            {{ estadoTexto(document) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="block">{{ document.creator?.name || '—' }}</span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ formatDate(document.created_at) }}</span>
                                    </td>
                                    <td>
                                        <span class="block">{{ document.editor?.name || '—' }}</span>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ formatDateTime(document.updated_at) }}</span>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap items-center justify-center gap-1">
                                            <Link v-can="'cms_documentos_legales_editar'"
                                                  :href="route('cms_legal_documents_edit', document.id)"
                                                  title="Editar contenido"
                                                  class="inline-flex items-center rounded-full bg-indigo-600 p-2.5 text-sm text-white hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-300">
                                                <font-awesome-icon :icon="faPenToSquare" />
                                            </Link>

                                            <button v-can="'cms_documentos_legales_nuevo'"
                                                    type="button"
                                                    title="Clonar como nueva versión"
                                                    :disabled="procesando"
                                                    @click="clonar(document)"
                                                    class="inline-flex items-center rounded-full bg-sky-600 p-2.5 text-sm text-white hover:bg-sky-700 focus:outline-none focus:ring-4 focus:ring-sky-300 disabled:opacity-50">
                                                <font-awesome-icon :icon="faClone" />
                                            </button>

                                            <button v-if="!document.is_active"
                                                    v-can="'cms_documentos_legales_publicar'"
                                                    type="button"
                                                    title="Publicar esta versión"
                                                    :disabled="procesando"
                                                    @click="publicar(document)"
                                                    class="inline-flex items-center rounded-full bg-emerald-600 p-2.5 text-sm text-white hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-300 disabled:opacity-50">
                                                <font-awesome-icon :icon="faBullhorn" />
                                            </button>

                                            <button v-if="!document.is_active && !document.published_at"
                                                    v-can="'cms_documentos_legales_eliminar'"
                                                    type="button"
                                                    title="Eliminar versión"
                                                    :disabled="procesando"
                                                    @click="eliminar(document)"
                                                    class="inline-flex items-center rounded-full bg-red-700 p-2.5 text-sm text-white hover:bg-red-800 focus:outline-none focus:ring-4 focus:ring-red-300 disabled:opacity-50">
                                                <font-awesome-icon :icon="faTrashAlt" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <tr v-if="!documents.data.length">
                                    <td colspan="8">
                                        <div class="m-2 rounded-lg bg-gray-50 p-4 text-center text-sm text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                            No hay versiones para «{{ types[selectedType] }}». Crea la primera con el botón «Nueva versión».
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Pagination>
            </div>
        </div>
    </AppLayout>
</template>
