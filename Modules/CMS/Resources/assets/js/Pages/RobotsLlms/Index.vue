<script setup>
/**
 * CMS > LLMs / Robots.
 *
 * Edita public/robots.txt y public/llms.txt como texto plano. Cada pestana
 * guarda su propio archivo. El editor tiene numeracion de lineas a la
 * izquierda, como en Visual Studio Code.
 */
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Swal2 from 'sweetalert2';
import { faFileLines, faFloppyDisk, faRotateLeft } from '@fortawesome/free-solid-svg-icons';

const props = defineProps({
    files: {
        type: Object,
        required: true,
    },
    appUrl: {
        type: String,
        default: '',
    },
});

const tab = ref('llms');

const original = ref({
    llms: props.files.llms?.content ?? '',
    robots: props.files.robots?.content ?? '',
});

const form = useForm({
    content: original.value.llms,
});

const textarea = ref(null);
// Desplazamiento vertical del texto, para mover los números con el contenido.
const scrollTop = ref(0);

const current = computed(() => props.files[tab.value] ?? {});
const dirty = computed(() => form.content !== original.value[tab.value]);

const lineCount = computed(() => form.content.split('\n').length);
const lines = computed(() => Array.from({ length: Math.max(lineCount.value, 1) }, (_, i) => i + 1));

const changeTab = (name) => {
    if (name === tab.value) return;

    if (dirty.value && !window.confirm('Hay cambios sin guardar en este archivo. ¿Descartarlos?')) {
        return;
    }

    tab.value = name;
    form.content = original.value[name];
    form.clearErrors();
    if (textarea.value) textarea.value.scrollTop = 0;
    scrollTop.value = 0;
};

const syncScroll = () => {
    scrollTop.value = textarea.value ? textarea.value.scrollTop : 0;
};

// Tab inserta espacios en vez de cambiar el foco.
const insertTab = (event) => {
    event.preventDefault();
    const el = event.target;
    const start = el.selectionStart;
    const end = el.selectionEnd;
    form.content = form.content.slice(0, start) + '  ' + form.content.slice(end);
    requestAnimationFrame(() => {
        el.selectionStart = el.selectionEnd = start + 2;
    });
};

const discard = () => {
    form.content = original.value[tab.value];
    form.clearErrors();
};

const save = () => {
    form.put(route('cms_robots_llms_update', tab.value), {
        preserveScroll: true,
        onSuccess: () => {
            original.value[tab.value] = form.content;
            props.files[tab.value].exists = true;
            props.files[tab.value].content = form.content;
            Swal2.fire({
                icon: 'success',
                title: 'Guardado',
                text: current.value.name + ' se guardó correctamente.',
                timer: 2000,
                showConfirmButton: false,
            });
        },
        onError: () => {
            Swal2.fire({
                icon: 'error',
                title: 'No se pudo guardar',
                text: Object.values(form.errors)[0] || 'Revisa los datos.',
            });
        },
    });
};
</script>

<template>
    <AppLayout title="LLMs / Robots">
        <Navigation :routeModule="route('cms_dashboard')" :titleModule="'CMS'">
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>LLMs / Robots</span>
            </li>
        </Navigation>

        <div class="mt-5">
            <div class="flex items-center justify-between flex-wrap gap-4 mb-6">
                <div class="flex items-center gap-3">
                    <div class="flex items-center justify-center bg-blue-100 dark:bg-blue-900 rounded-full w-10 h-10">
                        <font-awesome-icon :icon="faFileLines" class="text-blue-600 dark:text-blue-400" />
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 dark:text-white">LLMs / Robots</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            URL base: {{ appUrl }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="flex items-center gap-2 px-4 py-2.5 border border-gray-300 text-gray-700 font-medium text-xs leading-tight uppercase rounded hover:bg-gray-100 disabled:opacity-40"
                        :disabled="!dirty"
                        @click="discard"
                    >
                        <font-awesome-icon :icon="faRotateLeft" />
                        Descartar
                    </button>
                    <button
                        type="button"
                        class="flex items-center gap-2 px-6 py-2.5 bg-blue-900 text-white font-medium text-xs leading-tight uppercase rounded shadow-md hover:bg-blue-700 disabled:opacity-40"
                        :disabled="form.processing || !current.editable"
                        @click="save"
                    >
                        <font-awesome-icon :icon="faFloppyDisk" />
                        {{ form.processing ? 'Guardando...' : 'Guardar' }}
                    </button>
                </div>
            </div>

            <!-- Pestanas de archivo -->
            <div class="flex items-center gap-1 border-b border-gray-200 dark:border-gray-700 mb-4">
                <button
                    v-for="name in ['llms', 'robots']"
                    :key="name"
                    type="button"
                    class="-mb-px px-4 py-2 text-sm font-medium border-b-2 flex items-center gap-2"
                    :class="tab === name
                        ? 'border-blue-600 text-blue-700 dark:text-blue-400'
                        : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                    @click="changeTab(name)"
                >
                    <font-awesome-icon :icon="faFileLines" />
                    {{ files[name].name }}
                    <span
                        class="text-[10px] font-medium px-2 py-0.5 rounded"
                        :class="files[name].exists
                            ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300'
                            : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300'"
                    >
                        {{ files[name].exists ? 'Existe' : 'No existe' }}
                    </span>
                </button>
            </div>

            <!-- Estado del archivo -->
            <div class="panel mb-4">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 p-4 text-sm text-gray-600 dark:text-gray-300">
                    <span>
                        Archivo:
                        <code class="bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">{{ current.name }}</code>
                        en <code class="bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">public/</code>
                    </span>
                    <span v-if="current.exists">Última modificación: {{ current.updated_at }}</span>
                    <span v-if="!current.exists" class="text-yellow-700 dark:text-yellow-400">
                        El archivo no existe. Al guardar se creará.
                    </span>
                    <span v-if="!current.editable" class="text-red-600 dark:text-red-400">
                        El archivo no tiene permisos de escritura. Asigna permisos a la carpeta public/.
                    </span>
                    <a
                        :href="appUrl.replace(/\/$/, '') + '/' + current.name"
                        target="_blank"
                        rel="noopener"
                        class="text-blue-600 hover:underline dark:text-blue-400"
                    >
                        Ver en el sitio
                    </a>
                </div>
            </div>

            <!-- Editor con numeracion de lineas -->
            <div class="panel p-0 overflow-hidden">
                <div class="flex bg-gray-900" :style="{ height: '70vh' }">
                    <div class="select-none overflow-hidden text-right text-gray-500 bg-gray-800 py-3 px-3 font-mono text-xs leading-6 min-w-[3.5rem] h-full shrink-0">
                        <div :style="{ transform: `translateY(-${scrollTop}px)` }">
                            <div v-for="n in lines" :key="n" class="leading-6">{{ n }}</div>
                        </div>
                    </div>
                    <textarea
                        ref="textarea"
                        v-model="form.content"
                        wrap="off"
                        spellcheck="false"
                        autocomplete="off"
                        autocapitalize="off"
                        class="flex-1 min-w-0 h-full bg-gray-900 text-gray-100 p-3 font-mono text-xs leading-6 border-0 focus:ring-0 resize-none overflow-auto whitespace-pre"
                        :style="{ tabSize: 2 }"
                        @scroll="syncScroll"
                        @keydown.tab="insertTab"
                    ></textarea>
                </div>
                <div class="flex items-center justify-between px-4 py-2 bg-gray-100 dark:bg-gray-700 text-xs text-gray-500 dark:text-gray-300">
                    <span>{{ lineCount }} línea(s) · {{ form.content.length }} caracteres</span>
                    <span v-if="dirty" class="text-yellow-700 dark:text-yellow-400">Cambios sin guardar</span>
                    <span v-else>Sin cambios</span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
