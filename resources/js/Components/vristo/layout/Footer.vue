<script setup>
    // El Libro de Reclamaciones debe estar accesible también dentro del panel
    // (alumnos y personal). Ziggy resuelve la ruta; si no la conoce, el enlace
    // cae al respaldo para no romper el render del pie.
    const complaintsBookUrl = (() => {
        try {
            return route('complaints_book');
        } catch (error) {
            return '/complaints-book';
        }
    })();
</script>

<template>
    <div class="app-footer brand-footer dark:text-white-dark text-center ltr:sm:text-left rtl:sm:text-right p-6 pt-0 mt-auto">
        © {{ new Date().getFullYear() }}. {{ $page.props.company.name }} All rights reserved.
        <a
            :href="complaintsBookUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="text-primary hover:underline ltr:ml-2 rtl:mr-2"
        >
            Libro de Reclamaciones
        </a>
    </div>
</template>
