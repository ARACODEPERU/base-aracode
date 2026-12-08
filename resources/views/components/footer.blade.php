<div>


    <!-- Propuesta de Diseño Moderno -->
    <style>
        .footer-modern {
            background-color: #1a1a1a;
            color: #b3b3b3;
            /* El tema aplica `footer { padding: 15px 35px !important }` */
            padding: 45px 0 0 !important;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        .footer-modern h3 {
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 700;
            margin-bottom: 1.1rem;
            text-transform: none;
            letter-spacing: 0;
        }

        .footer-modern p {
            font-size: 0.82rem;
            line-height: 1.55;
            color: #b3b3b3;
            margin-bottom: 1.2rem;
        }

        .footer-modern ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-modern ul li {
            margin-bottom: 0.55rem;
        }

        .footer-modern a {
            color: #b3b3b3;
            font-size: 0.82rem;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .footer-modern a:hover {
            color: #ffffff;
            text-decoration: underline;
        }

        .footer-modern button.footer-cookie-config {
            background: none;
            border: 0;
            padding: 0;
            color: #b3b3b3;
            font-family: inherit;
            font-size: 0.82rem;
            text-align: left;
            cursor: pointer;
            transition: color 0.2s ease;
        }

        .footer-modern button.footer-cookie-config:hover {
            color: #ffffff;
            text-decoration: underline;
        }

        .footer-cta-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #e30613;
            color: #ffffff !important;
            padding: 9px 18px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            border: none;
            text-decoration: none !important;
            transition: all 0.3s ease;
            box-shadow: 0 3px 12px rgba(227, 6, 19, 0.3);
        }

        .footer-cta-btn .cta-check {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #ffffff;
            color: #e30613;
            font-size: 9px;
        }

        .footer-cta-btn:hover {
            background-color: #c00510;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(227, 6, 19, 0.4);
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 0.8rem;
            font-size: 0.82rem;
            color: #d4d4d4;
        }

        .contact-item .contact-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            flex: 0 0 20px;
            border-radius: 4px;
            background: #e30613;
            color: #ffffff;
            font-size: 10px;
        }

        .social-icons-modern {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 1.1rem 0 1rem;
        }

        .social-icon-link img {
            width: 26px;
            height: 26px;
            transition: transform 0.3s ease;
        }

        .social-icon-link:hover img {
            transform: scale(1.15);
        }

        .footer-links-extra {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .footer-links-extra a {
            font-size: 0.82rem;
            text-decoration: underline;
        }

        .footer-links-extra i {
            margin-right: 6px;
        }

        .complaints-book-wrapper {
            background-color: #ffffff;
            padding: 10px;
            border-radius: 10px;
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .complaints-book-wrapper:hover {
            transform: translateY(-4px);
        }

        .footer-bottom {
            margin-top: 35px;
            padding: 18px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            text-align: center;
            font-size: 0.75rem;
            color: #b3b3b3;
        }

        .footer-bottom p {
            font-size: 0.75rem;
            margin-bottom: 0;
            color: #b3b3b3;
        }

        .footer-bottom a {
            font-size: 0.75rem;
            color: #ffffff;
        }
    </style>

    <footer class="footer-modern">
        <div class="container">
            <div class="row gy-4">
                <!-- Columna 1: Certificado -->
                <div class="col-lg-3 col-md-6">
                    <h3>Verifica un certificado</h3>
                    <p>Ingresa el DNI del titular y comprueba en segundos que el certificado de CPA Academy es auténtico.</p>
                    <a href="{{ route('certificado_validar') }}" class="footer-cta-btn">
                        <span class="cta-check"><i class="fa fa-check" aria-hidden="true"></i></span>
                        Validar certificado
                    </a>
                </div>

                <!-- Columna 2: Conócenos -->
                <div class="col-lg-2 col-md-6">
                    <h3>Conócenos</h3>
                    <ul>
                        <li><a href="{{ route('web_about') }}">Nosotros</a></li>
                        <li><a href="{{ route('web_why_cpa') }}">¿Por qué elegirnos?</a></li>
                        <li><a href="{{ route('web_testimonials') }}">Testimonios</a></li>
                        <li><a href="{{ route('web_faq') }}">Preguntas Frecuentes</a></li>
                    </ul>
                </div>

                <!-- Columna 3: Legal -->
                <div class="col-lg-2 col-md-6">
                    <h3>Legal</h3>
                    <ul>
                        <li><a href="{{ route('politicas_privacidad') }}">Políticas de privacidad</a></li>
                        <li><a href="{{ route('politicas_devoluciones') }}">Políticas de devoluciones</a></li>
                        <li><a href="{{ route('terms_main') }}">Términos y condiciones</a></li>
                        <li><a href="{{ route('politicas_cookies') }}">Política sobre las cookies</a></li>
                        <li><a href="{{ route('complaints_book') }}">Libro de Reclamaciones</a></li>
                        <li>
                            <button type="button" class="footer-cookie-config" data-cpa-consent-open>Configurar cookies</button>
                        </li>
                    </ul>
                </div>

                <!-- Columna 4: Contacto -->
                <div class="col-lg-3 col-md-6">
                    <h3>Contacto</h3>
                    <div class="contact-item">
                        <span class="contact-icon"><i class="fa fa-phone" aria-hidden="true"></i></span>
                        <span>967 052 506</span>
                    </div>
                    <div class="contact-item">
                        <span class="contact-icon"><i class="fa fa-envelope" aria-hidden="true"></i></span>
                        <span>capacitacion@globalcpaperu.com</span>
                    </div>

                    <div class="social-icons-modern">
                        <a href="https://www.facebook.com/CPAacademy" target="_blank" rel="noopener" class="social-icon-link"
                            aria-label="Facebook">
                            <img loading="lazy" decoding="async"
                                src="{{ asset('themes/webpage/images/logos/facebook-round.svg') }}" alt="Facebook">
                        </a>
                        <a href="https://www.instagram.com/academycpa" target="_blank" rel="noopener"
                            class="social-icon-link" aria-label="Instagram">
                            <img loading="lazy" decoding="async"
                                src="{{ asset('themes/webpage/images/logos/instagram-round.svg') }}" alt="Instagram">
                        </a>
                        <a href="https://www.tiktok.com/@cpaacademyperu" target="_blank" rel="noopener"
                            class="social-icon-link" aria-label="TikTok">
                            <img loading="lazy" decoding="async"
                                src="{{ asset('themes/webpage/images/logos/tik_tok-round.svg') }}" alt="TikTok">
                        </a>
                        <a href="https://www.youtube.com/@CPAAcademyPeru" target="_blank" rel="noopener"
                            class="social-icon-link" aria-label="YouTube">
                            <img loading="lazy" decoding="async"
                                src="{{ asset('themes/webpage/images/logos/youtube-round.svg') }}" alt="YouTube">
                        </a>
                        <a href="https://www.linkedin.com/school/academy-cpa/?viewAsMember=true" target="_blank"
                            rel="noopener" class="social-icon-link" aria-label="LinkedIn">
                            <img loading="lazy" decoding="async"
                                src="{{ asset('themes/webpage/images/logos/linkedin.png') }}" alt="LinkedIn">
                        </a>
                        <a href="https://wa.link/3aaore" target="_blank" rel="noopener" class="social-icon-link"
                            aria-label="WhatsApp asesor" title="WhatsApp asesor">
                            <img loading="lazy" decoding="async"
                                src="{{ asset('themes/webpage/images/logos/whatsapp.png') }}" alt="WhatsApp asesor">
                        </a>
                    </div>

                    <div class="footer-links-extra">
                        <a href="https://open.spotify.com/show/5U5IbzbehsV7zxIgdtDZBo" target="_blank" rel="noopener">
                            <i class="fa fa-headphones" style="color: #1DB954;" aria-hidden="true"></i>Spotify
                        </a>
                        <a href="https://whatsapp.com/channel/0029VasF8Tl84Om6bo0ZdA2o" target="_blank" rel="noopener">
                            <i class="fa fa-whatsapp" style="color: #25D366;" aria-hidden="true"></i>Canal de WhatsApp
                        </a>
                    </div>
                </div>

                <!-- Columna 5: Libro de Reclamaciones -->
                <div class="col-lg-2 col-md-6 text-lg-end text-start">
                    <a href="{{ route('complaints_book') }}" class="complaints-book-wrapper">
                        <img loading="lazy" decoding="async" src="{{ asset('themes/webpage/images/libroReclamaciones2.png') }}"
                            alt="Libro de Reclamaciones" class="img-fluid" style="max-width: 120px;">
                    </a>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} CPA Academy. GLOBAL CPA BUSINESS SCHOOL S.A.C. &middot; RUC 20613668323 &middot;
                    Desarrollado por <a href="https://aracodeperu.com/" target="_blank"
                        rel="noopener noreferrer">ARACODE SMART SOLUTIONS</a></p>
            </div>
        </div>
    </footer>
</div>
