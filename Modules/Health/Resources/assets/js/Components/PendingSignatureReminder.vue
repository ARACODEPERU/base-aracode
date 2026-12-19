<script setup>
import { onMounted, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import IconX from '@/Components/vristo/icon/icon-x.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});

const show = ref(false);
const localItems = ref([]);
const signingId = ref(null);

const formatDate = (value) => {
    if (!value) {
        return '';
    }

    return new Intl.DateTimeFormat('es-PE', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};

const localDateTimeInputValue = (value = null) => {
    const date = value ? new Date(value) : new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${year}-${month}-${day}T${hours}:${minutes}`;
};

// Formulario propio de firma: hora de firma y PIN del doctor.
const signDialog = reactive({
    show: false,
    item: null,
    signed_at: '',
    pin: '',
    error: '',
    processing: false,
});

const closeSignDialog = () => {
    if (!signDialog.processing) {
        signDialog.show = false;
    }
};

const submitSign = () => {
    if (signDialog.processing || !signDialog.item) {
        return;
    }

    signDialog.error = '';

    if (!signDialog.signed_at) {
        signDialog.error = 'Ingresa la hora de firma.';
        return;
    }

    if (!/^\d{4}$/.test(signDialog.pin || '')) {
        signDialog.error = 'El PIN debe tener 4 números.';
        return;
    }

    const item = signDialog.item;
    signDialog.processing = true;
    signingId.value = item.id;

    axios.post(route('heal_attentions_sign', item.id), {
        pin: signDialog.pin,
        signed_at: signDialog.signed_at,
    })
        .then(() => {
            signDialog.show = false;
            localItems.value = localItems.value.filter((i) => i.id !== item.id);
            signingId.value = null;

            if (!localItems.value.length) {
                show.value = false;
            }

            window.alertaSistema('Atención firmada', 'El documento quedó bloqueado para modificaciones.', 'success');
            router.reload();
        })
        .catch((error) => {
            signingId.value = null;
            const errors = error.response?.data?.errors || {};
            const message = Object.values(errors).flat().join(' ');

            signDialog.error = message || error.response?.data?.message || 'No se pudo firmar la atención.';
        })
        .finally(() => {
            signDialog.processing = false;
        });
};

const signAttention = (item) => {
    Object.assign(signDialog, {
        show: true,
        item,
        signed_at: localDateTimeInputValue(),
        pin: '',
        error: '',
        processing: false,
    });
};

onMounted(() => {
    localItems.value = [...props.items];
    show.value = localItems.value.length > 0;
});
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/60 px-4 py-6">
        <div class="panel w-full max-w-3xl overflow-hidden rounded-lg border-0 p-0">
            <div class="flex items-center justify-between bg-[#fbfbfb] px-5 py-3 dark:bg-[#121c2c]">
                <div>
                    <h3 class="text-lg font-semibold">Atenciones pendientes de firma</h3>
                    <p class="text-sm text-white-dark">Revisa y firma las atenciones que aún están abiertas.</p>
                </div>
                <button type="button" class="text-white-dark hover:text-danger" @click="show = false">
                    <IconX class="h-5 w-5" />
                </button>
            </div>

            <div class="max-h-[60vh] overflow-y-auto p-5">
                <div class="space-y-3">
                    <div
                        v-for="item in localItems"
                        :key="item.id"
                        class="flex flex-col gap-3 rounded border border-[#e0e6ed] p-3 dark:border-[#1b2e4b] sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <div class="font-semibold">{{ item.patient_name || 'Paciente no registrado' }}</div>
                            <div class="mt-1 text-sm text-white-dark">
                                {{ formatDate(item.attention_at) }} · {{ item.doctor_name || 'Sin doctor' }}
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="btn btn-danger btn-sm whitespace-nowrap"
                                :class="{ 'opacity-50 cursor-not-allowed': signingId === item.id }"
                                :disabled="signingId === item.id"
                                @click="signAttention(item)"
                            >
                                <svg v-if="signingId === item.id" class="inline-block h-4 w-4 animate-spin ltr:mr-2 rtl:ml-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10" stroke-dasharray="31.4 31.4" stroke-linecap="round" />
                                </svg>
                                {{ signingId === item.id ? 'Firmando...' : 'Firmar atención' }}
                            </button>
                            <Link :href="route('heal_attentions_edit', item.id)" class="btn btn-primary btn-sm whitespace-nowrap">
                                Ver atención
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end border-t border-[#e0e6ed] px-5 py-4 dark:border-[#1b2e4b]">
                <button type="button" class="btn btn-outline-dark" @click="show = false">Cerrar</button>
            </div>
        </div>

        <!-- Formulario para firmar la atención -->
        <Modal :show="signDialog.show" max-width="lg" :closeable="!signDialog.processing" @close="closeSignDialog">
            <form class="p-5" @submit.prevent="submitSign">
                <h3 class="text-lg font-semibold">Firmar atención</h3>

                <div v-if="signDialog.item" class="mt-4 space-y-3">
                    <div class="rounded border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-semibold">{{ signDialog.item.patient_name || 'Paciente' }}</div>
                            <span class="text-xs text-white-dark">{{ formatDate(signDialog.item.attention_at) }}</span>
                        </div>
                        <div class="mt-2 text-sm">
                            <span class="font-medium">Dr. </span>{{ signDialog.item.doctor_name || 'Sin doctor' }}
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold" for="sign_signed_at">Hora de firma</label>
                        <input id="sign_signed_at" v-model="signDialog.signed_at" type="datetime-local" class="form-input w-full" />
                        <p class="mt-1 text-xs text-white-dark">Debe ser posterior al inicio de la atención.</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold" for="sign_pin">PIN del doctor</label>
                        <input
                            id="sign_pin"
                            v-model="signDialog.pin"
                            type="password"
                            maxlength="4"
                            inputmode="numeric"
                            class="form-input w-full"
                            placeholder="4 números"
                            autocomplete="off"
                        />
                    </div>
                </div>

                <p v-if="signDialog.error" class="mt-4 rounded border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">{{ signDialog.error }}</p>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn btn-dark" :disabled="signDialog.processing" @click="closeSignDialog">Cancelar</button>
                    <button type="submit" class="btn btn-danger" :disabled="signDialog.processing">
                        {{ signDialog.processing ? 'Firmando...' : 'Firmar atención' }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
