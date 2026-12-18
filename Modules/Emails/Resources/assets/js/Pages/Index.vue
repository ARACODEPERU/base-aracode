<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Navigation from '@/Components/vristo/layout/Navigation.vue';
import ModalLarge from '@/Components/ModalLarge.vue';

/**
 * Módulo Emails: centro de correo.
 *
 * Pestañas: Enviados, Redactar, Facturas/Boletas, Plantillas, Recibidos (IMAP)
 * y Configuración. Todos los avisos salen por window.alertaSistema.
 */
const props = defineProps({
    templates: { type: Array, default: () => [] },
    variableGroups: { type: Array, default: () => [] },
    defaultTestEmail: { type: String, default: '' },
    maxTestPerHour: { type: Number, default: 10 },
    settings: { type: Object, default: () => ({}) },
    protections: { type: Array, default: () => [] },
    contacts: { type: Array, default: () => [] },
    documents: { type: Array, default: () => [] },
    imapConfigured: { type: Boolean, default: false },
});

const tabKeys = ['enviados', 'redactar', 'facturas', 'plantillas', 'recibidos', 'configuracion'];
const tabs = [
    { key: 'enviados', label: 'Enviados' },
    { key: 'redactar', label: 'Redactar' },
    { key: 'facturas', label: 'Envío de Facturas/Boletas' },
    { key: 'plantillas', label: 'Plantillas' },
    { key: 'recibidos', label: 'Recibidos' },
    { key: 'configuracion', label: 'Configuración' },
];

const queryTab = new URLSearchParams(window.location.search).get('tab');
const activeTab = ref(tabKeys.includes(queryTab) ? queryTab : 'enviados');

const alerta = (title, text, icon = 'info', options = {}) => {
    if (typeof window.alertaSistema === 'function') {
        return window.alertaSistema(title, text, icon, options);
    }

    return Promise.resolve({ isConfirmed: true });
};

const apiError = (error) => {
    const errors = error?.response?.data?.errors || {};
    const messages = Object.values(errors).flat();

    return messages[0] || error?.response?.data?.message || 'No se pudo completar la acción.';
};

const notifyError = (error, title = 'No se pudo completar') => {
    alerta(title, apiError(error), 'error');
};

/**
 * Confirmación que espera al backend (patrón Aracodito + Swal del proyecto).
 */
const runConfirm = async (title, text, confirmText, loadingText, request) => {
    const persist = () =>
        new Promise((resolve, reject) => {
            Promise.resolve(request())
                .then((response) => resolve(response?.data?.message || 'Operación completada.'))
                .catch((error) => reject(new Error(apiError(error))));
        });

    const result = await alerta(title, text, 'warning', {
        duration: 0,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Cancelar',
        loadingText,
        showLoaderOnConfirm: true,
        onConfirm: async () => ({ message: await persist(), type: 'success' }),
        preConfirm: () => persist(),
    });

    if (!result?.isConfirmed) {
        return false;
    }

    if (!window.alertaSistema?.enAracodito?.() && result.value) {
        alerta('Listo', String(result.value), 'success');
    }

    return true;
};

/* ------------------------------- Enviados ------------------------------- */

const logs = reactive({ data: [], loading: false, page: 1, last_page: 1, total: 0, retention_days: 90 });
const logFilters = reactive({ search: '', status: '', protected: false, from: '', to: '' });
const logDetail = reactive({ open: false, loading: false, log: null });

const loadLogs = async (page = 1) => {
    logs.loading = true;

    try {
        const { data } = await axios.get(route('emails_logs'), {
            params: { ...logFilters, page, per_page: 20 },
        });

        logs.data = data.data || [];
        logs.page = data.current_page || 1;
        logs.last_page = data.last_page || 1;
        logs.total = data.total || 0;
        logs.retention_days = data.retention_days || 90;
    } catch (error) {
        notifyError(error, 'No se pudo cargar el registro');
        logs.data = [];
    } finally {
        logs.loading = false;
    }
};

const openLog = async (log) => {
    logDetail.open = true;
    logDetail.loading = true;
    logDetail.log = null;

    try {
        const { data } = await axios.get(route('emails_logs_show', log.id));
        logDetail.log = data.log;
    } catch (error) {
        notifyError(error);
        logDetail.open = false;
    } finally {
        logDetail.loading = false;
    }
};

const closeLog = () => {
    logDetail.open = false;
    logDetail.log = null;
};

const toggleProtect = async (log) => {
    try {
        const { data } = await axios.post(route('emails_logs_protect', log.id), {
            protected: !log.is_protected,
        });
        log.is_protected = data.log.is_protected;
        log.protection_reason = data.log.protection_reason || (data.log.is_protected ? 'Protegido manualmente' : '');
        alerta('Protección actualizada', data.message, 'success');

        if (logDetail.log && logDetail.log.id === log.id) {
            logDetail.log.is_protected = log.is_protected;
            logDetail.log.protection_reason = log.protection_reason;
        }
    } catch (error) {
        notifyError(error);
    }
};

const deleteLog = async (log) => {
    const done = await runConfirm(
        'Eliminar correo del registro',
        `Se borrará "${log.subject || '(sin asunto)'}". Los correos protegidos nunca se eliminan.`,
        'Sí, eliminar',
        'Eliminando correo...',
        () => axios.delete(route('emails_logs_destroy', log.id)),
    );

    if (done) {
        if (logDetail.log?.id === log.id) {
            closeLog();
        }
        await loadLogs(logs.page);
    }
};

const protections = ref([...props.protections]);
const protectionForm = reactive({ type: 'email', value: '', note: '', saving: false });

const addProtection = async () => {
    if (protectionForm.saving) return;
    protectionForm.saving = true;

    try {
        const { data } = await axios.post(route('emails_protections_store'), protectionForm);
        protections.value = [data.protection, ...protections.value.filter((p) => p.id !== data.protection.id)];
        protectionForm.value = '';
        protectionForm.note = '';
        alerta('Protección agregada', data.message, 'success');
        await loadLogs(1);
    } catch (error) {
        notifyError(error);
    } finally {
        protectionForm.saving = false;
    }
};

const deleteProtection = async (protection) => {
    const done = await runConfirm(
        'Eliminar protección',
        `Se quitará la regla ${protection.type}: ${protection.value}. Los correos ya marcados manualmente no cambian.`,
        'Sí, eliminar',
        'Eliminando regla...',
        () => axios.delete(route('emails_protections_destroy', protection.id)),
    );

    if (done) {
        protections.value = protections.value.filter((p) => p.id !== protection.id);
        await loadLogs(logs.page);
    }
};

const protectionLabel = (type) => ({ email: 'Correo', domain: 'Dominio', provider: 'Proveedor' }[type] || type);

const attachmentText = (attachment) => {
    const name = attachment?.name || 'adjunto';
    const size = Number(attachment?.size || 0);
    const kb = size > 0 ? ` (${(size / 1024).toFixed(0)} KB)` : '';

    return `${name}${kb}`;
};

/* ------------------------------- Redactar ------------------------------- */

const templateRows = ref([...props.templates]);
const contacts = ref([...props.contacts]);
const compose = reactive({
    to: '',
    contact_id: '',
    template_key: '',
    subject: '',
    body: '',
    variables: {},
    files: [],
    sending: false,
});

const composeTemplate = computed(() => templateRows.value.find((t) => t.key === compose.template_key) || null);

const composeVariables = computed(() => {
    const tpl = composeTemplate.value;

    if (!tpl) return [];

    const loopRoutes = Object.keys(tpl.lists || {});

    return (tpl.variables || []).filter((token) => !loopRoutes.includes(token));
});

const applyComposeTemplate = () => {
    const tpl = composeTemplate.value;
    compose.variables = {};

    if (!tpl) {
        compose.subject = '';
        compose.body = '';
        return;
    }

    compose.subject = tpl.subject || '';
    compose.body = tpl.body || '';

    (tpl.variables || []).forEach((token) => {
        compose.variables[token] = '';
    });
};

const onComposeFiles = (event) => {
    compose.files = Array.from(event.target.files || []);
};

const sendComposed = async () => {
    if (compose.sending) return;
    compose.sending = true;

    try {
        const form = new FormData();
        form.append('to', compose.to);
        form.append('subject', compose.subject);
        form.append('body', compose.body);

        if (compose.template_key) {
            form.append('template_key', compose.template_key);
            form.append('variables', JSON.stringify(compose.variables));
        }

        compose.files.forEach((file) => form.append('files[]', file));

        const { data } = await axios.post(route('emails_compose'), form);
        alerta('Correo enviado', data.message, 'success');
    } catch (error) {
        notifyError(error, 'No se pudo enviar el correo');
    } finally {
        compose.sending = false;
    }
};

/* --------------------------- Facturas / Boletas ------------------------- */

const documents = ref([...props.documents]);
const invoiceSearch = ref('');
const invoice = reactive({
    document_ids: [],
    contact_id: '',
    email: '',
    name: '',
    company: '',
    save_contact: true,
    sending: false,
});

const documentHasFiles = (doc) =>
    typeof doc?.has_files === 'boolean' ? doc.has_files : Boolean(doc?.has_pdf || doc?.has_xml || doc?.has_cdr);

const filteredDocuments = computed(() => {
    const term = invoiceSearch.value.trim().toLowerCase();

    if (!term) {
        return documents.value;
    }

    return documents.value.filter((doc) =>
        `${doc.tipo} ${doc.serie} ${doc.numero} ${doc.titulo} ${doc.cliente} ${doc.fecha} ${doc.moneda || ''}`.toLowerCase().includes(term),
    );
});

const selectedDocuments = computed(() =>
    documents.value.filter((doc) => invoice.document_ids.includes(doc.id)),
);

const sendInvoiceLabel = computed(() =>
    selectedDocuments.value.length > 1
        ? `Enviar ${selectedDocuments.value.length} comprobantes`
        : 'Enviar factura/boleta',
);

const invoiceXmlWarning = computed(() => {
    const sinXml = selectedDocuments.value.filter(
        (doc) => String(doc.tipo || '').toUpperCase() === 'FACTURA' && !doc.has_xml,
    );

    if (!sinXml.length) {
        return '';
    }

    const labels = sinXml.map((doc) => `${doc.serie}-${doc.numero}`).join(', ');

    return sinXml.length === 1
        ? `La factura ${labels} no tiene el XML disponible.`
        : `Las facturas ${labels} no tienen el XML disponible.`;
});

const isDocumentSelected = (id) => invoice.document_ids.includes(id);

const toggleDocument = (doc) => {
    const index = invoice.document_ids.indexOf(doc.id);

    if (index >= 0) {
        invoice.document_ids.splice(index, 1);
    } else {
        invoice.document_ids.push(doc.id);
    }
};

const clearInvoiceSelection = () => {
    invoice.document_ids = [];
};

const pickContactForInvoice = () => {
    const contact = contacts.value.find((c) => String(c.id) === String(invoice.contact_id));

    if (contact) {
        invoice.email = contact.email;
        invoice.name = contact.name;
        invoice.company = contact.company || '';
    }
};

const pickContactForCompose = () => {
    const contact = contacts.value.find((c) => c.id === compose.contact_id);

    if (contact) {
        compose.to = contact.email;
    }
};

const sendInvoice = async () => {
    if (invoice.sending || !selectedDocuments.value.length) return;
    invoice.sending = true;

    try {
        const cantidad = selectedDocuments.value.length;
        const { data } = await axios.post(route('emails_invoices_send'), {
            document_ids: [...invoice.document_ids],
            contact_id: invoice.contact_id || null,
            email: invoice.email,
            name: invoice.name,
            company: invoice.company,
            save_contact: invoice.save_contact,
        });

        const warnings = data.warnings || [];
        const mensaje = warnings.length ? `${data.message} ${warnings.join(' ')}` : data.message;

        alerta(
            cantidad > 1 ? 'Comprobantes enviados' : 'Comprobante enviado',
            mensaje,
            warnings.length ? 'warning' : 'success',
        );
        invoice.document_ids = [];

        if (invoice.save_contact) {
            const { data: refreshed } = await axios.get(route('emails_contacts_list')).catch(() => ({ data: null }));

            if (refreshed?.contacts) {
                contacts.value = refreshed.contacts;
            }
        }
    } catch (error) {
        notifyError(error, 'No se pudo enviar el comprobante');
    } finally {
        invoice.sending = false;
    }
};

/* ------------------------------ Contactos ------------------------------- */

const contactForm = reactive({ id: null, name: '', email: '', company: '', phone: '', note: '', saving: false });
const contactModal = reactive({ open: false });

const openNewContact = () => {
    Object.assign(contactForm, { id: null, name: '', email: '', company: '', phone: '', note: '' });
    contactModal.open = true;
};

const openEditContact = (contact) => {
    Object.assign(contactForm, {
        id: contact.id,
        name: contact.name,
        email: contact.email,
        company: contact.company || '',
        phone: contact.phone || '',
        note: contact.note || '',
    });
    contactModal.open = true;
};

const closeContactModal = () => {
    contactModal.open = false;
};

const saveContact = async () => {
    if (contactForm.saving) return;
    contactForm.saving = true;

    try {
        const payload = {
            name: contactForm.name,
            email: contactForm.email,
            company: contactForm.company,
            phone: contactForm.phone,
            note: contactForm.note,
        };

        const { data } = contactForm.id
            ? await axios.post(route('emails_contacts_update', contactForm.id), payload)
            : await axios.post(route('emails_contacts_store'), payload);

        const index = contacts.value.findIndex((c) => c.id === data.contact.id);

        if (index >= 0) {
            contacts.value[index] = data.contact;
        } else {
            contacts.value = [...contacts.value, data.contact].sort((a, b) => (a.name || '').localeCompare(b.name || ''));
        }

        alerta('Contacto guardado', data.message, 'success');
        contactModal.open = false;
    } catch (error) {
        notifyError(error, 'No se pudo guardar el contacto');
    } finally {
        contactForm.saving = false;
    }
};

const deleteContact = async (contact) => {
    const done = await runConfirm(
        'Eliminar contacto',
        `Se quitará de la lista a ${contact.name} (${contact.email}).`,
        'Sí, eliminar',
        'Eliminando contacto...',
        () => axios.delete(route('emails_contacts_destroy', contact.id)),
    );

    if (done) {
        contacts.value = contacts.value.filter((c) => c.id !== contact.id);

        if (String(invoice.contact_id) === String(contact.id)) {
            invoice.contact_id = '';
        }
    }
};

/* ------------------------------ Plantillas ------------------------------ */

const templateDrafts = reactive({});

templateRows.value.forEach((template) => {
    templateDrafts[template.key] = {
        subject: template.subject,
        body: template.body,
        active: template.active,
        errors: template.errors || [],
        warnings: template.warnings || [],
        savedSubject: template.subject,
        savedBody: template.body,
        versionsCount: template.versionsCount || 0,
    };
});

const selectedKey = ref(templateRows.value[0]?.key || null);
const templateSearch = ref('');
const bodyField = ref(null);
const gutterInner = ref(null);

/* -------------------------- Números de línea ---------------------------- */

// El contador de líneas y la columna izquierda usan el mismo salto de línea
// para que el número coincida con los avisos del verificador.
const lineCount = computed(() => (currentDraft.value?.body || '').split('\n').length);
const gutterWidth = computed(() => `calc(${Math.max(2, String(lineCount.value).length)}ch + 16px)`);

const syncGutter = (event) => {
    if (gutterInner.value) {
        gutterInner.value.style.transform = `translateY(-${event.target.scrollTop}px)`;
    }
};

const resetEditorScroll = () => {
    nextTick(() => {
        if (bodyField.value) {
            bodyField.value.scrollTop = 0;
        }

        if (gutterInner.value) {
            gutterInner.value.style.transform = 'translateY(0px)';
        }
    });
};

const currentDraft = computed(() => (selectedKey.value ? templateDrafts[selectedKey.value] : null));
const currentMeta = computed(() => templateRows.value.find((t) => t.key === selectedKey.value) || null);

const groupedTemplates = computed(() => {
    const term = templateSearch.value.trim().toLowerCase();
    const map = new Map();

    templateRows.value
        .filter((t) => `${t.name} ${t.moduleLabel} ${t.group} ${t.description}`.toLowerCase().includes(term))
        .forEach((t) => {
            const label = `${t.moduleLabel} · ${t.group || 'General'}`;

            if (!map.has(label)) {
                map.set(label, []);
            }

            map.get(label).push(t);
        });

    return Array.from(map.entries()).map(([group, items]) => ({ group, items }));
});

const hasErrors = computed(() => (currentDraft.value?.errors?.length || 0) > 0);

const preview = reactive({ html: '', subject: '' });
let previewTimer = null;
let previewSequence = 0;

const refreshPreview = async () => {
    if (!currentDraft.value || !selectedKey.value) return;

    const sequence = ++previewSequence;

    try {
        const { data } = await axios.post(route('emails_templates_preview'), {
            key: selectedKey.value,
            subject: currentDraft.value.subject,
            body: currentDraft.value.body,
        });

        if (sequence !== previewSequence) return;

        preview.html = data.html || '';
        preview.subject = data.subject || '';
        currentDraft.value.errors = data.errors || [];
        currentDraft.value.warnings = data.warnings || [];
    } catch (error) {
        if (sequence === previewSequence) {
            preview.html = '';
        }
    }
};

const schedulePreview = () => {
    clearTimeout(previewTimer);
    previewTimer = setTimeout(refreshPreview, 600);
};

watch(selectedKey, () => {
    refreshPreview();
    resetEditorScroll();
    historyState.versions = [];
    historyState.open = false;
});

watch(
    () => [currentDraft.value?.subject, currentDraft.value?.body],
    () => schedulePreview(),
);

const insertAtCursor = (text) => {
    const element = bodyField.value;

    if (!element || !currentDraft.value) {
        if (currentDraft.value) {
            currentDraft.value.body = (currentDraft.value.body || '') + text;
        }
        schedulePreview();
        return;
    }

    const start = element.selectionStart ?? currentDraft.value.body.length;
    const end = element.selectionEnd ?? start;
    currentDraft.value.body = currentDraft.value.body.slice(0, start) + text + currentDraft.value.body.slice(end);

    nextTick(() => {
        element.focus();
        element.selectionStart = element.selectionEnd = start + text.length;
    });
    schedulePreview();
};

const insertToken = (token) => {
    insertAtCursor(`{{${token}}}`);
};

const insertLoop = (routePath, fields = []) => {
    const snippet = [`{{#${routePath}}}`, ...fields.map((f) => `<p>{{${f}}}</p>`), `{{/${routePath}}}`].join('\n');
    insertAtCursor(snippet);
};

const loopLabel = (routePath) => `{{#${routePath}}} … {{/${routePath}}}`;

const templateSaving = ref(false);

const saveTemplate = async () => {
    if (templateSaving.value || hasErrors.value || !currentDraft.value) return;
    templateSaving.value = true;

    try {
        const { data } = await axios.post(route('emails_templates_update'), {
            key: selectedKey.value,
            subject: currentDraft.value.subject,
            body: currentDraft.value.body,
            active: currentDraft.value.active,
        });

        currentDraft.value.savedSubject = currentDraft.value.subject;
        currentDraft.value.savedBody = currentDraft.value.body;
        currentDraft.value.versionsCount += 1;

        const meta = currentMeta.value;
        if (meta) {
            meta.subject = currentDraft.value.subject;
            meta.body = currentDraft.value.body;
            meta.active = currentDraft.value.active;
        }

        alerta('Plantilla guardada', data.message || 'Los próximos correos usarán el contenido guardado.', 'success');
    } catch (error) {
        notifyError(error, 'Revisa la plantilla');
    } finally {
        templateSaving.value = false;
    }
};

const restoreTemplateSafe = async () => {
    let restored = null;

    const done = await runConfirm(
        'Volver al diseño actual',
        'Se reemplaza el asunto y el HTML por los de fábrica. Primero se guarda una versión.',
        'Sí, restaurar',
        'Restaurando plantilla...',
        () => axios.post(route('emails_templates_restore'), { key: selectedKey.value }).then((response) => {
            restored = response.data;
            return response;
        }),
    );

    if (done && restored) {
        currentDraft.value.subject = restored.subject;
        currentDraft.value.body = restored.body;
        currentDraft.value.savedSubject = restored.subject;
        currentDraft.value.savedBody = restored.body;
        await refreshPreview();
    }
};

const historyState = reactive({ open: false, loading: false, versions: [] });

const loadVersions = async () => {
    if (!selectedKey.value) return;
    historyState.loading = true;

    try {
        const { data } = await axios.get(route('emails_templates_versions'), { params: { key: selectedKey.value } });
        historyState.versions = data.versions || [];
    } catch (error) {
        historyState.versions = [];
    } finally {
        historyState.loading = false;
    }
};

const toggleHistory = async () => {
    historyState.open = !historyState.open;

    if (historyState.open) {
        await loadVersions();
    }
};

const restoreVersion = async (version) => {
    let restored = null;

    const done = await runConfirm(
        'Restaurar versión',
        `Se volverá a la versión del ${version.created_at}.`,
        'Sí, restaurar',
        'Restaurando versión...',
        () => axios.post(route('emails_templates_version_restore'), { key: selectedKey.value, version_id: version.id }).then((response) => {
            restored = response.data;
            return response;
        }),
    );

    if (done && restored) {
        currentDraft.value.subject = restored.subject;
        currentDraft.value.body = restored.body;
        await refreshPreview();
        await loadVersions();
    }
};

const testForm = reactive({ email: props.defaultTestEmail, saveFirst: false, sending: false });

const sendTemplateTest = async () => {
    if (testForm.sending || !currentDraft.value) return;

    if (hasErrors.value) {
        alerta('Revisa la plantilla', 'Corrige los errores antes de enviar la prueba.', 'error');
        return;
    }

    testForm.sending = true;

    try {
        const { data } = await axios.post(route('emails_templates_test'), {
            key: selectedKey.value,
            subject: currentDraft.value.subject,
            body: currentDraft.value.body,
            email: testForm.email,
            save_first: testForm.saveFirst,
        });

        alerta('Prueba enviada', data.message, 'success');
    } catch (error) {
        notifyError(error, 'No se pudo enviar la prueba');
    } finally {
        testForm.sending = false;
    }
};

const templateImage = reactive({ file: null, uploading: false, url: '', error: '' });

const onTemplateImagePick = (event) => {
    templateImage.file = event.target.files?.[0] || null;
    templateImage.error = '';
};

const uploadTemplateImage = async () => {
    if (!templateImage.file || templateImage.uploading) return;
    templateImage.uploading = true;
    templateImage.error = '';

    try {
        const form = new FormData();
        form.append('image', templateImage.file);
        const { data } = await axios.post(route('emails_templates_image_upload'), form);
        templateImage.url = data.url || '';
    } catch (error) {
        templateImage.url = '';
        templateImage.error = apiError(error);
    } finally {
        templateImage.uploading = false;
    }
};

const insertTemplateImage = () => {
    if (!templateImage.url) return;
    insertAtCursor(
        `<a href="${templateImage.url}" target="_blank" rel="noopener">`
        + `<img src="${templateImage.url}" alt="" width="320" style="display: block; width: 320px; max-width: 100%; height: auto; border: 0;">`
        + '</a>',
    );
};

/* ------------------------------ Recibidos ------------------------------- */

const imap = reactive({
    loading: false,
    loaded: false,
    configured: props.imapConfigured,
    messages: [],
    error: '',
    detailOpen: false,
    detailLoading: false,
    detail: null,
});

const loadInbox = async () => {
    if (imap.loading) return;
    imap.loading = true;
    imap.error = '';

    try {
        const { data } = await axios.get(route('emails_imap_messages'));
        imap.configured = Boolean(data.configured);
        imap.messages = data.messages || [];
        imap.error = data.error || '';
        imap.loaded = true;
    } catch (error) {
        imap.error = apiError(error);
    } finally {
        imap.loading = false;
    }
};

const openImapMessage = async (uid) => {
    imap.detailOpen = true;
    imap.detailLoading = true;
    imap.detail = null;

    try {
        const { data } = await axios.get(route('emails_imap_message', uid));
        imap.detail = data.message;
    } catch (error) {
        notifyError(error, 'No se pudo abrir el correo');
        imap.detailOpen = false;
    } finally {
        imap.detailLoading = false;
    }
};

const closeImapMessage = () => {
    imap.detailOpen = false;
    imap.detail = null;
};

/* --------------------------- Configuración ------------------------------ */

const settingsForm = reactive({
    mailer: props.settings.mailer || 'smtp',
    host: props.settings.host || '',
    port: props.settings.port || 587,
    encryption: props.settings.encryption || '',
    username: props.settings.username || '',
    password: '',
    from_address: props.settings.from_address || '',
    from_name: props.settings.from_name || '',
    timeout: props.settings.timeout || 15,
    payment_mailer: props.settings.payment_mailer || '',
    payment_host: props.settings.payment_host || '',
    payment_port: props.settings.payment_port || 587,
    payment_encryption: props.settings.payment_encryption || '',
    payment_username: props.settings.payment_username || '',
    payment_password: '',
    payment_from_address: props.settings.payment_from_address || '',
    payment_from_name: props.settings.payment_from_name || '',
    payment_timeout: props.settings.payment_timeout || 15,
    retention_days: props.settings.retention_days || 90,
    imap_enabled: Boolean(props.settings.imap_enabled),
    imap_host: props.settings.imap_host || '',
    imap_port: props.settings.imap_port || 993,
    imap_encryption: props.settings.imap_encryption || 'ssl',
    imap_username: props.settings.imap_username || '',
    imap_password: '',
    imap_folder: props.settings.imap_folder || 'INBOX',
});

const currentSettings = ref({ ...props.settings });
const configSaving = ref(false);
const imapTesting = ref(false);

const saveConfig = async () => {
    if (configSaving.value) return;
    configSaving.value = true;

    try {
        const { data } = await axios.post(route('emails_config_update'), settingsForm);
        currentSettings.value = data.settings;
        settingsForm.payment_mailer = data.settings.payment_mailer || '';
        imap.configured = Boolean(data.settings.imap_enabled && data.settings.imap_host && data.settings.imap_username);
        settingsForm.password = '';
        settingsForm.payment_password = '';
        settingsForm.imap_password = '';
        alerta('Configuración guardada', data.message, 'success');
    } catch (error) {
        notifyError(error, 'No se pudo guardar la configuración');
    } finally {
        configSaving.value = false;
    }
};

const testImap = async () => {
    if (imapTesting.value) return;
    imapTesting.value = true;

    try {
        const { data } = await axios.post(route('emails_imap_test'));
        alerta('Conexión correcta', data.message, 'success');
    } catch (error) {
        notifyError(error, 'IMAP no responde');
    } finally {
        imapTesting.value = false;
    }
};

/* ------------------------------------------------------------------------ */

onMounted(() => {
    loadLogs(1);

    if (activeTab.value === 'plantillas') {
        refreshPreview();
    }

    if (activeTab.value === 'recibidos') {
        loadInbox();
    }
});

watch(activeTab, (tab) => {
    if (tab === 'enviados') {
        loadLogs(logs.page || 1);
    }

    if (tab === 'recibidos' && !imap.loaded) {
        loadInbox();
    }

    if (tab === 'plantillas' && !preview.html) {
        refreshPreview();
    }
});
</script>

<template>
    <AppLayout title="Correo">
        <Head>
            <meta name="aracodito-view" content="new" />
        </Head>

        <div class="mt-5">
            <Navigation :title-module="'Correo'" :route-module="route('emails_index')" :data="[{ title: 'Centro de correo' }]" />

            <div class="mt-4 mb-5 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-xl font-bold text-slate-800 dark:text-white">Centro de correo</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Envía correos, registra lo enviado, administra plantillas y comprueba la bandeja IMAP.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        type="button"
                        class="btn"
                        :class="activeTab === tab.key ? 'btn-primary' : 'btn-outline-primary'"
                        @click="activeTab = tab.key"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <!-- ============================ ENVIADOS ============================ -->
            <div v-if="activeTab === 'enviados'" class="space-y-5">
                <div class="panel">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                        <div class="flex-1">
                            <label class="text-xs font-semibold text-slate-500">Buscar</label>
                            <input v-model="logFilters.search" type="search" class="form-input mt-1 w-full" placeholder="Asunto, destinatario o remitente..." @keyup.enter="loadLogs(1)" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-500">Estado</label>
                            <select v-model="logFilters.status" class="form-select mt-1">
                                <option value="">Todos</option>
                                <option value="enviado">Enviado</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-500">Desde</label>
                            <input v-model="logFilters.from" type="date" class="form-input mt-1" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-500">Hasta</label>
                            <input v-model="logFilters.to" type="date" class="form-input mt-1" />
                        </div>
                        <label class="flex items-center gap-2 pb-2 text-sm">
                            <input v-model="logFilters.protected" type="checkbox" class="form-checkbox" @change="loadLogs(1)" />
                            Solo protegidos
                        </label>
                        <button type="button" class="btn btn-primary" :disabled="logs.loading" @click="loadLogs(1)">Filtrar</button>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">
                        Los correos se conservan {{ logs.retention_days }} días por defecto. Los protegidos por correo, dominio, proveedor o marca manual nunca se eliminan.
                    </p>
                </div>

                <div class="panel">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="font-semibold text-slate-700 dark:text-slate-200">Correos enviados ({{ logs.total }})</h3>
                        <button type="button" class="btn btn-sm btn-outline-primary" :disabled="logs.loading" @click="loadLogs(logs.page)">Actualizar</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table-hover w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase text-slate-400">
                                    <th class="p-2">Fecha</th>
                                    <th class="p-2">Destinatarios</th>
                                    <th class="p-2">Asunto</th>
                                    <th class="p-2">Adjuntos</th>
                                    <th class="p-2">Protección</th>
                                    <th class="p-2 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="logs.loading">
                                    <td colspan="6" class="p-4 text-center text-slate-500">Cargando...</td>
                                </tr>
                                <tr v-else-if="!logs.data.length">
                                    <td colspan="6" class="p-4 text-center text-slate-500">No hay correos registrados con estos filtros.</td>
                                </tr>
                                <tr v-for="log in logs.data" :key="log.id" class="border-t border-slate-100 dark:border-slate-700">
                                    <td class="whitespace-nowrap p-2 text-xs text-slate-500">{{ log.sent_at }}</td>
                                    <td class="max-w-[220px] truncate p-2" :title="log.to.join(', ')">{{ log.to.join(', ') || '—' }}</td>
                                    <td class="max-w-[280px] p-2">
                                        <button type="button" class="text-left font-medium text-primary hover:underline" @click="openLog(log)">
                                            {{ log.subject || '(Sin asunto)' }}
                                        </button>
                                    </td>
                                    <td class="p-2 text-xs text-slate-500">{{ log.attachments?.length || 0 }}</td>
                                    <td class="p-2">
                                        <span v-if="log.is_protected" class="badge bg-warning" :title="log.protection_reason">Protegido</span>
                                        <span v-else class="badge bg-secondary">Normal</span>
                                    </td>
                                    <td class="whitespace-nowrap p-2 text-right">
                                        <button type="button" class="btn btn-sm btn-outline-primary mr-1" @click="openLog(log)">Ver</button>
                                        <button type="button" class="btn btn-sm mr-1" :class="log.is_protected ? 'btn-outline-warning' : 'btn-outline-success'" @click="toggleProtect(log)">
                                            {{ log.is_protected ? 'Quitar protección' : 'Proteger' }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" @click="deleteLog(log)">Eliminar</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 flex items-center justify-between text-sm">
                        <span class="text-slate-500">Página {{ logs.page }} de {{ logs.last_page }}</span>
                        <div class="flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" :disabled="logs.loading || logs.page <= 1" @click="loadLogs(logs.page - 1)">Anterior</button>
                            <button type="button" class="btn btn-sm btn-outline-primary" :disabled="logs.loading || logs.page >= logs.last_page" @click="loadLogs(logs.page + 1)">Siguiente</button>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <h3 class="font-semibold text-slate-700 dark:text-slate-200">Reglas para no eliminar correos</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Agrega correos, dominios o proveedores (servidor SMTP) que nunca deben borrarse al cumplirse el plazo.
                    </p>
                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-4">
                        <select v-model="protectionForm.type" class="form-select">
                            <option value="email">Correo electrónico</option>
                            <option value="domain">Dominio</option>
                            <option value="provider">Proveedor / servidor</option>
                        </select>
                        <input v-model="protectionForm.value" type="text" class="form-input sm:col-span-2" :placeholder="protectionForm.type === 'email' ? 'cliente@empresa.com' : (protectionForm.type === 'domain' ? 'empresa.com' : 'smtp.gmail.com')" />
                        <button type="button" class="btn btn-primary" :disabled="protectionForm.saving || !protectionForm.value.trim()" @click="addProtection">Agregar regla</button>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <span v-if="!protections.length" class="text-sm text-slate-500">Todavía no hay reglas de protección.</span>
                        <span v-for="protection in protections" :key="protection.id" class="inline-flex items-center gap-2 rounded-full border border-slate-200 px-3 py-1 text-xs dark:border-slate-700">
                            <strong>{{ protectionLabel(protection.type) }}:</strong> {{ protection.value }}
                            <button type="button" class="text-danger" title="Quitar regla" @click="deleteProtection(protection)">✕</button>
                        </span>
                    </div>
                </div>
            </div>

            <!-- ============================ REDACTAR ============================ -->
            <div v-if="activeTab === 'redactar'" class="space-y-5">
                <div class="panel">
                    <h3 class="font-semibold text-slate-700 dark:text-slate-200">Redactar correo</h3>
                    <p class="mt-1 text-xs text-slate-500">Usa una plantilla del sistema o escribe tu propio HTML. Puedes cambiar las variables y adjuntar archivos.</p>

                    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold">Destinatario</label>
                            <input v-model="compose.to" type="email" class="form-input mt-1 w-full" placeholder="correo@ejemplo.com" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Elegir contacto</label>
                            <select v-model="compose.contact_id" class="form-select mt-1 w-full" @change="pickContactForCompose">
                                <option value="">— Escribir correo manualmente —</option>
                                <option v-for="c in contacts" :key="c.id" :value="c.id">{{ c.name }} — {{ c.company || 'Sin empresa' }} ({{ c.email }})</option>
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label class="text-sm font-semibold">Plantilla</label>
                            <select v-model="compose.template_key" class="form-select mt-1 w-full" @change="applyComposeTemplate">
                                <option value="">— HTML libre —</option>
                                <option v-for="t in templateRows" :key="t.key" :value="t.key">{{ t.moduleLabel }} · {{ t.group }} · {{ t.name }}</option>
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label class="text-sm font-semibold">Asunto</label>
                            <input v-model="compose.subject" type="text" maxlength="255" class="form-input mt-1 w-full" />
                        </div>
                    </div>

                    <div v-if="compose.template_key && composeVariables.length" class="mt-4 rounded-md border border-slate-200 p-3 dark:border-slate-700">
                        <p class="text-sm font-semibold">Variables de la plantilla</p>
                        <p class="mt-1 text-xs text-slate-500">Ejemplo: alumno.nombre. Déjalas vacías para usar el dato original cuando corresponda; aquí se reemplazan en el HTML antes de enviar.</p>
                        <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div v-for="token in composeVariables" :key="token">
                                <label class="text-xs font-semibold text-slate-500">{{ token }}</label>
                                <input v-model="compose.variables[token]" type="text" class="form-input mt-1 w-full" />
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="text-sm font-semibold">HTML del correo</label>
                        <textarea v-model="compose.body" rows="14" class="form-textarea mt-1 w-full font-mono text-xs"></textarea>
                    </div>

                    <div class="mt-4">
                        <label class="text-sm font-semibold">Adjuntos (máximo 10 MB por archivo)</label>
                        <input type="file" multiple class="form-input mt-1 w-full" @change="onComposeFiles" />
                        <p v-if="compose.files.length" class="mt-1 text-xs text-slate-500">
                            Archivos elegidos: {{ compose.files.map((f) => f.name).join(', ') }}
                        </p>
                    </div>

                    <div class="mt-4">
                        <button type="button" class="btn btn-primary" :disabled="compose.sending" @click="sendComposed">
                            {{ compose.sending ? 'Enviando...' : 'Enviar correo' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- ======================= FACTURAS / BOLETAS ======================= -->
            <div v-if="activeTab === 'facturas'" class="space-y-5">
                <div class="panel">
                    <h3 class="font-semibold text-slate-700 dark:text-slate-200">Envío de Facturas/Boletas</h3>
                    <p class="mt-1 text-xs text-slate-500">Elige uno o varios comprobantes y un contacto de la lista, o escribe un correo nuevo con el nombre del dueño y su empresa. Se adjuntan los archivos disponibles: PDF, XML y CDR.</p>

                    <div class="mt-4">
                        <div class="flex flex-col gap-2 lg:flex-row lg:items-end lg:justify-between">
                            <div>
                                <label class="text-sm font-semibold">Comprobantes</label>
                                <p class="mt-1 text-xs text-slate-500">Marca uno o varios. Los comprobantes sin archivos disponibles también se pueden enviar.</p>
                            </div>
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <input v-model="invoiceSearch" type="search" class="form-input w-full sm:w-64" placeholder="Buscar serie, número, cliente o fecha..." />
                                <button type="button" class="btn btn-sm btn-outline-primary shrink-0" :disabled="!selectedDocuments.length" @click="clearInvoiceSelection">
                                    Limpiar selección
                                </button>
                            </div>
                        </div>

                        <div class="mt-2 max-h-[320px] overflow-auto overscroll-contain rounded-md border border-slate-200 dark:border-slate-700">
                            <table class="w-full text-sm">
                                <thead class="sticky top-0 z-10 bg-white text-left text-xs uppercase text-slate-400 dark:bg-slate-800">
                                    <tr>
                                        <th class="w-10 p-2"><span class="sr-only">Elegir</span></th>
                                        <th class="p-2">Comprobante</th>
                                        <th class="hidden p-2 md:table-cell">Cliente</th>
                                        <th class="hidden whitespace-nowrap p-2 sm:table-cell">Fecha de emisión</th>
                                        <th class="hidden p-2 text-right md:table-cell">Total</th>
                                        <th class="hidden whitespace-nowrap p-2 md:table-cell">Moneda</th>
                                        <th class="p-2">Adjuntos</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="!filteredDocuments.length">
                                        <td colspan="7" class="p-4 text-center text-slate-500">
                                            {{ documents.length ? 'No hay comprobantes con esa búsqueda.' : 'Aún no hay facturas ni boletas con archivos disponibles.' }}
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="doc in filteredDocuments"
                                        :key="doc.id"
                                        class="cursor-pointer border-t border-slate-100 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-700/40"
                                        :class="isDocumentSelected(doc.id) ? 'bg-primary/5' : ''"
                                        @click="toggleDocument(doc)"
                                    >
                                        <td class="p-2 align-top">
                                            <input
                                                type="checkbox"
                                                class="form-checkbox mt-0.5"
                                                :checked="isDocumentSelected(doc.id)"
                                                :aria-label="`Seleccionar ${doc.tipo} ${doc.serie}-${doc.numero}`"
                                                @click.stop
                                                @change="toggleDocument(doc)"
                                            />
                                        </td>
                                        <td class="p-2 align-top">
                                            <p class="font-medium">{{ doc.tipo }} {{ doc.serie }}-{{ doc.numero }}</p>
                                            <p class="break-all text-xs text-slate-500">{{ doc.titulo }}</p>
                                            <p class="mt-1 text-xs text-slate-500 md:hidden">
                                                {{ doc.cliente || 'Sin cliente' }} · {{ doc.moneda_simbolo || 'S/' }} {{ doc.total }}<span v-if="doc.fecha"> · {{ doc.fecha }}</span>
                                            </p>
                                        </td>
                                        <td class="hidden p-2 align-top text-xs md:table-cell">{{ doc.cliente || 'Sin cliente' }}</td>
                                        <td class="hidden whitespace-nowrap p-2 align-top text-xs text-slate-500 sm:table-cell">{{ doc.fecha || '—' }}</td>
                                        <td class="hidden whitespace-nowrap p-2 align-top text-right font-medium md:table-cell">{{ doc.moneda_simbolo || 'S/' }} {{ doc.total }}</td>
                                        <td class="hidden whitespace-nowrap p-2 align-top md:table-cell">
                                            <span v-if="doc.moneda === 'USD'" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">$ USD</span>
                                            <span v-else class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">S/ PEN</span>
                                        </td>
                                        <td class="p-2 align-top">
                                            <span class="inline-flex flex-wrap gap-1">
                                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase" :class="doc.has_pdf ? 'bg-success/15 text-success' : 'bg-slate-100 text-slate-400 dark:bg-slate-700'">PDF</span>
                                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase" :class="doc.has_xml ? 'bg-success/15 text-success' : 'bg-slate-100 text-slate-400 dark:bg-slate-700'">XML</span>
                                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase" :class="doc.has_cdr ? 'bg-success/15 text-success' : 'bg-slate-100 text-slate-400 dark:bg-slate-700'">CDR</span>
                                            </span>
                                            <span v-if="!documentHasFiles(doc)" class="mt-1 block text-[10px] text-slate-500">Sin archivos</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p class="mt-2 text-xs text-slate-500">
                            <span v-if="selectedDocuments.length">Seleccionados: <strong>{{ selectedDocuments.length }}</strong>.</span>
                            <span v-else>Ningún comprobante seleccionado.</span>
                        </p>

                        <div v-if="invoiceXmlWarning" class="mt-2 flex items-start gap-2 rounded-md border border-warning/30 bg-warning/10 p-2 text-xs text-warning">
                            <span aria-hidden="true">⚠</span>
                            <p>
                                <strong>Aviso:</strong> {{ invoiceXmlWarning }} Puedes enviar igual; se adjuntarán solo los archivos disponibles.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div>
                            <label class="text-sm font-semibold">Contacto con nombre y empresa</label>
                            <select v-model="invoice.contact_id" class="form-select mt-1 w-full" @change="pickContactForInvoice">
                                <option value="">— Escribir correo manualmente —</option>
                                <option v-for="c in contacts" :key="c.id" :value="c.id">{{ c.name }} — {{ c.company || 'Sin empresa' }} ({{ c.email }})</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Correo destinatario</label>
                            <input v-model="invoice.email" type="email" class="form-input mt-1 w-full" placeholder="correo@empresa.com" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Nombre del dueño del correo</label>
                            <input v-model="invoice.name" type="text" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Empresa que representa</label>
                            <input v-model="invoice.company" type="text" class="form-input mt-1 w-full" />
                        </div>
                        <div class="flex items-end">
                            <label class="flex items-center gap-2 text-sm">
                                <input v-model="invoice.save_contact" type="checkbox" class="form-checkbox" />
                                Guardar como contacto si es nuevo
                            </label>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="button" class="btn btn-primary" :disabled="invoice.sending || !selectedDocuments.length || !invoice.email" @click="sendInvoice">
                            {{ invoice.sending ? 'Enviando...' : sendInvoiceLabel }}
                        </button>
                    </div>
                </div>

                <div class="panel">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="font-semibold text-slate-700 dark:text-slate-200">Lista de contactos</h3>
                        <button type="button" class="btn btn-sm btn-primary" @click="openNewContact">Agregar contacto</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table-hover w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase text-slate-400">
                                    <th class="p-2">Nombre del dueño</th>
                                    <th class="p-2">Empresa</th>
                                    <th class="p-2">Correo</th>
                                    <th class="p-2">Teléfono</th>
                                    <th class="p-2 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!contacts.length">
                                    <td colspan="5" class="p-4 text-center text-slate-500">Aún no hay contactos registrados.</td>
                                </tr>
                                <tr v-for="c in contacts" :key="c.id" class="border-t border-slate-100 dark:border-slate-700">
                                    <td class="p-2 font-medium">{{ c.name }}</td>
                                    <td class="p-2">{{ c.company || '—' }}</td>
                                    <td class="p-2">{{ c.email }}</td>
                                    <td class="p-2">{{ c.phone || '—' }}</td>
                                    <td class="whitespace-nowrap p-2 text-right">
                                        <button type="button" class="btn btn-sm btn-outline-primary mr-1" @click="openEditContact(c)">Editar</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" @click="deleteContact(c)">Eliminar</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ============================ PLANTILLAS =========================== -->
            <div v-if="activeTab === 'plantillas'" class="space-y-5">
                <div class="grid grid-cols-1 gap-6 xl:h-[calc(100vh-350px)] xl:min-h-[420px] xl:grid-cols-12">
                    <div class="xl:col-span-3 xl:h-full xl:min-h-0">
                        <div class="panel flex h-full min-h-0 flex-col overflow-hidden">
                            <input v-model="templateSearch" type="search" class="form-input w-full shrink-0" placeholder="Buscar plantilla..." />
                            <div class="mt-4 max-h-[60vh] min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain pr-1 xl:max-h-none">
                                <div v-for="group in groupedTemplates" :key="group.group">
                                    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">{{ group.group }}</p>
                                    <button
                                        v-for="tpl in group.items"
                                        :key="tpl.key"
                                        type="button"
                                        class="mb-1 w-full rounded-md border px-3 py-2 text-left text-sm"
                                        :class="tpl.key === selectedKey ? 'border-primary bg-primary/10 font-semibold text-primary' : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                                        @click="selectedKey = tpl.key"
                                    >
                                        {{ tpl.name }}
                                        <span v-if="templateDrafts[tpl.key]?.errors?.length" class="ml-1 badge bg-danger">error</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="xl:col-span-5 xl:h-full xl:min-h-0">
                        <div v-if="currentDraft && currentMeta" class="panel h-full min-h-0 overflow-y-auto overscroll-contain">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ currentMeta.moduleLabel }} · {{ currentMeta.group }}</p>
                            <h3 class="mt-1 text-lg font-bold text-slate-800 dark:text-white">{{ currentMeta.name }}</h3>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ currentMeta.description }}</p>

                            <label class="mt-4 block text-sm font-semibold">Asunto</label>
                            <input v-model="currentDraft.subject" type="text" maxlength="255" class="form-input mt-1 w-full" />

                            <div class="mt-4 flex items-center justify-between">
                                <label class="text-sm font-semibold">HTML del correo</label>
                                <label class="flex items-center gap-2 text-sm">
                                    <input v-model="currentDraft.active" type="checkbox" class="form-checkbox" />
                                    Activa
                                </label>
                            </div>
                            <div class="mt-1 flex h-[380px] max-h-[65vh] overflow-hidden rounded-md border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                                <div
                                    class="h-full shrink-0 select-none overflow-hidden border-r border-slate-200 bg-slate-50 text-right text-slate-400 dark:border-slate-700 dark:bg-slate-800"
                                    :style="{
                                        width: gutterWidth,
                                        padding: '8px 6px',
                                        fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
                                        fontSize: '12px',
                                        lineHeight: '20px',
                                    }"
                                    aria-hidden="true"
                                >
                                    <div ref="gutterInner">
                                        <div v-for="n in lineCount" :key="n">{{ n }}</div>
                                    </div>
                                </div>
                                <textarea
                                    ref="bodyField"
                                    v-model="currentDraft.body"
                                    rows="18"
                                    wrap="off"
                                    spellcheck="false"
                                    aria-label="HTML del correo"
                                    class="form-textarea h-full min-h-0 w-full flex-1 overflow-auto overscroll-contain"
                                    :style="{
                                        padding: '8px',
                                        border: '0',
                                        borderRadius: '0',
                                        fontFamily: 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace',
                                        fontSize: '12px',
                                        lineHeight: '20px',
                                    }"
                                    @scroll="syncGutter"
                                ></textarea>
                            </div>

                            <div v-if="currentMeta.lists && Object.keys(currentMeta.lists).length" class="mt-4">
                                <p class="text-sm font-semibold">Listas repetibles</p>
                                <div v-for="(fields, routePath) in currentMeta.lists" :key="routePath" class="mt-2 rounded border border-slate-200 p-2 dark:border-slate-600">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <code class="text-xs font-bold text-slate-600 dark:text-slate-300">{{ loopLabel(routePath) }}</code>
                                        <button type="button" class="btn btn-sm btn-outline-primary" @click="insertLoop(routePath, fields)">Insertar bloque</button>
                                        <button v-for="field in fields" :key="field" type="button" class="rounded border border-slate-200 px-2 py-1 text-xs" @click="insertToken(field)">{{ field }}</button>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <p class="text-sm font-semibold">Variables permitidas</p>
                                <div v-for="group in variableGroups" :key="group.group" class="mt-2">
                                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ group.label }}</p>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <button
                                            v-for="field in group.fields"
                                            :key="field.key"
                                            type="button"
                                            class="rounded border border-slate-200 px-2 py-1 text-xs text-slate-600 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-300"
                                            :disabled="!currentMeta.variables.includes(`${group.group}.${field.key}`)"
                                            :class="{ 'cursor-not-allowed opacity-40': !currentMeta.variables.includes(`${group.group}.${field.key}`) }"
                                            @click="insertToken(`${group.group}.${field.key}`)"
                                        >
                                            {{ group.group }}.{{ field.key }}
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 rounded-md border border-slate-200 p-3 dark:border-slate-700">
                                <p class="text-sm font-semibold">Imágenes</p>
                                <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="form-input w-full text-xs" @change="onTemplateImagePick" />
                                    <button type="button" class="btn btn-sm btn-outline-primary" :disabled="!templateImage.file || templateImage.uploading" @click="uploadTemplateImage">
                                        {{ templateImage.uploading ? 'Subiendo...' : 'Subir imagen' }}
                                    </button>
                                </div>
                                <p v-if="templateImage.error" class="mt-1 text-xs text-danger">{{ templateImage.error }}</p>
                                <div v-if="templateImage.url" class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <input :value="templateImage.url" type="text" readonly class="form-input w-full text-xs" />
                                    <button type="button" class="btn btn-sm btn-primary" @click="insertTemplateImage">Insertar</button>
                                </div>
                            </div>

                            <div v-if="currentDraft.errors.length" class="mt-4 rounded-md border border-danger/30 bg-danger/10 p-3">
                                <p class="text-sm font-bold text-danger">Errores que impiden guardar</p>
                                <ul class="mt-1 list-disc pl-5 text-xs text-danger">
                                    <li v-for="(error, index) in currentDraft.errors" :key="index">
                                        <span v-if="error.line">Línea {{ error.line }}: </span>{{ error.message }}
                                    </li>
                                </ul>
                            </div>

                            <div v-if="currentDraft.warnings.length" class="mt-3 rounded-md border border-warning/30 bg-warning/10 p-3">
                                <p class="text-sm font-bold text-warning">Avisos</p>
                                <ul class="mt-1 list-disc pl-5 text-xs text-warning">
                                    <li v-for="(warning, index) in currentDraft.warnings" :key="index">
                                        <span v-if="warning.line">Línea {{ warning.line }}: </span>{{ warning.message }}
                                    </li>
                                </ul>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <button type="button" class="btn btn-primary" :disabled="templateSaving || hasErrors" @click="saveTemplate">
                                    {{ templateSaving ? 'Guardando...' : 'Guardar plantilla' }}
                                </button>
                                <button type="button" class="btn btn-outline-danger" @click="restoreTemplateSafe">Restaurar diseño actual</button>
                                <button type="button" class="btn btn-outline-primary" @click="toggleHistory">Historial ({{ currentDraft.versionsCount }})</button>
                            </div>

                            <div v-if="historyState.open" class="mt-4 rounded-md border border-slate-200 p-3 dark:border-slate-700">
                                <p v-if="historyState.loading" class="text-sm text-slate-500">Cargando...</p>
                                <p v-else-if="!historyState.versions.length" class="text-sm text-slate-500">Todavía no hay cambios guardados.</p>
                                <div v-for="version in historyState.versions" :key="version.id" class="flex items-center justify-between border-b border-slate-100 py-2 text-sm last:border-0 dark:border-slate-700">
                                    <div>
                                        <p class="font-medium">{{ version.created_at }}</p>
                                        <p class="text-xs text-slate-500">{{ version.note }}</p>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="restoreVersion(version)">Restaurar</button>
                                </div>
                            </div>

                            <div class="mt-6 rounded-md border border-slate-200 p-3 dark:border-slate-700">
                                <p class="text-sm font-bold">Enviar correo de prueba</p>
                                <p class="mt-1 text-xs text-slate-500">Máximo {{ maxTestPerHour }} por hora. Los adjuntos de prueba son de relleno.</p>
                                <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                                    <input v-model="testForm.email" type="email" class="form-input w-full" placeholder="correo@ejemplo.com" />
                                    <button type="button" class="btn btn-success shrink-0" :disabled="testForm.sending || hasErrors" @click="sendTemplateTest">
                                        {{ testForm.sending ? 'Enviando...' : 'Enviar prueba' }}
                                    </button>
                                </div>
                                <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                    <input v-model="testForm.saveFirst" type="checkbox" class="form-checkbox" />
                                    Guardar antes de enviar
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="xl:col-span-4 xl:h-full xl:min-h-0">
                        <div class="panel flex h-full min-h-0 flex-col overflow-hidden">
                            <p class="shrink-0 text-xs font-bold uppercase tracking-wide text-slate-400">Vista previa con datos de prueba</p>
                            <p class="mt-1 shrink-0 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ preview.subject }}</p>
                            <div class="mt-2 flex min-h-0 flex-1 items-center justify-center overflow-hidden overscroll-contain rounded-md border border-slate-200 bg-slate-50 p-2 dark:border-slate-700 dark:bg-slate-800">
                                <iframe :srcdoc="preview.html" sandbox="allow-same-origin" class="block h-[70vh] w-full rounded-sm bg-white xl:h-full xl:min-h-0" title="Vista previa del correo"></iframe>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================ RECIBIDOS =========================== -->
            <div v-if="activeTab === 'recibidos'" class="space-y-5">
                <div v-if="!currentSettings.imap_enabled && !imap.configured" class="panel">
                    <h3 class="font-semibold text-slate-700 dark:text-slate-200">Recibidos (IMAP)</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        IMAP no está configurado, así que no se usa. Si quieres leer correos aquí, activa IMAP en la pestaña Configuración.
                    </p>
                    <button type="button" class="btn btn-primary mt-3" @click="activeTab = 'configuracion'">Ir a Configuración</button>
                </div>
                <div v-else class="panel">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-700 dark:text-slate-200">Bandeja de entrada</h3>
                            <p class="mt-1 text-xs text-slate-500">Carpeta {{ currentSettings.imap_folder || 'INBOX' }}. Se muestran los últimos 40 correos.</p>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" :disabled="imap.loading" @click="loadInbox">
                            {{ imap.loading ? 'Cargando...' : 'Actualizar' }}
                        </button>
                    </div>

                    <p v-if="imap.error" class="mt-3 rounded-md border border-danger/30 bg-danger/10 p-3 text-sm text-danger">{{ imap.error }}</p>

                    <div class="table-responsive mt-3">
                        <table class="table-hover w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase text-slate-400">
                                    <th class="p-2">De</th>
                                    <th class="p-2">Asunto</th>
                                    <th class="p-2">Fecha</th>
                                    <th class="p-2">Adjuntos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="imap.loading">
                                    <td colspan="4" class="p-4 text-center text-slate-500">Conectando con IMAP...</td>
                                </tr>
                                <tr v-else-if="!imap.messages.length">
                                    <td colspan="4" class="p-4 text-center text-slate-500">No hay correos para mostrar.</td>
                                </tr>
                                <tr v-for="msg in imap.messages" :key="msg.uid" class="cursor-pointer border-t border-slate-100 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" @click="openImapMessage(msg.uid)">
                                    <td class="max-w-[200px] truncate p-2" :title="msg.from">{{ msg.from }}</td>
                                    <td class="max-w-[360px] p-2">
                                        <p class="font-medium text-slate-700 dark:text-slate-200">{{ msg.subject }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ msg.preview }}</p>
                                    </td>
                                    <td class="whitespace-nowrap p-2 text-xs text-slate-500">{{ msg.date }}</td>
                                    <td class="p-2 text-xs text-slate-500">{{ msg.attachments?.length || 0 }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- =========================== CONFIGURACIÓN ========================= -->
            <div v-if="activeTab === 'configuracion'" class="space-y-5">
                <div class="panel">
                    <h3 class="font-semibold text-slate-700 dark:text-slate-200">Envío de correos (SMTP)</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Cuenta principal de envío. Al guardar, el módulo la aplica a todos los correos del sistema, excepto a los comprobantes de pago que tengan configurada la cuenta de abajo.
                        La contraseña solo se reemplaza si escribes una nueva.
                    </p>
                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="text-sm font-semibold">Mailer</label>
                            <select v-model="settingsForm.mailer" class="form-select mt-1 w-full">
                                <option value="smtp">SMTP</option>
                                <option value="sendmail">Sendmail</option>
                                <option value="log">Log</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Servidor (host)</label>
                            <input v-model="settingsForm.host" type="text" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Puerto</label>
                            <input v-model.number="settingsForm.port" type="number" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Cifrado</label>
                            <select v-model="settingsForm.encryption" class="form-select mt-1 w-full">
                                <option value="">Ninguno</option>
                                <option value="tls">TLS (STARTTLS)</option>
                                <option value="ssl">SSL</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Usuario</label>
                            <input v-model="settingsForm.username" type="text" class="form-input mt-1 w-full" autocomplete="off" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Contraseña</label>
                            <input v-model="settingsForm.password" type="password" class="form-input mt-1 w-full" :placeholder="currentSettings.password_set ? '•••••••• (configurada)' : 'Sin contraseña'" autocomplete="new-password" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Correo remitente</label>
                            <input v-model="settingsForm.from_address" type="email" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Nombre remitente</label>
                            <input v-model="settingsForm.from_name" type="text" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Tiempo de espera (s)</label>
                            <input v-model.number="settingsForm.timeout" type="number" min="1" max="120" class="form-input mt-1 w-full" />
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="font-semibold text-slate-700 dark:text-slate-200">Correo para envío de comprobantes de pago</h3>
                            <p class="mt-1 text-xs text-slate-500">
                                Esta cuenta envía las facturas, boletas y comprobantes de pago en todo el sistema (Facturas/Boletas, comprobante electrónico del alumno e inscripciones con comprobante).
                                La cuenta principal sigue enviando todos los demás correos. Si dejas todos los campos en blanco, los comprobantes usan la cuenta principal.
                            </p>
                        </div>
                        <span class="badge" :class="currentSettings.payment_configured ? 'bg-success' : 'bg-secondary'">
                            {{ currentSettings.payment_configured ? 'Cuenta propia activa' : 'Usando cuenta principal' }}
                        </span>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="text-sm font-semibold">Mailer</label>
                            <select v-model="settingsForm.payment_mailer" class="form-select mt-1 w-full">
                                <option value="">Igual que la cuenta principal</option>
                                <option value="smtp">SMTP</option>
                                <option value="sendmail">Sendmail</option>
                                <option value="log">Log</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Servidor (host)</label>
                            <input v-model="settingsForm.payment_host" type="text" class="form-input mt-1 w-full" placeholder="Igual que la cuenta principal" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Puerto</label>
                            <input v-model.number="settingsForm.payment_port" type="number" class="form-input mt-1 w-full" placeholder="587" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Cifrado</label>
                            <select v-model="settingsForm.payment_encryption" class="form-select mt-1 w-full">
                                <option value="">Ninguno</option>
                                <option value="tls">TLS (STARTTLS)</option>
                                <option value="ssl">SSL</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Usuario</label>
                            <input v-model="settingsForm.payment_username" type="text" class="form-input mt-1 w-full" placeholder="Igual que la cuenta principal" autocomplete="off" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Contraseña</label>
                            <input v-model="settingsForm.payment_password" type="password" class="form-input mt-1 w-full" :placeholder="currentSettings.payment_password_set ? '•••••••• (configurada)' : 'Sin contraseña'" autocomplete="new-password" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Correo remitente</label>
                            <input v-model="settingsForm.payment_from_address" type="email" class="form-input mt-1 w-full" placeholder="Igual que la cuenta principal" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Nombre remitente</label>
                            <input v-model="settingsForm.payment_from_name" type="text" class="form-input mt-1 w-full" placeholder="Igual que la cuenta principal" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Tiempo de espera (s)</label>
                            <input v-model.number="settingsForm.payment_timeout" type="number" min="1" max="120" class="form-input mt-1 w-full" />
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">
                        La contraseña de esta cuenta solo se reemplaza si escribes una nueva. Si dejas todos los campos en blanco, se usa el correo principal.
                    </p>
                </div>

                <div class="panel">
                    <h3 class="font-semibold text-slate-700 dark:text-slate-200">Retención del registro</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Los correos enviados se eliminan automáticamente al superar este plazo (por defecto 3 meses = 90 días).
                        Los protegidos por correo, dominio, proveedor o marca manual nunca se borran.
                    </p>
                    <div class="mt-3 max-w-xs">
                        <label class="text-sm font-semibold">Días de retención</label>
                        <input v-model.number="settingsForm.retention_days" type="number" min="1" max="3650" class="form-input mt-1 w-full" />
                    </div>
                </div>

                <div class="panel">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-700 dark:text-slate-200">Recepción de correos (IMAP)</h3>
                            <p class="mt-1 text-xs text-slate-500">Opcional. Si no lo activas, la pestaña Recibidos no se usa.</p>
                        </div>
                        <label class="flex items-center gap-2 text-sm font-semibold">
                            <input v-model="settingsForm.imap_enabled" type="checkbox" class="form-checkbox" />
                            Activar IMAP
                        </label>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div>
                            <label class="text-sm font-semibold">Servidor IMAP</label>
                            <input v-model="settingsForm.imap_host" type="text" class="form-input mt-1 w-full" placeholder="imap.gmail.com" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Puerto</label>
                            <input v-model.number="settingsForm.imap_port" type="number" class="form-input mt-1 w-full" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Cifrado</label>
                            <select v-model="settingsForm.imap_encryption" class="form-select mt-1 w-full">
                                <option value="ssl">SSL</option>
                                <option value="starttls">STARTTLS</option>
                                <option value="none">Ninguno</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Usuario IMAP</label>
                            <input v-model="settingsForm.imap_username" type="text" class="form-input mt-1 w-full" autocomplete="off" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Contraseña IMAP</label>
                            <input v-model="settingsForm.imap_password" type="password" class="form-input mt-1 w-full" :placeholder="currentSettings.imap_password_set ? '•••••••• (configurada)' : 'Sin contraseña'" autocomplete="new-password" />
                        </div>
                        <div>
                            <label class="text-sm font-semibold">Carpeta</label>
                            <input v-model="settingsForm.imap_folder" type="text" class="form-input mt-1 w-full" placeholder="INBOX" />
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary" :disabled="configSaving" @click="saveConfig">
                            {{ configSaving ? 'Guardando...' : 'Guardar configuración' }}
                        </button>
                        <button type="button" class="btn btn-outline-primary" :disabled="imapTesting || !settingsForm.imap_enabled" @click="testImap">
                            {{ imapTesting ? 'Probando...' : 'Probar conexión IMAP' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detalle de correo enviado -->
        <ModalLarge :show="logDetail.open" :on-close="closeLog">
            <template #title>Detalle del correo</template>
            <template #message>{{ logDetail.log?.subject || 'Cargando...' }}</template>
            <template #content>
                <p v-if="logDetail.loading" class="text-sm text-slate-500">Cargando detalle...</p>
                <div v-else-if="logDetail.log" class="max-h-[65vh] space-y-3 overflow-y-auto pr-1">
                    <div class="grid grid-cols-1 gap-2 text-sm md:grid-cols-2">
                        <p><strong>Para:</strong> {{ logDetail.log.to.join(', ') || '—' }}</p>
                        <p><strong>Enviado:</strong> {{ logDetail.log.sent_at }}</p>
                        <p><strong>De:</strong> {{ logDetail.log.from_address || '—' }}</p>
                        <p><strong>Proveedor:</strong> {{ logDetail.log.provider || '—' }}</p>
                        <p v-if="logDetail.log.is_protected" class="text-warning"><strong>Protección:</strong> {{ logDetail.log.protection_reason }}</p>
                    </div>
                    <div v-if="logDetail.log.attachments?.length">
                        <p class="text-sm font-semibold">Adjuntos</p>
                        <ul class="mt-1 list-disc pl-5 text-xs text-slate-600 dark:text-slate-300">
                            <li v-for="(att, index) in logDetail.log.attachments" :key="index">{{ attachmentText(att) }}</li>
                        </ul>
                    </div>
                    <div v-if="logDetail.log.body_html" class="overflow-auto rounded-md border border-slate-200 bg-white p-2 dark:border-slate-600">
                        <iframe :srcdoc="logDetail.log.body_html" sandbox="allow-same-origin" class="block h-[420px] w-full" title="Contenido del correo"></iframe>
                    </div>
                    <pre v-else-if="logDetail.log.body_text" class="whitespace-pre-wrap rounded-md bg-slate-50 p-3 text-xs dark:bg-slate-800">{{ logDetail.log.body_text }}</pre>
                </div>
            </template>
            <template #buttons>
                <button v-if="logDetail.log" type="button" class="btn btn-outline-primary" @click="toggleProtect(logDetail.log)">
                    {{ logDetail.log.is_protected ? 'Quitar protección' : 'Proteger' }}
                </button>
            </template>
        </ModalLarge>

        <!-- Correo recibido -->
        <ModalLarge :show="imap.detailOpen" :on-close="closeImapMessage">
            <template #title>{{ imap.detail?.subject || 'Correo recibido' }}</template>
            <template #message>{{ imap.detail?.from }} → {{ imap.detail?.to }}</template>
            <template #content>
                <p v-if="imap.detailLoading" class="text-sm text-slate-500">Cargando correo...</p>
                <div v-else-if="imap.detail" class="max-h-[65vh] space-y-3 overflow-y-auto pr-1">
                    <p class="text-xs text-slate-500">{{ imap.detail.date }}</p>
                    <p v-if="imap.detail.attachments?.length" class="text-xs text-slate-500">Adjuntos: {{ imap.detail.attachments.join(', ') }}</p>
                    <div v-if="imap.detail.html" class="rounded-md border border-slate-200 bg-white p-2 dark:border-slate-600">
                        <iframe :srcdoc="imap.detail.html" sandbox="" class="block h-[420px] w-full" title="Contenido del correo recibido"></iframe>
                    </div>
                    <pre v-else class="whitespace-pre-wrap rounded-md bg-slate-50 p-3 text-xs dark:bg-slate-800">{{ imap.detail.text }}</pre>
                </div>
            </template>
        </ModalLarge>

        <!-- Formulario de contacto -->
        <ModalLarge :show="contactModal.open" :on-close="closeContactModal">
            <template #title>{{ contactForm.id ? 'Editar contacto' : 'Nuevo contacto' }}</template>
            <template #message>Nombre del dueño del correo y empresa que representa.</template>
            <template #content>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-semibold">Nombre del dueño</label>
                        <input v-model="contactForm.name" type="text" class="form-input mt-1 w-full" />
                    </div>
                    <div>
                        <label class="text-sm font-semibold">Correo</label>
                        <input v-model="contactForm.email" type="email" class="form-input mt-1 w-full" />
                    </div>
                    <div>
                        <label class="text-sm font-semibold">Empresa que representa</label>
                        <input v-model="contactForm.company" type="text" class="form-input mt-1 w-full" />
                    </div>
                    <div>
                        <label class="text-sm font-semibold">Teléfono</label>
                        <input v-model="contactForm.phone" type="text" class="form-input mt-1 w-full" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-sm font-semibold">Nota</label>
                        <input v-model="contactForm.note" type="text" class="form-input mt-1 w-full" />
                    </div>
                </div>
            </template>
            <template #buttons>
                <button type="button" class="btn btn-primary" :disabled="contactForm.saving" @click="saveContact">
                    {{ contactForm.saving ? 'Guardando...' : 'Guardar contacto' }}
                </button>
            </template>
        </ModalLarge>
    </AppLayout>
</template>
