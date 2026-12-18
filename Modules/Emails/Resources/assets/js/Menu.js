import {
    faEnvelope,
    faPaperPlane,
    faFileInvoiceDollar,
    faFileLines,
    faInbox,
    faSliders,
} from '@fortawesome/free-solid-svg-icons';

/**
 * Menú del módulo Emails.
 *
 * Un módulo con una pantalla principal por pestañas. El permiso emails_module
 * lo tienen los roles de administración.
 */
const menuEmails = {
    status: false,
    text: 'Correos',
    icom: faEnvelope,
    route: 'module',
    permissions: 'emails_module',
    items: [
        {
            route: route('emails_index'),
            status: false,
            text: 'Centro de correo',
            icom: faEnvelope,
            permissions: 'emails_module',
        },
        {
            route: route('emails_index') + '?tab=enviados',
            status: false,
            text: 'Enviados',
            icom: faPaperPlane,
            permissions: 'emails_module',
        },
        {
            route: route('emails_index') + '?tab=facturas',
            status: false,
            text: 'Facturas / Boletas',
            icom: faFileInvoiceDollar,
            permissions: 'emails_module',
        },
        {
            route: route('emails_index') + '?tab=plantillas',
            status: false,
            text: 'Plantillas',
            icom: faFileLines,
            permissions: 'emails_module',
        },
        {
            route: route('emails_index') + '?tab=recibidos',
            status: false,
            text: 'Recibidos (IMAP)',
            icom: faInbox,
            permissions: 'emails_module',
        },
        {
            route: route('emails_index') + '?tab=configuracion',
            status: false,
            text: 'Configuración',
            icom: faSliders,
            permissions: 'emails_module',
        },
    ],
};

export default menuEmails;
