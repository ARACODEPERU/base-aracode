<script setup>
    // Asumiendo que usas Pinia para el store
    import { useAppStore } from '@/stores/index';
    import { computed, ref, onMounted, onUnmounted, watch } from 'vue';
    import VueCollapsible from 'vue-height-collapsible/vue3';
    import { Link, usePage } from '@inertiajs/vue3';
    import menuData from './MenuData.js';
    import { configureSocialeventsMenu } from 'Modules/Socialevents/Resources/assets/js/Menu.js';
    import { puedeVerMisPagos } from 'Modules/Socialevents/Resources/assets/js/utils/organizationPaymentsAccess.js';
    import { Tooltip, Popover } from 'ant-design-vue'
    import { useSidebarEditor } from 'Modules/Security/Resources/assets/js/Composables/useSidebarEditor';

    const store = useAppStore();
    const xasset = assetUrl;
    const page = usePage();
    const sportsOrganization = computed(() => page.props.sportsOrganization || {});

    watch(sportsOrganization, (state) => {
        const index = menuData.value.findIndex((menu) => menu.permissions === 'even_dashboard');
        if (index >= 0) {
            menuData.value[index] = configureSocialeventsMenu(Boolean(state.mode));
        }
    }, { immediate: true, deep: true });


    // Colapsado por defecto en modo collapsible-vertical; expandido al activar toggle (store.sidebar)
    const isCollapsed = computed(() => {
        return store.menu === 'collapsible-vertical' && !store.sidebar;
    });

    // Estado para controlar qué sección está expandida
    const expandedSections = ref({});

    // Estado para manejar la URL actual y restaurar estados
    const currentPath = ref('');

    // Estado para controlar qué módulo está activo
    const activeModule = ref('Dashboard'); // Por defecto el módulo edit está activo
    const optionsDefault = menuData.value[0] ?? [];
    // Estado para almacenar las opciones del módulo activo
    const moduleSelected = ref([]);

    // Estado para controlar la opción activa actual
    const activeOption = ref(null);
    const activeSubOption = ref(null);
    const isOptionsLoading = ref(true);
    const activeModuleTooltip = ref(null);
    let optionsLoadingTimer = null;

    const permissions = computed(() => page.props.auth?.permissions || []);
    const permissionsKey = computed(() => permissions.value.join('|'));

    const hasPermission = (permission) => {
        if (!permission) {
            return true;
        }

        if (Array.isArray(permission)) {
            return permission.some((item) => permissions.value.includes(item));
        }

        return permissions.value.includes(permission);
    };

    // Modo Super Editor: ver useSidebarEditor.
    const editor = useSidebarEditor(hasPermission);

    const findAllowedModule = (moduleText) => {
        return menuData.value.find((module) => module.text === moduleText && hasPermission(module.permissions));
    };

    const rolesSesion = computed(() => page.props.auth?.roles || []);

    /**
     * Filas marcadas con `organizationOnly` (por ejemplo "Mis pagos" del módulo
     * deportivo): solo las ve el organizador con cuenta propia en modo Gestión
     * Deportiva, no el superadministrador ni la vista clásica de Eventos.
     */
    const restriccionOrganizacion = (opcion) => {
        return ! opcion.organizationOnly || puedeVerMisPagos(sportsOrganization.value, rolesSesion.value);
    };

    const visibleOptions = computed(() => {
        return (moduleSelected.value?.items || []).filter((option) =>
            editor.reveals(option.permissions)
            && !(sportsOrganization.value.mode && option.sportsHidden)
            && !(option.superAdminOnly && ! rolesSesion.value.some((role) => ['admin', 'Administrador'].includes(role)))
            && restriccionOrganizacion(option)
        );
    });

    /** Módulos del rail izquierdo: sin permiso no se monta Tooltip ni wrapper (evita huecos). */
    const visibleModules = computed(() => {
        return menuData.value.filter((menu) => editor.reveals(menu.permissions));
    });

    const visibleSubOptions = (option) => {
        return (option?.items || []).filter((subOption) =>
            editor.reveals(subOption.permissions)
            && !(subOption.superAdminOnly && ! rolesSesion.value.some((role) => ['admin', 'Administrador'].includes(role)))
            && restriccionOrganizacion(subOption)
        );
    };

    const isExpandableOption = (option) => visibleSubOptions(option).length > 0;

    const normalizeRoutePath = (url) => {
        if (!url || url === 'module') {
            return null;
        }

        try {
            const parsedUrl = new URL(url, window.location.origin);
            const routePath = `${parsedUrl.pathname}${parsedUrl.search}`;

            if (routePath.length > 1 && routePath.endsWith('/')) {
                return routePath.slice(0, -1);
            }

            return routePath || '/';
        } catch (error) {
            if (typeof url !== 'string') {
                return null;
            }

            const [pathPart, queryPart] = url.split('?');
            const normalizedPath = pathPart.length > 1 && pathPart.endsWith('/') ? pathPart.slice(0, -1) : pathPart;

            return queryPart ? `${normalizedPath}?${queryPart}` : normalizedPath;
        }
    };

    const stripRouteQuery = (url) => {
        const normalizedRoute = normalizeRoutePath(url);

        return normalizedRoute ? normalizedRoute.split('?')[0] : null;
    };

    const routesMatch = (candidateRoute, currentRoute) => {
        const normalizedCandidate = normalizeRoutePath(candidateRoute);
        const normalizedCurrent = normalizeRoutePath(currentRoute);

        if (!normalizedCandidate || !normalizedCurrent) {
            return false;
        }

        return normalizedCandidate === normalizedCurrent || stripRouteQuery(normalizedCandidate) === stripRouteQuery(normalizedCurrent);
    };

    const persistSidebarSelection = ({ moduleText = null, optionText = null, subOptionText = null, expandedSection = null }) => {
        if (moduleText) {
            localStorage.setItem('activeModule', moduleText);
        } else {
            localStorage.removeItem('activeModule');
        }

        localStorage.removeItem('moduleSelected');

        if (optionText) {
            localStorage.setItem('activeOption', optionText);
        } else {
            localStorage.removeItem('activeOption');
        }

        if (subOptionText) {
            localStorage.setItem('activeSubOption', subOptionText);
        } else {
            localStorage.removeItem('activeSubOption');
        }

        if (expandedSection) {
            localStorage.setItem('expandedSections', JSON.stringify(expandedSection));
        } else {
            localStorage.removeItem('expandedSections');
        }
    };

    const findMatchingOptionState = (option, routePath) => {
        if (!hasPermission(option?.permissions)) {
            return null;
        }

        if (routesMatch(option?.route, routePath)) {
            return {
                optionText: option.text,
                subOptionText: null,
                expandedSection: null,
            };
        }

        for (const subOption of visibleSubOptions(option)) {
            if (routesMatch(subOption?.route, routePath)) {
                return {
                    optionText: option.text,
                    subOptionText: subOption.text,
                    expandedSection: option.text,
                };
            }
        }

        return null;
    };

    const resolveSidebarRouteState = (url) => {
        const routePath = normalizeRoutePath(url);
        currentPath.value = routePath ?? '';

        if (!routePath) {
            return null;
        }

        for (const module of menuData.value) {
            if (!hasPermission(module?.permissions)) {
                continue;
            }

            for (const option of (module?.items || [])) {
                const matchingOption = findMatchingOptionState(option, routePath);

                if (matchingOption) {
                    return {
                        module,
                        ...matchingOption,
                    };
                }
            }

            if (routesMatch(module?.route, routePath)) {
                return {
                    module,
                    optionText: null,
                    subOptionText: null,
                    expandedSection: null,
                };
            }
        }

        return null;
    };

    const applySidebarState = ({ module, optionText = null, subOptionText = null, expandedSection = null }) => {
        activeModule.value = module?.text || 'Dashboard';
        showOptionsLoading();
        moduleSelected.value = module || [];
        activeOption.value = optionText;
        activeSubOption.value = subOptionText;
        expandedSections.value = expandedSection;

        persistSidebarSelection({
            moduleText: module?.text ?? null,
            optionText,
            subOptionText,
            expandedSection,
        });

        hideOptionsLoading();
    };

    const showOptionsLoading = () => {
        isOptionsLoading.value = true;
        window.clearTimeout(optionsLoadingTimer);
    };

    const hideOptionsLoading = () => {
        window.clearTimeout(optionsLoadingTimer);
        optionsLoadingTimer = window.setTimeout(() => {
            isOptionsLoading.value = false;
        }, 260);
    };

    const resolveInitialModule = () => {
        const savedModule = localStorage.getItem('activeModule');

        if (savedModule) {
            const allowedModule = findAllowedModule(savedModule);

            if (allowedModule) {
                return allowedModule;
            }
        }

        return menuData.value.find((module) => hasPermission(module.permissions)) || optionsDefault;
    };

    const restoreSidebarState = () => {
        const module = resolveInitialModule();
        currentPath.value = normalizeRoutePath(page.url) ?? '';

        activeModule.value = module?.text || 'Dashboard';
        showOptionsLoading();
        moduleSelected.value = module || [];
        activeOption.value = null;
        activeSubOption.value = null;

        const savedExpandedSections = localStorage.getItem('expandedSections');
        if (savedExpandedSections) {
            try {
                expandedSections.value = JSON.parse(savedExpandedSections);
            } catch (e) {
                expandedSections.value = {};
            }
        } else {
            expandedSections.value = {};
        }

        localStorage.removeItem('moduleSelected');

        const savedActiveOption = localStorage.getItem('activeOption');
        const savedActiveSubOption = localStorage.getItem('activeSubOption');

        if (savedActiveOption && (module?.items || []).some((option) => option.text === savedActiveOption && hasPermission(option.permissions))) {
            activeOption.value = savedActiveOption;
            expandedSections.value = savedActiveOption;
        }

        if (savedActiveSubOption) {
            activeSubOption.value = savedActiveSubOption;
        }

        hideOptionsLoading();
    };

    const syncSidebarFromRoute = () => {
        const routeState = resolveSidebarRouteState(page.url);

        if (routeState) {
            applySidebarState(routeState);
            return;
        }

        restoreSidebarState();
    };

    // Función para manejar clicks en los botones de módulos
    const handleModuleClick = (module) => {
        // En modo editor se puede abrir cualquier módulo para configurarlo,
        // aunque el rol actual no tenga su permiso.
        if (!editor.reveals(module.permissions)) {
            return;
        }

        activeModuleTooltip.value = null;
        activeModule.value = module.text; // Guardar el módulo activo
        moduleSelected.value = module || []; // Cargar las opciones del módulo

        // Guardar solo claves estables; el contenido del menu debe venir siempre de MenuData.
        showOptionsLoading();
        localStorage.setItem('activeModule', module.text);
        localStorage.removeItem('moduleSelected');

        // Actualizar las secciones expandidas si es necesario
        if (module && module.items) {
            expandedSections.value = module.text;
            localStorage.setItem('expandedSections', JSON.stringify(expandedSections.value));
        }

        hideOptionsLoading();
    };

    // Función para manejar clicks en opciones principales
    const handleOptionClick = (optionText, hasChildren = false) => {
        const isClosing = hasChildren && expandedSections.value === optionText;
        expandedSections.value = isClosing ? null : optionText;
        // Actualizar la opción activa
        activeOption.value = isClosing ? null : optionText;
        activeSubOption.value = null; // Resetear subopción

        // Guardar estado
        if (isClosing) {
            localStorage.removeItem('expandedSections');
            localStorage.removeItem('activeOption');
            localStorage.removeItem('activeSubOption');
            return;
        }

        localStorage.setItem('expandedSections', JSON.stringify(expandedSections.value));
        localStorage.setItem('activeOption', optionText);
        localStorage.removeItem('activeSubOption');
    };

    // Función para manejar clicks en subopciones
    const handleSubOptionClick = (optionText, subOptionText) => {
        // Actualizar opciones activas
        activeOption.value = optionText;
        activeSubOption.value = subOptionText;

        // Asegurar que la sección esté expandida
        expandedSections.value = optionText;

        // Guardar estado
        localStorage.setItem('expandedSections', JSON.stringify(expandedSections.value));
        localStorage.setItem('activeOption', optionText);
        localStorage.setItem('activeSubOption', subOptionText);
    };

    onMounted(() => {
        syncSidebarFromRoute();
    });

    watch(permissionsKey, () => {
        syncSidebarFromRoute();
    });

    watch(() => page.url, () => {
        syncSidebarFromRoute();
    });

    watch(isCollapsed, (collapsed) => {
        if (!collapsed) {
            activeModuleTooltip.value = null;
        }
    });

    onUnmounted(() => {
        window.clearTimeout(optionsLoadingTimer);
    });

    watch(() => page.props.auth, (newAuth, oldAuth) => {
        // Si el usuario cambió o se desautenticó
        if (!newAuth?.user || newAuth?.user !== oldAuth?.user) {
            //clearSidebarState();
        }
    }, { deep: true });


    const getImage = (path) => {
        return xasset + 'storage/'+ path;
    }

    const showModuleTooltip = (moduleText) => {
        if (!isCollapsed.value) {
            activeModuleTooltip.value = null;
            return;
        }

        activeModuleTooltip.value = moduleText;
    };

    const hideModuleTooltip = (moduleText = null) => {
        if (moduleText && activeModuleTooltip.value !== moduleText) {
            return;
        }

        activeModuleTooltip.value = null;
    };

    const isDashboardOption = (option) => option?.dashboard === true;
    const isOptionActive = (option) => activeOption.value === option?.text;
    const isOptionExpanded = (option) => expandedSections.value === option?.text && !isOptionActive(option);

    /*
     * Clases del enlace de una opción del menú.
     *
     * Las ramas son excluyentes a propósito: ni el fondo ni el borde del estado
     * activo pueden convivir con los de la fila en reposo (`bg-white/70` y
     * `border-transparent` en claro, `bg-slate-800/80` en oscuro). Cuando
     * convivían, ganaba la clase base y los estados destacados se quedaban sin
     * su color de marca.
     */
    const optionLinkClasses = (option) => {
        if (isDashboardOption(option)) {
            return [
                'border bg-gradient-to-br shadow-sm',
                isOptionActive(option)
                    ? 'border-primary from-primary via-primary to-primary/90 text-white shadow-lg shadow-primary/30 dark:border-primary'
                    : 'border-primary/25 from-white via-primary-light to-primary-light text-primary shadow-primary/10 hover:border-primary/50 hover:shadow-md hover:shadow-primary/20 dark:border-primary/30 dark:from-slate-800 dark:via-slate-800 dark:to-primary/15 dark:text-white dark:shadow-primary/20 dark:hover:border-primary/60',
            ];
        }

        if (isOptionActive(option)) {
            return 'border-primary/40 bg-primary-light text-primary shadow-sm shadow-primary/15 dark:border-primary/40 dark:bg-primary/20 dark:text-white dark:shadow-primary/20';
        }

        if (isOptionExpanded(option)) {
            return 'border-secondary/40 bg-secondary-light text-secondary shadow-sm shadow-secondary/15 dark:border-secondary/40 dark:bg-secondary/20 dark:text-white dark:shadow-secondary/20';
        }

        return 'border-transparent bg-white/70 dark:bg-slate-800/80';
    };

    const optionIconBoxClasses = (option) => {
        if (isDashboardOption(option)) {
            return isOptionActive(option)
                ? 'bg-white/20 text-white shadow-sm'
                : 'bg-primary-light text-primary shadow-sm shadow-primary/15 dark:bg-primary/20 dark:text-white';
        }

        return isOptionActive(option)
            ? 'bg-primary/15 text-primary dark:bg-primary/25 dark:text-white'
            : 'bg-slate-100 text-slate-500 group-hover:bg-secondary-light group-hover:text-secondary dark:bg-slate-700 dark:text-slate-300 dark:group-hover:bg-secondary/20 dark:group-hover:text-white';
    };

    const optionIconClasses = (option) => {
        if (isDashboardOption(option)) {
            return isOptionActive(option)
                ? 'text-white'
                : 'text-primary dark:text-white';
        }

        return 'text-current';
    };

    const optionTextClasses = (option) => {
        if (isDashboardOption(option)) {
            return isOptionActive(option)
                ? 'text-white'
                : 'text-primary dark:text-white';
        }

        if (isOptionActive(option)) {
            return 'text-primary dark:text-white';
        }

        return 'text-slate-700 group-hover:text-slate-900 dark:text-slate-300 dark:group-hover:text-white';
    };

    const dashboardBadgeClasses = (option) => {
        return isOptionActive(option)
            ? 'bg-white/20 text-white'
            : 'bg-primary-light text-primary dark:bg-primary/20 dark:text-white';
    };

    const isNewBadge = (badge) => {
        return typeof badge === 'string' && badge.trim().toLowerCase() === 'nuevo';
    };

    const badgeClasses = (badge) => {
        if (isNewBadge(badge)) {
            return 'bg-blue-100 text-blue-800 ring-1 ring-blue-300 shadow-sm shadow-blue-100/70 dark:bg-blue-500/15 dark:text-blue-200 dark:ring-blue-400/35 dark:shadow-blue-950/30';
        }

        return 'bg-slate-100 text-slate-600 ring-1 ring-slate-200 dark:bg-slate-700/70 dark:text-slate-200 dark:ring-slate-600';
    };

    const badgeBaseClasses = 'ml-2 inline-flex shrink-0 items-center rounded-full px-1.5 py-0.5 text-[9px] font-bold uppercase leading-none tracking-[0.08em]';

    /*
     * Color de los tooltips de los módulos: el secundario de la marca.
     *
     * Se pasa la variable y no un valor fijo para que el globito siga a la
     * identidad del cliente; el layout publica `--brand-secondary` en `:root`
     * porque ant-design-vue monta el tooltip fuera del contenedor de la página.
     */
    const colorTooltip = 'rgb(var(--brand-secondary))';
    const fontTitleTooltip = 'font-bold text-gray-200';

</script>

<template>
    <div :class="{ 'dark': store.semidark || store.theme === 'dark' }">
        <nav
            class="sidebar fixed min-h-screen h-full top-0 bottom-0 shadow-[5px_0_25px_0_rgba(94,92,154,0.1)] dark:shadow-[5px_0_25px_0_rgba(0,0,0,0.3)] z-50 transition-all duration-300"
            :class="isCollapsed ? 'w-[70px]' : 'w-[300px]'"
        >
            <div id="divSiempreVisible" class="bg-white dark:bg-slate-800 h-full flex overflow-hidden">
                <!-- BOTONES MODULOS -->
                <div
                    class="flex flex-col w-[70px] min-w-[70px] items-center bg-primary-light dark:bg-slate-700 border-r border-slate-200/50 dark:border-slate-600/50 pt-4 pb-2.5 h-full z-10"
                >
                    <div class="mb-6 flex h-10 w-10 items-center justify-center rounded-xl bg-primary-light text-white shadow-sm dark:bg-primary/30 ">
                        <Link :href="route('dashboard')" class="text-center">
                            <template v-if="store.theme === 'light' || store.theme === 'system'">
                                <img v-if="$page.props.company.isotipo == '/img/isotipo.png'" class="w-8 h-8" :src="xasset+$page.props.company.isotipo" alt="" />
                                <img v-else class="w-8 h-8" :src="xasset+'storage/'+$page.props.company.isotipo" alt="" />
                            </template>
                            <template v-if="store.theme === 'dark'">
                                <img v-if="$page.props.company.isotipo_negative == '/img/isotipo_negativo.png'" :src="`${xasset}/img/isotipo_negativo.png`" alt="Logo" class="w-8 h-8" />
                                <img v-else :src="`${xasset}storage/${$page.props.company.isotipo_negative}`" alt="Logo" class="w-8 h-8" />
                            </template>
                        </Link>
                    </div>

                    <div class="flex-1 overflow-hidden flex flex-col">
                        <div class="flex-1 overflow-y-auto pb-3 min-w-[70px] ">
                            <perfect-scrollbar
                                :options="{
                                    swipeEasing: true,
                                    wheelPropagation: false
                                }"
                                class="h-full"
                            >
                                <div class="w-full flex flex-col gap-3 items-center py-3">
                                    <template v-for="menu in visibleModules" :key="menu.text">
                                        <template v-if="menu.route == null">
                                            <Tooltip
                                                :color="colorTooltip"
                                                placement="right"
                                                :open="activeModuleTooltip === menu.text && isCollapsed"
                                                :mouseLeaveDelay="0"
                                                :destroyTooltipOnHide="true"
                                            >
                                                <template #title>
                                                    <span class="uppercase" :class="fontTitleTooltip">{{ menu.text }}</span>
                                                </template>
                                                <button
                                                    v-bind="editor.rowAttrs(menu, 'módulo', 'corner')"
                                                    @click="handleModuleClick(menu)"
                                                    @mouseenter="showModuleTooltip(menu.text)"
                                                    @mouseleave="hideModuleTooltip(menu.text)"
                                                    @focus="showModuleTooltip(menu.text)"
                                                    @blur="hideModuleTooltip(menu.text)"
                                                    class="group relative w-12 h-12 rounded-xl flex items-center justify-center hover:bg-primary-light dark:hover:bg-primary/20 transition-all duration-200 hover:scale-105 hover:shadow-sm hover:shadow-primary/25 dark:hover:shadow-primary/20"
                                                    :class="activeModule === menu.text ? 'brand-module-active bg-primary text-white hover:bg-primary/90 shadow-md shadow-primary/30' : ''"
                                                >
                                                    <font-awesome-icon
                                                        :icon="menu.icom"
                                                        :class="activeModule === menu.text ? 'text-white' : 'ri-layout-grid-line text-xl text-slate-600 dark:text-slate-300 group-hover:text-primary dark:group-hover:text-primary transition-colors'"
                                                    />
                                                    <!-- Badge indicador activo -->
                                                    <div v-if="activeModule === menu.text" class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-green-400 border-2 border-white dark:border-gray-800"></div>
                                                    <!-- Badge PIN pendiente (solo Salud) -->
                                                    <div
                                                        v-if="menu.text === 'Salud' && page.props.health?.currentDoctor && !page.props.health?.currentDoctor?.has_custom_pin"
                                                        class="absolute -top-0.5 -right-0.5 w-[22px] h-[22px] rounded-full bg-red-500 border-[3px] border-white dark:border-gray-800 flex items-center justify-center shadow-sm shadow-red-400/50 animate-pulse z-10"
                                                        title="PIN de firma pendiente de cambio"
                                                    >
                                                        <span class="text-white text-[10px] font-extrabold leading-none mt-[-1px]">!</span>
                                                    </div>
                                                </button>
                                            </Tooltip>
                                        </template>
                                         <template v-else-if="menu.route == 'module'">
                                            <Tooltip
                                                :color="colorTooltip"
                                                placement="right"
                                                :open="activeModuleTooltip === menu.text && isCollapsed"
                                                :mouseLeaveDelay="0"
                                                :destroyTooltipOnHide="true"
                                            >
                                                <template #title>
                                                    <span class="uppercase" :class="fontTitleTooltip">{{ menu.text }}</span>
                                                </template>
                                                <button
                                                    v-bind="editor.rowAttrs(menu, 'módulo', 'corner')"
                                                    @click="handleModuleClick(menu)"
                                                    @mouseenter="showModuleTooltip(menu.text)"
                                                    @mouseleave="hideModuleTooltip(menu.text)"
                                                    @focus="showModuleTooltip(menu.text)"
                                                    @blur="hideModuleTooltip(menu.text)"
                                                    class="group relative w-12 h-12 rounded-xl flex items-center justify-center hover:bg-primary-light dark:hover:bg-primary/20 transition-all duration-200 hover:scale-105 hover:shadow-sm hover:shadow-primary/25 dark:hover:shadow-primary/20"
                                                    :class="activeModule === menu.text ? 'brand-module-active bg-primary text-white hover:bg-primary/90 shadow-md shadow-primary/30' : ''"
                                                >
                                                    <font-awesome-icon
                                                        :icon="menu.icom"
                                                        :class="activeModule === menu.text ? 'text-white' : 'ri-layout-grid-line text-xl text-slate-600 dark:text-slate-300 group-hover:text-primary dark:group-hover:text-primary transition-colors'"
                                                    />
                                                    <!-- Badge indicador activo -->
                                                    <div v-if="activeModule === menu.text" class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-green-400 border-2 border-white dark:border-gray-800"></div>
                                                    <!-- Badge PIN pendiente (solo Salud) - sobreescribe al badge activo cuando existe -->
                                                    <div
                                                        v-if="menu.text === 'Salud' && page.props.health?.currentDoctor && !page.props.health?.currentDoctor?.has_custom_pin"
                                                        class="absolute -top-0.5 -right-0.5 w-[22px] h-[22px] rounded-full bg-red-500 border-[3px] border-white dark:border-gray-800 flex items-center justify-center shadow-sm shadow-red-400/50 animate-pulse z-10"
                                                        title="PIN de firma pendiente de cambio"
                                                    >
                                                        <span class="text-white text-[10px] font-extrabold leading-none mt-[-1px]">!</span>
                                                    </div>
                                                </button>
                                            </Tooltip>
                                        </template>
                                        <template v-else>
                                            <Tooltip
                                                :color="colorTooltip"
                                                placement="right"
                                                :open="activeModuleTooltip === menu.text && isCollapsed"
                                                :mouseLeaveDelay="0"
                                                :destroyTooltipOnHide="true"
                                            >
                                                <template #title>
                                                    <span class="uppercase" :class="fontTitleTooltip">{{ menu.text }}</span>
                                                </template>
                                                <Link
                                                    :href="menu.route"
                                                    v-bind="editor.rowAttrs(menu, 'módulo', 'corner')"
                                                    @click="handleModuleClick(menu)"
                                                    @mouseenter="showModuleTooltip(menu.text)"
                                                    @mouseleave="hideModuleTooltip(menu.text)"
                                                    @focus="showModuleTooltip(menu.text)"
                                                    @blur="hideModuleTooltip(menu.text)"
                                                    class="group relative w-12 h-12 rounded-xl flex items-center justify-center hover:bg-primary-light dark:hover:bg-primary/20 transition-all duration-200 hover:scale-105 hover:shadow-sm hover:shadow-primary/25 dark:hover:shadow-primary/20"
                                                    :class="activeModule === menu.text ? 'brand-module-active bg-primary text-white hover:bg-primary/90 shadow-md shadow-primary/30' : ''"
                                                >
                                                    <font-awesome-icon
                                                        :icon="menu.icom"
                                                        :class="activeModule === menu.text ? 'text-white' : 'ri-layout-grid-line text-xl text-slate-600 dark:text-slate-300 group-hover:text-primary dark:group-hover:text-primary transition-colors'"
                                                    />
                                                    <!-- Badge indicador activo -->
                                                    <div v-if="activeModule === menu.text" class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-green-400 border-2 border-white dark:border-gray-800"></div>
                                                </Link>
                                            </Tooltip>
                                        </template>
                                    </template>
                                </div>
                            </perfect-scrollbar>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 items-end pb-0">
                        <!-- Settings -->
                        <!-- <button
                            @click="handleModuleClick({text: 'settings', icon: 'ri-settings-3-line'})"
                            class="group relative w-12 h-12 rounded-xl flex items-center justify-center hover:bg-primary-light dark:hover:bg-primary/20 transition-all duration-200 hover:scale-105 hover:shadow-sm hover:shadow-primary/25 dark:hover:shadow-primary/20"
                            :class="activeModule === 'settings' ? 'bg-blue-500 text-white hover:bg-blue-600 shadow-md' : ''"
                        >
                            <i :class="activeModule === 'settings' ? 'text-white' : 'ri-settings-3-line text-xl text-slate-600 dark:text-slate-400 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors'"></i>
                            <div v-if="activeModule === 'settings'" class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-green-400 border-2 border-white"></div>
                        </button> -->

                        <!-- Avatar alineado con el footer -->
                        <Link
                            :href="route('profile.edit')"
                            class="group relative w-12 h-12 rounded-xl flex items-center justify-center transition-all duration-200 hover:scale-105 hover:shadow-primary/25 dark:hover:shadow-primary/20"
                            :class="activeModule === 'profile' ? 'brand-module-active bg-primary text-white hover:bg-primary/90 shadow-md shadow-primary/30' : ''"
                        >
                            <div class="h-10 w-10 rounded-full ring-2 ring-primary/30 dark:ring-primary/40 overflow-hidden bg-primary-light dark:bg-primary/20 p-0.5">
                                <img v-if="$page.props.auth.user.avatar" class="rounded-full" :src="getImage($page.props.auth.user.avatar)" alt="" />
                                <img v-else :src="`https://ui-avatars.com/api/?name=${$page.props.auth.user.name}&size=150&rounded=true`" class="rounded-full" :alt="$page.props.auth.user.name"/>
                            </div>
                            <!-- Badge indicador activo -->
                            <div v-if="activeModule === 'profile'" class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-green-400 border-2 border-white"></div>
                        </Link>
                    </div>
                </div>
                <!-- END BOTONES MODULOS -->
                <!--Opciones de módulos -->
                <div class="relative flex min-w-[195px] flex-1 flex-col overflow-hidden bg-slate-50/80 dark:bg-slate-900/30">
                    <div class="border-b border-slate-200/70 px-4 pb-4 pt-5 dark:border-slate-700/60">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Modulo activo</p>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-sm shadow-primary/30">
                                <font-awesome-icon v-if="moduleSelected.icom" :icon="moduleSelected.icom" class="text-sm" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="truncate text-lg font-bold text-slate-800 dark:text-slate-100">
                                    {{ moduleSelected.text || 'Dashboard' }}
                                </h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Opciones disponibles</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 overflow-hidden px-3 py-4">
                        <perfect-scrollbar
                            :options="{
                                swipeEasing: true,
                                wheelPropagation: false,
                                suppressScrollX: true
                            }"
                            class="h-full"
                        >
                        <!-- Aviso del Modo Super Editor.
                             Es solo texto: no captura el puntero, para que si cae
                             encima de un control de la página el click siga
                             siendo del control. -->
                        <div
                            v-if="editor.active"
                            class="pointer-events-none mb-3 rounded-xl border border-primary/30 bg-primary-light/70 px-3 py-2 text-[11px] leading-relaxed text-primary select-none dark:border-primary/40 dark:bg-primary/15 dark:text-white"
                        >
                            Modo editor activo: pasa el mouse por una opción y usa el engrane para elegir qué roles
                            pueden verla. Las filas con 🔒 no son accesibles con tu rol y se muestran solo para
                            configurarlas.
                        </div>

                        <!-- Opciones dinámicas del módulo activo -->
                        <div v-if="isOptionsLoading" class="space-y-3">
                            <div v-for="item in 5" :key="item" class="flex items-center gap-3 rounded-xl border border-slate-200/60 bg-white/70 px-3 py-3 dark:border-slate-700/60 dark:bg-slate-800/70">
                                <div class="sidebar-skeleton h-9 w-9 shrink-0 rounded-lg"></div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="sidebar-skeleton h-3 w-4/5 rounded"></div>
                                    <div class="sidebar-skeleton h-2.5 w-1/2 rounded"></div>
                                </div>
                            </div>
                        </div>
                        <TransitionGroup v-else name="sidebar-option" tag="div" class="space-y-2">
                            <div
                                v-for="(option, index) in visibleOptions"
                                :key="option.text"
                                class="sidebar-option-item group relative"
                                :class="{ 'super-editor-locked': editor.isLocked(option.permissions) }"
                                :style="{ transitionDelay: `${Math.min(index * 45, 180)}ms` }"
                                v-bind="editor.rowAttrs(option, 'opción de menú', 'before-end')"
                                @click.capture="editor.guardClick($event, option)"
                            >
                                <template v-if="isExpandableOption(option)">
                                    <button
                                        @click="handleOptionClick(option.text, true)"
                                        class="group w-full rounded-xl border px-3 py-2.5 text-left shadow-sm shadow-slate-100/80 transition-all duration-200 hover:border-secondary/40 hover:bg-secondary-light hover:shadow-secondary/15 dark:shadow-slate-950/20 dark:hover:border-secondary/40 dark:hover:bg-secondary/20"
                                        :class="optionLinkClasses(option)"
                                    >
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center space-x-3">
                                                <div
                                                    class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg transition-all duration-200"
                                                    :class="optionIconBoxClasses(option)"
                                                >
                                                    <font-awesome-icon
                                                        v-if="option.icom"
                                                        :icon="option.icom"
                                                        class="ri-input-method-line text-sm"
                                                        :class="optionIconClasses(option)"
                                                    />
                                                </div>
                                                <div class="flex min-w-0 flex-col">
                                                    <div class="flex min-w-0 items-center">
                                                        <span class="text-sm font-semibold leading-tight break-words" :class="optionTextClasses(option)">{{ option.text }}</span>
                                                    </div>
                                                    <span class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">{{ visibleSubOptions(option).length }} opciones</span>
                                                </div>
                                            </div>
                                            <div class="flex flex-shrink-0 items-center gap-2 pl-2">
                                                <span
                                                    v-if="option.badge"
                                                    :class="[badgeBaseClasses, badgeClasses(option.badge)]"
                                                >
                                                    {{ option.badge }}
                                                </span>
                                                <i
                                                   class="ri-arrow-down-s-line text-slate-400 dark:text-slate-500 text-sm transition-transform flex-shrink-0"
                                                   :class="{ 'rotate-180': activeOption === option.text }"
                                                ></i>
                                            </div>
                                        </div>
                                    </button>
                                </template>
                                <template v-else>
                                    <Link
                                        :href="option.route"
                                        @click="handleOptionClick(option.text)"
                                        class="group relative block w-full overflow-hidden rounded-xl border px-3 py-2.5 text-left shadow-sm shadow-slate-100/80 transition-all duration-200 hover:border-secondary/40 hover:bg-secondary-light hover:shadow-secondary/15 dark:shadow-slate-950/20 dark:hover:border-secondary/40 dark:hover:bg-secondary/20"
                                        :class="optionLinkClasses(option)"
                                    >
                                        <div class="relative flex items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center space-x-3">
                                                <div
                                                    class="flex flex-shrink-0 items-center justify-center rounded-lg transition-all duration-200"
                                                    :class="isDashboardOption(option) ? 'h-10 w-10 ' + optionIconBoxClasses(option) : 'h-8 w-8 ' + optionIconBoxClasses(option)"
                                                >
                                                    <font-awesome-icon
                                                        v-if="option.icom"
                                                        :icon="option.icom"
                                                        class="ri-input-method-line text-sm"
                                                        :class="optionIconClasses(option)"
                                                    />
                                                </div>
                                                <div class="flex min-w-0 flex-col">
                                                    <div class="flex min-w-0 items-center">
                                                        <span class="text-sm font-semibold leading-tight break-words" :class="optionTextClasses(option)">{{ option.text }}</span>
                                                    </div>
                                                    <span
                                                        v-if="isDashboardOption(option)"
                                                        class="mt-1 w-fit rounded px-2 py-0.5 text-[10px] font-bold uppercase leading-none"
                                                        :class="dashboardBadgeClasses(option)"
                                                    >
                                                        Resumen
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="flex flex-shrink-0 items-center gap-2 pl-2">
                                                <span
                                                    v-if="option.badge"
                                                    :class="[badgeBaseClasses, badgeClasses(option.badge)]"
                                                >
                                                    {{ option.badge }}
                                                </span>
                                                <div
                                                    v-if="isDashboardOption(option)"
                                                    class="hidden h-7 w-1.5 rounded-full sm:block"
                                                    :class="isOptionActive(option) ? 'bg-white/60' : 'bg-primary/30 dark:bg-primary/50'"
                                                ></div>
                                            </div>
                                        </div>
                                    </Link>
                                </template>

                                <!-- Submenú desplegable si tiene subopciones -->
                                <VueCollapsible v-if="isExpandableOption(option)" :isOpen="expandedSections == option.text">
                                    <TransitionGroup
                                        name="sidebar-suboption"
                                        tag="div"
                                        class="ml-4 mt-2 space-y-1 border-l border-slate-200 pl-3 dark:border-slate-700"
                                    >
                                        <template v-for="(subOption, subIndex) in visibleSubOptions(option)" :key="subIndex">
                                        <div
                                            class="group relative rounded-lg"
                                            :class="{ 'super-editor-locked': editor.isLocked(subOption.permissions) }"
                                            v-bind="editor.rowAttrs(subOption, 'subopción', 'end')"
                                            @click.capture="editor.guardClick($event, subOption)"
                                        >
                                        <Link
                                                :href="subOption.route"
                                                @click="handleSubOptionClick(option.text, subOption.text)"
                                                class="block cursor-pointer rounded-lg px-3 py-2 text-sm text-slate-600 transition-all duration-200 hover:bg-secondary-light hover:text-secondary dark:text-slate-300 dark:hover:bg-secondary/20 dark:hover:text-white"
                                                :style="{ transitionDelay: `${Math.min(subIndex * 35, 140)}ms` }"
                                                :class="{
                                                    'bg-primary-light text-primary shadow-sm shadow-primary/15 dark:bg-primary/20 dark:text-white dark:shadow-primary/20': activeSubOption === subOption.text
                                                }">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex min-w-0 items-center space-x-3">
                                                    <div
                                                        class="h-2 w-2 flex-shrink-0 rounded-full"
                                                        :class="activeSubOption === subOption.text ? 'bg-primary' : 'bg-slate-300 dark:bg-slate-600'"
                                                    ></div>
                                                    <span class="text-slate-700 dark:text-slate-200 leading-tight break-words">{{ subOption.text }}</span>
                                                </div>
                                                <!-- Descripción de la opción (menu.js -> info): se muestra al pasar el mouse por el ícono, antes de entrar. -->
                                                <Popover
                                                    v-if="subOption.info"
                                                    placement="rightTop"
                                                    :trigger="['click', 'hover']"
                                                    :mouseEnterDelay="0.1"
                                                    :destroyTooltipOnHide="true"
                                                >
                                                    <template #title>
                                                        <h3 class="text-base font-semibold text-gray-800 dark:text-gray-100">{{ subOption.info?.title }}</h3>
                                                    </template>
                                                    <template #content>
                                                        <div class="max-w-[300px] text-sm" v-html="subOption.info?.content"></div>
                                                    </template>
                                                    <span
                                                        class="ml-1 inline-flex h-5 w-5 shrink-0 cursor-help items-center justify-center rounded-full border border-slate-300 text-[10px] font-bold text-slate-400 transition-colors hover:border-primary/50 hover:text-primary dark:border-slate-600 dark:text-slate-500 dark:hover:border-primary dark:hover:text-primary"
                                                        @click.stop.prevent
                                                    >ⓘ</span>
                                                </Popover>
                                                <span
                                                    v-if="subOption.badge"
                                                    :class="[badgeBaseClasses, badgeClasses(subOption.badge)]"
                                                >
                                                    {{ subOption.badge }}
                                                </span>
                                            </div>
                                        </Link>
                                        </div>
                                        </template>
                                    </TransitionGroup>
                                </VueCollapsible>

                            </div>
                        </TransitionGroup>
                        <!-- Opciones estáticas si no hay módulo activo -->
                        <template v-if="!isOptionsLoading && visibleOptions.length === 0">
                            <div class="rounded-xl border border-dashed border-slate-200 bg-white/70 py-8 text-center text-slate-500 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-400">
                                <img :src="'/img/svg/site-stats-rafiki.svg'" class="max-w-[154px]" />
                            </div>
                        </template>

                        </perfect-scrollbar>
                    </div>

                    <div class="border-t border-slate-200/70 bg-white/70 px-4 py-3 dark:border-slate-700/60 dark:bg-slate-800/70">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-700 dark:text-slate-200">{{ $page.props.auth.user.name }}</p>
                            <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">{{ $page.props.auth.user.email }}</p>
                        </div>
                    </div>

                </div>
                <!--End Opciones de módulos -->
            </div>
        </nav>
    </div>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css');

.sidebar {
    transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.overflow-y-auto::-webkit-scrollbar {
    width: 4px;
}
.overflow-y-auto::-webkit-scrollbar-thumb {
    background: rgba(148, 163, 184, 0.4);
    border-radius: 10px;
}

.dark .overflow-y-auto::-webkit-scrollbar-thumb {
    background: rgba(71, 85, 105, 0.5);
}

.sidebar-skeleton {
    position: relative;
    overflow: hidden;
    background: rgba(226, 232, 240, 0.9);
}

.dark .sidebar-skeleton {
    background: rgba(51, 65, 85, 0.75);
}

.sidebar-skeleton::after {
    position: absolute;
    inset: 0;
    content: "";
    transform: translateX(-100%);
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.65), transparent);
    animation: sidebar-shimmer 1.2s infinite;
}

.dark .sidebar-skeleton::after {
    background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.18), transparent);
}

.sidebar-option-enter-active,
.sidebar-option-leave-active {
    transition: opacity 0.28s ease, transform 0.28s ease;
}

.sidebar-option-enter-from {
    opacity: 0;
    transform: translateX(-10px);
}

.sidebar-option-leave-to {
    opacity: 0;
    transform: translateX(8px);
}

.sidebar-suboption-enter-active,
.sidebar-suboption-leave-active {
    transition: opacity 0.24s ease, transform 0.24s ease;
}

.sidebar-suboption-enter-from {
    opacity: 0;
    transform: translateY(-6px) translateX(-6px);
}

.sidebar-suboption-leave-to {
    opacity: 0;
    transform: translateY(-4px) translateX(6px);
}

@keyframes sidebar-shimmer {
    100% {
        transform: translateX(100%);
    }
}

</style>
