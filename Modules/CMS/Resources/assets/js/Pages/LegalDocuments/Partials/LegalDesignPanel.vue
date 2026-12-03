<script setup>
import { computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';

/**
 * Apariencia global de la página legal: color de acento, índice de
 * contenidos e imagen de cabecera. Se aplica a todos los bloques.
 */
const props = defineProps({
    modelValue: {
        type: Object,
        default: () => ({}),
    },
    accents: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(['update:modelValue']);

const diseno = computed(() => props.modelValue || {});

const colorClase = {
    blue: 'bg-blue-700',
    indigo: 'bg-indigo-700',
    emerald: 'bg-emerald-700',
    violet: 'bg-violet-700',
    rose: 'bg-rose-700',
    amber: 'bg-amber-600',
};

const actualizar = (cambio) => emit('update:modelValue', { ...diseno.value, ...cambio });
</script>

<template>
    <div class="space-y-4">
        <div>
            <h3 class="text-base font-semibold text-black dark:text-white">Diseño de la página</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                El color y estas opciones se aplican a todos los bloques. Cada documento puede tener su propio estilo.
            </p>
        </div>

        <div>
            <InputLabel value="Color de acento" />
            <div class="mt-2 flex flex-wrap gap-2">
                <button v-for="(label, key) in accents"
                        :key="key"
                        type="button"
                        class="flex items-center gap-2 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition"
                        :class="(diseno.accent || 'blue') === key
                            ? 'border-gray-900 text-gray-900 dark:border-white dark:text-white'
                            : 'border-gray-300 text-gray-600 hover:border-gray-400 dark:border-gray-600 dark:text-gray-300'"
                        :aria-pressed="(diseno.accent || 'blue') === key"
                        @click="actualizar({ accent: key })">
                    <span class="h-3.5 w-3.5 rounded-full" :class="colorClase[key]"></span>
                    {{ label }}
                </button>
            </div>
        </div>

        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-gray-200 p-3 dark:border-gray-600">
            <input :checked="diseno.show_index !== false"
                   type="checkbox"
                   class="mt-0.5 h-4 w-4 rounded border-gray-300 text-blue-700 focus:ring-blue-500"
                   @change="actualizar({ show_index: $event.target.checked })" />
            <span>
                <span class="block text-sm font-medium text-gray-800 dark:text-gray-100">Mostrar índice de contenidos</span>
                <span class="block text-xs text-gray-500 dark:text-gray-400">
                    Lista los títulos de las secciones numeradas al inicio de la página.
                </span>
            </span>
        </label>

        <div>
            <InputLabel for="hero_image" value="Imagen de cabecera (opcional)" />
            <input id="hero_image"
                   :value="diseno.hero_image || ''"
                   type="url"
                   maxlength="500"
                   class="form-input mt-1 w-full"
                   placeholder="https://.../imagen.jpg"
                   @input="actualizar({ hero_image: $event.target.value })" />
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Se muestra debajo del título. Déjala vacía para usar solo el color de acento.
            </p>
        </div>
    </div>
</template>
