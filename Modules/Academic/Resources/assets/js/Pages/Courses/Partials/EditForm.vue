<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import FormSection from '@/Components/FormSection.vue';
import FormErrorsSummary from '@/Components/FormErrorsSummary.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import Keypad from '@/Components/Keypad.vue';
import Swal2 from 'sweetalert2';
import { ref, watch } from 'vue';
import ImageCompressorjs from '@/Components/ImageCompressorjs.vue';
import BaseTextVisibility from './BaseTextVisibility.vue';

const props = defineProps({
    course: {
        type: Object,
        default: () => ({}),
    },
    modalities: {
        type: Object,
        default: () => ({}),
    },
    categories: {
        type: Object,
        default: () => ({}),
    },
    types: {
        type: Object,
        default: () => ({}),
    },
    sectors: {
        type: Object,
        default: () => ({}),
    },
    P000018: {
        type: Boolean,
        default: false,
    },
    // Visibilidad de los textos base guardada para este curso.
    base_text_settings: {
        type: Object,
        default: () => ({}),
    }
});

// Cada bloque permitido arranca con lo que el curso tiene guardado.
const baseTextsInitial = Object.fromEntries([
    ...(props.base_text_settings.blocks ?? []).map((block) => [block.code, block.value !== false]),
    ...(props.base_text_settings.options ?? []).map((option) => [option.key, option.value !== false]),
]);


const baseUrl = assetUrl;

const getImage = (path) => {
    return baseUrl + 'storage/'+ path;
}

const form = useForm({
    id: props.course.id,
    status: props.course.status == 1 ? true : false,
    description: props.course.description,
    usine: props.course.usine || '',
    course_date: props.course.course_year+'-'+props.course.course_month+'-'+props.course.course_day,
    // Datos de calendario que muestra la ficha de negociacion.
    course_end_date: props.course.course_end_date || null,
    sessions_count: props.course.sessions_count ?? null,
    // Curso asincrono: clases grabadas en lugar de sesiones en vivo.
    is_async: props.course.is_async == 1 ? true : false,
    category_id: props.course.category_id,
    image: null,
    image_preview: getImage(props.course.image),
    modality_id: props.course.modality_id,
    type_description: props.course.type_description,
    sector_description: props.course.sector_description,
    price: props.course.price,
    certificate_description: props.course.certificate_description,
    certificate_title: props.course.certificate_title,
    discount: props.course.discount,
    discount_applies: props.course.discount_applies,
    auto_certificate: props.course.auto_certificate == 1 ? true : false,
    round_grades: props.course.round_grades == 1 ? true : false,
    // Visibilidad de los textos base en este curso.
    base_texts: baseTextsInitial

});

// image_preview solo alimenta la vista previa local: se enviaba tambien al
// servidor, duplicando la imagen (base64, cientos de KB) en cada guardado sin
// que el backend la use.
form.transform((data) => {
    delete data.image_preview;

    return data;

});

const updateCourse = () => {
    form.post(route('aca_courses_update'), {
        forceFormData: true,
        errorBag: 'updateCourse',
        preserveScroll: true,
        onSuccess: () => {
            Swal2.fire({
                title: 'Enhorabuena',
                text: 'Se Actualizó correctamente',
                icon: 'success',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
        },
    });
}

// watch(() => form.image, (newValue) => {
//     if (newValue instanceof File) {
//         const reader = new FileReader();
//         reader.onload = (e) => {
//             form.image_preview = e.target.result;
//         };
//         reader.readAsDataURL(newValue);
//     } else {
//         Puedes manejar el caso en el que newValue no sea un objeto File válido
//         console.error("El objeto no es un archivo válido.");
//     }
// });

const handleImageCompressed = (file) => {
    form.image = file;
    form.image_preview = file;
};

// Un curso asincrono no tiene fecha de fin: al elegirlo se limpia la que hubiera.
watch(() => form.is_async, (isAsync) => {
    if (isAsync) {
        form.course_end_date = null;
    }
});

</script>

<template>
    <FormSection @submitted="updateCourse" class="">
        <template #title>
            Curso Detalles
        </template>

        <template #description>
            Crear Editar Curso, Los campos con * son obligatorios
        </template>

        <template #form>
            <!-- Motivo visible cuando el servidor rechaza el guardado (antes el
                 unico mensaje podia quedar dentro de un bloque oculto). -->
            <FormErrorsSummary :errors="form.errors" />
            <div class="col-span-6 sm:col-span-2 ">
                <InputLabel for="category_id" value="Categoría *" />
                <select v-model="form.category_id" id="category_id" class="form-select text-white-dark">
                    <option value="" selected>Seleccionar</option>
                    <option v-for="(category) in categories" :value="category.id">{{ category.description=="Publico" ? "Público" : category.description }}</option>
                </select>
                <InputError :message="form.errors.category_id" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-2 ">
                <InputLabel for="type_description" value="Tipo *" />
                <select v-model="form.type_description" id="type_description" class="form-select text-white-dark">
                    <option value="" selected>Seleccionar</option>
                    <option v-for="(type) in types" :value="type" > {{ type }}</option>
                </select>
                <InputError :message="form.errors.type_description" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-2 ">
                <InputLabel for="modality_id" value="Modalidad *" />
                <select v-model="form.modality_id" id="modality_id" class="form-select text-white-dark">
                    <option value="" selected>Seleccionar</option>
                    <option v-for="(modality) in modalities" :value="modality.id">{{ modality.description }}</option>
                </select>
                <InputError :message="form.errors.modality_id" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-2 ">
                <InputLabel for="sector_description" value="Sector *" />
                <select v-model="form.sector_description" id="sector_description" class="form-select text-white-dark">
                    <option value="" selected>Seleccionar</option>
                    <option v-for="(sector) in sectors" :value="sector" >{{ sector }}</option>
                </select>
                <InputError :message="form.errors.sector_description" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-4 ">
                <InputLabel for="description" value="Nombre *" />
                <TextInput
                    id="description"
                    v-model="form.description"
                    type="text"
                />
                <InputError :message="form.errors.description" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-2">
                <InputLabel for="usine" value="Código SUNAT" />
                <TextInput
                    id="usine"
                    v-model="form.usine"
                    type="text"
                    placeholder="Según catálogo de SUNAT"
                />
                <p class="text-xs text-gray-500 mt-1">Código UCE. Consulte el catálogo de SUNAT Peru</p>
                <InputError :message="form.errors.usine" class="mt-2" />
            </div>
            <div class="col-span-6">
                <InputLabel for="file_input" value="Imagen *" />
                <div class="flex justify-center space-x-2">
                    <figure class="max-w-lg">
                        <img class="h-auto max-w-full rounded-lg" :src="form.image_preview">
                        <figcaption class="mt-2 text-sm text-center text-gray-500 dark:text-gray-400">Imagen Actual</figcaption>
                    </figure>
                </div>
                <ImageCompressorjs :onImageCompressed="handleImageCompressed" />
                <!-- <input @input="form.image = $event.target.files[0]" accept=".svg, .png, .jpg, .jpeg, .gif" class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 dark:text-gray-400 focus:outline-none dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400" aria-describedby="file_input_help" id="file_input" type="file"> -->
                <InputError :message="form.errors.image" class="mt-2" />
            </div>

            <div class="col-span-6 sm:col-span-3">
                <InputLabel value="Tipo de dictado *" />
                <div class="flex flex-wrap items-center gap-4 mt-1">
                    <label class="inline-flex items-center">
                        <input v-model="form.is_async" :value="false" type="radio" name="is_async" class="form-radio" />
                        <span class="ml-2">En vivo (sesiones en vivo)</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input v-model="form.is_async" :value="true" type="radio" name="is_async" class="form-radio" />
                        <span class="ml-2">Asíncrono (clases grabadas)</span>
                    </label>
                </div>
                <InputError :message="form.errors.is_async" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-3 ">
                <InputLabel for="course_date" value="Fecha Inicio *" />
                <TextInput
                    id="course_date"
                    v-model="form.course_date"
                    type="date"

                />
                <InputError :message="form.errors.course_date" class="mt-2" />
            </div>
            <div v-if="!form.is_async" class="col-span-6 sm:col-span-3">
                <InputLabel for="course_end_date" value="Fecha Fin" />
                <TextInput
                    id="course_end_date"
                    v-model="form.course_end_date"
                    type="date"
                />
                <InputError :message="form.errors.course_end_date" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-3">
                <InputLabel
                    for="sessions_count"
                    :value="form.is_async ? 'N.° de clases grabadas' : 'N.° de sesiones en vivo'"
                />
                <TextInput
                    id="sessions_count"
                    v-model="form.sessions_count"
                    type="number"
                    min="0"
                />
                <InputError :message="form.errors.sessions_count" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-3 ">
                <InputLabel for="price" value="Precio *" />
                <TextInput
                    id="price"
                    v-model="form.price"
                    type="number"
                />
                <InputError :message="form.errors.price" class="mt-2" />
            </div>
            <div v-if="P000018 == 1 || P000018 == true || P000018 == 'true'" class="col-span-6">
                <InputLabel for="certificate_title" value="Título de los certificados *" />
                <textarea
                    id="certificate_title"
                    v-model="form.certificate_title"
                    class="form-textarea"
                    rows="1"
                >
                </textarea>
                <InputError :message="form.errors.certificate_title" class="mt-2" />
            </div>
            <div v-if="P000018 == 1 || P000018 == true || P000018 == 'true'" class="col-span-6">
                <InputLabel for="certificate_description" value="Descripción de los certificados *" />
                <textarea
                    id="certificate_description"
                    v-model="form.certificate_description"
                    class="form-textarea"
                    rows="6"
                >
                </textarea>
                <InputError :message="form.errors.certificate_description" class="mt-2" />
            </div>
            <div v-if="P000018 == 1 || P000018 == true || P000018 == 'true'" class="col-span-6">
                <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                    <InputLabel for="discount" value="Descuento (Opcional)" />
                    <div class="mt-2 flex items-center gap-3">
                        <input
                            type="range"
                            id="discount"
                            class="h-2 flex-1 cursor-pointer appearance-none rounded-lg bg-gray-200 dark:bg-gray-700"
                            min="0"
                            max="100"
                            v-model="form.discount"
                        />
                        <div class="flex shrink-0 items-center gap-1">
                            <input
                                type="number"
                                min="0"
                                max="100"
                                class="form-input w-20 text-right"
                                v-model="form.discount"
                            />
                            <span class="text-sm font-semibold">%</span>
                        </div>
                    </div>
                    <InputError :message="form.errors.discount" class="mt-2" />
                    <div class="mt-4 border-t border-gray-100 pt-3 dark:border-gray-700">
                        <InputLabel value="¿A qué alumnos les aplica el descuento?" />
                        <div class="mt-2 flex flex-wrap items-center gap-6">
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input v-model="form.discount_applies" value="01" type="radio" name="square_radio" class="form-radio" />
                                <span>Todos</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input v-model="form.discount_applies" value="02" type="radio" name="square_radio" class="form-radio" />
                                <span>Suscripción</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-span-6 sm:col-span-3">
                <div class="flex items-center">
                    <input v-model="form.status" id="link-checkbox" type="checkbox" class="w-4 h-4 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600">
                    <label for="link-checkbox" class="ml-2 text-sm font-medium text-gray-900 dark:text-gray-300">Activo</label>
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    <span class="font-semibold text-green-600 dark:text-green-400">Activo marcado:</span>
                    el curso se muestra en la web (/cursos), en el menú y en el catálogo del alumno, y su landing /curso/{slug} abre normal.
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    <span class="font-semibold text-red-600 dark:text-red-400">Activo sin marcar:</span>
                    el curso se oculta al público y a los alumnos, su landing responde 404 y los enlaces llevan a /cursos. Las matrículas y notas ya registradas no se borran.
                </p>
                <p class="mt-1 text-xs text-blue-600 dark:text-blue-400">
                    Este check también activa o desactiva el producto del curso en Comercio Online → Productos Web.
                </p>
            </div>
            <div class="col-span-6 sm:col-span-3">
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <input
                            v-model="form.auto_certificate"
                            id="auto_certificate"
                            type="checkbox"
                            class="w-5 h-5 mt-0.5 text-blue-600 bg-gray-100 border-gray-300 rounded focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600"
                        >
                        <div class="flex-1">
                            <label for="auto_certificate" class="text-sm font-medium text-gray-900 dark:text-gray-100 cursor-pointer">
                                Certificado por Finalización
                            </label>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Los alumnos podrán descargar el certificado al completar todos los contenidos del curso, sin necesidad de exámenes ni nota aprobatoria.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-span-6 sm:col-span-3">
                <div class="bg-gradient-to-r from-amber-50 to-orange-50 dark:from-amber-900/20 dark:to-orange-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <input
                            v-model="form.round_grades"
                            id="round_grades"
                            type="checkbox"
                            class="w-5 h-5 mt-0.5 text-amber-600 bg-gray-100 border-gray-300 rounded focus:ring-amber-500 dark:focus:ring-amber-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600"
                        >
                        <div class="flex-1">
                            <label for="round_grades" class="text-sm font-medium text-gray-900 dark:text-gray-100 cursor-pointer">
                                Redondear promedios en certificados
                            </label>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Al activar, las notas de modulo se redondearan a numero entero (ej: 19.8 - 20) antes de calcular el promedio final del certificado.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <BaseTextVisibility
                v-model="form.base_texts"
                :settings="base_text_settings"
            />
        </template>

        <template #actions>

            <Keypad>
                <template #botones>
                    <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                        <svg v-show="form.processing" aria-hidden="true" role="status" class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                            <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                        </svg>
                        Actualizar
                    </PrimaryButton>
                    <Link :href="route('aca_courses_list')"  class="ml-2 inline-block px-6 py-2.5 bg-green-500 text-white font-medium text-xs leading-tight uppercase rounded shadow-md hover:bg-green-600 hover:shadow-lg focus:bg-green-600 focus:shadow-lg focus:outline-none focus:ring-0 active:bg-green-700 active:shadow-lg transition duration-150 ease-in-out">Ir al Listado</Link>
                </template>
            </Keypad>
        </template>
    </FormSection>
</template>
