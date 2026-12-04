<script setup>
import AppLayout from "@/Layouts/Vristo/AppLayout.vue";
import EditForm from './Partials/EditForm.vue';
import { Link } from '@inertiajs/vue3';
import Navigation from '@/Components/vristo/layout/Navigation.vue';

const props = defineProps({
    course: {
        type: Object,
        default: () => ({}),
    },
    modalities: {
        type: Object,
        default: () => ({}),
    },
    categories: {
        type: Object,
        default: () => ({}),
    },
    types: {
        type: Object,
        default: () => ({}),
    },
    sectors: {
        type: Object,
        default: () => ({}),
    },
    P000018: {
        type: Boolean,
        default: false,
    },
    // Visibilidad de los textos base guardada para este curso.
    base_text_settings: {
        type: Object,
        default: () => ({}),
    }
});

</script>

<template>
    <AppLayout title="Editar Curso">
        <Navigation :routeModule="route('aca_dashboard')" :titleModule="'Académico'"
            :data="[
                {route: route('aca_courses_list'), title: 'Cursos'},
                {title: 'Editar'}
            ]"
        />
        <div class="pt-5">
            <EditForm
                :course="course"
                :modalities="modalities"
                :categories="categories"
                :types="types"
                :sectors="sectors"
                :P000018="P000018"
                :base_text_settings="base_text_settings"
            />
        </div>
    </AppLayout>
</template>
