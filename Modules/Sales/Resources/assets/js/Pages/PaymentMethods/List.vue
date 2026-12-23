<script setup>
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import ModalLarge from '@/Components/ModalLarge.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import IconEdit from '@/Components/vristo/icon/icon-edit.vue';
import IconTrash from '@/Components/vristo/icon/icon-trash.vue';
import { useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import Swal from 'sweetalert2';

const props = defineProps({
    paymentMethods: {
        type: Array,
        default: () => [],
    },
    treasuryAccounts: {
        type: Array,
        default: () => [],
    },
});

const showModal = ref(false);
const editingId = ref(null);
const editingMethod = ref(null);

const form = useForm({
    description: '',
    number: '',
    number_cci: '',
    treasury_account_id: null,
});

const openCreate = () => {
    editingId.value = null;
    editingMethod.value = null;
    form.clearErrors();
    form.description = '';
    form.number = '';
    form.number_cci = '';
    form.treasury_account_id = null;
    showModal.value = true;
};

const openEdit = (method) => {
    editingId.value = method.id;
    editingMethod.value = method;
    form.clearErrors();
    form.description = method.description ?? '';
    form.number = method.number ?? '';
    form.number_cci = method.number_cci ?? '';
    form.treasury_account_id = method.treasury_account_id ?? null;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    editingId.value = null;
    editingMethod.value = null;
    form.reset();
    form.clearErrors();
};

const save = () => {
    if (editingId.value) {
        form.put(route('sale_payment_methods_update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                window.alertaSistema('Método actualizado', 'Los cambios se guardaron.', 'success');
            },
        });
        return;
    }

    form.post(route('sale_payment_methods_store'), {
        preserveScroll: true,
        onSuccess: () => {
            closeModal();
            window.alertaSistema('Método creado', 'El método de pago se registró.', 'success');
        },
    });
};

const remove = async (method) => {
    const result = await Swal.fire({
        title: '¿Eliminar método de pago?',
        text: 'Solo se elimina si no tiene registros asociados.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        padding: '2em',
        customClass: 'sweet-alerts',
    });

    if (!result.isConfirmed) return;

    try {
        const { data } = await axios.delete(route('sale_payment_methods_destroy', method.id));
        window.alertaSistema('Método eliminado', data.message, 'success');
        router.reload({ only: ['paymentMethods'] });
    } catch (error) {
        const message = error.response?.data?.message ?? 'No se pudo eliminar el método de pago.';
        window.alertaSistema('No se puede eliminar', message, 'error');
    }
};
</script>

<template>
    <AppLayout title="Métodos de pago">
        <Navigation :routeModule="route('sales_dashboard')" :titleModule="'Ventas'"
            :data="[
                { title: 'Administración' },
                { title: 'Métodos de pago' },
            ]"
        />

        <div class="mt-5 space-y-5">
            <div class="panel flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Métodos de pago</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        Catálogo que se muestra al elegir el medio de pago al crear documentos de venta.
                    </p>
                </div>
                <button
                    v-can="'sale_medios_pago_nuevo'"
                    type="button"
                    class="btn btn-primary"
                    @click="openCreate"
                >
                    Nuevo método de pago
                </button>
            </div>

            <div class="panel border border-amber-300/80 bg-amber-50/80 dark:border-amber-500/40 dark:bg-amber-500/10">
                <p class="text-sm text-amber-900 dark:text-amber-200">
                    Con Tesorería activa, un método aparece al crear facturas, boletas o notas de venta cuando tiene una
                    cuenta de Tesorería asignada. Efectivo y las billeteras (Yape, Plin) se detectan por su nombre.
                </p>
            </div>

            <div class="panel p-0">
                <div class="table-responsive">
                    <table class="min-w-full">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800/60">
                                <th class="w-32 text-center">Acciones</th>
                                <th class="min-w-[200px]">Descripción</th>
                                <th class="min-w-[140px]">Número</th>
                                <th class="min-w-[140px]">CCI</th>
                                <th class="min-w-[220px]">Cuenta de Tesorería</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="paymentMethods.length === 0">
                                <td colspan="5" class="py-8 text-center text-sm text-gray-500">
                                    No hay métodos de pago registrados.
                                </td>
                            </tr>
                            <tr
                                v-for="method in paymentMethods"
                                :key="method.id"
                                class="hover:bg-gray-50/70 dark:hover:bg-gray-800/30"
                            >
                                <td class="text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button
                                            v-can="'sale_medios_pago_editar'"
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Editar"
                                            aria-label="Editar"
                                            @click="openEdit(method)"
                                        >
                                            <IconEdit class="w-4 h-4" />
                                        </button>
                                        <button
                                            v-can="'sale_medios_pago_eliminar'"
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            :title="method.delete_block_reason || 'Eliminar'"
                                            aria-label="Eliminar"
                                            @click="remove(method)"
                                        >
                                            <IconTrash class="w-4 h-4" />
                                        </button>
                                    </div>
                                </td>
                                <td class="font-medium text-gray-800 dark:text-gray-100">
                                    {{ method.description }}
                                    <span
                                        v-if="method.is_system"
                                        class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-normal text-gray-500 dark:bg-gray-700 dark:text-gray-300"
                                    >
                                        Sistema
                                    </span>
                                </td>
                                <td class="text-gray-600 dark:text-gray-400">{{ method.number || '—' }}</td>
                                <td class="text-gray-600 dark:text-gray-400">{{ method.number_cci || '—' }}</td>
                                <td>
                                    <span
                                        v-if="method.account_label"
                                        class="rounded-md bg-success/10 px-2 py-1 text-xs font-medium text-success"
                                    >
                                        {{ method.account_label }}
                                    </span>
                                    <span v-else class="text-xs text-gray-400">Sin cuenta asignada</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <ModalLarge :show="showModal" :on-close="closeModal" :icon="'/img/cuenta-bancaria.png'">
            <template #title>
                {{ editingId ? 'Editar método de pago' : 'Nuevo método de pago' }}
            </template>
            <template #message>
                <span>Datos del método de pago para ventas y tesorería</span>
            </template>
            <template #content>
                <div class="space-y-4">
                    <div>
                        <InputLabel value="Descripción *" class="mb-1.5" />
                        <input
                            v-model="form.description"
                            type="text"
                            class="form-input w-full"
                            placeholder="Ej: Tarjeta Visa, Transferencia Interbank"
                            :disabled="!!editingId && editingMethod?.name_locked"
                        />
                        <p v-if="editingId && editingMethod?.name_locked" class="mt-1 text-xs text-gray-500">
                            El sistema reconoce este método por su nombre (Efectivo o billetera); no se puede cambiar.
                        </p>
                        <InputError :message="form.errors.description" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel value="Número (celular / cuenta)" class="mb-1.5" />
                            <input v-model="form.number" type="text" class="form-input w-full" placeholder="Opcional" />
                            <InputError :message="form.errors.number" class="mt-2" />
                        </div>
                        <div>
                            <InputLabel value="CCI" class="mb-1.5" />
                            <input v-model="form.number_cci" type="text" class="form-input w-full" placeholder="Opcional" />
                            <InputError :message="form.errors.number_cci" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <InputLabel value="Cuenta de Tesorería destino" class="mb-1.5" />
                        <select v-model="form.treasury_account_id" class="form-select w-full">
                            <option :value="null">Sin cuenta asignada</option>
                            <option v-for="account in treasuryAccounts" :key="account.id" :value="account.id">
                                {{ account.label }}
                            </option>
                        </select>
                        <p class="mt-1 text-xs text-gray-500">
                            El dinero cobrado con este método se registra en la cuenta elegida. También determina si el
                            método aparece en el selector de ventas.
                        </p>
                        <p
                            v-if="editingId && !form.treasury_account_id && editingMethod?.account_label"
                            class="mt-1 text-xs text-gray-500"
                        >
                            Cuenta detectada actualmente: {{ editingMethod.account_label }}
                        </p>
                        <InputError :message="form.errors.treasury_account_id" class="mt-2" />
                    </div>
                </div>
            </template>
            <template #buttons>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="save">
                    {{ form.processing ? 'Guardando…' : 'Guardar' }}
                </PrimaryButton>
            </template>
        </ModalLarge>
    </AppLayout>
</template>
