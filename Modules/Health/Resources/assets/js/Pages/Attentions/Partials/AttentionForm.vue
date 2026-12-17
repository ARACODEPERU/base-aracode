<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import Multiselect from '@suadelabs/vue3-multiselect';

const page = usePage();
import '@suadelabs/vue3-multiselect/dist/vue3-multiselect.css';
import Swal from 'sweetalert2';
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

const showPrescriptionOption = ({ title, html, attentionId, onClose = null }) => {
    Swal.fire({
        icon: 'success',
        title,
        html,
        showCancelButton: Boolean(attentionId),
        confirmButtonText: attentionId ? 'Ver Receta' : 'Continuar',
        cancelButtonText: 'Continuar',
        reverseButtons: true,
        customClass: {
            popup: 'sweet-alerts',
            confirmButton: 'btn btn-success',
            cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
        },
        buttonsStyling: false,
        padding: '2em',
    }).then((result) => {
        if (result.isConfirmed) {
            openPrescriptionPdf(attentionId);
        }

        if (onClose) {
            onClose();
        }
    });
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
                Swal.fire({
                    icon: 'error',
                    title: 'Sin resultados',
                    text: 'No se encontraron pacientes para la busqueda.',
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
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

const addPatientAllergy = () => {
    if (!seeker.patient) {
        return;
    }

    if (!props.allergyTypes.length) {
        Swal.fire({
            icon: 'warning',
            title: 'Sin tipos de alergia',
            text: 'No hay tipos de alergia configurados para registrar.',
            padding: '2em',
            customClass: 'sweet-alerts',
        });
        return;
    }

    Swal.fire(Swal.fire({ padding: '2em', 
        title: 'Agregar alergia',
        width: 560,
        html: `
            <div class="text-left">
                <div class="mb-4 rounded-md border border-danger/20 bg-danger/10 px-4 py-3 text-danger">
                    <div class="text-sm font-semibold">${seeker.patient.person?.full_name || 'Paciente seleccionado'}</div>
                    <div class="mt-1 text-xs opacity-80">Registra una alergia relevante para mostrarla en el resumen clínico.</div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="allergy_id" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                            Tipo de alergia
                        </label>
                        <select
                            id="allergy_id"
                            class="form-select w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-primary dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        >
                            ${props.allergyTypes.map((allergy) => `<option value="${allergy.id}">${allergy.title}</option>`).join('')}
                        </select>
                    </div>

                    <div>
                        <label for="allergy_description" class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                            Descripción
                        </label>
                        <textarea
                            id="allergy_description"
                            class="form-textarea min-h-[120px] w-full resize-none rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 outline-none focus:border-primary dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                            maxlength="500"
                            placeholder="Ejemplo: reacción a penicilina, urticaria, dificultad respiratoria..."
                        ></textarea>
                        <div class="mt-1 text-xs text-white-dark">Maximo 500 caracteres.</div>
                    </div>
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Registrar',
        cancelButtonText: 'Cancelar',
        focusConfirm: false,
        customClass: {
            popup: 'sweet-alerts text-left',
            title: 'text-xl font-semibold',
            htmlContainer: 'mt-4',
            actions: 'mt-6 flex-row-reverse gap-3',
            confirmButton: 'btn btn-primary',
            cancelButton: 'btn btn-outline-danger',
        },
        buttonsStyling: false,
        preConfirm: () => {
            const allergy = document.getElementById('allergy_id')?.value;
            const description = document.getElementById('allergy_description')?.value?.trim();

            if (!allergy || !description) {
                Swal.showValidationMessage('Selecciona un tipo y escribe la descripción.');
                return false;
            }

            return axios.post(route('heal_allergies_store'), {
                patient: seeker.patient.id,
                allergy,
                description,
            }).then((response) => response.data).catch((error) => {
                Swal.showValidationMessage(error.response?.data?.message || 'No se pudo registrar la alergia.');
            });
        },
    })).then((result) => {
        if (!result.isConfirmed || !result.value?.success) {
            return;
        }

        const allergy = result.value.allergy;

        summary.value = {
            ...(summary.value || {}),
            allergies: [
                allergy,
                ...((summary.value?.allergies || []).filter((item) => item.id !== allergy.id)),
            ].slice(0, 5),
        };

        Swal.fire({
            icon: 'success',
            title: 'Alergia registrada',
            text: 'La alergia se agrego al resumen del paciente.',
            padding: '2em',
            customClass: 'sweet-alerts',
        });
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

const trashConfirmHtml = (message) => `
    <div class="flex flex-col items-center gap-3">
        <div class="flex h-20 w-20 items-center justify-center rounded-full bg-danger/10 text-danger">
            <svg width="52" height="52" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M20.5 6H3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                <path d="M18.833 8.5L18.373 15.399C18.197 18.054 18.108 19.382 17.243 20.191C16.378 21 15.048 21 12.387 21H11.613C8.953 21 7.622 21 6.757 20.191C5.892 19.382 5.804 18.054 5.627 15.399L5.167 8.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                <path opacity="0.5" d="M6.5 6C7.432 5.978 8.159 5.455 8.439 4.68L8.571 4.286C8.654 4.037 8.696 3.913 8.751 3.807C8.97 3.386 9.376 3.094 9.845 3.019C9.962 3 10.093 3 10.355 3H13.645C13.907 3 14.038 3 14.155 3.019C14.624 3.094 15.03 3.386 15.249 3.807C15.304 3.913 15.346 4.037 15.429 4.286L15.561 4.68C15.841 5.455 16.568 5.978 17.5 6" stroke="currentColor" stroke-width="1.8" />
            </svg>
        </div>
        <p class="m-0 text-sm text-white-dark">${message}</p>
    </div>
`;

const confirmTrashAction = (message) => Swal.fire({
    title: 'Confirmar eliminacion',
    html: trashConfirmHtml(message),
    showCancelButton: true,
    confirmButtonText: 'Eliminar',
    cancelButtonText: 'Cancelar',
    customClass: {
        popup: 'sweet-alerts',
        confirmButton: 'btn btn-danger',
        cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
    },
    buttonsStyling: false,
    reverseButtons: true,
    padding: '2em',
});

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

const changeDoctorPin = () => {
    if (!props.currentDoctor) {
        Swal.fire({
            icon: 'warning',
            title: 'Sin doctor vinculado',
            text: 'Tu cuenta no está vinculada a un doctor para modificar el PIN.',
            padding: '2em',
            customClass: 'sweet-alerts',
        });
        return;
    }

    const hasCustomPin = props.currentDoctor.has_custom_pin;

    Swal.fire(Swal.fire({ padding: '2em', 
        title: 'Cambiar PIN de firma',
        width: 520,
        html: `
            <div class="text-left space-y-4">
                <div class="rounded-md border border-primary/20 bg-primary/5 px-4 py-3">
                    <div class="text-sm font-semibold text-primary">${props.currentDoctor.name || 'Doctor'}</div>
                    <div class="mt-1 text-xs text-white-dark">
                        ${hasCustomPin
                            ? 'Para cambiar tu PIN, primero debes verificar tu identidad.'
                            : 'Estás usando el PIN por defecto <strong>1234</strong>. Por seguridad, debes cambiarlo.'}
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                        Correo electrónico
                    </label>
                    <input
                        id="cp_email"
                        type="email"
                        class="form-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                        placeholder="tu@correo.com"
                        autocomplete="email"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                        Contraseña
                    </label>
                    <input
                        id="cp_password"
                        type="password"
                        class="form-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                        placeholder="••••••••"
                        autocomplete="current-password"
                    />
                </div>

                <hr class="border-slate-200 dark:border-slate-700" />

                ${hasCustomPin ? `
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                        PIN actual
                    </label>
                    <input
                        id="cp_current_pin"
                        type="password"
                        maxlength="4"
                        inputmode="numeric"
                        class="form-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                        placeholder="PIN actual"
                        autocomplete="off"
                    />
                </div>
                ` : ''}

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                        Nuevo PIN (4 dígitos)
                    </label>
                    <input
                        id="cp_new_pin"
                        type="password"
                        maxlength="4"
                        inputmode="numeric"
                        class="form-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                        placeholder="Nuevo PIN"
                        autocomplete="off"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700 dark:text-slate-200">
                        Confirmar nuevo PIN
                    </label>
                    <input
                        id="cp_new_pin_confirmation"
                        type="password"
                        maxlength="4"
                        inputmode="numeric"
                        class="form-input w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                        placeholder="Repite el PIN"
                        autocomplete="off"
                    />
                </div>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Actualizar PIN',
        cancelButtonText: 'Cancelar',
        customClass: {
            popup: 'sweet-alerts',
            confirmButton: 'btn btn-primary',
            cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
        },
        buttonsStyling: false,
        reverseButtons: true,
        preConfirm: () => {
            const email = document.getElementById('cp_email')?.value?.trim();
            const password = document.getElementById('cp_password')?.value;
            const newPin = document.getElementById('cp_new_pin')?.value;
            const confirmation = document.getElementById('cp_new_pin_confirmation')?.value;

            if (!email) {
                Swal.showValidationMessage('Ingresa tu correo electrónico.');
                return false;
            }

            if (!password) {
                Swal.showValidationMessage('Ingresa tu contraseña.');
                return false;
            }

            if (!/^\d{4}$/.test(newPin || '')) {
                Swal.showValidationMessage('El nuevo PIN debe tener exactamente 4 dígitos.');
                return false;
            }

            if (newPin !== confirmation) {
                Swal.showValidationMessage('El nuevo PIN y su confirmación no coinciden.');
                return false;
            }

            const payload = {
                email,
                password,
                new_pin: newPin,
                new_pin_confirmation: confirmation,
            };

            // If the doctor already has a custom PIN, also send current_pin
            if (hasCustomPin) {
                const currentPin = document.getElementById('cp_current_pin')?.value;

                if (!/^\d{4}$/.test(currentPin || '')) {
                    Swal.showValidationMessage('Ingresa tu PIN actual (4 dígitos).');
                    return false;
                }

                payload.current_pin = currentPin;
            }

            return axios.post(route('heal_doctors_pin_update'), payload)
                .then((response) => response.data)
                .catch((error) => {
                    const errors = error.response?.data?.errors || {};
                    const message = Object.values(errors).flat().join(' ');
                    Swal.showValidationMessage(message || 'No se pudo actualizar el PIN.');
                    return false;
                });
        },
    })).then((result) => {
        if (result.isConfirmed) {
            // Update has_custom_pin locally so the UI reflects the change
            if (props.currentDoctor) {
                props.currentDoctor.has_custom_pin = true;
            }

            // Also update the global health state
            if (page.props.health?.currentDoctor) {
                page.props.health.currentDoctor.has_custom_pin = true;
            }

            Swal.fire({
                icon: 'success',
                title: 'PIN actualizado',
                text: 'El nuevo PIN de firma ya está activo.',
                padding: '2em',
                customClass: 'sweet-alerts',
            });
        }
    });
};

const sendDoctorAccessReset = () => {
    if (!props.canChooseDoctor || !form.doctor_id?.code) {
        return;
    }

    Swal.fire(Swal.fire({ padding: '2em', 
        icon: 'warning',
        title: 'Restablecer acceso del doctor',
        text: 'Se enviará un correo para restablecer su contraseña y su PIN volverá temporalmente a 1234.',
        showCancelButton: true,
        confirmButtonText: 'Enviar correo',
        cancelButtonText: 'Cancelar',
        customClass: {
            popup: 'sweet-alerts',
            confirmButton: 'btn btn-warning',
            cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
        },
        buttonsStyling: false,
        reverseButtons: true,
    })).then((result) => {
        if (!result.isConfirmed) {
            return;
        }

        axios.post(route('heal_doctors_access_reset', form.doctor_id.code)).then((response) => {
            Swal.fire({
                icon: 'success',
                title: 'Correo enviado',
                text: response.data.message,
                padding: '2em',
                customClass: 'sweet-alerts',
            });
        });
    });
};

const continueSignAttention = () => {
    signing.value = true;
    Swal.fire({
        icon: 'warning',
        title: 'Firma médico legal',
        html: '<strong>Después de firmar esta atención ya no podrá ser modificada ni eliminada.</strong><br><br>Revisa cuidadosamente relato, hallazgos, diagnóstico, tratamientos, exámenes y odontograma antes de continuar.',
        showCancelButton: true,
        confirmButtonText: 'Entiendo, continuar',
        cancelButtonText: 'Revisar antes',
        customClass: {
            popup: 'sweet-alerts border-4 border-danger',
            confirmButton: 'btn btn-danger',
            cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
        },
        buttonsStyling: false,
        reverseButtons: true,
        padding: '2em',
    }).then((warning) => {
        if (!warning.isConfirmed) {
            signing.value = false;
            return;
        }

        Swal.fire(Swal.fire({ padding: '2em', 
            title: 'Firmar atención',
            html: `
                <div class="text-left space-y-3">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Hora de firma</label>
                        <input id="signed_at" type="datetime-local" class="swal2-input" value="${localDateTimeInputValue()}">
                        <p class="mt-1 text-xs text-gray-500">Debe ser posterior al inicio de la atención.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">PIN del doctor</label>
                        <input id="signature_pin" type="password" maxlength="4" inputmode="numeric" class="swal2-input" placeholder="4 números">
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Firmar atención',
            cancelButtonText: 'Cancelar',
            customClass: {
                popup: 'sweet-alerts',
                confirmButton: 'btn btn-danger',
                cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
            },
            buttonsStyling: false,
            reverseButtons: true,
            preConfirm: () => {
                const signedAt = document.getElementById('signed_at')?.value;
                const pin = document.getElementById('signature_pin')?.value;

                if (!signedAt) {
                    Swal.showValidationMessage('Ingresa la hora de firma.');
                    return false;
                }

                if (!/^\d{4}$/.test(pin || '')) {
                    Swal.showValidationMessage('El PIN debe tener 4 números.');
                    return false;
                }

                return axios.post(route('heal_attentions_sign', props.attention.id), {
                    pin,
                    signed_at: signedAt,
                })
                    .catch((error) => {
                        const errors = error.response?.data?.errors || {};
                        const message = Object.values(errors).flat().join(' ');

                        Swal.showValidationMessage(message || error.response?.data?.message || 'No se pudo firmar la atención.');
                        return false;
                    });
            },            })).then((result) => {
            signing.value = false;
            if (result.isConfirmed) {
                showPrescriptionOption({
                    title: 'Atencion firmada',
                    html: 'El documento quedo bloqueado para modificaciones.<br><br>Puedes descargar la receta medica ahora.',
                    attentionId: props.attention.id,
                    onClose: () => {
                        router.reload();
                    },
                });
            }
        })
        .catch(() => {
            signing.value = false;
        });
    });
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

        Swal.fire({
            icon: 'question',
            title: 'Procedimientos/cobros',
            text: '¿Deseas agregar procedimientos y precios antes de firmar esta atención?',
            showCancelButton: true,
            confirmButtonText: 'Si, agregar',
            cancelButtonText: 'Firmar sin cobros',
            customClass: {
                popup: 'sweet-alerts',
                confirmButton: 'btn btn-primary',
                cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
            },
            buttonsStyling: false,
            reverseButtons: true,
            padding: '2em',
        }).then((result) => {
            if (result.isConfirmed) {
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
                    title: 'Atencion actualizada',
                    html: 'La atencion se guardo correctamente.<br><br>Puedes descargar la receta medica ahora.',
                    attentionId,
                });
            } else {
                const attentionId = page?.props?.attention?.id;

                showPrescriptionOption({
                    title: 'Atencion guardada',
                    html: 'La atencion se guardo correctamente.<br><br>Puedes descargar la receta medica ahora.',
                    attentionId,
                });
            }
        },
        onFinish: () => {
            form.stay_on_attention = false;
        },
        onError: (errors) => {
            const message = Object.values(errors || {}).flat().filter(Boolean).join(' ');

            Swal.fire({
                icon: 'error',
                title: 'No se pudo guardar',
                text: message || 'Revisa los campos obligatorios de la atención.',
                customClass: {
                    popup: 'sweet-alerts',
                    confirmButton: 'btn btn-primary',
                },
                buttonsStyling: false,
                padding: '2em',
            });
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

        Swal.fire({
            icon: 'question',
            title: 'Procedimientos/cobros',
            text: '¿Deseas agregar procedimientos y precios antes de guardar esta atención?',
            showCancelButton: true,
            confirmButtonText: 'Si, agregar',
            cancelButtonText: 'Guardar sin cobros',
            customClass: {
                popup: 'sweet-alerts',
                confirmButton: 'btn btn-primary',
                cancelButton: 'btn btn-dark ltr:mr-3 rtl:ml-3',
            },
            buttonsStyling: false,
            reverseButtons: true,
            padding: '2em',
        }).then((result) => {
            if (result.isConfirmed) {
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
</script>

<template>
    <form @submit.prevent="saveAttention" :class="['health-attention-shell', { 'health-attention-touch': touchMode }]">
        <div class="health-touch-bar">
            <div class="health-touch-copy">
                <span class="health-touch-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="4" y="2.5" width="16" height="19" rx="2.5" />
                        <path d="M10 18.5h4" />
                    </svg>
                </span>
                <span class="health-touch-text">
                    <strong>Modo tablet / celular</strong>
                    <small>Campos y botones grandes para escribir con el dedo.</small>
                </span>
            </div>
            <button
                type="button"
                class="health-touch-toggle"
                :class="{ 'is-active': touchMode }"
                :aria-pressed="touchMode ? 'true' : 'false'"
                @click="toggleTouchMode"
            >
                <HealthFormIcon :name="touchMode ? 'eye-off' : 'clipboard'" class="h-6 w-6" />
                {{ touchMode ? 'Desactivar modo tablet' : 'Activar modo tablet' }}
            </button>
        </div>

        <div v-if="canEdit" class="panel health-voice-panel" :class="{ 'is-recording': voice.recording }">
            <div class="health-voice-head">
                <span class="health-voice-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="9" y="2.5" width="6" height="11" rx="3" />
                        <path d="M5.5 11a6.5 6.5 0 0 0 13 0" />
                        <path d="M12 17.5V21" />
                        <path d="M8.5 21h7" />
                    </svg>
                </span>
                <div class="health-voice-copy">
                    <strong>Dictado con {{ voiceProvider === 'deepseek' ? 'DeepSeek' : 'OpenAI' }}</strong>
                    <small>Habla y la IA llena el relato, los hallazgos, el diagnóstico, el tratamiento, los signos vitales y el odontograma.</small>
                </div>
                <span v-if="voice.recording" class="health-voice-time">
                    <span class="health-voice-dot"></span>
                    {{ formatVoiceTime(voice.seconds) }}
                </span>
            </div>

            <div class="health-voice-actions">
                <button
                    v-if="voice.transcript"
                    type="button"
                    class="btn btn-outline-primary"
                    @click="voice.showTranscript = !voice.showTranscript"
                >
                    {{ voice.showTranscript ? 'Ocultar lo dictado' : 'Ver lo que se entendió' }}
                </button>
            </div>

            <div v-if="voiceRequiresSecureContext" class="health-voice-warning">
                <p class="health-voice-note is-warning">
                    Esta página se abrió con http, y ahí el navegador no permite el micrófono. Abre el sistema con https:// o con http://localhost.
                </p>
                <button type="button" class="btn btn-sm btn-outline-primary" @click="switchVoiceToHttps">
                    Abrir con HTTPS
                </button>
            </div>
            <p v-if="voice.processing" class="health-voice-note">La IA está ordenando el audio. Puede tardar unos segundos.</p>
            <p v-else-if="voice.recording && voice.warning" class="health-voice-note is-warning">
                Quedan pocos segundos: termina tu dictado, el audio se enviará solo.
            </p>
            <p v-else-if="voice.recording" class="health-voice-note">
                Grabando en {{ voiceProvider === 'deepseek' ? 'Ogg Opus' : 'WebM' }}... habla claro y dicta el relato,
                los hallazgos, el diagnóstico y las piezas dentales. Se detiene y envía solo a los {{ voiceMaxSeconds }} segundos.
            </p>
            <p v-else-if="voice.filled.length" class="health-voice-note">Se llenaron: {{ voice.filled.join(', ') }}. Revisa y corrige antes de guardar.</p>

            <div v-if="voice.showTranscript && voice.transcript" class="health-voice-transcript">
                {{ voice.transcript }}
            </div>
        </div>

        <!-- Dictado: botón redondo flotante, siempre visible al costado derecho. -->
        <button
            v-if="canEdit"
            type="button"
            class="health-voice-fab"
            :class="{ 'is-recording': voice.recording, 'is-processing': voice.processing }"
            :disabled="voice.processing"
            :aria-label="voice.processing ? 'Procesando dictado' : voice.recording ? 'Detener y llenar' : 'Hablar y llenar la atención'"
            :title="voice.processing ? 'Procesando dictado...' : voice.recording ? 'Detener y llenar' : 'Hablar y llenar la atención'"
            @click="voice.recording ? stopVoiceRecording() : startVoiceRecording()"
        >
            <svg v-if="voice.processing" class="health-voice-fab-icon animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10" stroke-dasharray="31.4 31.4" stroke-linecap="round" />
            </svg>
            <svg v-else class="health-voice-fab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="9" y="2.5" width="6" height="11" rx="3" />
                <path d="M5.5 11a6.5 6.5 0 0 0 13 0" />
                <path d="M12 17.5V21" />
                <path d="M8.5 21h7" />
            </svg>
            <span v-if="voice.recording" class="health-voice-fab-time">{{ formatVoiceTime(voice.seconds) }}</span>
        </button>

        <div v-if="isSigned" class="panel health-alert border-danger/40 bg-danger/10 text-danger">
            <div class="font-semibold">Atención firmada</div>
            <div class="text-sm">Este documento médico legal fue firmado el {{ formatSummaryDate(props.attention.signed_at) }} y ya no puede modificarse.</div>
        </div>
        <div v-if="form.errors.appointment_id" class="panel health-alert border-danger/40 bg-danger/10 text-danger">
            {{ form.errors.appointment_id }}
        </div>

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
                <div class="panel health-card health-main-grid grid grid-cols-1 md:grid-cols-6 gap-4">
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
                            v-if="props.currentDoctor"
                            type="button"
                            class="btn btn-outline-primary btn-sm mt-2"
                            @click="changeDoctorPin"
                        >
                            Cambiar mi PIN de firma
                        </button>
                        <button
                            v-if="props.canChooseDoctor && form.doctor_id?.code"
                            type="button"
                            class="btn btn-outline-warning btn-sm mt-2 ml-2"
                            @click="sendDoctorAccessReset"
                        >
                            Restablecer acceso doctor
                        </button>
                    </div>

                    <div>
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

                    <div>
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

                <div class="panel health-card health-clinical-card">
            <div class="health-clinical-grid grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div>
                    <div class="health-field-title health-pink"><HealthFormIcon name="chat" />Relato del paciente</div>
                    <textarea v-model="form.patient_story" class="form-textarea" rows="5" :disabled="!canEdit"></textarea>
                    <InputError :message="form.errors.patient_story" class="mt-1" />
                </div>
                <div>
                    <div class="health-field-title health-purple"><HealthFormIcon name="search" />Hallazgos por observación del doctor</div>
                    <textarea v-model="form.doctor_observation" class="form-textarea" rows="5" :disabled="!canEdit"></textarea>
                    <InputError :message="form.errors.doctor_observation" class="mt-1" />
                </div>
                <div class="lg:col-span-2">
                    <div class="health-field-title health-violet"><HealthFormIcon name="stethoscope" />Hallazgos clínicos</div>
                    <textarea v-model="form.clinical_findings" class="form-textarea" rows="5" :disabled="!canEdit"></textarea>
                    <InputError :message="form.errors.clinical_findings" class="mt-1" />
                </div>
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
                        <p v-else class="text-xs text-white-dark">
                            Sin diagnósticos. Busca por código o por descripción y elige el más adecuado; puedes agregar más de uno.
                        </p>
                    </div>
                    <InputError :message="form.errors.cie10_id" class="md:col-span-2 mt-1" />
                    <InputError :message="form.errors.diagnoses" class="md:col-span-2 mt-1" />
                </div>
                <div>
                    <div class="health-field-title health-blue"><HealthFormIcon name="document" />Diagnóstico / comentario clínico</div>
                    <textarea v-model="form.diagnosis" class="form-textarea" rows="5" :disabled="!canEdit"></textarea>
                </div>
                <div>
                    <div class="health-field-title health-blue"><HealthFormIcon name="clipboard" />Plan de tratamiento</div>
                    <textarea v-model="form.treatment_plan" class="form-textarea" rows="5" :disabled="!canEdit"></textarea>
                </div>
                <div>
                    <div class="health-field-title health-blue"><HealthFormIcon name="document" />Observaciones</div>
                    <textarea v-model="form.observations" class="form-textarea" rows="5" :disabled="!canEdit"></textarea>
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

        <div class="panel health-card health-repeat-card">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <div class="health-section-title">
                        <span class="health-title-icon health-title-icon-blue"><HealthFormIcon name="treatment" /></span>
                        <h3>Tratamientos</h3>
                    </div>
                    <p class="text-sm text-white-dark">Farmacologicos, dentales, preventivos u otros tratamientos indicados.</p>
                </div>
                <button v-if="canEdit" type="button" class="btn btn-outline-primary btn-sm" @click="addTreatment">
                    <icon-plus class="w-4 h-4 mr-1" />
                    Agregar
                </button>
            </div>

            <div class="space-y-4">
                <div v-for="(treatment, index) in form.treatments" :key="index" :class="[
                    'health-repeat-row grid grid-cols-1 md:grid-cols-12 gap-3 border rounded p-3',
                    index % 2 === 0
                        ? 'border-blue-200 bg-blue-50/40 dark:border-blue-800 dark:bg-blue-900/15'
                        : 'border-yellow-200 bg-yellow-50/40 dark:border-yellow-800 dark:bg-yellow-900/15'
                ]">
                    <div class="md:col-span-2">
                        <InputLabel value="Tipo" />
                        <select v-model="treatment.treatment_type" class="form-select" :disabled="!canEdit" @change="onTreatmentTypeChange(treatment)">
                            <option v-for="type in treatmentTypes" :key="type.value" :value="type.value">
                                {{ type.label }}
                            </option>
                        </select>
                    </div>
                    <template v-if="treatment.treatment_type !== 'farmacologica'">
                        <div class="md:col-span-2">
                            <InputLabel value="Nombre" />
                            <TextInput v-model="treatment.name" :disabled="!canEdit" />
                        </div>
                        <div class="md:col-span-3">
                            <InputLabel value="Descripción" />
                            <textarea v-model="treatment.description" class="form-textarea" rows="2" :disabled="!canEdit"></textarea>
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Indicaciones" />
                            <textarea v-model="treatment.indications" class="form-textarea" rows="2" :disabled="!canEdit"></textarea>
                        </div>
                    </template>

                    <!-- Pharmacological fields for farmacologica treatment type (replaces name/desc) -->
                    <template v-if="treatment.treatment_type === 'farmacologica'">
                        <div class="md:col-span-2">
                            <InputLabel value="Principio activo" />
                            <TextInput v-model="treatment.pharmacological_data.active_ingredient" :disabled="!canEdit" placeholder="Ej: Ibuprofeno, Amoxicilina" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Dosis" />
                            <TextInput v-model="treatment.pharmacological_data.dosage" :disabled="!canEdit" placeholder="Ej: 500mg, 1000UI, 200mg/ml" />
                        </div>
                        <div class="md:col-span-2">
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
                        <div class="md:col-span-2">
                            <InputLabel value="Marca comercial" />
                            <TextInput v-model="treatment.pharmacological_data.brand" :disabled="!canEdit" placeholder="Ej: Advil, Amoxal" />
                        </div>
                        <div class="md:col-span-3">
                            <InputLabel value="Indicaciones de administración" />
                            <textarea v-model="treatment.pharmacological_data.administration_indications" class="form-textarea" rows="2" :disabled="!canEdit" placeholder="Ej: Tomar después de cada comida, evitar con alcohol..."></textarea>
                        </div>
                    </template>

                    <!-- Delete button always at the end -->
                    <div v-if="canEdit" class="md:col-span-1 flex items-end">
                        <button type="button" class="btn btn-danger w-full" @click="removeTreatment(index)">
                            <icon-trash class="w-4 h-4 mx-auto text-white" />
                        </button>
                    </div>

                    <EndodonticTreatmentFields
                        v-if="treatment.treatment_type === 'endodontico'"
                        v-model="treatment.endodontic_data"
                        :disabled="!canEdit"
                    />
                </div>
            </div>
        </div>

        <div class="panel health-card health-repeat-card">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <div class="health-section-title">
                        <span class="health-title-icon health-title-icon-blue"><HealthFormIcon name="flask" /></span>
                        <h3>Exámenes complementarios</h3>
                    </div>
                    <p class="text-sm text-white-dark">Radiografias, tomografias, laboratorio u otros estudios.</p>
                </div>
                <button v-if="canEdit" type="button" class="btn btn-outline-primary btn-sm" @click="addExam">
                    <icon-plus class="w-4 h-4 mr-1" />
                    Agregar
                </button>
            </div>

            <div class="space-y-4">
                <div v-for="(exam, index) in form.exams" :key="index" :class="[
                    'health-repeat-row grid grid-cols-1 md:grid-cols-12 gap-3 border rounded p-3',
                    index % 2 === 0
                        ? 'border-blue-200 bg-blue-50/40 dark:border-blue-800 dark:bg-blue-900/15'
                        : 'border-yellow-200 bg-yellow-50/40 dark:border-yellow-800 dark:bg-yellow-900/15'
                ]">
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
                        <textarea v-model="exam.description" class="form-textarea" rows="2" :disabled="!canEdit"></textarea>
                    </div>
                    <div class="md:col-span-3">
                        <InputLabel value="Resultado" />
                        <textarea v-model="exam.result" class="form-textarea" rows="2" :disabled="!canEdit"></textarea>
                    </div>
                    <div v-if="canEdit" class="md:col-span-1 flex items-end">
                        <button type="button" class="btn btn-danger w-full" @click="removeExam(index)">
                            <icon-trash class="w-4 h-4 mx-auto text-white" />
                        </button>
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

        <div v-if="odontogramLoadedFromHistory" class="alert alert-info">
            Se cargó el último odontograma registrado del paciente para continuar la evolución.
        </div>

        <Odontogram v-if="isDentalServiceType(form.service_type)" v-model="form.odontogram" :disabled="!canEdit" />

        <div class="health-action-bar">
            <span class="health-info-note">
                <HealthFormIcon name="clipboard" class="h-4 w-4" />
                Los campos paciente, doctor y momento de atención son obligatorios.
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

        <div v-if="showCreatePatientModal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/60 px-4 py-6">
            <div class="w-full max-w-4xl rounded bg-white shadow-xl dark:bg-[#0e1726]">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                    <div>
                        <h3 class="text-lg font-semibold dark:text-white">Registrar paciente</h3>
                        <p class="text-sm text-white-dark">Al registrar, el paciente quedara seleccionado en esta atencion.</p>
                    </div>
                    <button type="button" class="btn btn-outline-dark btn-sm" :disabled="creatingPatient" @click="closeCreatePatientModal">Cerrar</button>
                </div>

                <div class="max-h-[72vh] overflow-y-auto p-5">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-6">
                        <div class="md:col-span-2">
                            <InputLabel value="Tipo documento *" />
                            <select v-model="createPatientForm.document_type_id" class="form-select">
                                <option value="">Seleccionar</option>
                                <option v-for="documentType in identityDocumentTypeOptions" :key="documentType.id" :value="documentType.id">
                                    {{ documentType.description }}
                                </option>
                            </select>
                            <InputError :message="createPatientErrors.document_type_id?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Numero *" />
                            <TextInput v-model="createPatientForm.number" type="text" class="form-input" />
                            <InputError :message="createPatientErrors.number?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Fecha nacimiento *" />
                            <TextInput v-model="createPatientForm.birthdate" type="date" class="form-input" />
                            <InputError :message="createPatientErrors.birthdate?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Nombres *" />
                            <TextInput v-model="createPatientForm.names" type="text" class="form-input" />
                            <InputError :message="createPatientErrors.names?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Apellido paterno *" />
                            <TextInput v-model="createPatientForm.father_lastname" type="text" class="form-input" />
                            <InputError :message="createPatientErrors.father_lastname?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Apellido materno *" />
                            <TextInput v-model="createPatientForm.mother_lastname" type="text" class="form-input" />
                            <InputError :message="createPatientErrors.mother_lastname?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-3">
                            <InputLabel value="Direccion" />
                            <TextInput v-model="createPatientForm.address" type="text" class="form-input" />
                            <InputError :message="createPatientErrors.address?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-3">
                            <SelectCities
                                v-model="createPatientForm.ubigeo"
                                v-model:description="createPatientForm.ubigeo_description"
                                :options="ubigeoOptions"
                                label="Ciudad"
                                :error="createPatientErrors.ubigeo?.[0]"
                            />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel value="Telefono" />
                            <TextInput v-model="createPatientForm.telephone" type="text" class="form-input" />
                            <InputError :message="createPatientErrors.telephone?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-3">
                            <InputLabel value="Email" />
                            <TextInput v-model="createPatientForm.email" type="email" class="form-input" />
                            <InputError :message="createPatientErrors.email?.[0]" class="mt-1" />
                        </div>
                        <div class="md:col-span-1">
                            <InputLabel value="Sexo *" />
                            <select v-model="createPatientForm.gender" class="form-select">
                                <option value="M">M</option>
                                <option value="F">F</option>
                            </select>
                            <InputError :message="createPatientErrors.gender?.[0]" class="mt-1" />
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                    <button type="button" class="btn btn-outline-dark" :disabled="creatingPatient" @click="closeCreatePatientModal">Cancelar</button>
                    <button type="button" class="btn btn-success" :disabled="creatingPatient" @click="createPatientFromAttention">
                        <icon-processing v-if="creatingPatient" class="h-4 w-4 ltr:mr-2 rtl:ml-2" />
                        <IconUserPlus v-else class="h-4 w-4 ltr:mr-2 rtl:ml-2" />
                        {{ creatingPatient ? 'Registrando...' : 'Registrar y seleccionar' }}
                    </button>
                </div>
            </div>
        </div>

        <div v-if="showProcedureChargeModal" class="fixed inset-0 z-[999] flex items-center justify-center bg-black/60 px-4 py-6">
            <div class="w-full max-w-5xl rounded bg-white shadow-xl dark:bg-[#0e1726]">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                    <div>
                        <h3 class="text-lg font-semibold dark:text-white">Procedimientos/cobros</h3>
                        <p class="text-sm text-white-dark">Agrega los procedimientos y precios antes de guardar la atención.</p>
                    </div>
                    <button type="button" class="btn btn-outline-dark btn-sm" @click="closeProcedureChargeModal">Cerrar</button>
                </div>

                <div class="max-h-[70vh] overflow-y-auto p-5">
                    <div class="mb-4 flex justify-end">
                        <button v-if="canEdit && billingProcedures.length" type="button" class="btn btn-outline-primary btn-sm" @click="addManualProcedureCharge">
                            <icon-plus class="w-4 h-4 mr-1" />
                            Agregar cobro
                        </button>
                    </div>

                    <div v-if="!billingProcedures.length" class="text-sm text-white-dark">No hay procedimientos activos configurados.</div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="(charge, index) in form.procedure_charges"
                            :key="`modal-${charge.procedure_id}-${index}`"
                            class="grid grid-cols-1 gap-3 rounded border border-slate-200 p-3 dark:border-slate-700 md:grid-cols-12"
                        >
                            <div class="md:col-span-4">
                                <InputLabel value="Procedimiento" />
                                <select v-model="charge.procedure_id" class="form-select">
                                    <option v-for="procedure in billingProcedures" :key="procedure.id" :value="procedure.id">
                                        {{ procedure.name }}
                                    </option>
                                </select>
                                <div v-if="charge.suggested" class="mt-1 text-xs text-primary">Sugerido automaticamente</div>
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
                                <button type="button" class="btn btn-outline-danger w-full" @click="removeProcedureCharge(index)">
                                    <icon-trash class="w-4 h-4 mx-auto" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 px-5 py-4 dark:border-slate-700">
                    <button type="button" class="btn btn-outline-dark" @click="closeProcedureChargeModal">Seguir editando</button>
                    <button type="button" class="btn btn-primary" :disabled="form.processing" @click="submitProcedureChargeModal">
                        {{ procedureChargeModalSubmitText }}
                    </button>
                </div>
            </div>
        </div>
            </div>
        </div>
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
</style>
