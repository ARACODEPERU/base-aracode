<script setup>
    import { useForm } from '@inertiajs/vue3';
    import Swal2 from "sweetalert2";
    import { Link, router } from '@inertiajs/vue3';
    import ModalLarge from '@/Components/ModalLarge.vue';
    import InputLabel from '@/Components/InputLabel.vue';
    import TextInput from '@/Components/TextInput.vue';
    import PrimaryButton from '@/Components/PrimaryButton.vue';
    import InputError from '@/Components/InputError.vue';
    import flatPickr from 'vue-flatpickr-component';
    import 'flatpickr/dist/flatpickr.css';
    import { Spanish } from "flatpickr/dist/l10n/es.js"
    import IconBallSoccer from '@/Components/vristo/icon/icon-ball-soccer.vue';
    import IconNotesEdit from '@/Components/vristo/icon/icon-notes-edit.vue';
    import { ref, computed } from 'vue';

    const props = defineProps({
        edition: { type: Object, default: () => ({}) },
        knockout: { type: Object, default: () => ({}) },
        locales: { type: Object, default: () => ({}), },
        ubigeo: { type: Object, default: () => ({}), },
        documentTypes: { type: Object, default: () => ({}),},
        teams: {
            type: Object,
            default: () => ({}),
        },
        // Catálogo único de fases y formatos de cruce del servidor.
        phaseLabels: { type: Object, default: () => ({}) },
        phaseOptions: { type: Array, default: () => [] },
        tieFormats: { type: Array, default: () => [] },
        // Cuando la edición se pinta con el tema azul noche y lima.
        sportsMode: { type: Boolean, default: false },
    });

    const displayModalEdit = ref(false);
    const formMatch = useForm({
        edition_id: null,
        id: null,
        match_date: null,
        equipo_h_name: null,
        equipo_a_name: null,
        equipo_h_id: null,
        equipo_a_id: null,
        score_h: null,
        score_a: null,
        round_number: null,
        group_name: null,
        phase: null,
        location: null,
        status: null,
        // Formato del cruce (se sincroniza en la ida y en la vuelta).
        tie_format: 'single',
    });

    // Las fases de eliminación son las únicas que admiten ida y vuelta o muerte súbita.
    const knockoutPhases = ['round_16', 'quarterfinals', 'semifinals', 'third_place', 'final', 'knockout', 'playoff'];
    const editIsKnockoutPhase = computed(() => knockoutPhases.includes(formMatch.phase));

    const matchFormatValue = (partido) => {
        if (partido?.tie_format === 'home_and_away') {
            return 'home_and_away';
        }

        return partido?.decider === 'sudden_death' ? 'single_sudden_death' : 'single';
    };

    const tieLegLabel = (match) => {
        const leg = match?.tie?.leg;

        if (leg === 1) return 'Ida';
        if (leg === 2) return 'Vuelta';

        return null;
    };

    const tieGlobalLabel = (match) => {
        const tie = match?.tie;

        if (!tie || !tie.is_tie) return null;

        const how = { aggregate: 'global', penalties: 'penales', pending: 'pendiente' }[tie.decided_by] ?? '';

        return `${tie.aggregate_h} - ${tie.aggregate_a}${how ? ' (' + how + ')' : ''}`;
    };

    const openModalEdit = (partido) => {
        if(partido.status != 'closed'){
            formMatch.edition_id = props.edition.id;
            formMatch.id = partido.id;
            formMatch.match_date = partido.match_date;
            formMatch.equipo_h_name = partido.equipolocal?.name || null;
            formMatch.equipo_a_name = partido.equipovisitante?.name || null;
            formMatch.equipo_h_id = partido.equipolocal?.id || null;
            formMatch.equipo_a_id = partido.equipovisitante?.id || null;
            formMatch.score_h = partido.score_h || null;
            formMatch.score_a = partido.score_a || null;
            formMatch.round_number = partido.round_number;
            formMatch.group_name = partido.group_name;
            formMatch.phase = partido.phase;
            formMatch.location = partido.location;
            formMatch.status = partido.status;
            formMatch.tie_format = matchFormatValue(partido);
            displayModalEdit.value = true;
        } else {
            // Assuming showAlertStatus is defined or add a simple alert
            Swal2.fire(Swal2.fire({ padding: '2em', customClass: 'sweet-alerts', 
                title: 'Partido Cerrado',
                text: 'Este partido ya está cerrado.',
                icon: 'error'
            }));
        }
    }

    const closeModalEdit = () => {
        displayModalEdit.value = false;
        formMatch.reset();
    }

    const updateFixture = () => {
        formMatch.put(route('even_ediciones_fixtures_update', formMatch.id), {
            errorBag: 'updateFixture',
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                Swal2.fire({
                    title: 'Enhorabuena',
                    text: 'Se actualizo correctamente',
                    icon: 'success',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
                displayModalEdit.value = false;
                formMatch.reset();
            },
        });
    }

    const teamsSortedDesc = computed(() => {
        return [...props.teams].sort((a, b) => (b.equipo.points || 0) - (a.equipo.points || 0));
    });

    const teamsSortedAsc = computed(() => {
        return [...props.teams].sort((a, b) => (a.equipo.points || 0) - (b.equipo.points || 0));
    });

    const configFlatPickr = {
        enableTime: true,
        dateFormat: 'Y-m-d H:i',
        locale: Spanish
    };

    // Función para determinar si el partido es par o impar para la curva del conector
    const isEven = (index) => index % 2 === 0;

    // El acta se registra en su propia vista (espacio para goles con tiempo,
    // tipo y asistencia, cambios y minutos) y desde ahí se vuelve al fixture.
    const openMatchScoreView = (match) => {
        router.visit(route('even_ediciones_partido_resultado', [props.edition.id, match.id]));
    };

    const downloadPdfSheet = async (match) => {
        try {
            const response = await axios.get(route('even_ediciones_fixtures_pdf_sheet', [match.edition_id, match.id]));
            if (response.data.url) {
                window.open(response.data.url, '_blank');
            }
        } catch (error) {
            Swal2.fire({
                title: 'Error',
                text: 'No se pudo generar la ficha de partido.',
                icon: 'error',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
        }
    }
</script>

<template>
    <div :class="sportsMode ? 'min-h-screen text-slate-100' : 'panel min-h-screen'">
        <div v-for="(rounds, phase) in knockout" :key="phase" class="mb-12">
            <div class="text-center mb-16">
                <h1 class="text-3xl font-black uppercase tracking-widest" :class="sportsMode ? 'text-white' : 'text-slate-700 dark:text-slate-300'">Torneo Relámpago</h1>
                <p class="text-xs font-bold uppercase tracking-tighter" :class="sportsMode ? 'text-lime-300' : 'text-slate-500 dark:text-slate-400'">Eliminación Directa</p>
            </div>

            <div class="flex flex-row items-stretch justify-center overflow-x-auto min-w-max">
                <template v-for="(matches, roundNumber, index) in rounds" :key="roundNumber">

                    <div class="flex flex-col min-w-[320px] relative">
                        <div class="text-center mb-4 font-black text-xs uppercase tracking-widest" :class="sportsMode ? 'text-slate-400' : 'text-slate-600 dark:text-slate-400'">
                            Ronda {{ roundNumber }}
                        </div>

                        <div class="flex-grow flex flex-col justify-around relative">
                            <div v-for="(match, mIdx) in matches" :key="match.id"
                                 class="relative flex flex-col justify-center py-4 px-10 h-full w-full">

                                 <div
                                    class="relative z-20 flex flex-col gap-1 p-4 rounded-xl shadow-md border w-64 mx-auto cursor-pointer hover:shadow-lg transition-shadow"
                                    :class="sportsMode ? 'bg-[#0b1f2b] border-[#234052] text-slate-100 shadow-black/40' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-600'"
                                    @click="openModalEdit(match)"
                                 >
                                    <div class="flex justify-between items-center text-sm font-bold" :class="sportsMode ? 'text-slate-100' : 'text-slate-800 dark:text-slate-200'">
                                        <span class="truncate pr-2">{{ match.equipolocal?.short_name || match.placeholder_h || 'TBD' }}</span>
                                        <span class="font-mono" :class="sportsMode ? 'text-lime-300' : 'text-slate-700 dark:text-slate-300'">{{ match.score_h ?? '-' }}</span>
                                    </div>
                                    <div class="my-2 border-t" :class="sportsMode ? 'border-[#234052]' : 'border-slate-200 dark:border-slate-600'"></div>
                                    <div class="flex justify-between items-center text-sm font-bold" :class="sportsMode ? 'text-slate-100' : 'text-slate-800 dark:text-slate-200'">
                                        <span class="truncate pr-2">{{ match.equipovisitante?.short_name || match.placeholder_a || 'TBD' }}</span>
                                        <span class="font-mono" :class="sportsMode ? 'text-lime-300' : 'text-slate-700 dark:text-slate-300'">{{ match.score_a ?? '-' }}</span>
                                    </div>
                                    <div v-if="tieLegLabel(match) || tieGlobalLabel(match)" class="mt-2 flex items-center justify-between gap-2 text-[10px] font-bold uppercase" :class="sportsMode ? 'text-slate-400' : 'text-slate-500 dark:text-slate-400'">
                                        <span v-if="tieLegLabel(match)" class="px-2 py-0.5 rounded-full" :class="sportsMode ? 'bg-lime-400/15 text-lime-200' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-200'">
                                            {{ tieLegLabel(match) }}
                                        </span>
                                        <span v-if="tieGlobalLabel(match)">Global {{ tieGlobalLabel(match) }}</span>
                                    </div>
                                    <div class="absolute top-1 right-1 z-30 flex items-center gap-1 rounded-lg" :class="sportsMode ? 'bg-[#122c3a]' : 'bg-white/80 dark:bg-zinc-700/80'">
                                        <button
                                            v-can="'even_ediciones_partido_resultado'"
                                            @click.stop="openMatchScoreView(match)"
                                            v-tippy="{content: 'Registrar resultados del partido', placement: 'bottom'}"
                                            class="p-1 rounded-lg transition no-export"
                                            :class="sportsMode ? 'hover:bg-lime-400/20' : 'hover:bg-green-100 dark:hover:bg-green-900/30'"
                                        >
                                            <IconNotesEdit class="w-4 h-4" :class="sportsMode ? 'text-lime-300' : 'text-green-600'" />
                                        </button>
                                        <button
                                            v-can="'even_ediciones_fixtures'"
                                            @click.stop="downloadPdfSheet(match)"
                                            v-tippy="{content: 'Ficha Partido', placement: 'bottom'}"
                                            class="p-1 rounded-lg transition no-export"
                                            :class="sportsMode ? 'hover:bg-white/10' : 'hover:bg-gray-200 dark:hover:bg-zinc-700'"
                                        >
                                            <svg class="w-4 h-4 text-orange-500" fill="currentColor" viewBox="0 0 512 512">
                                                <path d="M128 0C92.7 0 64 28.7 64 64l0 96 64 0 0-96 226.7 0L384 93.3l0 66.7 64 0 0-80c0-17-6.7-33.3-18.7-45.3L354.7 18.7C342.7 6.7 326.5 0 309.3 0L128 0zM384 352l0-32 0-32 0-160L256 128l0 96c0 17.7-14.3 32-32 32l-96 0 0 96 0 32 0 32 256 0zm-256 96l256 0c35.3 0 64-28.7 64-64l0-128c0-35.3-28.7-64-64-64l-64 0 0-64L128 0 64 0C28.7 0 0 28.7 0 64L0 384c0 35.3 28.7 64 64 64l64 0z"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <template v-if="index < Object.keys(rounds).length - 1">
                                     <div class="absolute top-1/2 right-0 w-10 h-0.5 z-10" :class="sportsMode ? 'bg-[#2b4b5d]' : 'bg-slate-400 dark:bg-slate-500'"></div>

                                     <div v-if="mIdx % 2 === 0"
                                          class="absolute right-0 top-1/2 border-r-2 z-0"
                                          :class="sportsMode ? 'border-[#2b4b5d]' : 'border-slate-400 dark:border-slate-500'"
                                          :style="{ height: '50%' }">
                                     </div>

                                     <div v-else
                                          class="absolute right-0 bottom-1/2 border-r-2 z-0"
                                          :class="sportsMode ? 'border-[#2b4b5d]' : 'border-slate-400 dark:border-slate-500'"
                                          :style="{ height: '50%' }">
                                     </div>
                                 </template>

                                 <div v-if="index > 0"
                                      class="absolute top-1/2 left-0 w-10 h-0.5 z-10"
                                      :class="sportsMode ? 'bg-[#2b4b5d]' : 'bg-slate-400 dark:bg-slate-500'">
                                 </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <ModalLarge :show="displayModalEdit" :onClose="closeModalEdit" :icon="'/img/juego.png'">
            <template #title>{{ formMatch.equipo_h_name || 'TBD' }} VS {{ formMatch.equipo_a_name || 'TBD' }}</template>
            <template #message>Modificar información</template>
            <template #content>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <InputLabel for="match_date" value="Fecha y hora" />
                        <flat-pickr
                            v-model="formMatch.match_date"
                            :config="configFlatPickr"
                            class="form-input"
                            placeholder="Selecciona fecha"
                        />
                        <InputError :message="formMatch.errors.match_date" />
                    </div>
                    <div>
                        <InputLabel for="location" value="Cancha / lugar (Opcional)" />
                        <select
                            id="location"
                            v-model="formMatch.location"
                            class="form-select"
                        >
                            <template v-for="local in props.locales">
                                <option :value="local.names">{{ local.names }}</option>
                            </template>
                        </select>
                        <InputError :message="formMatch.errors.location" />
                    </div>
                    <div>
                        <InputLabel for="equipo_h_id" value="Equipo Local" />
                        <select
                            id="equipo_h_id"
                            v-model="formMatch.equipo_h_id"
                            class="form-select"
                        >
                            <option value="">Selecciona equipo local</option>
                            <option v-for="team in teamsSortedDesc" :value="team.equipo.id">
                                {{ team.equipo.short_name }} ({{ team.points || 0 }} pts)
                            </option>
                        </select>
                        <InputError :message="formMatch.errors.equipo_h_id" />
                    </div>
                    <div>
                        <InputLabel for="equipo_a_id" value="Equipo Visitante" />
                        <select
                            id="equipo_a_id"
                            v-model="formMatch.equipo_a_id"
                            class="form-select"
                        >
                            <option value="">Selecciona equipo visitante</option>
                            <option v-for="team in teamsSortedAsc" :value="team.equipo.id">
                                {{ team.equipo.short_name }} ({{ team.points || 0 }} pts)
                            </option>
                        </select>
                        <InputError :message="formMatch.errors.equipo_a_id" />
                    </div>
                                        <div>
                        <InputLabel for="score_h" value="Marcador Local" />
                        <TextInput
                            id="score_h"
                            v-model="formMatch.score_h"
                            v-mask="'##'"
                            maxlength="2"
                            type="text"
                            placeholder="0"
                        />
                        <InputError :message="formMatch.errors.score_h" />
                    </div>
                    <div>
                        <InputLabel for="score_a" value="Marcador Visitante" />
                        <TextInput
                            id="score_a"
                            v-model="formMatch.score_a"
                            v-mask="'##'"
                            maxlength="2"
                            type="text"
                            placeholder="0"
                        />
                        <InputError :message="formMatch.errors.score_a" />
                    </div>
                    <div>
                        <InputLabel for="single_phase" value="Fase" />
                        <select id="single_phase" v-model="formMatch.phase" class="form-select">
                            <option v-for="option in phaseOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                        <InputError :message="formMatch.errors.phase" />
                    </div>
                    <div>
                        <InputLabel for="single_tie_format" value="Formato del cruce" />
                        <select id="single_tie_format" v-model="formMatch.tie_format" class="form-select">
                            <option
                                v-for="format in tieFormats"
                                :key="format.value"
                                :value="format.value"
                                :disabled="format.value !== 'single' && !editIsKnockoutPhase"
                            >
                                {{ format.label }}
                            </option>
                        </select>
                        <InputError :message="formMatch.errors.tie_format" />
                    </div>
                </div>
            </template>
            <template #buttons>
                <PrimaryButton @click="updateFixture" :class="{ 'opacity-25': formMatch.processing }" :disabled="formMatch.processing">
                    <IconBallSoccer v-if="formMatch.processing" class="w-4 h-4 animate-bounce-ball mr-1" />
                    Guardar cambios
                </PrimaryButton>
            </template>
        </ModalLarge>
    </div>
</template>

<style scoped>
    /* Para que la ronda 3 se conecte, la clave es que cada "celda" de partido
    ocupe el 100% del espacio vertical disponible de forma equitativa.
    */
    .flex-grow > div {
        flex: 1 1 0%;
    }
</style>

<style scoped>
/* Evita que el bracket se vea apretado */
.flex-grow {
    min-height: 400px;
}
</style>
