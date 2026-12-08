<div>

    @php
        $featuredItems = $featuredTeacher?->item?->items;
        $featuredPhoto = $featuredItems[3]->content ?? null;
        $featuredName = $featuredItems[0]->content ?? 'Alex Cuzcano';
    @endphp

<!-- Propuesta de Diseño Moderno -->
<style>
    .solutions-modern-section {
        background: radial-gradient(circle at 50% 45%, #1c1517 0%, #111111 45%, #0b0b0b 100%);
        padding: 90px 0;
        color: #ffffff;
        overflow: hidden;
        position: relative;
    }

    /* Halo rojo detrás de la foto central */
    .solutions-modern-section::before {
        content: '';
        position: absolute;
        top: 52%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 720px;
        height: 720px;
        background: radial-gradient(circle, rgba(227, 6, 19, 0.22) 0%, rgba(227, 6, 19, 0.05) 45%, rgba(11, 11, 11, 0) 70%);
        z-index: 0;
        pointer-events: none;
    }

    .solutions-modern-title {
        font-size: 2.5rem;
        font-weight: 800;
        color: #ffffff;
        margin-bottom: 1rem;
        position: relative;
        z-index: 1;
        letter-spacing: -0.5px;
    }

    .solutions-modern-subtitle {
        font-size: 1.05rem;
        color: #bdbdbd;
        max-width: 720px;
        margin: 0 auto 4.5rem auto;
        position: relative;
        z-index: 1;
        line-height: 1.6;
    }

    .solutions-center-image {
        position: relative;
        z-index: 2;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .solutions-center-image img {
        width: 100%;
        max-width: 420px;
        aspect-ratio: 1 / 1;
        height: auto;
        object-fit: contain;
        object-position: center bottom;
        border-radius: 50%;
        border: 10px solid #1f1216;
        background: radial-gradient(circle at 50% 30%, #ef1b25 0%, #c7121b 45%, #7d0a10 100%);
        box-shadow: 0 0 60px rgba(227, 6, 19, 0.35);
        transition: all 0.5s ease;
    }

    .solutions-center-image:hover img {
        transform: scale(1.02);
        box-shadow: 0 0 75px rgba(227, 6, 19, 0.5);
        border-color: #2a171c;
    }

    .solution-item-modern {
        display: flex;
        align-items: center;
        gap: 1.5rem;
        padding: 1.5rem 1.6rem;
        border-radius: 16px;
        background-color: #1c1c1c;
        border: 1px solid #2b2b2b;
        transition: all 0.3s ease;
        position: relative;
        z-index: 1;
        margin-bottom: 2rem;
    }

    .solution-item-modern:hover {
        background-color: #232323;
        transform: translateY(-4px);
        border-color: rgba(227, 6, 19, 0.55);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
    }

    .solution-icon-modern {
        flex-shrink: 0;
        width: 54px;
        height: 54px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #e30613;
        color: #ffffff;
        font-size: 22px;
        box-shadow: 0 0 18px rgba(227, 6, 19, 0.45);
    }

    .solution-text-modern h3 {
        font-size: 1.15rem;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 0.4rem;
    }

    .solution-text-modern p {
        font-size: 0.9rem;
        color: #bdbdbd;
        margin-bottom: 0;
        line-height: 1.55;
    }

    /* Estilos específicos para escritorio */
    @media (min-width: 992px) {
        .solution-item-left {
            flex-direction: row-reverse;
            text-align: left;
        }
    }

    @media (max-width: 991.98px) {
        .solutions-center-image img {
            max-width: 320px;
        }

        .solutions-modern-subtitle {
            margin-bottom: 2.5rem;
        }
    }
</style>

<section class="solutions-modern-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10 text-center">
                <h2 class="solutions-modern-title">Elige cómo quieres crecer este año</h2>
                <p class="solutions-modern-subtitle">Un programa para resolver lo urgente, la suscripción para no volver a quedarte atrás o un plan in company para que todo tu equipo cierre sin observaciones.</p>
            </div>
        </div>

        <div class="row align-items-center">
            <!-- Columna Izquierda -->
            <div class="col-lg-4 order-2 order-lg-1">
                <div class="d-flex flex-column justify-content-center h-100">
                    <!-- Item 1 -->
                    <div class="solution-item-modern solution-item-left" data-aos="fade-right" data-aos-delay="100">
                        <div class="solution-icon-modern"><i class="fa fa-globe" aria-hidden="true"></i></div>
                        <div class="solution-text-modern">
                            <h3>Programas especializados</h3>
                            <p>Clases en vivo después del trabajo, con grabaciones y casos reales que aplicas al día siguiente.</p>
                        </div>
                    </div>
                    <!-- Item 2 -->
                    <div class="solution-item-modern solution-item-left" data-aos="fade-right" data-aos-delay="200">
                        <div class="solution-icon-modern"><i class="fa fa-refresh" aria-hidden="true"></i></div>
                        <div class="solution-text-modern">
                            <h3>Suscripción anual</h3>
                            <p>Todo un año de cursos en vivo, videoteca, consultas con especialistas y agentes de IA por una sola inversión.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Columna Central (Imagen) -->
            <div class="col-lg-4 order-1 order-lg-2 mb-5 mb-lg-0">
                <div class="solutions-center-image" data-aos="zoom-in">
                    <img loading="lazy" decoding="async"
                        src="{{ $featuredPhoto ? asset('storage/' . $featuredPhoto) : asset('themes/webpage/images/soluciones-equipo.jpg') }}"
                        alt="{{ $featuredName }}">
                </div>
            </div>

            <!-- Columna Derecha -->
            <div class="col-lg-4 order-3 order-lg-3">
                <div class="d-flex flex-column justify-content-center h-100">
                    <!-- Item 3 -->
                    <div class="solution-item-modern solution-item-right" data-aos="fade-left" data-aos-delay="100">
                        <div class="solution-icon-modern"><i class="fa fa-handshake" aria-hidden="true"></i></div>
                        <div class="solution-text-modern">
                            <h3>Ruta a la certificación ACCA</h3>
                            <p>En NIIF y auditoría: preparación para los exámenes de ACCA con un Approved Learning Partner.</p>
                        </div>
                    </div>
                    <!-- Item 4 -->
                    <div class="solution-item-modern solution-item-right" data-aos="fade-left" data-aos-delay="200">
                        <div class="solution-icon-modern"><i class="fa fa-users" aria-hidden="true"></i></div>
                        <div class="solution-text-modern">
                            <h3>In company</h3>
                            <p>Tu equipo actualizado con casos de tu industria, en tus horarios, presencial en Lima o virtual.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

</div>
