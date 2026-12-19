<script setup>
    import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
    import { Link, Head } from '@inertiajs/vue3';
    import { ref, onMounted } from 'vue';
    import IconPencilPaper from '@/Components/vristo/icon/icon-pencil-paper.vue';
    import IconInfoCircle from '@/Components/vristo/icon/icon-info-circle.vue';
    import IconMail from '@/Components/vristo/icon/icon-mail.vue';
    import IconCalendar from '@/Components/vristo/icon/icon-calendar.vue';
    import iconMapPin from '@/Components/vristo/icon/icon-map-pin.vue';
    import iconPhone from '@/Components/vristo/icon/icon-phone.vue';
    import { faFile, faHeartPulse, faSyringe, faVirus } from "@fortawesome/free-solid-svg-icons";

    const props = defineProps({
        patient: {
            type: Object,
            default: () => ({}),
        }
    });

    const baseUrl = assetUrl;

    const getImage = (path) => {
        return baseUrl + 'storage/'+ path;
    }

    // Secciones del panel lateral. "historia" navega a otra página; las demás cambian el contenido de la derecha.
    const seccionActiva = ref('perfil');
    const secciones = [
        { clave: 'perfil', texto: 'Perfil', icono: faFile },
        { clave: 'diagnosticos', texto: 'Diagnósticos', icono: faHeartPulse },
        { clave: 'tratamientos', texto: 'Medicamentos y tratamientos', icono: faSyringe },
        { clave: 'alergias', texto: 'Alergias', icono: faVirus },
    ];

    // Resumen clínico que ya expone el módulo de atenciones.
    const resumen = ref(null);
    const cargandoResumen = ref(false);
    const errorResumen = ref('');

    const cargarResumen = async () => {
        cargandoResumen.value = true;
        errorResumen.value = '';
        try {
            const respuesta = await axios.get(route('heal_attentions_patient_summary', props.patient.id));
            resumen.value = respuesta.data;
        } catch (error) {
            errorResumen.value = 'No se pudo cargar la información clínica. Intente de nuevo.';
        } finally {
            cargandoResumen.value = false;
        }
    };

    onMounted(cargarResumen);

    const formatoFecha = (fecha) => {
        if (!fecha) return '';
        return new Date(fecha).toLocaleDateString('es-PE');
    };

    const tieneDatos = (lista) => Array.isArray(lista) && lista.length > 0;
</script>
<template>
    <AppLayout title="Pacientes">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>
        <div>
            <ul class="flex space-x-2 rtl:space-x-reverse">
                <li>
                    <span class="text-primary">Salud</span>
                </li>
                <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                    <Link :href="route('heal_patients_list')" class="text-primary hover:underline">Pacientes</Link>
                </li>
                <li class="before:content-['/'] ltr:before:mr-2 rtl:before:ml-2">
                    <span>{{ patient.person.full_name }}</span>
                </li>
            </ul>
            <div class="pt-5">
                <div class="grid grid-cols-1 lg:grid-cols-3 xl:grid-cols-4 gap-5 mb-5">
                    <div>
                        <div class="bg-[#FFFFFF] flex flex-col rounded-md border border-[#e0e6ed] dark:border-[#1b2e4b]">
                            <div class="flex bg-primary text-white border-b border-[#e0e6ed] dark:border-[#1b2e4b] px-4 py-2.5" >
                                <div class="ltr:mr-3 rtl:ml-3">
                                    <img v-if="patient.person.image" :src="getImage(patient.person.image)" alt="" class="rounded-full w-12 h-12 object-cover bg-[#ffffff]" />
                                    <img v-else :src="'https://ui-avatars.com/api/?name='+patient.person.full_name+'&size=504&rounded=true'" :alt="patient.person.full_name" class="rounded-full w-12 h-12 object-cover bg-[#ffffff]" />
                                </div>
                                <div class="flex-1 font-semibold">
                                    <h6 class="mb-1 text-base">{{ patient.person.full_name }}</h6>
                                    <p class="text-xs">{{ patient.person.email }}</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2 justify-between border-b border-[#e0e6ed] px-4 py-2.5">
                                <Link v-can="'heal_citas_listado'" :href="route('heal_agendas_list', { patient_id: patient.id })" class="btn btn-primary btn-sm">
                                    Crear cita
                                </Link>
                                <Link :href="route('heal_procedure_charges_list', { search: patient.person.full_name })" class="btn btn-warning btn-sm">
                                    Cobrar
                                </Link>
                            </div>
                            <Link
                                v-for="seccion in secciones"
                                :key="seccion.clave"
                                href="javascript:;"
                                @click.prevent="seccionActiva = seccion.clave"
                                class="flex border-b border-[#e0e6ed] dark:border-[#1b2e4b] px-4 py-2.5 hover:bg-[#eee] dark:hover:bg-[#eee]/10"
                                :class="{ 'bg-[#eee] dark:bg-[#eee]/10': seccionActiva === seccion.clave }"
                                :aria-current="seccionActiva === seccion.clave ? 'true' : undefined"
                            >
                                <div class="ltr:mr-2 rtl:ml-2.5 mt-0.5 text-primary">
                                    <font-awesome-icon :icon="seccion.icono" class="w-5 h-5" />
                                </div>
                                <div class="flex-1 font-semibold">
                                    <h6 class="text-base">{{ seccion.texto }}</h6>
                                </div>
                            </Link>
                            <Link :href="route('heal_patients_story', patient.id)" class="flex border-b border-[#e0e6ed] dark:border-[#1b2e4b] px-4 py-2.5 hover:bg-[#eee] dark:hover:bg-[#eee]/10">
                                <div class="ltr:mr-2 rtl:ml-2.5 mt-0.5 text-primary">
                                    <font-awesome-icon :icon="faFile" class="w-5 h-5" />
                                </div>
                                <div class="flex-1 font-semibold">
                                    <h6 class="text-base">Historia clínica completa</h6>
                                </div>
                            </Link>
                        </div>
                    </div>

                    <div class="lg:col-span-2 xl:col-span-3">
                        <div v-if="seccionActiva === 'perfil'" class="panel">
                            <div class="flex items-center justify-between mb-5">
                                <h5 class="font-semibold text-lg dark:text-white-light">Perfil</h5>
                                <Link v-can="'heal_pacientes_editar'" :href="route('heal_patients_edit', patient.person.id)" class="ltr:ml-auto rtl:mr-auto btn btn-primary p-2 rounded-full" aria-label="Editar perfil">
                                    <icon-pencil-paper />
                                </Link>
                            </div>
                            <div class="mb-5">
                                <div class="flex flex-col justify-center items-center">
                                    <img v-if="patient.person.image" :src="getImage(patient.person.image)" alt="" class="w-24 h-24 rounded-full object-cover mb-5" />
                                    <img v-else :src="'https://ui-avatars.com/api/?name='+patient.person.full_name+'&size=504&rounded=true'" :alt="patient.person.full_name" class="w-24 h-24 rounded-full object-cover mb-5" />
                                    <p class="font-semibold text-primary text-xl">{{ patient.person.full_name }}</p>
                                </div>
                                <ul class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-4 font-semibold text-white-dark">
                                    <li class="flex items-center gap-2">
                                        <icon-info-circle class="shrink-0" />
                                        <span>{{ patient.person.number }}</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <icon-calendar class="shrink-0" />
                                        <span>{{ patient.person.birthdate }}<template v-if="resumen?.patient?.age !== undefined && resumen?.patient?.age !== null"> ({{ resumen.patient.age }} años)</template></span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <icon-map-pin class="shrink-0" />
                                        <span>{{ patient.person.address }}</span>
                                    </li>
                                    <li class="flex items-center gap-2 min-w-0">
                                        <icon-mail class="w-5 h-5 shrink-0" />
                                        <span class="text-primary truncate">{{ patient.person.email }}</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <icon-phone class="shrink-0" />
                                        <span class="whitespace-nowrap" dir="ltr">{{ patient.person.telephone }}</span>
                                    </li>
                                </ul>
                                <div v-if="resumen?.last_attention" class="mt-6 text-center text-white-dark">
                                    Última atención: {{ formatoFecha(resumen.last_attention.attention_at) }}
                                </div>
                            </div>
                        </div>

                        <div v-else class="panel">
                            <div class="flex items-center justify-between mb-5">
                                <h5 class="font-semibold text-lg dark:text-white-light">
                                    {{ secciones.find((s) => s.clave === seccionActiva)?.texto }}
                                </h5>
                            </div>

                            <div v-if="cargandoResumen" class="py-10 text-center text-white-dark" role="status">Cargando información clínica...</div>

                            <div v-else-if="errorResumen" class="py-10 text-center">
                                <p class="text-danger mb-4">{{ errorResumen }}</p>
                                <button type="button" class="btn btn-outline-primary" @click="cargarResumen">Reintentar</button>
                            </div>

                            <template v-else-if="resumen">
                                <div v-if="seccionActiva === 'diagnosticos'">
                                    <p v-if="!tieneDatos(resumen.diagnoses)" class="py-10 text-center text-white-dark">Aún no hay diagnósticos registrados.</p>
                                    <ul v-else class="divide-y divide-[#e0e6ed] dark:divide-[#1b2e4b]">
                                        <li v-for="item in resumen.diagnoses" :key="item.id" class="py-3">
                                            <p class="font-semibold">{{ item.diagnosis }}</p>
                                            <p class="text-xs text-white-dark">{{ formatoFecha(item.attention_at) }}</p>
                                        </li>
                                    </ul>
                                </div>

                                <div v-else-if="seccionActiva === 'tratamientos'">
                                    <p v-if="!tieneDatos(resumen.treatments)" class="py-10 text-center text-white-dark">Aún no hay tratamientos registrados.</p>
                                    <ul v-else class="divide-y divide-[#e0e6ed] dark:divide-[#1b2e4b]">
                                        <li v-for="item in resumen.treatments" :key="item.id" class="py-3">
                                            <p class="font-semibold">{{ item.treatment_plan }}</p>
                                            <p class="text-xs text-white-dark">{{ formatoFecha(item.attention_at) }}</p>
                                        </li>
                                    </ul>
                                </div>

                                <div v-else-if="seccionActiva === 'alergias'">
                                    <p v-if="!tieneDatos(resumen.allergies)" class="py-10 text-center text-white-dark">No hay alergias registradas para este paciente.</p>
                                    <ul v-else class="divide-y divide-[#e0e6ed] dark:divide-[#1b2e4b]">
                                        <li v-for="item in resumen.allergies" :key="item.id" class="py-3">
                                            <p class="font-semibold">{{ item.title }}</p>
                                            <p v-if="item.description" class="text-sm text-white-dark">{{ item.description }}</p>
                                        </li>
                                    </ul>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
