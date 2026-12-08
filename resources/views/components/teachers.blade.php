
<div>    
    <section class="teachers-head">
        <div class="container">
            <h1 class="ara_title">Te enseñan quienes resolvieron esta semana el caso que tú enfrentarás mañana</h1>
        </div>
    </section>

    <style>
        .teachers-head {
            padding: 10px 0 0;
        }
        .teachers-head .ara_title {
            max-width: 940px;
            margin: 0 auto;
            padding: 0 0 25px;
            font-size: 30px;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: -0.01em;
            color: inherit;
            text-align: center;
        }
        @media (max-width: 767.98px) {
            .teachers-head .ara_title {
                font-size: 23px;
                line-height: 1.3;
                padding: 0 6px 20px;
            }
        }
    </style>

    <!-- Propuesta de Diseño Moderno Opción 3 -->
    <style>
        .teachers-section-opt3 {
            padding: 60px 0;
            /* background-color: #f4f7f9; */
            /* Un fondo ligeramente diferente para la sección */
        }

        .teacher-card-opt3 {
            position: relative;
            background: #fff;
            border-radius: 12px;
            padding: 18px;
            padding-top: 78px;
            /* Espacio para la imagen que sobresale */
            text-align: center;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.07);
            transition: all 0.4s ease;
            overflow: visible;
            /* Permitir que la imagen se salga */
            margin-top: 62px;
            /* Margen para la imagen */
            cursor: pointer;
        }

        .teacher-card-opt3:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.1);
        }

        .teacher-img-wrapper-opt3 {
            position: absolute;
            top: -62px;
            /* Posicionar la imagen arriba */
            left: 50%;
            transform: translateX(-50%);
            width: 124px;
            height: 124px;
            border-radius: 50%;
            /* Anillo oscuro exterior + aro blanco interior (la foto queda dentro) */
            padding: 4px;
            background: #ffffff;
            border: 5px solid #2f2f2f;
            box-sizing: border-box;
            transition: all 0.4s ease;
        }

        .teacher-card-opt3:hover .teacher-img-wrapper-opt3 {
            transform: translateX(-50%) translateY(-8px) scale(1.03);
            /* Efecto hover para la imagen */
        }

        /* La foto llega de la BD como PNG recortado con fondo transparente: se
           compone sobre un degradado oscuro para que se vea como la referencia. */
        .teacher-img-opt3 {
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center bottom;
            border-radius: 50%;
            border: 0;
            background: radial-gradient(circle at 50% 32%, #454545 0%, #333333 45%, #1d1d1d 100%);
            display: block;
        }

        .teacher-name-opt3 {
            font-size: 1.15rem;
            font-weight: 700;
            color: #111827;
            margin-top: 6px;
            margin-bottom: 6px;
        }

        .teacher-role-opt3 {
            font-size: 0.75rem;
            line-height: 1.45;
            color: #6b7280;
            font-weight: 400;
            text-transform: none;
            letter-spacing: 0;
        }

        .teachers-section-opt3 .row {
            display: flex;
            flex-wrap: wrap;
        }

        .teachers-section-opt3 .row > [class*="col-"] {
            display: flex;
            flex-direction: column;
        }

        .teachers-section-opt3 .teacher-card-opt3 {
            display: flex;
            flex-direction: column;
            height: 100%;
            box-sizing: border-box;
        }

        .teachers-section-opt3 .teacher-content-opt3 {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
    </style>

    <section class="teachers-section-opt3">
        <div class="container">
            <div class="row g-4 justify-content-center">
                @foreach ($teachers as $k => $teacher)
                    <div class="col-md-6 col-lg-4 col-xl-3">
                        <div class="teacher-card-opt3" data-bs-toggle="modal"
                            data-bs-target="#modalOpt2{{ $k }}">
                            <div class="teacher-img-wrapper-opt3">
                                <img loading="lazy" decoding="async" src="{{ asset('storage/' . $teacher->item->items[3]->content) }}"
                                    alt="{{ $teacher->item->items[0]->content }}" class="teacher-img-opt3">
                            </div>
                            <div class="teacher-content-opt3">
                                <h4 class="teacher-name-opt3">{{ $teacher->item->items[0]->content }}</h4>
                                <p class="teacher-role-opt3">{{ $teacher->item->items[1]->content }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Empujar los modales a un stack para evitar problemas de z-index con AOS --}}
    @push('modals')
        <!-- Modals para la sección de Docentes -->
        @foreach ($teachers as $k => $teacher)
            <div class="modal fade" id="modalOpt2{{ $k }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 15px; overflow: hidden;">
                        <div class="row g-0">
                            <div class="col-md-5 d-none d-md-block"
                                style="background-image: url('{{ asset('storage/' . $teacher->item->items[3]->content) }}'); background-size: cover; background-position: center;">
                            </div>
                            <div class="col-md-7">
                                <div class="modal-header border-0 pb-0">
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4 p-lg-5">
                                    <h3 class="fw-bold text-gray-900 dark:!text-white mb-1">{{ $teacher->item->items[0]->content }}</h3>
                                    <p class="text-danger fw-bold text-uppercase mb-4">
                                        {{ $teacher->item->items[1]->content }}</p>
                                    <p class="text-gray-600 dark:text-gray-400" style="line-height: 1.8;">
                                        {{ $teacher->item->items[2]->content }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endpush
</div>
