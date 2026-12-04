<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import Keypad from '@/Components/Keypad.vue';
import LegalSectionsBuilder from './LegalSectionsBuilder.vue';
import LegalDesignPanel from './LegalDesignPanel.vue';
import LegalDocumentPreview from './LegalDocumentPreview.vue';

const props = defineProps({
    types: {
        type: Object,
        default: () => ({}),
    },
    selectedType: {
        type: String,
        default: 'terms',
    },
    nextVersions: {
        type: Object,
        default: () => ({}),
    },
    canPublish: {
        type: Boolean,
        default: false,
    },
    tiny_api_key: {
        type: String,
        default: null,
    },
    document: {
        type: Object,
        default: null,
    },
    mode: {
        type: String,
        default: 'create',
    },
    sectionKinds: {
        type: Object,
        default: () => ({}),
    },
    accents: {
        type: Object,
        default: () => ({}),
    },
    defaultDesign: {
        type: Object,
        default: () => ({ accent: 'blue', show_index: true, hero_image: null }),
    },
    defaultSections: {
        type: Array,
        default: () => [],
    },
});

const esEdicion = computed(() => props.mode === 'edit');

// Fecha de hoy en la zona horaria del navegador (toISOString usa UTC y de
// madrugada devolvería el día anterior en Perú).
const hoyLocal = () => {
    const ahora = new Date();
    return new Date(ahora.getTime() - ahora.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
};

// Una versión guardada antes del editor por secciones no tiene bloques: se
// abre con su HTML en un bloque de texto libre para no perder el contenido.
const seccionesIniciales = () => {
    const guardadas = props.document?.sections;

    if (Array.isArray(guardadas) && guardadas.length) {
        return JSON.parse(JSON.stringify(guardadas));
    }

    if (props.document?.content) {
        return [{
            kind: 'rich_text',
            visible: true,
            title: '',
            body: props.document.content,
        }];
    }

    return JSON.parse(JSON.stringify(props.defaultSections || []));
};

const form = useForm({
    type: props.document?.type || props.selectedType,
    title: props.document?.title || '',
    // La fecha llega como ISO desde Laravel; el input date necesita Y-m-d.
    effective_from: (props.document?.effective_from || hoyLocal()).slice(0, 10),
    is_active: props.document?.is_active ?? false,
    sections: seccionesIniciales(),
    design: { ...props.defaultDesign, ...(props.document?.design || {}) },
});

const versionMostrada = computed(() => {
    if (props.document) return props.document.version;
    return props.nextVersions?.[form.type] || 1;
});

const guardar = () => {
    if (form.processing) return;

    const opciones = {
        preserveScroll: true,
        onSuccess: (page) => {
            const mensaje = page?.props?.flash?.message || 'La versión se guardó correctamente.';
            window.alertaSistema('Cambios guardados', mensaje, 'success');
        },
        onError: () => {
            window.alertaSistema(
                'Revisa los datos',
                'Hay campos obligatorios sin completar o con errores. Revisa el formulario.',
                'warning'
            );
        },
    };

    if (esEdicion.value) {
        form.put(route('cms_legal_documents_update', props.document.id), opciones);
    } else {
        form.post(route('cms_legal_documents_store'), opciones);
    }
};
</script>

<template>
    <FormSection @submitted="guardar">
        <template #title>
            {{ esEdicion ? 'Editar versión legal' : 'Nueva versión legal' }}
        </template>

        <template #description>
            Arma la página por secciones y revisa la vista previa. Así se publicará en la web; la numeración de versión se asigna automáticamente.
        </template>

        <template #form>
            <div class="col-span-6 grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1fr)_430px]">
                <div class="min-w-0 space-y-5">
                    <!-- Datos de la versión -->
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <InputLabel for="type" value="Tipo de documento *" />
                                <select id="type" v-model="form.type" class="form-select mt-1 w-full" :disabled="esEdicion">
                                    <option v-for="(label, key) in types" :key="key" :value="key">{{ label }}</option>
                                </select>
                                <p v-if="esEdicion" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    El tipo no se puede cambiar: esta versión pertenece a este documento.
                                </p>
                                <InputError :message="form.errors.type" class="mt-2" />
                            </div>

                            <div>
                                <InputLabel value="Versión" />
                                <div class="mt-1 flex h-[42px] items-center rounded-lg border border-gray-300 bg-gray-100 px-3 text-sm font-semibold text-gray-700 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200">
                                    v{{ versionMostrada }}
                                    <span class="ml-2 font-normal text-gray-500 dark:text-gray-400">Automática</span>
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <InputLabel for="title" value="Título del documento *" />
                                <TextInput
                                    id="title"
                                    v-model="form.title"
                                    type="text"
                                    class="mt-1 block w-full"
                                    maxlength="255"
                                    placeholder="Ej. Términos y Condiciones del servicio"
                                />
                                <InputError :message="form.errors.title" class="mt-2" />
                            </div>

                            <div>
                                <InputLabel for="effective_from" value="Vigente desde *" />
                                <input id="effective_from"
                                       v-model="form.effective_from"
                                       type="date"
                                       class="form-input mt-1 w-full" />
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Fecha desde la que esta versión rige para los usuarios.
                                </p>
                                <InputError :message="form.errors.effective_from" class="mt-2" />
                            </div>

                            <div>
                                <InputLabel value="Publicación" />
                                <label v-if="canPublish"
                                       class="mt-1 flex cursor-pointer items-start gap-2 rounded-lg border border-gray-200 p-3 dark:border-gray-600">
                                    <input v-model="form.is_active"
                                           type="checkbox"
                                           class="mt-0.5 h-4 w-4 rounded border-gray-300 text-blue-700 focus:ring-blue-500" />
                                    <span>
                                        <span class="block text-sm font-medium text-gray-800 dark:text-gray-100">Publicar esta versión</span>
                                        <span class="block text-xs text-gray-500 dark:text-gray-400">
                                            Al guardar quedará vigente y se desactivará la versión publicada del mismo tipo.
                                        </span>
                                    </span>
                                </label>
                                <div v-else class="mt-1 rounded-lg border border-gray-200 p-3 text-xs text-gray-500 dark:border-gray-600 dark:text-gray-400">
                                    Solo un usuario con permiso de publicación puede dejar esta versión vigente. Se guardará como borrador o histórica.
                                </div>
                                <InputError :message="form.errors.is_active" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <!-- Apariencia -->
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <LegalDesignPanel v-model="form.design" :accents="accents" />
                    </div>

                    <!-- Secciones -->
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <LegalSectionsBuilder
                            v-model="form.sections"
                            :section-kinds="sectionKinds"
                            :tiny-api-key="tiny_api_key"
                        />
                        <InputError :message="form.errors.sections" class="mt-3" />
                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                            Puedes usar títulos, listas y enlaces. Evita pegar tablas externas con estilos complejos.
                        </p>
                    </div>
                </div>

                <!-- Vista previa -->
                <div class="min-w-0">
                    <LegalDocumentPreview
                        :title="form.title"
                        :type-label="types[form.type] || 'Documento legal'"
                        :effective-from="form.effective_from"
                        :sections="form.sections"
                        :design="form.design"
                    />
                </div>
            </div>
        </template>

        <template #actions>
            <Keypad>
                <template #botones>
                    <PrimaryButton :disabled="form.processing" :class="{ 'opacity-25': form.processing }">
                        <svg v-show="form.processing"
                             aria-hidden="true"
                             role="status"
                             class="mr-2 inline h-4 w-4 animate-spin text-gray-200"
                             viewBox="0 0 100 101"
                             fill="none"
                             xmlns="http://www.w3.org/2000/svg">
                            <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor" />
                            <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8641 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2" />
                        </svg>
                        Guardar
                    </PrimaryButton>

                    <Link :href="route('cms_legal_documents_list', { type: form.type })"
                          class="btn btn-info ml-2 text-xs uppercase">
                        Ir al listado
                    </Link>
                </template>
            </Keypad>
        </template>
    </FormSection>
</template>
