<script setup lang="ts">

    import { ref, computed, onMounted, onBeforeUnmount, watch, onUnmounted, watchEffect } from 'vue';

    //import Sidebar from '@/Components/vristo/layout/Sidebar.vue';
    import Header from '@/Components/vristo/layout/Header.vue';
    import Footer from '@/Components/vristo/layout/Footer.vue';
    import Setting from '@/Components/vristo/ThemeCustomizer.vue';
    import appSetting from '@/app-setting';
    import { Head, usePage } from '@inertiajs/vue3';
    import { useAppStore } from '@/stores/index';
    import SidebarAdmin from '@/Components/vristo/layout/Sidebar-Admin.vue';
    //import Sidebar from '@/Components/vristo/layout/Sidebar-Old.vue';
    import SidebarStudent from '@/Components/vristo/layout/Sidebar-Student.vue';
    import ChatBox from 'Modules/CRM/Resources/assets/js/Components/ChatBox.vue';
    import ForcePinChange from 'Modules/Health/Resources/assets/js/Components/ForcePinChange.vue';
    // Organizador con el acceso vencido: aviso único en cualquier pantalla con
    // el botón que lleva a "Mis pagos". Solo se dispara en modo deportivo.
    import OrganizationAccessAlert from 'Modules/Socialevents/Resources/assets/js/Components/OrganizationAccessAlert.vue';
    import OrganizationBillingNotice from 'Modules/Socialevents/Resources/assets/js/Components/OrganizationBillingNotice.vue';
    // Modo Super Editor: el engrane y el panel son únicos para toda la app; el
    // modal de contraseña se monta aquí para que exista en cualquier pantalla.
    import SuperEditorGear from 'Modules/Security/Resources/assets/js/Components/SuperEditor/Gear.vue';
    import SuperEditorPanel from 'Modules/Security/Resources/assets/js/Components/SuperEditor/Panel.vue';
    import SuperEditorPasswordModal from 'Modules/Security/Resources/assets/js/Components/SuperEditor/PasswordModal.vue';
    import { variablesDeMarca, cssDePaleta } from '@/utils/colorMarca';
    import { reservarTemaDeportivo } from '@/utils/temaDeportivo';
    // Una cuenta con rol de panel entra al panel aunque también tenga el rol
    // 'Alumno'; el campus del alumno se muestra solo cuando es su único rol.
    import { esModoAlumno, nombresDeRol } from '@/utils/modoAlumno';
    // Aracodito solo está activo para los roles admin y Administrador.
    const ROLES_ARACODITO = ['admin', 'Administrador'];
    // Guía de Aracodito por pestaña de Tesorería (solo actúa en /treasury).
    import TreasuryGuide from 'Modules/Treasury/Resources/assets/js/Components/TreasuryGuide.vue';
    // Aracodito: ayuda global, visible en todas las pantallas del sistema.
    import AracoditoAyuda from '@/Components/aracodito/AracoditoAyuda.vue';

    const store = useAppStore();
    const page = usePage();
    const userData = page.props.auth.user;
    const showTopButton = ref(false);
    const sportsTheme = computed(() => page.props.sportsOrganization?.mode === true);

    // Reserva del tema en <html>: el desmontaje del layout anterior ya no
    // borra la clase si la página nueva sigue en pantalla.
    const liberarTemaDeportivo = reservarTemaDeportivo();

    // Cuando PW00001 selecciona Torneos, usa la paleta del login futbolero y
    // deja intactos los colores corporativos del modo principal.
    const companyData = page.props.company;
    // Con paleta nueva se usa el <style> (que ya distingue claro y oscuro). El
    // color primario antiguo solo se aplica si la instalación no tiene paleta.
    const marcaEstilo = computed(() => {
        if (sportsTheme.value) {
            return variablesDeMarca({ primary: '#a3e635', secondary: '#10b981' });
        }

        if (companyData?.brand_palette) {
            return {};
        }

        return variablesDeMarca({
            primary: companyData?.brand_primary,
            secondary: companyData?.brand_secondary,
        });
    });
// 1. Control de la clase para el tema de torneos
    watch(sportsTheme, (enabled) => {
        if (typeof document !== 'undefined') {
            document.documentElement.classList.toggle('theme-torneos', enabled);
        }
    }, { immediate: true });

    // 2. Paleta completa de Branding: se publica en un <style> solo mientras el
    // panel está montado. Al salir de sesión (o en el login) no queda nada, así
    // que las vistas públicas no cambian de color.
    const paletaEmpresa = computed(() =>
        sportsTheme.value ? null : (companyData?.brand_palette ?? null)
    );

    watchEffect(() => {
        if (typeof document === 'undefined') {
            return;
        }

        // El alumno recibe, además, sus colores exclusivos.
        const css = cssDePaleta(
            paletaEmpresa.value ?? {},
            esModoAlumno(userData.roles) ? 'alumno' : 'general'
        );
        let etiqueta = document.getElementById('brand-palette');

        if (!css) {
            etiqueta?.remove();
            return;
        }

        if (!etiqueta) {
            etiqueta = document.createElement('style');
            etiqueta.id = 'brand-palette';
            document.head.appendChild(etiqueta);
        }

        etiqueta.textContent = css;
    });

    // 2b. Variables de marca que publica el layout
    const VARIABLES_DE_MARCA = [
        '--brand-primary',
        '--brand-primary-light',
        '--brand-secondary',
        '--brand-secondary-light',
    ];

    watchEffect(() => {
        if (typeof document === 'undefined') {
            return;
        }

        const variables = marcaEstilo.value;
        const raiz = document.documentElement;

        for (const nombre of VARIABLES_DE_MARCA) {
            if (variables && variables[nombre]) {
                raiz.style.setProperty(nombre, variables[nombre]);
            } else {
                raiz.style.removeProperty(nombre);
            }
        }
    });

    // 3. Limpieza de ambas configuraciones al desmontar el componente/layout.
    // Solo limpia cuando ya no queda ningún layout con tema montado: Inertia
    // monta la página nueva antes de desmontar la anterior y, si no, se
    // llevaría por delante lo que la nueva ya había publicado.
    onUnmounted(() => {
        if (! liberarTemaDeportivo()) {
            return;
        }

        if (typeof document !== 'undefined') {
            // Limpiar la clase del tema
            document.documentElement.classList.remove('theme-torneos');

            // Limpiar las variables de marca
            for (const nombre of VARIABLES_DE_MARCA) {
                document.documentElement.style.removeProperty(nombre);
            }

            document.getElementById('brand-palette')?.remove();
        }
    });


    onMounted(() => {
        window.onscroll = () => {
            if (document.body.scrollTop > 50 || document.documentElement.scrollTop > 50) {
                showTopButton.value = true;
            } else {
                showTopButton.value = false;
            }
        };

        const eleanimation: any = document.querySelector('.animation');
        eleanimation.addEventListener('animationend', function () {
            appSetting.changeAnimation('remove');
        });

        store.toggleMainLoader();
    });

    const goToTop = () => {
        document.body.scrollTop = 0;
        document.documentElement.scrollTop = 0;
    };

    defineProps({
        title: String,
    });

    const baseURL = assetUrl;

    const modoAlumno = computed(() => esModoAlumno(userData.roles));
    const veAracodito = computed(() =>
        nombresDeRol(userData.roles).some((rol) => ROLES_ARACODITO.includes(rol))
    );
</script>

<template>
    <Head :title="title" />
    <div
        class="main-section antialiased relative font-nunito text-sm font-normal"
        :class="[store.sidebar ? 'toggle-sidebar' : '', store.menu, store.layout, store.rtlClass, sportsTheme ? 'theme-torneos' : '', modoAlumno ? 'student-campus' : '']"
        :style="marcaEstilo"
    >
        <!--  BEGIN MAIN CONTAINER  -->
        <div class="relative">
            <!-- sidebar menu overlay -->
            <div class="fixed inset-0 bg-[black]/60 z-50 lg:hidden" :class="{ hidden: !store.sidebar }" @click="store.toggleSidebar()"></div>

            <!-- screen loader -->
            <div
                v-show="store.isShowMainLoader"
                class="screen_loader fixed inset-0 bg-[#fafafa] dark:bg-[#060818] z-[60] grid place-content-center animate__animated"
            >
                <!-- <svg width="64" height="64" viewBox="0 0 135 135" xmlns="http://www.w3.org/2000/svg" fill="#4361ee">
                    <path
                        d="M67.447 58c5.523 0 10-4.477 10-10s-4.477-10-10-10-10 4.477-10 10 4.477 10 10 10zm9.448 9.447c0 5.523 4.477 10 10 10 5.522 0 10-4.477 10-10s-4.478-10-10-10c-5.523 0-10 4.477-10 10zm-9.448 9.448c-5.523 0-10 4.477-10 10 0 5.522 4.477 10 10 10s10-4.478 10-10c0-5.523-4.477-10-10-10zM58 67.447c0-5.523-4.477-10-10-10s-10 4.477-10 10 4.477 10 10 10 10-4.477 10-10z"
                    >
                        <animateTransform attributeName="transform" type="rotate" from="0 67 67" to="-360 67 67" dur="2.5s" repeatCount="indefinite" />
                    </path>
                    <path
                        d="M28.19 40.31c6.627 0 12-5.374 12-12 0-6.628-5.373-12-12-12-6.628 0-12 5.372-12 12 0 6.626 5.372 12 12 12zm30.72-19.825c4.686 4.687 12.284 4.687 16.97 0 4.686-4.686 4.686-12.284 0-16.97-4.686-4.687-12.284-4.687-16.97 0-4.687 4.686-4.687 12.284 0 16.97zm35.74 7.705c0 6.627 5.37 12 12 12 6.626 0 12-5.373 12-12 0-6.628-5.374-12-12-12-6.63 0-12 5.372-12 12zm19.822 30.72c-4.686 4.686-4.686 12.284 0 16.97 4.687 4.686 12.285 4.686 16.97 0 4.687-4.686 4.687-12.284 0-16.97-4.685-4.687-12.283-4.687-16.97 0zm-7.704 35.74c-6.627 0-12 5.37-12 12 0 6.626 5.373 12 12 12s12-5.374 12-12c0-6.63-5.373-12-12-12zm-30.72 19.822c-4.686-4.686-12.284-4.686-16.97 0-4.686 4.687-4.686 12.285 0 16.97 4.686 4.687 12.284 4.687 16.97 0 4.687-4.685 4.687-12.283 0-16.97zm-35.74-7.704c0-6.627-5.372-12-12-12-6.626 0-12 5.373-12 12s5.374 12 12 12c6.628 0 12-5.373 12-12zm-19.823-30.72c4.687-4.686 4.687-12.284 0-16.97-4.686-4.686-12.284-4.686-16.97 0-4.687 4.686-4.687 12.284 0 16.97 4.686 4.687 12.284 4.687 16.97 0z"
                    >
                        <animateTransform attributeName="transform" type="rotate" from="0 67 67" to="360 67 67" dur="8s" repeatCount="indefinite" />
                    </path>
                </svg> -->
                <img :src="baseURL+'themes/vristo/images/logo_gif.gif'" width="64" height="64" />
            </div>

            <div class="fixed bottom-6 ltr:right-6 rtl:left-6 z-50">
                <template v-if="showTopButton">
                    <button
                        type="button"
                        class="btn btn-outline-primary rounded-full p-2 animate-pulse bg-[#fafafa] dark:bg-[#060818] dark:hover:bg-primary"
                        @click="goToTop"
                    >
                        <svg width="24" height="24" class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                opacity="0.5"
                                fill-rule="evenodd"
                                clip-rule="evenodd"
                                d="M12 20.75C12.4142 20.75 12.75 20.4142 12.75 20L12.75 10.75L11.25 10.75L11.25 20C11.25 20.4142 11.5858 20.75 12 20.75Z"
                                fill="currentColor"
                            />
                            <path
                                d="M6.00002 10.75C5.69667 10.75 5.4232 10.5673 5.30711 10.287C5.19103 10.0068 5.25519 9.68417 5.46969 9.46967L11.4697 3.46967C11.6103 3.32902 11.8011 3.25 12 3.25C12.1989 3.25 12.3897 3.32902 12.5304 3.46967L18.5304 9.46967C18.7449 9.68417 18.809 10.0068 18.6929 10.287C18.5768 10.5673 18.3034 10.75 18 10.75L6.00002 10.75Z"
                                fill="currentColor"
                            />
                        </svg>
                    </button>
                </template>
            </div>

            <!-- BEGIN APP SETTING LAUNCHER -->
            <Setting />
            <!-- END APP SETTING LAUNCHER -->

            <div class="main-container text-black dark:text-white-dark min-h-screen" :class="[store.navbar]">
                <!--  BEGIN SIDEBAR  -->
                <template v-if="modoAlumno">
                    <SidebarStudent />
                </template>
                <template v-else>
                    <SidebarAdmin />
                </template>

                <!--  END SIDEBAR  -->

                <div class="main-content flex flex-col min-h-screen">
                    <!--  BEGIN TOP NAVBAR  -->
                    <Header />
                    <!--  END TOP NAVBAR  -->

                    <!--  BEGIN CONTENT AREA  -->
                    <div class="p-6 animation">
                        <slot />
                    </div>
                    <!--  END CONTENT AREA  -->

                    <!-- BEGIN FOOTER -->
                    <Footer />
                    <!-- END FOOTER -->
                </div>
            </div>
        </div>
        <TreasuryGuide />
        <AracoditoAyuda v-if="veAracodito" :elevado="showTopButton" />
        <ChatBox />
        <ForcePinChange />
        <OrganizationAccessAlert />
            <OrganizationBillingNotice />

        <!-- Modo Super Editor -->
        <SuperEditorGear />
        <SuperEditorPanel />
        <SuperEditorPasswordModal />
    </div>
</template>

