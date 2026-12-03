<script setup>
import { ref } from 'vue';
import {
    faArrowDown,
    faArrowUp,
    faChevronDown,
    faChevronUp,
    faEye,
    faEyeSlash,
    faPlus,
    faTrashAlt,
} from '@fortawesome/free-solid-svg-icons';
import RichTextEditor from './RichTextEditor.vue';

/**
 * Constructor de la página legal: una lista ordenada de bloques.
 *
 * El usuario agrega, reordena, oculta y elimina secciones; cada una guarda
 * solo los campos de su tipo. El editor de texto se monta únicamente en la
 * sección abierta para no cargar un TinyMCE por cada cláusula.
 */
const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    sectionKinds: {
        type: Object,
        default: () => ({}),
    },
    tinyApiKey: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['update:modelValue']);

const abierta = ref(0);
const tipoNuevo = ref('legal_sections');

const etiqueta = (kind) => props.sectionKinds?.[kind]?.label || kind;
const descripcion = (kind) => props.sectionKinds?.[kind]?.description || '';
const esLista = (kind) => ['highlights', 'legal_sections', 'cards', 'contact'].includes(kind);

const itemVacio = (kind) => {
    if (kind === 'highlights') return { value: '', label: '', body: '' };
    if (kind === 'legal_sections') return { title: '', body: '' };
    if (kind === 'cards') return { title: '', body: '', link: '' };
    return { label: '', value: '', link: '' };
};

const seccionVacia = (kind) => {
    const base = { kind, visible: true, title: '', body: '' };

    if (kind === 'hero') return { ...base, eyebrow: '', date_text: '' };
    if (kind === 'notice') return { ...base, tone: 'info' };
    if (kind === 'cta') return { ...base, button_text: 'Ver más', button_link: '' };
    if (esLista(kind)) return { ...base, items: [itemVacio(kind)] };

    return base;
};

const actualizar = (lista) => emit('update:modelValue', lista);

const alternar = (indice) => {
    abierta.value = abierta.value === indice ? null : indice;
};

const agregar = () => {
    const nuevoIndice = (props.modelValue || []).length;
    actualizar([...(props.modelValue || []), seccionVacia(tipoNuevo.value)]);
    abierta.value = nuevoIndice;
};

const eliminar = (indice) => {
    const copia = [...(props.modelValue || [])];
    copia.splice(indice, 1);
    actualizar(copia);
    abierta.value = null;
};

const mover = (indice, delta) => {
    const destino = indice + delta;
    const copia = [...(props.modelValue || [])];

    if (destino < 0 || destino >= copia.length) return;

    const [bloque] = copia.splice(indice, 1);
    copia.splice(destino, 0, bloque);
    actualizar(copia);
    abierta.value = destino;
};

const alternarVisibilidad = (seccion) => {
    seccion.visible = seccion.visible === false;
};

const agregarItem = (seccion) => {
    seccion.items = [...(seccion.items || []), itemVacio(seccion.kind)];
};

const quitarItem = (seccion, indice) => {
    const copia = [...(seccion.items || [])];
    copia.splice(indice, 1);
    seccion.items = copia;
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-black dark:text-white">Secciones de la página</h3>
                <p class="mt-1 max-w-xl text-xs text-gray-500 dark:text-gray-400">
                    Arma la página como la verá el visitante. Cada bloque se muestra en el orden de esta lista.
                </p>
            </div>
        </div>

        <div v-if="!modelValue.length"
             class="rounded-lg border border-dashed border-gray-300 p-4 text-center text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">
            La página está vacía. Agrega una cabecera, tus cláusulas o un bloque de texto.
        </div>

        <div v-for="(seccion, indice) in modelValue"
             :key="indice"
             class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900/40">
            <div class="flex flex-wrap items-center gap-2 px-3 py-2.5">
                <span class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-600 dark:bg-gray-700 dark:text-gray-200">
                    {{ indice + 1 }}
                </span>

                <button type="button" class="min-w-0 flex-1 text-left" @click="alternar(indice)">
                    <span class="block text-sm font-semibold text-gray-800 dark:text-gray-100"
                          :class="{ 'opacity-50': seccion.visible === false }">
                        {{ etiqueta(seccion.kind) }}
                    </span>
                    <span class="block truncate text-xs text-gray-500 dark:text-gray-400">
                        {{ seccion.title || seccion.eyebrow || 'Sin título' }}
                    </span>
                </button>

                <div class="flex items-center gap-1">
                    <button type="button"
                            class="rounded p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700"
                            :title="seccion.visible === false ? 'Mostrar en la web' : 'Ocultar en la web'"
                            @click="alternarVisibilidad(seccion)">
                        <font-awesome-icon :icon="seccion.visible === false ? faEyeSlash : faEye" />
                    </button>
                    <button type="button"
                            class="rounded p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700 disabled:opacity-30 dark:text-gray-400 dark:hover:bg-gray-700"
                            title="Subir sección"
                            :disabled="indice === 0"
                            @click="mover(indice, -1)">
                        <font-awesome-icon :icon="faArrowUp" />
                    </button>
                    <button type="button"
                            class="rounded p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700 disabled:opacity-30 dark:text-gray-400 dark:hover:bg-gray-700"
                            title="Bajar sección"
                            :disabled="indice === modelValue.length - 1"
                            @click="mover(indice, 1)">
                        <font-awesome-icon :icon="faArrowDown" />
                    </button>
                    <button type="button"
                            class="rounded p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700"
                            :title="abierta === indice ? 'Cerrar sección' : 'Editar sección'"
                            @click="alternar(indice)">
                        <font-awesome-icon :icon="abierta === indice ? faChevronUp : faChevronDown" />
                    </button>
                    <button type="button"
                            class="rounded p-1.5 text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/30"
                            title="Eliminar sección"
                            @click="eliminar(indice)">
                        <font-awesome-icon :icon="faTrashAlt" />
                    </button>
                </div>
            </div>

            <div v-if="abierta === indice" class="space-y-4 border-t border-gray-200 px-3 py-4 dark:border-gray-700">
                <!-- Cabecera -->
                <div v-if="seccion.kind === 'hero'" class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Antetítulo</label>
                        <input v-model="seccion.eyebrow" type="text" maxlength="120" class="form-input mt-1 w-full" placeholder="Términos y Condiciones" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Título de la página</label>
                        <input v-model="seccion.title" type="text" maxlength="180" class="form-input mt-1 w-full" placeholder="Términos y Condiciones" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Línea de fecha</label>
                        <input v-model="seccion.date_text" type="text" maxlength="120" class="form-input mt-1 w-full" placeholder="Última actualización: 6 de octubre de 2026" />
                        <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Si lo dejas vacío se muestra la fecha «Vigente desde» del documento.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Bajada</label>
                        <textarea v-model="seccion.body" rows="3" class="form-input mt-1 w-full" placeholder="Texto introductorio que aparece bajo el título."></textarea>
                    </div>
                </div>

                <!-- Aviso -->
                <template v-else-if="seccion.kind === 'notice'">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Título</label>
                            <input v-model="seccion.title" type="text" maxlength="180" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Tono</label>
                            <select v-model="seccion.tone" class="form-select mt-1 w-full">
                                <option value="info">Informativo</option>
                                <option value="warning">Advertencia</option>
                                <option value="success">Confirmación</option>
                            </select>
                        </div>
                    </div>
                    <RichTextEditor v-model="seccion.body" :api-key="tinyApiKey" :height="180" />
                </template>

                <!-- Texto libre -->
                <template v-else-if="seccion.kind === 'rich_text'">
                    <div>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Título (opcional)</label>
                        <input v-model="seccion.title" type="text" maxlength="180" class="form-input mt-1 w-full" />
                    </div>
                    <RichTextEditor v-model="seccion.body" :api-key="tinyApiKey" :height="260" />
                </template>

                <!-- Llamado a la acción -->
                <template v-else-if="seccion.kind === 'cta'">
                    <div>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Título</label>
                        <input v-model="seccion.title" type="text" maxlength="180" class="form-input mt-1 w-full" />
                    </div>
                    <div>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Texto</label>
                        <textarea v-model="seccion.body" rows="2" class="form-input mt-1 w-full"></textarea>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Texto del botón</label>
                            <input v-model="seccion.button_text" type="text" maxlength="60" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Enlace del botón</label>
                            <input v-model="seccion.button_link" type="text" maxlength="500" class="form-input mt-1 w-full" placeholder="https://... o /contacto" />
                        </div>
                    </div>
                </template>

                <!-- Bloques con lista de elementos -->
                <template v-else>
                    <div>
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Título del bloque (opcional)</label>
                        <input v-model="seccion.title"
                               type="text"
                               maxlength="180"
                               class="form-input mt-1 w-full"
                               :placeholder="seccion.kind === 'highlights' ? 'Información clave de los términos' : 'Título de la sección'" />
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Elementos</span>
                        </div>

                        <div v-for="(item, indiceItem) in seccion.items"
                             :key="indiceItem"
                             class="rounded-lg border border-dashed border-gray-300 p-3 dark:border-gray-600">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                    {{ seccion.kind === 'legal_sections' ? 'Cláusula' : 'Elemento' }} {{ indiceItem + 1 }}
                                </span>
                                <button type="button"
                                        class="rounded p-1 text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/30"
                                        title="Quitar elemento"
                                        @click="quitarItem(seccion, indiceItem)">
                                    <font-awesome-icon :icon="faTrashAlt" />
                                </button>
                            </div>

                            <!-- Datos destacados -->
                            <template v-if="seccion.kind === 'highlights'">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Cifra o dato</label>
                                        <input v-model="item.value" type="text" maxlength="30" class="form-input mt-1 w-full" placeholder="9" />
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Etiqueta</label>
                                        <input v-model="item.label" type="text" maxlength="120" class="form-input mt-1 w-full" placeholder="Secciones clave" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Descripción (opcional)</label>
                                        <input v-model="item.body" type="text" class="form-input mt-1 w-full" />
                                    </div>
                                </div>
                            </template>

                            <!-- Cláusulas numeradas -->
                            <template v-else-if="seccion.kind === 'legal_sections'">
                                <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Título de la cláusula</label>
                                <input v-model="item.title" type="text" maxlength="180" class="form-input mt-1 w-full" placeholder="ALCANCE Y SERVICIOS" />
                                <div class="mt-3">
                                    <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Texto</label>
                                    <div class="mt-1">
                                        <RichTextEditor v-model="item.body" :api-key="tinyApiKey" :height="180" />
                                    </div>
                                </div>
                            </template>

                            <!-- Tarjetas -->
                            <template v-else-if="seccion.kind === 'cards'">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Título</label>
                                        <input v-model="item.title" type="text" maxlength="180" class="form-input mt-1 w-full" />
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Enlace (opcional)</label>
                                        <input v-model="item.link" type="text" maxlength="500" class="form-input mt-1 w-full" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Texto</label>
                                        <textarea v-model="item.body" rows="2" class="form-input mt-1 w-full"></textarea>
                                    </div>
                                </div>
                            </template>

                            <!-- Contacto -->
                            <template v-else>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Etiqueta</label>
                                        <input v-model="item.label" type="text" maxlength="120" class="form-input mt-1 w-full" placeholder="Correo" />
                                    </div>
                                    <div>
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Valor</label>
                                        <input v-model="item.value" type="text" maxlength="180" class="form-input mt-1 w-full" placeholder="contacto@empresa.com" />
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="text-xs font-medium text-gray-600 dark:text-gray-300">Enlace (opcional)</label>
                                        <input v-model="item.link" type="text" maxlength="500" class="form-input mt-1 w-full" placeholder="mailto:contacto@empresa.com" />
                                    </div>
                                </div>
                            </template>
                        </div>

                        <button type="button"
                                class="inline-flex w-full items-center justify-center gap-1 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700"
                                @click="agregarItem(seccion)">
                            <font-awesome-icon :icon="faPlus" /> Agregar elemento
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- El selector y el botón viven al final: al agregar muchos bloques
             no hay que subir toda la lista para añadir el siguiente. -->
        <div class="rounded-xl border border-dashed border-gray-300 p-3 dark:border-gray-600">
            <div class="flex flex-wrap items-center gap-2">
                <select v-model="tipoNuevo" class="form-select text-sm" aria-label="Tipo de sección a agregar">
                    <option v-for="(config, key) in sectionKinds" :key="key" :value="key">{{ config.label }}</option>
                </select>
                <button type="button"
                        class="btn btn-primary inline-flex items-center gap-2 text-xs uppercase"
                        @click="agregar">
                    <font-awesome-icon :icon="faPlus" />
                    Agregar sección
                </button>
            </div>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ descripcion(tipoNuevo) }}</p>
        </div>
    </div>
</template>
