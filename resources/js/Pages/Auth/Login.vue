<script setup>
import { computed, ref } from "vue";
import { useAppStore } from "@/stores/index";
import AuthLayout from "@/Layouts/Vristo/AuthLayout.vue";
import { Link, router, useForm, Head, usePage } from "@inertiajs/vue3";
import Checkbox from "@/Components/vristo/inputs/Checkbox.vue";
import InputError from "@/Components/InputError.vue";

const store = useAppStore();
const company = usePage().props.company;
const socialNetworks = usePage().props.socialNetworks;

const baseUrl = assetUrl;
const showPassword = ref(false);

const isDark = computed(() => store.theme === "dark");

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

const submit = () => {
    form.post(route("login"), {
        onFinish: () => form.reset("password"),
    });
};
</script>

<template>
    <AuthLayout>
        <Head title="Acceso" />

        <div class="login-page" :class="{ 'is-dark': isDark }">
            <div class="login-split">
                <!-- Panel rojo: marca y beneficios -->
                <aside class="login-brand">
                    <!-- Ancla normal: el home es una pagina Blade, no una pagina Inertia. -->
                    <a :href="route('index_main')" class="login-brand-link" aria-label="Ir al inicio">
                        <!-- Mismo logo blanco que el encabezado del sitio público. -->
                        <img
                            :src="`${baseUrl}themes/webpage/images/Logo_cpa_blanco.png`"
                            alt="Logo"
                            class="login-brand-logo"
                        />
                    </a>

                    <div class="login-brand-body">
                        <h2>Tu formación contable, con respaldo oficial.</h2>
                        <ul class="login-benefits">
                            <li>
                                <span class="login-benefit-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="9" r="6" />
                                        <path d="M9 14.5 8 22l4-2 4 2-1-7.5" />
                                    </svg>
                                </span>
                                <div>
                                    <strong>Certificados oficiales</strong>
                                    <span>Descarga y comparte tus certificados al terminar cada curso.</span>
                                </div>
                            </li>
                            <li>
                                <span class="login-benefit-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z" />
                                        <path d="M8 7h8M8 11h6" />
                                    </svg>
                                </span>
                                <div>
                                    <strong>Cursos a tu ritmo</strong>
                                    <span>Continúa donde lo dejaste desde cualquier dispositivo.</span>
                                </div>
                            </li>
                            <li>
                                <span class="login-benefit-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7" />
                                        <path d="M20 20l-4-4" />
                                        <path d="M8.5 11l1.8 1.8 3.2-3.6" />
                                    </svg>
                                </span>
                                <div>
                                    <strong>Validación de certificados</strong>
                                    <span>Comprueba la autenticidad de un certificado con el DNI del alumno.</span>
                                </div>
                            </li>
                        </ul>
                    </div>

                </aside>

                <!-- Formulario -->
                <section class="login-form-side">
                    <a :href="route('index_main')" class="login-back">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 18l-6-6 6-6" />
                        </svg>
                        Volver al inicio
                    </a>

                    <div class="login-form-wrap">
                        <h1>Iniciar sesión</h1>
                        <p class="login-sub">
                            Ingrese su correo electrónico y contraseña para entrar.
                        </p>

                        <form novalidate @submit.prevent="submit">
                            <div class="login-field" :class="{ 'has-error': form.errors.email }">
                                <label for="Email">Correo electrónico</label>
                                <div class="login-input">
                                    <svg class="login-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="5" width="18" height="14" rx="3" />
                                        <path d="M4 7l8 5 8-5" />
                                    </svg>
                                    <input
                                        id="Email"
                                        v-model="form.email"
                                        type="email"
                                        inputmode="email"
                                        autocomplete="email"
                                        placeholder="nombre@correo.com"
                                        tabindex="1"
                                        :aria-invalid="form.errors.email ? 'true' : 'false'"
                                        @input="(e) => (form.email = e.target.value.trim())"
                                    />
                                </div>
                                <InputError class="login-error" :message="form.errors.email" />
                            </div>

                            <div class="login-field" :class="{ 'has-error': form.errors.password }">
                                <div class="login-label-row">
                                    <label for="Password">Contraseña</label>
                                    <Link :href="route('password.request')">¿Has olvidado tu contraseña?</Link>
                                </div>
                                <div class="login-input">
                                    <svg class="login-lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="4" y="10" width="16" height="10" rx="3" />
                                        <path d="M8 10V7.5a4 4 0 0 1 8 0V10" />
                                    </svg>
                                    <input
                                        id="Password"
                                        v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'"
                                        autocomplete="current-password"
                                        placeholder="Ingrese su contraseña"
                                        tabindex="2"
                                        :aria-invalid="form.errors.password ? 'true' : 'false'"
                                        @input="(e) => (form.password = e.target.value.trim())"
                                    />
                                    <button
                                        type="button"
                                        class="login-eye"
                                        :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                        :aria-pressed="showPassword ? 'true' : 'false'"
                                        @click="showPassword = !showPassword"
                                    >
                                        <svg v-if="!showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 3l18 18" />
                                            <path d="M10.6 6.1A10.9 10.9 0 0 1 12 6c6.4 0 10 6 10 6a17 17 0 0 1-3.2 3.9" />
                                            <path d="M6.2 7.3A16.6 16.6 0 0 0 2 12s3.6 6.5 10 6.5c1.4 0 2.7-.3 3.9-.8" />
                                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                                        </svg>
                                    </button>
                                </div>
                                <InputError class="login-error" :message="form.errors.password" />
                            </div>

                            <label class="login-remember">
                                <Checkbox v-model:checked="form.remember" />
                                Acuérdate de mí
                            </label>

                            <button class="login-submit" type="submit" :disabled="form.processing">
                                Iniciar sesión
                            </button>
                        </form>

                        <template v-if="socialNetworks && socialNetworks.length">
                            <div class="login-divider">o continúa con</div>
                            <div class="login-social">
                                <a
                                    v-for="network in socialNetworks"
                                    :key="network.id"
                                    v-show="network.route"
                                    :href="network.route"
                                    :aria-label="network.id"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <svg v-if="network.id === 'facebook'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 22v-8h2.7l.4-3.1h-3.1V8.9c0-.9.2-1.5 1.6-1.5h1.6V4.6c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.1v2.3H7.6V14h2.7v8z" /></svg>
                                    <svg v-else-if="network.id === 'instagram'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none" /></svg>
                                    <svg v-else-if="network.id === 'x-twiter'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 3h3l-6.6 7.6L21.6 21h-5.8l-4.1-5.4L6.8 21H3.8l7-8L2.6 3h5.9l3.8 5 .2.3zM16.3 19.2h1.6L7.7 4.7H6z" /></svg>
                                    <svg v-else-if="network.id === 'youtube'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a3 3 0 0 0-2.1-2.1C17.8 4.6 12 4.6 12 4.6s-5.8 0-7.5.5A3 3 0 0 0 2.4 7.2C2 8.9 2 12 2 12s0 3.1.4 4.8a3 3 0 0 0 2.1 2.1c1.7.5 7.5.5 7.5.5s5.8 0 7.5-.5a3 3 0 0 0 2.1-2.1C22 15.1 22 12 22 12s0-3.1-.4-4.8zM10 15.2V8.8l5.5 3.2z" /></svg>
                                    <svg v-else-if="network.id === 'linkedin'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.9 3.5a2.1 2.1 0 1 0 0 4.2 2.1 2.1 0 0 0 0-4.2zM3.2 9.4h3.4V21H3.2zM9.4 9.4h3.3v1.6h.1c.5-.9 1.7-1.9 3.5-1.9 3 0 3.7 1.9 3.7 4.5V21h-3.4v-6.3c0-1.5-.5-2.5-1.8-2.5s-2 .9-2 2.4V21H9.4z" /></svg>
                                    <svg v-else-if="network.id === 'tiktok'" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 2h-2.9v12.2a2.4 2.4 0 1 1-2-2.4V8.9a5.4 5.4 0 1 0 4.9 5.4V8.7a6 6 0 0 0 3.4 1.1V6.9a3.4 3.4 0 0 1-3.4-3.4z" /></svg>
                                    <span v-else>{{ network.id }}</span>
                                </a>
                            </div>
                        </template>

                        <p class="login-register">
                            ¿No tienes cuenta?
                            <Link :href="route('register')">Regístrate</Link>
                        </p>

                        <p class="login-credit">
                            © {{ new Date().getFullYear() }} CPA Academy. GLOBAL CPA BUSINESS SCHOOL S.A.C. ·
                            RUC 20613668323 · Desarrollado por
                            <a href="https://aracodeperu.com/" target="_blank" rel="noopener">
                                ARACODE SMART SOLUTIONS
                            </a>
                        </p>
                    </div>
                </section>
            </div>
        </div>
    </AuthLayout>
</template>

<style scoped>
.login-page {
    --red: #c7121b;
    --red-hover: #a30f16;
    --ink: #1d1d1b;
    --ink-soft: #6b7280;
    --surface: #ffffff;
    --line: #e5e7eb;
    --field: #ffffff;
    --bg-soft: #f7f8f9;
    color: var(--ink);
    background: var(--surface);
}

.login-page.is-dark {
    --ink: #f6f7fb;
    --ink-soft: #9ca3af;
    --surface: #1f2937;
    --line: #374151;
    --field: #111827;
    --bg-soft: #111827;
}

.login-split {
    display: grid;
    grid-template-columns: 1fr 1fr;
    min-height: 100vh;
}

/* ---------- panel rojo ---------- */
.login-brand {
    display: flex;
    flex-direction: column;
    justify-content: flex-start;
    padding: 48px 56px;
    color: #fff;
    background: var(--red);
}
.login-brand-link { display: block; }
.login-brand-logo { display: block; width: 176px; height: auto; }
.login-brand-body { max-width: 420px; margin: auto 0; }
.login-brand-body h2 {
    margin: 0 0 28px;
    font-size: 34px;
    line-height: 1.15;
    font-weight: 800;
    letter-spacing: -0.01em;
    color: #fff;
}
.login-benefits { list-style: none; margin: 0; padding: 0; display: grid; gap: 20px; }
.login-benefits li { display: flex; gap: 14px; align-items: flex-start; }
.login-benefit-icon {
    flex: 0 0 40px;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: grid;
    place-items: center;
    background: rgba(255, 255, 255, 0.14);
}
.login-benefit-icon svg { width: 20px; height: 20px; }
.login-benefits strong { display: block; font-size: 16px; font-weight: 800; color: #fff; }
.login-benefits span { font-size: 14px; line-height: 1.45; color: rgba(255, 255, 255, 0.82); }

/* ---------- formulario ---------- */
.login-form-side {
    display: flex;
    flex-direction: column;
    padding: 32px 40px 40px;
    background: var(--surface);
}
.login-back {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    color: var(--ink-soft);
}
.login-back:hover { color: var(--red); }
.login-back svg { width: 16px; height: 16px; }

.login-form-wrap { width: 100%; max-width: 400px; margin: auto; padding: 24px 0; }
.login-form-wrap h1 {
    margin: 0 0 8px;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -0.01em;
    color: var(--ink);
}
.login-sub { margin: 0 0 28px; font-size: 15px; color: var(--ink-soft); }

.login-field { margin-bottom: 18px; }
.login-field label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 700; }
.login-label-row { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
.login-label-row a { font-size: 13px; font-weight: 700; color: var(--red); text-decoration: none; }
.login-label-row a:hover { text-decoration: underline; }

.login-input { position: relative; display: flex; align-items: center; }
.login-input .login-lead {
    position: absolute;
    left: 14px;
    width: 18px;
    height: 18px;
    color: var(--ink-soft);
    pointer-events: none;
}
.login-input input {
    width: 100%;
    height: 48px;
    padding: 0 44px 0 42px;
    font: inherit;
    font-size: 15px;
    color: var(--ink);
    background: var(--field);
    border: 1px solid var(--line);
    border-radius: 10px;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.login-input input::placeholder { color: var(--ink-soft); opacity: 0.85; }
.login-input input:focus {
    border-color: var(--red);
    box-shadow: 0 0 0 3px rgba(199, 18, 27, 0.16);
}
.login-field.has-error .login-input input { border-color: var(--red); }

.login-eye {
    position: absolute;
    right: 6px;
    width: 34px;
    height: 34px;
    display: grid;
    place-items: center;
    background: transparent;
    border: 0;
    border-radius: 8px;
    color: var(--ink-soft);
    cursor: pointer;
}
.login-eye:hover { color: var(--red); background: rgba(199, 18, 27, 0.08); }
.login-eye svg { width: 18px; height: 18px; }

.login-error p { margin: 6px 0 0; font-size: 13px; font-weight: 700; color: var(--red); }

.login-remember {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 4px 0 22px;
    font-size: 14px;
    color: var(--ink-soft);
    cursor: pointer;
}
.login-remember input {
    width: 18px;
    height: 18px;
    accent-color: var(--red);
    cursor: pointer;
}

.login-submit {
    width: 100%;
    height: 50px;
    font: inherit;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: 0.02em;
    color: #fff;
    background: var(--red);
    border: 0;
    border-radius: 10px;
    cursor: pointer;
    transition: background 0.15s;
}
.login-submit:hover { background: var(--red-hover); }
.login-submit:focus-visible { outline: 3px solid rgba(199, 18, 27, 0.35); outline-offset: 2px; }
.login-submit:disabled { opacity: 0.7; cursor: default; }

.login-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 26px 0 18px;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--ink-soft);
}
.login-divider::before,
.login-divider::after { content: ""; height: 1px; flex: 1; background: var(--line); }

.login-social { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; }
.login-social a {
    width: 40px;
    height: 40px;
    border-radius: 999px;
    display: grid;
    place-items: center;
    border: 1px solid var(--line);
    color: var(--ink-soft);
    text-decoration: none;
    transition: border-color 0.15s, color 0.15s;
}
.login-social a:hover { border-color: var(--red); color: var(--red); }
.login-social svg { width: 18px; height: 18px; }

.login-register { margin: 24px 0 0; font-size: 14px; color: var(--ink-soft); text-align: center; }
.login-register a { color: var(--red); font-weight: 800; text-decoration: none; }
.login-register a:hover { text-decoration: underline; }

.login-credit {
    margin: 26px 0 0;
    padding-top: 16px;
    border-top: 1px solid var(--line);
    font-size: 12px;
    line-height: 1.55;
    text-align: center;
    color: var(--ink-soft);
}
.login-credit a {
    color: var(--red);
    font-weight: 800;
    text-decoration: none;
}
.login-credit a:hover { text-decoration: underline; }

@media (max-width: 960px) {
    /* Una columna: banda roja arriba (alto automático) y formulario debajo. */
    .login-split { grid-template-columns: 1fr; grid-template-rows: auto 1fr; min-height: 100vh; }
    .login-brand {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        padding: 20px 24px;
    }
    .login-brand-body { display: none; }
    .login-brand-logo { width: 148px; }
    .login-form-side { padding: 24px 20px 40px; }
    .login-form-wrap { margin: 0; padding: 8px 0 0; }
}
</style>
