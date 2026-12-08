@props(['landing', 'teachersPremium' => []])

@if (filled($landing->staff_section ?? null))
    <style>
        .text-navy-custom { color: #002060 !important; }
        :is(.dark, .dark-only) .text-navy-custom { color: #f6f7fb !important; }

        .bg-item-custom { background-color: #ffffff !important; }
        :is(.dark, .dark-only) .bg-item-custom {
            background-color: #1d273a !important;
            border-color: #374558 !important;
        }

        .bg-badge-custom { background-color: rgba(0, 32, 96, 0.05) !important; }
        :is(.dark, .dark-only) .bg-badge-custom { background-color: rgba(246, 247, 251, 0.1) !important; }

        /* Asegurar renderizado de iconos Font Awesome 6 */
        .fa-solid, .fas {
            font-family: "Font Awesome 6 Free" !important;
            font-weight: 900 !important;
        }

        #teacherDetailsModal .modal-content-custom {
            background-color: #ffffff;
            color: #334155;
        }

        :is(.dark, .dark-only) #teacherDetailsModal .modal-content-custom {
            background-color: #1d273a !important;
            color: #cbd5e1 !important;
            border: 1px solid #374558;
        }

        /* Scrollbar personalizado para el modal */
        .modal-content-custom::-webkit-scrollbar { width: 6px; }
        .modal-content-custom::-webkit-scrollbar-thumb {
            background: #cbd5e1; border-radius: 10px;
        }
    </style>

    <div class="container-fluid card aos-animate mt-5 border-0 shadow-none bg-transparent" data-aos="fade-up">
        <div class="row">
            <div class="col-md-12">
                <div class="card-body p-4 p-lg-5">
                    <!-- Header de Sección -->
                    <div class="text-center lp-header">
                        <span class="lp-badge">
                            <i class="fa-solid fa-users"></i> {{ $landing->staff_section['name'] }}
                        </span>
                        <h2 class="lp-title">{{ $landing->staff_section['title'] }}</h2>
                        <p class="lp-text">{{ $landing->staff_section['description'] }}</p>
                    </div>

                    @php
                        $teacherCount = count($teachersPremium);
                        // Con más de 4 docentes el track se duplica para que el bucle sea continuo.
                        $teachersToShow = $teacherCount > 4
                            ? array_merge($teachersPremium, $teachersPremium)
                            : $teachersPremium;
                    @endphp

                    @if (filled($teachersPremium))
                    <div class="carousel-viewport">
                        <div class="carousel-track {{ $teacherCount > 4 ? 'is-carousel' : 'is-static' }}"
                            id="carouselTrack"
                            @if ($teacherCount > 4) style="animation-duration: {{ 8 * $teacherCount }}s;" @endif>
                            @foreach ($teachersToShow as $index => $teacher)
                                <div class="teacher-carousel-item">
                                    <div class="lp-teacher-card"
                                        data-teacher="{{ base64_encode(json_encode($teacher)) }}"
                                        onclick="openTeacherModal(this)">
                                        <div class="lp-teacher-media">
                                            <img loading="lazy" decoding="async" src="{{ $teacher['img'] }}"
                                                alt="{{ $teacher['name'] }}">
                                        </div>
                                        <div class="lp-teacher-body">
                                            <h5 class="lp-teacher-name">{{ $teacher['name'] }}</h5>
                                            <p class="lp-teacher-role">{{ $teacher['role'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Usamos @push para enviar el modal al final del layout y evitar problemas de stacking context --}}
    @push('content_after')
        <div id="teacherDetailsModal"
        class="fixed inset-0 z-[10000000] hidden bg-gray-900/60 backdrop-blur-[2px] opacity-0 transition-opacity duration-300 ease-out flex items-center justify-center p-4"
        style="z-index: 10000000 !important;">
        <div class="relative modal-content-custom w-full max-w-4xl max-h-[90vh] overflow-y-auto rounded-2xl shadow-2xl transform translate-y-4 opacity-0 transition-all duration-300 ease-out"
            onclick="event.stopPropagation()">

            <button type="button" class="absolute top-4 right-4 text-gray-400 hover:text-navy-custom dark:hover:text-white text-3xl z-10"
                onclick="closeTeacherDetailsModal()">&times;</button>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-0">
                <!-- Imagen del Docente -->
                <div class="md:col-span-5 bg-gray-50 dark:bg-slate-800/50 flex items-center justify-center p-4">
                    <img loading="lazy" decoding="async" id="modalTeacherImage" src="" alt="" class="rounded-lg mx-auto" style="width: 100% !important; max-width: 300px !important; height: auto !important; max-height: 300px !important; object-fit: contain !important;">
                </div>

                <!-- Información -->
                <div class="md:col-span-7 p-6 md:p-8 overflow-y-auto max-h-[80vh]">
                    <h3 id="modalTeacherName" class="text-3xl font-bold text-navy-custom dark:text-white mb-1"></h3>
                    <h5 id="modalTeacherRole" class="text-xl font-semibold text-[#f8aa4b] mb-6"></h5>

                    <div id="modalTeacherResumes" class="space-y-4"></div>
                    <p id="modalNoExperience" class="text-gray-500 italic mt-4 hidden">No hay información disponible.</p>
                </div>
            </div>
        </div>
    </div>
    @endpush

    <style>
        #teacherDetailsModal.opacity-100 .modal-content-custom { transform: translateY(0); opacity: 1; }
        /* Cabecera de la sección */
        .lp-header { margin-bottom: 8px; }

        .lp-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fdeaea;
            border: 1px solid #f9d9db;
            color: #c7121b;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.2px;
            line-height: 1;
            padding: 7px 14px;
            border-radius: 999px;
            margin-bottom: 18px;
        }

        .lp-title {
            font-size: 30px;
            font-weight: 700;
            line-height: 1.2;
            color: #111111;
            text-transform: none;
            letter-spacing: normal;
            margin: 0 0 10px;
        }

        .lp-text {
            font-size: 13.8px;
            line-height: 1.65;
            color: #6b7280;
            max-width: 720px;
            margin: 0 auto;
        }

        /* Tarjeta de docente */
        .lp-teacher-card {
            display: flex;
            flex-direction: column;
            height: 100%;
            width: 100%;
            background: #ffffff;
            border: 1px solid #ececec;
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            cursor: pointer;
            transition: transform 0.35s ease, box-shadow 0.35s ease;
        }

        .lp-teacher-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.09);
        }

        .lp-teacher-media { padding: 10px 10px 0; }

        .lp-teacher-media img {
            display: block;
            width: 100%;
            height: 200px;
            object-fit: cover;
            object-position: center top;
            border-radius: 10px;
            background: #f3f4f6;
        }

        .lp-teacher-body {
            flex: 1;
            padding: 14px 16px 18px;
            text-align: center;
        }

        .lp-teacher-name {
            font-size: 13.5px;
            font-weight: 700;
            line-height: 1.35;
            color: #111111;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin: 0 0 6px;
        }

        .lp-teacher-role {
            font-size: 12.5px;
            font-weight: 500;
            line-height: 1.55;
            color: #4b5563;
            margin: 0;
        }

        :is(.dark, .dark-only) .lp-title { color: #f6f7fb; }
        :is(.dark, .dark-only) .lp-text { color: #b4b7c5; }
        :is(.dark, .dark-only) .lp-teacher-card { background: #1d273a; border-color: #374558; }
        :is(.dark, .dark-only) .lp-teacher-name { color: #f6f7fb; }
        :is(.dark, .dark-only) .lp-teacher-role { color: #cbd5e1; }

        /* Carrusel: solo con más de 4 docentes */
        .carousel-viewport { overflow: hidden; padding: 26px 0 34px; position: relative; width: 100%; }
        .carousel-track { display: flex; gap: 24px; }
        .carousel-track.is-carousel {
            width: max-content;
            animation: scroll-infinite 50s linear infinite;
        }
        .carousel-track.is-carousel:hover { animation-play-state: paused; }
        @keyframes scroll-infinite { 0% { transform: translateX(0); } 100% { transform: translateX(calc(-50% - 12px)); } }

        /* 1 a 4 docentes: sin animación y siempre centrados */
        .carousel-track.is-static {
            width: 100%;
            flex-wrap: wrap;
            justify-content: center;
            animation: none;
        }

        .teacher-carousel-item { flex: 0 0 260px; }

        /* En modo estático las tarjetas se ajustan para caber centradas en una fila */
        .carousel-track.is-static .teacher-carousel-item {
            flex: 1 1 0;
            min-width: 0;
            max-width: 260px;
        }

        @media (max-width: 991.98px) {
            .carousel-track.is-static .teacher-carousel-item { flex: 1 1 220px; }
        }
    </style>

    <script>
        function openTeacherModal(element) {
            const teacherData = JSON.parse(atob(element.getAttribute('data-teacher')));
            showTeacherDetails(teacherData);
        }

        function showTeacherDetails(teacher) {
            const teacherDetailsModal = document.getElementById('teacherDetailsModal');
            if(!teacherDetailsModal) return;

            const modalContent = teacherDetailsModal.querySelector('.modal-content-custom');

            document.getElementById('modalTeacherName').textContent = teacher.name;
            document.getElementById('modalTeacherRole').textContent = teacher.role;

            const imgElement = document.getElementById('modalTeacherImage');
            imgElement.src = teacher.img;
            imgElement.alt = teacher.name;

            const resumesContainer = document.getElementById('modalTeacherResumes');
            resumesContainer.innerHTML = ''; // Limpiar resumes anteriores

            if (teacher.resumes && teacher.resumes.length > 0) {
                document.getElementById('modalNoExperience').classList.add('hidden');
                teacher.resumes.forEach(resume => {
                    if (resume.type === 'work experience') {
                        const resumeDiv = document.createElement('div');
                        resumeDiv.className = 'flex items-start bg-gray-50 dark:bg-white/5 p-3 rounded-lg border border-gray-100 dark:border-gray-700';
                        resumeDiv.innerHTML = `
                            <i class="fa-solid fa-circle-check text-blue-500 mt-1 mr-3"></i>
                            <p class="text-sm md:text-base leading-relaxed flex-1">${resume.description}</p>
                        `;
                        resumesContainer.appendChild(resumeDiv);
                    }
                });
            } else {
                document.getElementById('modalNoExperience').classList.remove('hidden');
            }

            teacherDetailsModal.classList.remove('hidden');
            // Forzar un reflow para asegurar que las transiciones CSS se apliquen
            void teacherDetailsModal.offsetWidth;
            teacherDetailsModal.classList.add('opacity-100');
            modalContent.classList.remove('translate-y-4', 'opacity-0');
            document.body.style.overflow = 'hidden'; // Bloquear scroll del body
        }

        function closeTeacherDetailsModal() {
            const teacherDetailsModal = document.getElementById('teacherDetailsModal');
            if(!teacherDetailsModal) return;
            const modalContent = teacherDetailsModal.querySelector('.modal-content-custom');

            teacherDetailsModal.classList.remove('opacity-100');
            if(modalContent) modalContent.classList.add('translate-y-4', 'opacity-0');

            // Esperar a que termine la transición de opacidad antes de ocultar completamente
            teacherDetailsModal.addEventListener('transitionend', function handler() {
                teacherDetailsModal.classList.add('hidden');
                teacherDetailsModal.removeEventListener('transitionend', handler);
            }, { once: true });
            document.body.style.overflow = ''; // Restaurar scroll del body
        }

        // Cerrar modal con la tecla Escape
        document.addEventListener('keydown', function(event) {
            const modal = document.getElementById('teacherDetailsModal');
            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeTeacherDetailsModal();
            }
        });

        // Cerrar modal al hacer clic en el overlay
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('teacherDetailsModal');
            if (event.target === modal) {
                closeTeacherDetailsModal();
            }
        });
    </script>
@endif
