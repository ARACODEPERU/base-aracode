<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Keypad from '@/Components/Keypad.vue';
import Swal2 from 'sweetalert2';
import { computed, ref, watch } from 'vue';
import EditorAracode from '@/Components/EditorAracode.vue'

const editorImageUploadUrl = route('even_editor_upload_image')
import {
    ConfigProvider,
    Select,
    SelectOption,
    InputNumber,
    Textarea,
    DatePicker,
    RangePicker,
    Switch,
    Input,
    Upload,
    Button
} from 'ant-design-vue';
import esES from 'ant-design-vue/es/locale/es_ES';
import dayjs, { Dayjs } from 'dayjs';
import 'cropperjs/dist/cropper.css';
import CropperImage from '@/Components/CropperImage.vue';

const props = defineProps({
    categories: {
        type: Object,
        default: () => ({}),
    },
    instructors: {
        type: Object,
        default: () => ({}),
    },
    locales: {
        type: Object,
        default: () => ({}),
    },
    socialevent:{
        type: Object,
        default: () => ({}),
    },
    eventLocales:{
        type: Array,
        default: [],
    },
    eventExhibitors:{
        type: Array,
        default: [],
    },
    organizers: {
        type: Object,
        default: () => ({}),
    },
    sportsMode: {
        type: Boolean,
        default: false,
    },
});

// El organizador con una sola cuenta no puede cambiar el responsable: se
// muestra su nombre y se guarda automáticamente. El superadministrador y las
// organizaciones con varios usuarios conservan la selección.
const organizerConfig = computed(() => props.organizers ?? {});
const organizersLocked = computed(() => Boolean(props.sportsMode && organizerConfig.value.locked));
const organizerName = computed(() => organizerConfig.value.label ?? '');
const organizerDefault = computed(() => (
    Array.isArray(organizerConfig.value.default) ? organizerConfig.value.default : []
));
const organizerInitials = computed(() => String(organizerName.value)
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part.charAt(0))
    .join('')
    .toUpperCase());
const organizerOptions = computed(() => (Array.isArray(props.instructors) ? props.instructors : []));
const initialExhibitors = organizersLocked.value
    ? [...organizerDefault.value]
    : [...(Array.isArray(props.eventExhibitors) ? props.eventExhibitors : [])];

const dateFormat = 'YYYY-MM-DD';
const value4 = ref([
  dayjs(props.socialevent.date_start, dateFormat),
  dayjs(props.socialevent.date_end, dateFormat),
]);
const iimg = ref(assetUrl + 'storage/' + props.socialevent.image1);

const form = useForm({
    id: props.socialevent.id,
    category_id: props.socialevent.category_id,
    title: props.socialevent.title,
    description: props.socialevent.description,
    iframe_transmission: props.socialevent.iframe_transmission,
    image1: null,
    image1_preview: props.socialevent.image1,
    image2: props.socialevent.image2,
    image3: props.socialevent.image3,
    image4: props.socialevent.image4,
    advertising_video: props.socialevent.advertising_video,
    date: value4,
    tickets_quantity: props.socialevent.tickets_quantity,
    broadcast: props.socialevent.broadcast == 1 ? true : false,
    locales: props.eventLocales,
    exhibitors: initialExhibitors
});

const showFormErrors = (errors) => {
    const bag = errors && typeof errors === 'object' ? errors : form.errors;
    const messages = Object.values(bag)
        .flat()
        .filter(Boolean);

    Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
        title: 'Error',
        html: messages.length
            ? messages.join('<br>')
            : 'No se pudo actualizar el evento. Verifique su conexión o reduzca el tamaño de la imagen.',
        icon: 'error',
    }));
};

const updateNow = () => {
    form.date = value4.value;

    const options = {
        errorBag: 'updateNow',
        preserveScroll: true,
        onSuccess: () => {
            Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                title: 'Enhorabuena',
                text: 'Se Actualizado correctamente',
                icon: 'success',
            }));
        },
        onError: (errors) => {
            showFormErrors(errors);
        },
        onFinish: () => {
            if (!form.wasSuccessful && Object.keys(form.errors).length === 0) {
                Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                    title: 'Error',
                    text: 'Tiempo de espera agotado o error de conexión al guardar.',
                    icon: 'error',
                }));
            }
        },
    };

    if (form.image1) {
        options.forceFormData = true;
    }

    form.post(route('even_eventos_update'), options);
};

const cropImageAndSave = (res) => {
    form.image1 = res;
}

</script>

<template>
    <FormSection @submitted="updateNow" class="">
        <template #title>
            {{ sportsMode ? 'Detalles del torneo' : 'Eventos Detalles' }}
        </template>

        <template #description>
            {{ sportsMode ? 'Edita la información del torneo deportivo.' : 'Crear editar Eventos, Los campos con * son obligatorios' }}
        </template>

        <template #form>
            <ConfigProvider :locale="esES">
                <div v-if="!sportsMode" class="col-span-6 sm:col-span-2">
                    <InputLabel for="category_id" value="Categoría *" class="mb-1" />
                    <Select
                        style="width: 100%;"
                        v-model:value="form.category_id"
                        id="category_id"
                        :options="categories.map((obj) => ({value:obj.id,label:obj.description}))"
                    />
                    <InputError :message="form.errors.category_id" class="mt-2" />
                </div>
                <div class="col-span-6 sm:col-span-4">
                    <InputLabel for="dates" value="Fechas desde Hasta *" class="mb-1" />
                    <RangePicker id="dates" v-model:value="form.date" style="width: 100%;" />
                    <InputError :message="form.errors.date" class="mt-2" />
                </div>
                <div class="col-span-6">
                    <InputLabel for="title" :value="sportsMode ? 'Nombre del torneo *' : 'Nombre *'" class="mb-1" />
                    <Textarea v-model:value="form.title" id="title" />
                    <InputError :message="form.errors.title" class="mt-2" />
                </div>
                <div class="col-span-6">
                    <InputLabel for="description" :value="sportsMode ? 'Descripción del torneo *' : 'Descripción *'" class="mb-1" />
                    <EditorAracode
                        v-model="form.description"
                        minHeight="320px"
                        :placeholder="sportsMode ? 'Describe el torneo deportivo...' : 'Descripción del evento...'"
                        :imageUploadUrl="editorImageUploadUrl"
                    />
                    <InputError :message="form.errors.description" class="mt-2" />
                </div>
                <div class="col-span-6">
                    <InputLabel for="advertising_video" :value="sportsMode ? 'Información / enlace del torneo (opcional)' : 'Spot publicitario*'" class="mb-1" />
                    <Textarea
                        id="advertising_video"
                        v-model:value="form.advertising_video"
                    />
                    <InputError :message="form.errors.advertising_video" class="mt-2" />
                </div>
                <div class="col-span-6">
                    <InputLabel for="advertising_video" :value="sportsMode ? '¿Se transmitirán partidos en vivo por la web?' : '¿Se transmitirá en vivo por la página web?*'" class="mb-1" />
                    <Switch v-model:checked="form.broadcast" class="bg-gray-200" />
                </div>
                <div v-if="form.broadcast" class="col-span-6">
                    <InputLabel for="iframe_transmission" :value="sportsMode ? 'Código o enlace de transmisión' : 'Codigo de la Transmisión *'" class="mb-1" />
                    <Textarea v-model:value="form.iframe_transmission" id="iframe_transmission" />
                    <InputError :message="form.errors.iframe_transmission" class="mt-2" />
                </div>


                <div class="col-span-6">
                    <InputLabel for="file_input" :value="sportsMode ? 'Imagen del torneo' : 'Imagen *'" />
                    <CropperImage
                        :aspectRatio="1920 / 809"
                        :viewMode="1"
                        :imgDefault="iimg"
                        ref="cropper"
                        @onCrop="cropImageAndSave"
                    ></CropperImage>
                    <InputError :message="form.errors.image1" class="mt-2" />
                </div>
                <div class="col-span-6 sm:col-span-3">
                    <InputLabel for="exhibitors" :value="sportsMode ? 'Organizadores / responsables' : 'Expositores *'" class="mb-1" />

                    <div
                        v-if="organizersLocked"
                        class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-800/60"
                    >
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-200/80 text-sm font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-100">
                            {{ organizerInitials }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-700 dark:text-slate-200">
                                {{ organizerName }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Se asigna automáticamente a la cuenta que creó la organización.
                            </p>
                        </div>
                        <svg class="ml-auto h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="5" y="11" width="14" height="9" rx="2" />
                            <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                        </svg>
                    </div>

                    <Select
                        v-else
                        id="exhibitors"
                        v-model:value="form.exhibitors"
                        :options="organizerOptions"
                        style="width: 100%;"
                        mode="multiple"
                        show-search
                        option-filter-prop="label"
                        :placeholder="sportsMode ? 'Busca a un responsable de tu organización' : 'Busca una persona'"
                    />
                    <p v-if="!organizersLocked && sportsMode && organizerName" class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Solo puedes asignar a usuarios de tu organización.
                    </p>
                    <InputError :message="form.errors.exhibitors" class="mt-2" />
                </div>
                <div class="col-span-6 sm:col-span-3">
                    <InputLabel for="locales" :value="sportsMode ? 'Sedes deportivas' : 'Local *'" class="mb-1" />
                    <Select
                        id="locales"
                        v-model:value="form.locales"
                        :options="locales.map((ob) => ({value: ob.id,label:ob.names}))"
                        style="width: 100%;"
                        mode="multiple"
                    />
                    <InputError :message="form.errors.locales" class="mt-2" />
                </div>
                <div class="col-span-6 sm:col-span-2">
                    <InputLabel for="tickets_quantity" :value="sportsMode ? 'Cupo estimado de equipos/personas' : 'Cantidad de Entradas *'" class="mb-1" />
                    <InputNumber
                        id="tickets_quantity"
                        v-model:value="form.tickets_quantity"
                    />
                    <InputError :message="form.errors.tickets_quantity" class="mt-2" />
                </div>
            </ConfigProvider>
        </template>

        <template #actions>
            <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="mr-2">
                {{ form.progress.percentage }}%
            </progress>
            <Keypad>
                <template #botones>
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        <svg v-show="form.processing" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                            <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                        </svg>
                        {{ sportsMode ? 'Guardar cambios del torneo' : 'Actualizar' }}
                    </PrimaryButton>
                    <Link :href="route('even_eventos_list')"  class="ml-2 inline-block px-6 py-2.5 bg-green-500 text-white font-medium text-xs leading-tight uppercase rounded shadow-md hover:bg-green-600 hover:shadow-lg focus:bg-green-600 focus:shadow-lg focus:outline-none focus:ring-0 active:bg-green-700 active:shadow-lg transition duration-150 ease-in-out">{{ sportsMode ? 'Volver a torneos' : 'Ir al Listado' }}</Link>
                </template>
            </Keypad>
        </template>
    </FormSection>
</template>
