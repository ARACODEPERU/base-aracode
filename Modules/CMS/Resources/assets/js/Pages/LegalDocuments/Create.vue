<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import LegalDocumentForm from './Partials/LegalDocumentForm.vue';

defineProps({
    types: {
        type: Object,
        default: () => ({}),
    },
    selectedType: {
        type: String,
        default: 'terms',
    },
    nextVersions: {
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
</script>

<template>
    <AppLayout title="Nueva versión legal">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>

        <Navigation :routeModule="route('cms_dashboard')"
                    :titleModule="'CMS'"
                    :data="[
                        { title: 'Documentos legales', route: route('cms_legal_documents_list') },
                        { title: 'Nueva versión' },
                    ]" />

        <div class="pt-5">
            <LegalDocumentForm
                mode="create"
                :types="types"
                :selected-type="selectedType"
                :next-versions="nextVersions"
                :can-publish="canPublish"
                :tiny_api_key="tiny_api_key"
            />
        </div>
    </AppLayout>
</template>
