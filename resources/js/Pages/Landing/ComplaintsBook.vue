<script setup>
    import '@Public/themes/personalLanding/assets/css/style.css';
    import { Head, useForm, usePage } from '@inertiajs/vue3';
    import Header from './Components/Header.vue';
    import Footer from './Components/Footer.vue';
    import Swal from 'sweetalert2';
    import InputError from '@/Components/InputError.vue';
    const xassetUrl = assetUrl;
    const page = usePage();

    // Razón social de la empresa desde los props compartidos (no fija en el texto).
    const companyName = () => page.props.company?.business_name
        || page.props.company?.name
        || 'la empresa';

    defineProps({
        dataBook: {
            type: Object,
            default: () => ({})
        },
        // Versión vigente del documento legal del Libro de Reclamaciones (CMS).
        legalBook: {
            type: Object,
            default: () => null
        },
        // Enlaces a la versión vigente de privacidad y términos.
        legalLinks: {
            type: Object,
            default: () => ({ privacy: '', terms: '' })
        }
    });

    const bookForm = useForm({
        names: null,
        tipoIdentificacion: 1,
        dni: null,
        email: null,
        telefono: null,
        tipoBien: 'service',
        descripcion_bien: null,
        chxMonto: false,
        moneda: 'PEN',
        monto: null,
        tipoReclamo: null,
        reclamo: null,
        pedido: null,
        acepto: false
    });

    const saveBook = () => {
        bookForm.post(route('complaints_book_store'), {
            preserveScroll: true,
            onSuccess: () => {
                bookForm.reset();
                Swal.fire({
                    icon: 'success',
                    title: '¡Tu Reclamo ha Sido Enviado!',
                    text: `¡Gracias por contactarnos! Hemos recibido su reclamo. Le hemos enviado el número de folio a su correo electrónico para que pueda darle seguimiento. Nuestro equipo de ${companyName()} lo revisará y le daremos una respuesta en un plazo no mayor a quince (15) días hábiles, tal como lo establece la ley. Apreciamos su paciencia y nos comprometemos a trabajar en una solución.`,
                    padding: '2em',
                    customClass: 'sweet-alerts',
                });
            },
        });
    }

</script>

<template>
    <Head>
        <title>{{ $page.props.company?.name ?? 'CPA Academy' }} - Libro de Reclamaciones</title>
        <!-- Meta para Facturación Electrónica -->
        <meta name="description" content="Simplifica tu facturación electrónica con nuestra solución. Envía facturas y boletas electrónicas a SUNAT de forma rápida, segura y eficiente.">
        <meta name="keywords" content="facturación electrónica, enviar facturas SUNAT, boletas electrónicas, software SUNAT, sistema de facturación Perú, boletas Perú, SUNAT online">

        <!-- Meta para Desarrollo Web a Medida -->
        <meta name="description" content="Desarrollamos sitios web a medida y aplicaciones personalizadas según las necesidades de tu negocio. Soluciones modernas y adaptadas a tus objetivos.">
        <meta name="keywords" content="desarrollo web a medida, diseño web profesional, creación de sitios web, aplicaciones personalizadas, desarrollo de software, soluciones digitales, páginas web empresariales, desarrollo web Perú">

        <meta name="author" :content="$page.props.company?.name ?? 'CPA Academy'">
        <meta name="robots" content="index, follow">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
    </Head>
    <Header :dataHeader="dataBook.header" />
    <section  class=" bg-blend-multiply block">
        <div class="px-4 mx-auto max-w-screen-xl py-24 lg:py-56">
            <!-- Hero -->
            <div class="relative bg-linear-to-bl from-blue-100 via-transparent dark:from-blue-950 dark:via-transparent">
                <div class="max-w-[85rem] px-4 px-6 mx-auto">
                    <!-- Grid -->
                    <div class="grid md:grid-cols-2 gap-8 lg:gap-12">
                        <div>
                            <p class="inline-block text-sm font-medium bg-clip-text bg-linear-to-l from-blue-600 to-violet-500 text-transparent dark:from-blue-400 dark:to-violet-400">
                                Reclamo Virtual
                            </p>

                            <!-- Title -->
                            <div class="mt-4">
                                <h1 class="font-semibold text-gray-800 text-4xl lg:text-5xl dark:text-neutral-200">
                                    Libro de reclamaciones
                                </h1>
                            </div>
                            <!-- End Title -->

                            <!-- Documento legal vigente del Libro de Reclamaciones -->
                            <div v-if="legalBook" class="mt-8 rounded-xl border border-gray-200 bg-white p-6 lg:p-8 dark:border-neutral-700 dark:bg-neutral-900">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white">{{ legalBook.title }}</h2>
                                    <span class="badge bg-primary">Versión {{ legalBook.version }}</span>
                                </div>
                                <p v-if="legalBook.date_text" class="mt-1 text-xs text-gray-500 dark:text-neutral-400">{{ legalBook.date_text }}</p>
                                <div class="mt-5" v-html="legalBook.html"></div>
                                <a :href="route('legal_document_show', 'complaints_book')" target="_blank" rel="noopener" class="mt-3 inline-block text-sm text-primary hover:underline">
                                    Ver el documento completo
                                </a>
                            </div>

                        </div>
                        <!-- End Col -->
                        <div>
                            <!-- Form -->
                            <form>
                                <div class="lg:max-w-lg lg:mx-auto lg:me-0 ms-auto space-y-6">
                                    <!-- Card -->
                                    <div class="panel dark:bg-neutral-900">
                                        <div>
                                            <h1 class="block text-2xl font-bold text-gray-800 dark:text-white">Consumidor reclamante</h1>
                                            <p class="mt-2 text-sm text-gray-600 dark:text-neutral-400">
                                                Por favor, ingrese sus datos personales para poder atender su reclamación.
                                            </p>
                                        </div>
                                        <div class="mt-6 space-y-6">
                                            <div>
                                                <label for="txtname" class="dark:text-gray-200">Nombre</label>
                                                <input v-model="bookForm.names" id="txtname" type="text" class="form-input" required />
                                                <p class="text-gray-900 text-xs mt-1">Su nombre completo.<br />Ejemplo: "Juan José Pérez Quispe".</p>
                                                <InputError :message="bookForm.errors.names" class="mt-2" />
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <div>
                                                    <label for="cbxtdni" class="dark:text-gray-200">Tipo de documento de identidad</label>
                                                    <select v-model="bookForm.tipoIdentificacion" id="cbxtdni" class="form-select" >
                                                        <template v-for="tipo in dataBook.tipoDocuemntos">
                                                            <option :value="tipo.id">{{ tipo.description }}</option>
                                                        </template>
                                                    </select>
                                                    <p class="text-gray-900 text-xs mt-1">Elija el tipo de documento.</p>
                                                    <InputError :message="bookForm.errors.tipoIdentificacion" class="mt-2" />
                                                </div>
                                                <div>
                                                    <label for="txtdni" class="dark:text-gray-200">Número de documento de identidad</label>
                                                    <input v-model="bookForm.dni" id="txtdni" type="text" class="form-input" />
                                                    <p class="text-gray-900 text-xs mt-1">Ejemplo: "12345678".</p>
                                                    <InputError :message="bookForm.errors.dni" class="mt-2" />
                                                </div>
                                            </div>
                                            <div>
                                                <label for="txtemail" class="dark:text-gray-200">Correo electrónico</label>
                                                <input v-model="bookForm.email" id="txtemail" type="email" class="form-input" />
                                                <p class="text-gray-900 text-xs mt-1">Su dirección de correo electrónico para poder comunicar la respuesta a su reclamación. <br />Ejemplo: "juan.perez@reclamovirtual.pe".</p>
                                                <InputError :message="bookForm.errors.email" class="mt-2" />
                                            </div>
                                            <div>
                                                <label for="txtphone" class="dark:text-gray-200">Teléfono (Opcional)</label>
                                                <input v-model="bookForm.telefono" id="txtphone" type="email" class="form-input" />
                                                <p class="text-gray-900 text-xs mt-1">Su número de teléfono para poder comunicar la respuesta a su reclamación.<br />Ejemplo: "987654321".</p>
                                                <InputError :message="bookForm.errors.telefono" class="mt-2" />
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End Card -->
                                    <!-- Card -->
                                    <div class="panel dark:bg-neutral-900">
                                        <div>
                                            <h1 class="block text-2xl font-bold text-gray-800 dark:text-white">Bien contratado</h1>
                                            <p class="mt-2 text-sm text-gray-600 dark:text-neutral-400">
                                                Por favor, ingrese los detalles del producto o servicio sobre el que desea reclamar.
                                            </p>
                                        </div>
                                        <div class="mt-6 space-y-6">
                                            <div>
                                                <label for="cbxSer" class="dark:text-gray-200">Tipo de bien contratado</label>
                                                <select v-model="bookForm.tipoBien" id="cbxSer" class="form-select">
                                                    <option value="product">Producto </option>
                                                    <option value="service">Servicio</option>
                                                </select>
                                                <p class="text-gray-900 text-xs mt-1">Elija si la reclamación es sobre un producto o un servicio.</p>
                                                <InputError :message="bookForm.errors.tipoBien" class="mt-2" />
                                            </div>
                                            <div>
                                                <label for="txtdesc" class="dark:text-gray-200">Descripción del producto o servicio</label>
                                                <textarea v-model="bookForm.descripcion_bien" id="txtdesc" class="form-textarea" rows="6"></textarea>
                                                <p class="text-gray-900 text-xs mt-1">Ayúdenos a identificar el producto o servicio sobre el que desea reclamar.<br />
                                                    Ejemplo: "Laptop marca ABC modelo 123" o "Servicios de consultoría tecnológica o auditoría de software.".</p>
                                                <InputError :message="bookForm.errors.descripcion_bien" class="mt-2" />
                                            </div>
                                            <div>
                                                <label class="inline-flex">
                                                    <input v-model="bookForm.chxMonto" type="checkbox" class="form-checkbox outline-primary peer" />
                                                    <span class="peer-checked:text-primary">Deseo reclamar un monto por el producto o servicio.</span>
                                                </label>
                                            </div>
                                            <div v-show="bookForm.chxMonto" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                <div>
                                                    <label for="cbxMoneda">Monto reclamado (moneda)</label>
                                                    <select v-model="bookForm.moneda" id="cbxMoneda" class="form-select">
                                                        <template v-for="moneda in dataBook.monedas">
                                                            <option :value="moneda.id">{{ moneda.description }} ({{ moneda.symbol }})</option>
                                                        </template>
                                                    </select>
                                                    <p class="text-gray-900 text-xs mt-1">Elija la moneda en la que realizó el pago por el producto o servicio.</p>
                                                    <InputError :message="bookForm.errors.moneda" class="mt-2" />
                                                </div>
                                                <div>
                                                    <label for="txtmonto">Monto reclamado (valor)</label>
                                                    <input v-model="bookForm.monto" id="txtmonto" type="number"  class="form-input" />
                                                    <p class="text-gray-900 text-xs mt-1">Ingrese el monto reclamado, que usualmente es el valor pagado por el producto o servicio.<br />Ejemplo: "100".</p>
                                                    <InputError :message="bookForm.errors.monto" class="mt-2" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End Card -->
                                     <!-- Card -->
                                    <div class="panel dark:bg-neutral-900">
                                        <div>
                                            <h1 class="block text-2xl font-bold text-gray-800 dark:text-white">Reclamación y pedido</h1>
                                            <p class="mt-2 text-sm text-gray-600 dark:text-neutral-400">
                                                Por favor, cuéntenos sobre su reclamación y qué espera como solución.
                                            </p>
                                        </div>
                                        <div class="mt-6 space-y-6">
                                            <div>
                                                <label for="cbxTipoQueja" class="dark:text-gray-200">Tipo de reclamación</label>
                                                <select v-model="bookForm.tipoReclamo" id="cbxTipoQueja" class="form-select">
                                                    <option value="queja">Queja </option>
                                                    <option value="reclamo">Reclamo</option>
                                                </select>
                                                <p class="text-gray-900 text-xs mt-1">Elija "Reclamo" si la disconformidad es con el producto o servicio. Elija "Queja" si la disconformidad es con la atención, u otros aspectos no relacionados con el producto o servicio.</p>
                                                <InputError :message="bookForm.errors.tipoReclamo" class="mt-2" />
                                            </div>
                                            <div>
                                                <label for="txtReclamo" class="dark:text-gray-200">¿Cuál es su reclamación?</label>
                                                <textarea v-model="bookForm.reclamo" id="txtReclamo" class="form-textarea" rows="6"></textarea>
                                                <p class="text-gray-900 text-xs mt-1">Detalle por favor el motivo de su reclamación.</p>
                                                <InputError :message="bookForm.errors.reclamo" class="mt-2" />
                                            </div>
                                            <div>
                                                <label for="txtPedido" class="dark:text-gray-200">¿Cuál es su pedido?</label>
                                                <textarea v-model="bookForm.pedido" id="txtPedido" class="form-textarea" rows="6"></textarea>
                                                <p class="text-gray-900 text-xs mt-1">Cuéntenos qué espera como solución a su reclamación.</p>
                                                <InputError :message="bookForm.errors.pedido" class="mt-2" />
                                            </div>
                                        </div>
                                    </div>
                                    <!-- End Card -->
                                     <div>
                                        <p class="text-info text-xs my-4">
                                            <a :href="legalLinks.privacy" target="_blank" rel="noopener" class="text-primary duration-300 hover:underline dark:text-warning">Política de Privacidad</a>
                                            y nuestros
                                            <a :href="legalLinks.terms" target="_blank" rel="noopener" class="text-primary duration-300 hover:underline dark:text-warning">Términos y Condiciones</a>.
                                        </p>
                                        <label class="inline-flex">
                                            <input v-model="bookForm.acepto" type="checkbox" class="form-checkbox outline-primary peer" />
                                            <span class="peer-checked:text-primary">He leído y acepto el tratamiento de mis datos personales según lo descrito.</span>
                                        </label>
                                        <InputError :message="bookForm.errors.acepto" class="mt-2" />
                                    </div>
                                    <button @click="saveBook" :disabled="!bookForm.acepto" type="button" class="btn btn-primary btn-lg md:w-full">Enviar reclamación</button>
                                </div>
                            </form>
                            <!-- End Form -->
                        </div>
                        <!-- End Col -->
                    </div>
                    <!-- End Grid -->
                </div>
            </div>
            <!-- End Hero -->
        </div>
    </section>
    <Footer />
</template>
