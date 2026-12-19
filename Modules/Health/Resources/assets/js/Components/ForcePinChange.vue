<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';

const page = usePage();

const showModal = ref(false);

// Formulario del cambio obligatorio de PIN. Se usa un modal propio porque
// Aracodito no admite campos de entrada en sus avisos.
const form = reactive({
    email: '',
    password: '',
    new_pin: '',
    new_pin_confirmation: '',
});
const error = ref('');
const processing = ref(false);

const currentDoctor = computed(() => page.props.health?.currentDoctor || null);

const closeModal = () => {
    if (!processing.value) {
        showModal.value = false;
    }
};

const submitPinChange = () => {
    if (processing.value) {
        return;
    }

    error.value = '';

    if (!form.email.trim()) {
        error.value = 'Ingresa tu correo electrónico.';
        return;
    }

    if (!form.password) {
        error.value = 'Ingresa tu contraseña.';
        return;
    }

    if (!/^\d{4}$/.test(form.new_pin || '')) {
        error.value = 'El nuevo PIN debe tener exactamente 4 dígitos.';
        return;
    }

    if (form.new_pin !== form.new_pin_confirmation) {
        error.value = 'El nuevo PIN y su confirmación no coinciden.';
        return;
    }

    processing.value = true;

    axios.post(route('heal_doctors_pin_update'), {
        email: form.email.trim(),
        password: form.password,
        new_pin: form.new_pin,
        new_pin_confirmation: form.new_pin_confirmation,
    })
        .then(() => {
            showModal.value = false;

            // Actualiza el estado compartido para no volver a mostrar el modal
            if (page.props.health?.currentDoctor) {
                page.props.health.currentDoctor.has_custom_pin = true;
            }

            window.alertaSistema('PIN cambiado exitosamente', 'Ya puedes usar tu nuevo PIN de firma.', 'success');
        })
        .catch((requestError) => {
            const errors = requestError.response?.data?.errors || {};
            const message = Object.values(errors).flat().join(' ');

            error.value = message || 'No se pudo cambiar el PIN.';
        })
        .finally(() => {
            processing.value = false;
        });
};

const checkAndForcePinChange = () => {
    const doctor = currentDoctor.value;

    if (!doctor) {
        return;
    }

    // Solo fuerza el cambio si el doctor tiene el PIN por defecto (has_custom_pin === false)
    if (doctor.has_custom_pin) {
        return;
    }

    showModal.value = true;
};

onMounted(() => {
    checkAndForcePinChange();
});
</script>

<template>
    <Modal :show="showModal" max-width="lg" :closeable="!processing" @close="closeModal">
        <form class="p-5" @submit.prevent="submitPinChange">
            <h3 class="text-lg font-semibold">Cambio obligatorio de PIN</h3>

            <div class="mt-4 rounded-md border border-warning/30 bg-warning/10 px-4 py-3 text-warning">
                <div class="text-sm font-semibold">{{ currentDoctor?.name || 'Doctor' }}</div>
                <div class="mt-1 text-xs opacity-80">
                    Por seguridad, debes cambiar tu PIN de firma antes de continuar.
                    El PIN por defecto <strong>1234</strong> no es seguro.
                </div>
            </div>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold" for="fp_email">Correo electrónico</label>
                    <input
                        id="fp_email"
                        v-model="form.email"
                        type="email"
                        class="form-input w-full"
                        placeholder="tu@correo.com"
                        autocomplete="email"
                    />
                    <p class="mt-1 text-xs text-white-dark">Ingresa tu correo del sistema para verificar tu identidad.</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold" for="fp_password">Contraseña</label>
                    <input
                        id="fp_password"
                        v-model="form.password"
                        type="password"
                        class="form-input w-full"
                        placeholder="••••••••"
                        autocomplete="current-password"
                    />
                </div>

                <hr class="border-slate-200 dark:border-slate-700" />

                <div>
                    <label class="mb-1.5 block text-sm font-semibold" for="fp_new_pin">Nuevo PIN (4 dígitos)</label>
                    <input
                        id="fp_new_pin"
                        v-model="form.new_pin"
                        type="password"
                        maxlength="4"
                        inputmode="numeric"
                        class="form-input w-full"
                        placeholder="Nuevo PIN"
                        autocomplete="off"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold" for="fp_new_pin_confirmation">Confirmar nuevo PIN</label>
                    <input
                        id="fp_new_pin_confirmation"
                        v-model="form.new_pin_confirmation"
                        type="password"
                        maxlength="4"
                        inputmode="numeric"
                        class="form-input w-full"
                        placeholder="Repite el PIN"
                        autocomplete="off"
                    />
                </div>
            </div>

            <p v-if="error" class="mt-4 rounded border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">{{ error }}</p>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="btn btn-primary" :disabled="processing">
                    {{ processing ? 'Cambiando PIN...' : 'Cambiar PIN' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
