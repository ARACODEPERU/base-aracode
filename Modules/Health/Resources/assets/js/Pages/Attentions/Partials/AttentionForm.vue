<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import Multiselect from '@suadelabs/vue3-multiselect';

const page = usePage();
import '@suadelabs/vue3-multiselect/dist/vue3-multiselect.css';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import SelectCities from '@/Components/SelectCities.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import iconSearch from '@/Components/vristo/icon/icon-search.vue';
import iconProcessing from '@/Components/vristo/icon/icon-processing.vue';
import iconPlus from '@/Components/vristo/icon/icon-plus.vue';
import iconTrash from '@/Components/vristo/icon/icon-trash.vue';
import IconUserPlus from '@/Components/vristo/icon/icon-user-plus.vue';
import EndodonticTreatmentFields from '@/Components/Health/EndodonticTreatmentFields.vue';
import IconAllergySvgrepo from '@/Components/Health/IconAllergySvgrepo.vue';
import HealthFormIcon from '@/Components/Health/HealthFormIcon.vue';
import { isDentalServiceType, normalizeHealthServiceType, serviceTypesByGroup } from '@/Components/Health/healthOptions.js';
import Odontogram from './Odontogram.vue';
import CreatePatientModal from './CreatePatientModal.vue';
import ProcedureChargeModal from './ProcedureChargeModal.vue';

const props = defineProps({
    doctors: {
        type: Array,
        default: () => [],
    },
    allergyTypes: {
        type: Array,
        default: () => [],
    },
    attention: {
        type: Object,
        default: null,
    },
    patientSummary: {
        type: Object,
        default: null,
    },
    currentDoctor: {
        type: Object,
        default: null,
    },
    canChooseDoctor: {
        type: Boolean,
        default: true,
    },
    attentionDefaults: {
        type: Object,
        default: null,
    },
    identityDocumentTypes: {
        type: [Array, Object],
        default: () => [],
    },
    ubigeo: {
        type: [Array, Object],
        default: () => [],
    },
    // Proveedor del dictado (IA-00024) y topes de grabación de cada uno.
    voiceProvider: {
        type: String,
        default: 'openai',
    },
    voiceMaxSeconds: {
        type: Number,
        default: 180,
    },
    voiceWarningSeconds: {
        type: Number,
        default: 10,
    },
});

const isEdit = computed(() => Boolean(props.attention?.id));
const isSigned = computed(() => Boolean(props.attention?.signed_at));
const canEdit = computed(() => !isSigned.value);

// Pasos del formulario: solo cambian que bloques se ven; todos los campos
// siguen en el formulario para no perder datos ni validaciones.
const steps = [
    { id: 1, label: 'Paciente' },
    { id: 2, label: 'Motivo y signos' },
    { id: 3, label: 'Diagnóstico y tratamiento' },
    { id: 4, label: 'Exámenes' },
    { id: 5, label: 'Firma y cierre' },
];
const currentStep = ref(1);
const goToStep = (step) => {
    currentStep.value = step;
    if (typeof window !== 'undefined') {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

const doctorOption = computed(() => {
    if (!props.attention?.doctor) {
        return null;
    }

    return {
        code: props.attention.doctor.id,
        name: props.attention.doctor.person?.full_name,
        email: props.attention.doctor.person?.email,
        telephone: props.attention.doctor.person?.telephone,
        profession: props.attention.doctor.profession,
        specialty: props.attention.doctor.specialty,
        service_type: normalizeHealthServiceType(props.attention.doctor.attention_service_type || 'general'),
    };
});

const currentDoctorOption = computed(() => {
    if (!props.currentDoctor) {
        return null;
    }

    const doctor = props.doctors.find((item) => item.code === props.currentDoctor.code) || props.currentDoctor;

    return {
        ...doctor,
        service_type: normalizeHealthServiceType(doctor.service_type || 'general'),
    };
});

const cie10Option = (item) => {
    if (!item) {
        return null;
    }

    // En los resultados se muestran el código y la descripción juntos, para
    // que se elija el diagnóstico correcto.
    const descripcion = item.description || item.cie10;

    return {
        id: item.id,
        cie10x: item.cie10x,
        cie10: item.cie10,
        description: item.description,
        code_label: item.cie10x,
        description_label: descripcion,
        full_label: [item.cie10x, descripcion].filter(Boolean).join(' - '),
        key: item.id,
    };
};

// Diagnósticos CIE10 ya guardados: una atención puede tener varios.
const initialCie10Diagnoses = (() => {
    const guardados = Array.isArray(props.attention?.diagnoses) ? props.attention.diagnoses : [];

    if (guardados.length) {
        return guardados.map((item, index) => ({
            id: item.cie10_id || null,
            cie10x: item.code || '',
            description: item.description || '',
            code_label: item.code || '',
            description_label: item.description || '',
            full_label: [item.code, item.description].filter(Boolean).join(' - '),
            // Observación: pieza dental, lugar u otra nota del diagnóstico.
            comment: item.comment || '',
            key: item.cie10_id || `guardado-${index}`,
        }));
    }

    return props.attention?.cie10 ? [cie10Option(props.attention.cie10)] : [];
})();

const formatDateTime = (value = null) => {
    const date = value ? new Date(value) : new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');

    return `${year}-${month}-${day} ${hours}:${minutes}`;
};

const splitDateTime = (value = null) => {
    const formatted = formatDateTime(value);

    return {
        date: formatted.slice(0, 10),
        time: formatted.slice(11, 16),
    };
};

const localDateTimeInputValue = (value = null) => formatDateTime(value).replace(' ', 'T');

const prescriptionDownloadUrl = (attentionId) => route('heal_attentions_prescription', {
    id: attentionId,
    download: 1,
});

const openPrescriptionPdf = (attentionId) => {
    if (!attentionId) {
        return;
    }

    window.open(prescriptionDownloadUrl(attentionId), '_blank');
};

const showPrescriptionOption = async ({ title, text, attentionId, onClose = null }) => {
    if (attentionId) {
        const result = await window.alertaSistema(title, text, 'success', {
            duration: 0,
            showCancelButton: true,
            confirmButtonText: 'Ver Receta',
            cancelButtonText: 'Continuar',
        });

        if (result?.isConfirmed) {
            openPrescriptionPdf(attentionId);
        }
    } else {
        await window.alertaSistema(title, text, 'success', {
            duration: 0,
            showConfirmButton: true,
            confirmButtonText: 'Continuar',
        });
    }

    if (onClose) {
        onClose();
    }
};

const attentionWindowLimits = computed(() => {
    const now = new Date();
    const minimum = new Date(now.getTime() - (24 * 60 * 60 * 1000));
    const minMoment = splitDateTime(minimum);
    const maxMoment = splitDateTime(now);
    const selectedDate = form.attention_date;

    let minTime = '00:00';
    let maxTime = '23:59';

    if (selectedDate === minMoment.date) {
        minTime = minMoment.time;
    }

    if (selectedDate === maxMoment.date) {
        maxTime = maxMoment.time;
    }

    return {
        minDate: minMoment.date,
        maxDate: maxMoment.date,
        minTime,
        maxTime,
    };
});

const defaultEndodonticCanal = () => ({
    name: null,
    length: null,
    supported_on: null,
    initial_file: null,
    working_file: null,
    master_file: null,
});

const defaultEndodonticData = () => ({
    tooth: null,
    diagnosis: null,
    session_number: null,
    status: 'proceso',
    is_final_session: false,
    ldr: null,
    lt: null,
    canals: [defaultEndodonticCanal()],
});

const normalizeEndodonticData = (value = null) => {
    const data = {
        ...defaultEndodonticData(),
        ...(value || {}),
    };

    data.session_number = data.session_number ? Number.parseInt(data.session_number, 10) : null;
    data.status = data.is_final_session || data.status === 'finalizado' ? 'finalizado' : 'proceso';
    data.is_final_session = data.status === 'finalizado';
    data.canals = Array.isArray(value?.canals) && value.canals.length
        ? value.canals.map((canal) => ({ ...defaultEndodonticCanal(), ...canal }))
        : [defaultEndodonticCanal()];

    return data;
};

const defaultPharmacologicalData = () => ({
    active_ingredient: null,
    dosage: null,
    frequency: null,
    brand: null,
    administration_indications: null,
});

const normalizePharmacologicalData = (value = null) => ({
    ...defaultPharmacologicalData(),
    ...(value || {}),
});

const normalizeTreatment = (treatment = {}) => {
    const treatmentType = treatment.treatment_type || 'farmacologica';

    return {
        treatment_type: treatmentType,
        name: treatment.name || null,
        description: treatment.description || null,
        indications: treatment.indications || null,
        endodontic_data: treatmentType === 'endodontico'
            ? normalizeEndodonticData(treatment.endodontic_data)
            : null,
        pharmacological_data: treatmentType === 'farmacologica'
            ? normalizePharmacologicalData(treatment.pharmacological_data)
            : null,
    };
};

const normalizePendingEndodonticTreatment = (pendingTreatment) => normalizeTreatment({
    treatment_type: 'endodontico',
    name: pendingTreatment.name || 'Tratamiento endodóntico',
    description: pendingTreatment.description || null,
    indications: pendingTreatment.indications || null,
    endodontic_data: {
        ...(pendingTreatment.endodontic_data || {}),
        session_number: pendingTreatment.next_session_number || 1,
        status: 'proceso',
        is_final_session: false,
    },
});

const normalizeProcedureCharge = (charge = {}) => ({
    procedure_id: charge.procedure_id || charge.procedure?.id || null,
    name: charge.name_snapshot || charge.procedure?.name || null,
    price: Number(charge.price ?? charge.procedure?.default_price ?? 0),
    quantity: Number(charge.quantity ?? 1),
    notes: charge.notes || '',
    suggested: false,
});

/**
 * Fila vacía de un examen complementario, con el archivo y la lectura de IA.
 */
const defaultExam = () => ({
    exam_type: 'radiografia',
    name: null,
    description: null,
    result: null,
    file_path: null,
    file_name: null,
    file_url: null,
    ai_instructions: null,
    ai_result: null,
    ai_provider: null,
    ai_model: null,
    ai_analyzed_at: null,
});

const initialAttentionMoment = splitDateTime(props.attention?.attention_at);
const defaultDoctorOption = computed(() => {
    if (props.attentionDefaults?.doctor_id) {
        return {
            ...props.attentionDefaults.doctor_id,
            service_type: normalizeHealthServiceType(props.attentionDefaults.doctor_id.service_type || 'general'),
        };
    }

    return props.canChooseDoctor ? doctorOption.value : currentDoctorOption.value;
});

const form = useForm({
    attention_at: `${initialAttentionMoment.date} ${initialAttentionMoment.time}`,
    attention_date: initialAttentionMoment.date,
    attention_time: initialAttentionMoment.time,
    service_type: normalizeHealthServiceType(props.attention?.service_type || props.attentionDefaults?.service_type || defaultDoctorOption.value?.service_type || 'general'),
    patient_id: props.attention?.patient_id || props.attentionDefaults?.patient_id || props.patientSummary?.patient?.id || null,
    doctor_id: defaultDoctorOption.value,
    appointment_id: props.attention?.appointment_id || props.attentionDefaults?.appointment_id || null,
    patient_story: props.attention?.patient_story || props.attentionDefaults?.patient_story || null,
    doctor_observation: props.attention?.doctor_observation || props.attentionDefaults?.doctor_observation || null,
    clinical_findings: props.attention?.clinical_findings || null,
    cie10_id: props.attention?.cie10_id || null,
    diagnoses: initialCie10Diagnoses.map((item) => ({
        cie10_id: item.id || null,
        code: item.cie10x || null,
        description: item.description_label || item.description || null,
        comment: item.comment || null,
    })),
    diagnosis: props.attention?.diagnosis || null,
    treatment_plan: props.attention?.treatment_plan || null,
    observations: props.attention?.observations || null,
    non_pharmacological_indications: props.attention?.non_pharmacological_indications || null,
    blood_pressure_systolic: props.attention?.blood_pressure_systolic || null,
    blood_pressure_diastolic: props.attention?.blood_pressure_diastolic || null,
    heart_rate: props.attention?.heart_rate || null,
    respiratory_rate: props.attention?.respiratory_rate || null,
    height: props.attention?.height || null,
    weight: props.attention?.weight || null,
    body_mass_index: props.attention?.body_mass_index || null,
    exams: props.attention?.exams?.length ? props.attention.exams.map((exam) => ({
        ...defaultExam(),
        exam_type: exam.exam_type,
        name: exam.name,
        description: exam.description,
        result: exam.result,
        file_path: exam.file_path || null,
        file_name: exam.file_name || null,
        file_url: exam.file_url || null,
        ai_instructions: exam.ai_instructions || null,
        ai_result: exam.ai_result || null,
        ai_provider: exam.ai_provider || null,
        ai_model: exam.ai_model || null,
        ai_analyzed_at: exam.ai_analyzed_at || null,
    })) : [defaultExam()],
    treatments: props.attention?.treatments?.length ? props.attention.treatments.map(normalizeTreatment) : [
        normalizeTreatment(),
    ],
    procedure_charges: props.attention?.charges?.length ? props.attention.charges.map(normalizeProcedureCharge) : [],
    stay_on_attention: false,
    odontogram: props.attention?.odontogram || { teeth: {}, notes: null, condition: 'caries' },
});

// Diagnósticos CIE10 elegidos. Se pueden agregar varios y se muestran en la
// lista, en el campo de código y en el diagnóstico clínico.
const cie10Diagnoses = ref(initialCie10Diagnoses);
const cie10CodePicker = ref(null);
const cie10DescriptionPicker = ref(null);
const cie10CodeOptions = ref([...initialCie10Diagnoses]);
const cie10DescriptionOptions = ref([...initialCie10Diagnoses]);
const cie10SearchTerms = reactive({
    code: '',
    description: '',
});
// Código, descripción y, si se escribió, la observación entre paréntesis.
const cie10BlockLine = (item) => {
    const linea = [item.cie10x, item.description_label || item.description].filter(Boolean).join(' - ');
    const observacion = String(item.comment || '').trim();

    return observacion ? `${linea} (${observacion})` : linea;
};
// Bloque de códigos que se agrega al diagnóstico clínico: evita duplicarlo
// cuando se edita la atención varias veces.
const cie10TextBlock = ref(cie10Diagnoses.value.map(cie10BlockLine).join('\n'));
const signing = ref(false);
const showVitalSigns = ref(Boolean(
    props.attention?.blood_pressure_systolic
    || props.attention?.blood_pressure_diastolic
    || props.attention?.heart_rate
    || props.attention?.respiratory_rate
    || props.attention?.height
    || props.attention?.weight
    || props.attention?.body_mass_index
));

// Modo táctil: agranda campos y botones para usar la atención en celulares y tablets.
const TOUCH_MODE_STORAGE_KEY = 'health.attention.touch-mode';
const touchMode = ref(false);

const setTouchMode = (enabled) => {
    touchMode.value = enabled;

    try {
        window.localStorage.setItem(TOUCH_MODE_STORAGE_KEY, enabled ? '1' : '0');
    } catch (error) {
        // Si el navegador bloquea el almacenamiento, el modo sigue activo en esta sesión.
    }
};

const toggleTouchMode = () => {
    setTouchMode(!touchMode.value);
};

const restoreTouchMode = () => {
    try {
        touchMode.value = window.localStorage.getItem(TOUCH_MODE_STORAGE_KEY) === '1';
    } catch (error) {
        touchMode.value = false;
    }
};

// Dictado por voz: graba el audio y lo envía al proveedor configurado para llenar los campos.
const voice = reactive({
    recording: false,
    processing: false,
    seconds: 0,
    transcript: '',
    filled: [],
    showTranscript: false,
    warning: false,
    warningSpoken: false,
});

// DeepSeek exige un audio corto: el tope lo manda el backend por proveedor.
const voiceProvider = computed(() => (
    ['deepseek', 'gemini'].includes(props.voiceProvider) ? props.voiceProvider : 'openai'
));
const voiceMaxSeconds = computed(() => {
    const fallback = voiceProvider.value === 'deepseek' ? 115 : 180;
    const configured = Number(props.voiceMaxSeconds) || fallback;

    return Math.max(30, Math.min(180, configured));
});
const voiceWarningSeconds = computed(() => Math.max(5, Math.min(30, Number(props.voiceWarningSeconds) || 10)));

let voiceRecorder = null;
let voiceStream = null;
let voiceChunks = [];
let voiceTimer = null;
// Grabador Ogg Opus (opus-recorder) que usa DeepSeek, y su carga diferida.
let voiceOpusRecorder = null;
let opusRecorderCache = null;

const formatVoiceTime = (total = 0) => (
    `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`
);

const stopVoiceTracks = () => {
    voiceStream?.getTracks?.().forEach((track) => track.stop());
    voiceStream = null;
};

const bestVoiceMimeType = () => {
    if (typeof MediaRecorder === 'undefined' || typeof MediaRecorder.isTypeSupported !== 'function') {
        return '';
    }

    return ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus']
        .find((type) => MediaRecorder.isTypeSupported(type)) || '';
};

// La grabación del micrófono exige HTTPS o localhost. En una URL http normal
// el navegador oculta navigator.mediaDevices y no hay forma de pedir el audio.
const voiceRequiresSecureContext = computed(() => (
    typeof window !== 'undefined' && !window.isSecureContext
));

const voiceUnavailableReason = () => {
    if (voiceRequiresSecureContext.value) {
        return 'El dictado necesita una conexión segura. Entra al sistema con https:// o con http://localhost; en http:// Chrome y Firefox bloquean el micrófono.';
    }

    if (!navigator.mediaDevices?.getUserMedia) {
        return 'Este navegador no permite usar el micrófono. Usa Chrome, Edge o Firefox actualizados.';
    }

    return '';
};

// Carga opus-recorder solo cuando se usa DeepSeek: evita pesos y errores
// en navegadores donde nunca se graba en Ogg Opus.
const loadOpusRecorder = async () => {
    if (!opusRecorderCache) {
        const [recorderModule, encoder] = await Promise.all([
            import('opus-recorder'),
            import('opus-recorder/dist/encoderWorker.min.js?url'),
        ]);

        opusRecorderCache = {
            Recorder: recorderModule.default || recorderModule,
            encoderPath: encoder.default || encoder,
        };
    }

    return opusRecorderCache;
};

// Aviso de voz con la voz del sistema, segundos antes del tope.
const speakVoiceWarning = (remaining) => {
    if (typeof window === 'undefined' || !window.speechSynthesis) {
        return;
    }

    try {
        window.speechSynthesis.cancel();
        const message = new SpeechSynthesisUtterance(
            `Faltan ${remaining} segundos para el límite. Termina tu dictado.`
        );
        message.lang = 'es-ES';
        message.rate = 1;
        message.volume = 0.7;
        window.speechSynthesis.speak(message);
    } catch (error) {
        // Sin voz del sistema queda el aviso en pantalla.
    }
};

const cancelVoiceWarning = () => {
    if (typeof window !== 'undefined' && window.speechSynthesis) {
        window.speechSynthesis.cancel();
    }
};

// Arranca el contador: avisa antes del tope y al llegar corta y envía solo.
const beginVoiceTimer = () => {
    voice.recording = true;
    voice.seconds = 0;
    voice.filled = [];
    voice.warning = false;
    voice.warningSpoken = false;
    clearInterval(voiceTimer);

    voiceTimer = setInterval(() => {
        voice.seconds += 1;
        const remaining = voiceMaxSeconds.value - voice.seconds;

        if (!voice.warningSpoken && remaining <= voiceWarningSeconds.value) {
            voice.warningSpoken = true;
            voice.warning = true;
            speakVoiceWarning(remaining);
        }

        if (remaining <= 0) {
            stopVoiceRecording();
        }
    }, 1000);
};

// Mensajes por nombre de error que devuelve getUserMedia.
const voiceMicrophoneErrors = {
    NotAllowedError: 'El navegador bloqueó el micrófono. Pulsa el candado de la barra de direcciones y permite el micrófono para este sitio.',
    SecurityError: 'El navegador bloqueó el micrófono por la conexión. Entra con https:// o con http://localhost.',
    NotFoundError: 'No se encontró ningún micrófono conectado a este equipo.',
    NotReadableError: 'El micrófono está siendo usado por otro programa. Ciérralo y vuelve a intentar.',
    OverconstrainedError: 'El micrófono no admite la configuración pedida. Prueba con otro micrófono.',
};

// Pasa la página actual a https; el navegador solo habilita el micrófono ahí.
const switchVoiceToHttps = () => {
    if (typeof window === 'undefined') {
        return;
    }

    window.location.href = window.location.href.replace(/^http:/, 'https:');
};

const voiceFieldLabels = {
    patient_story: 'Relato del paciente',
    doctor_observation: 'Hallazgos por observación',
    clinical_findings: 'Hallazgos clínicos',
    diagnosis: 'Diagnóstico',
    treatment_plan: 'Plan de tratamiento',
    observations: 'Observaciones',
    non_pharmacological_indications: 'Indicaciones no farmacológicas',
};

/**
 * Una fila de tratamiento está vacía si no tiene ningún dato clínico.
 */
const isEmptyTreatment = (treatment) => {
    if (!treatment) {
        return true;
    }

    if (treatment.treatment_type === 'farmacologica') {
        const data = treatment.pharmacological_data || {};

        return !data.active_ingredient && !data.dosage && !data.frequency
            && !data.brand && !data.administration_indications;
    }

    return !treatment.name && !treatment.description && !treatment.indications;
};

/**
 * Aplica a la atención los campos que devolvió la IA.
 * Solo reemplaza lo que la IA entendió; el doctor revisa antes de guardar.
 */
const applyVoiceFields = (fields = {}) => {
    const filled = [];

    Object.entries(voiceFieldLabels).forEach(([key, label]) => {
        const value = fields[key];

        if (value === null || value === undefined || value === '') {
            return;
        }

        form[key] = value;
        filled.push(label);
    });

    const vitalKeys = ['blood_pressure_systolic', 'blood_pressure_diastolic', 'heart_rate', 'respiratory_rate', 'height', 'weight'];
    const vitalFilled = vitalKeys.some((key) => fields[key] !== null && fields[key] !== undefined);

    if (vitalFilled) {
        vitalKeys.forEach((key) => {
            if (fields[key] !== null && fields[key] !== undefined) {
                form[key] = fields[key];
            }
        });
        showVitalSigns.value = true;
        filled.push('Signos vitales');
        updateBodyMassIndex();
    }

    // Tratamientos farmacológicos: reemplazan la fila vacía del formulario.
    const treatments = fields.treatments || [];

    if (treatments.length) {
        const incoming = treatments.map((treatment) => normalizeTreatment(treatment));

        form.treatments = [
            ...(form.treatments || []).filter((treatment) => !isEmptyTreatment(treatment)),
            ...incoming,
        ];
        filled.push(`Tratamientos (${incoming.length})`);
    }

    const teeth = fields.odontogram?.teeth || {};
    const bridges = fields.odontogram?.bridges || [];

    if (Object.keys(teeth).length || bridges.length) {
        form.odontogram = {
            ...(form.odontogram || {}),
            teeth: {
                ...(form.odontogram?.teeth || {}),
                ...teeth,
            },
            bridges: [
                ...(form.odontogram?.bridges || []),
                ...bridges,
            ],
            condition: form.odontogram?.condition || 'caries',
        };
        filled.push(bridges.length
            ? `Odontograma (${Object.keys(teeth).length} piezas, ${bridges.length} puente${bridges.length === 1 ? '' : 's'})`
            : `Odontograma (${Object.keys(teeth).length} piezas)`);
    }

    if (fields.odontogram?.notes) {
        form.odontogram = {
            ...(form.odontogram || {}),
            notes: fields.odontogram.notes,
        };
        filled.push('Notas del odontograma');
    }

    voice.filled = filled;

    // Diagnósticos CIE10 que encontró el servidor para el dictado.
    if (Array.isArray(fields.diagnoses) && fields.diagnoses.length) {
        const entrantes = fields.diagnoses.map((item, index) => ({
            id: item.cie10_id || null,
            cie10x: item.code || '',
            description: item.description || '',
            code_label: item.code || '',
            description_label: item.description || '',
            full_label: [item.code, item.description].filter(Boolean).join(' - '),
            comment: '',
            key: item.cie10_id || `dictado-${index}`,
        }));

        cie10Diagnoses.value = entrantes;
        filled.push(`CIE10 (${entrantes.length})`);
    }
};

const uploadVoiceRecording = (blob) => {
    if (!blob || !blob.size) {
        window.alertaSistema('Audio vacío', 'No se grabó sonido. Revisa el micrófono e intenta de nuevo.', 'error');
        return;
    }

    const extension = blob.type.includes('mp4') ? 'mp4' : blob.type.includes('ogg') ? 'ogg' : 'webm';
    const payload = new FormData();
    payload.append('audio', blob, `dictado.${extension}`);
    payload.append('service_type', form.service_type || 'general');
    // Segundos grabados: el consumo de IA calcula el costo del audio con ellos.
    payload.append('seconds', String(voice.seconds || 0));

    if (seeker.patient?.person?.full_name) {
        payload.append('patient_name', seeker.patient.person.full_name);
    }

    voice.processing = true;

    axios.post(route('heal_attentions_voice_fill'), payload, {
        headers: { Accept: 'application/json' },
    })
        .then((response) => {
            if (!response.data?.success) {
                throw new Error(response.data?.message || 'No se pudo procesar el dictado.');
            }

            voice.transcript = response.data.transcript || '';
            applyVoiceFields(response.data.fields || {});

            if (voice.filled.length) {
                window.alertaSistema(
                    'Atención llenada por voz',
                    `Se llenaron: ${voice.filled.join(', ')}. Revisa y corrige antes de guardar.`,
                    'success'
                );
            } else {
                window.alertaSistema(
                    'No se detectaron campos',
                    'La IA entendió el audio, pero no encontró datos clínicos para llenar. Dicta de nuevo con más detalle.',
                    'warning'
                );
            }
        })
        .catch((error) => {
            window.alertaSistema(
                'No se pudo usar el dictado',
                error.response?.data?.message || error.message || 'Revisa la conexión y la API Key en Salud → Configuración IA.',
                'error'
            );
        })
        .finally(() => {
            voice.processing = false;
        });
};

/**
 * DeepSeek necesita Ogg Opus: se graba con opus-recorder en el navegador y
 * se envía tal cual, sin convertir nada en el servidor.
 */
const startOpusRecording = async () => {
    try {
        const { Recorder, encoderPath } = await loadOpusRecorder();
        const recorder = new Recorder({
            encoderPath,
            encoderSampleRate: 16000,
            numberOfChannels: 1,
            encoderBitRate: 24000,
            streamPages: false,
        });

        voiceChunks = [];
        recorder.ondataavailable = (buffer) => {
            if (buffer?.byteLength) {
                voiceChunks.push(buffer);
            }
        };
        recorder.onstop = () => {
            const blob = new Blob(voiceChunks, { type: 'audio/ogg' });
            voiceChunks = [];
            uploadVoiceRecording(blob);
        };

        await recorder.start();
        voiceOpusRecorder = recorder;
    } catch (error) {
        voiceChunks = [];
        stopVoiceTracks();
        const reason = voiceMicrophoneErrors[error?.name]
            || 'No se pudo iniciar la grabación en Ogg Opus. Da permiso al micrófono e intenta de nuevo.';
        window.alertaSistema('No se pudo usar el micrófono', reason, 'error');
        return;
    }

    beginVoiceTimer();
};

const startVoiceRecording = async () => {
    if (!canEdit.value || voice.recording || voice.processing) {
        return;
    }

    const unavailableReason = voiceUnavailableReason();

    if (unavailableReason) {
        window.alertaSistema('Micrófono no disponible', unavailableReason, 'error');
        return;
    }

    if (voiceProvider.value === 'deepseek') {
        await startOpusRecording();
        return;
    }

    if (typeof MediaRecorder === 'undefined') {
        window.alertaSistema('Micrófono no disponible', 'Este navegador no permite grabar audio. Usa Chrome, Edge o Firefox actualizados.', 'error');
        return;
    }

    try {
        voiceStream = await navigator.mediaDevices.getUserMedia({
            audio: { echoCancellation: true, noiseSuppression: true },
        });
    } catch (error) {
        const reason = voiceMicrophoneErrors[error?.name]
            || 'Da permiso al navegador para grabar y revisa que el micrófono funcione.';
        window.alertaSistema('No se pudo usar el micrófono', reason, 'error');
        return;
    }

    const mimeType = bestVoiceMimeType();
    voiceRecorder = mimeType ? new MediaRecorder(voiceStream, { mimeType }) : new MediaRecorder(voiceStream);
    voiceChunks = [];

    voiceRecorder.ondataavailable = (event) => {
        if (event.data?.size) {
            voiceChunks.push(event.data);
        }
    };

    voiceRecorder.onstop = () => {
        const blob = new Blob(voiceChunks, { type: voiceRecorder?.mimeType || 'audio/webm' });
        voiceChunks = [];
        uploadVoiceRecording(blob);
    };

    voiceRecorder.start();
    beginVoiceTimer();
};

const stopVoiceRecording = () => {
    if (!voice.recording) {
        return;
    }

    clearInterval(voiceTimer);
    voice.recording = false;
    voice.warning = false;
    cancelVoiceWarning();

    // Ogg Opus: el grabador se encarga de cerrar el archivo y avisar en onstop.
    if (voiceOpusRecorder) {
        const recorder = voiceOpusRecorder;
        voiceOpusRecorder = null;

        try {
            recorder.stop();
        } catch (error) {
            // Si el grabador ya se detuvo, no hay audio nuevo que enviar.
        }

        return;
    }

    try {
        voiceRecorder?.stop();
    } catch (error) {
        // Si el grabador ya se detuvo, no hay audio nuevo que enviar.
    }

    stopVoiceTracks();
};

const treatmentTypes = [
    { value: 'farmacologica', label: 'Terapia farmacológica' },
    { value: 'endodontico', label: 'Tratamiento endodóntico' },
    { value: 'extraccion_dental', label: 'Extracción dental' },
    { value: 'ortodoncia', label: 'Ortodoncia' },
    { value: 'restauracion_dental', label: 'Restauracion dental' },
    { value: 'protesis_dental', label: 'Protesis dental' },
    { value: 'preventivo', label: 'Tratamientos preventivos' },
    { value: 'otros', label: 'Otros' },
];

const seeker = reactive({
    search: props.attention?.patient?.person?.full_name || props.patientSummary?.patient?.person?.full_name || null,
    loading: false,
    several: false,
    patients: [],
    patient: props.attention?.patient || props.patientSummary?.patient || null,
});

const summary = ref(props.patientSummary);
const showCreatePatientModal = ref(false);
const creatingPatient = ref(false);
const createPatientErrors = ref({});
const identityDocumentTypeOptions = computed(() => (
    Array.isArray(props.identityDocumentTypes)
        ? props.identityDocumentTypes
        : Object.values(props.identityDocumentTypes || {})
));
const ubigeoOptions = computed(() => (
    Array.isArray(props.ubigeo)
        ? props.ubigeo
        : Object.values(props.ubigeo || {})
));
const createPatientForm = reactive({
    document_type_id: '',
    number: null,
    telephone: null,
    email: null,
    address: null,
    ubigeo: null,
    birthdate: null,
    names: null,
    father_lastname: null,
    mother_lastname: null,
    ubigeo_description: null,
    gender: 'M',
});
const failedImages = ref({});
const odontogramLoadedFromHistory = ref(false);
const loadedOdontogramPatientId = ref(null);

const baseUrl = assetUrl;

const blankOdontogram = (condition = form.odontogram?.condition || 'caries') => ({
    teeth: {},
    bridges: [],
    notes: null,
    condition,
});

const cloneOdontogramTeeth = (teeth = {}) => JSON.parse(JSON.stringify(teeth || {}));

const avatarUrl = (name, size = 300) => `https://ui-avatars.com/api/?name=${encodeURIComponent(name || 'Paciente')}&size=${size}&rounded=true`;

const normalizeImagePath = (path) => {
    if (!path) {
        return null;
    }

    if (/^https?:\/\//i.test(path)) {
        return path;
    }

    const cleanBase = String(baseUrl).replace(/\/+$/, '');
    const cleanPath = String(path)
        .replace(/\\/g, '/')
        .replace(/^\/+/, '')
        .replace(/^storage\//, '');

    return `${cleanBase}/storage/${cleanPath.split('/').map(encodeURIComponent).join('/')}`;
};

const patientImageUrl = (patient) => normalizeImagePath(patient?.person?.image);

const imageKey = (patient) => patient?.id ? `patient-${patient.id}` : `person-${patient?.person?.id || 'selected'}`;

const hasPatientImage = (patient) => {
    const key = imageKey(patient);
    return Boolean(patientImageUrl(patient)) && !failedImages.value[key];
};

const markImageFailed = (patient) => {
    failedImages.value = {
        ...failedImages.value,
        [imageKey(patient)]: true,
    };
};

const searchPatients = () => {
    if (!seeker.search) {
        return;
    }

    seeker.loading = true;
    axios.post(route('heal_patients_search'), { search: seeker.search })
        .then((response) => {
            seeker.patients = response.data.success ? response.data.patients : [];
            seeker.several = seeker.patients.length > 0;

            if (!seeker.several) {
                window.alertaSistema('Sin resultados', 'No se encontraron pacientes para la búsqueda.', 'error');
            }
        })
        .finally(() => {
            seeker.loading = false;
        });
};

const selectPatient = (patient) => {
    const patientChanged = form.patient_id !== patient.id;

    form.patient_id = patient.id;
    seeker.patient = patient;
    seeker.search = patient.person.full_name;
    seeker.several = false;

    if (!isEdit.value && patientChanged) {
        form.odontogram = blankOdontogram();
        form.procedure_charges = [];
        odontogramLoadedFromHistory.value = false;
        loadedOdontogramPatientId.value = null;
    }

    loadPatientSummary(patient.id);
};

const resetCreatePatientForm = () => {
    Object.assign(createPatientForm, {
        // El tipo de documento es obligatorio: arranca vacio para que el
        // usuario lo elija antes de registrar.
        document_type_id: '',
        number: null,
        telephone: null,
        email: null,
        address: null,
        ubigeo: null,
        birthdate: null,
        names: null,
        father_lastname: null,
        mother_lastname: null,
        ubigeo_description: null,
        gender: 'M',
    });
    createPatientErrors.value = {};
};

const openCreatePatientModal = () => {
    if (!canEdit.value || isEdit.value) {
        return;
    }

    resetCreatePatientForm();
    showCreatePatientModal.value = true;
};

const closeCreatePatientModal = () => {
    if (creatingPatient.value) {
        return;
    }

    showCreatePatientModal.value = false;
};

const createPatientFromAttention = () => {
    creatingPatient.value = true;
    createPatientErrors.value = {};

    axios.post(route('heal_patients_store'), createPatientForm, {
        headers: { Accept: 'application/json' },
    })
        .then((response) => {
            const patient = response.data?.patient;

            if (!patient) {
                throw new Error('No se recibio el paciente creado.');
            }

            selectPatient(patient);
            showCreatePatientModal.value = false;
            window.alertaSistema('Paciente registrado', 'El paciente se cargó en esta atención.', 'success');
        })
        .catch((error) => {
            createPatientErrors.value = error.response?.data?.errors || {};
            const message = Object.values(createPatientErrors.value).flat().filter(Boolean).join(' ');

            window.alertaSistema(
                'No se pudo registrar el paciente',
                message || error.response?.data?.message || error.message || 'Revisa los campos obligatorios.',
                'error'
            );
        })
        .finally(() => {
            creatingPatient.value = false;
        });
};

const allergyDialog = reactive({
    show: false,
    allergy_id: '',
    description: '',
    error: '',
    processing: false,
});

const addPatientAllergy = () => {
    if (!seeker.patient) {
        return;
    }

    if (!props.allergyTypes.length) {
        window.alertaSistema('Sin tipos de alergia', 'No hay tipos de alergia configurados para registrar.', 'warning');
        return;
    }

    allergyDialog.allergy_id = props.allergyTypes[0]?.id ?? '';
    allergyDialog.description = '';
    allergyDialog.error = '';
    allergyDialog.processing = false;
    allergyDialog.show = true;
};

const closeAllergyDialog = () => {
    if (allergyDialog.processing) {
        return;
    }

    allergyDialog.show = false;
};

const submitAllergyDialog = () => {
    if (allergyDialog.processing || !seeker.patient) {
        return;
    }

    const description = allergyDialog.description?.trim();

    if (!allergyDialog.allergy_id || !description) {
        allergyDialog.error = 'Selecciona un tipo y escribe la descripción.';
        return;
    }

    allergyDialog.processing = true;
    allergyDialog.error = '';

    axios.post(route('heal_allergies_store'), {
        patient: seeker.patient.id,
        allergy: allergyDialog.allergy_id,
        description,
    }).then((response) => {
        if (!response.data?.success || !response.data?.allergy) {
            throw new Error(response.data?.message || 'No se pudo registrar la alergia.');
        }

        const allergy = response.data.allergy;

        summary.value = {
            ...(summary.value || {}),
            allergies: [
                allergy,
                ...((summary.value?.allergies || []).filter((item) => item.id !== allergy.id)),
            ].slice(0, 5),
        };

        allergyDialog.show = false;
        window.alertaSistema('Alergia registrada', 'La alergia se agregó al resumen del paciente.', 'success');
    }).catch((error) => {
        const errors = error.response?.data?.errors || {};
        const message = Object.values(errors).flat().filter(Boolean).join(' ');

        allergyDialog.error = message
            || error.response?.data?.message
            || error.message
            || 'No se pudo registrar la alergia.';
    }).finally(() => {
        allergyDialog.processing = false;
    });
};

const loadPatientSummary = (patientId) => {
    summary.value = null;

    axios.get(route('heal_attentions_patient_summary', patientId))
        .then((response) => {
            summary.value = response.data;
            loadLatestOdontogram();
            applyPendingEndodonticSessions();
            applyBillingSuggestions();
        });
};

const hasOdontogramRecords = () => Boolean(Object.keys(form.odontogram?.teeth || {}).length);

const loadLatestOdontogram = () => {
    const summaryPatientId = summary.value?.patient?.id || form.patient_id;

    if (
        isEdit.value
        || !summaryPatientId
        || !isDentalServiceType(form.service_type)
        || loadedOdontogramPatientId.value === summaryPatientId
        || hasOdontogramRecords()
        || !summary.value?.latest_odontogram
    ) {
        return;
    }

    form.odontogram = {
        teeth: cloneOdontogramTeeth(summary.value.latest_odontogram.teeth),
        bridges: cloneOdontogramTeeth(summary.value.latest_odontogram.bridges || []),
        edentulous: summary.value.latest_odontogram.edentulous || { upper: false, lower: false },
        notes: summary.value.latest_odontogram.notes || null,
        condition: form.odontogram?.condition || 'caries',
    };
    odontogramLoadedFromHistory.value = true;
    loadedOdontogramPatientId.value = summaryPatientId;
};

const treatmentToothKey = (treatment) => String(treatment?.endodontic_data?.tooth || '').trim().toLowerCase();

const applyPendingEndodonticSessions = () => {
    if (isEdit.value || !canEdit.value || !summary.value?.active_endodontic_treatments?.length) {
        return;
    }

    const currentKeys = new Set(
        form.treatments
            .filter((treatment) => treatment.treatment_type === 'endodontico')
            .map(treatmentToothKey)
    );

    summary.value.active_endodontic_treatments.forEach((pendingTreatment) => {
        const key = treatmentToothKey(pendingTreatment);

        if (key && currentKeys.has(key)) {
            return;
        }

        form.treatments.push(normalizePendingEndodonticTreatment(pendingTreatment));
        currentKeys.add(key);
    });
};

const billingProcedures = computed(() => summary.value?.billing?.procedures || []);

const selectedChargeProcedureIds = computed(() => new Set(
    form.procedure_charges.map((charge) => Number(charge.procedure_id))
));

const chargeProcedureById = (procedureId) => billingProcedures.value.find((procedure) => Number(procedure.id) === Number(procedureId));
const showProcedureChargeModal = ref(false);
const procedureChargeModalContext = ref('save');
const procedureChargePromptAnswered = ref(false);
const canOfferProcedureCharges = computed(() => canEdit.value && seeker.patient && billingProcedures.value.length > 0);
const procedureChargeModalSubmitText = computed(() => (
    procedureChargeModalContext.value === 'sign' ? 'Guardar y firmar' : 'Guardar atención'
));

const confirmTrashAction = (message) => window.alertaSistema(
    'Confirmar eliminación',
    message,
    'warning',
    {
        duration: 0,
        showCancelButton: true,
        confirmButtonText: 'Eliminar',
        cancelButtonText: 'Cancelar',
    }
);

const addProcedureCharge = (procedure, options = {}) => {
    if (!procedure || selectedChargeProcedureIds.value.has(Number(procedure.id))) {
        return;
    }

    form.procedure_charges.push({
        procedure_id: procedure.id,
        name: procedure.name,
        price: Number(options.price ?? procedure.default_price ?? 0),
        quantity: Number(options.quantity ?? 1),
        notes: options.notes || '',
        suggested: Boolean(options.suggested),
    });
};

const removeProcedureCharge = (index) => {
    confirmTrashAction('Se quitará este procedimiento/cobro de la atención.').then((result) => {
        if (result.isConfirmed) {
            form.procedure_charges.splice(index, 1);
        }
    });
};

const addManualProcedureCharge = () => {
    const procedure = billingProcedures.value.find((item) => !selectedChargeProcedureIds.value.has(Number(item.id)));
    addProcedureCharge(procedure);
};

const openProcedureChargeModal = (context = 'save') => {
    procedureChargeModalContext.value = context;
    procedureChargePromptAnswered.value = true;

    if (!form.procedure_charges.length) {
        addManualProcedureCharge();
    }

    showProcedureChargeModal.value = true;
};

const closeProcedureChargeModal = () => {
    showProcedureChargeModal.value = false;
};

const applyBillingSuggestions = () => {
    if (isEdit.value || !canEdit.value || !summary.value?.billing) {
        return;
    }

    const consultation = summary.value.billing.consultation_procedure;

    if (summary.value.billing.should_charge_consultation && consultation) {
        addProcedureCharge(consultation, {
            suggested: true,
            notes: 'Consulta sugerida por regla de primera atención o más de 2 meses desde la última atención.',
        });
    }
};

const formatSummaryDate = (value) => {
    if (!value) {
        return 'Sin registro';
    }

    return new Intl.DateTimeFormat('es-PE', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(new Date(value));
};

const toggleVitalSigns = () => {
    showVitalSigns.value = !showVitalSigns.value;
};

const updateBodyMassIndex = () => {
    const height = Number.parseFloat(form.height);
    const weight = Number.parseFloat(form.weight);

    if (!height || !weight) {
        form.body_mass_index = null;
        return;
    }

    const heightInMeters = height > 3 ? height / 100 : height;
    form.body_mass_index = Number(weight / (heightInMeters * heightInMeters)).toFixed(2);
};

const addExam = () => {
    form.exams.push(defaultExam());
};

const removeExam = (index) => {
    confirmTrashAction('Se eliminara este examen complementario.').then((result) => {
        if (result.isConfirmed) {
            form.exams.splice(index, 1);
        }
    });
};

// Subida del archivo y análisis con IA de cada fila de exámenes.
const examUploading = reactive({});
const examAnalyzing = reactive({});

// Una imagen subida se muestra en miniatura; PDF y Word quedan como enlace.
const isExamImage = (exam) => /\.(jpe?g|png|webp|gif)$/i.test(String(exam?.file_name || exam?.file_path || ''));

const uploadExamFile = (exam, index, event) => {
    const file = event.target.files && event.target.files[0];

    if (!file) {
        return;
    }

    const payload = new FormData();
    payload.append('file', file);
    examUploading[index] = true;

    axios.post(route('heal_attentions_exams_upload'), payload, {
        headers: { Accept: 'application/json' },
    })
        .then((response) => {
            exam.file_path = response.data.path;
            exam.file_name = response.data.name;
            exam.file_url = response.data.url;
            // Archivo nuevo: la lectura anterior ya no corresponde.
            exam.ai_result = null;
            exam.ai_provider = null;
            exam.ai_model = null;
            exam.ai_analyzed_at = null;
            window.alertaSistema('Archivo cargado', 'El archivo del estudio se cargó. Ya puedes pedir la lectura de la IA.', 'success');
        })
        .catch((error) => {
            window.alertaSistema(
                'No se pudo subir el archivo',
                error.response?.data?.message || 'Revisa el archivo e intenta de nuevo.',
                'error'
            );
        })
        .finally(() => {
            examUploading[index] = false;
            event.target.value = '';
        });
};

const analyzeExam = (exam, index) => {
    if (!exam.file_path) {
        window.alertaSistema('Falta el archivo', 'Sube primero la imagen, el PDF o el Word del estudio.', 'error');
        return;
    }

    examAnalyzing[index] = true;

    axios.post(route('heal_attentions_exams_analyze'), {
        file_path: exam.file_path,
        file_name: exam.file_name,
        exam_type: exam.exam_type,
        name: exam.name,
        description: exam.description,
        instructions: exam.ai_instructions,
        patient_id: seeker.patient?.id || form.patient_id || null,
    }, {
        headers: { Accept: 'application/json' },
        // La IA puede tardar más que el timeout global de 20 s.
        timeout: 200000,
    })
        .then((response) => {
            exam.ai_result = response.data.result;
            exam.ai_provider = response.data.provider;
            exam.ai_model = response.data.model;
            exam.ai_analyzed_at = response.data.analyzed_at;
            window.alertaSistema('Lectura lista', 'La IA terminó de analizar el estudio. Revísala antes de guardar.', 'success');
        })
        .catch((error) => {
            window.alertaSistema(
                'No se pudo analizar el examen',
                error.response?.data?.message
                    || (error.code === 'ECONNABORTED'
                        ? 'La IA tardó demasiado en responder. Intenta de nuevo.'
                        : 'Revisa el archivo e intenta de nuevo.'),
                'error'
            );
        })
        .finally(() => {
            examAnalyzing[index] = false;
        });
};

// Copia la lectura de la IA al resultado del examen para guardarlo con la atención.
const useExamAiResult = (exam) => {
    if (!exam.ai_result) {
        return;
    }

    exam.result = exam.ai_result;
    window.alertaSistema('Lectura copiada', 'La lectura de la IA quedó en el resultado del examen. Revísala y ajusta lo que haga falta.', 'success');
};

const addTreatment = () => {
    form.treatments.push(normalizeTreatment());
};

const removeTreatment = (index) => {
    confirmTrashAction('Se eliminará este tratamiento de la atención.').then((result) => {
        if (result.isConfirmed) {
            form.treatments.splice(index, 1);
        }
    });
};

const syncEndodonticData = (treatment) => {
    if (treatment.treatment_type === 'endodontico') {
        treatment.endodontic_data = normalizeEndodonticData({
            ...treatment.endodontic_data,
            session_number: treatment.endodontic_data?.session_number || 1,
            status: treatment.endodontic_data?.status || 'proceso',
        });
        return;
    }

    treatment.endodontic_data = null;
};

const syncPharmacologicalData = (treatment) => {
    if (treatment.treatment_type === 'farmacologica') {
        treatment.pharmacological_data = normalizePharmacologicalData(treatment.pharmacological_data);
        return;
    }

    treatment.pharmacological_data = null;
};

const onTreatmentTypeChange = (treatment) => {
    syncEndodonticData(treatment);
    syncPharmacologicalData(treatment);
};

const queueCie10Search = (search, mode) => {
    cie10SearchTerms[mode] = search || '';
};

const searchCie10 = (mode) => {
    const search = cie10SearchTerms[mode]?.trim();

    if (!search) {
        return;
    }

    axios.get(route('heal_attentions_cie10_search'), {
        params: { search, mode },
    }).then((response) => {
        const options = response.data.map(cie10Option);

        if (mode === 'code') {
            cie10CodeOptions.value = options;
            return;
        }

        cie10DescriptionOptions.value = options;
    });
};

const currentDoctorHasCustomPin = computed(() => Boolean(props.currentDoctor?.has_custom_pin));

const pinDialog = reactive({
    show: false,
    email: '',
    password: '',
    current_pin: '',
    new_pin: '',
    new_pin_confirmation: '',
    error: '',
    processing: false,
});

const changeDoctorPin = () => {
    if (!props.currentDoctor) {
        window.alertaSistema('Sin doctor vinculado', 'Tu cuenta no está vinculada a un doctor para modificar el PIN.', 'warning');
        return;
    }

    pinDialog.email = '';
    pinDialog.password = '';
    pinDialog.current_pin = '';
    pinDialog.new_pin = '';
    pinDialog.new_pin_confirmation = '';
    pinDialog.error = '';
    pinDialog.processing = false;
    pinDialog.show = true;
};

const closePinDialog = () => {
    if (pinDialog.processing) {
        return;
    }

    pinDialog.show = false;
};

const submitPinDialog = () => {
    if (pinDialog.processing || !props.currentDoctor) {
        return;
    }

    const email = pinDialog.email?.trim();
    const password = pinDialog.password;
    const newPin = pinDialog.new_pin;
    const confirmation = pinDialog.new_pin_confirmation;

    if (!email) {
        pinDialog.error = 'Ingresa tu correo electrónico.';
        return;
    }

    if (!password) {
        pinDialog.error = 'Ingresa tu contraseña.';
        return;
    }

    if (!/^\d{4}$/.test(newPin || '')) {
        pinDialog.error = 'El nuevo PIN debe tener exactamente 4 dígitos.';
        return;
    }

    if (newPin !== confirmation) {
        pinDialog.error = 'El nuevo PIN y su confirmación no coinciden.';
        return;
    }

    const payload = {
        email,
        password,
        new_pin: newPin,
        new_pin_confirmation: confirmation,
    };

    // Si el doctor ya tiene un PIN propio, también se envía el PIN actual.
    if (currentDoctorHasCustomPin.value) {
        if (!/^\d{4}$/.test(pinDialog.current_pin || '')) {
            pinDialog.error = 'Ingresa tu PIN actual (4 dígitos).';
            return;
        }

        payload.current_pin = pinDialog.current_pin;
    }

    pinDialog.processing = true;
    pinDialog.error = '';

    axios.post(route('heal_doctors_pin_update'), payload)
        .then(() => {
            // Actualiza el estado local para reflejar el cambio en la interfaz.
            if (props.currentDoctor) {
                props.currentDoctor.has_custom_pin = true;
            }

            if (page.props.health?.currentDoctor) {
                page.props.health.currentDoctor.has_custom_pin = true;
            }

            pinDialog.show = false;
            window.alertaSistema('PIN actualizado', 'El nuevo PIN de firma ya está activo.', 'success');
        })
        .catch((error) => {
            const errors = error.response?.data?.errors || {};
            const message = Object.values(errors).flat().filter(Boolean).join(' ');

            pinDialog.error = message
                || error.response?.data?.message
                || 'No se pudo actualizar el PIN.';
        })
        .finally(() => {
            pinDialog.processing = false;
        });
};

const sendDoctorAccessReset = async () => {
    if (!props.canChooseDoctor || !form.doctor_id?.code) {
        return;
    }

    const enviarCorreo = async () => {
        const response = await axios.post(route('heal_doctors_access_reset', form.doctor_id.code));

        return {
            message: response.data?.message || 'Se envió el correo para restablecer el acceso.',
            type: 'success',
        };
    };

    const result = await window.alertaSistema(
        'Restablecer acceso del doctor',
        'Se enviará un correo para restablecer su contraseña y su PIN volverá temporalmente a 1234.',
        'warning',
        {
            duration: 0,
            showCancelButton: true,
            confirmButtonText: 'Enviar correo',
            cancelButtonText: 'Cancelar',
            loadingText: 'Enviando correo...',
            showLoaderOnConfirm: true,
            onConfirm: enviarCorreo,
            preConfirm: enviarCorreo,
        }
    );

    if (!result?.isConfirmed) {
        return;
    }

    if (window.alertaSistema.enAracodito?.()) {
        return;
    }

    if (result.value?.message) {
        window.alertaSistema('Correo enviado', result.value.message, 'success');
    }
};

const signDialog = reactive({
    show: false,
    signed_at: '',
    pin: '',
    error: '',
    processing: false,
});

const closeSignDialog = () => {
    if (signDialog.processing) {
        return;
    }

    signDialog.show = false;
    signing.value = false;
};

const submitSignDialog = () => {
    if (signDialog.processing) {
        return;
    }

    const signedAt = signDialog.signed_at;
    const pin = signDialog.pin;

    if (!signedAt) {
        signDialog.error = 'Ingresa la hora de firma.';
        return;
    }

    if (!/^\d{4}$/.test(pin || '')) {
        signDialog.error = 'El PIN debe tener 4 números.';
        return;
    }

    signDialog.processing = true;
    signDialog.error = '';

    axios.post(route('heal_attentions_sign', props.attention.id), {
        pin,
        signed_at: signedAt,
    }).then(() => {
        signDialog.show = false;
        signing.value = false;
        showPrescriptionOption({
            title: 'Atención firmada',
            text: 'El documento quedó bloqueado para modificaciones. Puedes descargar la receta médica ahora.',
            attentionId: props.attention.id,
            onClose: () => {
                router.reload();
            },
        });
    }).catch((error) => {
        const errors = error.response?.data?.errors || {};
        const message = Object.values(errors).flat().filter(Boolean).join(' ');

        signDialog.error = message
            || error.response?.data?.message
            || 'No se pudo firmar la atención.';
    }).finally(() => {
        signDialog.processing = false;
        if (!signDialog.show) {
            signing.value = false;
        }
    });
};

const continueSignAttention = async () => {
    signing.value = true;

    const warning = await window.alertaSistema(
        'Firma médico legal',
        'Después de firmar esta atención ya no podrá ser modificada ni eliminada. Revisa cuidadosamente relato, hallazgos, diagnóstico, tratamientos, exámenes y odontograma antes de continuar.',
        'warning',
        {
            duration: 0,
            showCancelButton: true,
            confirmButtonText: 'Entiendo, continuar',
            cancelButtonText: 'Revisar antes',
        }
    );

    if (!warning?.isConfirmed) {
        signing.value = false;
        return;
    }

    signDialog.signed_at = localDateTimeInputValue();
    signDialog.pin = '';
    signDialog.error = '';
    signDialog.processing = false;
    signDialog.show = true;
};


const signAttention = () => {
    if (!isEdit.value || isSigned.value) {
        return;
    }

    if (
        canOfferProcedureCharges.value
        && !procedureChargePromptAnswered.value
        && !form.procedure_charges.length
    ) {
        procedureChargePromptAnswered.value = true;

        window.alertaSistema(
            'Procedimientos/cobros',
            '¿Deseas agregar procedimientos y precios antes de firmar esta atención?',
            'question',
            {
                duration: 0,
                showCancelButton: true,
                confirmButtonText: 'Sí, agregar',
                cancelButtonText: 'Firmar sin cobros',
            }
        ).then((result) => {
            if (result?.isConfirmed) {
                openProcedureChargeModal('sign');
                return;
            }

            continueSignAttention();
        });

        return;
    }

    continueSignAttention();
};

const submitAttention = ({ afterSuccess = null, showSuccess = true, stayOnAttention = false } = {}) => {
    form.attention_at = `${form.attention_date || ''} ${form.attention_time || ''}`.trim();
    form.stay_on_attention = stayOnAttention;

    const options = {
        preserveScroll: true,
        onSuccess: (page) => {
            closeProcedureChargeModal();

            if (afterSuccess) {
                afterSuccess();
                return;
            }

            if (!showSuccess) {
                return;
            }

            if (isEdit.value && props.attention?.id) {
                const attentionId = props.attention.id;

                showPrescriptionOption({
                    title: 'Atención actualizada',
                    text: 'La atención se guardó correctamente. Puedes descargar la receta médica ahora.',
                    attentionId,
                });
            } else {
                const attentionId = page?.props?.attention?.id;

                showPrescriptionOption({
                    title: 'Atención guardada',
                    text: 'La atención se guardó correctamente. Puedes descargar la receta médica ahora.',
                    attentionId,
                });
            }
        },
        onFinish: () => {
            form.stay_on_attention = false;
        },
        onError: (errors) => {
            const message = Object.values(errors || {}).flat().filter(Boolean).join(' ');

            window.alertaSistema(
                'No se pudo guardar',
                message || 'Revisa los campos obligatorios de la atención.',
                'error'
            );
        },
    };

    if (isEdit.value) {
        form.put(route('heal_attentions_update', props.attention.id), options);
        return;
    }

    form.post(route('heal_attentions_store'), options);
};

const submitProcedureChargeModal = () => {
    if (procedureChargeModalContext.value === 'sign') {
        submitAttention({
            showSuccess: false,
            stayOnAttention: true,
            afterSuccess: continueSignAttention,
        });
        return;
    }

    submitAttention();
};

const saveAttention = () => {
    if (
        canOfferProcedureCharges.value
        && !procedureChargePromptAnswered.value
        && !form.procedure_charges.length
    ) {
        procedureChargePromptAnswered.value = true;

        window.alertaSistema(
            'Procedimientos/cobros',
            '¿Deseas agregar procedimientos y precios antes de guardar esta atención?',
            'question',
            {
                duration: 0,
                showCancelButton: true,
                confirmButtonText: 'Sí, agregar',
                cancelButtonText: 'Guardar sin cobros',
            }
        ).then((result) => {
            if (result?.isConfirmed) {
                openProcedureChargeModal();
                return;
            }

            submitAttention();
        });

        return;
    }

    submitAttention();
};

onBeforeUnmount(() => {
    clearInterval(voiceTimer);
    cancelVoiceWarning();

    if (voice.recording) {
        try {
            voiceOpusRecorder?.stop();
            voiceRecorder?.stop();
        } catch (error) {
            // El componente se está cerrando: no hace falta enviar el audio.
        }
    }

    voiceRecorder = null;
    voiceOpusRecorder = null;
    stopVoiceTracks();
});

onMounted(() => {
    restoreTouchMode();

    if (!form.odontogram?.teeth) {
        form.odontogram = blankOdontogram('caries');
    }

    loadLatestOdontogram();
});

watch(() => form.service_type, () => {
    loadLatestOdontogram();
});

watch(() => form.doctor_id, (doctor) => {
    if (!canEdit.value || !doctor?.service_type) {
        return;
    }

    form.service_type = doctor.service_type;
}, { deep: true });

watch(() => [form.height, form.weight], updateBodyMassIndex);

const addCie10 = (option) => {
    if (!option?.id || cie10Diagnoses.value.some((item) => item.id === option.id)) {
        return;
    }

    cie10Diagnoses.value = [...cie10Diagnoses.value, { ...option, comment: '' }];
};

const removeCie10 = (item) => {
    cie10Diagnoses.value = cie10Diagnoses.value.filter((actual) => actual.key !== item.key);
};

/**
 * Sincroniza los diagnósticos CIE10 con el formulario y con el texto del
 * diagnóstico clínico: cada código va junto a su descripción.
 */
const syncCie10 = () => {
    form.cie10_id = cie10Diagnoses.value[0]?.id || null;
    form.diagnoses = cie10Diagnoses.value.map((item) => ({
        cie10_id: item.id || null,
        code: item.cie10x || null,
        description: item.description_label || item.description || null,
        comment: String(item.comment || '').trim() || null,
    }));

    const bloque = cie10Diagnoses.value.map(cie10BlockLine).join('\n');
    let texto = String(form.diagnosis || '');

    if (cie10TextBlock.value && texto.includes(cie10TextBlock.value)) {
        texto = texto.replace(cie10TextBlock.value, '').replace(/\n{3,}/g, '\n\n').trim();
    }

    cie10TextBlock.value = bloque;
    form.diagnosis = bloque ? (texto ? `${texto}\n\n${bloque}` : bloque) : texto;
};

// Elegir en cualquiera de los dos buscadores agrega el diagnóstico a la lista.
watch(cie10CodePicker, (value) => {
    if (!value) {
        return;
    }

    addCie10(value);
    cie10CodePicker.value = null;
});

watch(cie10DescriptionPicker, (value) => {
    if (!value) {
        return;
    }

    addCie10(value);
    cie10DescriptionPicker.value = null;
});

watch(cie10Diagnoses, syncCie10, { deep: true });

// Navegación entre pasos: botones "Atrás" y "Siguiente" al final del contenido.
const nextStep = () => {
    if (currentStep.value < steps.length) {
        goToStep(currentStep.value + 1);
    }
};

const prevStep = () => {
    if (currentStep.value > 1) {
        goToStep(currentStep.value - 1);
    }
};

const nextStepLabel = computed(() => steps.find((step) => step.id === currentStep.value + 1)?.label || '');

// Dictado compacto: el botón de la barra de herramientas inicia o detiene la grabación.
const toggleVoiceDictation = () => {
    if (voice.recording) {
        stopVoiceRecording();
        return;
    }

    if (voice.processing) {
        return;
    }

    // En http el navegador bloquea el micrófono: se explica y se ofrece pasar a https.
    if (voiceRequiresSecureContext.value) {
        window.alertaSistema(
            'El dictado necesita conexión segura',
            'Esta página se abrió con http y el navegador bloquea el micrófono. Abre el sistema con https:// o con http://localhost.',
            'warning',
            {
                duration: 0,
                showCancelButton: true,
                confirmButtonText: 'Abrir con HTTPS',
                cancelButtonText: 'Cerrar',
            }
        ).then((result) => {
            if (result?.isConfirmed) {
                switchVoiceToHttps();
            }
        });
        return;
    }

    startVoiceRecording();
};

const showVoicePanel = computed(() => (
    canEdit.value
    && (voice.recording || voice.processing || Boolean(voice.transcript) || voice.filled.length > 0)
));

const closeVoiceSummary = () => {
    voice.transcript = '';
    voice.filled = [];
    voice.showTranscript = false;
};

// Diagnósticos frecuentes: un clic busca por descripción y muestra opciones para agregar.
const commonDiagnoses = [
    { label: 'Caries dental', term: 'caries' },
    { label: 'Gingivitis', term: 'gingivitis' },
    { label: 'Enfermedad periodontal', term: 'periodontal' },
    { label: 'Pulpitis', term: 'pulpitis' },
    { label: 'Absceso dental', term: 'absceso dental' },
    { label: 'Traumatismo dental', term: 'traumatismo dental' },
];
const quickDiagnosis = reactive({ loading: false, label: '', options: [] });

const searchCommonDiagnosis = (suggestion) => {
    if (!canEdit.value || quickDiagnosis.loading) {
        return;
    }

    quickDiagnosis.loading = true;
    quickDiagnosis.label = suggestion.label;
    quickDiagnosis.options = [];

    axios.get(route('heal_attentions_cie10_search'), {
        params: { search: suggestion.term, mode: 'description' },
    }).then((response) => {
        quickDiagnosis.options = (response.data || []).map(cie10Option).filter(Boolean).slice(0, 6);
    }).catch(() => {
        quickDiagnosis.options = [];
        window.alertaSistema('No se pudo buscar', 'Revisa tu conexión e intenta de nuevo o usa el buscador CIE10.', 'error');
    }).finally(() => {
        quickDiagnosis.loading = false;
    });
};

const addQuickDiagnosis = (option) => {
    addCie10(option);
    quickDiagnosis.options = [];
    quickDiagnosis.label = '';
};

const closeQuickDiagnosis = () => {
    quickDiagnosis.options = [];
    quickDiagnosis.label = '';
};

// Plantillas rápidas de tratamientos odontológicos frecuentes.
const treatmentTemplates = [
    {
        key: 'profilaxis',
        label: 'Profilaxis dental',
        treatment: {
            treatment_type: 'preventivo',
            name: 'Profilaxis dental',
            description: 'Limpieza dental con ultrasonido y pasta profiláctica.',
            indications: 'Control cada 6 meses.',
        },
    },
    {
        key: 'restauracion',
        label: 'Restauración con resina',
        treatment: {
            treatment_type: 'restauracion_dental',
            name: 'Restauración con resina',
            description: 'Aislamiento, remoción de tejido cariado y obturación con resina composite.',
            indications: 'Control en 7 días.',
        },
    },
    {
        key: 'exodoncia',
        label: 'Exodoncia simple',
        treatment: {
            treatment_type: 'extraccion_dental',
            name: 'Exodoncia simple',
            description: 'Extracción dental bajo anestesia local.',
            indications: 'Morder gasa por 30 minutos, no fumar en 24 horas.',
        },
    },
    {
        key: 'endodoncia',
        label: 'Endodoncia',
        treatment: {
            treatment_type: 'endodontico',
            name: 'Tratamiento endodóntico',
            description: 'Apertura cameral, instrumentación y obturación de conductos.',
            indications: 'Control en 7 días.',
        },
    },
    {
        key: 'amoxicilina',
        label: 'Amoxicilina 500 mg',
        treatment: {
            treatment_type: 'farmacologica',
            pharmacological_data: {
                active_ingredient: 'Amoxicilina',
                dosage: '500 mg',
                frequency: 'Cada 8 horas',
                brand: '',
                administration_indications: 'Tomar después de las comidas por 7 días.',
            },
        },
    },
    {
        key: 'ibuprofeno',
        label: 'Ibuprofeno 400 mg',
        treatment: {
            treatment_type: 'farmacologica',
            pharmacological_data: {
                active_ingredient: 'Ibuprofeno',
                dosage: '400 mg',
                frequency: 'Cada 8 horas',
                brand: '',
                administration_indications: 'Tomar después de los alimentos si hay dolor, máximo 5 días.',
            },
        },
    },
];

const applyTreatmentTemplate = (template) => {
    if (!canEdit.value || !template?.treatment) {
        return;
    }

    const nuevo = normalizeTreatment(template.treatment);
    const vacia = form.treatments.findIndex((treatment) => isEmptyTreatment(treatment));

    if (vacia !== -1) {
        form.treatments.splice(vacia, 1, nuevo);
        return;
    }

    form.treatments.push(nuevo);
};
</script>

<template>
    <form @submit.prevent="saveAttention" :class="['health-attention-shell', { 'health-attention-touch': touchMode }]">
        <!-- Barra de herramientas discreta: avance del formulario, modo táctil y dictado. -->
        <div class="health-toolbar">
            <div class="health-step-progress">
                <span>Paso {{ currentStep }} de {{ steps.length }}</span>
                <div class="health-progress-track" aria-hidden="true">
                    <span class="health-progress-fill" :style="{ width: `${(currentStep / steps.length) * 100}%` }"></span>
                </div>
            </div>
            <div class="health-toolbar-tools">
                <button
                    type="button"
                    class="health-tool-btn"
                    :class="{ 'is-active': touchMode }"
                    :aria-pressed="touchMode ? 'true' : 'false'"
                    @click="toggleTouchMode"
                >
                    <HealthFormIcon name="clipboard" class="h-4 w-4" />
                    {{ touchMode ? 'Modo táctil: activo' : 'Modo táctil' }}
                </button>
                <button
                    v-if="canEdit"
                    type="button"
                    class="health-tool-btn health-tool-btn-voice"
                    :class="{ 'is-recording': voice.recording || voice.processing }"
                    :disabled="voice.processing"
                    :aria-label="voice.processing ? 'Procesando dictado' : voice.recording ? 'Detener dictado' : 'Dictar con voz'"
                    @click="toggleVoiceDictation"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
                        <rect x="9" y="2.5" width="6" height="11" rx="3" />
                        <path d="M5.5 11a6.5 6.5 0 0 0 13 0" />
                        <path d="M12 17.5V21" />
                        <path d="M8.5 21h7" />
                    </svg>
                    {{ voice.processing ? 'Procesando dictado...' : voice.recording ? `Detener dictado · ${formatVoiceTime(voice.seconds)}` : 'Dictar con voz' }}
                </button>
            </div>
        </div>

        <!-- Panel de dictado: solo aparece mientras se graba o cuando la IA ya llenó campos. -->
        <div v-if="showVoicePanel" class="panel health-voice-inline" :class="{ 'is-recording': voice.recording }">
            <div class="health-voice-head">
                <span v-if="voice.recording" class="health-voice-time">
                    <span class="health-voice-dot"></span>
                    {{ formatVoiceTime(voice.seconds) }}
                </span>
                <div class="health-voice-copy">
                    <strong>
                        {{ voice.recording ? 'Grabando dictado...' : voice.processing ? 'La IA está ordenando el audio...' : 'Dictado terminado' }}
                    </strong>
                    <small v-if="voice.recording">
                        Habla claro: relato, hallazgos, diagnóstico y piezas dentales. Se envía solo a los {{ voiceMaxSeconds }} segundos.
                    </small>
                    <small v-else-if="voice.processing">Puede tardar unos segundos.</small>
                    <small v-else-if="voice.filled.length">
                        Se llenaron: {{ voice.filled.join(', ') }}. Revisa y corrige antes de guardar.
                    </small>
                </div>
                <button v-if="voice.recording" type="button" class="btn btn-danger btn-sm" @click="stopVoiceRecording">
                    Detener y llenar
                </button>
                <button v-else-if="!voice.processing" type="button" class="btn btn-outline-dark btn-sm" @click="closeVoiceSummary">
                    Cerrar
                </button>
            </div>
            <p v-if="voice.recording && voice.warning" class="health-voice-note is-warning">
                Quedan pocos segundos: termina tu dictado, el audio se enviará solo.
            </p>
            <div v-if="voice.transcript" class="health-voice-inline-actions">
                <button
                    type="button"
                    class="btn btn-outline-primary btn-sm"
                    @click="voice.showTranscript = !voice.showTranscript"
                >
                    {{ voice.showTranscript ? 'Ocultar lo dictado' : 'Ver lo que se entendió' }}
                </button>
            </div>
            <div v-if="voice.showTranscript && voice.transcript" class="health-voice-transcript">
                {{ voice.transcript }}
            </div>
        </div>

        <div v-if="isSigned" class="panel health-alert border-danger/40 bg-danger/10 text-danger">
            <div class="font-semibold">Atención firmada</div>
            <div class="text-sm">Este documento médico legal fue firmado el {{ formatSummaryDate(props.attention.signed_at) }} y ya no puede modificarse.</div>
        </div>
        <div v-if="form.errors.appointment_id" class="panel health-alert border-danger/40 bg-danger/10 text-danger">
            {{ form.errors.appointment_id }}
        </div>

        <nav class="health-step-bar" role="tablist" aria-label="Pasos de la atención">
            <button
                v-for="step in steps"
                :key="step.id"
                type="button"
                role="tab"
                class="health-step-tab"
                :class="{ 'is-active': currentStep === step.id }"
                :aria-selected="currentStep === step.id ? 'true' : 'false'"
                @click="goToStep(step.id)"
            >
                <span class="health-step-number">{{ step.id }}</span>
                <span class="health-step-label">{{ step.label }}</span>
            </button>
        </nav>

        <div class="health-attention-layout grid grid-cols-1 xl:grid-cols-4 gap-4">
            <div class="space-y-4 xl:order-2">
                <div class="panel health-side-hero">
                    <div class="flex flex-col items-center">
                        <template v-if="seeker.patient">
                            <div class="flex items-center justify-center gap-3">
                                <img
                                    v-if="hasPatientImage(seeker.patient)"
                                    :src="patientImageUrl(seeker.patient)"
                                    alt=""
                                    class="w-24 h-24 rounded-full object-cover health-patient-avatar"
                                    @error="markImageFailed(seeker.patient)"
                                />
                                <img
                                    v-else
                                    :src="avatarUrl(seeker.patient.person?.full_name, 300)"
                                    alt=""
                                    class="w-24 h-24 rounded-full object-cover health-patient-avatar"
                                />
                                <button
                                    type="button"
                                    class="btn btn-outline-danger btn-sm whitespace-nowrap health-soft-danger"
                                    @click="addPatientAllergy"
                                >
                                    <IconAllergySvgrepo class="w-4 h-4 mr-1" />
                                    +Alergias
                                </button>
                            </div>
                            <div class="mt-3 text-center">
                                <div class="font-semibold text-primary">{{ seeker.patient.person?.full_name }}</div>
                                <div class="text-xs text-white-dark">{{ seeker.patient.person?.number }}</div>
                            </div>
                        </template>
                        <template v-else>
                            <div class="health-hero-illustration">
                                <HealthFormIcon name="clipboard" class="h-20 w-20" />
                            </div>
                            <div class="mt-4 text-center">
                                <div class="text-base font-bold text-[#101a44] dark:text-white">Seleccione o busque un paciente</div>
                                <div class="mt-1 text-xs text-white-dark">Para iniciar el registro de la atención</div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="panel health-side-card">
                    <div class="health-section-title mb-4">
                        <span class="health-title-icon"><HealthFormIcon name="patient" /></span>
                        <h3>Resumen del paciente</h3>
                    </div>
                    <template v-if="seeker.patient">
                        <div class="space-y-4 text-sm">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded border border-slate-200 dark:border-slate-700 p-3">
                                    <div class="text-white-dark text-xs">Edad</div>
                                    <div class="font-semibold text-primary">{{ summary?.patient?.age ?? 'Sin dato' }}</div>
                                </div>
                                <div class="rounded border border-slate-200 dark:border-slate-700 p-3">
                                    <div class="text-white-dark text-xs">Última atención</div>
                                    <div class="font-semibold">{{ formatSummaryDate(summary?.last_attention?.attention_at) }}</div>
                                </div>
                            </div>

                            <div>
                                <div class="font-semibold mb-2">Últimos diagnósticos</div>
                                <ul v-if="summary?.diagnoses?.length" class="space-y-2">
                                    <li v-for="item in summary.diagnoses" :key="item.id" class="rounded bg-slate-50 dark:bg-slate-800 p-2">
                                        <div class="text-xs text-white-dark">{{ formatSummaryDate(item.attention_at) }}</div>
                                        <div class="line-clamp-2">{{ item.diagnosis }}</div>
                                    </li>
                                </ul>
                                <div v-else class="text-white-dark text-xs">Sin diagnósticos previos.</div>
                            </div>

                            <div>
                                <div class="font-semibold mb-2">Alergias</div>
                                <ul v-if="summary?.allergies?.length" class="space-y-2">
                                    <li v-for="item in summary.allergies" :key="item.id" class="rounded bg-danger/10 text-danger p-2">
                                        <div class="font-semibold">{{ item.title }}</div>
                                        <div class="text-xs">{{ item.description }}</div>
                                    </li>
                                </ul>
                                <div v-else class="text-white-dark text-xs">Sin alergias registradas.</div>
                            </div>

                            <div>
                                <div class="font-semibold mb-2">Últimos tratamientos</div>
                                <ul v-if="summary?.treatments?.length" class="space-y-2">
                                    <li v-for="item in summary.treatments" :key="item.id" class="rounded bg-slate-50 dark:bg-slate-800 p-2">
                                        <div class="text-xs text-white-dark">{{ formatSummaryDate(item.attention_at) }}</div>
                                        <div class="line-clamp-2">{{ item.treatment_plan }}</div>
                                    </li>
                                </ul>
                                <div v-else class="text-white-dark text-xs">Sin tratamientos previos.</div>
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <div class="text-sm text-white-dark">Selecciona un paciente para ver su resumen clínico.</div>
                    </template>
                </div>

                <div class="panel health-side-card">
                    <div class="health-section-title mb-4">
                        <span class="health-title-icon"><HealthFormIcon name="lock" /></span>
                        <h3>Firma médica</h3>
                    </div>
                    <template v-if="isSigned">
                        <div class="rounded border border-success/30 bg-success/10 text-success p-3 text-sm">
                            <div class="font-semibold">Documento firmado</div>
                            <div>{{ formatSummaryDate(props.attention.signed_at) }}</div>
                        </div>
                    </template>
                    <template v-else>
                        <p class="text-sm text-white-dark mb-4">
                            La firma bloquea la atención para nuevas modificaciones.
                        </p>
                        <button v-if="isEdit" type="button" class="btn btn-danger w-full" :class="{ 'opacity-25 cursor-not-allowed': signing }" :disabled="signing" @click="signAttention">
                            <svg v-if="signing" class="inline-block h-4 w-4 animate-spin ltr:mr-2 rtl:ml-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10" stroke-dasharray="31.4 31.4" stroke-linecap="round" />
                            </svg>
                            {{ signing ? 'Firmando...' : 'Firmar atención' }}
                        </button>
                        <div v-else class="text-xs text-white-dark">
                            Guarda la atención para habilitar la firma.
                        </div>
                    </template>

                    <button
                        v-if="props.currentDoctor"
                        type="button"
                        class="btn btn-outline-primary btn-sm w-full mt-4"
                        @click="changeDoctorPin"
                    >
                        Cambiar mi PIN
                    </button>
                </div>
            </div>

            <div class="xl:col-span-3 xl:order-1 space-y-4">
                <div v-show="currentStep === 1" class="panel health-card health-main-grid grid grid-cols-1 md:grid-cols-6 gap-4">
                    <div class="md:col-span-6 health-section-title">
                        <span class="health-title-icon health-title-icon-blue"><HealthFormIcon name="patient" /></span>
                        <h3>Información principal</h3>
                    </div>
                    <div class="md:col-span-3">
                        <InputLabel value="Paciente" />
                        <div class="relative">
                            <input
                                v-model="seeker.search"
                                type="text"
                                class="form-input pr-24"
                                placeholder="Buscar por nombre o documento"
                                :disabled="!canEdit"
                                @keydown.enter.prevent="searchPatients"
                            />
                            <div class="absolute right-1 inset-y-0 my-auto flex h-7 items-center gap-1">
                                <button
                                    v-if="!isEdit"
                                    type="button"
                                    class="inline-flex h-7 w-10 items-center justify-center gap-0.5 rounded bg-success text-white shadow hover:bg-success/90 disabled:cursor-not-allowed disabled:opacity-60"
                                    :disabled="!canEdit"
                                    v-tippy="{ content: 'Registrar paciente', placement: 'top' }"
                                    @click="openCreatePatientModal"
                                >
                                    <icon-plus class="h-3.5 w-3.5" />
                                    <IconUserPlus class="h-4 w-4" />
                                </button>
                                <button type="button" class="btn btn-primary rounded-md w-7 h-7 p-0" :disabled="!canEdit" @click="searchPatients">
                                <icon-processing v-if="seeker.loading" class="w-4 h-4" />
                                <icon-search v-else class="w-4 h-4" />
                            </button>
                            </div>

                            <div v-if="seeker.several" class="absolute z-20 w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-md mt-1 shadow-lg max-h-64 overflow-auto">
                                <button
                                    v-for="patient in seeker.patients"
                                    :key="patient.id"
                                    type="button"
                                    class="w-full flex items-center gap-3 px-4 py-2 hover:bg-slate-100 dark:hover:bg-slate-800 text-left"
                                    :disabled="!canEdit"
                                    @click="selectPatient(patient)"
                                >
                                    <img
                                        v-if="hasPatientImage(patient)"
                                        :src="patientImageUrl(patient)"
                                        class="w-10 h-10 rounded-full object-cover"
                                        alt=""
                                        @error="markImageFailed(patient)"
                                    />
                                    <img
                                        v-else
                                        :src="avatarUrl(patient.person.full_name, 80)"
                                        class="w-10 h-10 rounded-full object-cover"
                                        alt=""
                                    />
                                    <span>
                                        <span class="block font-semibold">{{ patient.person.full_name }}</span>
                                        <span class="block text-xs text-white-dark">{{ patient.person.number }}</span>
                                    </span>
                                </button>
                            </div>
                        </div>
                        <InputError :message="form.errors.patient_id" class="mt-1" />
                    </div>

                    <div class="md:col-span-3">
                        <div class="health-section-title health-inline-title">
                            <span class="health-title-icon"><HealthFormIcon name="doctor" /></span>
                            <h3>Doctor que atendió</h3>
                        </div>
                        <multiselect
                            v-model="form.doctor_id"
                            :options="doctors"
                            class="custom-multiselect"
                            :searchable="true"
                            :disabled="!canEdit || !props.canChooseDoctor"
                            placeholder="Buscar doctor"
                            selected-label="seleccionado"
                            select-label="Elegir"
                            deselect-label="Quitar"
                            label="name"
                            track-by="code"
                        />
                        <div v-if="!props.canChooseDoctor && props.currentDoctor" class="mt-1 text-xs text-white-dark">
                            El doctor se asigna automáticamente a tu usuario.
                        </div>
                        <InputError :message="form.errors.doctor_id_value || form.errors.doctor_id" class="mt-1" />
                        <button
                            v-if="props.canChooseDoctor && form.doctor_id?.code"
                            type="button"
                            class="btn btn-outline-warning btn-sm mt-2"
                            @click="sendDoctorAccessReset"
                        >
                            Restablecer acceso doctor
                        </button>
                    </div>

                    <div class="md:col-span-2">
                        <InputLabel value="Fecha de atención" />
                        <TextInput
                            v-model="form.attention_date"
                            type="date"
                            class="form-input"
                            :min="attentionWindowLimits.minDate"
                            :max="attentionWindowLimits.maxDate"
                            :disabled="!canEdit"
                        />
                        <InputError :message="form.errors.attention_date || form.errors.attention_at" class="mt-1" />
                    </div>

                    <div class="md:col-span-2">
                        <InputLabel value="Hora de atención" />
                        <TextInput
                            v-model="form.attention_time"
                            type="time"
                            class="form-input"
                            :min="attentionWindowLimits.minTime"
                            :max="attentionWindowLimits.maxTime"
                            :disabled="!canEdit"
                        />
                        <InputError :message="form.errors.attention_time" class="mt-1" />
                    </div>

                    <div class="md:col-span-2">
                        <InputLabel value="Tipo de atención" />
                        <select v-model="form.service_type" class="form-select" :disabled="!canEdit">
                            <optgroup label="Medicas">
                                <option v-for="type in serviceTypesByGroup('Medica')" :key="type.value" :value="type.value">
                                    {{ type.label }}
                                </option>
                            </optgroup>
                            <optgroup label="Odontologicas">
                                <option v-for="type in serviceTypesByGroup('Odontologica')" :key="type.value" :value="type.value">
                                    {{ type.label }}
                                </option>
                            </optgroup>
                        </select>
                        <div v-if="form.doctor_id?.specialty" class="text-xs text-white-dark mt-1">
                            Especialidad del doctor: {{ form.doctor_id.specialty }}
                        </div>
                    </div>
                    <div class="md:col-span-6 health-info-note">
                        <HealthFormIcon name="clipboard" class="h-4 w-4" />
                        <span>Solo se permite el encuentro actual o hasta 24 horas hacia atrás.</span>
                    </div>
                </div>

                <div v-show="currentStep === 2" class="panel health-card health-clinical-card">
                    <div class="health-clinical-grid grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div>
                    <div class="health-field-title health-pink"><HealthFormIcon name="chat" />Relato del paciente</div>
                    <textarea
                        v-model="form.patient_story"
                        class="form-textarea"
                        rows="4"
                        :disabled="!canEdit"
                        placeholder="Ej: dolor en molar inferior derecho desde hace 3 días, aumenta con bebidas frías..."
                    ></textarea>
                    <InputError :message="form.errors.patient_story" class="mt-1" />
                </div>
                <div>
                    <div class="health-field-title health-purple"><HealthFormIcon name="search" />Hallazgos por observación del doctor</div>
                    <textarea
                        v-model="form.doctor_observation"
                        class="form-textarea"
                        rows="4"
                        :disabled="!canEdit"
                        placeholder="Ej: se observa caries profunda en pieza 46, encía inflamada..."
                    ></textarea>
                    <InputError :message="form.errors.doctor_observation" class="mt-1" />
                </div>
                <div class="lg:col-span-2">
                    <div class="health-field-title health-violet"><HealthFormIcon name="stethoscope" />Hallazgos clínicos</div>
                    <textarea
                        v-model="form.clinical_findings"
                        class="form-textarea"
                        rows="4"
                        :disabled="!canEdit"
                        placeholder="Ej: tejido gingival inflamado, dolor a la percusión, movilidad dental..."
                    ></textarea>
                    <InputError :message="form.errors.clinical_findings" class="mt-1" />
                </div>
                <div class="lg:col-span-2" :class="{ 'hidden': showVitalSigns }">
                    <button type="button" class="btn btn-outline-primary btn-sm" @click="toggleVitalSigns">
                        <icon-plus class="w-4 h-4 mr-1" />
                        {{ showVitalSigns ? 'Ocultar signos vitales' : 'Agregar signos vitales' }}
                    </button>
                </div>
                <div v-if="showVitalSigns" class="lg:col-span-2 health-vitals-panel">
                    <div class="health-vitals-header">
                        <div class="health-vitals-heading">
                            <span class="health-vitals-main-icon"><HealthFormIcon name="heart-pulse" /></span>
                            <span>
                                <strong>Signos vitales</strong>
                                <small>Registre las mediciones actuales del paciente.</small>
                            </span>
                        </div>
                        <button type="button" class="health-vitals-toggle" @click="toggleVitalSigns">
                            <HealthFormIcon name="eye-off" />
                            Ocultar signos vitales
                            <HealthFormIcon name="chevron-up" />
                        </button>
                    </div>

                    <div class="health-vitals-grid">
                        <section class="health-vital-card health-vital-pink">
                            <div class="health-vital-title">
                                <span><HealthFormIcon name="heart-pulse" /></span>
                                <strong>Presión arterial</strong>
                            </div>
                            <div class="health-pressure-grid">
                                <label>
                                    <span>Sístole (mmHg)</span>
                                    <div class="health-unit-input">
                                        <TextInput v-model="form.blood_pressure_systolic" type="number" min="1" max="300" class="form-input" placeholder="Ej. 120" :disabled="!canEdit" />
                                    </div>
                                </label>
                                <b>/</b>
                                <label>
                                    <span>Diástole (mmHg)</span>
                                    <div class="health-unit-input">
                                        <TextInput v-model="form.blood_pressure_diastolic" type="number" min="1" max="200" class="form-input" placeholder="Ej. 80" :disabled="!canEdit" />
                                    </div>
                                </label>
                            </div>
                            <InputError :message="form.errors.blood_pressure_systolic || form.errors.blood_pressure_diastolic" class="mt-1" />
                        </section>

                        <section class="health-vital-card health-vital-rose">
                            <div class="health-vital-title">
                                <span><HealthFormIcon name="heart-pulse" /></span>
                                <strong>Frecuencia cardíaca</strong>
                            </div>
                            <label class="health-vital-measure">
                                <span class="sr-only">Frecuencia cardíaca</span>
                                <div class="health-unit-input">
                                    <TextInput v-model="form.heart_rate" type="number" min="1" max="300" class="form-input" placeholder="Ej. 72" :disabled="!canEdit" />
                                    <em>lpm</em>
                                </div>
                            </label>
                            <InputError :message="form.errors.heart_rate" class="mt-1" />
                        </section>

                        <section class="health-vital-card health-vital-sky">
                            <div class="health-vital-title">
                                <span><HealthFormIcon name="lungs" /></span>
                                <strong>Frecuencia respiratoria</strong>
                            </div>
                            <label class="health-vital-measure">
                                <span class="sr-only">Frecuencia respiratoria</span>
                                <div class="health-unit-input">
                                    <TextInput v-model="form.respiratory_rate" type="number" min="1" max="120" class="form-input" placeholder="Ej. 18" :disabled="!canEdit" />
                                    <em>rpm</em>
                                </div>
                            </label>
                            <InputError :message="form.errors.respiratory_rate" class="mt-1" />
                        </section>

                        <section class="health-vital-card health-vital-cyan">
                            <div class="health-vital-title">
                                <span><HealthFormIcon name="ruler" /></span>
                                <strong>Talla</strong>
                            </div>
                            <label class="health-vital-measure">
                                <span>Centímetros (cm)</span>
                                <div class="health-unit-input">
                                    <TextInput v-model="form.height" type="number" min="1" max="300" step="0.01" class="form-input" placeholder="Ej. 170" :disabled="!canEdit" />
                                    <em>cm</em>
                                </div>
                            </label>
                            <InputError :message="form.errors.height" class="mt-1" />
                        </section>

                        <section class="health-vital-card health-vital-emerald">
                            <div class="health-vital-title">
                                <span><HealthFormIcon name="weight-scale" /></span>
                                <strong>Peso</strong>
                            </div>
                            <label class="health-vital-measure">
                                <span>Kilogramos (kg)</span>
                                <div class="health-unit-input">
                                    <TextInput v-model="form.weight" type="number" min="1" max="500" step="0.01" class="form-input" placeholder="Ej. 65" :disabled="!canEdit" />
                                    <em>kg</em>
                                </div>
                            </label>
                            <InputError :message="form.errors.weight" class="mt-1" />
                        </section>

                        <section class="health-vital-card health-vital-orange">
                            <div class="health-vital-title">
                                <span><HealthFormIcon name="body-mass" /></span>
                                <strong>IMC</strong>
                            </div>
                            <label class="health-vital-measure">
                                <span class="sr-only">IMC</span>
                                <div class="health-unit-input">
                                    <TextInput v-model="form.body_mass_index" type="number" min="1" max="200" step="0.01" class="form-input" placeholder="Ej. 22.5" disabled />
                                    <em>kg/m²</em>
                                </div>
                            </label>
                            <InputError :message="form.errors.body_mass_index" class="mt-1" />
                        </section>
                    </div>
                </div>
                    </div>
                </div>

                <div v-show="currentStep === 3" class="panel health-card health-clinical-card">
                    <div class="health-clinical-grid grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="health-cie10-grid lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <div class="health-field-title health-green"><HealthFormIcon name="tag" />Código CIE10</div>
                        <multiselect
                            v-model="cie10CodePicker"
                            :options="cie10CodeOptions"
                            class="custom-multiselect"
                            :searchable="true"
                            :internal-search="false"
                            :disabled="!canEdit"
                            placeholder="Buscar código y elegir"
                            selected-label="seleccionado"
                            select-label="Elegir"
                            deselect-label="Quitar"
                            label="full_label"
                            track-by="id"
                            @search-change="queueCie10Search($event, 'code')"
                            @keydown.enter.stop.prevent="searchCie10('code')"
                        />
                    </div>
                    <div>
                        <div class="health-field-title health-green"><HealthFormIcon name="document" />Descripción CIE10</div>
                        <multiselect
                            v-model="cie10DescriptionPicker"
                            :options="cie10DescriptionOptions"
                            class="custom-multiselect"
                            :searchable="true"
                            :internal-search="false"
                            :disabled="!canEdit"
                            placeholder="Buscar descripción y elegir"
                            selected-label="seleccionado"
                            select-label="Elegir"
                            deselect-label="Quitar"
                            label="full_label"
                            track-by="id"
                            @search-change="queueCie10Search($event, 'description')"
                            @keydown.enter.stop.prevent="searchCie10('description')"
                        />
                    </div>
                    <div class="md:col-span-2 health-suggest-box">
                        <span class="health-suggest-label">Diagnósticos frecuentes · un clic para buscarlos</span>
                        <div class="health-chip-row">
                            <button
                                v-for="item in commonDiagnoses"
                                :key="item.term"
                                type="button"
                                class="health-chip"
                                :disabled="!canEdit || quickDiagnosis.loading"
                                @click="searchCommonDiagnosis(item)"
                            >
                                {{ item.label }}
                            </button>
                        </div>
                        <div v-if="quickDiagnosis.loading" class="health-suggest-note">
                            Buscando {{ quickDiagnosis.label }}...
                        </div>
                        <div v-else-if="quickDiagnosis.label" class="health-suggest-results">
                            <p v-if="!quickDiagnosis.options.length" class="health-suggest-note">
                                Sin resultados para {{ quickDiagnosis.label }}. Usa los buscadores CIE10 de arriba.
                            </p>
                            <button
                                v-for="option in quickDiagnosis.options"
                                :key="option.id"
                                type="button"
                                class="health-suggest-option"
                                :disabled="!canEdit"
                                @click="addQuickDiagnosis(option)"
                            >
                                <span class="health-cie10-code">{{ option.cie10x }}</span>
                                <span>{{ option.description_label || option.description }}</span>
                            </button>
                            <button type="button" class="health-suggest-close" @click="closeQuickDiagnosis">Cerrar</button>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <div class="health-field-title health-green"><HealthFormIcon name="clipboard" />Diagnósticos CIE10 agregados</div>
                        <ul v-if="cie10Diagnoses.length" class="health-cie10-list space-y-2">
                            <li
                                v-for="item in cie10Diagnoses"
                                :key="item.key"
                                class="health-cie10-item flex items-start justify-between gap-3 rounded-md border border-gray-200 px-3 py-2 dark:border-gray-700"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm">
                                        <span class="mr-2 rounded bg-primary/10 px-1.5 py-0.5 font-mono text-xs font-semibold text-primary">{{ item.cie10x }}</span>
                                        <span>{{ item.description_label || item.description }}</span>
                                    </div>
                                    <input
                                        v-model="item.comment"
                                        type="text"
                                        class="form-input mt-2 w-full text-xs"
                                        maxlength="500"
                                        :disabled="!canEdit"
                                        placeholder="Observación: pieza dental, cuadrante, lugar u otra nota (opcional)"
                                    />
                                </div>
                                <button
                                    type="button"
                                    class="mt-1 text-danger disabled:opacity-50"
                                    :disabled="!canEdit"
                                    title="Quitar diagnóstico"
                                    @click="removeCie10(item)"
                                >
                                    <iconTrash class="h-4 w-4" />
                                </button>
                            </li>
                        </ul>
                        <div v-else class="health-empty-note">
                            Sin diagnósticos todavía. Busca por código o por descripción arriba, o usa los diagnósticos frecuentes; puedes agregar más de uno.
                        </div>
                    </div>
                    <InputError :message="form.errors.cie10_id" class="md:col-span-2 mt-1" />
                    <InputError :message="form.errors.diagnoses" class="md:col-span-2 mt-1" />
                </div>
                <div>
                    <div class="health-field-title health-blue"><HealthFormIcon name="document" />Diagnóstico / comentario clínico</div>
                    <textarea
                        v-model="form.diagnosis"
                        class="form-textarea"
                        rows="4"
                        :disabled="!canEdit"
                        placeholder="Describe los hallazgos que sustentan el diagnóstico. Los códigos CIE10 elegidos se agregan aquí automáticamente."
                    ></textarea>
                </div>
                <div>
                    <div class="health-field-title health-blue"><HealthFormIcon name="clipboard" />Plan de tratamiento</div>
                    <textarea
                        v-model="form.treatment_plan"
                        class="form-textarea"
                        rows="4"
                        :disabled="!canEdit"
                        placeholder="Ej: profilaxis dental, restauración con resina en pieza 46 en la próxima cita, control en 7 días."
                    ></textarea>
                </div>
                <div>
                    <div class="health-field-title health-blue"><HealthFormIcon name="document" />Observaciones</div>
                    <textarea
                        v-model="form.observations"
                        class="form-textarea"
                        rows="4"
                        :disabled="!canEdit"
                        placeholder="Notas adicionales para la historia clínica (opcional)."
                    ></textarea>
                </div>
                <div class="lg:col-span-2">
                    <div class="health-field-title health-blue"><HealthFormIcon name="clipboard" />Indicaciones no farmacológicas</div>
                    <textarea
                        v-model="form.non_pharmacological_indications"
                        class="form-textarea"
                        rows="4"
                        :disabled="!canEdit"
                        placeholder="Ej: reposo por 48 horas, dieta blanda, aplicar hielo local cada 6 horas, evitar esfuerzo físico..."
                    ></textarea>
                    <p class="mt-1 text-xs text-white-dark">Instrucciones y recomendaciones sobre estilo de vida, dieta, ejercicio, cuidados, etc.</p>
                </div>
                    </div>
                </div>

        <div v-show="currentStep === 3" class="panel health-card health-repeat-card">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <div class="health-section-title">
                        <span class="health-title-icon health-title-icon-blue"><HealthFormIcon name="treatment" /></span>
                        <h3>Tratamientos</h3>
                    </div>
                    <p class="text-sm text-white-dark mt-1">Farmacológicos, dentales, preventivos u otros tratamientos indicados.</p>
                </div>
                <button v-if="canEdit" type="button" class="btn btn-outline-primary btn-sm" @click="addTreatment">
                    <icon-plus class="w-4 h-4 mr-1" />
                    Agregar tratamiento
                </button>
            </div>

            <div v-if="canEdit" class="health-template-box">
                <span class="health-suggest-label">Plantillas rápidas · un clic para completar el tratamiento</span>
                <div class="health-chip-row">
                    <button
                        v-for="template in treatmentTemplates"
                        :key="template.key"
                        type="button"
                        class="health-chip"
                        @click="applyTreatmentTemplate(template)"
                    >
                        <icon-plus class="h-3.5 w-3.5" />
                        {{ template.label }}
                    </button>
                </div>
            </div>

            <div class="space-y-4">
                <div v-for="(treatment, index) in form.treatments" :key="index" class="health-repeat-row health-repeat-item grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-12 health-repeat-head">
                        <span class="health-repeat-index">Tratamiento {{ index + 1 }}</span>
                        <button
                            v-if="canEdit"
                            type="button"
                            class="health-remove-btn"
                            title="Quitar tratamiento"
                            @click="removeTreatment(index)"
                        >
                            <icon-trash class="h-4 w-4" />
                            Quitar
                        </button>
                    </div>
                    <div class="md:col-span-6">
                        <InputLabel value="Tipo" />
                        <select v-model="treatment.treatment_type" class="form-select" :disabled="!canEdit" @change="onTreatmentTypeChange(treatment)">
                            <option v-for="type in treatmentTypes" :key="type.value" :value="type.value">
                                {{ type.label }}
                            </option>
                        </select>
                    </div>
                    <template v-if="treatment.treatment_type !== 'farmacologica'">
                        <div class="md:col-span-6">
                            <InputLabel value="Nombre" />
                            <TextInput v-model="treatment.name" :disabled="!canEdit" placeholder="Ej: Restauración con resina" />
                        </div>
                        <div class="md:col-span-6">
                            <InputLabel value="Descripción" />
                            <textarea v-model="treatment.description" class="form-textarea" rows="3" :disabled="!canEdit" placeholder="Ej: Aislamiento, remoción de caries y obturación con resina en pieza 46."></textarea>
                        </div>
                        <div class="md:col-span-6">
                            <InputLabel value="Indicaciones" />
                            <textarea v-model="treatment.indications" class="form-textarea" rows="3" :disabled="!canEdit" placeholder="Ej: Control en 7 días, evitar morder alimentos duros."></textarea>
                        </div>
                    </template>

                    <!-- Pharmacological fields for farmacologica treatment type (replaces name/desc) -->
                    <template v-if="treatment.treatment_type === 'farmacologica'">
                        <div class="md:col-span-6">
                            <InputLabel value="Principio activo" />
                            <TextInput v-model="treatment.pharmacological_data.active_ingredient" :disabled="!canEdit" placeholder="Ej: Ibuprofeno, Amoxicilina" />
                        </div>
                        <div class="md:col-span-3">
                            <InputLabel value="Dosis" />
                            <TextInput v-model="treatment.pharmacological_data.dosage" :disabled="!canEdit" placeholder="Ej: 500 mg, 400 mg" />
                        </div>
                        <div class="md:col-span-3">
                            <InputLabel value="Frecuencia" />
                            <div class="flex gap-2">
                                <select v-model="treatment.pharmacological_data.frequency" class="form-select w-full" :disabled="!canEdit">
                                    <option value="">Personalizar...</option>
                                    <option value="Cada 4 horas">Cada 4 horas</option>
                                    <option value="Cada 6 horas">Cada 6 horas</option>
                                    <option value="Cada 8 horas">Cada 8 horas</option>
                                    <option value="Cada 12 horas">Cada 12 horas</option>
                                    <option value="Cada 24 horas">Cada 24 horas</option>
                                    <option value="Cada 48 horas">Cada 48 horas</option>
                                    <option value="Semanal">Semanal</option>
                                </select>
                            </div>
                        </div>
                        <div class="md:col-span-6">
                            <InputLabel value="Marca comercial" />
                            <TextInput v-model="treatment.pharmacological_data.brand" :disabled="!canEdit" placeholder="Ej: Advil, Amoxal" />
                        </div>
                        <div class="md:col-span-6">
                            <InputLabel value="Indicaciones de administración" />
                            <textarea v-model="treatment.pharmacological_data.administration_indications" class="form-textarea" rows="3" :disabled="!canEdit" placeholder="Ej: Tomar después de cada comida, evitar con alcohol..."></textarea>
                        </div>
                    </template>

                    <EndodonticTreatmentFields
                        v-if="treatment.treatment_type === 'endodontico'"
                        v-model="treatment.endodontic_data"
                        :disabled="!canEdit"
                    />
                </div>
            </div>
        </div>

        <div v-show="currentStep === 4" class="panel health-card health-repeat-card">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <div class="health-section-title">
                        <span class="health-title-icon health-title-icon-blue"><HealthFormIcon name="flask" /></span>
                        <h3>Exámenes complementarios</h3>
                    </div>
                    <p class="text-sm text-white-dark mt-1">Radiografías, tomografías, laboratorio u otros estudios. Sube el archivo para que la IA lo lea.</p>
                </div>
                <button v-if="canEdit" type="button" class="btn btn-outline-primary btn-sm" @click="addExam">
                    <icon-plus class="w-4 h-4 mr-1" />
                    Agregar examen
                </button>
            </div>

            <div class="space-y-4">
                <div v-for="(exam, index) in form.exams" :key="index" class="health-repeat-row health-repeat-item grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-12 health-repeat-head">
                        <span class="health-repeat-index">Examen {{ index + 1 }}</span>
                        <button
                            v-if="canEdit"
                            type="button"
                            class="health-remove-btn"
                            title="Quitar examen"
                            @click="removeExam(index)"
                        >
                            <icon-trash class="h-4 w-4" />
                            Quitar
                        </button>
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Tipo" />
                        <select v-model="exam.exam_type" class="form-select" :disabled="!canEdit">
                            <option value="radiografia">Radiografia</option>
                            <option value="tomografia">Tomografia</option>
                            <option value="laboratorio">Laboratorio</option>
                            <option value="otros">Otros</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <InputLabel value="Nombre" />
                        <TextInput v-model="exam.name" :disabled="!canEdit" />
                    </div>
                    <div class="md:col-span-4">
                        <InputLabel value="Descripción / motivo" />
                        <textarea v-model="exam.description" class="form-textarea" rows="3" :disabled="!canEdit" placeholder="Ej: Radiografía periapical de la pieza 46."></textarea>
                    </div>
                    <div class="md:col-span-4">
                        <InputLabel value="Resultado" />
                        <textarea v-model="exam.result" class="form-textarea" rows="3" :disabled="!canEdit" placeholder="Ej: Caries profunda cercana a pulpa."></textarea>
                    </div>
                    <!-- Archivo del estudio e indicaciones para la lectura con IA -->
                    <div class="md:col-span-12 rounded border border-primary/20 bg-primary/5 p-3">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div class="md:col-span-5">
                                <InputLabel value="Archivo del estudio" />
                                <label
                                    class="btn btn-outline-primary btn-sm mb-0 inline-flex cursor-pointer items-center"
                                    :class="{ 'opacity-50 cursor-not-allowed': !canEdit || examUploading[index] }"
                                >
                                    <icon-plus class="h-4 w-4 ltr:mr-1 rtl:ml-1" />
                                    {{ examUploading[index] ? 'Subiendo archivo...' : 'Subir archivo' }}
                                    <input
                                        type="file"
                                        class="hidden"
                                        accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx"
                                        :disabled="!canEdit || examUploading[index]"
                                        @change="uploadExamFile(exam, index, $event)"
                                    />
                                </label>
                                <p class="mt-1 text-xs text-white-dark">
                                    Imagen, PDF o Word (.docx). Máximo 10 MB.
                                </p>
                                <div v-if="exam.file_url" class="mt-2">
                                    <a
                                        v-if="isExamImage(exam)"
                                        :href="exam.file_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-block overflow-hidden rounded border border-slate-300 dark:border-slate-600"
                                        title="Ver la imagen en grande"
                                    >
                                        <img
                                            :src="exam.file_url"
                                            :alt="exam.file_name || 'Vista previa del estudio'"
                                            class="h-24 w-36 max-w-full bg-white object-contain"
                                        />
                                    </a>
                                    <a
                                        :href="exam.file_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="mt-1 flex items-center gap-1 text-sm text-primary underline"
                                    >
                                        {{ exam.file_name || 'Ver archivo subido' }}
                                    </a>
                                </div>
                            </div>
                            <div class="md:col-span-7">
                                <InputLabel value="Indicaciones para la IA" />
                                <textarea
                                    v-model="exam.ai_instructions"
                                    class="form-textarea"
                                    rows="2"
                                    :disabled="!canEdit"
                                    placeholder="Ej: revisa la pieza 16, compara el nivel óseo, revisa los valores de hemoglobina."
                                ></textarea>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary btn-sm"
                                        :disabled="!canEdit || examAnalyzing[index] || !exam.file_path"
                                        @click="analyzeExam(exam, index)"
                                    >
                                        <icon-processing v-if="examAnalyzing[index]" class="h-4 w-4 ltr:mr-1 rtl:ml-1 animate-spin" />
                                        {{ examAnalyzing[index] ? 'Analizando...' : 'Analizar con IA' }}
                                    </button>
                                    <span class="text-xs text-white-dark">
                                        Usa el proveedor elegido en IA → Configuración (OpenAI, Gemini o DeepSeek).
                                    </span>
                                </div>
                            </div>
                            <div v-if="exam.ai_result" class="md:col-span-12">
                                <div class="rounded border border-success/30 bg-success/5 p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="font-semibold text-success">
                                            Lectura de la IA
                                        </div>
                                        <button
                                            type="button"
                                            class="btn btn-outline-primary btn-sm"
                                            :disabled="!canEdit"
                                            @click="useExamAiResult(exam)"
                                        >
                                            Copiar al resultado
                                        </button>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line text-sm">{{ exam.ai_result }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-show="currentStep === 3" class="panel health-card space-y-4">
            <div>
                <div class="health-section-title">
                    <span class="health-title-icon health-title-icon-green"><HealthFormIcon name="clipboard" /></span>
                    <h3>Odontograma</h3>
                </div>
                <p v-if="isDentalServiceType(form.service_type)" class="text-sm text-white-dark mt-1">
                    Marca en cada pieza dental los hallazgos encontrados. Si el paciente tiene atenciones previas, se carga su último odontograma para continuar la evolución.
                </p>
                <p v-else class="text-sm text-white-dark mt-1">
                    El odontograma se habilita cuando el tipo de atención es odontológica.
                </p>
            </div>
            <div v-if="odontogramLoadedFromHistory" class="alert alert-info">
                Se cargó el último odontograma registrado del paciente para continuar la evolución.
            </div>

            <Odontogram v-if="isDentalServiceType(form.service_type)" v-model="form.odontogram" :disabled="!canEdit" />
        </div>

        <!-- Paso 5: resumen y cierre de la atencion. -->
        <div v-show="currentStep === 5" class="panel health-card">
            <div class="health-section-title mb-4">
                <span class="health-title-icon"><HealthFormIcon name="lock" /></span>
                <h3>Firma y cierre</h3>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded border border-slate-200 p-3 dark:border-slate-700">
                    <div class="text-xs text-white-dark">Paciente</div>
                    <div class="font-semibold">{{ seeker.patient?.person?.full_name || 'Sin paciente seleccionado' }}</div>
                    <div class="mt-2 text-xs text-white-dark">Doctor</div>
                    <div class="font-semibold">{{ form.doctor_id?.name || props.currentDoctor?.full_name || 'Sin doctor asignado' }}</div>
                </div>
                <div class="rounded border border-slate-200 p-3 dark:border-slate-700">
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div>
                            <div class="text-xs text-white-dark">Tratamientos</div>
                            <div class="text-lg font-bold">{{ form.treatments.length }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-white-dark">Exámenes</div>
                            <div class="text-lg font-bold">{{ form.exams.length }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-white-dark">Cobros</div>
                            <div class="text-lg font-bold">{{ form.procedure_charges.length }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <button
                    v-if="isEdit && !isSigned"
                    type="button"
                    class="btn btn-danger"
                    :class="{ 'opacity-25 cursor-not-allowed': signing }"
                    :disabled="signing"
                    @click="signAttention"
                >
                    <svg v-if="signing" class="inline-block h-4 w-4 animate-spin ltr:mr-2 rtl:ml-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10" stroke-dasharray="31.4 31.4" stroke-linecap="round" />
                    </svg>
                    {{ signing ? 'Firmando...' : 'Firmar atención' }}
                </button>
                <button v-if="props.currentDoctor" type="button" class="btn btn-outline-primary btn-sm" @click="changeDoctorPin">
                    Cambiar mi PIN de firma
                </button>
                <Link :href="route('heal_attentions_list')" class="btn btn-outline-dark btn-sm">
                    Volver al listado
                </Link>
            </div>

            <p class="mt-3 text-xs text-white-dark">
                Revisa los pasos anteriores antes de guardar. La firma bloquea la atención para nuevas modificaciones.
            </p>
        </div>

        <!-- Navegación entre pasos: Atrás y Siguiente. -->
        <div class="health-step-nav">
            <button v-if="currentStep > 1" type="button" class="btn btn-outline-dark" @click="prevStep">
                <HealthFormIcon name="back" class="h-4 w-4" />
                Atrás
            </button>
            <span v-if="currentStep > 1" class="health-step-nav-spacer"></span>
            <button v-if="currentStep < steps.length" type="button" class="btn btn-primary" @click="nextStep">
                Siguiente<span class="hidden sm:inline">&nbsp;· {{ nextStepLabel }}</span>
            </button>
        </div>

        <div class="health-action-bar">
            <span class="health-info-note">
                <HealthFormIcon name="clipboard" class="h-4 w-4" />
                Paciente, doctor y fecha de atención son obligatorios.
            </span>
            <div class="health-action-buttons">
                <Link :href="route('health_dashboard')" class="health-nav-button">
                    <HealthFormIcon name="home" class="h-4 w-4" />
                    Panel de inicio
                </Link>
                <PrimaryButton :disabled="form.processing || !canEdit" :class="['health-save-button', { 'opacity-25': form.processing || !canEdit }]">
                    <HealthFormIcon name="save" class="h-4 w-4" />
                    {{ isEdit ? 'Actualizar' : 'Guardar' }}
                </PrimaryButton>
                <button v-if="isEdit && !isSigned" type="button" class="btn btn-danger health-sign-bottom" :class="{ 'opacity-25 cursor-not-allowed': signing }" :disabled="signing" @click="signAttention">
                    <svg v-if="signing" class="inline-block h-4 w-4 animate-spin ltr:mr-2 rtl:ml-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10" stroke-dasharray="31.4 31.4" stroke-linecap="round" />
                    </svg>
                    {{ signing ? 'Firmando...' : 'Firmar' }}
                </button>
                <Link :href="route('heal_attentions_list')" class="health-back-button">
                    <HealthFormIcon name="back" class="h-4 w-4" />
                    Volver
                </Link>
            </div>
        </div>

        <CreatePatientModal
            :show="showCreatePatientModal"
            :form="createPatientForm"
            :errors="createPatientErrors"
            :document-types="identityDocumentTypeOptions"
            :ubigeo-options="ubigeoOptions"
            :creating="creatingPatient"
            @close="closeCreatePatientModal"
            @submit="createPatientFromAttention"
        />

        <ProcedureChargeModal
            :show="showProcedureChargeModal"
            :charges="form.procedure_charges"
            :procedures="billingProcedures"
            :can-edit="canEdit"
            :processing="form.processing"
            :submit-text="procedureChargeModalSubmitText"
            @close="closeProcedureChargeModal"
            @add-manual="addManualProcedureCharge"
            @remove="removeProcedureCharge"
            @submit="submitProcedureChargeModal"
        />
            </div>
        </div>

        <Modal :show="allergyDialog.show" max-width="lg" :closeable="!allergyDialog.processing" @close="closeAllergyDialog">
            <form class="p-5" @submit.prevent="submitAllergyDialog">
                <h3 class="text-lg font-semibold">Agregar alergia</h3>

                <div class="mt-4 rounded-md border border-danger/20 bg-danger/10 px-4 py-3 text-danger">
                    <div class="text-sm font-semibold">{{ seeker.patient?.person?.full_name || 'Paciente seleccionado' }}</div>
                    <div class="mt-1 text-xs opacity-80">Registra una alergia relevante para mostrarla en el resumen clínico.</div>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200" for="allergy_id">Tipo de alergia</label>
                        <select id="allergy_id" v-model="allergyDialog.allergy_id" class="form-select w-full">
                            <option v-for="allergy in allergyTypes" :key="allergy.id" :value="allergy.id">{{ allergy.title }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200" for="allergy_description">Descripción</label>
                        <textarea
                            id="allergy_description"
                            v-model="allergyDialog.description"
                            class="form-textarea min-h-[120px] w-full resize-none"
                            maxlength="500"
                            placeholder="Ejemplo: reacción a penicilina, urticaria, dificultad respiratoria..."
                        ></textarea>
                        <div class="mt-1 text-xs text-white-dark">Máximo 500 caracteres.</div>
                    </div>
                </div>

                <p v-if="allergyDialog.error" class="mt-4 rounded border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">{{ allergyDialog.error }}</p>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn btn-outline-dark" :disabled="allergyDialog.processing" @click="closeAllergyDialog">Cancelar</button>
                    <button type="submit" class="btn btn-primary" :disabled="allergyDialog.processing">
                        {{ allergyDialog.processing ? 'Registrando...' : 'Registrar' }}
                    </button>
                </div>
            </form>
        </Modal>

        <Modal :show="pinDialog.show" max-width="lg" :closeable="!pinDialog.processing" @close="closePinDialog">
            <form class="p-5" @submit.prevent="submitPinDialog">
                <h3 class="text-lg font-semibold">Cambiar PIN de firma</h3>

                <div class="mt-4 rounded-md border border-primary/20 bg-primary/5 px-4 py-3">
                    <div class="text-sm font-semibold text-primary">{{ currentDoctor?.name || 'Doctor' }}</div>
                    <div class="mt-1 text-xs text-white-dark">
                        <template v-if="currentDoctorHasCustomPin">Para cambiar tu PIN, primero debes verificar tu identidad.</template>
                        <template v-else>Estás usando el PIN por defecto <strong>1234</strong>. Por seguridad, debes cambiarlo.</template>
                    </div>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold" for="cp_email">Correo electrónico</label>
                        <input id="cp_email" v-model="pinDialog.email" type="email" class="form-input w-full" placeholder="tu@correo.com" autocomplete="email" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold" for="cp_password">Contraseña</label>
                        <input id="cp_password" v-model="pinDialog.password" type="password" class="form-input w-full" placeholder="••••••••" autocomplete="current-password" />
                    </div>

                    <hr class="border-slate-200 dark:border-slate-700" />

                    <div v-if="currentDoctorHasCustomPin">
                        <label class="mb-1.5 block text-sm font-semibold" for="cp_current_pin">PIN actual</label>
                        <input id="cp_current_pin" v-model="pinDialog.current_pin" type="password" maxlength="4" inputmode="numeric" class="form-input w-full" placeholder="PIN actual" autocomplete="off" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold" for="cp_new_pin">Nuevo PIN (4 dígitos)</label>
                        <input id="cp_new_pin" v-model="pinDialog.new_pin" type="password" maxlength="4" inputmode="numeric" class="form-input w-full" placeholder="Nuevo PIN" autocomplete="off" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold" for="cp_new_pin_confirmation">Confirmar nuevo PIN</label>
                        <input id="cp_new_pin_confirmation" v-model="pinDialog.new_pin_confirmation" type="password" maxlength="4" inputmode="numeric" class="form-input w-full" placeholder="Repite el PIN" autocomplete="off" />
                    </div>
                </div>

                <p v-if="pinDialog.error" class="mt-4 rounded border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">{{ pinDialog.error }}</p>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="btn btn-dark" :disabled="pinDialog.processing" @click="closePinDialog">Cancelar</button>
                    <button type="submit" class="btn btn-primary" :disabled="pinDialog.processing">
                        {{ pinDialog.processing ? 'Actualizando PIN...' : 'Actualizar PIN' }}
                    </button>
                </div>
            </form>
        </Modal>

        <Modal :show="signDialog.show" max-width="md" :closeable="!signDialog.processing" @close="closeSignDialog">
            <form class="p-5" @submit.prevent="submitSignDialog">
                <h3 class="text-lg font-semibold">Firmar atención</h3>

                <div class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-sm font-semibold" for="sign_signed_at">Hora de firma</label>
                        <input id="sign_signed_at" v-model="signDialog.signed_at" type="datetime-local" class="form-input w-full" />
                        <p class="mt-1 text-xs text-white-dark">Debe ser posterior al inicio de la atención.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold" for="sign_pin">PIN del doctor</label>
                        <input id="sign_pin" v-model="signDialog.pin" type="password" maxlength="4" inputmode="numeric" class="form-input w-full" placeholder="4 números" autocomplete="off" />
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
    </form>
</template>

<style scoped>
.health-attention-shell {
    --health-blue: #4f63f6;
    --health-blue-dark: #24328e;
    --health-soft-blue: #eef2ff;
    --health-line: #dbe5ff;
    --health-text: #101a44;
    --health-muted: #66749b;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    padding-bottom: 5.75rem;
}

.health-attention-shell :deep(.panel),
.health-card,
.health-side-card,
.health-side-hero {
    border: 1px solid rgba(186, 202, 245, 0.72);
    border-radius: 10px;
    background:
        radial-gradient(circle at 100% 0%, rgba(124, 139, 255, 0.09), transparent 28%),
        linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(250, 252, 255, 0.94));
    box-shadow: 0 12px 32px rgba(31, 45, 108, 0.08);
}

.health-alert {
    border-radius: 10px;
}

.health-side-hero {
    min-height: 190px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background:
        radial-gradient(circle at 77% 35%, rgba(81, 99, 246, 0.18), transparent 20%),
        linear-gradient(135deg, #f2f5ff 0%, #e9e7ff 100%);
}

.health-hero-illustration {
    display: flex;
    height: 86px;
    width: 86px;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    color: var(--health-blue);
    background: rgba(255, 255, 255, 0.72);
    box-shadow: inset 0 0 0 1px rgba(79, 99, 246, 0.18), 0 12px 28px rgba(79, 99, 246, 0.14);
}

.health-patient-avatar {
    box-shadow: 0 10px 24px rgba(79, 99, 246, 0.18);
}

.health-soft-danger {
    border-color: rgba(255, 56, 96, 0.35);
    background: rgba(255, 56, 96, 0.08);
}

.health-section-title,
.health-field-title,
.health-info-note,
.health-action-buttons,
.health-nav-button,
.health-back-button {
    display: flex;
    align-items: center;
}

.health-section-title {
    gap: 0.65rem;
    color: var(--health-text);
}

.health-section-title h3 {
    margin: 0;
    font-size: 0.88rem;
    font-weight: 800;
    line-height: 1.2;
}

.health-inline-title {
    margin-bottom: 0.75rem;
}

.health-title-icon {
    display: inline-flex;
    height: 30px;
    width: 30px;
    flex: 0 0 30px;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    color: var(--health-blue);
    background: #eef1ff;
    box-shadow: inset 0 0 0 1px rgba(79, 99, 246, 0.18);
}

.health-title-icon svg {
    height: 18px;
    width: 18px;
}

.health-title-icon-blue {
    color: #2c6ae8;
    background: #eaf3ff;
}

.health-field-title {
    gap: 0.45rem;
    margin-bottom: 0.45rem;
    font-size: 0.78rem;
    font-weight: 800;
    color: var(--health-text);
}

.health-field-title svg {
    height: 18px;
    width: 18px;
}

.health-pink { color: #c026d3; }
.health-purple { color: #9333ea; }
.health-violet { color: #7c3aed; }
.health-green { color: #10b981; }
.health-blue { color: #2c6ae8; }

.health-info-note {
    gap: 0.45rem;
    width: fit-content;
    color: var(--health-blue);
    font-size: 0.78rem;
    font-weight: 600;
}

.health-attention-shell :deep(label),
.health-attention-shell :deep(.form-label) {
    color: #17214d;
    font-size: 0.78rem;
    font-weight: 800;
}

.health-attention-shell :deep(.form-input),
.health-attention-shell :deep(.form-select),
.health-attention-shell :deep(.form-textarea),
.health-attention-shell :deep(.multiselect__tags) {
    min-height: 42px;
    border-color: var(--health-line);
    border-radius: 8px;
    background-color: rgba(255, 255, 255, 0.92);
    color: var(--health-text);
    box-shadow: 0 6px 18px rgba(44, 78, 156, 0.05);
}

.health-attention-shell :deep(.form-input:focus),
.health-attention-shell :deep(.form-select:focus),
.health-attention-shell :deep(.form-textarea:focus),
.health-attention-shell :deep(.multiselect--active .multiselect__tags) {
    border-color: rgba(79, 99, 246, 0.72);
    box-shadow: 0 0 0 3px rgba(79, 99, 246, 0.12);
}

.health-attention-shell :deep(.form-textarea) {
    min-height: 58px;
}

.health-clinical-card :deep(.form-textarea) {
    min-height: 72px;
}

.health-repeat-card :deep(.border.rounded) {
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.72);
}

.health-vitals-panel {
    padding: 1.35rem;
    border: 1px solid rgba(186, 202, 245, 0.68);
    border-radius: 10px;
    background:
        radial-gradient(circle at 8% 0%, rgba(124, 139, 255, 0.08), transparent 30%),
        linear-gradient(180deg, rgba(255, 255, 255, 0.99), rgba(252, 253, 255, 0.96));
    box-shadow: 0 12px 32px rgba(31, 45, 108, 0.08);
}

.health-vitals-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding-bottom: 1.15rem;
    border-bottom: 2px solid rgba(116, 96, 255, 0.72);
}

.health-vitals-heading {
    display: flex;
    align-items: center;
    gap: 1rem;
    color: var(--health-text);
}

.health-vitals-heading strong {
    display: block;
    font-size: 1.12rem;
    font-weight: 900;
    line-height: 1.2;
}

.health-vitals-heading small {
    display: block;
    margin-top: 0.35rem;
    color: #516083;
    font-size: 0.9rem;
}

.health-vitals-main-icon,
.health-vital-title span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
}

.health-vitals-main-icon {
    height: 48px;
    width: 48px;
    flex: 0 0 48px;
    color: #5b48ff;
    background: #f0edff;
}

.health-vitals-main-icon svg {
    height: 29px;
    width: 29px;
}

.health-vitals-toggle {
    display: inline-flex;
    min-height: 48px;
    min-width: 230px;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    border: 1px solid rgba(105, 91, 255, 0.66);
    border-radius: 9px;
    color: #5148f2;
    background: rgba(255, 255, 255, 0.9);
    font-size: 0.9rem;
    font-weight: 800;
    box-shadow: 0 8px 20px rgba(81, 72, 242, 0.07);
}

.health-vitals-toggle svg {
    height: 20px;
    width: 20px;
}

.health-vitals-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 1rem;
    padding-top: 1.35rem;
}

.health-vital-card {
    min-height: 160px;
    padding: 1.2rem 1.35rem;
    border: 1px solid rgba(225, 231, 246, 0.78);
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.86);
    box-shadow: 0 16px 32px rgba(31, 45, 108, 0.08);
}

.health-vital-title {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.15rem;
    color: var(--health-text);
}

.health-vital-title span {
    height: 46px;
    width: 46px;
    flex: 0 0 46px;
    background: var(--vital-bg);
    color: var(--vital-color);
}

.health-vital-title svg {
    height: 25px;
    width: 25px;
}

.health-vital-title strong {
    font-size: 1rem;
    font-weight: 900;
}

.health-vital-measure,
.health-pressure-grid label {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 0.45rem;
    color: #364668;
    font-size: 0.86rem;
    font-weight: 700;
}

.health-pressure-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: end;
    gap: 0.8rem;
}

.health-pressure-grid > b {
    padding-bottom: 0.8rem;
    color: #59637d;
    font-size: 1.15rem;
}

.health-unit-input {
    position: relative;
    display: flex;
    min-width: 0;
    align-items: center;
}

.health-unit-input :deep(.form-input) {
    width: 100%;
    height: 50px;
    min-height: 50px;
    border-color: color-mix(in srgb, var(--vital-color) 42%, #dbe5ff);
    border-radius: 8px;
    padding-left: 1rem;
    padding-right: 4.7rem;
    color: var(--health-text);
    font-size: 1rem;
    font-weight: 700;
    box-shadow: none;
}

.health-unit-input :deep(.form-input::placeholder) {
    color: #8a98b6;
}

.health-unit-input em {
    position: absolute;
    inset-block: 1px;
    right: 1px;
    display: inline-flex;
    min-width: 58px;
    align-items: center;
    justify-content: center;
    border-radius: 0 7px 7px 0;
    color: var(--vital-color);
    background: color-mix(in srgb, var(--vital-color) 8%, #ffffff);
    font-style: normal;
    font-size: 0.82rem;
    font-weight: 900;
}

.health-vital-pink {
    --vital-color: #d12ac4;
    --vital-bg: #fdeafd;
}

.health-vital-rose {
    --vital-color: #f43f77;
    --vital-bg: #ffeaf1;
}

.health-vital-sky {
    --vital-color: #1f7df2;
    --vital-bg: #eaf4ff;
}

.health-vital-cyan {
    --vital-color: #10bcd5;
    --vital-bg: #e9fbfd;
}

.health-vital-emerald {
    --vital-color: #0fae71;
    --vital-bg: #e9fbf1;
}

.health-vital-orange {
    --vital-color: #f28a19;
    --vital-bg: #fff3e7;
}

.health-action-bar {
    position: sticky;
    bottom: 0;
    z-index: 25;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin: 0 -1.25rem -1.25rem;
    padding: 1rem 1.25rem;
    border-top: 1px solid rgba(186, 202, 245, 0.65);
    background: rgba(248, 250, 255, 0.93);
    backdrop-filter: blur(10px);
}

.health-action-buttons {
    flex-wrap: wrap;
    gap: 0.75rem;
    justify-content: flex-end;
}

.health-nav-button,
.health-back-button,
.health-save-button,
.health-sign-bottom {
    min-height: 46px;
    min-width: 140px;
    justify-content: center;
    gap: 0.5rem;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0;
}

.health-nav-button {
    border: 1px solid rgba(79, 99, 246, 0.35);
    color: var(--health-blue);
    background: #ffffff;
    box-shadow: 0 8px 18px rgba(79, 99, 246, 0.08);
}

.health-back-button {
    border: 1px solid rgba(239, 68, 68, 0.42);
    color: #ef4444;
    background: #ffffff;
    box-shadow: 0 8px 18px rgba(239, 68, 68, 0.08);
}

.health-save-button {
    border: 0;
    color: #ffffff;
    background: linear-gradient(135deg, #5968ff, #2935d8);
    box-shadow: 0 12px 24px rgba(79, 99, 246, 0.24);
}

.health-sign-bottom {
    min-width: 118px;
}

.dark .health-attention-shell {
    --health-blue: #8ea0ff;
    --health-blue-dark: #c7d2fe;
    --health-soft-blue: rgba(99, 102, 241, 0.14);
    --health-line: rgba(100, 116, 139, 0.72);
    --health-text: #eef4ff;
    --health-muted: #94a3b8;
}

.dark .health-attention-shell :deep(.panel),
.dark .health-card,
.dark .health-side-card,
.dark .health-side-hero {
    border-color: rgba(71, 85, 105, 0.78);
    background:
        radial-gradient(circle at 100% 0%, rgba(99, 102, 241, 0.16), transparent 30%),
        linear-gradient(180deg, rgba(15, 23, 42, 0.98), rgba(17, 24, 39, 0.96));
    box-shadow: 0 14px 34px rgba(0, 0, 0, 0.34);
}

.dark .health-side-hero {
    background:
        radial-gradient(circle at 77% 35%, rgba(129, 140, 248, 0.22), transparent 24%),
        linear-gradient(135deg, #111827 0%, #1e1b4b 100%);
}

.dark .health-hero-illustration {
    color: #a5b4fc;
    background: rgba(30, 41, 59, 0.78);
    box-shadow: inset 0 0 0 1px rgba(129, 140, 248, 0.26), 0 12px 28px rgba(0, 0, 0, 0.28);
}

.dark .health-section-title,
.dark .health-field-title,
.dark .health-vitals-heading,
.dark .health-vital-title {
    color: var(--health-text);
}

.dark .health-title-icon {
    color: #a5b4fc;
    background: rgba(79, 70, 229, 0.18);
    box-shadow: inset 0 0 0 1px rgba(129, 140, 248, 0.24);
}

.dark .health-title-icon-blue {
    color: #93c5fd;
    background: rgba(37, 99, 235, 0.2);
}

.dark .health-info-note {
    color: #9aaeff;
}

.dark .health-attention-shell :deep(label),
.dark .health-attention-shell :deep(.form-label) {
    color: #dbeafe;
}

.dark .health-attention-shell :deep(.form-input),
.dark .health-attention-shell :deep(.form-select),
.dark .health-attention-shell :deep(.form-textarea),
.dark .health-attention-shell :deep(.multiselect__tags) {
    border-color: rgba(71, 85, 105, 0.9);
    background-color: rgba(15, 23, 42, 0.92);
    color: #e5edf9;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.18);
}

.dark .health-attention-shell :deep(.form-input::placeholder),
.dark .health-attention-shell :deep(.form-textarea::placeholder),
.dark .health-unit-input :deep(.form-input::placeholder) {
    color: #64748b;
}

.dark .health-attention-shell :deep(.multiselect__input),
.dark .health-attention-shell :deep(.multiselect__single) {
    background: transparent;
    color: #e5edf9;
}

.dark .health-attention-shell :deep(.multiselect__content-wrapper) {
    border-color: rgba(71, 85, 105, 0.9);
    background: #0f172a;
}

.dark .health-attention-shell :deep(.multiselect__option--highlight) {
    background: rgba(79, 70, 229, 0.75);
}

.dark .health-repeat-card :deep(.border.rounded) {
    border-color: rgba(71, 85, 105, 0.82);
    background: rgba(15, 23, 42, 0.72);
}

.dark .health-vitals-panel {
    border-color: rgba(71, 85, 105, 0.82);
    background:
        radial-gradient(circle at 8% 0%, rgba(129, 140, 248, 0.14), transparent 32%),
        linear-gradient(180deg, rgba(15, 23, 42, 0.98), rgba(17, 24, 39, 0.96));
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.34);
}

.dark .health-vitals-header {
    border-bottom-color: rgba(129, 140, 248, 0.72);
}

.dark .health-vitals-heading small,
.dark .health-vital-measure,
.dark .health-pressure-grid label,
.dark .health-pressure-grid > b {
    color: #b6c2d6;
}

.dark .health-vitals-main-icon {
    color: #a5b4fc;
    background: rgba(79, 70, 229, 0.2);
}

.dark .health-vitals-toggle {
    border-color: rgba(129, 140, 248, 0.62);
    color: #a5b4fc;
    background: rgba(15, 23, 42, 0.86);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.24);
}

.dark .health-vital-card {
    border-color: rgba(71, 85, 105, 0.78);
    background: rgba(15, 23, 42, 0.78);
    box-shadow: 0 16px 32px rgba(0, 0, 0, 0.26);
}

.dark .health-vital-title span {
    background: color-mix(in srgb, var(--vital-color) 18%, #0f172a);
}

.dark .health-unit-input :deep(.form-input) {
    border-color: color-mix(in srgb, var(--vital-color) 44%, #334155);
    background-color: rgba(2, 6, 23, 0.82);
    color: #eef4ff;
}

.dark .health-unit-input em {
    background: color-mix(in srgb, var(--vital-color) 18%, #0f172a);
}

.dark .health-action-bar {
    border-top-color: rgba(71, 85, 105, 0.82);
    background: rgba(15, 23, 42, 0.94);
}

.dark .health-nav-button,
.dark .health-back-button {
    background: rgba(15, 23, 42, 0.86);
}

.dark .health-nav-button {
    border-color: rgba(129, 140, 248, 0.42);
    color: #a5b4fc;
}

.dark .health-back-button {
    border-color: rgba(248, 113, 113, 0.46);
    color: #fca5a5;
}

@media (max-width: 767px) {
    .health-vitals-panel {
        padding: 1rem;
    }

    .health-vitals-header,
    .health-vitals-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .health-vitals-toggle,
    .health-vitals-grid {
        width: 100%;
    }

    .health-vitals-grid {
        grid-template-columns: 1fr;
    }

    .health-pressure-grid {
        grid-template-columns: 1fr;
    }

    .health-pressure-grid > b {
        display: none;
    }

    .health-action-bar {
        position: static;
        margin: 0;
        padding: 1rem 0 0;
        background: transparent;
        backdrop-filter: none;
    }

    .health-action-buttons,
    .health-action-buttons > * {
        width: 100%;
    }
}

@media (min-width: 768px) and (max-width: 1199px) {
    .health-vitals-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

/* Modo tablet / celular: barra de activación y campos grandes para pantallas táctiles */
.health-touch-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.9rem 1.1rem;
    border: 1px solid rgba(186, 202, 245, 0.72);
    border-radius: 10px;
    background: linear-gradient(135deg, #f4f7ff, #ecebff);
    box-shadow: 0 12px 32px rgba(31, 45, 108, 0.08);
}

.health-touch-copy {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.85rem;
}

.health-touch-icon {
    display: inline-flex;
    height: 46px;
    width: 46px;
    flex: 0 0 46px;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    color: var(--health-blue, #4f63f6);
    background: #ffffff;
    box-shadow: inset 0 0 0 1px rgba(79, 99, 246, 0.18);
}

.health-touch-icon svg {
    height: 26px;
    width: 26px;
}

.health-touch-text strong {
    display: block;
    color: #101a44;
    font-size: 0.95rem;
    font-weight: 800;
    line-height: 1.25;
}

.health-touch-text small {
    display: block;
    margin-top: 0.2rem;
    color: #516083;
    font-size: 0.8rem;
}

.health-touch-toggle {
    display: inline-flex;
    min-height: 62px;
    min-width: 280px;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    padding: 0 1.4rem;
    border: 2px solid #4f63f6;
    border-radius: 12px;
    color: #2935d8;
    background: #ffffff;
    font-size: 1rem;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 12px 26px rgba(79, 99, 246, 0.18);
    transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
}

.health-touch-toggle:hover {
    background: #eef2ff;
}

.health-touch-toggle:active {
    transform: scale(0.98);
}

.health-touch-toggle:focus-visible {
    outline: none;
    box-shadow: 0 0 0 4px rgba(79, 99, 246, 0.3);
}

.health-touch-toggle.is-active {
    border-color: transparent;
    color: #ffffff;
    background: linear-gradient(135deg, #5968ff, #2935d8);
}

.health-touch-toggle.is-active:hover {
    filter: brightness(1.06);
}

.health-touch-toggle svg {
    height: 24px;
    width: 24px;
}

.health-attention-touch .health-touch-bar {
    border-color: rgba(79, 99, 246, 0.55);
}

/* Campos y botones más grandes con el modo táctil activo */
.health-attention-touch :deep(.form-input),
.health-attention-touch :deep(.form-select),
.health-attention-touch :deep(.multiselect__tags) {
    min-height: 60px;
    padding-top: 0.75rem;
    padding-bottom: 0.75rem;
    font-size: 1.05rem;
}

.health-attention-touch :deep(.form-textarea) {
    min-height: 130px;
    padding: 0.85rem 1rem;
    font-size: 1.05rem;
    line-height: 1.55;
}

.health-attention-touch :deep(label),
.health-attention-touch :deep(.form-label) {
    font-size: 0.95rem;
}

.health-attention-touch :deep(.btn) {
    min-height: 54px;
    padding-left: 1.25rem;
    padding-right: 1.25rem;
    font-size: 0.95rem;
}

.health-attention-touch :deep(.multiselect__option) {
    display: flex;
    min-height: 52px;
    align-items: center;
    font-size: 1rem;
}

.health-attention-touch :deep(.multiselect__input),
.health-attention-touch :deep(.multiselect__single) {
    font-size: 1rem;
}

.health-attention-touch .health-unit-input :deep(.form-input) {
    height: 60px;
    min-height: 60px;
    font-size: 1.15rem;
}

/* Una sola columna para que cada campo ocupe todo el ancho */
.health-attention-touch .health-attention-layout,
.health-attention-touch .health-main-grid,
.health-attention-touch .health-clinical-grid,
.health-attention-touch .health-cie10-grid,
.health-attention-touch .health-vitals-grid,
.health-attention-touch .health-repeat-row {
    grid-template-columns: minmax(0, 1fr) !important;
}

.health-attention-touch .health-main-grid > *,
.health-attention-touch .health-clinical-grid > *,
.health-attention-touch .health-cie10-grid > *,
.health-attention-touch .health-repeat-row > * {
    grid-column: 1 / -1 !important;
}

.health-attention-touch .health-pressure-grid {
    grid-template-columns: minmax(0, 1fr);
}

.health-attention-touch .health-pressure-grid > b {
    display: none;
}

.health-attention-touch .health-action-bar {
    position: sticky;
    bottom: 0;
    z-index: 30;
    margin: 0 -1.25rem;
    padding: 1rem 1.25rem;
    background: rgba(248, 250, 255, 0.96);
    backdrop-filter: blur(10px);
}

.health-attention-touch .health-action-buttons {
    width: 100%;
    gap: 0.65rem;
}

.health-attention-touch .health-action-buttons > * {
    flex: 1 1 100%;
    width: 100%;
    min-height: 60px;
    font-size: 0.95rem;
}

/* Dictado por voz */
.health-voice-panel {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    border: 1px solid rgba(67, 97, 238, 0.28);
    background: linear-gradient(135deg, rgba(238, 242, 255, 0.95), rgba(255, 255, 255, 0.95));
}

.health-voice-panel.is-recording {
    border-color: rgba(231, 81, 90, 0.55);
    background: linear-gradient(135deg, rgba(255, 241, 242, 0.95), rgba(255, 255, 255, 0.95));
}

/* Botón de dictado: redondo, traslúcido y fijo en el centro del costado derecho. */
.health-voice-fab {
    position: fixed;
    top: 50%;
    right: 1.25rem;
    z-index: 99999;
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.1rem;
    width: 64px;
    height: 64px;
    padding: 0;
    border: 1px solid rgba(255, 255, 255, 0.5);
    border-radius: 50%;
    color: #ffffff;
    background: rgba(67, 97, 238, 0.55);
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.28);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    transform: translateY(-50%);
    opacity: 0.65;
    cursor: pointer;
    transition: opacity 0.2s ease, background 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}

.health-voice-fab:hover,
.health-voice-fab:focus-visible,
.health-voice-fab.is-recording,
.health-voice-fab.is-processing {
    opacity: 1;
    background: #4361ee;
    box-shadow: 0 14px 32px rgba(67, 97, 238, 0.45);
    transform: translateY(-50%) scale(1.05);
}

.health-voice-fab:disabled {
    cursor: wait;
}

.health-voice-fab.is-recording {
    background: #e7515a;
    box-shadow: 0 14px 32px rgba(231, 81, 90, 0.45);
    animation: health-voice-pulse 1.4s ease-in-out infinite;
}

.health-voice-fab-icon {
    width: 26px;
    height: 26px;
}

.health-voice-fab-time {
    font-size: 0.65rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    line-height: 1;
}

@media (max-width: 767px) {
    .health-voice-fab {
        /* La página desborda unos píxeles a 360: más margen para que no se corte. */
        right: 3rem;
        width: 56px;
        height: 56px;
    }

    .health-voice-fab-icon {
        width: 22px;
        height: 22px;
    }
}

.health-voice-head {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}

.health-voice-icon {
    display: inline-flex;
    width: 46px;
    height: 46px;
    flex: 0 0 46px;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    color: #4361ee;
    background: #ffffff;
    box-shadow: inset 0 0 0 1px rgba(67, 97, 238, 0.25);
}

.health-voice-icon svg {
    width: 24px;
    height: 24px;
}

.health-voice-panel.is-recording .health-voice-icon {
    color: #e7515a;
    box-shadow: inset 0 0 0 1px rgba(231, 81, 90, 0.4);
    animation: health-voice-pulse 1.4s ease-in-out infinite;
}

.health-voice-copy {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    min-width: 0;
}

.health-voice-copy strong {
    font-size: 0.98rem;
    color: #101a44;
}

.health-voice-copy small {
    font-size: 0.8rem;
    line-height: 1.45;
    color: #64748b;
}

.health-voice-time {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    margin-left: auto;
    padding: 0.3rem 0.7rem;
    border-radius: 999px;
    font-size: 0.85rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    color: #e7515a;
    background: rgba(231, 81, 90, 0.12);
}

.health-voice-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #e7515a;
    animation: health-voice-pulse 1s ease-in-out infinite;
}

.health-voice-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.65rem;
}

.health-voice-btn {
    display: inline-flex;
    min-height: 56px;
    align-items: center;
    gap: 0.55rem;
    padding: 0 1.35rem;
    font-size: 0.98rem;
    font-weight: 700;
}

.health-voice-warning {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.6rem;
    padding: 0.65rem 0.8rem;
    border-radius: 10px;
    border: 1px solid rgba(217, 119, 6, 0.35);
    background: rgba(254, 243, 199, 0.55);
}

.health-voice-note.is-warning {
    flex: 1 1 240px;
    color: #b45309;
}

.health-voice-note {
    margin: 0;
    font-size: 0.82rem;
    color: #64748b;
}

.health-voice-transcript {
    max-height: 220px;
    overflow: auto;
    padding: 0.85rem 1rem;
    border-radius: 12px;
    border: 1px dashed rgba(67, 97, 238, 0.35);
    background: rgba(255, 255, 255, 0.85);
    font-size: 0.88rem;
    line-height: 1.55;
    color: #334155;
    white-space: pre-wrap;
}

@keyframes health-voice-pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.35; }
}

.dark .health-voice-panel {
    border-color: rgba(129, 140, 248, 0.4);
    background: linear-gradient(135deg, rgba(30, 41, 59, 0.92), rgba(30, 27, 75, 0.92));
}

.dark .health-voice-panel.is-recording {
    border-color: rgba(248, 113, 113, 0.5);
    background: linear-gradient(135deg, rgba(59, 30, 38, 0.92), rgba(30, 27, 75, 0.92));
}

.dark .health-voice-warning {
    border-color: rgba(251, 191, 36, 0.4);
    background: rgba(253, 230, 138, 0.12);
}

.dark .health-voice-note.is-warning {
    color: #fbbf24;
}

.dark .health-voice-icon {
    color: #a5b4fc;
    background: rgba(15, 23, 42, 0.85);
    box-shadow: inset 0 0 0 1px rgba(129, 140, 248, 0.3);
}

.dark .health-voice-copy strong {
    color: #eef4ff;
}

.dark .health-voice-copy small,
.dark .health-voice-note {
    color: #b6c2d6;
}

.dark .health-voice-transcript {
    border-color: rgba(129, 140, 248, 0.4);
    background: rgba(15, 23, 42, 0.7);
    color: #dbe4f3;
}

/* En modo táctil los botones del dictado ocupan todo el ancho */
.health-attention-touch .health-voice-actions > * {
    flex: 1 1 100%;
    width: 100%;
}

@media (max-width: 767px) {
    .health-voice-head {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .health-voice-time {
        margin-left: 0;
    }

    .health-voice-actions > * {
        width: 100%;
    }
}

.dark .health-touch-bar {
    border-color: rgba(71, 85, 105, 0.78);
    background: linear-gradient(135deg, rgba(30, 41, 59, 0.92), rgba(30, 27, 75, 0.92));
    box-shadow: 0 14px 34px rgba(0, 0, 0, 0.34);
}

.dark .health-touch-icon {
    color: #a5b4fc;
    background: rgba(30, 41, 59, 0.86);
    box-shadow: inset 0 0 0 1px rgba(129, 140, 248, 0.28);
}

.dark .health-touch-text strong {
    color: #eef4ff;
}

.dark .health-touch-text small {
    color: #b6c2d6;
}

.dark .health-touch-toggle {
    border-color: rgba(129, 140, 248, 0.7);
    color: #a5b4fc;
    background: rgba(15, 23, 42, 0.86);
}

.dark .health-touch-toggle:hover {
    background: rgba(30, 41, 59, 0.96);
}

.dark .health-touch-toggle.is-active {
    border-color: transparent;
    color: #ffffff;
    background: linear-gradient(135deg, #5968ff, #2935d8);
}

.dark .health-attention-touch .health-action-bar {
    background: rgba(15, 23, 42, 0.96);
}

@media (max-width: 767px) {
    .health-touch-bar {
        align-items: flex-start;
        flex-direction: column;
        padding: 0.85rem;
    }

    .health-touch-toggle {
        width: 100%;
        min-width: 0;
        min-height: 64px;
    }
}

/* Barra de pasos del formulario de atencion. */
.health-step-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 1rem;
    padding: 0.5rem;
    border-radius: 0.75rem;
    background: #f1f5f9;
}
.dark .health-step-bar {
    background: #0e1726;
}
.health-step-tab {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex: 1 1 160px;
    padding: 0.5rem 0.75rem;
    border-radius: 0.5rem;
    font-size: 0.85rem;
    font-weight: 600;
    color: #64748b;
    background: transparent;
    text-align: left;
    transition: background-color 0.2s ease, color 0.2s ease;
}
.dark .health-step-tab {
    color: #8fa0b8;
}
.health-step-tab:hover {
    background: rgba(255, 255, 255, 0.7);
    color: #1e293b;
}
.dark .health-step-tab:hover {
    background: rgba(255, 255, 255, 0.06);
    color: #e2e8f0;
}
.health-step-tab.is-active {
    background: #ffffff;
    color: #4361ee;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12);
}
.dark .health-step-tab.is-active {
    background: #1b2e4b;
    color: #ffffff;
}
.health-step-number {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.5rem;
    height: 1.5rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    background: rgba(67, 97, 238, 0.12);
    color: #4361ee;
    flex-shrink: 0;
}
.health-step-tab.is-active .health-step-number {
    background: #4361ee;
    color: #ffffff;
}
.health-step-label {
    line-height: 1.2;
}
@media (max-width: 640px) {
    .health-step-tab {
        flex: 1 1 100%;
    }
}
/* --- Rediseño de la atención: barra de herramientas, dictado inline, sugerencias y navegación --- */
.health-attention-shell {
    padding-bottom: 0;
}

.health-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 1rem;
    padding: 0.6rem 0.75rem;
    border-radius: 0.75rem;
    background: #f1f5f9;
}

.health-step-progress {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    flex: 1 1 170px;
    min-width: 0;
    font-size: 0.78rem;
    font-weight: 700;
    color: #475569;
}

.health-progress-track {
    height: 6px;
    min-width: 100px;
    border-radius: 999px;
    background: rgba(100, 116, 139, 0.22);
    overflow: hidden;
}

.health-progress-fill {
    display: block;
    height: 100%;
    border-radius: 999px;
    background: #4361ee;
    transition: width 0.25s var(--ease-out, cubic-bezier(0.23, 1, 0.32, 1));
}

.health-toolbar-tools {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.health-tool-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    min-height: 38px;
    padding: 0.4rem 0.85rem;
    border: 1px solid #dbe3f0;
    border-radius: 999px;
    background: #ffffff;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 700;
    line-height: 1.1;
    cursor: pointer;
    touch-action: manipulation;
    -webkit-tap-highlight-color: transparent;
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.12s ease;
}

@media (hover: hover) and (pointer: fine) {
    .health-tool-btn:hover {
        border-color: #b8c6f7;
        background: #f5f7ff;
        color: #4361ee;
    }
}

.health-tool-btn:active {
    transform: scale(0.97);
}

.health-tool-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.health-tool-btn.is-active {
    border-color: transparent;
    background: linear-gradient(135deg, #5968ff, #2935d8);
    color: #ffffff;
}

.health-tool-btn-voice.is-recording {
    border-color: #fca5a5;
    background: #fef2f2;
    color: #b91c1c;
}

.dark .health-toolbar {
    background: #0e1726;
}

.dark .health-step-progress {
    color: #94a3b8;
}

.dark .health-progress-track {
    background: rgba(148, 163, 184, 0.22);
}

.dark .health-progress-fill {
    background: #818cf8;
}

.dark .health-tool-btn {
    border-color: rgba(71, 85, 105, 0.8);
    background: rgba(15, 23, 42, 0.9);
    color: #dbeafe;
}

.dark .health-tool-btn:hover {
    border-color: rgba(129, 140, 248, 0.6);
    background: rgba(30, 41, 59, 0.95);
    color: #c7d2fe;
}

.dark .health-tool-btn.is-active {
    background: linear-gradient(135deg, #5968ff, #2935d8);
    color: #ffffff;
}

.dark .health-tool-btn-voice.is-recording {
    border-color: rgba(248, 113, 113, 0.5);
    background: rgba(127, 29, 29, 0.28);
    color: #fca5a5;
}

/* Panel de dictado inline */
.health-voice-inline {
    display: flex;
    flex-direction: column;
    gap: 0.6rem;
    margin-bottom: 1rem;
    padding: 0.9rem 1rem;
    border: 1px solid rgba(186, 202, 245, 0.65);
    border-radius: 0.85rem;
    background: #f8faff;
}

.health-voice-inline.is-recording {
    border-color: rgba(239, 68, 68, 0.4);
    background: #fff7f7;
}

.health-voice-inline-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.health-voice-note.is-warning {
    color: #b45309;
}

.dark .health-voice-inline {
    border-color: rgba(71, 85, 105, 0.78);
    background: rgba(15, 23, 42, 0.9);
}

.dark .health-voice-inline.is-recording {
    border-color: rgba(248, 113, 113, 0.45);
    background: rgba(127, 29, 29, 0.18);
}

.dark .health-voice-note.is-warning {
    color: #fcd34d;
}

/* Diagnósticos frecuentes y plantillas rápidas */
.health-suggest-box,
.health-template-box {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.health-suggest-box {
    grid-column: 1 / -1;
}

.health-template-box {
    margin-bottom: 1rem;
    padding: 0.75rem 0.85rem;
    border: 1px solid #e2e8f0;
    border-radius: 0.7rem;
    background: #f8fafc;
}

.health-suggest-label {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #64748b;
}

.health-chip-row {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.health-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    min-height: 36px;
    padding: 0.35rem 0.8rem;
    border: 1px solid #c7d2fe;
    border-radius: 999px;
    background: #eef2ff;
    color: #3730a3;
    font-size: 0.8rem;
    font-weight: 600;
    line-height: 1.1;
    cursor: pointer;
    touch-action: manipulation;
    -webkit-tap-highlight-color: transparent;
    transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.12s ease;
}

@media (hover: hover) and (pointer: fine) {
    .health-chip:hover {
        border-color: #a5b4fc;
        background: #e0e7ff;
    }
}

.health-chip:active {
    transform: scale(0.97);
}

.health-chip:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.health-suggest-results {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
}

.health-suggest-option {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.45rem 0.7rem;
    border: 1px solid #dbe3f0;
    border-radius: 0.6rem;
    background: #ffffff;
    color: #1e293b;
    font-size: 0.82rem;
    text-align: left;
    cursor: pointer;
    touch-action: manipulation;
    -webkit-tap-highlight-color: transparent;
    transition: background-color 0.18s ease, border-color 0.18s ease, transform 0.12s ease;
}

@media (hover: hover) and (pointer: fine) {
    .health-suggest-option:hover {
        border-color: #a5b4fc;
        background: #f5f7ff;
    }
}

.health-suggest-option:active {
    transform: scale(0.97);
}

.health-suggest-note {
    margin: 0;
    font-size: 0.8rem;
    color: #64748b;
}

.health-suggest-close {
    padding: 0.3rem;
    border: 0;
    background: transparent;
    color: #64748b;
    font-size: 0.78rem;
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
}

.health-empty-note {
    padding: 0.85rem 1rem;
    border: 1px dashed #cbd5e1;
    border-radius: 0.6rem;
    background: #f8fafc;
    color: #64748b;
    font-size: 0.85rem;
    line-height: 1.45;
}

.health-title-icon-green {
    color: #059669;
    background: rgba(16, 185, 129, 0.12);
    box-shadow: inset 0 0 0 1px rgba(16, 185, 129, 0.22);
}

.dark .health-template-box,
.dark .health-empty-note {
    border-color: rgba(71, 85, 105, 0.7);
    background: rgba(15, 23, 42, 0.6);
    color: #94a3b8;
}

.dark .health-suggest-label,
.dark .health-suggest-note,
.dark .health-suggest-close {
    color: #94a3b8;
}

.dark .health-chip {
    border-color: rgba(129, 140, 248, 0.42);
    background: rgba(79, 70, 229, 0.2);
    color: #c7d2fe;
}

.dark .health-suggest-option {
    border-color: rgba(71, 85, 105, 0.8);
    background: rgba(15, 23, 42, 0.9);
    color: #e2e8f0;
}

.dark .health-title-icon-green {
    color: #6ee7b7;
    background: rgba(5, 150, 105, 0.2);
    box-shadow: inset 0 0 0 1px rgba(52, 211, 153, 0.24);
}

/* Filas de tratamiento y examen sin colores alternos, con cabecera y botón Quitar */
.health-repeat-item {
    padding: 1rem;
    border: 1px solid #e2e8f0;
    border-radius: 0.8rem;
    background: #ffffff;
}

.dark .health-repeat-item {
    border-color: rgba(71, 85, 105, 0.6);
    background: rgba(15, 23, 42, 0.55);
}

.health-repeat-head {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding-bottom: 0.6rem;
    border-bottom: 1px solid #eef2f7;
}

.dark .health-repeat-head {
    border-bottom-color: rgba(71, 85, 105, 0.5);
}

.health-repeat-index {
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #4361ee;
}

.dark .health-repeat-index {
    color: #a5b4fc;
}

.health-remove-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    min-height: 34px;
    padding: 0.3rem 0.65rem;
    border: 1px solid transparent;
    border-radius: 0.5rem;
    background: transparent;
    color: #dc2626;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    touch-action: manipulation;
    -webkit-tap-highlight-color: transparent;
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.12s ease;
}

@media (hover: hover) and (pointer: fine) {
    .health-remove-btn:hover {
        border-color: #fecaca;
        background: #fef2f2;
    }
}

.health-remove-btn:active {
    transform: scale(0.97);
}

.dark .health-remove-btn {
    color: #fca5a5;
}

.dark .health-remove-btn:hover {
    border-color: rgba(248, 113, 113, 0.4);
    background: rgba(127, 29, 29, 0.25);
}

/* Navegación entre pasos */
.health-step-nav {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
    margin-top: 1rem;
}

.health-step-nav > .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    min-height: 46px;
    min-width: 130px;
    border-radius: 8px;
    font-weight: 700;
    touch-action: manipulation;
    -webkit-tap-highlight-color: transparent;
    transition: transform 0.12s ease, background-color 0.18s ease, border-color 0.18s ease;
}

.health-step-nav > .btn:active {
    transform: scale(0.97);
}

.health-step-nav-spacer {
    flex: 1 1 auto;
}

.dark .health-step-nav .btn-outline-dark {
    border-color: rgba(148, 163, 184, 0.4);
    color: #cbd5e1;
}

/* Barra de acciones estática: sin sticky ni márgenes negativos */
.health-attention-shell .health-action-bar,
.health-attention-touch .health-action-bar {
    position: static;
    margin: 1rem 0 0;
    padding: 1rem 0 0;
    border-top: 1px solid rgba(186, 202, 245, 0.65);
    background: transparent;
    backdrop-filter: none;
}

.dark .health-attention-shell .health-action-bar,
.dark .health-attention-touch .health-action-bar {
    border-top-color: rgba(71, 85, 105, 0.82);
    background: transparent;
}

@media (max-width: 767px) {
    .health-toolbar {
        flex-direction: column;
        align-items: stretch;
    }

    .health-toolbar-tools {
        width: 100%;
    }

    .health-tool-btn {
        flex: 1 1 100%;
        min-height: 44px;
    }

    .health-attention-shell :deep(.form-input),
    .health-attention-shell :deep(.form-select),
    .health-attention-shell :deep(.form-textarea),
    .health-attention-shell :deep(.multiselect__input),
    .health-attention-shell :deep(.multiselect__single) {
        font-size: 16px;
    }

    .health-step-nav > .btn {
        flex: 1 1 100%;
    }
}

@media (max-width: 640px) {
    .health-step-bar {
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }

    .health-step-bar::-webkit-scrollbar {
        display: none;
    }

    .health-step-tab {
        flex: 0 0 auto;
        white-space: nowrap;
    }
}
</style>
