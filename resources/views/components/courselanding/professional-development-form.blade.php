@props(['landing'])

<style>
    .text-navy-custom {
        color: #002060 !important;
    }

    :is(.dark, .dark-only) .text-navy-custom:not(button) {
        color: #f6f7fb !important;
    }

    /* Estilos para los campos del formulario */
    .input-group-text-custom {
        background-color: #ffffff;
        border-color: #dee2e6;
        color: #6c757d;
    }

    :is(.dark, .dark-only) .input-group-text-custom {
        background-color: #1d273a !important;
        border-color: #374558 !important;
        color: #b4b7c5 !important;
    }

    :is(.dark, .dark-only) .form-control,
    :is(.dark, .dark-only) .form-select {
        background-color: #1d273a !important;
        border-color: #374558 !important;
        color: #f6f7fb !important;
    }

    /* Asegurar renderizado de iconos Font Awesome 6 */
    .fa-solid,
    .fas {
        font-family: "Font Awesome 6 Free" !important;
        font-weight: 900 !important;
    }

    /* ===== Sección de formulario: fondo rojo con retícula + tarjeta centrada ===== */
    .pf-section {
        background-color: #c7121b;
        background-image: none;
        border-radius: 18px;
        padding: 52px 16px;
    }

    .pf-card {
        width: 100%;
        max-width: 420px;
        margin: 0 auto;
        background: #ffffff !important;
        border: 0 !important;
        border-radius: 14px !important;
        box-shadow: 0 18px 42px rgba(0, 0, 0, 0.18);
        padding: 26px 22px 24px;
    }

    .pf-title {
        font-size: 20px;
        font-weight: 700;
        line-height: 1.35;
        color: #111111 !important;
        text-transform: none;
        text-align: center;
        margin: 0 0 10px;
    }

    .pf-text {
        font-size: 12.5px;
        line-height: 1.65;
        color: #6b7280 !important;
        text-align: center;
        margin: 0 auto 22px;
        max-width: 340px;
    }

    .pf-card .form-label {
        font-size: 11.5px;
        font-weight: 700;
        color: #111111 !important;
        margin-bottom: 6px;
    }

    .pf-card .input-group {
        background: #f4f4f5;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: none !important;
    }

    .pf-card .input-group-text {
        background: #f4f4f5 !important;
        border: 0 !important;
        color: #c7121b !important;
        padding: 0 4px 0 12px;
        font-size: 12px;
        border-radius: 8px !important;
    }

    .pf-card .input-group-text .text-muted,
    .pf-card .input-group-text.text-muted {
        color: #c7121b !important;
    }

    .pf-card .form-control,
    .pf-card .form-select {
        background: #f4f4f5 !important;
        border: 0 !important;
        border-radius: 8px !important;
        font-size: 12.5px;
        color: #111111 !important;
        box-shadow: none !important;
        padding: 9px 12px;
        height: auto;
    }

    .pf-card .form-control::placeholder {
        color: #9ca3af !important;
        opacity: 1;
    }

    .pf-card .form-control:focus,
    .pf-card .form-select:focus {
        background: #efeff1 !important;
        box-shadow: 0 0 0 2px rgba(199, 18, 27, 0.15) !important;
    }

    .pf-note {
        font-size: 11px;
        color: #9ca3af !important;
        text-align: center;
        margin: 14px 0 14px;
    }

    .pf-note i {
        font-size: 10px;
        margin-right: 4px;
    }

    .pf-submit {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        background: #c7121b !important;
        border: 0 !important;
        border-radius: 8px !important;
        color: #ffffff !important;
        font-size: 13px;
        font-weight: 700;
        padding: 13px 16px;
        box-shadow: 0 8px 18px rgba(199, 18, 27, 0.22);
        transition: background 0.2s ease;
    }

    .pf-submit:hover,
    .pf-submit:focus {
        background: #a70f17 !important;
        color: #ffffff !important;
    }

    @media (max-width: 575.98px) {
        .pf-section {
            padding: 34px 14px;
        }
    }
</style>

<div class="container-fluid aos-animate mt-5" data-aos="fade-up">
    <div class="pf-section">
        <div class="pf-card">
            <h2 class="pf-title">
                Estás muy cerca de asegurar tu vacante
            </h2>
            <p class="pf-text">
                Completa tus datos y un asesor de CPA Academy se comunicará contigo por WhatsApp para
                resolver tus consultas y ayudarte a acceder a la Preventa Exclusiva.
            </p>

            <form id="pageContactForm">
                @csrf
                <input type="hidden" name="flow_id" value="{{ $landing->flow_id ?? null }}">
                <input type="hidden" name="subject" value="{{ $landing->course->description ?? 'Curso' }}">
                <input type="hidden" name="message" value="desde Landing - Descargué Brochure">

                <div class="mb-3">
                    <label class="form-label fw-bold text-navy-custom">Nombres y Apellidos</label>
                    <div class="input-group">
                        <span class="input-group-text input-group-text-custom border-end-0">
                            <i class="fa-solid fa-user"></i>
                        </span>
                        <input type="text" name="full_name" class="form-control border-start-0 ps-0"
                            placeholder="Ingresa tu nombre completo" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label fw-bold text-navy-custom">País</label>
                        <div class="input-group">
                            <span class="input-group-text input-group-text-custom border-end-0">
                                <i class="fa fa-flag"></i>
                            </span>
                            <select name="country_phone" id="countryPhoneSelect"
                                class="form-select border-start-0 ps-0" required>
                                <optgroup label="América del Sur">
                                    <option value="+51" data-code="pe" selected>Perú (+51)</option>
                                    <option value="+54" data-code="ar">Argentina (+54)</option>
                                    <option value="+591" data-code="bo">Bolivia (+591)</option>
                                    <option value="+55" data-code="br">Brasil (+55)</option>
                                    <option value="+56" data-code="cl">Chile (+56)</option>
                                    <option value="+57" data-code="co">Colombia (+57)</option>
                                    <option value="+593" data-code="ec">Ecuador (+593)</option>
                                    <option value="+592" data-code="gy">Guyana (+592)</option>
                                    <option value="+595" data-code="py">Paraguay (+595)</option>
                                    <option value="+597" data-code="sr">Surinam (+597)</option>
                                    <option value="+598" data-code="uy">Uruguay (+598)</option>
                                    <option value="+58" data-code="ve">Venezuela (+58)</option>
                                </optgroup>
                                <optgroup label="Norte y Centroamérica">
                                    <option value="+1" data-code="us">Estados Unidos (+1)</option>
                                    <option value="+1" data-code="ca">Canadá (+1)</option>
                                    <option value="+52" data-code="mx">México (+52)</option>
                                    <option value="+502" data-code="gt">Guatemala (+502)</option>
                                    <option value="+503" data-code="sv">El Salvador (+503)</option>
                                    <option value="+504" data-code="hn">Honduras (+504)</option>
                                    <option value="+505" data-code="ni">Nicaragua (+505)</option>
                                    <option value="+506" data-code="cr">Costa Rica (+506)</option>
                                    <option value="+507" data-code="pa">Panamá (+507)</option>
                                    <option value="+53" data-code="cu">Cuba (+53)</option>
                                    <option value="+1" data-code="do">República Dominicana (+1)</option>
                                    <option value="+1" data-code="pr">Puerto Rico (+1)</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label fw-bold text-navy-custom">WhatsApp</label>
                        <div class="input-group">
                            <span class="input-group-text input-group-text-custom border-end-0">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"
                                    style="width: 16px; height: 16px; fill: currentColor;">
                                    <path
                                        d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z" />
                                </svg>
                            </span>
                            <input type="text" name="phone" class="form-control border-start-0 ps-0"
                                placeholder="955 555 555" inputmode="numeric" pattern="[0-9]*" minlength="8"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold text-navy-custom">Correo Electrónico</label>
                    <div class="input-group">
                        <span class="input-group-text input-group-text-custom border-end-0">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input type="email" name="email" class="form-control border-start-0 ps-0"
                            placeholder="ejemplo@correo.com" required>
                    </div>
                </div>

                <p class="pf-note"><i class="fa-solid fa-lock"></i> Tu información será tratada de forma
                    confidencial.</p>

                <x-form-consent class="mb-3" />

                <button type="submit" id="submitPageContactButton" class="pf-submit">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="20" height="20"
                        style="flex-shrink: 0; fill: currentColor;">
                        <path
                            d="M380.9 97.1c-41.9-42-97.7-65.1-157-65.1-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480 117.7 449.1c32.4 17.7 68.9 27 106.1 27l.1 0c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3 18.6-68.1-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1s56.2 81.2 56.1 130.5c0 101.8-84.9 184.6-186.6 184.6zM325.1 300.5c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8s-14.3 18-17.6 21.8c-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7 .9-6.9-.5-9.7s-12.5-30.1-17.1-41.2c-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2s-9.7 1.4-14.8 6.9c-5.1 5.6-19.4 19-19.4 46.3s19.9 53.7 22.6 57.4c2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4s4.6-24.1 3.2-26.4c-1.3-2.5-5-3.9-10.5-6.6z" />
                    </svg>
                    <span>Resolver mis últimas consultas</span>
                </button>
                <div id="messagePageContact" class="mt-3"></div>
            </form>
        </div>
    </div>
</div>
