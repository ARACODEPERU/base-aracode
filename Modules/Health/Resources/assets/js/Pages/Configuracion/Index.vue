<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import { faCircleInfo } from '@fortawesome/free-solid-svg-icons';

const props = defineProps({
    provider: { type: String, default: 'openai' },
    openai: { type: Object, default: () => ({}) },
    deepseek: { type: Object, default: () => ({}) },
    warning_seconds: { type: Number, default: 10 },
});

// Se guardan las claves con su propio formulario para no mezclarlas.
const form = reactive({
    provider: props.provider === 'deepseek' ? 'deepseek' : 'openai',
    openai_api_key: '',
    openai_model: props.openai?.model || '',
    deepseek_api_key: '',
    deepseek_model: props.deepseek?.model || '',
    deepseek_base_url: props.deepseek?.base_url || '',
});

const guardando = ref(false);

const openAiListo = computed(() => Boolean(props.openai?.has_key));
const deepSeekListo = computed(() => Boolean(props.deepseek?.has_key));

const guardar = async () => {
    if (guardando.value) {
        return;
    }

    guardando.value = true;

    try {
        const { data } = await axios.post(route('heal_ai_configuration_update'), { ...form });

        window.alertaSistema('Configuración guardada', data.message, 'success');
        form.openai_api_key = '';
        form.deepseek_api_key = '';
        router.reload({ only: ['provider', 'openai', 'deepseek'] });
    } catch (error) {
        const errores = error.response?.data?.errors || {};
        const primero = Object.values(errores).flat()[0];

        window.alertaSistema(
            'No se pudo guardar',
            primero || error.response?.data?.message || 'Revisa los datos e intenta nuevamente.',
            'error'
        );
    } finally {
        guardando.value = false;
    }
};
</script>

<template>
    <AppLayout title="Configuración IA">
        <Head title="Configuración IA">
            <meta name="aracodito-view" content="new" />
        </Head>

        <Navigation :routeModule="route('health_dashboard')" :titleModule="'Salud'">
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Configuración IA</span>
            </li>
        </Navigation>

        <div class="mt-5 space-y-5">
            <div class="panel flex items-start gap-3 border-l-4 border-info p-4 text-sm text-gray-600 dark:text-gray-300">
                <font-awesome-icon :icon="faCircleInfo" class="mt-1 shrink-0 text-info" />
                <p>
                    Estas son las mismas claves del sistema (parámetros IA). Un cambio aquí se ve al instante en
                    Parámetros y en IA → Configuración. Una clave ya guardada no se vuelve a mostrar; deja el campo
                    vacío para conservarla.
                </p>
            </div>

            <form class="space-y-5" @submit.prevent="guardar">
                <!-- Proveedor del dictado -->
                <div class="panel">
                    <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                        <h2 class="text-lg font-semibold">IA del dictado por voz</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Elige el proveedor que transcribe y ordena lo que dicta el doctor en la atención.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2">
                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition"
                            :class="form.provider === 'openai'
                                ? 'border-primary bg-primary/5'
                                : 'border-gray-200 dark:border-gray-700'"
                        >
                            <input v-model="form.provider" type="radio" value="openai" class="form-radio mt-1" />
                            <span class="text-sm">
                                <span class="block font-semibold">OpenAI</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">
                                    Transcripción con {{ openai.transcription_model }} y modelo de texto {{ openai.model }}.
                                    Graba hasta {{ openai.max_seconds }} segundos.
                                </span>
                                <span
                                    class="mt-1 inline-block text-xs font-semibold"
                                    :class="openAiListo ? 'text-success' : 'text-danger'"
                                >
                                    {{ openAiListo ? 'API Key configurada' : 'Falta la API Key (IA-00001)' }}
                                </span>
                            </span>
                        </label>

                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition"
                            :class="form.provider === 'deepseek'
                                ? 'border-primary bg-primary/5'
                                : 'border-gray-200 dark:border-gray-700'"
                        >
                            <input v-model="form.provider" type="radio" value="deepseek" class="form-radio mt-1" />
                            <span class="text-sm">
                                <span class="block font-semibold">DeepSeek</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">
                                    Graba en Ogg Opus y ordena con {{ deepseek.model }}. Graba hasta
                                    {{ deepseek.max_seconds }} segundos.
                                </span>
                                <span
                                    class="mt-1 inline-block text-xs font-semibold"
                                    :class="deepSeekListo ? 'text-success' : 'text-danger'"
                                >
                                    {{ deepSeekListo ? 'API Key configurada' : 'Falta la API Key (IA-00021)' }}
                                </span>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- OpenAI -->
                <div class="panel">
                    <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                        <h2 class="text-lg font-semibold">OpenAI</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Parámetros IA-00001 (clave) y IA-00005 (modelo de texto).
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium">API Key</label>
                            <input
                                v-model="form.openai_api_key"
                                type="password"
                                class="form-input w-full"
                                autocomplete="new-password"
                                :placeholder="openAiListo ? '•••••••• (guardada)' : 'sk-...'"
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Se guarda en el parámetro IA-00001.
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">Modelo de texto</label>
                            <input
                                v-model="form.openai_model"
                                type="text"
                                class="form-input w-full"
                                placeholder="gpt-4.1-mini"
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Parámetro IA-00005. La transcripción usa {{ openai.transcription_model }}.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- DeepSeek -->
                <div class="panel">
                    <div class="border-b border-gray-200 p-5 dark:border-gray-700">
                        <h2 class="text-lg font-semibold">DeepSeek</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Parámetros IA-00021 (clave), IA-00022 (modelo) e IA-00023 (URL base).
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium">API Key</label>
                            <input
                                v-model="form.deepseek_api_key"
                                type="password"
                                class="form-input w-full"
                                autocomplete="new-password"
                                :placeholder="deepSeekListo ? '•••••••• (guardada)' : 'sk-...'"
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Se guarda en el parámetro IA-00021.
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">Modelo de texto</label>
                            <input
                                v-model="form.deepseek_model"
                                type="text"
                                class="form-input w-full"
                                placeholder="deepseek-flash"
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Parámetro IA-00022.
                            </p>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">URL base</label>
                            <input
                                v-model="form.deepseek_base_url"
                                type="url"
                                class="form-input w-full"
                                placeholder="https://api.deepseek.com"
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Parámetro IA-00023.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="panel flex flex-col gap-3 p-5 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between dark:text-gray-400">
                    <p>
                        El dictado se corta solo al llegar al límite y se envía. {{ warning_seconds }} segundos antes
                        suena un aviso de voz. DeepSeek acepta hasta 120 segundos por audio.
                    </p>
                    <button type="submit" class="btn btn-primary" :disabled="guardando">
                        {{ guardando ? 'Guardando...' : 'Guardar configuración' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
