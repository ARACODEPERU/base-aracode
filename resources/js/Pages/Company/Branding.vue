<script setup>
import { computed, onBeforeUnmount, ref } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/Vristo/AppLayout.vue";
import Navigation from "@/Components/vristo/layout/Navigation.vue";
import {
    GRUPOS_PALETA,
    ROLES_PALETA,
    canalesRgb,
    paletaCompleta,
    paletaAlumno,
    variablesDePaleta,
    avisosDeContraste,
} from "@/utils/colorMarca";

/*
|--------------------------------------------------------------------------
| Configuraciones → Branding
|--------------------------------------------------------------------------
|
| Dos pestañas:
|  - Panel general: alumnos, docentes y administradores.
|  - Vista de alumno: colores exclusivos del campus del alumno; los roles que
|    no se cambian heredan la paleta general.
|
| Todo se aplica solo dentro del panel con sesión iniciada. Las vistas
| públicas (.blade.php) y el login no cambian.
*/

const props = defineProps({
    colores: {
        type: Object,
        default: () => ({}),
    },
    paleta: {
        type: Object,
        default: () => ({}),
    },
});

/** Colores de fábrica por modo y rol (los mismos de resources/css/app.css). */
const fabrica = {
    claro: Object.fromEntries(ROLES_PALETA.map((rol) => [rol.key, rol.claro])),
    oscuro: Object.fromEntries(ROLES_PALETA.map((rol) => [rol.key, rol.oscuro])),
};

const general = paletaCompleta(props.paleta || {});
const alumno = paletaAlumno(props.paleta || {});

const form = useForm({
    // `claro` y `oscuro` son el panel general; `alumno` son sus colores propios.
    brand_palette: {
        claro: { ...general.claro },
        oscuro: { ...general.oscuro },
        alumno: {
            claro: { ...alumno.claro },
            oscuro: { ...alumno.oscuro },
        },
    },
});

/** Pestaña y modo que se están editando. */
const pestana = ref("general");
const modo = ref("claro");

const aviso = computed(() => usePage().props.flash?.message ?? "");

/** Objeto de colores de la pestaña activa. */
const colores = computed(() =>
    pestana.value === "alumno" ? form.brand_palette.alumno : form.brand_palette
);

/** Colores de base de un rol: la fábrica o, en alumno, la paleta general. */
const baseDeSeccion = computed(() =>
    pestana.value === "alumno" ? general : fabrica
);

/** Variables de la paleta efectiva de la pestaña para la muestra. */
const muestra = computed(() =>
    variablesDePaleta(form.brand_palette, modo.value, pestana.value)
);

const avisosContraste = computed(() =>
    avisosDeContraste(form.brand_palette, 4.5, pestana.value)
);
const avisosDelModo = computed(() =>
    avisosContraste.value.filter((item) => item.modo === modo.value)
);
const avisosDelOtroModo = computed(() =>
    avisosContraste.value.filter((item) => item.modo !== modo.value)
);

/*
 * Búsqueda cruzada entre la vista previa y los colores.
 *
 * Clic en una zona de la muestra → se resalta y parpadea su campo 2 segundos.
 * Clic o foco en un campo → se resalta y parpadea su zona 1 segundo.
 */
const campos = ref({});
const campoResaltado = ref(null);
const muestraResaltada = ref(null);
let temporizadorCampo = null;
let temporizadorMuestra = null;

/** Lleva el campo del rol a la vista y lo marca por 2 segundos. */
const enfocarCampo = (rol) => {
    campoResaltado.value = rol;

    const campo = campos.value[rol];
    campo?.scrollIntoView?.({ behavior: "smooth", block: "center" });

    clearTimeout(temporizadorCampo);
    temporizadorCampo = setTimeout(() => {
        campoResaltado.value = null;
    }, 2000);
};

/** Marca la zona de la muestra que usa ese rol por 1 segundo. */
const destacarMuestra = (rol) => {
    muestraResaltada.value = rol;

    clearTimeout(temporizadorMuestra);
    temporizadorMuestra = setTimeout(() => {
        muestraResaltada.value = null;
    }, 1000);
};

onBeforeUnmount(() => {
    clearTimeout(temporizadorCampo);
    clearTimeout(temporizadorMuestra);
});

/** Un rol cambió respecto a su color de base. */
const personalizado = (clave) =>
    (colores.value[modo.value]?.[clave] || "").toLowerCase() !==
    (baseDeSeccion.value[modo.value][clave] || "").toLowerCase();

/** Restaura un solo rol al color de base. */
const restaurarRol = (clave) => {
    colores.value[modo.value][clave] = baseDeSeccion.value[modo.value][clave];
};

/** Restaura toda la paleta de la pestaña, en los dos modos. */
const restaurarTodo = () => {
    colores.value.claro = { ...baseDeSeccion.value.claro };
    colores.value.oscuro = { ...baseDeSeccion.value.oscuro };
};

/**
 * Guarda solo lo que difiere de la base. En la pestaña de alumno, los roles sin
 * cambio no se guardan: siguen heredando el color general.
 */
const guardar = () => {
    const diferencias = (guardados, base) => {
        const salida = {};

        for (const rol of ROLES_PALETA) {
            const valor = guardados?.[rol.key];

            if (canalesRgb(valor) && valor.toLowerCase() !== base[rol.key].toLowerCase()) {
                salida[rol.key] = valor.toLowerCase();
            }
        }

        return salida;
    };

    const claro = diferencias(form.brand_palette.claro, fabrica.claro);
    const oscuro = diferencias(form.brand_palette.oscuro, fabrica.oscuro);

    // La base del alumno es la paleta general ya guardada.
    const generalClaro = { ...fabrica.claro, ...claro };
    const generalOscuro = { ...fabrica.oscuro, ...oscuro };

    const alumnoClaro = diferencias(form.brand_palette.alumno.claro, generalClaro);
    const alumnoOscuro = diferencias(form.brand_palette.alumno.oscuro, generalOscuro);

    const paleta = { claro, oscuro };

    if (Object.keys(alumnoClaro).length || Object.keys(alumnoOscuro).length) {
        paleta.alumno = {};
        if (Object.keys(alumnoClaro).length) paleta.alumno.claro = alumnoClaro;
        if (Object.keys(alumnoOscuro).length) paleta.alumno.oscuro = alumnoOscuro;
    }

    form
        .transform(() => ({
            brand_palette: paleta,
            brand_primary: claro.primary ?? null,
        }))
        .post(route("branding_update"), { preserveScroll: true });
};
</script>

<template>
    <AppLayout title="Branding">
        <Navigation>
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Configuraciones</span>
            </li>
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Branding</span>
            </li>
        </Navigation>

        <div
            v-if="aviso"
            class="mt-5 rounded-md bg-success/10 px-4 py-3 text-sm font-semibold text-success"
        >
            {{ aviso }}
        </div>

        <!-- Pestañas -->
        <div class="mt-5 flex flex-wrap gap-2">
            <button
                v-for="opcion in [
                    { valor: 'general', texto: 'Panel general' },
                    { valor: 'alumno', texto: 'Vista de alumno' },
                ]"
                :key="opcion.valor"
                type="button"
                class="rounded-md px-4 py-2 text-sm font-semibold"
                :class="
                    pestana === opcion.valor
                        ? 'bg-primary text-white'
                        : 'bg-white text-white-dark shadow hover:text-primary dark:bg-[#0e1726]'
                "
                @click="pestana = opcion.valor"
            >
                {{ opcion.texto }}
            </button>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-5 2xl:grid-cols-3">
            <!-- Colores -->
            <div class="panel 2xl:col-span-2">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h5 class="mb-1 text-lg font-semibold dark:text-white-light">
                            {{ pestana === "alumno" ? "Colores del alumno" : "Colores del panel" }}
                        </h5>
                        <p class="text-sm text-white-dark">
                            {{
                                pestana === "alumno"
                                    ? "Solo se aplican al campus del alumno. Lo que no cambies hereda el panel general."
                                    : "Se aplican a botones, enlaces, textos, tarjetas, menú, encabezado y pie de todos los roles."
                            }}
                        </p>
                    </div>

                    <div class="flex rounded-md border border-[#ebedf2] p-1 dark:border-[#191e3a]">
                        <button
                            v-for="opcion in [
                                { valor: 'claro', texto: 'Claro' },
                                { valor: 'oscuro', texto: 'Oscuro' },
                            ]"
                            :key="opcion.valor"
                            type="button"
                            class="rounded px-3 py-1 text-sm font-semibold"
                            :class="
                                modo === opcion.valor
                                    ? 'bg-primary text-white'
                                    : 'text-white-dark hover:text-primary'
                            "
                            @click="modo = opcion.valor"
                        >
                            {{ opcion.texto }}
                        </button>
                    </div>
                </div>

                <div class="mt-5 space-y-6">
                    <div v-for="grupo in GRUPOS_PALETA" :key="grupo.titulo">
                        <h6 class="mb-3 text-sm font-bold uppercase tracking-wide text-white-dark">
                            {{ grupo.titulo }}
                        </h6>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div
                                v-for="rol in grupo.roles"
                                :key="rol.key"
                                :ref="(el) => (campos[rol.key] = el)"
                                :class="{ 'campo-destacado': campoResaltado === rol.key }"
                            >
                                <div class="mb-1 flex items-center justify-between gap-2">
                                    <label
                                        class="text-sm font-semibold"
                                        :for="`${rol.key}-${modo}`"
                                    >
                                        {{ rol.label }}
                                    </label>
                                    <button
                                        v-if="personalizado(rol.key)"
                                        type="button"
                                        class="text-[11px] font-semibold text-primary hover:underline"
                                        @click="restaurarRol(rol.key)"
                                    >
                                        Restaurar
                                    </button>
                                </div>

                                <div class="flex items-center gap-2">
                                    <input
                                        :id="`${rol.key}-${modo}`"
                                        v-model="colores[modo][rol.key]"
                                        type="color"
                                        class="h-9 w-11 cursor-pointer rounded border border-[#ebedf2] bg-white p-1 dark:border-[#191e3a] dark:bg-[#0e1726]"
                                        @focus="destacarMuestra(rol.key)"
                                    />
                                    <input
                                        :value="colores[modo][rol.key]"
                                        type="text"
                                        class="form-input"
                                        maxlength="7"
                                        spellcheck="false"
                                        @focus="destacarMuestra(rol.key)"
                                        @input="colores[modo][rol.key] = $event.target.value.toLowerCase()"
                                    />
                                </div>

                                <p
                                    v-if="!canalesRgb(colores[modo][rol.key])"
                                    class="mt-1 text-xs font-semibold text-danger"
                                >
                                    Escribe un color en formato #RRGGBB.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <button
                        type="button"
                        class="btn btn-primary"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="guardar"
                    >
                        Guardar colores
                    </button>
                    <button type="button" class="btn btn-outline-primary" @click="restaurarTodo">
                        {{ pestana === "alumno" ? "Volver a heredar del panel general" : "Restaurar todo de fábrica" }}
                    </button>
                </div>

                <p v-if="form.errors.brand_palette" class="mt-3 text-sm font-semibold text-danger">
                    {{ form.errors.brand_palette }}
                </p>
            </div>

            <!-- Vista previa y avisos -->
            <div class="space-y-5">
                <div class="panel">
                    <h5 class="mb-1 text-lg font-semibold dark:text-white-light">
                        Vista previa
                    </h5>
                    <p class="mb-2 text-sm text-white-dark">
                        Así se verá {{ pestana === "alumno" ? "el campus del alumno" : "el panel" }}
                        en modo {{ modo }}. Cambia un color y la muestra se actualiza al instante.
                        El banner es el encabezado de color de pantallas como Testimonios.
                    </p>
                    <p class="mb-4 text-xs font-semibold text-primary">
                        Toca una zona de la muestra para encontrar su color, o toca un
                        color para ver dónde se usa.
                    </p>

                    <div
                        class="cursor-pointer overflow-hidden rounded-lg border"
                        title="Fondo del contenido"
                        @click.self="enfocarCampo('bg')"
                        :style="{
                            ...muestra,
                            backgroundColor: 'var(--brand-bg)',
                            borderColor: 'var(--brand-border)',
                            color: 'var(--brand-body)',
                        }"
                    >
                        <div
                            class="flex items-center justify-between px-3 py-2 text-xs font-bold"
                            title="Encabezado"
                            :class="{ 'muestra-destacada': muestraResaltada === 'headerBg' }"
                            :style="{
                                backgroundColor: 'var(--brand-header-bg)',
                                color: 'var(--brand-header-text)',
                            }"
                            @click.stop="enfocarCampo('headerBg')"
                        >
                            <span
                                title="Texto del encabezado"
                                :class="{ 'muestra-destacada': muestraResaltada === 'headerText' }"
                                @click.stop="enfocarCampo('headerText')"
                            >
                                CPA Academy
                            </span>
                            <span>{{ pestana === "alumno" ? "Campus" : "Panel" }}</span>
                        </div>

                        <div
                            class="px-3 pt-3"
                            title="Banner del campus"
                            @click.self="enfocarCampo('bannerFrom')"
                        >
                            <div
                                class="rounded-md px-3 py-3 text-[11px] font-bold"
                                title="Banner de inicio (color inicial)"
                                :class="{ 'muestra-destacada': muestraResaltada === 'bannerFrom' }"
                                :style="{
                                    backgroundImage:
                                        'linear-gradient(to right, var(--brand-banner-from), var(--brand-banner-to))',
                                    color: 'var(--brand-button-text)',
                                }"
                                @click.stop="enfocarCampo('bannerFrom')"
                            >
                                <span
                                    title="Banner de inicio (color final)"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'bannerTo' }"
                                    @click.stop="enfocarCampo('bannerTo')"
                                >
                                    Banner del campus: Testimonios, Cursos y más
                                </span>
                            </div>
                        </div>

                        <div class="flex gap-2 p-2" title="Fondo del contenido" @click.self="enfocarCampo('bg')">
                            <div
                                class="w-24 shrink-0 space-y-1 rounded-md p-2 text-[11px]"
                                title="Fondo del menú"
                                :class="{ 'muestra-destacada': muestraResaltada === 'sidebarBg' }"
                                :style="{
                                    backgroundColor: 'var(--brand-sidebar-bg)',
                                    color: 'var(--brand-sidebar-text)',
                                }"
                                @click.self="enfocarCampo('sidebarBg')"
                            >
                                <div
                                    class="font-semibold"
                                    title="Texto del menú"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'sidebarText' }"
                                    @click.stop="enfocarCampo('sidebarText')"
                                >
                                    Menú
                                </div>
                                <div
                                    class="rounded px-1 py-0.5"
                                    title="Texto del menú"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'sidebarText' }"
                                    @click.stop="enfocarCampo('sidebarText')"
                                >
                                    Inicio
                                </div>
                                <div
                                    class="rounded px-1 py-0.5 font-semibold"
                                    title="Ítem activo del menú"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'sidebarActiveBg' }"
                                    :style="{
                                        backgroundColor: 'var(--brand-sidebar-active-bg)',
                                        color: 'var(--brand-sidebar-active-text)',
                                    }"
                                    @click.stop="enfocarCampo('sidebarActiveBg')"
                                >
                                    Mis cursos
                                </div>
                                <div
                                    class="rounded px-1 py-0.5"
                                    title="Texto del menú"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'sidebarText' }"
                                    @click.stop="enfocarCampo('sidebarText')"
                                >
                                    Cursos
                                </div>
                                <div class="mt-1 flex justify-center">
                                    <span
                                        class="flex h-6 w-6 items-center justify-center rounded-md text-[10px] font-bold"
                                        title="Icono de módulo activo"
                                        :class="{ 'muestra-destacada': muestraResaltada === 'sidebarModuleActiveBg' }"
                                        :style="{
                                            backgroundColor: 'var(--brand-sidebar-module-active-bg)',
                                            color: 'var(--brand-sidebar-module-active-text)',
                                        }"
                                        @click.stop="enfocarCampo('sidebarModuleActiveBg')"
                                    >
                                        ★
                                    </span>
                                </div>
                            </div>

                            <div
                                class="flex-1 space-y-2 rounded-md border p-3"
                                title="Fondo de tarjeta"
                                :class="{ 'muestra-destacada': muestraResaltada === 'card' }"
                                :style="{
                                    backgroundColor: 'var(--brand-card)',
                                    borderColor: 'var(--brand-border)',
                                    color: 'var(--brand-body)',
                                }"
                                @click.self="enfocarCampo('card')"
                            >
                                <div
                                    class="text-sm font-bold"
                                    title="Encabezados"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'heading' }"
                                    :style="{ color: 'var(--brand-heading)' }"
                                    @click.stop="enfocarCampo('heading')"
                                >
                                    Título de la tarjeta
                                </div>
                                <p
                                    class="text-[11px]"
                                    title="Texto normal"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'body' }"
                                    @click.stop="enfocarCampo('body')"
                                >
                                    Texto normal dentro de una tarjeta del panel.
                                </p>
                                <p
                                    class="text-[11px]"
                                    title="Texto secundario"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'muted' }"
                                    :style="{ color: 'var(--brand-muted)' }"
                                    @click.stop="enfocarCampo('muted')"
                                >
                                    Texto secundario de ayuda.
                                </p>
                                <p
                                    class="text-[11px] font-semibold"
                                    title="Enlaces"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'link' }"
                                    @click.stop="enfocarCampo('link')"
                                >
                                    <span :style="{ color: 'var(--brand-link)' }">Enlace de ejemplo</span>
                                </p>
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    <span
                                        class="rounded px-2 py-1 text-[10px] font-semibold"
                                        title="Botones principales"
                                        :class="{ 'muestra-destacada': muestraResaltada === 'primary' }"
                                        :style="{
                                            backgroundColor: 'var(--brand-primary)',
                                            color: 'var(--brand-button-text)',
                                        }"
                                        @click.self="enfocarCampo('primary')"
                                    >
                                        <span
                                            title="Texto de botones principales"
                                            :class="{ 'muestra-destacada': muestraResaltada === 'buttonText' }"
                                            @click.stop="enfocarCampo('buttonText')"
                                        >
                                            Guardar
                                        </span>
                                    </span>
                                    <span
                                        class="rounded px-2 py-1 text-[10px] font-semibold"
                                        title="Botones secundarios"
                                        :class="{ 'muestra-destacada': muestraResaltada === 'secondary' }"
                                        :style="{
                                            backgroundColor: 'var(--brand-secondary)',
                                            color: 'var(--brand-secondary-text)',
                                        }"
                                        @click.self="enfocarCampo('secondary')"
                                    >
                                        <span
                                            title="Texto de botones secundarios"
                                            :class="{ 'muestra-destacada': muestraResaltada === 'secondaryText' }"
                                            @click.stop="enfocarCampo('secondaryText')"
                                        >
                                            Cancelar
                                        </span>
                                    </span>
                                </div>

                                <div
                                    class="rounded border px-2 py-1 text-[10px]"
                                    title="Fondo de campos"
                                    :class="{ 'muestra-destacada': muestraResaltada === 'inputBg' }"
                                    :style="{
                                        backgroundColor: 'var(--brand-input-bg)',
                                        borderColor: 'var(--brand-border)',
                                        color: 'var(--brand-input-text)',
                                    }"
                                    @click.self="enfocarCampo('inputBg')"
                                >
                                    <span
                                        title="Texto de los campos"
                                        :class="{ 'muestra-destacada': muestraResaltada === 'inputText' }"
                                        @click.stop="enfocarCampo('inputText')"
                                    >
                                        Nombre del campo
                                    </span>
                                </div>

                                <div class="overflow-hidden rounded border" :style="{ borderColor: 'var(--brand-border)' }">
                                    <div
                                        class="grid grid-cols-2 gap-1 px-2 py-1 text-[10px] font-semibold"
                                        title="Fondo de cabecera de tabla"
                                        :class="{ 'muestra-destacada': muestraResaltada === 'tableHeaderBg' }"
                                        :style="{
                                            backgroundColor: 'var(--brand-table-header-bg)',
                                            color: 'var(--brand-heading)',
                                        }"
                                        @click.stop="enfocarCampo('tableHeaderBg')"
                                    >
                                        <span>Nombre</span>
                                        <span>Total</span>
                                    </div>
                                    <div
                                        class="grid grid-cols-2 gap-1 px-2 py-1 text-[10px]"
                                        title="Fondo de tablas"
                                        :class="{ 'muestra-destacada': muestraResaltada === 'tableBg' }"
                                        :style="{
                                            backgroundColor: 'var(--brand-table-bg)',
                                            color: 'var(--brand-body)',
                                        }"
                                        @click.stop="enfocarCampo('tableBg')"
                                    >
                                        <span>Servicio</span>
                                        <span>S/ 100</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="px-3 py-2 text-[10px]"
                            title="Pie de página"
                            :class="{ 'muestra-destacada': muestraResaltada === 'footerBg' }"
                            :style="{
                                backgroundColor: 'var(--brand-footer-bg)',
                                color: 'var(--brand-footer-text)',
                            }"
                            @click.stop="enfocarCampo('footerBg')"
                        >
                            © {{ new Date().getFullYear() }} CPA Academy
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <h5 class="mb-1 text-lg font-semibold dark:text-white-light">
                        Avisos de contraste
                    </h5>
                    <p class="mb-3 text-sm text-white-dark">
                        El texto debe tener un contraste de 4.5 o más para leerse
                        bien.
                    </p>

                    <div
                        v-if="!avisosDelModo.length"
                        class="rounded-md bg-success/10 px-3 py-2 text-sm font-semibold text-success"
                    >
                        Todo se lee bien en modo {{ modo }}.
                    </div>

                    <ul v-else class="space-y-2">
                        <li
                            v-for="item in avisosDelModo"
                            :key="`${item.modo}-${item.nombre}`"
                            class="rounded-md bg-warning/10 px-3 py-2 text-sm text-warning"
                        >
                            <span class="font-semibold">{{ item.nombre }}</span>:
                            contraste {{ item.relacion }}. Sube la diferencia entre
                            el texto y el fondo.
                        </li>
                    </ul>

                    <p
                        v-if="avisosDelOtroModo.length"
                        class="mt-3 text-xs font-semibold text-white-dark"
                    >
                        Hay {{ avisosDelOtroModo.length }} aviso(s) en el otro modo.
                        Cambia a ese modo para verlos.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
