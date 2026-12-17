<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import axios from 'axios';
import AppLayout from '@/Layouts/Vristo/AppLayout.vue';
import Swal from 'sweetalert2';

/**
 * Académico → Correos del módulo.
 *
 * Lista los 13 correos, permite editar asunto y HTML, revisa la sintaxis en
 * cada cambio, muestra la vista previa con datos de prueba y envía una prueba
 * con adjuntos de relleno. Solo entra el rol admin.
 */
const props = defineProps({
    templates: { type: Array, default: () => [] },
    variableGroups: { type: Array, default: () => [] },
    urls: { type: Object, default: () => ({}) },
    defaultTestEmail: { type: String, default: '' },
    maxTestPerHour: { type: Number, default: 10 },
});

const drafts = reactive({});

props.templates.forEach((template) => {
    drafts[template.key] = {
        subject: template.subject,
        body: template.body,
        active: template.active,
        errors: template.errors || [],
        warnings: template.warnings || [],
        savedSubject: template.subject,
        savedBody: template.body,
        updatedAt: template.updatedAt,
        versionsCount: template.versionsCount,
    };
});

const selectedKey = ref(props.templates[0]?.key || null);
const search = ref('');
const bodyField = ref(null);
const gutterInner = ref(null);

const current = computed(() => (selectedKey.value ? drafts[selectedKey.value] : null));
const meta = computed(() => props.templates.find((template) => template.key === selectedKey.value) || null);

const grouped = computed(() => {
    const term = search.value.trim().toLowerCase();
    const map = {};

    props.templates
        .filter((template) => `${template.name} ${template.group} ${template.description}`.toLowerCase().includes(term))
        .forEach((template) => {
            (map[template.group] = map[template.group] || []).push(template);
        });

    return Object.entries(map).map(([group, items]) => ({ group, items }));
});

const hasErrors = computed(() => (current.value?.errors?.length || 0) > 0);

/* ------------------------- Numeros de linea ------------------------------ */

// El verificador cuenta las lineas desde 1 igual que este calculo, asi el
// numero del aviso coincide con el numero que se ve al costado del HTML.
const lineCount = computed(() => (current.value?.body || '').split('\n').length);
const gutterWidth = computed(() => `calc(${Math.max(2, String(lineCount.value).length)}ch + 16px)`);

const syncGutter = (event) => {
    if (gutterInner.value) {
        gutterInner.value.style.transform = `translateY(-${event.target.scrollTop}px)`;
    }
};

/* ------------------------------ Vista previa ------------------------------ */

const preview = reactive({ html: '', subject: '', device: 'desktop' });
let previewTimer = null;
let previewSequence = 0;

const refreshPreview = async () => {
    if (!current.value) {
        return;
    }

    const sequence = ++previewSequence;

    try {
        const { data } = await axios.post(props.urls.preview, {
            key: selectedKey.value,
            subject: current.value.subject,
            body: current.value.body,
        });

        if (sequence !== previewSequence) {
            return;
        }

        preview.html = data.html || '';
        preview.subject = data.subject || '';
        current.value.errors = data.errors || [];
        current.value.warnings = data.warnings || [];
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
    history.versions = [];
    loadHistory();
});

watch(
    () => [current.value?.subject, current.value?.body],
    () => schedulePreview(),
);

/* ------------------------------- Variables -------------------------------- */

const insertAtCursor = (text) => {
    const element = bodyField.value;

    if (!element) {
        current.value.body += text;

        return;
    }

    const start = element.selectionStart ?? current.value.body.length;
    const end = element.selectionEnd ?? start;

    current.value.body = current.value.body.slice(0, start) + text + current.value.body.slice(end);

    nextTick(() => {
        element.focus();
        element.selectionStart = element.selectionEnd = start + text.length;
    });
};

const insertToken = (group, field) => {
    insertAtCursor(`{{${group}.${field.key}}}`);
};

/* -------------------------------- Imagenes -------------------------------- */

const image = reactive({ file: null, uploading: false, url: '', error: '' });

const pickImage = (event) => {
    image.file = event.target.files?.[0] || null;
    image.error = '';
};

const uploadImage = async () => {
    if (!image.file || image.uploading) {
        return;
    }

    image.uploading = true;
    image.error = '';

    try {
        const form = new FormData();
        form.append('image', image.file);

        const { data } = await axios.post(props.urls.imageUpload, form);

        image.url = data.url || '';
    } catch (error) {
        image.url = '';
        image.error = errorMessage(error);
    } finally {
        image.uploading = false;
    }
};

// El portapapeles moderno solo funciona en https o localhost. En el resto de
// casos se copia con un campo temporal (execCommand).
const copyText = async (text) => {
    if (!text) {
        return false;
    }

    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);

            return true;
        } catch (error) {
            // Se intenta con el método antiguo.
        }
    }

    try {
        const field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.top = '-1000px';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.focus();
        field.select();
        field.setSelectionRange(0, text.length);

        const copied = document.execCommand('copy');
        document.body.removeChild(field);

        return copied;
    } catch (error) {
        return false;
    }
};

const imageCopied = ref(false);
const imageCopyFailed = ref(false);

const copyImageUrl = async () => {
    const copied = await copyText(image.url);

    imageCopied.value = copied;
    imageCopyFailed.value = !copied;

    setTimeout(() => {
        imageCopied.value = false;
        imageCopyFailed.value = false;
    }, 2500);
};

const insertImage = () => {
    if (image.url) {
        // Imagen pequena en el correo. El enlace deja verla a tamano completo
        // en el cliente de correo con un clic.
        insertAtCursor(
            `<a href="${image.url}" target="_blank" rel="noopener">`
            + `<img src="${image.url}" alt="" width="320" style="display: block; width: 320px; max-width: 100%; height: auto; border: 0;">`
            + '</a>',
        );
    }
};

/* ------------------- Imagen a tamano de pantalla ------------------------ */

// La vista previa muestra las imagenes pequenas. Al hacer clic se abren en un
// recuadro que cubre la pantalla.
const viewer = reactive({ open: false, src: '', alt: '' });

const openViewer = (src, alt = '') => {
    if (!src) {
        return;
    }

    viewer.src = src;
    viewer.alt = alt;
    viewer.open = true;
};

const closeViewer = () => {
    viewer.open = false;
    viewer.src = '';
    viewer.alt = '';
};

const onKeydown = (event) => {
    if (event.key === 'Escape' && viewer.open) {
        closeViewer();
    }
};

/**
 * Bloque repetible: se escribe una vez y el motor lo repite por cada curso.
 * Ejemplo: {{#acuerdo.cursos}} ... {{/acuerdo.cursos}}
 */
const insertLoop = (route, fields = []) => {
    const snippet = [
        `{{#${route}}}`,
        ...fields.map((field) => `<p>{{${field}}}</p>`),
        `{{/${route}}}`,
    ].join('\n');

    insertAtCursor(snippet);
    schedulePreview();
};

const insertField = (field) => {
    insertAtCursor(`{{${field}}}`);
};

/** Texto que se muestra en el panel; las llaves van armadas en JS para no
 *  confundir al compilador de Vue, que lee {{ }} como su propia marca. */
const loopLabel = (route) => `{{#${route}}} … {{/${route}}}`;

/* --------------------------------- Guardar -------------------------------- */

const saving = ref(false);

const errorMessage = (error) => {
    const errors = error.response?.data?.errors || {};
    const messages = Object.values(errors).flat();

    return messages.join(' ') || error.response?.data?.message || 'No se pudo completar la acción.';
};

const notifyError = (error) => {
    Swal.fire(Swal.fire({ padding: '2em', 
        icon: 'error',
        title: 'Revisa la plantilla',
        text: errorMessage(error),
        customClass: { popup: 'sweet-alerts', confirmButton: 'btn btn-danger' },
        buttonsStyling: false,
    }));
};

const save = async () => {
    if (hasErrors.value) {
        notifyError({ response: { data: { errors: { body: current.value.errors.map((e) => e.message) } } } });

        return;
    }

    saving.value = true;

    try {
        await axios.post(props.urls.update, {
            key: selectedKey.value,
            subject: current.value.subject,
            body: current.value.body,
            active: current.value.active,
        });

        current.value.savedSubject = current.value.subject;
        current.value.savedBody = current.value.body;
        current.value.versionsCount += 1;
        await loadHistory();

        Swal.fire(Swal.fire({ padding: '2em', 
            icon: 'success',
            title: 'Plantilla guardada',
            text: 'Los próximos correos de este tipo usarán el contenido guardado.',
            customClass: { popup: 'sweet-alerts', confirmButton: 'btn btn-success' },
            buttonsStyling: false,
        }));
    } catch (error) {
        notifyError(error);
    } finally {
        saving.value = false;
    }
};

const restore = async () => {
    const confirmation = await Swal.fire(Swal.fire({ padding: '2em', 
        icon: 'warning',
        title: '¿Volver al diseño actual?',
        text: 'Se reemplaza el asunto y el HTML por los de fábrica. Primero se guarda una versión.',
        showCancelButton: true,
        confirmButtonText: 'Sí, restaurar',
        cancelButtonText: 'Cancelar',
        customClass: { popup: 'sweet-alerts', confirmButton: 'btn btn-danger', cancelButton: 'btn btn-secondary mr-2' },
        buttonsStyling: false,
    }));

    if (!confirmation.isConfirmed) {
        return;
    }

    try {
        const { data } = await axios.post(props.urls.restore, { key: selectedKey.value });
        current.value.subject = data.subject;
        current.value.body = data.body;
        await refreshPreview();

        Swal.fire(Swal.fire({ padding: '2em', 
            icon: 'success',
            title: 'Diseño restaurado',
            text: data.message,
            customClass: { popup: 'sweet-alerts', confirmButton: 'btn btn-success' },
            buttonsStyling: false,
        }));
    } catch (error) {
        notifyError(error);
    }
};

/* ------------------------------ Correo prueba ------------------------------ */

const testForm = reactive({ email: props.defaultTestEmail, saveFirst: false, sending: false });

const sendTest = async () => {
    if (testForm.sending) {
        return;
    }

    testForm.sending = true;

    try {
        const { data } = await axios.post(props.urls.test, {
            key: selectedKey.value,
            subject: current.value.subject,
            body: current.value.body,
            email: testForm.email,
            save_first: testForm.saveFirst,
        });

        Swal.fire(Swal.fire({ padding: '2em', 
            icon: 'success',
            title: 'Prueba enviada',
            html: `${data.message}<br><small class="text-gray-500">Los adjuntos de prueba dicen «Factura de prueba» y el XML va vacío.</small>`,
            customClass: { popup: 'sweet-alerts', confirmButton: 'btn btn-success' },
            buttonsStyling: false,
        }));
    } catch (error) {
        notifyError(error);
    } finally {
        testForm.sending = false;
    }
};

/* -------------------------------- Historial ------------------------------- */

const history = reactive({ open: false, loading: false, versions: [] });

const loadHistory = async () => {
    if (!history.open || !selectedKey.value) {
        history.versions = [];

        return;
    }

    history.loading = true;

    try {
        const { data } = await axios.get(props.urls.versions, { params: { key: selectedKey.value } });
        history.versions = data.versions || [];
    } catch (error) {
        history.versions = [];
    } finally {
        history.loading = false;
    }
};

watch(() => history.open, loadHistory);

const restoreVersion = async (version) => {
    const confirmation = await Swal.fire(Swal.fire({ padding: '2em', 
        icon: 'warning',
        title: '¿Restaurar esta versión?',
        text: version.created_at,
        showCancelButton: true,
        confirmButtonText: 'Restaurar',
        cancelButtonText: 'Cancelar',
        customClass: { popup: 'sweet-alerts', confirmButton: 'btn btn-danger', cancelButton: 'btn btn-secondary mr-2' },
        buttonsStyling: false,
    }));

    if (!confirmation.isConfirmed) {
        return;
    }

    try {
        const { data } = await axios.post(props.urls.restoreVersion, {
            key: selectedKey.value,
            version_id: version.id,
        });

        current.value.subject = data.subject;
        current.value.body = data.body;
        await refreshPreview();
        await loadHistory();

        Swal.fire(Swal.fire({ padding: '2em', 
            icon: 'success',
            title: 'Versión restaurada',
            text: data.message,
            customClass: { popup: 'sweet-alerts', confirmButton: 'btn btn-success' },
            buttonsStyling: false,
        }));
    } catch (error) {
        notifyError(error);
    }
};

/* ----------------- Clic en la vista previa: ir al código ----------------- */

const previewFrame = ref(null);

// Lista de clases ordenada, para comparar el elemento de la vista previa con
// la etiqueta del código.
const classKey = (value) => (value || '').trim().split(/\s+/).filter(Boolean).sort().join(' ');

// Lleva el cursor del editor a la línea indicada (desde 1).
const goToLine = (line) => {
    const field = bodyField.value;

    if (!field || line < 1) {
        return;
    }

    const lines = (current.value.body || '').split('\n');
    const index = Math.min(line, lines.length);
    let position = 0;

    for (let i = 0; i < index - 1; i += 1) {
        position += lines[i].length + 1;
    }

    field.focus();
    field.selectionStart = position;
    field.selectionEnd = position + (lines[index - 1]?.length || 0);
    // Si el editor quedó fuera del panel visible, primero se acerca.
    field.scrollIntoView({ block: 'nearest' });
    field.scrollTop = Math.max(0, (index - 1) * 20 - 80);
    field.dispatchEvent(new Event('scroll'));
};

const lineOfOffset = (text, offset) => (text.slice(0, offset).match(/\n/g) || []).length + 1;

// Busca en el código la etiqueta que corresponde al elemento pulsado:
// mismo nombre, mismas clases y misma posición entre sus parecidos.
const sourceLineForElement = (element) => {
    const body = current.value.body || '';
    const tag = element.tagName.toLowerCase();
    const signature = classKey(element.getAttribute('class'));

    const sameTag = [...body.matchAll(new RegExp(`<${tag}\\b[^>]*>`, 'gi'))];
    const sameSignature = sameTag.filter((match) => {
        const attribute = /class\s*=\s*"([^"]*)"/i.exec(match[0]);

        return classKey(attribute?.[1]) === signature;
    });

    let position = -1;

    if (signature !== '') {
        const candidates = sameSignature.length ? sameSignature : sameTag;

        // Posición del elemento entre los de su misma firma en la vista previa.
        const frame = previewFrame.value?.contentDocument;
        const all = frame
            ? [...frame.querySelectorAll(tag)].filter((item) => classKey(item.getAttribute('class')) === signature)
            : [];
        const order = Math.max(0, all.indexOf(element));
        const target = candidates[order] || candidates[candidates.length - 1];
        position = target ? target.index : -1;
    } else {
        // Sin clases: se usa el texto visible.
        const text = (element.innerText || '').trim();

        if (text !== '' && text.length < 80) {
            position = body.indexOf(text);
        }

        if (position < 0) {
            const tagMatches = sameTag;
            const frame = previewFrame.value?.contentDocument;
            const all = frame ? [...frame.querySelectorAll(tag)] : [];
            const order = Math.max(0, all.indexOf(element));
            const target = tagMatches[order] || tagMatches[tagMatches.length - 1];
            position = target ? target.index : -1;
        }
    }

    if (position < 0) {
        return null;
    }

    return lineOfOffset(body, position);
};

const bindPreviewClicks = () => {
    const frame = previewFrame.value?.contentDocument;

    if (!frame || frame.body?.dataset.clicksBound === '1') {
        return;
    }

    frame.body.dataset.clicksBound = '1';

    const style = frame.createElement('style');
    style.textContent = 'a, h1, h2, h3, h4, h5, h6, p, img, td, li, span, strong, div { cursor: pointer; } '
        + 'a:hover, h1:hover, h2:hover, h3:hover, h4:hover, p:hover, img:hover, td:hover, li:hover { outline: 2px solid #4361ee; outline-offset: 2px; }';
    frame.head.appendChild(style);

    frame.addEventListener('click', (event) => {
        event.preventDefault();

        const element = event.target.closest('h1, h2, h3, h4, h5, h6, p, img, a, td, li, strong, span, div');

        if (!element) {
            return;
        }

        const line = sourceLineForElement(element);

        if (line) {
            goToLine(line);
        }
    });
};

/* --------------------- Rueda del mouse por zonas ------------------------- */

// Con el mouse fuera de los tres paneles, la rueda mueve solo el código.
const onWheel = (event) => {
    if (event.target.closest('[data-mail-zone]')) {
        return;
    }

    const field = bodyField.value;

    if (!field || field.scrollHeight <= field.clientHeight) {
        return;
    }

    field.scrollTop += event.deltaY;
    field.dispatchEvent(new Event('scroll'));
    event.preventDefault();
};

onMounted(() => {
    window.addEventListener('wheel', onWheel, { passive: false });
    window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
    window.removeEventListener('wheel', onWheel);
    window.removeEventListener('keydown', onKeydown);
});

refreshPreview();
</script>

<template>
    <AppLayout>
        <div class="mt-5">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-slate-800 dark:text-white">Correos del módulo</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Revisa y edita los correos que envía el módulo Académico. Si una plantilla falla, el sistema usa el correo original.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:h-[calc(100vh_-_150px)] xl:grid-cols-12">
                <!-- Lista de correos -->
                <div class="xl:col-span-3 xl:h-full xl:min-h-0">
                    <div class="panel flex h-full min-h-0 flex-col" data-mail-zone>
                        <input v-model="search" type="search" class="form-input w-full" placeholder="Buscar correo..." />

                        <div class="mt-4 min-h-0 flex-1 space-y-4 overflow-y-auto pr-1">
                            <div v-for="group in grouped" :key="group.group">
                                <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">{{ group.group }}</p>
                                <button
                                    v-for="template in group.items"
                                    :key="template.key"
                                    type="button"
                                    class="mb-1 w-full rounded-md border px-3 py-2 text-left text-sm"
                                    :class="template.key === selectedKey
                                        ? 'border-primary bg-primary/10 font-semibold text-primary'
                                        : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300'"
                                    @click="selectedKey = template.key"
                                >
                                    {{ template.name }}
                                    <span v-if="drafts[template.key]?.errors?.length" class="ml-1 badge bg-danger">error</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Editor -->
                <div class="xl:col-span-5 xl:h-full xl:min-h-0">
                    <div v-if="current" class="panel h-full min-h-0 overflow-y-auto" data-mail-zone>
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ meta.group }}</p>
                        <h3 class="mt-1 text-lg font-bold text-slate-800 dark:text-white">{{ meta.name }}</h3>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ meta.description }}</p>

                        <label class="mt-4 block text-sm font-semibold">Asunto</label>
                        <input v-model="current.subject" type="text" maxlength="255" class="form-input mt-1 w-full" />

                        <div class="mt-4 flex items-center justify-between">
                            <label class="text-sm font-semibold">HTML del correo</label>
                            <label class="flex items-center gap-2 text-sm">
                                <input v-model="current.active" type="checkbox" class="form-checkbox" />
                                Activa
                            </label>
                        </div>
                        <div class="mt-1 flex overflow-hidden rounded-md border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900">
                            <div
                                class="shrink-0 select-none overflow-hidden border-r border-slate-200 bg-slate-50 text-right text-slate-400 dark:border-slate-700 dark:bg-slate-800"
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
                                v-model="current.body"
                                rows="18"
                                wrap="off"
                                spellcheck="false"
                                aria-label="HTML del correo"
                                class="form-textarea w-full flex-1"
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

                        <div class="mt-4 rounded-md border border-slate-200 p-3 dark:border-slate-700">
                            <p class="text-sm font-semibold">Imágenes</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Sube una imagen (JPG, PNG, GIF o WebP, hasta 5 MB). Te damos su ruta pública para usar en el HTML del correo.
                            </p>
                            <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/gif,image/webp"
                                    class="form-input w-full text-xs"
                                    :disabled="image.uploading"
                                    @change="pickImage"
                                />
                                <button
                                    type="button"
                                    class="btn btn-outline-primary shrink-0"
                                    :disabled="!image.file || image.uploading"
                                    @click="uploadImage"
                                >
                                    {{ image.uploading ? 'Subiendo...' : 'Subir imagen' }}
                                </button>
                            </div>
                            <p v-if="image.error" class="mt-2 text-xs text-danger">{{ image.error }}</p>
                            <div v-if="image.url" class="mt-3">
                                <label class="text-xs font-semibold">Vista de la imagen</label>
                                <button
                                    type="button"
                                    class="mt-1 block cursor-zoom-in rounded-md border border-slate-200 bg-slate-50 p-1 hover:border-primary hover:shadow dark:border-slate-600 dark:bg-slate-800"
                                    title="Clic para verla a tamaño de pantalla"
                                    @click="openViewer(image.url, 'Imagen del correo')"
                                >
                                    <img :src="image.url" alt="Imagen subida" class="block max-h-[120px] w-auto max-w-full object-contain" />
                                </button>
                                <p class="mt-1 text-xs text-slate-500">
                                    Pasa el mouse y haz clic en la imagen pequeña para verla a tamaño de pantalla.
                                </p>

                                <label class="mt-2 block text-xs font-semibold">Ruta de la imagen</label>
                                <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                                    <input
                                        :value="image.url"
                                        type="text"
                                        readonly
                                        class="form-input w-full text-xs"
                                        @focus="$event.target.select()"
                                    />
                                    <button
                                        type="button"
                                        class="btn btn-sm shrink-0"
                                        :class="imageCopied ? 'btn-success' : 'btn-outline-primary'"
                                        @click="copyImageUrl"
                                    >
                                        {{ imageCopied ? 'Copiado' : 'Copiar' }}
                                    </button>
                                    <button type="button" class="btn btn-sm btn-primary shrink-0" @click="insertImage">Insertar</button>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    «Insertar» agrega la etiqueta &lt;img&gt; en el cursor del editor.
                                </p>
                                <p v-if="imageCopyFailed" class="mt-1 text-xs text-danger">
                                    El navegador no dejó copiar. Selecciona la ruta y cópiala con Ctrl+C.
                                </p>
                            </div>
                        </div>

                        <div v-if="meta && meta.lists && Object.keys(meta.lists).length" class="mt-4">
                            <p class="text-sm font-semibold">Listas repetibles</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Un bloque repite su contenido una vez por cada elemento. Así se ven todos los cursos cuando el
                                alumno compra más de uno.
                            </p>
                            <div
                                v-for="(fields, route) in meta.lists"
                                :key="route"
                                class="mt-2 rounded border border-slate-200 p-2 dark:border-slate-600"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <code class="text-xs font-bold text-slate-600 dark:text-slate-300">{{ loopLabel(route) }}</code>
                                    <button type="button" class="btn btn-sm btn-outline-primary" @click="insertLoop(route, fields)">
                                        Insertar bloque
                                    </button>
                                </div>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <button
                                        v-for="field in fields"
                                        :key="field"
                                        type="button"
                                        class="rounded border border-slate-200 px-2 py-1 text-xs text-slate-600 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-300"
                                        @click="insertField(field)"
                                    >
                                        {{ field }}
                                    </button>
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
                                        :disabled="!meta.variables.includes(`${group.group}.${field.key}`)"
                                        :class="{ 'cursor-not-allowed opacity-40': !meta.variables.includes(`${group.group}.${field.key}`) }"
                                        @click="insertToken(group.group, field)"
                                    >
                                        {{ group.group }}.{{ field.key }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="current.errors.length" class="mt-4 rounded-md border border-danger/30 bg-danger/10 p-3">
                            <p class="text-sm font-bold text-danger">Errores que impiden guardar</p>
                            <ul class="mt-1 list-disc pl-5 text-xs text-danger">
                                <li v-for="(error, index) in current.errors" :key="index">
                                    <span v-if="error.line">Línea {{ error.line }}: </span>{{ error.message }}
                                </li>
                            </ul>
                        </div>

                        <div v-if="current.warnings.length" class="mt-3 rounded-md border border-warning/30 bg-warning/10 p-3">
                            <p class="text-sm font-bold text-warning">Avisos</p>
                            <ul class="mt-1 list-disc pl-5 text-xs text-warning">
                                <li v-for="(warning, index) in current.warnings" :key="index">
                                    <span v-if="warning.line">Línea {{ warning.line }}: </span>{{ warning.message }}
                                </li>
                            </ul>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <button type="button" class="btn btn-primary" :disabled="saving || hasErrors" @click="save">
                                {{ saving ? 'Guardando...' : 'Guardar plantilla' }}
                            </button>
                            <button type="button" class="btn btn-outline-danger" @click="restore">Restaurar diseño actual</button>
                            <button type="button" class="btn btn-outline-primary" @click="history.open = !history.open">
                                Historial ({{ current.versionsCount }})
                            </button>
                        </div>

                        <div v-if="history.open" class="mt-4 rounded-md border border-slate-200 p-3 dark:border-slate-700">
                            <p v-if="history.loading" class="text-sm text-slate-500">Cargando...</p>
                            <p v-else-if="!history.versions.length" class="text-sm text-slate-500">Todavía no hay cambios guardados.</p>
                            <div v-for="version in history.versions" :key="version.id" class="flex items-center justify-between border-b border-slate-100 py-2 text-sm last:border-0 dark:border-slate-700">
                                <div>
                                    <p class="font-medium">{{ version.created_at }}</p>
                                    <p class="text-xs text-slate-500">{{ version.note }}</p>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" @click="restoreVersion(version)">Restaurar</button>
                            </div>
                        </div>

                        <div class="mt-6 rounded-md border border-slate-200 p-3 dark:border-slate-700">
                            <p class="text-sm font-bold">Enviar correo de prueba</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Máximo {{ maxTestPerHour }} por hora. Los adjuntos son de relleno: el PDF dice «Factura de prueba» y el XML va vacío.
                            </p>
                            <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                                <input v-model="testForm.email" type="email" class="form-input w-full" placeholder="correo@ejemplo.com" />
                                <button type="button" class="btn btn-success shrink-0" :disabled="testForm.sending || hasErrors" @click="sendTest">
                                    {{ testForm.sending ? 'Enviando...' : 'Enviar prueba' }}
                                </button>
                            </div>
                            <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                                <input v-model="testForm.saveFirst" type="checkbox" class="form-checkbox" />
                                Guardar antes de enviar
                            </label>
                            <p v-if="meta.attachments && Object.keys(meta.attachments).length" class="mt-2 text-xs text-slate-500">
                                Adjuntos de la prueba:
                                <span v-for="(label, kind) in meta.attachments" :key="kind" class="ml-1 badge bg-secondary">{{ label }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Vista previa -->
                <div class="xl:col-span-4 xl:h-full xl:min-h-0">
                    <div class="panel h-full min-h-0 overflow-y-auto" data-mail-zone>
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Vista previa con datos de prueba</p>
                                <p class="mt-1 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ preview.subject }}</p>
                            </div>
                            <div class="flex gap-1">
                                <button type="button" class="btn btn-sm" :class="preview.device === 'desktop' ? 'btn-primary' : 'btn-outline-primary'" @click="preview.device = 'desktop'">Escritorio</button>
                                <button type="button" class="btn btn-sm" :class="preview.device === 'mobile' ? 'btn-primary' : 'btn-outline-primary'" @click="preview.device = 'mobile'">Móvil</button>
                            </div>
                        </div>

                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                            Haz clic en un elemento de la vista previa para ir a su código en el editor.
                        </p>

                        <div class="mt-2 overflow-auto rounded-md border border-slate-200 bg-slate-50 p-2 dark:border-slate-700">
                            <iframe
                                ref="previewFrame"
                                :srcdoc="preview.html"
                                sandbox="allow-same-origin"
                                class="mx-auto block h-[640px] bg-white"
                                :style="{ width: preview.device === 'mobile' ? '380px' : '100%' }"
                                title="Vista previa del correo"
                                @load="bindPreviewClicks"
                            ></iframe>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Imagen a tamano de pantalla -->
        <div
            v-if="viewer.open"
            class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/85 p-4"
            @click.self="closeViewer"
        >
            <button
                type="button"
                class="absolute right-4 top-4 rounded-md bg-white/90 px-3 py-1 text-sm font-semibold text-slate-800 hover:bg-white"
                @click="closeViewer"
            >
                Cerrar
            </button>
            <img
                :src="viewer.src"
                :alt="viewer.alt"
                class="max-h-full max-w-full object-contain"
                @click.self="closeViewer"
            />
        </div>
    </AppLayout>
</template>
