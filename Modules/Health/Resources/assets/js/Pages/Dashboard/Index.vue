<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import IconCalendarDay from '@/Components/vristo/icon/icon-calendar-day.vue';
import IconNotesEdit from '@/Components/vristo/icon/icon-notes-edit.vue';
import IconUsers from '@/Components/vristo/icon/icon-users.vue';
import IconClock from '@/Components/vristo/icon/icon-clock.vue';
import IconUserPlus from '@/Components/vristo/icon/icon-user-plus.vue';
import IconPlus from '@/Components/vristo/icon/icon-plus.vue';
import PendingSignatureReminder from '../../Components/PendingSignatureReminder.vue';

const props = defineProps({
    today: {
        type: String,
        default: '',
    },
    stats: {
        type: Object,
        default: () => ({
            appointments_today: 0,
            pending_signatures: 0,
            patients_total: 0,
        }),
    },
    todayAppointments: {
        type: Array,
        default: () => [],
    },
    pendingSignatures: {
        type: Array,
        default: () => [],
    },
});

const fechaHoy = computed(() => {
    const base = props.today ? new Date(`${props.today}T00:00:00`) : new Date();

    return base.toLocaleDateString('es-PE', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
});

const estadoCita = (status) => {
    if (status === '2') return { texto: 'Atendida', clases: 'badge bg-success/10 text-success' };
    if (status === '3') return { texto: 'No asistió', clases: 'badge bg-danger/10 text-danger' };
    return { texto: 'Pendiente', clases: 'badge bg-warning/10 text-warning' };
};

const tarjetas = computed(() => [
    {
        title: 'Citas de hoy',
        value: props.stats.appointments_today ?? 0,
        icon: IconCalendarDay,
        color: 'text-primary bg-primary/10',
        route: route('heal_agendas_list'),
        permission: 'heal_citas_listado',
        action: 'Ver agenda',
    },
    {
        title: 'Pendientes de firma',
        value: props.stats.pending_signatures ?? 0,
        icon: IconNotesEdit,
        color: 'text-warning bg-warning/10',
        route: route('heal_attentions_list', { signature: 'pending' }),
        permission: 'heal_atenciones_listado',
        action: 'Ver atenciones',
    },
    {
        title: 'Pacientes registrados',
        value: props.stats.patients_total ?? 0,
        icon: IconUsers,
        color: 'text-success bg-success/10',
        route: route('heal_patients_list'),
        permission: 'heal_pacientes_listado',
        action: 'Ver pacientes',
    },
]);
</script>

<template>
    <AppLayout title="Salud">
        <Head>
            <meta name="aracodito-view" content="new" />
            <title>Salud</title>
        </Head>

        <PendingSignatureReminder :items="pendingSignatures" />

        <Navigation :routeModule="route('health_dashboard')" :titleModule="'Salud'"></Navigation>

        <div class="space-y-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h5 class="text-lg font-semibold dark:text-white-light">Resumen de hoy</h5>
                    <p class="text-sm capitalize text-white-dark">{{ fechaHoy }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link v-can="'heal_pacientes_nuevo'" :href="route('heal_patients_create')" class="btn btn-outline-primary gap-2">
                        <IconUserPlus class="h-4 w-4" />
                        Nuevo paciente
                    </Link>
                    <Link v-can="'heal_atenciones_nuevo'" :href="route('heal_attentions_create')" class="btn btn-primary gap-2">
                        <IconPlus class="h-4 w-4" />
                        Nueva atención
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="tarjeta in tarjetas" :key="tarjeta.title" v-can="tarjeta.permission" class="panel">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-white-dark">{{ tarjeta.title }}</p>
                            <p class="mt-1 text-2xl font-bold dark:text-white-light">{{ tarjeta.value }}</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-full" :class="tarjeta.color">
                            <component :is="tarjeta.icon" class="h-5 w-5" />
                        </span>
                    </div>
                    <Link :href="tarjeta.route" class="mt-4 inline-flex text-sm font-semibold text-primary hover:underline">
                        {{ tarjeta.action }}
                    </Link>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div v-can="'heal_citas_listado'" class="panel">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h5 class="text-base font-semibold dark:text-white-light">Citas de hoy</h5>
                        <Link :href="route('heal_agendas_list')" class="text-sm font-semibold text-primary hover:underline">Ir a la agenda</Link>
                    </div>

                    <div v-if="todayAppointments.length" class="space-y-2">
                        <div
                            v-for="cita in todayAppointments"
                            :key="cita.id"
                            class="flex flex-col gap-2 rounded-md border border-white-light p-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1b2e4b]"
                        >
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                    <IconClock class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="font-semibold dark:text-white-light">{{ cita.time }} · {{ cita.patient || 'Paciente sin nombre' }}</p>
                                    <p class="text-xs text-white-dark">{{ cita.doctor || 'Sin doctor asignado' }}</p>
                                </div>
                            </div>
                            <span :class="estadoCita(cita.status).clases">{{ estadoCita(cita.status).texto }}</span>
                        </div>
                    </div>
                    <p v-else class="rounded-md bg-white-light/40 p-4 text-center text-sm text-white-dark dark:bg-[#1b2e4b]/40">
                        No hay citas agendadas para hoy.
                    </p>
                </div>

                <div v-can="'heal_atenciones_listado'" class="panel">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h5 class="text-base font-semibold dark:text-white-light">Atenciones pendientes de firma</h5>
                        <Link :href="route('heal_attentions_list', { signature: 'pending' })" class="text-sm font-semibold text-primary hover:underline">Ver todas</Link>
                    </div>

                    <div v-if="pendingSignatures.length" class="space-y-2">
                        <div
                            v-for="atencion in pendingSignatures.slice(0, 6)"
                            :key="atencion.id"
                            class="flex flex-col gap-1 rounded-md border border-white-light p-3 sm:flex-row sm:items-center sm:justify-between dark:border-[#1b2e4b]"
                        >
                            <div>
                                <p class="font-semibold dark:text-white-light">{{ atencion.patient_name || 'Paciente sin nombre' }}</p>
                                <p class="text-xs text-white-dark">
                                    {{ atencion.attention_at ? String(atencion.attention_at).slice(0, 10) : '' }}
                                    <span v-if="atencion.doctor_name"> · {{ atencion.doctor_name }}</span>
                                </p>
                            </div>
                            <Link
                                v-can="'heal_atenciones_editar'"
                                :href="route('heal_attentions_edit', atencion.id)"
                                class="btn btn-sm btn-outline-primary self-start sm:self-auto"
                            >
                                Firmar
                            </Link>
                        </div>
                    </div>
                    <p v-else class="rounded-md bg-white-light/40 p-4 text-center text-sm text-white-dark dark:bg-[#1b2e4b]/40">
                        No hay atenciones pendientes de firma.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
