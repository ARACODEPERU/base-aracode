import { 
    faWheelchair, 
    faKitMedical,
    faUserDoctor,
    faTooth,
    faNotesMedical,
    faCashRegister,
    faFileMedical,
    faCalendarDays,
    faClipboardList,
    faGear,
    faBell,
    faCalendarCheck,
    faCalendarWeek,
    faSliders,
    faRobot
} from "@fortawesome/free-solid-svg-icons";
import menuDental from 'Modules/Dental/Resources/assets/js/Menu.js';

const menuHealth = {
    route: null,
    status: false,
    text: 'Salud',
    icom: faKitMedical,
    // El grupo se muestra si el usuario tiene cualquiera de los permisos de
    // sus accesos; cada acceso filtra con el suyo.
    permissions: [
        'heal_dashboard',
        'heal_pacientes_listado',
        'heal_atenciones_listado',
        'heal_doctores_listado',
        'heal_citas_listado',
        'heal_avisos',
        'heal_google_calendar',
        'heal_actividades_listado',
        'heal_configuracion',
        'heal_odontology',
    ],
    items: [
        // Sección: atención al paciente.
        {
            section: true,
            text: 'Atención',
            permissions: ['heal_pacientes_listado', 'heal_atenciones_listado'],
        },
        {
            route: route('heal_patients_list'),
            status: false,
            text: 'Pacientes',
            icom: faWheelchair,
            permissions: 'heal_pacientes_listado',
        },
        {
            route: route('heal_attentions_list'),
            status: false,
            text: 'Atenciones',
            icom: faNotesMedical,
            permissions: 'heal_atenciones_listado',
        },
        {
            route: route('heal_clinical_records_list'),
            status: false,
            text: 'Historias Clínicas',
            icom: faFileMedical,
            permissions: 'heal_pacientes_listado',
        },
        menuDental,

        // Sección: agenda y citas.
        {
            section: true,
            text: 'Agenda',
            permissions: ['heal_citas_listado', 'heal_avisos', 'heal_google_calendar'],
        },
        {
            route: route('heal_agendas_list'),
            status: false,
            text: 'Agendas',
            icom: faCalendarDays,
            permissions: 'heal_citas_listado',
        },
        {
            route: route('calendar'),
            status: false,
            text: 'Calendario de citas',
            icom: faCalendarWeek,
            permissions: 'heal_citas_listado',
        },
        {
            route: route('heal_appointment_notices'),
            status: false,
            text: 'Avisos',
            icom: faBell,
            permissions: 'heal_avisos',
            info: {
                title: 'Notificaciones a pacientes',
                content: `
                    <p class="text-sm text-gray-500 mb-3">
                        Recordatorios automáticos de citas por SMS.
                    </p>
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li>📲 <span>Aviso antes de la cita: 30 minutos, 1 hora o el tiempo que definas.</span></li>
                        <li>📅 <span>Aviso un día antes, a la hora que elijas.</span></li>
                        <li>✍️ <span>Mensajes editables con variables como {paciente}, {hora_cita} y {nombre_dr}.</span></li>
                    </ul>
                `,
                placement: 'right'
            }
        },
        {
            route: route('heal_google_calendar'),
            status: false,
            text: 'Google Calendar',
            icom: faCalendarCheck,
            permissions: 'heal_google_calendar',
            info: {
                title: 'Sincronización con Google Calendar',
                content: `
                    <p class="text-sm text-gray-500 mb-3">
                        Las citas de la Agenda también se ven en el calendario del consultorio.
                    </p>
                    <ul class="space-y-2 text-sm text-gray-700">
                        <li>📅 <span>Crear, mover o cancelar una cita actualiza el evento en Google.</span></li>
                        <li>🔄 <span>Los eventos creados o editados en Google vuelven a la Agenda.</span></li>
                        <li>📥 <span>Los eventos que no se pueden resolver quedan en la bandeja "Por revisar".</span></li>
                    </ul>
                `,
                placement: 'right'
            }
        },

        // Sección: administración del consultorio.
        {
            section: true,
            text: 'Administración',
            permissions: ['heal_doctores_listado', 'heal_atenciones_listado', 'heal_actividades_listado', 'heal_citas_listado', 'heal_configuracion'],
        },
        {
            route: route('heal_doctors_list'),
            status: false,
            text: 'Doctores',
            icom: faUserDoctor,
            permissions: 'heal_doctores_listado',
        },
        {
            route: route('heal_procedure_charges_list'),
            status: false,
            text: 'Procedimientos/cobros',
            icom: faCashRegister,
            permissions: 'heal_atenciones_listado',
        },
        {
            route: route('heal_activities_list'),
            status: false,
            text: 'Registro de Actividades',
            icom: faClipboardList,
            permissions: 'heal_actividades_listado',
        },
        {
            route: route('heal_parameters'),
            status: false,
            text: 'Parámetros',
            icom: faSliders,
            // Cada doctor ve su enlace de Google Calendar; el admin, el de todos.
            permissions: 'heal_citas_listado',
        },
        {
            route: route('heal_ai_configuration'),
            status: false,
            text: 'Configuración IA',
            icom: faRobot,
            permissions: 'heal_configuracion',
        },
        {
            route: route('heal_settings'),
            status: false,
            text: 'Configuración',
            icom: faGear,
            permissions: 'heal_configuracion',
        },
    ]
    
};
export default menuHealth;
