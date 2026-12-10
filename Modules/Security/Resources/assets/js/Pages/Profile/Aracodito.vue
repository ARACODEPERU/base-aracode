<script setup>
    import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
    import AracoditoSettings from './Partials/AracoditoSettings.vue';
    import { Head, Link, usePage } from '@inertiajs/vue3';
    import { computed } from 'vue';

    // Aracodito solo está activo para los roles admin y Administrador.
    const page = usePage();
    const puedeUsarAracodito = computed(() =>
        (page.props?.auth?.roles || []).some((rol) =>
            ['admin', 'Administrador'].includes(typeof rol === 'string' ? rol : rol?.name)
        )
    );
</script>

<template>
    <AppLayout title="Asistente">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>

        <ul class="flex space-x-2 rtl:space-x-reverse">
            <li>
                <Link :href="route('dashboard')" class="text-primary hover:underline">Dashboard</Link>
            </li>
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Asistente</span>
            </li>
        </ul>

        <div v-if="puedeUsarAracodito" class="pt-5">
            <AracoditoSettings />
        </div>

        <div v-else class="panel mt-5 text-sm text-white-dark">
            Aracodito solo está disponible para los roles admin y Administrador.
            En tu cuenta las alertas usan el mensaje clásico.
        </div>
    </AppLayout>
</template>
