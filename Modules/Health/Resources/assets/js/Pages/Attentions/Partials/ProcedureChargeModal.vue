<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import iconPlus from '@/Components/vristo/icon/icon-plus.vue';
import iconTrash from '@/Components/vristo/icon/icon-trash.vue';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    // Lista reactiva del padre: form.procedure_charges.
    charges: {
        type: Array,
        default: () => [],
    },
    procedures: {
        type: Array,
        default: () => [],
    },
    canEdit: {
        type: Boolean,
        default: false,
    },
    processing: {
        type: Boolean,
        default: false,
    },
    submitText: {
        type: String,
        default: 'Guardar y continuar',
    },
});

const emit = defineEmits(['close', 'submit', 'add-manual', 'remove']);
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/60 px-4 py-6">
        <div class="w-full max-w-5xl rounded bg-white shadow-xl dark:bg-[#0e1726]">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                <div>
                    <h3 class="text-lg font-semibold dark:text-white">Procedimientos/cobros</h3>
                    <p class="text-sm text-white-dark">Agrega los procedimientos y precios antes de guardar la atención.</p>
                </div>
                <button type="button" class="btn btn-outline-dark btn-sm" @click="emit('close')">Cerrar</button>
            </div>

            <div class="max-h-[70vh] overflow-y-auto p-5">
                <div class="mb-4 flex justify-end">
                    <button v-if="canEdit && procedures.length" type="button" class="btn btn-outline-primary btn-sm" @click="emit('add-manual')">
                        <icon-plus class="w-4 h-4 mr-1" />
                        Agregar cobro
                    </button>
                </div>

                <div v-if="!procedures.length" class="text-sm text-white-dark">No hay procedimientos activos configurados.</div>
                <div v-else class="space-y-3">
                    <div
                        v-for="(charge, index) in charges"
                        :key="`modal-${charge.procedure_id}-${index}`"
                        class="grid grid-cols-1 gap-3 rounded border border-slate-200 p-3 dark:border-slate-700 md:grid-cols-12"
                    >
                        <div class="md:col-span-4">
                            <InputLabel value="Procedimiento" />
                            <select v-model="charge.procedure_id" class="form-select">
                                <option v-for="procedure in procedures" :key="procedure.id" :value="procedure.id">
                                    {{ procedure.name }}
                                </option>
                            </select>
                            <div v-if="charge.suggested" class="mt-1 text-xs text-primary">Sugerido automáticamente</div>
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Precio" />
                            <TextInput v-model="charge.price" type="number" step="0.01" min="0" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Cantidad" />
                            <TextInput v-model="charge.quantity" type="number" step="0.01" min="0.01" />
                        </div>
                        <div class="md:col-span-3">
                            <InputLabel value="Nota" />
                            <TextInput v-model="charge.notes" type="text" />
                        </div>
                        <div class="flex items-end md:col-span-1">
                            <button type="button" class="btn btn-outline-danger w-full" @click="emit('remove', index)">
                                <icon-trash class="w-4 h-4 mx-auto" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                <button type="button" class="btn btn-outline-dark" @click="emit('close')">Seguir editando</button>
                <button type="button" class="btn btn-primary" :disabled="processing" @click="emit('submit')">
                    {{ submitText }}
                </button>
            </div>
        </div>
    </div>
</template>
