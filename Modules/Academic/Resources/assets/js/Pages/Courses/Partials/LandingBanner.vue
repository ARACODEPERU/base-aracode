<script setup>

import { ref, computed, watch } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import Swal from 'sweetalert2';
import IconLoader from '@/Components/vristo/icon/icon-loader.vue';
import InputError from '@/Components/InputError.vue';
import IconSave from "@/Components/vristo/icon/icon-save.vue";


const props = defineProps({
    course: {
        type: Object,
        default: () => ({}),
    },
    landing: {
        type: Object,
        default: () => ({}),
    },
    languageOptions: {
        type: Object,
        default: () => ({}),
    },
});


const formBanner = useForm({
    banner_start_date: props.landing.banner_start_date || '',
    banner_end_date: props.landing.banner_end_date || '',
    banner_duration: props.landing.banner_duration || 0,
    sessions_count: props.course.sessions_count ?? '',
    banner_language: props.landing.banner_language || 'es',
    banner_video_link: props.landing.banner_video_link || '',
});

const calculatedDuration = computed(() => {
    if (formBanner.banner_start_date && formBanner.banner_end_date) {
        const start = new Date(formBanner.banner_start_date);
        const end = new Date(formBanner.banner_end_date);
        const diffTime = end - start;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
        return diffDays > 0 ? diffDays : 0;
    }
    return 0;
});

watch(calculatedDuration, (newVal) => {
    formBanner.banner_duration = newVal;
});

const saveBannerSettings = () => {
    formBanner.put(route('aca_courses_landing_update_banner', props.course.id),{
        errorBag: 'saveBannerSettings',
        preserveScroll: true,
        onSuccess: () => {
            Swal.fire({
                icon: 'success',
                title: 'Éxito',
                text: 'Sección Banner guardada correctamente',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
        },
    });
};

</script>
<template>
    <div class="mb-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white flex items-center">
            <svg class="mr-2 text-blue-600 w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                <path fill="currentColor" d="M64 32C28.7 32 0 60.7 0 96L0 416c0 35.3 28.7 64 64 64l320 0c35.3 0 64-28.7 64-64l0-320c0-35.3-28.7-64-64-64L64 32zm64 80a48 48 0 1 1 0 96 48 48 0 1 1 0-96zM272 224c8.4 0 16.1 4.4 20.5 11.5l88 144c4.5 7.4 4.7 16.7 .5 24.3S368.7 416 360 416L88 416c-8.9 0-17.2-5-21.3-12.9s-3.5-17.5 1.6-24.8l56-80c4.5-6.4 11.8-10.2 19.7-10.2s15.2 3.8 19.7 10.2l26.4 37.8 61.4-100.5c4.4-7.1 12.1-11.5 20.5-11.5z"/>
            </svg>
            Sección Banner
        </h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Configura la información principal que se mostrará en el banner de la landing page.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Información del Curso (Solo lectura) -->
        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h4 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider flex items-center">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-blue-100 text-blue-600 dark:bg-blue-900/50 dark:text-blue-400 mr-2">
                        ℹ️
                    </span>
                    Información del Curso
                </h4>
                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">
                    🔒 Solo lectura
                </span>
            </div>

            <!-- Nota importante -->
            <div class="mb-4 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg">
                <p class="text-xs text-amber-800 dark:text-amber-200">
                    <strong>📝 Nota:</strong> Esta información se sincroniza automáticamente desde el curso.
                    Para modificar estos datos, ve a <strong class="text-blue-600 dark:text-blue-400">Cursos → Editar</strong> y actualiza la información del curso allí.
                </p>
                <div class="mt-2">
                    <Link
                        :href="route('aca_courses_edit', course.id)"
                        class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300"
                    >
                        <i class="fa fa-external-link"></i>
                        Ir a editar curso
                    </Link>
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Categoría</label>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="inline-flex items-center px-3 py-2 rounded-md text-sm font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                            {{ course.category?.description || 'Sin categoría' }}
                        </span>
                        <i class="fa fa-check-circle text-green-500" title="Del curso"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Título del Curso</label>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="text-gray-900 dark:text-white font-medium">{{ course.description }}</span>
                        <i class="fa fa-check-circle text-green-500" title="Del curso"></i>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Imagen</label>
                    <div class="mt-2">
                        <div v-if="course.image" class="relative inline-block">
                            <img
                                :src="'/storage/' + course.image"
                                :alt="course.description"
                                class="h-32 w-48 object-cover rounded-lg border-2 border-gray-200 dark:border-gray-600"
                            >
                            <span class="absolute -top-2 -right-2 bg-green-500 text-white text-xs px-2 py-1 rounded-full">
                                <i class="fa fa-check"></i> Del curso
                            </span>
                        </div>
                        <span v-else class="text-gray-400 text-sm">Sin imagen</span>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Modalidad</label>
                    <div class="mt-1 flex items-center gap-2">
                        <span class="inline-flex items-center px-3 py-2 rounded-md text-sm font-medium bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400">
                            {{ course.modality?.description || 'Sin modalidad' }}
                        </span>
                        <i class="fa fa-check-circle text-green-500" title="Del curso"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Configuración de Landing (Editable) -->
        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                <h4 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4 flex items-center">
                    <i class="fa fa-cog mr-2"></i>
                    Configuración de Landing
                </h4>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Fecha de Inicio <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="date"
                            v-model="formBanner.banner_start_date"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                        >
                        <InputError :message="formBanner.errors.banner_start_date" class="mt-2" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Fecha de Fin <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="date"
                            v-model="formBanner.banner_end_date"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                        >
                        <InputError :message="formBanner.errors.banner_end_date" class="mt-2" />
                    </div>

                    <div class="col-span-2">
                        <label for="banner_sessions_count" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            N° de Sesiones en vivo
                        </label>
                        <input
                            id="banner_sessions_count"
                            type="number"
                            min="0"
                            step="1"
                            v-model="formBanner.sessions_count"
                            placeholder="Ej: 12"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                        >
                        <p class="mt-1 text-xs text-gray-500">Se sincroniza con el campo de Editar Curso.</p>
                        <InputError :message="formBanner.errors.sessions_count" class="mt-2" />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Duración (días)
                        </label>
                        <div class="mt-1 flex items-center gap-2">
                            <span class="inline-flex items-center px-4 py-2 rounded-md text-sm font-bold bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">
                                {{ calculatedDuration }} días
                            </span>
                            <span class="text-xs text-gray-500">Calculado automáticamente</span>
                        </div>
                        <InputError :message="formBanner.errors.banner_duration" class="mt-2" />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Idioma <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="formBanner.banner_language"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                        >
                            <option v-for="(label, value) in languageOptions" :key="value" :value="value">
                                {{ label }}
                            </option>
                        </select>
                        <InputError :message="formBanner.errors.banner_language" class="mt-2" />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Link de Video (YouTube/Iframe)
                        </label>
                        <textarea
                            v-model="formBanner.banner_video_link"
                            rows="4"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                            placeholder="Pega el enlace de YouTube o el código iframe..."
                        ></textarea>
                        <p class="mt-1 text-xs text-gray-500">Ejemplo: https://www.youtube.com/embed/... o &lt;iframe...&lt;/iframe&gt;</p>
                        <InputError :message="formBanner.errors.banner_video_link" class="mt-2" />
                    </div>
                </div>
            </div>
            <!-- Save Button (Solo para Banner) -->
            <div class="flex justify-end">
                <button
                    @click="saveBannerSettings"
                    :disabled="formBanner.processing"
                    :class="{ 'opacity-25': formBanner.processing }"
                    class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <IconLoader v-if="formBanner.processing" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" />
                    <IconSave v-else class="mr-2" />
                    {{ formBanner.processing ? 'Guardando...' : 'Guardar Sección Banner' }}
                </button>
            </div>
        </div>

    </div>
</template>
