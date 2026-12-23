<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import SelectCities from '@/Components/SelectCities.vue';
import iconProcessing from '@/Components/vristo/icon/icon-processing.vue';
import IconUserPlus from '@/Components/vristo/icon/icon-user-plus.vue';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    // Objeto reactivo del padre: aqui solo se editan sus campos.
    form: {
        type: Object,
        required: true,
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
    documentTypes: {
        type: Array,
        default: () => [],
    },
    ubigeoOptions: {
        type: Array,
        default: () => [],
    },
    creating: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/60 px-4 py-6">
        <div class="w-full max-w-4xl rounded bg-white shadow-xl dark:bg-[#0e1726]">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                <div>
                    <h3 class="text-lg font-semibold dark:text-white">Registrar paciente</h3>
                    <p class="text-sm text-white-dark">Al registrar, el paciente quedará seleccionado en esta atención.</p>
                </div>
                <button type="button" class="btn btn-outline-dark btn-sm" :disabled="creating" @click="emit('close')">Cerrar</button>
            </div>

            <div class="max-h-[72vh] overflow-y-auto p-5">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-6">
                    <div class="md:col-span-2">
                        <InputLabel value="Tipo documento *" />
                        <select v-model="form.document_type_id" class="form-select">
                            <option value="">Seleccionar</option>
                            <option v-for="documentType in documentTypes" :key="documentType.id" :value="documentType.id">
                                {{ documentType.description }}
                            </option>
                        </select>
                        <InputError :message="errors.document_type_id?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Número *" />
                        <TextInput v-model="form.number" type="text" class="form-input" />
                        <InputError :message="errors.number?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Fecha nacimiento *" />
                        <TextInput v-model="form.birthdate" type="date" class="form-input" />
                        <InputError :message="errors.birthdate?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Nombres *" />
                        <TextInput v-model="form.names" type="text" class="form-input" />
                        <InputError :message="errors.names?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Apellido paterno *" />
                        <TextInput v-model="form.father_lastname" type="text" class="form-input" />
                        <InputError :message="errors.father_lastname?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Apellido materno *" />
                        <TextInput v-model="form.mother_lastname" type="text" class="form-input" />
                        <InputError :message="errors.mother_lastname?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-3">
                        <InputLabel value="Dirección" />
                        <TextInput v-model="form.address" type="text" class="form-input" />
                        <InputError :message="errors.address?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-3">
                        <SelectCities
                            v-model="form.ubigeo"
                            v-model:description="form.ubigeo_description"
                            :options="ubigeoOptions"
                            label="Ciudad"
                            :error="errors.ubigeo?.[0]"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Teléfono" />
                        <TextInput v-model="form.telephone" type="text" class="form-input" />
                        <InputError :message="errors.telephone?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-3">
                        <InputLabel value="Email" />
                        <TextInput v-model="form.email" type="email" class="form-input" />
                        <InputError :message="errors.email?.[0]" class="mt-1" />
                    </div>
                    <div class="md:col-span-1">
                        <InputLabel value="Sexo *" />
                        <select v-model="form.gender" class="form-select">
                            <option value="M">M</option>
                            <option value="F">F</option>
                        </select>
                        <InputError :message="errors.gender?.[0]" class="mt-1" />
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                <button type="button" class="btn btn-outline-dark" :disabled="creating" @click="emit('close')">Cancelar</button>
                <button type="button" class="btn btn-success" :disabled="creating" @click="emit('submit')">
                    <icon-processing v-if="creating" class="h-4 w-4 ltr:mr-2 rtl:ml-2" />
                    <IconUserPlus v-else class="h-4 w-4 ltr:mr-2 rtl:ml-2" />
                    {{ creating ? 'Registrando...' : 'Registrar y seleccionar' }}
                </button>
            </div>
        </div>
    </div>
</template>
