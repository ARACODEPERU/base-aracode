<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Keypad from '@/Components/Keypad.vue';
import Swal2 from 'sweetalert2';
// Ayuda de las credenciales de Google Calendar (boton "?" + guia).
import GoogleCalendarCredentialHelp from 'Modules/Health/Resources/assets/js/Components/GoogleCalendarCredentialHelp.vue';

const props = defineProps({
    parameter: {
        type: Object,
        default: () => ({}),
    },
    // Parámetro confidencial: el valor guardado no viene del servidor.
    is_secret: {
        type: Boolean,
        default: false,
    },
    // Ya existe un valor guardado (solo aplica a los confidenciales).
    has_value: {
        type: Boolean,
        default: false,
    },
});

const form = useForm({
    parameter_code: props.parameter.parameter_code,
    description: props.parameter.description,
    control_type: props.parameter.control_type,
    json_query_data: props.parameter.json_query_data,
    value_default: props.parameter.value_default
});

const updateParameter = () => {
    form.put(route('parameters_update',props.parameter.id), {
        errorBag: 'updateParameter',
        preserveScroll: true,
        onSuccess: () => {
            Swal2.fire({
                title: 'Enhorabuena',
                text: 'Se actualizó correctamente',
                icon: 'success',
            });
        },
    });
}
</script>

<template>
    <FormSection @submitted="updateParameter" class="">
        <template #title>
            Parámetros
        </template>

        <template #description>
            Crear editar parámetro, Los campos con * son obligatorios
        </template>

        <template #form>
            <div class="col-span-6 sm:col-span-2 ">
                <InputLabel for="parameter_code" value="Código *" />
                <TextInput
                    id="parameter_code"
                    v-model="form.parameter_code"
                    type="text"
                    class="block w-full mt-1"
                    autofocus
                />
                <InputError :message="form.errors.parameter_code" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-2 ">
                <InputLabel for="control_type" value="Tipo *" />
                <select
                    id="control_type"
                    v-model="form.control_type"
                    class="mt-1 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                >
                    <option value="in">Texto</option>
                    <option value="chx">Checkbox Switch</option>
                    <option value="sq">Lista (consulta a una tabla de la BD)</option>
                    <option value="sa">Lista (desde un arreglo json)</option>
                    <option value="rdq">Elegir una opciones (consulta a una tabla de la BD)</option>
                    <option value="rdj">Elegir una opciones (desde un arreglo json)</option>
                    <option value="chq">Elegir varias opciones (consulta a una tabla de la BD)</option>
                    <option value="chj">Elegir varias opciones (desde un arreglo json)</option>
                    <option value="tx">Texto amplio</option>
                    <option value="pwd">Confidencial (credencial: no se vuelve a mostrar)</option>
                    <option value="rgq">Rango entre dos valores(consulta a una tabla de la BD)</option>
                    <option value="rgj">Rango entre dos valores(desde un arreglo json)</option>
                    <option value="fl">Archivo</option>
                </select>
                <InputError :message="form.errors.control_type" class="mt-2" />
            </div>
            <div v-if="form.control_type == 'pwd'" class="col-span-6 sm:col-span-2">
                <div class="flex items-center gap-2">
                    <InputLabel for="value_default" value="Valor *" />
                    <!-- ¿De dónde sale este valor? Solo aparece en los parámetros que tienen guía. -->
                    <GoogleCalendarCredentialHelp :parameter-code="form.parameter_code" />
                </div>
                <TextInput
                    id="value_default"
                    v-model="form.value_default"
                    type="password"
                    autocomplete="new-password"
                    class="block w-full mt-1"
                    :placeholder="has_value ? 'Guardado •••••• — escribe uno nuevo para reemplazarlo' : 'Sin registrar'"
                />
                <small class="text-gray-500">
                    {{ has_value
                        ? 'Valor confidencial guardado: no se muestra. Déjalo vacío para conservarlo.'
                        : 'Valor confidencial: se guardará y no se volverá a mostrar.' }}
                </small>
                <InputError :message="form.errors.value_default" class="mt-2" />
            </div>
            <div v-else-if="form.control_type == 'tx'" class="col-span-6">
                <InputLabel for="value_default" value="Valor *" />
                <textarea
                    class="mt-1 block p-2.5 w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                    id="value_default"
                    v-model="form.value_default"
                    :rows="['P000022', 'P000026', 'P000027', 'P000034', 'P000035', 'P000036', 'P000037'].includes(form.parameter_code) ? 15 : 5"
                    :maxlength="['P000022', 'P000026', 'P000027', 'P000034', 'P000035', 'P000036', 'P000037'].includes(form.parameter_code) ? 100000 : 5000"
                ></textarea>
                <small class="text-gray-500">{{ form.value_default?.length || 0 }} / {{ ['P000022', 'P000026', 'P000027', 'P000034', 'P000035', 'P000036', 'P000037'].includes(form.parameter_code) ? 100000 : 5000 }} caracteres</small>
                <InputError :message="form.errors.value_default" class="mt-2" />
                <!-- Guía del parámetro de etiquetas: qué pegar, qué evitar y cómo comprobarlo -->
                <div v-if="form.parameter_code === 'P000022'" class="mt-2 p-3 text-sm rounded-lg bg-blue-50 text-blue-900 dark:bg-gray-800 dark:text-blue-200">
                    <p class="font-semibold mb-1">Código de Google Tag Manager, Google Analytics o píxeles</p>
                    <p class="mb-1"><strong>Qué pegar:</strong> el código completo que entrega la plataforma (scripts y, si aplica, el bloque <code>&lt;noscript&gt;</code>). También puedes pegar solo el ID de GTM (<code>GTM-XXXXXXX</code>) y el sistema genera el resto.</p>
                    <p class="mb-1"><strong>Qué no hacer:</strong> no pongas el ID de GA4 (<code>G-XXXX</code>) aquí y en P000034 a la vez; no pegues dos veces el mismo contenedor de GTM; no pegues código sin revisar, porque se imprime tal cual en todas las páginas.</p>
                    <p><strong>Cómo probar:</strong> guarda, abre el sitio en una ventana privada y revisa en las herramientas de desarrollador (Red) que cargue la etiqueta de GTM o el píxel una sola vez.</p>
                </div>
                <!-- Guía de los scripts de seguimiento que respetan el consentimiento -->
                <div v-if="['P000034', 'P000035', 'P000036', 'P000037'].includes(form.parameter_code)" class="mt-2 p-3 text-sm rounded-lg bg-blue-50 text-blue-900 dark:bg-gray-800 dark:text-blue-200">
                    <p class="font-semibold mb-1">Script de seguimiento</p>
                    <p class="mb-1">Se carga solo cuando el visitante acepta la categoría correspondiente: <strong>Analíticas</strong> (GA4 y Clarity) o <strong>Marketing</strong> (Meta y OpenAI).</p>
                    <p>Pega el código completo que entrega la plataforma, incluido el <code>&lt;script&gt;</code> y, si lo trae, el <code>&lt;noscript&gt;</code>. Evita duplicar la misma etiqueta en P000022 o en GTM.</p>
                </div>
            </div>
            <div v-else class="col-span-6 sm:col-span-2 ">
                <InputLabel for="value_default" value="Valor *" />
                <TextInput
                    id="value_default"
                    v-model="form.value_default"
                    type="text"
                    class="block w-full mt-1"

                />
                <InputError :message="form.errors.value_default" class="mt-2" />
            </div>
            <div class="col-span-6 ">
                <InputLabel for="description" value="Descripción *" />
                <textarea
                    class="mt-1 block p-2.5 w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                    id="description"
                    v-model="form.description"
                ></textarea>
                <InputError :message="form.errors.description" class="mt-2" />
            </div>
            <div class="col-span-6 " v-show="form.control_type == 'sq' || form.control_type == 'sa' ||  form.control_type == 'chq' || form.control_type == 'chj' || form.control_type == 'rgq' || form.control_type == 'rgj' || form.control_type == 'rdj' || form.control_type == 'rdq'">
                <InputLabel for="json_query_data" value="Contenido de la lista *" />
                <textarea
                    rows="10"
                    class="mt-1 block p-2.5 w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                    id="json_query_data"
                    v-model="form.json_query_data"
                ></textarea>
                <InputError :message="form.errors.json_query_data" class="mt-2" />
                <code>[{"value": 1,"label":"ejemplo"},{"value": 2,"label":"ejemplo"}]</code><br>
                <code>Cuando el id es String: SELECT id, description FROM tutabla</code><br />
                <code>Cuando el id es Integer: SELECT CAST(id AS CHAR) AS id, description FROM tutabla</code>
            </div>

        </template>

        <template #actions>
            <progress v-if="form.progress" :value="form.progress.percentage" max="100">
                {{ form.progress.percentage }}%
            </progress>
            <Keypad>
                <template #botones>
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        <svg v-show="form.processing" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                            <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                        </svg>
                        Guardar
                    </PrimaryButton>
                    <Link :href="route('parameters')"  class="ml-2 inline-block px-6 py-2.5 bg-green-500 text-white font-medium text-xs leading-tight uppercase rounded shadow-md hover:bg-green-600 hover:shadow-lg focus:bg-green-600 focus:shadow-lg focus:outline-none focus:ring-0 active:bg-green-700 active:shadow-lg transition duration-150 ease-in-out">Ir al Listado</Link>
                </template>
            </Keypad>
        </template>
    </FormSection>
</template>
