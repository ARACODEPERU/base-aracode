<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/Vristo/AppLayout.vue";
import Navigation from "@/Components/vristo/layout/Navigation.vue";
import InputError from "@/Components/InputError.vue";
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome";
import { faFloppyDisk } from "@fortawesome/free-solid-svg-icons";

const props = defineProps({
    blocks: { type: Array, default: () => [] },
});

// Cada bloque tiene su propio formulario: se guarda uno sin tocar los demas.
const forms = Object.fromEntries(
    props.blocks.map((block) => [block.code, useForm({ body: block.body ?? "" })])
);

const titleFor = (block) => (block.name ? `Bloque ${block.code} · ${block.name}` : `Bloque ${block.code}`);

const bodyOf = (block) => String(forms[block.code]?.body ?? "").trim();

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
                    Son los bloques que se repiten en las landings de cursos, la ficha de negociación y el carrito.
                    Cada bloque se guarda por separado; si queda vacío no se muestra en la pantalla que lo usa.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                <div v-for="block in blocks" :key="block.code" class="panel flex flex-col p-5">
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
                        Sin texto: este bloque no se muestra en la negociación.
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
            </div>
        </div>
    </AppLayout>
</template>
