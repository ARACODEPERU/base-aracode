<script setup>
import { computed } from 'vue';

/**
 * Vista previa de la página legal con los mismos bloques que guarda el
 * mantenedor. Es la referencia de cómo se verá en la web y se puede
 * reutilizar en la página pública.
 */
const props = defineProps({
    title: {
        type: String,
        default: '',
    },
    typeLabel: {
        type: String,
        default: 'Documento legal',
    },
    effectiveFrom: {
        type: String,
        default: '',
    },
    sections: {
        type: Array,
        default: () => [],
    },
    design: {
        type: Object,
        default: () => ({}),
    },
});

const ACENTOS = {
    blue: {
        degradado: 'bg-gradient-to-br from-blue-900 via-blue-800 to-sky-700',
        suave: 'bg-blue-50 dark:bg-blue-900/20',
        texto: 'text-blue-700 dark:text-blue-300',
        boton: 'bg-blue-900 hover:bg-blue-800',
        borde: 'border-blue-200 dark:border-blue-800',
        numero: 'bg-blue-900',
    },
    indigo: {
        degradado: 'bg-gradient-to-br from-indigo-900 via-indigo-800 to-violet-600',
        suave: 'bg-indigo-50 dark:bg-indigo-900/20',
        texto: 'text-indigo-700 dark:text-indigo-300',
        boton: 'bg-indigo-900 hover:bg-indigo-800',
        borde: 'border-indigo-200 dark:border-indigo-800',
        numero: 'bg-indigo-900',
    },
    emerald: {
        degradado: 'bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-600',
        suave: 'bg-emerald-50 dark:bg-emerald-900/20',
        texto: 'text-emerald-700 dark:text-emerald-300',
        boton: 'bg-emerald-900 hover:bg-emerald-800',
        borde: 'border-emerald-200 dark:border-emerald-800',
        numero: 'bg-emerald-900',
    },
    violet: {
        degradado: 'bg-gradient-to-br from-violet-900 via-purple-800 to-fuchsia-600',
        suave: 'bg-violet-50 dark:bg-violet-900/20',
        texto: 'text-violet-700 dark:text-violet-300',
        boton: 'bg-violet-900 hover:bg-violet-800',
        borde: 'border-violet-200 dark:border-violet-800',
        numero: 'bg-violet-900',
    },
    rose: {
        degradado: 'bg-gradient-to-br from-rose-900 via-rose-800 to-orange-600',
        suave: 'bg-rose-50 dark:bg-rose-900/20',
        texto: 'text-rose-700 dark:text-rose-300',
        boton: 'bg-rose-900 hover:bg-rose-800',
        borde: 'border-rose-200 dark:border-rose-800',
        numero: 'bg-rose-900',
    },
    amber: {
        degradado: 'bg-gradient-to-br from-amber-800 via-amber-700 to-yellow-500',
        suave: 'bg-amber-50 dark:bg-amber-900/20',
        texto: 'text-amber-700 dark:text-amber-300',
        boton: 'bg-amber-700 hover:bg-amber-600',
        borde: 'border-amber-200 dark:border-amber-800',
        numero: 'bg-amber-700',
    },
};

const TONOS = {
    info: 'border-sky-300 bg-sky-50 text-sky-900 dark:border-sky-700 dark:bg-sky-900/20 dark:text-sky-200',
    warning: 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-700 dark:bg-amber-900/20 dark:text-amber-200',
    success: 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-200',
};

const acento = computed(() => ACENTOS[props.design?.accent] || ACENTOS.blue);
const visibles = computed(() => (props.sections || []).filter((seccion) => seccion && seccion.visible !== false));
const cabecera = computed(() => visibles.value.find((seccion) => seccion.kind === 'hero') || null);

// Índice global con los títulos de todas las cláusulas numeradas.
const indice = computed(() => visibles.value
    .filter((seccion) => seccion.kind === 'legal_sections')
    .flatMap((seccion) => (seccion.items || []).map((item) => item.title).filter(Boolean)));

// Numeración continua entre varias secciones numeradas.
const numeros = computed(() => {
    const mapa = new Map();
    let contador = 0;

    visibles.value.forEach((seccion, posicion) => {
        if (seccion.kind !== 'legal_sections') return;
        mapa.set(posicion, (seccion.items || []).map(() => ++contador));
    });

    return mapa;
});

const fechaLarga = computed(() => {
    const valor = String(props.effectiveFrom || '').slice(0, 10);
    const partes = valor.split('-').map(Number);

    if (partes.length !== 3 || partes.some((n) => Number.isNaN(n))) return '—';

    const fecha = new Date(partes[0], partes[1] - 1, partes[2]);

    return new Intl.DateTimeFormat('es-PE', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(fecha);
});

const tituloCabecera = computed(() => cabecera.value?.title || props.title || props.typeLabel);

// La cabecera puede traer su propia línea de fecha; si no, se usa la de vigencia.
const fechaCabecera = computed(() => {
    const manual = String(cabecera.value?.date_text || '').trim();

    return manual !== '' ? manual : `Última actualización: ${fechaLarga.value}`;
});
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="flex items-center gap-2 border-b border-gray-200 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
            <span class="flex gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
                <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
            </span>
            <span class="truncate text-[11px] text-gray-500 dark:text-gray-400">Vista previa · así se verá en la web</span>
        </div>

        <div>
            <header :class="['px-6 py-8 text-white', acento.degradado]">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-white/70">
                    Inicio / {{ typeLabel }}
                </p>
                <p v-if="cabecera?.eyebrow" class="mt-4 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/80">
                    {{ cabecera.eyebrow }}
                </p>
                <h1 class="mt-1 text-2xl font-extrabold uppercase leading-tight">
                    {{ tituloCabecera }}
                </h1>
                <p class="mt-2 text-[11px] text-white/70">{{ fechaCabecera }}</p>
                <p v-if="cabecera?.body" class="mt-4 text-sm leading-relaxed text-white/85">
                    {{ cabecera.body }}
                </p>
                <img v-if="design?.hero_image"
                     :src="design.hero_image"
                     alt=""
                     class="mt-5 max-h-48 w-full rounded-lg object-cover" />
            </header>

            <div class="space-y-8 px-6 py-8">
                <div v-if="!visibles.length" class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Agrega secciones para ver la página.
                </div>

                <nav v-if="indice.length && design?.show_index !== false"
                     class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Contenido</p>
                    <ol class="mt-2 grid gap-1 sm:grid-cols-2">
                        <li v-for="(titulo, posicion) in indice" :key="posicion" class="text-[11px] text-gray-600 dark:text-gray-300">
                            <span :class="['font-bold', acento.texto]">{{ posicion + 1 }}.</span>
                            {{ titulo }}
                        </li>
                    </ol>
                </nav>

                <template v-for="(seccion, posicion) in visibles" :key="posicion">
                    <!-- Datos destacados -->
                    <section v-if="seccion.kind === 'highlights'"
                             :class="['rounded-2xl border p-5', acento.suave, acento.borde]">
                        <p class="text-sm font-bold uppercase tracking-wide text-gray-800 dark:text-gray-100">
                            {{ seccion.title || 'Información clave' }}
                        </p>
                        <div class="mt-4 grid gap-4 sm:grid-cols-3">
                            <div v-for="(item, indiceItem) in seccion.items" :key="indiceItem">
                                <p :class="['text-2xl font-extrabold', acento.texto]">{{ item.value || '—' }}</p>
                                <p class="text-[11px] font-semibold text-gray-700 dark:text-gray-200">{{ item.label }}</p>
                                <p v-if="item.body" class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">{{ item.body }}</p>
                            </div>
                        </div>
                    </section>

                    <!-- Cláusulas numeradas -->
                    <section v-else-if="seccion.kind === 'legal_sections'">
                        <p v-if="seccion.title" class="text-base font-bold text-gray-900 dark:text-white">{{ seccion.title }}</p>
                        <div class="mt-3 space-y-6">
                            <div v-for="(item, indiceItem) in seccion.items" :key="indiceItem">
                                <h2 class="flex items-start gap-2 text-sm font-bold uppercase tracking-wide text-gray-900 dark:text-white">
                                    <span :class="['mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full text-[10px] font-bold text-white', acento.numero]">
                                        {{ numeros.get(posicion)?.[indiceItem] }}
                                    </span>
                                    {{ item.title || 'Sin título' }}
                                </h2>
                                <div class="contenido mt-2 text-gray-700 dark:text-gray-300" v-html="item.body"></div>
                            </div>
                        </div>
                    </section>

                    <!-- Aviso -->
                    <section v-else-if="seccion.kind === 'notice'"
                             :class="['rounded-xl border p-4', TONOS[seccion.tone] || TONOS.info]">
                        <p v-if="seccion.title" class="text-sm font-bold">{{ seccion.title }}</p>
                        <div class="contenido mt-1" v-html="seccion.body"></div>
                    </section>

                    <!-- Texto libre -->
                    <section v-else-if="seccion.kind === 'rich_text'">
                        <p v-if="seccion.title" class="text-base font-bold text-gray-900 dark:text-white">{{ seccion.title }}</p>
                        <div class="contenido mt-2 text-gray-700 dark:text-gray-300" v-html="seccion.body"></div>
                    </section>

                    <!-- Tarjetas -->
                    <section v-else-if="seccion.kind === 'cards'">
                        <p v-if="seccion.title" class="text-base font-bold text-gray-900 dark:text-white">{{ seccion.title }}</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div v-for="(item, indiceItem) in seccion.items"
                                 :key="indiceItem"
                                 class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ item.title }}</p>
                                <p class="mt-1 text-xs leading-relaxed text-gray-600 dark:text-gray-400">{{ item.body }}</p>
                                <a v-if="item.link"
                                   :href="item.link"
                                   class="mt-2 inline-block text-xs font-semibold underline"
                                   :class="acento.texto">{{ item.link }}</a>
                            </div>
                        </div>
                    </section>

                    <!-- Contacto -->
                    <section v-else-if="seccion.kind === 'contact'"
                             class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <p v-if="seccion.title" class="text-sm font-bold text-gray-900 dark:text-white">{{ seccion.title }}</p>
                        <ul class="mt-2 space-y-1">
                            <li v-for="(item, indiceItem) in seccion.items" :key="indiceItem" class="text-xs text-gray-600 dark:text-gray-300">
                                <span class="font-semibold text-gray-800 dark:text-gray-100">{{ item.label }}:</span>
                                <a v-if="item.link" :href="item.link" class="underline" :class="acento.texto">{{ item.value }}</a>
                                <span v-else>{{ item.value }}</span>
                            </li>
                        </ul>
                    </section>

                    <!-- Llamado a la acción -->
                    <section v-else-if="seccion.kind === 'cta'"
                             :class="['rounded-2xl p-6 text-white', acento.degradado]">
                        <p class="text-lg font-bold">{{ seccion.title }}</p>
                        <p v-if="seccion.body" class="mt-1 text-sm text-white/85">{{ seccion.body }}</p>
                        <span v-if="seccion.button_text"
                              class="mt-4 inline-block rounded-lg bg-white px-4 py-2 text-xs font-bold uppercase tracking-wide text-gray-900">
                            {{ seccion.button_text }}
                        </span>
                    </section>
                </template>
            </div>
        </div>
    </div>
</template>

<style scoped>
.contenido :deep(p) {
    margin-bottom: 0.75rem;
    font-size: 0.8125rem;
    line-height: 1.7;
}

.contenido :deep(p:last-child) {
    margin-bottom: 0;
}

.contenido :deep(h1),
.contenido :deep(h2) {
    margin: 1.25rem 0 0.5rem;
    font-size: 1rem;
    font-weight: 700;
}

.contenido :deep(h3),
.contenido :deep(h4) {
    margin: 1rem 0 0.375rem;
    font-size: 0.875rem;
    font-weight: 600;
}

.contenido :deep(ul) {
    margin-bottom: 0.75rem;
    padding-left: 1.25rem;
    list-style: disc;
    font-size: 0.8125rem;
    line-height: 1.7;
}

.contenido :deep(ol) {
    margin-bottom: 0.75rem;
    padding-left: 1.25rem;
    list-style: decimal;
    font-size: 0.8125rem;
    line-height: 1.7;
}

.contenido :deep(a) {
    text-decoration: underline;
}

.contenido :deep(strong) {
    font-weight: 700;
}

.contenido :deep(table) {
    width: 100%;
    margin-bottom: 0.75rem;
    font-size: 0.8125rem;
    border-collapse: collapse;
}

.contenido :deep(th),
.contenido :deep(td) {
    border: 1px solid #d1d5db;
    padding: 0.375rem 0.5rem;
    text-align: left;
}
</style>
