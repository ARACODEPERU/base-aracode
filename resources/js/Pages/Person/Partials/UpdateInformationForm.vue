<script setup>
import { computed, ref, defineAsyncComponent } from 'vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { ConfigProvider, Select, Input } from 'ant-design-vue';
import esES from 'ant-design-vue/es/locale/es_ES';

// 🚨 IMPORTACIÓN DINÁMICA: Evita que Cropper.js se ejecute en SSR / Node.js
const CropperImage = defineAsyncComponent(() => {
    if (typeof window !== 'undefined') {
        import('cropperjs/dist/cropper.css');
    }
    return import('@/Components/CropperImage.vue');
});

const props = defineProps({
    identityDocumentTypes: {
        type: [Array, Object],
        default: () => [],
    },
    ubigeo: {
        type: [Array, Object],
        default: () => [],
    },
    person: {
        type: Object,
        default: () => ({}),
    },
    countries: {
        type: [Array, Object],
        default: () => [],
    },
    occupations: {
        type: [Array, Object],
        default: () => [],
    },
    professions: {
        type: [Array, Object],
        default: () => [],
    },
    industries: {
        type: [Array, Object],
        default: () => [],
    },
});

// Catalogos del perfil obligatorio: cargo u ocupacion, profesion e industria.
// Se envian por id y el backend guarda el texto oficial del catalogo, igual que el
// formulario publico de una negociacion en Commercial.
const catalogOptions = (list) => {
    const rows = Array.isArray(list) ? list : Object.values(list || {});

    return rows.map((row) => ({
        value: row?.id,
        label: row?.description ?? '',
    }));
};

// Computed seguras
const documentTypeOptions = computed(() => {
    const list = Array.isArray(props.identityDocumentTypes)
        ? props.identityDocumentTypes
        : Object.values(props.identityDocumentTypes || {});

    return list.map((obj) => ({
        value: obj?.id,
        label: obj?.description ?? '',
    }));
});

const ubigeoOptions = computed(() => {
    const list = Array.isArray(props.ubigeo)
        ? props.ubigeo
        : Object.values(props.ubigeo || {});

    return list.map((row) => ({
        value: row?.district_id,
        label: `${row?.department_name ?? ''}-${row?.province_name ?? ''}-${row?.district_name ?? ''}`,
        district_name: row?.district_name ?? '',
    }));
});

const countryOptions = computed(() => {
    const list = Array.isArray(props.countries)
        ? props.countries
        : Object.values(props.countries || {});

    return list.map((c) => ({
        value: c?.id,
        label: c?.description ?? '',
    }));
});

const occupationOptions = computed(() => catalogOptions(props.occupations));
const professionOptions = computed(() => catalogOptions(props.professions));
const industryOptions = computed(() => catalogOptions(props.industries));

// Detectar si el tipo de documento es extranjero (OTROS = sunat_code '00', id '0')
const isForeignDocument = computed(() => {
    return String(form.document_type_id) === '0';
});

// Inicialización
const form = useForm({
    id: props.person?.id ?? null,
    student_id: props.person?.student_id ?? null,
    document_type_id: props.person?.document_type_id ?? null,
    number: props.person?.number ?? '',
    telephone: props.person?.telephone ?? '',
    email: props.person?.email ?? '',
    image: props.person?.image ?? null,
    image_preview: props.person?.image_preview ?? null,
    address: props.person?.address ?? '',
    ubigeo: props.person?.ubigeo ?? null,
    birthdate: props.person?.birthdate ?? '',
    names: props.person?.names ?? '',
    father_lastname: props.person?.father_lastname ?? '',
    mother_lastname: props.person?.mother_lastname ?? '',
    ubigeo_description: props.person?.city ?? null,
    foreign_country_id: props.person?.foreign_country_id ?? null,
    foreign_state: props.person?.foreign_state ?? '',
    foreign_city: props.person?.foreign_city ?? '',
    // Campos que el payload a n8n envia en el bloque 'persona'.
    gender: props.person?.gender ?? 'M',
    occupation_id: props.person?.occupation_id ?? null,
    profession_id: props.person?.profession_id ?? null,
    company: props.person?.company ?? '',
    industry_id: props.person?.industry_id ?? null,
});

const filterOption = (input, option) => {
    const inputValueLower = (input || '').toLowerCase();
    const optionTitleLower = (option?.label || '').toLowerCase();
    return optionTitleLower.includes(inputValueLower);
};

const cropImageAndSave = (res) => {
    form.image = res;
};

// Modal de confirmación para extranjeros
const submitForm = async () => {
    if (!isForeignDocument.value) {
        updateInfoPerson();
        return;
    }

    const { default: Swal2 } = await import('sweetalert2');

    const countryLabel = countryOptions.value.find(c => c.value === form.foreign_country_id)?.label || 'No seleccionado';
    const stateLabel = form.foreign_state || 'No ingresado';
    const cityLabel = form.foreign_city || 'No ingresado';

    const result = await Swal2.fire({
        title: 'Confirmar ubicación',
        html: `
            <p style="text-align:left; margin-bottom: 8px;">¿Los datos de ubicación son correctos?</p>
            <div style="text-align:left; background: #f8f9fa; padding: 12px; border-radius: 8px;">
                <p style="margin: 4px 0;"><strong>País:</strong> ${countryLabel}</p>
                <p style="margin: 4px 0;"><strong>Departamento/Estado:</strong> ${stateLabel}</p>
                <p style="margin: 4px 0;"><strong>Ciudad:</strong> ${cityLabel}</p>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, guardar',
        cancelButtonText: 'Cancelar',
        customClass: 'sweet-alerts',
    });

    if (result.isConfirmed) {
        updateInfoPerson();
    }
};

const updateInfoPerson = () => {
    form.post(route('user-update-profile-store'), {
        forceFormData: true,
        errorBag: 'updateInfoPerson',
        preserveScroll: true,
        onSuccess: async () => {
            const { default: Swal2 } = await import('sweetalert2');
            Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                title: 'Enhorabuena',
                text: 'Se registró correctamente',
                icon: 'success',
            }));
        },
    });
};
</script>

<template>
    <ConfigProvider :locale="esES">
        <div class="px-4 py-5 bg-white sm:p-6 shadow dark:bg-gray-800 sm:rounded-tl-md sm:rounded-tr-md">
            <div class="grid grid-cols-6 gap-6">
                <div class="col-span-6 sm:col-span-4">
                    <div class="grid grid-cols-6 gap-6">
                        <!-- Tipo Documento -->
                        <div class="col-span-6 sm:col-span-2">
                            <InputLabel for="document_type_id" value="Tipo *" />
                            <Select
                                v-model:value="form.document_type_id"
                                style="width: 100%"
                                :options="documentTypeOptions"
                            />
                            <InputError :message="form.errors.document_type_id" class="mt-2" />
                        </div>

                        <!-- Número -->
                        <div class="col-span-6 sm:col-span-2">
                            <InputLabel for="number" value="Número *" />
                            <Input
                                id="number"
                                v-model:value="form.number"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.number" class="mt-2" />
                        </div>

                        <!-- Fecha de Nacimiento -->
                        <div class="col-span-6 sm:col-span-2">
                            <InputLabel for="birthdate" value="Fecha de nacimiento *" />
                            <Input v-model:value="form.birthdate" class="w-full" type="date" />
                            <InputError :message="form.errors.birthdate" class="mt-2" />
                        </div>

                        <!-- === UBIGEO PERUANO (cuando NO es extranjero) === -->
                        <template v-if="!isForeignDocument">
                            <div class="col-span-6 sm:col-span-3">
                                <InputLabel for="ubigeo" value="Ciudad *" />
                                <Select
                                    v-model:value="form.ubigeo"
                                    show-search
                                    placeholder="Seleccione una ciudad"
                                    style="width: 100%"
                                    :options="ubigeoOptions"
                                    :filter-option="filterOption"
                                />
                                <InputError :message="form.errors.ubigeo" class="mt-2" />
                            </div>
                        </template>

                        <!-- === UBICACIÓN EXTRANJERA (cuando ES extranjero) === -->
                        <template v-else>
                            <!-- País -->
                            <div class="col-span-6 sm:col-span-1">
                                <InputLabel for="foreign_country_id" value="País *" />
                                <Select
                                    v-model:value="form.foreign_country_id"
                                    show-search
                                    placeholder="Seleccione un país"
                                    style="width: 100%"
                                    :options="countryOptions"
                                    :filter-option="filterOption"
                                />
                                <InputError :message="form.errors.foreign_country_id" class="mt-2" />
                            </div>

                            <!-- Departamento / Estado -->
                            <div class="col-span-6 sm:col-span-1">
                                <InputLabel for="foreign_state" value="Depto./Estado *" />
                                <Input
                                    id="foreign_state"
                                    v-model:value="form.foreign_state"
                                    type="text"
                                    placeholder="Ej: California"
                                    class="block w-full mt-1"
                                />
                                <InputError :message="form.errors.foreign_state" class="mt-2" />
                            </div>

                            <!-- Ciudad -->
                            <div class="col-span-6 sm:col-span-1">
                                <InputLabel for="foreign_city" value="Ciudad *" />
                                <Input
                                    id="foreign_city"
                                    v-model:value="form.foreign_city"
                                    type="text"
                                    placeholder="Ej: Los Ángeles"
                                    class="block w-full mt-1"
                                />
                                <InputError :message="form.errors.foreign_city" class="mt-2" />
                            </div>
                        </template>

                        <!-- Dirección -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="address" value="Dirección *" />
                            <Input
                                id="address"
                                v-model:value="form.address"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.address" class="mt-2" />
                        </div>

                        <!-- Nombres -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="names" value="Nombres *" />
                            <Input
                                id="names"
                                v-model:value="form.names"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.names" class="mt-2" />
                        </div>

                        <!-- Apellido Paterno -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="father_lastname" value="Apellido Paterno *" />
                            <Input
                                id="father_lastname"
                                v-model:value="form.father_lastname"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.father_lastname" class="mt-2" />
                        </div>

                        <!-- Apellido Materno -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="mother_lastname" value="Apellido Materno *" />
                            <Input
                                id="mother_lastname"
                                v-model:value="form.mother_lastname"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.mother_lastname" class="mt-2" />
                        </div>

                        <!-- Teléfono -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="telephone" value="Teléfono *" />
                            <Input
                                id="telephone"
                                v-model:value="form.telephone"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.telephone" class="mt-2" />
                        </div>

                        <!-- Email -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="email" value="Email *" />
                            <Input
                                id="email"
                                v-model:value="form.email"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.email" class="mt-2" />
                        </div>

                        <!-- Cargo u Ocupacion -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="occupation_id" value="Cargo u Ocupación" />
                            <Select
                                id="occupation_id"
                                v-model:value="form.occupation_id"
                                show-search
                                allow-clear
                                placeholder="Buscar cargo u ocupación"
                                style="width: 100%"
                                :options="occupationOptions"
                                :filter-option="filterOption"
                            />
                            <InputError :message="form.errors.occupation_id" class="mt-2" />
                        </div>

                        <!-- Profesion -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="profession_id" value="Profesión" />
                            <Select
                                id="profession_id"
                                v-model:value="form.profession_id"
                                show-search
                                allow-clear
                                placeholder="Buscar profesión"
                                style="width: 100%"
                                :options="professionOptions"
                                :filter-option="filterOption"
                            />
                            <InputError :message="form.errors.profession_id" class="mt-2" />
                        </div>

                        <!-- Empresa -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="company" value="Empresa donde labora" />
                            <Input
                                id="company"
                                v-model:value="form.company"
                                type="text"
                                class="block w-full mt-1"
                            />
                            <InputError :message="form.errors.company" class="mt-2" />
                        </div>

                        <!-- Industria -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="industry_id" value="Industria" />
                            <Select
                                id="industry_id"
                                v-model:value="form.industry_id"
                                show-search
                                allow-clear
                                placeholder="Buscar sector"
                                style="width: 100%"
                                :options="industryOptions"
                                :filter-option="filterOption"
                            />
                            <p class="mt-1 text-xs text-gray-500">Sector al que se dedica la empresa donde labora.</p>
                            <InputError :message="form.errors.industry_id" class="mt-2" />
                        </div>

                        <!-- Genero -->
                        <div class="col-span-6 sm:col-span-3">
                            <InputLabel for="gender" value="Género" />
                            <div class="flex items-center gap-5 mt-2">
                                <label class="inline-flex items-center">
                                    <input v-model="form.gender" type="radio" value="M" class="form-radio text-success" />
                                    <span class="ml-2">Masculino</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input v-model="form.gender" type="radio" value="F" class="form-radio text-success" />
                                    <span class="ml-2">Femenino</span>
                                </label>
                            </div>
                            <InputError :message="form.errors.gender" class="mt-2" />
                        </div>
                    </div>
                </div>

                <!-- Cropper Image -->
                <div class="col-span-6 sm:col-span-2">
                    <CropperImage ref="cropper" @onCrop="cropImageAndSave" />
                </div>
            </div>
        </div>

        <!-- Footer / Botón -->
        <div class="flex items-center justify-end px-4 py-3 bg-gray-50 text-right sm:px-6 shadow sm:rounded-bl-md sm:rounded-br-md dark:bg-gray-700">
            <PrimaryButton
                @click="submitForm"
                type="button"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
            >
                <svg
                    v-show="form.processing"
                    aria-hidden="true"
                    role="status"
                    class="inline w-4 h-4 mr-3 text-gray-200 animate-spin dark:text-gray-600"
                    viewBox="0 0 100 101"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                >
                    <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                    <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="#1C64F2"/>
                </svg>
                Guardar los cambios
            </PrimaryButton>
        </div>
    </ConfigProvider>
</template>
