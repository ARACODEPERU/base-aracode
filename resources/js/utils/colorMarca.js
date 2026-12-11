/**
 * Utilidades de marca: los colores guardados en Configuraciones → Branding se
 * convierten en las variables CSS que consumen los tokens de Tailwind
 * (`--brand-primary`, `--brand-primary-light`, ...), definidos en
 * resources/css/app.css y en tailwind.config.js.
 *
 * Las variables guardan canales «R G B» (sin comas), que es el formato que
 * necesita `rgb(var(--brand-primary) / <alpha-value>)` para seguir respetando
 * la opacidad de cada utilidad de Tailwind.
 *
 * La paleta tiene dos modos (claro y oscuro) y varios roles: botones, enlaces,
 * encabezados, texto, tarjetas, sidebar, header y pie. Solo se aplica dentro
 * del panel con sesión iniciada.
 */

/** Roles configurables: etiqueta visible y colores de fábrica de cada modo. */
export const GRUPOS_PALETA = [
    {
        titulo: 'Botones y enlaces',
        roles: [
            { key: 'primary', label: 'Botones principales', claro: '#4361ee', oscuro: '#4361ee' },
            { key: 'buttonText', label: 'Texto de botones principales', claro: '#ffffff', oscuro: '#ffffff' },
            { key: 'secondary', label: 'Botones secundarios', claro: '#805dca', oscuro: '#805dca' },
            { key: 'secondaryText', label: 'Texto de botones secundarios', claro: '#ffffff', oscuro: '#ffffff' },
            { key: 'link', label: 'Enlaces', claro: '#4361ee', oscuro: '#93b4ff' },
        ],
    },
    {
        titulo: 'Textos',
        roles: [
            { key: 'heading', label: 'Encabezados', claro: '#0e1726', oscuro: '#ffffff' },
            { key: 'body', label: 'Texto normal', claro: '#3b3f5c', oscuro: '#888ea8' },
            { key: 'muted', label: 'Texto secundario', claro: '#888ea8', oscuro: '#6b7280' },
        ],
    },
    {
        titulo: 'Fondos y tarjetas',
        roles: [
            { key: 'bg', label: 'Fondo del contenido', claro: '#fafafa', oscuro: '#060818' },
            { key: 'card', label: 'Fondo de tarjetas', claro: '#ffffff', oscuro: '#0e1726' },
            { key: 'border', label: 'Bordes', claro: '#e0e6ed', oscuro: '#191e3a' },
        ],
    },
    {
        titulo: 'Menú lateral (sidebar)',
        roles: [
            { key: 'sidebarBg', label: 'Fondo del menú', claro: '#ffffff', oscuro: '#0e1726' },
            { key: 'sidebarText', label: 'Texto del menú', claro: '#3b3f5c', oscuro: '#e0e6ed' },
            { key: 'sidebarActiveBg', label: 'Fondo del ítem activo', claro: '#eaf1ff', oscuro: '#2a3550' },
            { key: 'sidebarActiveText', label: 'Texto del ítem activo', claro: '#4361ee', oscuro: '#ffffff' },
            { key: 'sidebarModuleActiveBg', label: 'Fondo del icono de módulo activo', claro: '#4361ee', oscuro: '#4361ee' },
            { key: 'sidebarModuleActiveText', label: 'Icono de módulo activo', claro: '#ffffff', oscuro: '#ffffff' },
        ],
    },
    {
        titulo: 'Formularios y tablas',
        roles: [
            { key: 'inputBg', label: 'Fondo de campos', claro: '#ffffff', oscuro: '#0e1726' },
            { key: 'inputText', label: 'Texto de los campos', claro: '#3b3f5c', oscuro: '#e0e6ed' },
            { key: 'tableBg', label: 'Fondo de tablas', claro: '#ffffff', oscuro: '#0e1726' },
            { key: 'tableHeaderBg', label: 'Fondo de cabecera de tabla', claro: '#f6f8fa', oscuro: '#191e3a' },
        ],
    },
    {
        titulo: 'Banner del campus',
        roles: [
            { key: 'bannerFrom', label: 'Banner de inicio (color inicial)', claro: '#4f46e5', oscuro: '#4f46e5' },
            { key: 'bannerTo', label: 'Banner de inicio (color final)', claro: '#7c3aed', oscuro: '#7c3aed' },
        ],
    },
    {
        titulo: 'Encabezado y pie',
        roles: [
            { key: 'headerBg', label: 'Fondo del encabezado', claro: '#ffffff', oscuro: '#0e1726' },
            { key: 'headerText', label: 'Texto del encabezado', claro: '#0e1726', oscuro: '#e0e6ed' },
            { key: 'footerBg', label: 'Fondo del pie', claro: '#fafafa', oscuro: '#060818' },
            { key: 'footerText', label: 'Texto del pie', claro: '#888ea8', oscuro: '#888ea8' },
        ],
    },
];

/** Todos los roles en una lista plana. */
export const ROLES_PALETA = GRUPOS_PALETA.flatMap((grupo) => grupo.roles);

/** Variable CSS que pinta cada rol. */
export const VARIABLE_POR_ROL = {
    primary: '--brand-primary',
    buttonText: '--brand-button-text',
    secondary: '--brand-secondary',
    secondaryText: '--brand-secondary-text',
    link: '--brand-link',
    heading: '--brand-heading',
    body: '--brand-body',
    muted: '--brand-muted',
    bg: '--brand-bg',
    card: '--brand-card',
    border: '--brand-border',
    sidebarBg: '--brand-sidebar-bg',
    sidebarText: '--brand-sidebar-text',
    sidebarActiveBg: '--brand-sidebar-active-bg',
    sidebarActiveText: '--brand-sidebar-active-text',
    sidebarModuleActiveBg: '--brand-sidebar-module-active-bg',
    sidebarModuleActiveText: '--brand-sidebar-module-active-text',
    bannerFrom: '--brand-banner-from',
    bannerTo: '--brand-banner-to',
    headerBg: '--brand-header-bg',
    headerText: '--brand-header-text',
    footerBg: '--brand-footer-bg',
    footerText: '--brand-footer-text',
    inputBg: '--brand-input-bg',
    inputText: '--brand-input-text',
    tableBg: '--brand-table-bg',
    tableHeaderBg: '--brand-table-header-bg',
};

/** Pares de color que deben distinguirse para que el texto se lea. */
const PARES_CONTRASTE = [
    { texto: 'body', fondo: 'bg', nombre: 'Texto normal sobre el fondo' },
    { texto: 'body', fondo: 'card', nombre: 'Texto normal sobre las tarjetas' },
    { texto: 'heading', fondo: 'card', nombre: 'Encabezados sobre las tarjetas' },
    { texto: 'muted', fondo: 'card', nombre: 'Texto secundario sobre las tarjetas' },
    { texto: 'sidebarText', fondo: 'sidebarBg', nombre: 'Texto del menú' },
    { texto: 'sidebarActiveText', fondo: 'sidebarActiveBg', nombre: 'Ítem activo del menú' },
    { texto: 'headerText', fondo: 'headerBg', nombre: 'Texto del encabezado' },
    { texto: 'footerText', fondo: 'footerBg', nombre: 'Texto del pie' },
    { texto: 'buttonText', fondo: 'primary', nombre: 'Texto de los botones principales' },
    { texto: 'secondaryText', fondo: 'secondary', nombre: 'Texto de los botones secundarios' },
    { texto: 'inputText', fondo: 'inputBg', nombre: 'Texto de los campos' },
    { texto: 'body', fondo: 'tableBg', nombre: 'Texto sobre las tablas' },
];

/** '#0188EE' (o '0188EE') a canales «1 136 238»; `null` si no es un hex válido. */
export function canalesRgb(hex) {
    const limpio = String(hex ?? '').trim().replace(/^#/, '');

    if (!/^[0-9a-fA-F]{6}$/.test(limpio)) {
        return null;
    }

    const valor = parseInt(limpio, 16);

    return `${(valor >> 16) & 255} ${(valor >> 8) & 255} ${valor & 255}`;
}

/**
 * Tinte claro de un color (fondos suaves de hover, badges y focos): el color
 * mezclado con blanco al 90 %. Sustituye a la constante `-light` de fábrica
 * cuando la instalación tiene una marca propia.
 */
export function tinteClaro(canales) {
    if (!canales) {
        return null;
    }

    return canales
        .split(' ')
        .map((canal) => Math.round(Number(canal) + (255 - Number(canal)) * 0.9))
        .join(' ');
}

/** Canales «R G B» a una lista de números. */
function canalesANumeros(canales) {
    return String(canales ?? '')
        .split(' ')
        .map((canal) => Number(canal));
}

/**
 * Variables CSS de marca a partir de los colores guardados. Sin color (nulo,
 * vacío o inválido) no se genera variable: el sistema conserva el valor de
 * fábrica que declara resources/css/app.css.
 */
export function variablesDeMarca({ primary = null, secondary = null } = {}) {
    const variables = {};
    const primario = canalesRgb(primary);
    const secundario = canalesRgb(secondary);

    if (primario) {
        variables['--brand-primary'] = primario;
        variables['--brand-primary-light'] = tinteClaro(primario);
    }

    if (secundario) {
        variables['--brand-secondary'] = secundario;
        variables['--brand-secondary-light'] = tinteClaro(secundario);
    }

    return variables;
}

/**
 * Variables de un modo de la paleta. Solo devuelve los roles que tienen un
 * color guardado y válido.
 *
 * @param {object|null} colores  { primary: '#...', ... }
 * @returns {Record<string,string>}
 */
export function variablesDeModo(colores = {}) {
    const variables = {};

    for (const rol of ROLES_PALETA) {
        const canales = canalesRgb(colores?.[rol.key]);

        if (!canales) {
            continue;
        }

        variables[VARIABLE_POR_ROL[rol.key]] = canales;

        if (rol.key === 'primary') {
            variables['--brand-primary-light'] = tinteClaro(canales);
        }

        if (rol.key === 'secondary') {
            variables['--brand-secondary-light'] = tinteClaro(canales);
        }
    }

    return variables;
}

/** Paleta efectiva: lo guardado sobre los colores de fábrica. */
export function paletaCompleta(paleta = {}) {
    const completar = (modo) => {
        const colores = {};

        for (const rol of ROLES_PALETA) {
            const valor = paleta?.[modo]?.[rol.key];

            colores[rol.key] = canalesRgb(valor) ? valor : rol[modo];
        }

        return colores;
    };

    return {
        claro: completar('claro'),
        oscuro: completar('oscuro'),
    };
}

/**
 * Paleta del alumno: la paleta general y, encima, los colores exclusivos del
 * rol de alumno guardados en `brand_palette.alumno`.
 */
export function paletaAlumno(paleta = {}) {
    const general = paletaCompleta(paleta);
    const alumno = paleta?.alumno ?? {};

    const completar = (modo) => {
        const colores = { ...general[modo] };

        for (const rol of ROLES_PALETA) {
            const valor = alumno?.[modo]?.[rol.key];

            if (canalesRgb(valor)) {
                colores[rol.key] = valor;
            }
        }

        return colores;
    };

    return { claro: completar('claro'), oscuro: completar('oscuro') };
}

/** Paleta efectiva de una sección: 'general' o 'alumno'. */
export function paletaDeSeccion(paleta = {}, seccion = 'general') {
    return seccion === 'alumno' ? paletaAlumno(paleta) : paletaCompleta(paleta);
}

/** Variables CSS de la paleta efectiva de un modo (para la vista previa). */
export function variablesDePaleta(paleta = {}, modo = 'claro', seccion = 'general') {
    const colores = paletaDeSeccion(paleta, seccion)[modo] ?? {};
    const variables = {};

    for (const [rol, variable] of Object.entries(VARIABLE_POR_ROL)) {
        const canales = canalesRgb(colores[rol]);

        if (canales) {
            variables[variable] = `rgb(${canales})`;
        }
    }

    const primario = canalesRgb(colores.primary);

    if (primario) {
        const tinte = tinteClaro(primario);
        variables['--brand-primary-light'] = `rgb(${tinte})`;
    }

    return variables;
}

/**
 * CSS que publica el layout del panel: un bloque para el modo claro y otro para
 * el oscuro. Sin colores guardados devuelve una cadena vacía y el panel usa los
 * valores de fábrica.
 */
export function cssDePaleta(paleta = {}, seccion = 'general') {
    const efectiva = paletaDeSeccion(paleta, seccion);
    const guardada = seccion === 'alumno' ? (paleta?.alumno ?? {}) : paleta;
    const bloque = (colores) =>
        Object.entries(variablesDeModo(colores))
            .map(([nombre, canales]) => `${nombre}:${canales};`)
            .join('');

    // En modo alumno se publican los colores del alumno y, si algún rol no
    // tiene color propio, el de la paleta general.
    const claro = bloque(seccion === 'alumno' ? efectiva.claro : guardada?.claro);
    const oscuro = bloque(seccion === 'alumno' ? efectiva.oscuro : guardada?.oscuro);

    return `${claro ? `:root{${claro}}` : ''}${oscuro ? `body.dark{${oscuro}}` : ''}`;
}

/** Luminancia relativa de un color hex, para calcular el contraste. */
function luminancia(hex) {
    const canales = canalesANumeros(canalesRgb(hex) ?? '0 0 0').map((canal) => {
        const valor = canal / 255;

        return valor <= 0.03928 ? valor / 12.92 : ((valor + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * canales[0] + 0.7152 * canales[1] + 0.0722 * canales[2];
}

/** Relación de contraste entre dos colores hex (1 a 21). */
export function contraste(hexA, hexB) {
    const a = luminancia(hexA);
    const b = luminancia(hexB);
    const claro = Math.max(a, b);
    const oscuro = Math.min(a, b);

    return (claro + 0.05) / (oscuro + 0.05);
}

/**
 * Avisos de bajo contraste de una paleta efectiva. Devuelve una lista con el
 * modo, el nombre del par y la relación medida.
 *
 * El umbral 4.5 es el mínimo de las guías de accesibilidad (WCAG AA) para
 * texto normal.
 */
export function avisosDeContraste(paleta = {}, umbral = 4.5, seccion = 'general') {
    const completa = paletaDeSeccion(paleta, seccion);
    const avisos = [];

    for (const modo of ['claro', 'oscuro']) {
        const colores = completa[modo];

        for (const par of PARES_CONTRASTE) {
            const relacion = contraste(colores[par.texto], colores[par.fondo]);

            if (relacion < umbral) {
                avisos.push({
                    modo,
                    nombre: par.nombre,
                    relacion: Math.round(relacion * 100) / 100,
                });
            }
        }

    }

    return avisos;
}
