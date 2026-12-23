<script setup>
    import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
    import { Head } from '@inertiajs/vue3';
    import { faGears } from "@fortawesome/free-solid-svg-icons";
    import Pagination from '@/Components/Pagination.vue';
    import Keypad from '@/Components/Keypad.vue';
<<<<<<< HEAD
    import { Link, router, useForm } from '@inertiajs/vue3';
    import { Dropdown, Menu, MenuItem, Input, Select, Textarea, message } from 'ant-design-vue';
    import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
=======
    import { Link, useForm } from '@inertiajs/vue3';
    import { Dropdown, Menu, MenuItem, Input, Select, Textarea } from 'ant-design-vue';
    import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
>>>>>>> a1036bed0bb4b07e426af508e620b67a0327d112
    import Navigation from '@/Components/vristo/layout/Navigation.vue';
    import iconSearch from '@/Components/vristo/icon/icon-search.vue';
    import iconPlus from '@/Components/vristo/icon/icon-plus.vue';
    import iconX from '@/Components/vristo/icon/icon-x.vue';
    // Ayuda de las credenciales de Google Calendar (boton "?" + guia).
    import GoogleCalendarCredentialHelp from 'Modules/Health/Resources/assets/js/Components/GoogleCalendarCredentialHelp.vue';
    import AgentTypingIndicator from 'Modules/CRM/Resources/assets/js/Components/AgentTypingIndicator.vue';
    import { agruparPorPrefijo, filtrarPorPrefijo, ordenarPorCodigo } from '@/utils/agruparParametros';

    const props = defineProps({
        parameters: {
            type: Object,
            default: () => ({}),
        },
        filters: {
            type: Object,
            default: () => ({}),
        },
    });
    const form = useForm({
        search: props.filters.search,
    });

    // Valor con el que llego cada parametro (ultimo guardado confirmado).
    // Sirve para no re-guardar ni avisar cuando el valor no cambio realmente.
    const lastSavedValues = Object.fromEntries(props.parameters.map((p) => [p.id, p.value_default]));

    const updateDefaultValue = (id, value) => {
        if (String(value) === String(lastSavedValues[id] ?? '')) {
            return; // sin cambio real: no golpear el endpoint ni mostrar el aviso
        }
        axios.post(route('parameters_update_default_value',[id]),{
            value_default: value
        }).then(()=>{
            lastSavedValues[id] = value;
            window.alertaSistema('Enhorabuena', 'El parámetro se actualizó correctamente.', 'success');
        });
    }

    // Parámetros confidenciales (pwd): el valor guardado nunca llega al
    // navegador. Solo se envía un valor nuevo, y de forma explícita, para que
    // un clic o un blur accidental no borre una credencial ya registrada.
    const saveSecret = (parameter) => {
        const value = String(parameter.value_default ?? '').trim();

        if (value === '') {
            window.alertaSistema('Atención', 'Escribe el valor nuevo para reemplazar el que ya está guardado.', 'warning');
            return;
        }

        axios.post(route('parameters_update_default_value', [parameter.id]), {
            value_default: value,
        }).then(({ data }) => {
            parameter.value_default = '';
            parameter.has_value = Boolean(data?.has_value ?? true);
            lastSavedValues[parameter.id] = null;
            window.alertaSistema('Enhorabuena', 'La credencial se guardó. No se volverá a mostrar.', 'success');
        }).catch(() => {
            window.alertaSistema('Error', 'No se pudo guardar la credencial.', 'error');
        });
    }

    // La barra de búsqueda queda fija debajo de la cabecera principal (que
    // también es fija) para no tapar el listado al desplazarse.
    const stickyTop = ref(0);
    let observadorCabecera = null;

    const medirCabecera = () => {
        const cabecera = document.querySelector('.main-content > header');

        if (!cabecera) {
            stickyTop.value = 0;
            return;
        }

        const posicion = window.getComputedStyle(cabecera).position;
        const esFija = posicion === 'sticky' || posicion === 'fixed';

        stickyTop.value = esFija ? Math.ceil(cabecera.getBoundingClientRect().height) : 0;
    };

    onMounted(() => {
        medirCabecera();
        window.addEventListener('resize', medirCabecera);

        const cabecera = document.querySelector('.main-content > header');
        if (cabecera && typeof ResizeObserver !== 'undefined') {
            observadorCabecera = new ResizeObserver(medirCabecera);
            observadorCabecera.observe(cabecera);
        }
    });

    onBeforeUnmount(() => {
        window.removeEventListener('resize', medirCabecera);
        observadorCabecera?.disconnect();
    });

    // Envía la búsqueda al servidor (código o descripción).
    const buscar = () => {
        form.get(route('parameters'), { preserveState: true });
    };

    // Vacía el buscador y recarga el listado completo.
    const limpiarBusqueda = () => {
        form.search = '';
        buscar();
    };

    /*
     * Orden y pestañas de la lista.
     *
     * El listado ya llega ordenado por prefijo desde el servidor (P, PC, PN, PW,
     * SC…): primero las letras del código y, dentro de cada prefijo, el número.
     * El botón «Ordenar» de la barra inferior alterna ese orden con el orden
     * alfabético por el código completo, y el botón de al lado muestra los
     * parámetros en pestañas, una por prefijo.
     */
    const criterio = ref('prefijo'); // prefijo | codigo
    const vista = ref('lista'); // lista | pestanas
    const prefijoActivo = ref(null);
    const agentTypingAnimations = [
        { value: 'puntos', label: 'Puntos progresivos' },
        { value: 'rebote', label: 'Puntos con rebote' },
        { value: 'onda', label: 'Barras en onda' },
        { value: 'cursor', label: 'Texto con cursor' },
        { value: 'pulso', label: 'Puntos con pulso' },
    ];

    // Una pestaña por prefijo, en el orden en que llegan (alfabético por
    // prefijo), con cuántos parámetros tiene cada uno.
    const prefijos = computed(() => agruparPorPrefijo(props.parameters));

    const parametrosVisibles = computed(() => {
        const filas = criterio.value === 'codigo'
            ? ordenarPorCodigo(props.parameters)
            : [...props.parameters];

        return vista.value === 'pestanas' && prefijoActivo.value !== null
            ? filtrarPorPrefijo(filas, prefijoActivo.value)
            : filas;
    });

    // Si una búsqueda deja sin resultados al prefijo activo, se vuelve a
    // «Todos» para no mostrar una tabla vacía.
    watch(prefijos, (grupos) => {
        if (prefijoActivo.value !== null && !grupos.some((grupo) => grupo.prefijo === prefijoActivo.value)) {
            prefijoActivo.value = null;
        }
    });

    // Al elegir pestañas se abre la primera para que nunca queden vacías.
    const verPestanas = () => {
        vista.value = 'pestanas';

        if (prefijoActivo.value === null) {
            prefijoActivo.value = prefijos.value[0]?.prefijo ?? '';
        }
    };
</script>

<template>
    <AppLayout title="Parametros">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>
        <Navigation >
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Configuraciones</span>
            </li>
            <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                <span>Parametros</span>
            </li>
        </Navigation>
        <div class="mt-5">
            <!-- ====== Table Section Start -->
            <div class="flex flex-col gap-10">
                <!-- ====== Table One Start -->
                <div class="panel p-0">
                    <!-- Barra fija: búsqueda, acciones, orden y vista siempre visibles -->
                    <div
                        class="parameters-toolbar-sticky sticky z-30 rounded-t-2xl border-b border-gray-200/80 bg-white/95 px-4 py-3 backdrop-blur dark:border-gray-700/60 dark:bg-[#0e1726]/95"
                        :style="{ top: `${stickyTop}px` }"
                    >
                        <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                            <form class="w-full xl:max-w-xl" role="search" @submit.prevent="buscar">
                                <label for="parameters-search" class="sr-only">Buscar parámetro por código o descripción</label>
                                <div class="flex items-stretch gap-2">
                                    <div class="relative min-w-0 flex-1">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500 dark:text-gray-400">
                                            <icon-search class="h-4 w-4" />
                                        </span>
                                        <input
                                            id="parameters-search"
                                            v-model="form.search"
                                            type="text"
                                            autocomplete="off"
                                            class="form-input w-full ltr:pl-9 ltr:pr-9"
                                            placeholder="Código o descripción"
                                        >
                                        <button
                                            v-if="form.search"
                                            type="button"
                                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 transition hover:text-gray-600 dark:hover:text-gray-200"
                                            aria-label="Limpiar búsqueda"
                                            title="Limpiar búsqueda"
                                            @click="limpiarBusqueda"
                                        >
                                            <icon-x class="h-4 w-4" />
                                        </button>
                                    </div>
                                    <button
                                        type="submit"
                                        class="btn btn-primary shrink-0 gap-2 whitespace-nowrap px-3 sm:px-5"
                                        aria-label="Buscar"
                                        :disabled="form.processing"
                                    >
                                        <icon-search class="h-4 w-4" />
                                        <span class="hidden sm:inline">Buscar</span>
                                    </button>
                                </div>
                            </form>
                            <div class="xl:shrink-0">
                                <Keypad>
                                    <template #botones>
                                        <Link :href="route('parameters_create')" class="btn btn-primary gap-2 whitespace-nowrap text-xs uppercase">
                                            <icon-plus class="h-4 w-4" />
                                            Nuevo
                                        </Link>
                                    </template>
                                </Keypad>
                            </div>
                        </div>
                        <!-- Orden y vista: por prefijo (IA, SC, PO...) o por código completo -->
                        <div class="mt-3 flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-gray-100 pt-3 dark:border-white-light/10">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Ordenar</span>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        :class="criterio === 'prefijo' ? 'btn-primary' : 'btn-outline-primary'"
                                        :aria-pressed="criterio === 'prefijo'"
                                        @click="criterio = 'prefijo'"
                                    >
                                        Por prefijo
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        :class="criterio === 'codigo' ? 'btn-primary' : 'btn-outline-primary'"
                                        :aria-pressed="criterio === 'codigo'"
                                        @click="criterio = 'codigo'"
                                    >
                                        Por código
                                    </button>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Vista</span>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        :class="vista === 'lista' ? 'btn-primary' : 'btn-outline-primary'"
                                        :aria-pressed="vista === 'lista'"
                                        @click="vista = 'lista'"
                                    >
                                        Lista
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm"
                                        :class="vista === 'pestanas' ? 'btn-primary' : 'btn-outline-primary'"
                                        :aria-pressed="vista === 'pestanas'"
                                        @click="verPestanas"
                                    >
                                        Pestañas
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Pestañas por prefijo: una por cómo empiezan los códigos de ese momento -->
                    <div v-if="vista === 'pestanas'" class="flex flex-wrap gap-2 px-4 pb-2 pt-3">
                        <button
                            type="button"
                            class="btn"
                            :class="prefijoActivo === null ? 'btn-primary' : 'btn-outline-primary'"
                            @click="prefijoActivo = null"
                        >
                            Todos
                        </button>
                        <button
                            v-for="grupo in prefijos"
                            :key="grupo.prefijo"
                            type="button"
                            class="btn"
                            :class="prefijoActivo === grupo.prefijo ? 'btn-primary' : 'btn-outline-primary'"
                            @click="prefijoActivo = grupo.prefijo"
                        >
                            {{ grupo.prefijo || 'Sin prefijo' }}
                            <span class="opacity-70">({{ grupo.total }})</span>
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr >
                                    <th class="text-center">
                                        Acciones
                                    </th>
                                    <th>
                                        Código
                                    </th>
                                    <th>
                                        Descripción
                                    </th>
                                    <th>
                                        Valor
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(parameter, index) in parametrosVisibles" :key="parameter.id" >
                                    <td>
                                        <Dropdown :placement="'bottomLeft'" arrow>
                                            <button class="border py-1.5 px-2 dropdown-button inline-block text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 focus:ring-4 focus:outline-none focus:ring-gray-200 dark:focus:ring-gray-700 rounded-lg text-sm" type="button">
                                                <font-awesome-icon :icon="faGears" />
                                            </button>
                                            <template #overlay>
                                            <Menu>
                                                <MenuItem>
                                                    <Link :href="route('parameters_edit',parameter.id)" type="Link">Editar</Link>
                                                </MenuItem>
                                                <MenuItem>
                                                    <a href="javascript:;">Eliminar</a>
                                                </MenuItem>
                                            </Menu>
                                            </template>
                                        </Dropdown>
                                    </td>
                                    <td>
                                        <pre>{{ parameter.parameter_code }}</pre>
                                    </td>
                                    <td>
                                        {{ parameter.description }}
                                    </td>
                                    <td>
                                        <template v-if="parameter.parameter_code === 'PC00002'">
                                            <div class="max-w-md space-y-2">
                                                <Select
                                                    v-model:value="parameter.value_default"
                                                    class="w-full"
                                                    :options="agentTypingAnimations"
                                                    @change="updateDefaultValue(parameter.id, parameter.value_default)"
                                                />
                                                <div class="flex min-h-12 items-center gap-3 rounded border border-gray-200 bg-gray-50 px-3 py-2 text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                                    <span class="text-xs text-gray-500 dark:text-gray-400">Vista previa</span>
                                                    <AgentTypingIndicator :animation-type="parameter.value_default" />
                                                </div>
                                            </div>
                                        </template>
                                        <template v-else-if="parameter.control_type == 'in'">
                                            <Input
                                                v-model:value="parameter.value_default"
                                                @pressEnter="updateDefaultValue(parameter.id, parameter.value_default)"
                                            />
                                            <small>presionar enter para guardar cambios</small>
                                        </template>
                                        <template v-else-if="parameter.control_type == 'sq'">
                                            <Select
                                                v-model:value="parameter.value_default"
                                                style="width: 100%"
                                                :options="JSON.parse(parameter.json_query_data).map((obj) => ({value: obj.id, label:obj.description}))"
                                                @change="updateDefaultValue(parameter.id, parameter.value_default)"
                                            />
                                        </template>
                                        <template v-else-if="parameter.control_type == 'sa'">
                                            <Select
                                                v-model:value="parameter.value_default"
                                                style="width: 100%"
                                                :options="JSON.parse(parameter.json_query_data)"
                                                @change="updateDefaultValue(parameter.id, parameter.value_default)"
                                            />
                                        </template>
                                        <template v-else-if="parameter.control_type == 'pwd'">
                                            <div class="flex items-start gap-2">
                                                <Input
                                                    v-model:value="parameter.value_default"
                                                    type="password"
                                                    autocomplete="new-password"
                                                    :placeholder="parameter.has_value ? 'Guardado •••••• — escribe uno nuevo para reemplazarlo' : 'Sin registrar'"
                                                    @pressEnter="saveSecret(parameter)"
                                                />
                                                <!-- ¿De dónde sale este valor? Solo aparece en los parámetros que tienen guía. -->
                                                <GoogleCalendarCredentialHelp :parameter-code="parameter.parameter_code" />
                                                <button
                                                    type="button"
                                                    class="whitespace-nowrap rounded bg-blue-900 px-3 py-1.5 text-xs font-medium uppercase text-white hover:bg-blue-700"
                                                    @click="saveSecret(parameter)"
                                                >
                                                    Reemplazar
                                                </button>
                                            </div>
                                            <small class="text-gray-500">
                                                {{ parameter.has_value
                                                    ? 'Valor confidencial guardado. No se muestra por seguridad.'
                                                    : 'Valor confidencial: aún sin registrar.' }}
                                            </small>
                                        </template>
                                        <template v-else-if="parameter.control_type == 'tx'">
                                            <Textarea
                                                v-model:value="parameter.value_default"
                                                style="width: 100%"
                                                show-count
                                                :maxlength="['P000022', 'P000034', 'P000035', 'P000036', 'P000037'].includes(parameter.parameter_code) ? 100000 : 5000"
                                                :autoSize="{ minRows: 3, maxRows: 20 }"
                                                @blur="updateDefaultValue(parameter.id, parameter.value_default)"
                                                >
                                            </Textarea>
                                            <small v-if="parameter.parameter_code === 'P000022'" class="block text-blue-700 dark:text-blue-300">
                                                Pega aquí el código completo de GTM, GA4 o píxeles, o solo el ID GTM-XXXXXXX.
                                                No pegues el mismo contenedor dos veces ni dejes el ID GA4 fijo en el layout.
                                                Se guarda al salir del campo. Ver detalles en Editar.
                                            </small>
                                        </template>
                                        <template v-else-if="parameter.control_type == 'rdj'">
                                            <div>
                                                <template v-for="(rdj, kec) in JSON.parse(parameter.json_query_data)">
                                                    <label class="inline-flex">
                                                        <input
                                                            v-model="parameter.value_default"
                                                            type="radio"
                                                            :value="rdj.value"
                                                            :name="`radio-j-${index}`"
                                                            class="form-radio rounded-none"
                                                            @change="updateDefaultValue(parameter.id, parameter.value_default)"
                                                        />
                                                        <span>{{ rdj.label }}</span>
                                                    </label>
                                                </template>
                                            </div>
                                        </template>
                                        <template v-else-if="parameter.control_type == 'chj'">
                                            <div>
                                                <template v-for="(rdj, kec) in JSON.parse(parameter.json_query_data)">
                                                    <label class="inline-flex" :for="`checkbox-j-${index}-${kec}`">
                                                        <input
                                                            v-model="parameter.value_default"
                                                            type="checkbox"
                                                            :value="rdj.value"
                                                            :name="`checkbox-j-${index}-${kec}`"
                                                            :id="`checkbox-j-${index}-${kec}`"
                                                            class="form-checkbox"
                                                            @change="updateDefaultValue(parameter.id, rdj.value)"
                                                        />
                                                        <span>{{ rdj.label }}</span>
                                                    </label>
                                                </template>
                                            </div>
                                        </template>
                                        <template v-else-if="parameter.control_type == 'chx'">
                                            <label class="w-12 h-6 relative">
                                                <input
                                                    v-model="parameter.value_default"
                                                    type="checkbox"
                                                    class="custom_switch absolute w-full h-full opacity-0 z-10 cursor-pointer peer"
                                                    :id="`custom_switch_checkbox-${index}`"
                                                    true-value="1"
                                                    false-value="0"
                                                    @change="updateDefaultValue(parameter.id, parameter.value_default)"
                                                />
                                                <span :for="`custom_switch_checkbox-${index}`" class="bg-[#ebedf2] dark:bg-dark block h-full before:absolute before:left-1 before:bg-white dark:before:bg-white-dark dark:peer-checked:before:bg-white before:bottom-1 before:w-4 before:h-4 peer-checked:before:left-7 peer-checked:bg-primary before:transition-all before:duration-300 "></span>
                                            </label>
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </AppLayout>
</template>
