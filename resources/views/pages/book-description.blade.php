@extends('layouts.webpage')

@section('content')

    <style>
        .book-hero {
            background-color: #c7121b;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.07) 1px, transparent 1px);
            background-size: 62px 62px;
            border-radius: 18px;
            border: 0;
            overflow: hidden;
            position: relative;
            color: #ffffff;
            padding: 30px 40px 34px;
            text-align: center;
        }

        .book-hero h1 {
            font-size: 2.2rem;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: -0.01em;
            color: #ffffff;
            margin: 0 auto 10px;
            max-width: 960px;
        }

        .book-hero p {
            font-size: 0.95rem;
            line-height: 1.55;
            font-weight: 400;
            color: rgba(255, 255, 255, 0.92);
            max-width: 660px;
            margin: 0 auto;
        }

        @media (max-width: 767.98px) {
            .book-hero { padding: 24px 22px 26px; }
            .book-hero h1 { font-size: 1.85rem; }
            .book-hero p { font-size: 0.9rem; }
        }

        .book-buy-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding-top: 16px;
        }

        .book-btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 11px 20px;
            border: 0;
            border-radius: 8px;
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            white-space: nowrap;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .book-btn:hover {
            color: #ffffff;
            text-decoration: none;
            transform: translateY(-2px);
        }

        .book-btn i {
            font-size: 0.95rem;
            line-height: 1;
        }

        .book-btn--dark {
            background: #1d1d1b;
            box-shadow: 0 8px 18px rgba(29, 29, 27, 0.22);
        }

        .book-btn--red {
            background: #c7121b;
            background-image: linear-gradient(180deg, #d81a22 0%, #c7121b 100%);
            box-shadow: 0 8px 18px rgba(199, 18, 27, 0.28);
        }

        @media (max-width: 575.98px) {
            .book-buy-row { flex-direction: column; align-items: stretch; }
            .book-btn { justify-content: center; }
        }

        .book-editions-wrap {
            background: #f7f8f9;
            padding: 40px 0 44px;
            margin-top: 40px;
        }

        .book-editions-title {
            text-align: center;
            font-size: 1.55rem;
            font-weight: 700;
            color: #1d1d1b;
            margin: 0 0 28px;
        }

        .book-editions {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 26px;
        }

        .book-edition {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .book-edition-cover {
            width: 100%;
            background: #ffffff;
            border-radius: 12px;
            padding: 18px 18px 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .book-edition-cover img {
            display: block;
            width: 100%;
            height: 280px;
            object-fit: contain;
        }

        .book-edition h3 {
            font-size: 0.88rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            color: #1d1d1b;
            text-align: center;
            margin: 16px 0 4px;
        }

        .book-edition p {
            font-size: 0.75rem;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #6f7276;
            text-align: center;
            margin: 0 0 16px;
        }

        .book-edition-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 12px 16px;
            border-radius: 8px;
            background: #1d1d1b;
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .book-edition-btn:hover {
            background: #000000;
            color: #ffffff;
            text-decoration: none;
        }

        .book-edition-btn svg {
            width: 14px;
            height: 14px;
            fill: currentColor;
            flex: 0 0 auto;
        }

        @media (max-width: 991.98px) {
            .book-editions { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 767.98px) {
            .book-editions { grid-template-columns: 1fr; }
            .book-edition-cover img { height: 240px; }
        }

        .book-tabs .tabs-list .btn.tab-active {
            background: #c7121b;
            background-image: linear-gradient(180deg, #d81a22 0%, #c7121b 100%);
            color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 6px 16px rgba(199, 18, 27, 0.28);
        }
    </style>

    <!-- Loader starts-->
    <!-- Loader ends-->
    <!-- tap on top starts-->
    <div class="tap-top"><i data-feather="chevrons-up"></i></div>
    <!-- tap on tap ends-->


    <!-- page-wrapper Start-->
    <div class="page-wrapper" id="pageWrapper">
        <!-- Page Header Start-->
        <x-header />
        <!-- Page Header Ends-->
        <!-- Page Body Start-->
        <div class="page-body-wrapper">
            <!-- Page Sidebar Start-->
            <x-sidebar />

            <!-- Page Sidebar Ends-->
            <div class="page-body" style="padding: 0 0 80px;">

                <div class="container-fluid mt-5">
                    <div class="book-hero mb-4">
                        <h1>Las NIIF como nunca te las explicaron</h1>
                        <p>El Amauta de las NIIF, de Alex Cuzcano: cada norma explicada con su lógica financiera,
                            ejemplos resueltos y lenguaje claro. La obra de consulta que tendrás abierta en cada cierre.</p>
                    </div>
                </div>

                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-4">
                            <img loading="lazy" decoding="async" src="{{ asset('themes/webpage/images/amauta-book.jpeg') }}" alt="">
                        </div>
                        <div class="col-md-8">

                            <div class="card">
                                <div
                                    class="items-center space-y-4 border-b border-slate-200 
                            p-4 dark:border-navy-500 sm:flex-row sm:justify-between sm:space-y-0 sm:px-5">
                                    <h2 class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                        EL AMAUTA DE LAS NIIF | Edición 2025
                                    </h2>
                                    <p>
                                        Dirigida a los contadores públicos, auditores,
                                        consultores, directivos y gerentes financieros de
                                        grandes empresas obligadas a aplicar las NIIF
                                        Plenas, de pequeñas y medianas empresas (NIIF
                                        para PYMES), contadores públicos y funcionarios
                                        públicos de la alta dirección de empresas del
                                        Estado sujetas a las NICSP y estudiantes de las
                                        facultades de Contabilidad.
                                    </p>
                                </div>
                                <div class="p-4 sm:p-5">

                                    <div x-data="{ activeTab: 'tabHome' }" class="book-tabs tabs flex flex-col">
                                        <div
                                            class="is-scrollbar-hidden overflow-x-auto rounded-lg bg-slate-200 dark:bg-slate-200 text-slate-600">
                                            <div class="tabs-list flex px-1.5 py-1">
                                                <button @click="activeTab = 'tabHome'"
                                                    :class="activeTab === 'tabHome' ?
                                                        'tab-active' :
                                                        'text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-red-600'"
                                                    class="btn shrink-0 px-3 py-1.5 font-medium transition-colors">
                                                    Obligación
                                                </button>
                                                <button @click="activeTab = 'tabProfile'"
                                                    :class="activeTab === 'tabProfile' ?
                                                        'tab-active' :
                                                        'text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-red-600'"
                                                    class="btn shrink-0 px-3 py-1.5 font-medium transition-colors">
                                                    ¿Qué hace a esta obra única y útil?
                                                </button>
                                                <button @click="activeTab = 'tabMessages'"
                                                    :class="activeTab === 'tabMessages' ?
                                                        'tab-active' :
                                                        'text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-red-600'"
                                                    class="btn shrink-0 px-3 py-1.5 font-medium transition-colors">
                                                    Sobre su autor
                                                </button>
                                                <button @click="activeTab = 'tabSettings'"
                                                    :class="activeTab === 'tabSettings' ?
                                                        'tab-active' :
                                                        'text-slate-600 hover:text-slate-800 dark:text-slate-400 dark:hover:text-red-600'"
                                                    class="btn shrink-0 px-3 py-1.5 font-medium transition-colors">
                                                    Estructura de la obra
                                                </button>
                                            </div>
                                        </div>
                                        <div class="tab-content pt-4">
                                            <div x-show="activeTab === 'tabHome'"
                                                x-transition:enter="transition-all duration-500 easy-in-out"
                                                x-transition:enter-start="opacity-0 [transform:translate3d(1rem,0,0)]"
                                                x-transition:enter-end="opacity-100 [transform:translate3d(0,0,0)]">
                                                <div>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        "Piensa en NIIF y existirás contablemente"
                                                    </h2>
                                                    <br>
                                                    <p>
                                                        La adopción de las NIIF en el Perú de modo
                                                        obligatorio, con el objetivo de estandarizar la
                                                        información financiera y mejorar la comparabilidad
                                                        y transparencia de los estados financieros a nivel
                                                        nacional e internacional, ha sido un proceso
                                                        gradual, con diferentes fechas de implementación
                                                        según el tipo y tamaño de las empresas.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        Si se discutiera la obligatoriedad de la aplicación
                                                        de las NIIF Plenas o para las PYMES y de las NICSP,
                                                        el Decreto Legislativo N° 1525 (18/02/2022), en
                                                        su artículo 4 referido al Sistema Nacional de
                                                        Contabilidad, pone punto final a tal controversia.
                                                    </p>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        Obligación de las grandes empresas y PYMES de aplicar las NIIF
                                                    </h2>
                                                    <br>
                                                    <h3>
                                                        <b>Sector privado.</b>
                                                    </h3>
                                                    <br>
                                                    <p>
                                                        Según resolución del Consejo Normativo de
                                                        Contabilidad (CNC), las empresas con ingresos
                                                        anuales mayores a 2,300 UIT deben aplicar las
                                                        NIIF Plenas. Y las empresas con ingresos anuales
                                                        mayores a 150 e inferiores a 2,300 UIT deben
                                                        aplicar las NIIF para PYMES en la preparación e
                                                        informe de sus estados financieros.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        Las NIIF son reconocidas y exigidas por los
                                                        diversos organismos supervisores, tales como
                                                        el Consejo Normativo de Contabilidad (CNC), la
                                                        Superintendencia del Mercado de Valores (SMV),
                                                        la Dirección General de Contabilidad Pública del
                                                        MEF (DGCP), la Superintendencia Nacional de
                                                        Aduanas y Administración Tributaria (SUNAT)
                                                    </p>
                                                    <br>
                                                    <h3>
                                                        <b>Sector público.</b>
                                                    </h3>
                                                    <br>
                                                    <p>
                                                        Las empresas del sector público deben aplicar las
                                                        normas y regulaciones emitidas por la DGCP para
                                                        la preparación y presentación de su información
                                                        financiera (EEFF y estados presupuestarios). La
                                                        Directiva n.º 002-2013-EF/51.01, numeral 7, establece
                                                        lo siguiente:
                                                    </p>
                                                    <br>
                                                    <ul>
                                                        <li>
                                                            A.- Los estados financieros de las empresas no
                                                            financieras del Estado deben ser preparados
                                                            y presentados de acuerdo a las NIIF y demás
                                                            disposiciones legales sobre la materia. En
                                                            el caso de las empresas financieras del
                                                            Estado, las normas para la preparación y
                                                            presentación de información financiera
                                                            deben estar armonizadas a las NIIF con
                                                            los diferimientos y excepciones según lo
                                                            dispuesto por la SBS.
                                                        </li>
                                                        <br>
                                                        <li>
                                                            B.- Los estados financieros de las entidades
                                                            de carácter empresarial de los gobiernos
                                                            nacional, regional y locales comprendidos
                                                            en la citada directiva, deben ser preparados
                                                            y presentados con sujeción a las Normas
                                                            Internacionales de Contabilidad del Sector
                                                            Público (NICSP).
                                                        </li>
                                                    </ul>
                                                    <p>
                                                        Las NICSP están en camino a ser adoptadas
                                                        plenamente. La DGCP inició en 2021 el plan de
                                                        implementación de estos estándares; las entidades
                                                        del estado han presentado sus primeros estados
                                                        financieros bajo NICSP Plenas al 31 de diciembre
                                                        de 2024.
                                                    </p>
                                                </div>
                                            </div>
                                            <div x-show="activeTab === 'tabProfile'"
                                                x-transition:enter="transition-all duration-500 easy-in-out"
                                                x-transition:enter-start="opacity-0 [transform:translate3d(1rem,0,0)]"
                                                x-transition:enter-end="opacity-100 [transform:translate3d(0,0,0)]">
                                                <div>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        1.- Su enfoque analítico y explicativo
                                                    </h2>
                                                    <br>
                                                    <p>
                                                        El Amauta de las NIIF refleja una aspiración:
                                                        traducir lo complejo en simple. Su objetivo es
                                                        explicar cada norma con precisión, revelando
                                                        su lógica funcional subyacente y ofreciendo
                                                        una metodología práctica para su aplicación.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>LOS ANÁLISIS Y COMENTARIOS EXHAUSTIVOS: </b><br>
                                                        Que explican la lógica, el sentido y alcance
                                                        de cada norma NIIF (la filosofía contable de
                                                        las NIIF).
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>SUS HERRAMIENTAS VISUALES:</b><br>
                                                        Innumerables cuadros sinópticos que facilitan
                                                        la comprensión y retención de la información.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>SU ENFOQUE DIDÁCTICO Y PRÁCTICO:</b><br>
                                                        La incorporación de 300 casos que le dan al
                                                        libro un carácter práctico, utilitario y enfáticamente
                                                        pedagógico.
                                                    </p>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        2.- Su autor
                                                    </h2>
                                                    <br>
                                                    <p>
                                                        <b>Alex Cuzcano</b> es uno de los mayores expertos
                                                        en las NIIF en el Perú.
                                                    </p>
                                                    <p>
                                                        La vasta experiencia profesional del autor en
                                                        materia de NIIF, ocupando cargos directivos
                                                        clave en consultoras e instituciones de gran
                                                        prestigio internacional, hace que el libro sea
                                                        un referente de consulta confiable entre los
                                                        operadores de las normas.
                                                    </p>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        3.- A quiénes está dirigido:
                                                    </h2>
                                                    <br>
                                                    <p>
                                                        <b>Profesionales de la Contabilidad.</b><br>
                                                        Que requieren aplicar sin errores las NIIF en función
                                                        a las situaciones reales de las organizaciones
                                                        empresariales, lo que exige un conocimiento
                                                        profundo no solo de la contabilidad sino también
                                                        de las finanzas.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>Directivos y Gerentes
                                                            Financieros.</b> <br>
                                                        Existe una necesidad de comprender las NIIF por
                                                        parte del personal directivo de las empresas; que
                                                        pueden tener un perfil financiero, pero que no han
                                                        profundizado en el aspecto contable-financiero de
                                                        este tipo de normas, y que requieren conocerlas
                                                        para el cumplimiento de la presentación de estados
                                                        financieros.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>Pequeñas y Medianas Empresas
                                                            (PYMEs).</b><br>
                                                        Es imperativo que las pequeñas y medianas
                                                        empresas con ingresos anuales mayores a 150
                                                        UIT y menores a 2,300 UIT sepan cómo adaptar
                                                        la información de sus estados financieros bajo
                                                        los parámetros normativos de las NIIF.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>Contadores y funcionarios de la
                                                            alta dirección de entidades del
                                                            sector público.</b><br>
                                                        A.- Es obligatorio que los estados financieros
                                                        de las empresas no financieras del Estado
                                                        sean preparados y presentados de acuerdo
                                                        a las NIIF y otras disposiciones legales sobre
                                                        la materia.
                                                        <br>
                                                        B.- En el caso de las empresas financieras del
                                                        Estado, la presentación de información
                                                        financiera debe estar armonizada a las NIIF
                                                        con los diferimientos y excepciones según
                                                        lo dispuesto por la Superintendencia de
                                                        Banca, Seguros y AFP.
                                                        <br>
                                                        C.- Los estados financieros de las empresas del
                                                        Estado –del gobierno nacional, gobiernos
                                                        regionales y locales– deben ser preparados
                                                        y presentados con sujeción a las Normas
                                                        Internacionales de Contabilidad del Sector
                                                        Público (NICSP).
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>Auditores y Consultores.</b><br>
                                                        Estos profesionales requieren tener fuentes de
                                                        consultas confiables que afinen sus criterios
                                                        en la evaluación y auditoría con respecto a la
                                                        aplicación adecuada de los estados financieros
                                                        conforme a las NIIF.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        <b>Estudiantes universitarios de
                                                            Contabilidad.</b><br>
                                                        La obra les permitirá a los estudiantes de pregrado
                                                        a orientar su aprendizaje hacia un conocimiento
                                                        más especializado en las NIIF que les abrirá las
                                                        puertas de las empresas de mayor nivel.
                                                    </p>
                                                </div>
                                            </div>
                                            <div x-show="activeTab === 'tabMessages'"
                                                x-transition:enter="transition-all duration-500 easy-in-out"
                                                x-transition:enter-start="opacity-0 [transform:translate3d(1rem,0,0)]"
                                                x-transition:enter-end="opacity-100 [transform:translate3d(0,0,0)]">
                                                <div>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        ALEX CUZCANO
                                                    </h2>
                                                    <br>
                                                    <p>
                                                        La trayectoria profesional de Alex Cuzcano como
                                                        Contador Público es impresionante. Con Maestría
                                                        en Finanzas por EADA Business School (Barcelona,
                                                        España); Maestría en Dirección de Finanzas
                                                        Corporativas y Riesgo Financiero por la Pontificia
                                                        Universidad Católica del Perú (PUCP); Maestría en
                                                        Auditoría por la Universidad del Pacífico; Posgrado
                                                        en Normas Internacionales de Información
                                                        Financiera (NIIF) por la Universidad de Lima.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        Actualmente es Socio de Auditoría y Consultoría
                                                        Contable en Global CPA. Y anteriormente se desempeñó
                                                        en los siguientes cargos: Consultor del
                                                        Banco Interamericano de Desarrollo (BID) para
                                                        el MEF sobre proceso de implementación de
                                                        las NICSP; Gerente Senior en el área de AAS (Accounting
                                                        Advisory Services) para KPMG en Perú,
                                                        siendo responsable de los servicios de consultoría
                                                        contable, principalmente relacionados a NIIF,
                                                        luego de su paso como Gerente de Auditoría;
                                                        Gerente de Auditoría en Deloitte Perú y auditor
                                                        externo en Deloitte España (Barcelona); Gerente
                                                        de Contabilidad y Control de Gestión en el Banco
                                                        BCI Perú.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        Es experto en supervisión de auditorías financieras
                                                        y presupuestales realizadas de conformidad
                                                        con el Manual de Auditoría Financiera Gubernamental
                                                        aplicable a empresas supervisadas por la
                                                        Contraloría General de la República del Perú.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        Ha realizado el acompañamiento a cooperativas
                                                        de ahorro y crédito en la implementación del
                                                        Manual de Contabilidad (SBS) y reexpresión de
                                                        estados financieros y a las entidades financieras
                                                        en su proceso de implementación del Nuevo
                                                        Manual de Contabilidad (SBS) y reexpresión de
                                                        estados financieros, durante sus procesos.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        En el campo gremial contable, es Representante
                                                        del Consejo Normativo de Contabilidad en el GLENIF;
                                                        Miembro del Comité Técnico Permanente de
                                                        la JDCCPP (2022-2024); Coordinador General de
                                                        las DOM ante la IFAC (2023-2026); Miembro de la
                                                        Comisión Técnica de Control de Calidad ante la
                                                        Asociación Interamericana de Contabilidad (AIC)
                                                        (2020–2023); y fue Miembro del Comité Técnico
                                                        de Auditoría de la Junta de Decanos de Colegio
                                                        de Contadores Públicos del Perú (2018–2020).
                                                    </p>
                                                    <br>
                                                    <p>
                                                        Docente de pregrado y posgrado en la Pontificia
                                                        Universidad Católica del Perú (PUCP) y en la
                                                        Universidad ESAN. Fue docente de pregrado y
                                                        posgrado en la Universidad de Lima y de la División
                                                        Ejecutiva de la Universidad del Pacífico. Fue
                                                        instructor en el Instituto Peruano de Auditores
                                                        Independientes (IPAI). Participa como docente
                                                        invitado en universidades y escuelas de posgrado
                                                        del interior del Perú y en los colegios de contadores
                                                        públicos del país.
                                                    </p>
                                                    <br>
                                                    <p>
                                                        Colabora como conferencista en eventos de Contabilidad
                                                        y Auditoría a nivel nacional (CONANIIF,
                                                        Audita, Congreso Nacional de Contadores) e internacional,
                                                        participando en los países de México,
                                                        Chile, Colombia, Ecuador, Bolivia y Guatemala.
                                                    </p>
                                                </div>
                                            </div>
                                            <div x-show="activeTab === 'tabSettings'"
                                                x-transition:enter="transition-all duration-500 easy-in-out"
                                                x-transition:enter-start="opacity-0 [transform:translate3d(1rem,0,0)]"
                                                x-transition:enter-end="opacity-100 [transform:translate3d(0,0,0)]">
                                                <div>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        I. INFORMACIÓN FINANCIERA DE CALIDAD
                                                    </h2>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        II. EL MARCO CONCEPTUAL COMO BASE
                                                        PARA EL APRENDIZAJE DE LAS NIIF
                                                    </h2>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        III.- FINANZAS PARA DOMINAR LAS NIIF
                                                    </h2>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        IV.- NIIF 13 “DETERMINACIÓN DEL VALOR
                                                        RAZONABLE”
                                                    </h2>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        V.- NIIF RELACIONADAS A LOS ACTIVOS NO
                                                        FINANCIEROS
                                                    </h2>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        VI.- NIIF RELACIONADA A LOS PASIVOS NO
                                                        FINANCIEROS
                                                    </h2>
                                                    <br>
                                                    <h2
                                                        class="text-lg font-medium tracking-wide text-slate-700 dark:text-navy-100">
                                                        VII.- NIIF RELACIONADAS A LA PRESENTACIÓN
                                                        DE ESTADOS FINANCIEROS
                                                    </h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="my-7 h-px bg-slate-200 dark:bg-navy-500"></div>

                                    <div class="book-buy-row">
                                        <a class="book-btn book-btn--dark"
                                            href="{{ asset('themes/webpage/El_Amauta_de_las_NIIF.pdf') }}"
                                            download="El_Amauta_de_las_NIIF">
                                            <i class="fa fa-download" aria-hidden="true"></i>
                                            Descargar Brochure
                                        </a>
                                        <a class="book-btn book-btn--red"
                                            href="https://www.amazon.com/-/es/dp/B0DVTBXPCF?binding=kindle_edition&ref=dbs_dp_rwt_sb_pc_tkin"
                                            target="_blank" rel="noopener">
                                            <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                                            Comprar ebook
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="book-editions-wrap">
                    <div class="container">
                        <h2 class="book-editions-title">Ediciones anteriores</h2>
                        <div class="book-editions">
                            <div class="book-edition">
                                <div class="book-edition-cover">
                                    <img loading="lazy" decoding="async"
                                        src="{{ asset('themes/webpage/images/amauta_2020.jpg') }}"
                                        alt="El Amauta de las NIIF, edición 2020">
                                </div>
                                <h3>EL AMAUTA DE LAS NIIF</h3>
                                <p>EDICIÓN 2020</p>
                                <a class="book-edition-btn"
                                    href="https://isbn.bnp.gob.pe/catalogo.php?mode=busqueda_menu&id_autor=64814&pagina=2"
                                    target="_blank" rel="noopener">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 3a2 2 0 0 1 2-2h7l5 5v15a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V3Zm9 0v5h5l-5-5Z" />
                                    </svg>
                                    Información
                                </a>
                            </div>
                            <div class="book-edition">
                                <div class="book-edition-cover">
                                    <img loading="lazy" decoding="async"
                                        src="{{ asset('themes/webpage/images/amauta_2021.jpg') }}"
                                        alt="El Amauta de las NIIF, edición 2021">
                                </div>
                                <h3>EL AMAUTA DE LAS NIIF</h3>
                                <p>EDICIÓN 2021</p>
                                <a class="book-edition-btn"
                                    href="https://isbn.bnp.gob.pe/catalogo.php?mode=detalle&nt=122583" target="_blank"
                                    rel="noopener">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 3a2 2 0 0 1 2-2h7l5 5v15a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V3Zm9 0v5h5l-5-5Z" />
                                    </svg>
                                    Información
                                </a>
                            </div>
                            <div class="book-edition">
                                <div class="book-edition-cover">
                                    <img loading="lazy" decoding="async"
                                        src="{{ asset('themes/webpage/images/amauta_2023.jpg') }}"
                                        alt="El Amauta de las NIIF, edición 2023">
                                </div>
                                <h3>EL AMAUTA DE LAS NIIF</h3>
                                <p>EDICIÓN 2023</p>
                                <a class="book-edition-btn"
                                    href="https://isbn.bnp.gob.pe/catalogo.php?mode=detalle&nt=131181" target="_blank"
                                    rel="noopener">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 3a2 2 0 0 1 2-2h7l5 5v15a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V3Zm9 0v5h5l-5-5Z" />
                                    </svg>
                                    Información
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- footer start-->
            <x-footer />
        </div>

    </div>

    <style>
        .clients-modern-section {
            padding: 80px 0;
            /* background-color: #f8f9fa; */
        }

        .clients-modern-title {
            font-size: 2.1rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 1rem;
            text-transform: uppercase;
        }

        .clients-modern-subtitle {
            font-size: 1.1rem;
            color: #7f8c8d;
            margin-bottom: 3rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }


        /* Estilos para Modo Noche */
        .dark .clients-modern-section,
        .dark-only .clients-modern-section {
            background-color: #111827;
            /* Fondo oscuro profundo */
        }

        .dark .clients-modern-title,
        .dark-only .clients-modern-title {
            color: #ffffff;
            /* Texto blanco */
        }

        .dark .clients-modern-subtitle,
        .dark-only .clients-modern-subtitle {
            color: #d1d5db;
            /* Texto gris claro */
        }
    </style>

@stop
