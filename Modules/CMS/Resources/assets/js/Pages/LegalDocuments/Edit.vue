<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import LegalDocumentForm from './Partials/LegalDocumentForm.vue';

const props = defineProps({
    document: {
        type: Object,
        required: true,
    },
    types: {
        type: Object,
        default: () => ({}),
    },
    canPublish: {
        type: Boolean,
        default: false,
    },
    tiny_api_key: {
        type: String,
        default: null,
    },
});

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
</script>

<template>
    <AppLayout :title="`Editar v${document.version} - Documento legal`">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>

        <Navigation :routeModule="route('cms_dashboard')"
                    :titleModule="'CMS'"
                    :data="[
                        { title: 'Documentos legales', route: route('cms_legal_documents_list', { type: document.type }) },
                        { title: `v${document.version}` },
                    ]" />

        <div class="pt-5">
            <div class="panel mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        {{ types[document.type] }}
                    </p>
                    <p class="font-semibold text-black dark:text-white">
                        Versión v{{ document.version }}
                        <span v-if="document.is_active"
                              class="ml-2 rounded border border-emerald-400 bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-gray-700 dark:text-emerald-400">
                            Publicada en la web
                        </span>
                        <span v-else-if="document.published_at"
                              class="ml-2 rounded border border-gray-300 bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            Histórica
                        </span>
                        <span v-else
                              class="ml-2 rounded border border-amber-400 bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-gray-700 dark:text-amber-400">
                            Borrador
                        </span>
                    </p>
                </div>
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    <p>Creada por {{ document.creator?.name || '—' }} el {{ formatDate(document.created_at) }}</p>
                    <p>Última edición de {{ document.editor?.name || '—' }} el {{ formatDate(document.updated_at) }}</p>
                </div>
            </div>

            <LegalDocumentForm
                mode="edit"
                :document="document"
                :types="types"
                :can-publish="canPublish"
                :tiny_api_key="tiny_api_key"
            />
        </div>
    </AppLayout>
</template>
