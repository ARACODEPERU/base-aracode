<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import ModalMedium from '@/Components/ModalMedium.vue';
import { faPlus, faPen, faTrash } from '@fortawesome/free-solid-svg-icons';

const props = defineProps({
    prices: { type: Array, default: () => [] },
    providers: { type: Array, default: () => [] },
    speechPrices: { type: Array, default: () => [] },
    // El costo real solo llega (y se muestra) para el rol admin.
    canSeeCost: { type: Boolean, default: false },
    // El precio al usuario final llega con el permiso ia_precio_venta.
    canSeeSale: { type: Boolean, default: false },
});

const modalAbierto = ref(false);
const editando = ref(null);
const guardando = ref(false);

const form = reactive({
    provider: 'openai',
    model: '',
    input: 0,
    output: 0,
    sale_input: null,
    sale_output: null,
    active: true,
});

// Precio de voz: dólares por minuto de audio.
const modalVozAbierto = ref(false);
const editandoVoz = ref(null);
const guardandoVoz = ref(false);

const formVoz = reactive({
    provider: 'openai',
    model: '',
    per_minute: 0,
    sale_per_minute: null,
    active: true,
});

const proveedorLabel = (value) => props.providers.find((p) => p.value === value)?.label || value;

const usd = (valor) => `US$ ${Number(valor || 0).toFixed(4)}`;

// El minuto de audio cuesta menos de un centavo: se muestran 6 decimales.
const usdMinuto = (valor) => `US$ ${Number(valor || 0).toFixed(6)}`;

const abrirNuevo = () => {
    editando.value = null;
    form.provider = 'openai';
    form.model = '';
    form.input = 0;
    form.output = 0;
    form.sale_input = null;
    form.sale_output = null;
    form.active = true;
    modalAbierto.value = true;
};

const abrirEdicion = (price) => {
    editando.value = price;
    form.provider = price.provider;
    form.model = price.model;
    form.input = price.input ?? 0;
    form.output = price.output ?? 0;
    form.sale_input = price.sale_input ?? null;
    form.sale_output = price.sale_output ?? null;
    form.active = price.active;
    modalAbierto.value = true;
};

const cerrar = () => {
    if (guardando.value) {
        return;
    }

    modalAbierto.value = false;
    editando.value = null;
};

const guardar = async () => {
    if (guardando.value) {
        return;
    }

    guardando.value = true;

    try {
        const url = editando.value
            ? route('ai_precios_update', editando.value.id)
            : route('ai_precios_store');

        const { data } = editando.value
            ? await axios.put(url, { ...form })
            : await axios.post(url, { ...form });

        modalAbierto.value = false;
        editando.value = null;
        window.alertaSistema('Precio guardado', data.message, 'success');
        router.reload({ only: ['prices'] });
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

const abrirNuevaVoz = () => {
    editandoVoz.value = null;
    formVoz.provider = 'openai';
    formVoz.model = '';
    formVoz.per_minute = 0;
    formVoz.sale_per_minute = null;
    formVoz.active = true;
    modalVozAbierto.value = true;
};

const abrirEdicionVoz = (price) => {
    editandoVoz.value = price;
    formVoz.provider = price.provider;
    formVoz.model = price.model;
    formVoz.per_minute = price.per_minute ?? 0;
    formVoz.sale_per_minute = price.sale_per_minute ?? null;
    formVoz.active = price.active;
    modalVozAbierto.value = true;
};

const cerrarVoz = () => {
    if (guardandoVoz.value) {
        return;
    }

    modalVozAbierto.value = false;
    editandoVoz.value = null;
};

const guardarVoz = async () => {
    if (guardandoVoz.value) {
        return;
    }

    guardandoVoz.value = true;

    try {
        const url = editandoVoz.value
            ? route('ai_precios_speech_update', editandoVoz.value.id)
            : route('ai_precios_speech_store');

        const { data } = editandoVoz.value
            ? await axios.put(url, { ...formVoz })
            : await axios.post(url, { ...formVoz });

        modalVozAbierto.value = false;
        editandoVoz.value = null;
        window.alertaSistema('Precio de voz guardado', data.message, 'success');
        router.reload({ only: ['prices', 'speechPrices'] });
    } catch (error) {
        const errores = error.response?.data?.errors || {};
        const primero = Object.values(errores).flat()[0];

        window.alertaSistema(
            'No se pudo guardar',
            primero || error.response?.data?.message || 'Revisa los datos e intenta nuevamente.',
            'error'
        );
    } finally {
        guardandoVoz.value = false;
    }
};

const eliminarVoz = async (price) => {
    const borrar = async () => {
        const { data } = await axios.delete(route('ai_precios_speech_destroy', price.id));
        router.reload({ only: ['prices', 'speechPrices'] });

        return { message: data.message, type: 'success' };
    };

    const result = await window.alertaSistema(
        'Eliminar precio de voz',
        `Se quitará la tarifa de ${price.model}. Se usará la tarifa de respaldo hasta que cargues otra.`,
        'warning',
        {
            duration: 0,
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            loadingText: 'Eliminando precio...',
            errorMessage: 'No se pudo eliminar el precio.',
            showLoaderOnConfirm: true,
            onConfirm: borrar,
            preConfirm: borrar,
        }
    );

    if (!result?.isConfirmed) {
        return;
    }

    if (window.alertaSistema.enAracodito?.()) {
        return;
    }

    if (result.value) {
        window.alertaSistema('Precio de voz eliminado', result.value.message, 'success');
    }
};

const eliminar = async (price) => {
    const borrar = async () => {
        const { data } = await axios.delete(route('ai_precios_destroy', price.id));
        router.reload({ only: ['prices'] });

        return { message: data.message, type: 'success' };
    };

    const result = await window.alertaSistema(
        'Eliminar precio',
        `Se quitará la tarifa de ${price.model}. Se usará la tarifa de respaldo hasta que cargues otra.`,
        'warning',
        {
            duration: 0,
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            loadingText: 'Eliminando precio...',
            errorMessage: 'No se pudo eliminar el precio.',
            showLoaderOnConfirm: true,
            onConfirm: borrar,
            preConfirm: borrar,
        }
    );

    if (!result?.isConfirmed) {
        return;
    }

    if (window.alertaSistema.enAracodito?.()) {
        return;
    }

    if (result.value) {
        window.alertaSistema('Precio eliminado', result.value.message, 'success');
    }
};
</script>

<template>
    <AppLayout title="Precios de IA">
        <Head title="Precios de IA">
            <meta name="aracodito-view" content="new" />
        </Head>

        <Navigation :routeModule="route('ai_dashboard')" :titleModule="'IA'">
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Precios</span>
            </li>
        </Navigation>

        <div class="mt-5 space-y-5">
            <div class="panel flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold">Tarifas por modelo</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        En dólares por millón de tokens.
                        <template v-if="canSeeCost">
                            El <strong>costo real</strong> es lo que cobra el proveedor y solo lo ve el rol admin.
                        </template>
                        <template v-if="canSeeSale">
                            El <strong>precio al usuario</strong> es lo que se cobra al usuario final; si queda vacío, no se cobra.
                        </template>
                    </p>
                </div>
                <button type="button" class="btn btn-primary" @click="abrirNuevo">
                    <font-awesome-icon :icon="faPlus" class="mr-1" /> Nuevo precio
                </button>
            </div>

            <div class="panel">
                <div class="table-responsive">
                    <table class="table-hover w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left dark:border-gray-700">
                                <th class="p-4 font-semibold">Proveedor</th>
                                <th class="p-4 font-semibold">Modelo</th>
                                <th v-if="canSeeCost" class="p-4 text-right font-semibold">Costo real · entrada</th>
                                <th v-if="canSeeCost" class="p-4 text-right font-semibold">Costo real · salida</th>
                                <th v-if="canSeeSale" class="p-4 text-right font-semibold">Precio usuario · entrada</th>
                                <th v-if="canSeeSale" class="p-4 text-right font-semibold">Precio usuario · salida</th>
                                <th class="p-4 font-semibold">Estado</th>
                                <th class="p-4 text-right font-semibold">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="price in prices" :key="price.id" class="border-b border-gray-100 dark:border-gray-800">
                                <td class="p-4 capitalize">{{ price.provider }}</td>
                                <td class="p-4 font-mono">{{ price.model }}</td>
                                <td v-if="canSeeCost" class="p-4 text-right">{{ usd(price.input) }}</td>
                                <td v-if="canSeeCost" class="p-4 text-right">{{ usd(price.output) }}</td>
                                <td v-if="canSeeSale" class="p-4 text-right">
                                    {{ price.sale_input !== null && price.sale_input !== undefined ? usd(price.sale_input) : '—' }}
                                </td>
                                <td v-if="canSeeSale" class="p-4 text-right">
                                    {{ price.sale_output !== null && price.sale_output !== undefined ? usd(price.sale_output) : '—' }}
                                </td>
                                <td class="p-4">
                                    <span
                                        class="rounded px-2 py-1 text-xs"
                                        :class="price.active ? 'bg-success/20 text-success' : 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300'"
                                    >
                                        {{ price.active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="p-4 text-right">
                                    <button type="button" class="btn btn-sm btn-outline-primary mr-1" @click="abrirEdicion(price)">
                                        <font-awesome-icon :icon="faPen" />
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="eliminar(price)">
                                        <font-awesome-icon :icon="faTrash" />
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!prices.length">
                                <td :colspan="4 + (canSeeCost ? 2 : 0) + (canSeeSale ? 2 : 0)" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                    No hay tarifas cargadas. Se usan las tarifas de respaldo del sistema.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tarifas del audio (dictado y reconocimiento de voz), por minuto. -->
            <div class="panel">
                <div class="flex flex-col gap-3 border-b border-gray-200 p-5 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold">Tarifas del dictado por voz</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            En dólares por minuto de audio. El sistema las usa para calcular el costo del dictado y del reconocimiento de voz; puedes editarlas.
                            <template v-if="canSeeSale"> El <strong>precio al usuario</strong> es lo que se cobra al usuario final.</template>
                        </p>
                    </div>
                    <button type="button" class="btn btn-primary" @click="abrirNuevaVoz">
                        <font-awesome-icon :icon="faPlus" class="mr-1" /> Nuevo precio de voz
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table-hover w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left dark:border-gray-700">
                                <th class="p-4 font-semibold">Proveedor</th>
                                <th class="p-4 font-semibold">Modelo</th>
                                <th v-if="canSeeCost" class="p-4 text-right font-semibold">Costo real · por minuto</th>
                                <th v-if="canSeeSale" class="p-4 text-right font-semibold">Precio usuario · por minuto</th>
                                <th class="p-4 font-semibold">Estado</th>
                                <th class="p-4 text-right font-semibold">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="tarifa in speechPrices" :key="tarifa.id" class="border-b border-gray-100 dark:border-gray-800">
                                <td class="p-4">{{ proveedorLabel(tarifa.provider) }}</td>
                                <td class="p-4 font-mono">{{ tarifa.model }}</td>
                                <td v-if="canSeeCost" class="p-4 text-right">{{ usdMinuto(tarifa.per_minute) }}</td>
                                <td v-if="canSeeSale" class="p-4 text-right">
                                    {{ tarifa.sale_per_minute !== null && tarifa.sale_per_minute !== undefined ? usdMinuto(tarifa.sale_per_minute) : '—' }}
                                </td>
                                <td class="p-4">
                                    <span
                                        class="rounded px-2 py-1 text-xs"
                                        :class="tarifa.active ? 'bg-success/20 text-success' : 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300'"
                                    >
                                        {{ tarifa.active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="p-4 text-right">
                                    <button type="button" class="btn btn-sm btn-outline-primary mr-1" @click="abrirEdicionVoz(tarifa)">
                                        <font-awesome-icon :icon="faPen" />
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" @click="eliminarVoz(tarifa)">
                                        <font-awesome-icon :icon="faTrash" />
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!speechPrices.length">
                                <td :colspan="4 + (canSeeCost ? 1 : 0) + (canSeeSale ? 1 : 0)" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                    No hay tarifas de audio configuradas.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <ModalMedium :show="modalAbierto" :on-close="cerrar">
            <template #title>{{ editando ? 'Editar precio' : 'Nuevo precio' }}</template>
            <template #message>
                <span>Tarifa en USD por millón de tokens.</span>
            </template>
            <template #content>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Proveedor</label>
                        <select v-model="form.provider" class="form-select w-full">
                            <option v-for="option in providers" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Modelo</label>
                        <input v-model="form.model" type="text" class="form-input w-full" placeholder="gpt-4.1-mini" />
                    </div>
                    <template v-if="canSeeCost">
                        <div>
                            <label class="mb-1 block text-sm font-medium">Costo real · entrada / millón (USD)</label>
                            <input v-model="form.input" type="number" min="0" step="0.0001" class="form-input w-full" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">Costo real · salida / millón (USD)</label>
                            <input v-model="form.output" type="number" min="0" step="0.0001" class="form-input w-full" />
                        </div>
                    </template>
                    <template v-if="canSeeSale">
                        <div>
                            <label class="mb-1 block text-sm font-medium">Precio usuario · entrada / millón (USD)</label>
                            <input v-model="form.sale_input" type="number" min="0" step="0.0001" class="form-input w-full" placeholder="Sin cobro" />
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">Precio usuario · salida / millón (USD)</label>
                            <input v-model="form.sale_output" type="number" min="0" step="0.0001" class="form-input w-full" placeholder="Sin cobro" />
                        </div>
                    </template>
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm">
                            <input v-model="form.active" type="checkbox" class="form-checkbox" />
                            Tarifa activa
                        </label>
                    </div>
                </div>
            </template>
            <template #buttons>
                <button type="button" class="btn btn-outline-primary" :disabled="guardando" @click="cerrar">Cancelar</button>
                <button type="button" class="btn btn-primary" :disabled="guardando" @click="guardar">
                    <span v-if="guardando" class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    {{ guardando ? 'Guardando...' : 'Guardar' }}
                </button>
            </template>
        </ModalMedium>

        <ModalMedium :show="modalVozAbierto" :on-close="cerrarVoz">
            <template #title>{{ editandoVoz ? 'Editar precio de voz' : 'Nuevo precio de voz' }}</template>
            <template #message>
                <span>Tarifa en USD por minuto de audio.</span>
            </template>
            <template #content>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Proveedor</label>
                        <select v-model="formVoz.provider" class="form-select w-full">
                            <option v-for="option in providers" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Modelo</label>
                        <input v-model="formVoz.model" type="text" class="form-input w-full" placeholder="gpt-4o-mini-transcribe" />
                    </div>
                    <div v-if="canSeeCost">
                        <label class="mb-1 block text-sm font-medium">Costo real · por minuto (USD)</label>
                        <input v-model="formVoz.per_minute" type="number" min="0" step="0.000001" class="form-input w-full" />
                    </div>
                    <div v-if="canSeeSale">
                        <label class="mb-1 block text-sm font-medium">Precio usuario · por minuto (USD)</label>
                        <input v-model="formVoz.sale_per_minute" type="number" min="0" step="0.000001" class="form-input w-full" placeholder="Sin cobro" />
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm">
                            <input v-model="formVoz.active" type="checkbox" class="form-checkbox" />
                            Tarifa activa
                        </label>
                    </div>
                </div>
            </template>
            <template #buttons>
                <button type="button" class="btn btn-outline-primary" :disabled="guardandoVoz" @click="cerrarVoz">Cancelar</button>
                <button type="button" class="btn btn-primary" :disabled="guardandoVoz" @click="guardarVoz">
                    <span v-if="guardandoVoz" class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                    {{ guardandoVoz ? 'Guardando...' : 'Guardar' }}
                </button>
            </template>
        </ModalMedium>
    </AppLayout>
</template>
