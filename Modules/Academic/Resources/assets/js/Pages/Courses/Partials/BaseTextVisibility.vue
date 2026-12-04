<script setup>
import { computed } from "vue";

const props = defineProps({
    // Visibilidad guardada del curso, indexada por bloque o casilla.
    modelValue: { type: Object, default: () => ({}) },
    // Configuración de Textos base: qué se puede configurar y el valor actual.
    settings: { type: Object, default: () => ({}) },
});

const emit = defineEmits(["update:modelValue"]);

const blocks = computed(() => props.settings.blocks ?? []);

const options = computed(() => props.settings.options ?? []);

const fAllowsCourseConfig = computed(() => props.settings.f?.allow_course_config !== false);

const isChecked = (key) => props.modelValue?.[key] !== false;

const update = (key, checked) => {
    emit("update:modelValue", { ...props.modelValue, [key]: Boolean(checked) });
};

// Motivo por el que un bloque no se puede configurar en este curso.
const notes = {
    sin_texto: "Sin texto en Textos base: no se muestra en ningún lado.",
    oculto: "Oculto en Textos base: no se verá en ningún curso.",
    todos: "Se muestra en todos los cursos (Textos base no permite configurarlo).",
};

const noteFor = (item) => notes[item.note] ?? null;

// Nombre del bloque con el que se reconoce en la pantalla de Textos base.
const blockTitle = (block) => (block.name ? `Bloque ${block.code} · ${block.name}` : `Bloque ${block.code}`);
</script>

<template>
    <div class="col-span-6">
        <div class="panel p-5">
            <div class="mb-3">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white">Textos base en este curso</h3>
                <p class="mt-1 max-w-3xl text-xs text-gray-500 dark:text-gray-400">
                    Marca los bloques que se verán con este curso en la ficha de negociación. Esta configuración
                    solo aplica a la ficha cuando la negociación es solo de este curso; con dos o más cursos manda
                    Configuraciones → Textos base. Textos base siempre manda: un bloque oculto ahí no se verá en
                    ningún curso, y si no permite configurarlo se verá en todos.
                </p>
            </div>

            <div class="space-y-2">
                <div
                    v-for="block in blocks"
                    :key="block.code"
                    class="flex flex-wrap items-start justify-between gap-3 rounded-md border border-gray-200 p-3 dark:border-gray-700"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 dark:text-white">{{ blockTitle(block) }}</p>
                        <p v-if="block.place" class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ block.place }}</p>
                    </div>

                    <label
                        v-if="block.editable"
                        :for="`base-text-course-${block.code}`"
                        class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
                    >
                        <input
                            :id="`base-text-course-${block.code}`"
                            type="checkbox"
                            class="form-checkbox text-primary"
                            :checked="isChecked(block.code)"
                            @change="update(block.code, $event.target.checked)"
                        />
                        Visible en este curso
                    </label>
                    <p v-else-if="noteFor(block)" class="max-w-xs text-xs font-medium text-warning">
                        {{ noteFor(block) }}
                    </p>
                </div>
            </div>

            <div class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-700">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white">Bloque F · Casillas legales</h3>
                <p class="mt-1 max-w-3xl text-xs text-gray-500 dark:text-gray-400">
                    Son las casillas que el cliente marca antes de pagar. Se configuran una por una cuando Textos base
                    permite configurar el bloque F.
                </p>

                <p v-if="! fAllowsCourseConfig" class="mt-3 text-xs font-medium text-warning">
                    Se muestran en todos los cursos (Textos base no permite configurarlas en el curso).
                </p>

                <div v-else class="mt-3 space-y-2">
                    <div
                        v-for="option in options"
                        :key="option.key"
                        class="flex flex-wrap items-start justify-between gap-3 rounded-md border border-gray-200 p-3 dark:border-gray-700"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-800 dark:text-white">Casilla {{ option.key }}</p>
                            <p v-if="option.label" class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ option.label }}</p>
                        </div>

                        <label
                            v-if="option.editable"
                            :for="`base-text-course-${option.key}`"
                            class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
                        >
                            <input
                                :id="`base-text-course-${option.key}`"
                                type="checkbox"
                                class="form-checkbox text-primary"
                                :checked="isChecked(option.key)"
                                @change="update(option.key, $event.target.checked)"
                            />
                            Visible en este curso
                        </label>
                        <p v-else-if="noteFor(option)" class="max-w-xs text-xs font-medium text-warning">
                            {{ noteFor(option) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
