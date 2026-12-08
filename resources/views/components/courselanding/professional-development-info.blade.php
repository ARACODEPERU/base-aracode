@props(['landing'])

<style>
    .text-navy-custom { color: #002060 !important; }
    :is(.dark, .dark-only) .text-navy-custom:not(button) { color: #f6f7fb !important; }

    /* Cabecera de la sección (estilo de la referencia) */
    .pd-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        margin-bottom: 14px;
        border-radius: 50px;
        background: #fdeaea;
        border: 1px solid #f9d9db;
        color: #c7121b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.2px;
        line-height: 1.2;
    }

    .pd-badge i {
        font-size: 9px;
    }

    .pd-title {
        color: #111111;
        font-size: clamp(1.5rem, 2.4vw, 1.85rem);
        font-weight: 700;
        line-height: 1.2;
        letter-spacing: -0.3px;
        max-width: 760px;
        margin: 0 auto 10px;
    }

    .pd-text {
        color: #6b7280;
        font-size: 0.86rem;
        line-height: 1.65;
        max-width: 640px;
        margin: 0 auto;
    }

    :is(.dark, .dark-only) .pd-title {
        color: #f6f7fb;
    }

    :is(.dark, .dark-only) .pd-text {
        color: #b4b7c5;
    }

    .pd-item-title {
        color: #111111;
        font-size: 18px;
        font-weight: 700;
    }

    :is(.dark, .dark-only) .pd-item-title {
        color: #f6f7fb;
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
    .fa-solid, .fas {
        font-family: "Font Awesome 6 Free" !important;
        font-weight: 900 !important;
    }
</style>

<div class="container-fluid card aos-animate border-0 shadow-sm" data-aos="fade-up">
    <div class="row">
        @if (filled($landing->professional_section ?? null))
                <div class="card-body p-4 p-lg-5">
                    <div class="row">
                        <div class="col-md-12 text-center mb-5">
                            <span class="pd-badge">
                                <i class="fa-solid fa-arrows-rotate"></i> {{ $landing->professional_section['name'] }}
                            </span>
                            <h2 class="pd-title">
                                {{ $landing->professional_section['title'] }}
                            </h2>
                            <p class="pd-text">
                                {{ $landing->professional_section['description'] }}
                            </p>
                        </div>
                    </div>

                    <div class="row g-4 mt-2">
                        <div class="col-md-2"></div>
                        @if ($landing->professional_section['items'][0] ?? null)
                            <div class="col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 bg-warning-light p-3 rounded-circle me-3"
                                        style="background-color: rgba(255, 193, 7, 0.1);">
                                        <i class="fa-solid fa-{{ str_replace('fa-', '', $landing->professional_section['items'][0]['icon']) }} text-warning fs-4"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-0 pd-item-title">
                                            {{ $landing->professional_section['items'][0]['title'] }}
                                        </h4>
                                        <p style="font-size: 15px;">
                                            {{ $landing->professional_section['items'][0]['description'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if ($landing->professional_section['items'][1] ?? null)
                            <div class="col-md-4">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0 bg-info-light p-3 rounded-circle me-3"
                                        style="background-color: rgba(0, 204, 255, 0.1);">
                                        <i class="fa-solid fa-{{ str_replace('fa-', '', $landing->professional_section['items'][1]['icon']) }} text-info fs-4"></i>
                                    </div>
                                    <div>
                                        <h4 class="mb-0 pd-item-title">
                                            {{ $landing->professional_section['items'][1]['title'] }}
                                        </h4>
                                        <p style="font-size: 15px;">
                                            {{ $landing->professional_section['items'][1]['description'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                        <div class="col-md-2"></div>
                    </div>
                </div>
        @endif
    </div>
</div>
