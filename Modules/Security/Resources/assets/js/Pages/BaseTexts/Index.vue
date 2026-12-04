<script setup>
import { computed } from "vue";
import { Head, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/Vristo/AppLayout.vue";
import Navigation from "@/Components/vristo/layout/Navigation.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome";
import { faFloppyDisk } from "@fortawesome/free-solid-svg-icons";

const props = defineProps({
    blocks: { type: Array, default: () => [] },
    // Casillas legales del bloque F: texto, enlace y si se muestran en la web.
    options: { type: Array, default: () => [] },
    // Tipos de documento legal del CMS y la versión vigente de cada uno.
    legal_types: { type: Array, default: () => [] },
    active_versions: { type: Object, default: () => ({}) },
});

// Los bloques A a E son textos. El bloque F son las casillas legales, que tienen su
// propio formulario con texto, enlace y visibilidad.
const textBlocks = computed(() => props.blocks.filter((block) => block.code !== "F"));

// El check del bloque F decide si sus casillas se pueden configurar por curso.
const fBlock = computed(() => props.blocks.find((block) => block.code === "F") ?? null);

// Cada bloque tiene su propio formulario: se guarda uno sin tocar los demás. Además
// del texto lleva la visibilidad maestra y el permiso para configurarlo por curso.
const forms = Object.fromEntries(
    textBlocks.value.map((block) => [
        block.code,
        useForm({
            body: block.body ?? "",
            visible: Boolean(block.visible),
            allow_course_config: Boolean(block.allow_course_config),
        }),
    ])
);

// Permiso del bloque F: gobierna sus tres casillas legales.
const fForm = useForm({
    allow_course_config: Boolean(fBlock.value?.allow_course_config ?? true),
});

// Cada casilla del bloque F se guarda por separado: texto, enlace y visibilidad.
const optionForms = Object.fromEntries(
    props.options.map((option) => [
        option.key,
        useForm({
            label: option.label ?? "",
            url: option.url ?? "",
            legal_type: option.legal_type ?? "",
            visible: Boolean(option.visible),
        }),
    ])
);

const titleFor = (block) => (block.name ? `Bloque ${block.code} · ${block.name}` : `Bloque ${block.code}`);

const bodyOf = (block) => String(forms[block.code]?.body ?? "").trim();

// Versión vigente en el CMS del documento legal elegido para la casilla.
const activeVersionFor = (type) => (type ? props.active_versions?.[type] ?? null : null);

const save = (block) => {
    const form = forms[block.code];

    if (! form || form.processing) return;

    form.put(route("security_base_texts_update", block.code), {
        preserveScroll: true,
        onSuccess: () => {
            window.alertaSistema("Texto guardado", `Se guardó el bloque ${block.code}.`, "success");
        },
        onError: () => {
            window.alertaSistema(
                "No se pudo guardar",
                "Revisa el texto: no debe superar los 10.000 caracteres.",
                "error"
            );
        },
    });
};

const saveF = () => {
    if (fForm.processing) return;

    fForm.put(route("security_base_texts_update", "F"), {
        preserveScroll: true,
        onSuccess: () => {
            window.alertaSistema("Casillas guardadas", "Se guardó la configuración del bloque F.", "success");
        },
        onError: () => {
            window.alertaSistema(
                "No se pudo guardar",
                "Revisa la configuración del bloque F.",
                "error"
            );
        },
    });
};

const saveOption = (option) => {
    const form = optionForms[option.key];

    if (! form || form.processing) return;

    form.put(route("security_base_text_options_update", option.key), {
        preserveScroll: true,
        onSuccess: () => {
            window.alertaSistema("Casilla guardada", `Se guardó la casilla ${option.key}.`, "success");
        },
        onError: () => {
            window.alertaSistema(
                "No se pudo guardar",
                "Revisa el texto y el enlace de la casilla.",
                "error"
            );
        },
    });
};
</script>

<template>
    <AppLayout title="Textos base">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>

        <Navigation
            :routeModule="route('security_dashboard')"
            :titleModule="'Seguridad'"
            :data="[{ title: 'Textos base' }]"
        />

        <div class="mt-5 space-y-5">
            <div class="panel p-5">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Textos base</h2>
                <p class="mt-1 max-w-3xl text-sm text-gray-500 dark:text-gray-400">
                    Los bloques A a E son los textos que se repiten en las landings de cursos, la ficha de
                    negociación y el carrito. El bloque F son las casillas legales de la ficha. Cada bloque se
                    guarda por separado; si un texto queda vacío no se muestra en la pantalla que lo usa.
                </p>
                <div class="mt-3 rounded-md bg-primary/5 p-3 text-xs text-gray-600 dark:text-gray-300">
                    <p class="font-semibold">Cómo manda la visibilidad</p>
                    <p class="mt-1">
                        1. <strong>Visible en la web</strong>: si está desmarcado, el bloque no se ve en ningún
                        lado, aunque un curso lo tenga activo.
                    </p>
                    <p class="mt-1">
                        2. <strong>Permitir configurar en el curso</strong>: si está desmarcado, el bloque se ve
                        en todos los cursos y el check del curso se ignora.
                    </p>
                    <p class="mt-1">
                        3. En el curso, <strong>Visible en este curso</strong> manda solo si el permiso anterior
                        está marcado.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                <div v-for="block in textBlocks" :key="block.code" class="panel flex flex-col p-5">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-gray-800 dark:text-white">
                                {{ titleFor(block) }}
                            </h3>
                            <p v-if="block.place" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Se muestra en: {{ block.place }}
                            </p>
                        </div>
                        <span class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                            Bloque {{ block.code }}
                        </span>
                    </div>

                    <div class="mb-3 space-y-2 rounded-md border border-gray-200 p-3 dark:border-gray-700">
                        <label
                            :for="`visible-${block.code}`"
                            class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            <input
                                :id="`visible-${block.code}`"
                                v-model="forms[block.code].visible"
                                type="checkbox"
                                class="form-checkbox text-primary"
                            />
                            Visible en la web
                        </label>
                        <label
                            :for="`allow-${block.code}`"
                            class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300"
                        >
                            <input
                                :id="`allow-${block.code}`"
                                v-model="forms[block.code].allow_course_config"
                                type="checkbox"
                                class="form-checkbox text-primary"
                            />
                            Permitir configurar en el curso
                        </label>
                        <p v-if="! forms[block.code].visible" class="text-xs font-medium text-warning">
                            Oculto: no se muestra en ninguna pantalla ni en ningún curso.
                        </p>
                        <p v-else-if="! forms[block.code].allow_course_config" class="text-xs text-gray-500 dark:text-gray-400">
                            Se muestra en todos los cursos: el check del curso no se toma en cuenta.
                        </p>
                    </div>

                    <p
                        v-if="block.code === 'D'"
                        class="mb-3 rounded-md bg-primary/5 p-3 text-xs text-gray-600 dark:text-gray-300"
                    >
                        Marcadores disponibles: <code>{inicio}</code>, <code>{fin}</code> y <code>{sesiones}</code>.
                        Se reemplazan con los datos del curso de la negociación; si el curso no tiene el dato se
                        muestra «por confirmar».
                    </p>

                    <label :for="`texto-${block.code}`" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Texto
                    </label>
                    <textarea
                        :id="`texto-${block.code}`"
                        v-model="forms[block.code].body"
                        rows="7"
                        class="form-textarea w-full"
                        :placeholder="block.default || 'Escribe el texto del bloque'"
                    ></textarea>
                    <InputError :message="forms[block.code].errors.body" class="mt-1" />

                    <details
                        v-if="block.default && block.default.trim() !== bodyOf(block)"
                        class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                    >
                        <summary class="cursor-pointer">Ver texto de fábrica</summary>
                        <p class="mt-1 whitespace-pre-line">{{ block.default }}</p>
                    </details>

                    <p v-if="! bodyOf(block)" class="mt-2 text-xs font-medium text-warning">
                        Sin texto: este bloque no se muestra en ninguna pantalla.
                    </p>

                    <div class="mt-4 flex justify-end">
                        <button
                            type="button"
                            class="btn btn-primary"
                            :class="{ 'opacity-50': forms[block.code].processing }"
                            :disabled="forms[block.code].processing"
                            @click="save(block)"
                        >
                            <FontAwesomeIcon :icon="faFloppyDisk" class="mr-2 h-4 w-4" />
                            Guardar
                        </button>
                    </div>
                </div>

                <!-- Bloque F: casillas legales que el cliente marca en la ficha -->
                <div class="panel flex flex-col p-5 xl:col-span-2">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-gray-800 dark:text-white">
                                Bloque F · Casillas
                            </h3>
                            <p class="mt-1 max-w-3xl text-xs text-gray-500 dark:text-gray-400">
                                Son las casillas que el cliente marca en la ficha de negociación. El texto entre
                                corchetes se enlaza al documento; si una casilla no está visible no se muestra en
                                la web.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <label
                                v-if="fBlock"
                                for="allow-F"
                                class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                <input
                                    id="allow-F"
                                    v-model="fForm.allow_course_config"
                                    type="checkbox"
                                    class="form-checkbox text-primary"
                                />
                                Permitir configurar en el curso
                            </label>
                            <button
                                v-if="fBlock"
                                type="button"
                                class="btn btn-primary btn-sm"
                                :class="{ 'opacity-50': fForm.processing }"
                                :disabled="fForm.processing"
                                @click="saveF"
                            >
                                <FontAwesomeIcon :icon="faFloppyDisk" class="mr-2 h-4 w-4" />
                                Guardar permiso
                            </button>
                        </div>
                    </div>

                    <p v-if="fBlock && ! fForm.allow_course_config" class="mb-4 text-xs text-gray-500 dark:text-gray-400">
                        Las tres casillas se muestran en todos los cursos: el check del curso no se toma en cuenta.
                    </p>

                    <div class="space-y-4">
                        <div
                            v-for="option in options"
                            :key="option.key"
                            class="rounded-md border border-gray-200 p-4 dark:border-gray-700"
                        >
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                                <span class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                                    Casilla {{ option.key }}
                                </span>
                                <label
                                    :for="`visible-${option.key}`"
                                    class="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    <input
                                        :id="`visible-${option.key}`"
                                        v-model="optionForms[option.key].visible"
                                        type="checkbox"
                                        class="form-checkbox text-primary"
                                    />
                                    Visible en la web
                                </label>
                            </div>

                            <InputLabel :for="`texto-${option.key}`" value="Texto de la casilla" />
                            <TextInput
                                :id="`texto-${option.key}`"
                                v-model="optionForms[option.key].label"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="He leído y comprendido [Términos y Condiciones]."
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                El texto entre corchetes es el enlace al documento.
                            </p>
                            <InputError :message="optionForms[option.key].errors.label" class="mt-1" />

                            <InputLabel :for="`enlace-${option.key}`" value="Enlace del documento" class="mt-3" />
                            <TextInput
                                :id="`enlace-${option.key}`"
                                v-model="optionForms[option.key].url"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="/terminos-condiciones o https://..."
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Ruta del sitio (empieza con /) o URL completa (https://...).
                            </p>
                            <InputError :message="optionForms[option.key].errors.url" class="mt-1" />

                            <InputLabel :for="`legal-${option.key}`" value="Documento legal del CMS" class="mt-3" />
                            <select
                                :id="`legal-${option.key}`"
                                v-model="optionForms[option.key].legal_type"
                                class="form-select mt-1 w-full"
                            >
                                <option value="">Sin documento del CMS (solo texto y enlace)</option>
                                <option v-for="type in legal_types" :key="type.value" :value="type.value">
                                    {{ type.label }}
                                </option>
                            </select>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                De este documento se guarda la versión cuando el cliente acepta.
                                <span v-if="activeVersionFor(optionForms[option.key].legal_type)" class="font-medium">
                                    Versión vigente: v{{ activeVersionFor(optionForms[option.key].legal_type).version }} ·
                                    {{ activeVersionFor(optionForms[option.key].legal_type).title }}
                                </span>
                                <span
                                    v-else-if="optionForms[option.key].legal_type"
                                    class="font-medium text-warning"
                                >
                                    Ese documento no tiene versión activa en el CMS.
                                </span>
                            </p>
                            <InputError :message="optionForms[option.key].errors.legal_type" class="mt-1" />

                            <p v-if="! optionForms[option.key].visible" class="mt-2 text-xs font-medium text-warning">
                                Oculta: esta casilla no se muestra en la negociación.
                            </p>

                            <div class="mt-4 flex justify-end">
                                <button
                                    type="button"
                                    class="btn btn-primary"
                                    :class="{ 'opacity-50': optionForms[option.key].processing }"
                                    :disabled="optionForms[option.key].processing"
                                    @click="saveOption(option)"
                                >
                                    <FontAwesomeIcon :icon="faFloppyDisk" class="mr-2 h-4 w-4" />
                                    Guardar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
