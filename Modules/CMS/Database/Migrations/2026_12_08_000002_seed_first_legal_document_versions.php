<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\CMS\Entities\CmsLegalDocument;

/**
 * Primera versión publicada de los documentos legales del sitio.
 *
 * El contenido es el de los PDF entregados por CPA Academy (versión en
 * español, que es la que prevalece) y se guarda con la misma estructura de
 * bloques que usa el mantenedor: una cabecera y las cláusulas numeradas.
 * Cada fila queda vigente (`is_active`) porque es la única versión de su tipo.
 *
 * La migración es idempotente: si el tipo ya tiene versiones cargadas (por
 * ejemplo, porque alguien ya publicó desde el mantenedor) no inserta nada.
 *
 * El PDF de Aviso Legal no venía entre los archivos, así que ese tipo queda
 * sin versión inicial: se carga desde /cms/legal-documents cuando exista.
 */
return new class extends Migration
{
    /** Fecha de vigencia de los documentos entregados. */
    private const EFFECTIVE_FROM = '2026-10-06';

    private const DATE_TEXT = 'Última actualización: 06 de octubre de 2026';

    public function up(): void
    {
        if (! Schema::hasTable('cms_legal_documents')) {
            return;
        }

        foreach ($this->documentos() as $type => $documento) {
            // No se pisa lo que ya existe: cada tipo conserva su historial.
            if (DB::table('cms_legal_documents')->where('type', $type)->exists()) {
                continue;
            }

            $sections = $this->secciones($type, $documento);

            DB::table('cms_legal_documents')->insert([
                'type' => $type,
                'version' => 1,
                'title' => $documento['title'],
                'content' => CmsLegalDocument::htmlFromSections($sections),
                'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'design' => json_encode(CmsLegalDocument::DEFAULT_DESIGN, JSON_UNESCAPED_UNICODE),
                'effective_from' => self::EFFECTIVE_FROM,
                'is_active' => true,
                'published_at' => now(),
                'created_by' => null,
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('cms_legal_documents')) {
            return;
        }

        // Solo se borran las filas creadas aquí: v1, sin autor y con la fecha
        // de vigencia de estos documentos.
        DB::table('cms_legal_documents')
            ->whereIn('type', array_keys($this->documentos()))
            ->where('version', 1)
            ->where('effective_from', self::EFFECTIVE_FROM)
            ->whereNull('created_by')
            ->delete();
    }

    /**
     * Arma los bloques de la página: cabecera más las cláusulas numeradas.
     *
     * @param  array{title: string, lead: string, items: array<int, array{title: string, body: string}>}  $documento
     * @return array<int, array<string, mixed>>
     */
    private function secciones(string $type, array $documento): array
    {
        return [
            [
                'kind' => 'hero',
                'visible' => true,
                'eyebrow' => CmsLegalDocument::TYPES[$type] ?? 'Documento legal',
                'title' => $documento['title'],
                'date_text' => self::DATE_TEXT,
                'body' => $documento['lead'],
            ],
            [
                'kind' => 'legal_sections',
                'visible' => true,
                'title' => '',
                'body' => '',
                'items' => $documento['items'],
            ],
        ];
    }

    /**
     * Texto de cada documento. Los títulos de las cláusulas son los del PDF y
     * el cuerpo conserva su redacción.
     *
     * @return array<string, array{title: string, lead: string, items: array<int, array{title: string, body: string}>}>
     */
    private function documentos(): array
    {
        return [
            CmsLegalDocument::TYPE_TERMS => [
                'title' => 'Términos y Condiciones',
                'lead' => 'Condiciones que regulan el uso del sitio, del aula virtual y la contratación de los programas de CPA Academy.',
                'items' => [
                    [
                        'title' => '1. Titular del servicio',
                        'body' => <<<'HTML'
<p>CPA Academy es el nombre comercial que utiliza GLOBAL CPA BUSINESS SCHOOL S.A.C., con RUC 20613668323 y domicilio en Jr. Pedro Conde N.° 514, Of. 204, Lince, Lima, Perú (en adelante, "CPA Academy").</p>
<p>Contacto: capacitacion@globalcpaperu.com · WhatsApp +51 967 052 506 · academy.globalcpaperu.com.</p>
HTML,
                    ],
                    [
                        'title' => '2. Alcance y aceptación',
                        'body' => <<<'HTML'
<p>Estos Términos regulan el uso del sitio academy.globalcpaperu.com, de su aula virtual y la contratación de los programas de CPA Academy. Forman parte de ellos la Política de Devoluciones, Reembolsos y Transferencias, la Política de Privacidad, la Política de Cookies y la Política de Quejas y Reclamos.</p>
<p>Para concretar la matrícula, el estudiante debe marcar las casillas obligatorias del carrito de compras o de la ficha de inscripción. Con ellas confirma que ha leído y comprendido estos Términos y las políticas mencionadas. CPA Academy guarda la fecha, la hora y la versión aceptada.</p>
<p>Nada en estos Términos limita los derechos que el Código de Protección y Defensa del Consumidor (Ley N.° 29571) reconoce al estudiante.</p>
HTML,
                    ],
                    [
                        'title' => '3. Programas que preparan para exámenes de certificación',
                        'body' => <<<'HTML'
<p>En los programas que preparan para el examen de un organismo certificador externo, como ACCA:</p>
<ul>
<li>El registro ante el organismo, la inscripción al examen, la elección de la sesión y el pago de sus tasas los gestiona el estudiante directamente con ese organismo. El precio del programa no incluye esas tasas; en el caso de ACCA, las de registro, suscripción anual y examen, que se pagan en accaglobal.com.</li>
<li>El certificado de CPA Academy acredita la participación en el programa. No es una calificación del organismo certificador.</li>
<li>La aprobación del examen depende del desempeño de cada estudiante; CPA Academy no la garantiza.</li>
<li>En los programas ACCA, CPA Academy comparte con ACCA los datos de sus estudiantes para su Servicio de Resultados, que analiza las tasas de aprobación (ver Política de Privacidad).</li>
</ul>
<p>Información y contacto de ACCA. Las normas de exámenes, exenciones, requisitos de experiencia práctica y materiales están en www.accaglobal.com/gb/en/student.html. Contacto: ACCA Connect, 110 Queen Street, Glasgow G1 3BX, Reino Unido · +44 (0)141 582 2000 · https://forms.accaglobal.com/contact-us. Para todo lo relacionado con tu programa, escríbenos a capacitacion@globalcpaperu.com.</p>
HTML,
                    ],
                    [
                        'title' => '4. Información del programa antes de matricularte',
                        'body' => <<<'HTML'
<p>Antes de la matrícula, cada programa publica en su página y en su brochure: fechas de inicio y fin, cronograma de sesiones, modalidad, idioma, docentes, contenidos, precio y formas de pago. Las clases se dictan en español. Si el programa prepara para un examen externo, su página indica el idioma en que se rinde.</p>
<p>CPA Academy puede hacer ajustes razonables de docentes, fechas o metodología para garantizar la calidad, y los comunica con anticipación. Si el ajuste es sustancial, el estudiante puede optar por las alternativas de la Política de Devoluciones.</p>
HTML,
                    ],
                    [
                        'title' => '5. Registro y cuenta de usuario',
                        'body' => <<<'HTML'
<p>El estudiante debe proporcionar información veraz. La cuenta es personal e intransferible: se accede con usuario (correo) y contraseña, y la contraseña se puede recuperar desde "¿Has olvidado tu contraseña?". Compartir credenciales permite a CPA Academy suspender el acceso.</p>
HTML,
                    ],
                    [
                        'title' => '6. Precio, pago y comprobantes',
                        'body' => <<<'HTML'
<ul>
<li>Los precios se expresan en soles e incluyen los impuestos aplicables. El costo total se informa antes de cualquier pago y no existen comisiones ocultas.</li>
<li>Los pagos se procesan mediante pasarelas de terceros. El cargo y el comprobante electrónico se emiten a nombre de GLOBAL CPA BUSINESS SCHOOL S.A.C.</li>
<li>Las promociones, preventas y cuotas tienen las condiciones que se informan antes de pagar.</li>
<li>Si hay cuotas vencidas, el acceso se suspende temporalmente y se reactiva al regularizar el pago.</li>
</ul>
HTML,
                    ],
                    [
                        'title' => '7. Modalidad, acceso y vigencia',
                        'body' => <<<'HTML'
<p>Los programas se dictan en modalidad virtual: clases en vivo por Zoom y sus grabaciones en el aula virtual, disponible las 24 horas, todos los días, desde cualquier país.</p>
<p>Vigencia del acceso. Los materiales y las grabaciones de todas las clases no tienen fecha de vencimiento. El acceso se mantiene activo mientras no tengas cuotas vencidas pendientes de pago; si las tuvieras, se suspende temporalmente y se reactiva al regularizar el pago. En los programas que preparan para un examen externo, las grabaciones corresponden al temario vigente para la sesión de examen de tu edición.</p>
<p>Requisitos técnicos. Computadora o dispositivo con Google Chrome, Mozilla Firefox, Microsoft Edge o Safari en su versión más reciente; conexión de banda ancha de al menos 5 Mbps (10 Mbps recomendados) para clases en vivo y grabaciones; Zoom instalado o en navegador; Microsoft Excel o equivalente, Word y un lector de PDF.</p>
HTML,
                    ],
                    [
                        'title' => '8. Soporte técnico y continuidad del servicio',
                        'body' => <<<'HTML'
<ul>
<li>Problemas técnicos: reporta por WhatsApp +51 967 052 506 o a capacitacion@globalcpaperu.com con el asunto "Soporte". Respondemos en un máximo de 1 día hábil; durante una clase en vivo, de inmediato por WhatsApp.</li>
<li>Mantenimientos programados: se avisan por correo con al menos 48 horas de anticipación, indicando el tiempo estimado de restablecimiento.</li>
<li>Plan de contingencia: si una clase en vivo no puede dictarse por una falla, se envía un enlace alternativo o se reprograma con aviso por correo y WhatsApp. Si el aula virtual no está disponible, los materiales de la sesión se envían por correo hasta restablecer el servicio.</li>
</ul>
HTML,
                    ],
                    [
                        'title' => '9. Consultas académicas',
                        'body' => <<<'HTML'
<p>Las dudas sobre el temario, las clases o la preparación del examen se plantean al docente durante la clase en vivo o en el foro del curso en el aula virtual. Las respuestas se dan en un máximo de 2 días hábiles.</p>
HTML,
                    ],
                    [
                        'title' => '10. Exámenes simulados, evaluación y certificado',
                        'body' => <<<'HTML'
<p>En los programas que preparan para un examen de certificación se aplica al menos un examen simulado antes del examen oficial. El cronograma indica su fecha y el plazo en que se devuelve corregido con retroalimentación. El certificado de CPA Academy se emite al cumplir los requisitos publicados en cada programa y puede validarse en academy.globalcpaperu.com.</p>
HTML,
                    ],
                    [
                        'title' => '11. Reprogramaciones, cancelaciones y devoluciones',
                        'body' => <<<'HTML'
<p>CPA Academy puede reprogramar sesiones por fuerza mayor y lo comunica con anticipación. Las cancelaciones, devoluciones y transferencias se rigen por la Política de Devoluciones, Reembolsos y Transferencias.</p>
HTML,
                    ],
                    [
                        'title' => '12. Visado',
                        'body' => <<<'HTML'
<p>Los programas son virtuales y no requieren que el estudiante viaje al Perú, por lo que CPA Academy no gestiona ni asiste en solicitudes de visado. Si un estudiante decide viajar por su cuenta, cumplir cualquier requisito migratorio es su exclusiva responsabilidad, y un visado denegado no genera derecho a reembolso.</p>
HTML,
                    ],
                    [
                        'title' => '13. Propiedad intelectual',
                        'body' => <<<'HTML'
<p>Las clases, grabaciones, presentaciones y casos están protegidos por el Decreto Legislativo N.° 822, Ley sobre el Derecho de Autor. Está prohibido grabar, copiar, compartir o comercializar estos contenidos sin autorización escrita. Los materiales y exámenes de los organismos certificadores son propiedad de sus titulares y se usan sin modificaciones.</p>
HTML,
                    ],
                    [
                        'title' => '14. Comunidad y normas de conducta',
                        'body' => <<<'HTML'
<p>El foro y los grupos del curso son espacios moderados por CPA Academy. No se permiten contenidos ofensivos, discriminatorios, publicitarios, ilegales ni la difusión de materiales protegidos. CPA Academy puede retirar mensajes que incumplan estas normas y, si se repite, suspender el acceso del autor.</p>
HTML,
                    ],
                    [
                        'title' => '15. Datos personales',
                        'body' => <<<'HTML'
<p>El tratamiento de datos personales se rige por la Política de Privacidad, conforme a la Ley N.° 29733 y su Reglamento.</p>
HTML,
                    ],
                    [
                        'title' => '16. Responsabilidad',
                        'body' => <<<'HTML'
<p>CPA Academy responde por la prestación del servicio contratado. No responde por interrupciones causadas por terceros ajenos a su control (proveedores de internet, cortes de energía, fallas de plataformas externas), en cuyo caso aplica el plan de contingencia de la cláusula 8.</p>
HTML,
                    ],
                    [
                        'title' => '17. Quejas y reclamos',
                        'body' => <<<'HTML'
<p>Puedes presentar una queja o reclamo según la Política de Quejas y Reclamos o en el Libro de Reclamaciones virtual, ambos enlazados al pie de cada página.</p>
HTML,
                    ],
                    [
                        'title' => '18. Cambios a estos Términos',
                        'body' => <<<'HTML'
<p>CPA Academy puede actualizar estos Términos y publica la versión vigente con su fecha. Los cambios rigen para matrículas posteriores; a las matrículas vigentes se les aplica la versión aceptada, salvo que el cambio sea más favorable para el estudiante.</p>
HTML,
                    ],
                    [
                        'title' => '19. Ley aplicable',
                        'body' => <<<'HTML'
<p>Estos Términos se rigen por las leyes de la República del Perú, sin perjuicio del derecho del estudiante a acudir al INDECOPI o a la autoridad de protección al consumidor que corresponda.</p>
HTML,
                    ],
                ],
            ],

            CmsLegalDocument::TYPE_REFUNDS => [
                'title' => 'Política de Devoluciones, Reembolsos y Transferencias',
                'lead' => 'Cómo cancelar, transferir o pedir la devolución de tu matrícula y los plazos que aplican.',
                'items' => [
                    [
                        'title' => 'Resumen',
                        'body' => <<<'HTML'
<p>Esta política de GLOBAL CPA BUSINESS SCHOOL S.A.C., RUC 20613668323, que utiliza el nombre comercial CPA Academy, forma parte de los Términos y Condiciones. No limita los derechos que te reconoce el Código de Protección y Defensa del Consumidor (Ley N.° 29571).</p>
<table>
<thead>
<tr><th>Situación</th><th>Qué corresponde</th></tr>
</thead>
<tbody>
<tr><td>Cancelas 7 días calendario o más antes del inicio y no se te dio acceso a contenidos</td><td>Devolución del 100 % de lo pagado</td></tr>
<tr><td>Cancelas con menos de 7 días o el programa ya empezó</td><td>Sin devolución por desistimiento voluntario</td></tr>
<tr><td>CPA Academy cancela el programa</td><td>Devolución del 100 % o, si lo prefieres, cambio a otro programa</td></tr>
<tr><td>CPA Academy cambia sustancialmente fechas u horario</td><td>Puedes elegir: seguir, transferirte a otra edición o recibir la devolución</td></tr>
<tr><td>Quieres pasarte a otra edición u otro curso</td><td>Transferencia, si la pides 7 días calendario o más antes del inicio</td></tr>
</tbody>
</table>
HTML,
                    ],
                    [
                        'title' => '1. Cancelación por el estudiante',
                        'body' => <<<'HTML'
<p>Puedes cancelar tu matrícula y recibir la devolución total de lo pagado si lo pides por escrito con al menos 7 días calendario de anticipación al inicio del programa y todavía no se te habilitó el acceso a contenidos o grabaciones. No se descuentan comisiones administrativas.</p>
<p>Una vez iniciado el programa, o habilitado el acceso a contenidos, no procede la devolución por desistimiento voluntario, salvo los casos previstos por la ley.</p>
HTML,
                    ],
                    [
                        'title' => '2. Transferencias',
                        'body' => <<<'HTML'
<p>Antes del inicio, y con al menos 7 días calendario de anticipación, puedes pedir:</p>
<ul>
<li>Transferencia a la siguiente edición del mismo programa o a otro programa. Si el precio es mayor, pagas la diferencia; si es menor, el saldo queda a tu favor.</li>
<li>Saldo a favor para un programa futuro, con 12 meses de vigencia.</li>
<li>Cesión a otra persona que cumpla los requisitos del programa.</li>
</ul>
<p>Una vez iniciado el programa no se aceptan transferencias, salvo que CPA Academy cambie sustancialmente sus condiciones (sección 3).</p>
<p>En los programas que preparan para un examen externo, la inscripción y la sesión del examen las gestionas directamente con el organismo certificador. Cambiar de sesión de examen no modifica tu matrícula en CPA Academy ni genera devolución, y no aprobar el examen tampoco.</p>
HTML,
                    ],
                    [
                        'title' => '3. Cambios o cancelación por CPA Academy',
                        'body' => <<<'HTML'
<p>Si CPA Academy cancela un programa, devuelve el 100 % de lo pagado o, si lo prefieres, te transfiere a otro programa.</p>
<p>Si cambia sustancialmente las fechas, el horario o el docente principal, puedes elegir entre continuar, transferirte a otra edición o recibir la devolución de lo pagado.</p>
HTML,
                    ],
                    [
                        'title' => '4. Inasistencia',
                        'body' => <<<'HTML'
<p>Faltar a clases no genera derecho a devolución. Las grabaciones quedan disponibles en el aula virtual.</p>
HTML,
                    ],
                    [
                        'title' => '5. Promociones y becas',
                        'body' => <<<'HTML'
<p>Las matrículas con promoción, preventa o beca siguen esta misma política, salvo condiciones particulares informadas antes de pagar. El reembolso se calcula sobre el monto efectivamente pagado.</p>
HTML,
                    ],
                    [
                        'title' => '6. Cómo pedirlo',
                        'body' => <<<'HTML'
<p>Escribe a capacitacion@globalcpaperu.com con el asunto "Devolución" o "Transferencia" e indica tu nombre, programa, comprobante de pago y motivo.</p>
<p>Plazos:</p>
<ul>
<li>Respuesta a tu solicitud: máximo 5 días hábiles.</li>
<li>Devolución aprobada: se ordena en un máximo de 15 días hábiles, por el mismo medio de pago.</li>
</ul>
<p>El abono en tu tarjeta o cuenta puede demorar según los plazos de tu banco o de la pasarela de pago. Al concretarse una devolución, se desactiva el acceso al programa.</p>
HTML,
                    ],
                    [
                        'title' => '7. Si no estás conforme',
                        'body' => <<<'HTML'
<p>Puedes presentar una queja o reclamo según la Política de Quejas y Reclamos o en el Libro de Reclamaciones virtual, y acudir al INDECOPI.</p>
HTML,
                    ],
                ],
            ],

            CmsLegalDocument::TYPE_PRIVACY => [
                'title' => 'Política de Privacidad',
                'lead' => 'Cómo tratamos tus datos personales conforme a la Ley N.° 29733 y su Reglamento.',
                'items' => [
                    [
                        'title' => '1. Responsable del tratamiento',
                        'body' => <<<'HTML'
<p>El responsable del tratamiento y titular de los bancos de datos personales es GLOBAL CPA BUSINESS SCHOOL S.A.C., que utiliza el nombre comercial CPA Academy, con RUC 20613668323 y domicilio en Jr. Pedro Conde N.° 514, Of. 204, Lince, Lima, Perú.</p>
<p>Contacto para temas de datos personales: capacitacion@globalcpaperu.com, asunto "Datos personales".</p>
HTML,
                    ],
                    [
                        'title' => '2. Marco legal',
                        'body' => <<<'HTML'
<p>Tratamos tus datos conforme a la Ley N.° 29733, Ley de Protección de Datos Personales, y su Reglamento aprobado por Decreto Supremo N.° 016-2024-JUS. Si accedes desde la Unión Europea, también aplicamos el Reglamento General de Protección de Datos (RGPD) en lo que corresponda.</p>
HTML,
                    ],
                    [
                        'title' => '3. Bancos de datos',
                        'body' => <<<'HTML'
<p>Tus datos se almacenan en los bancos de datos "[Clientes y estudiantes]" y "[Prospectos]", inscritos en el Registro Nacional de Protección de Datos Personales.</p>
HTML,
                    ],
                    [
                        'title' => '4. Datos que recopilamos',
                        'body' => <<<'HTML'
<ul>
<li>Identificación y contacto: nombres, apellidos, tipo y número de documento, correo, teléfono y WhatsApp, país.</li>
<li>Facturación: razón social, RUC y dirección cuando pides factura. Para evitar errores, validamos el DNI con RENIEC y el RUC con SUNAT al completar la ficha de inscripción.</li>
<li>Pago: constancia o voucher y datos de la operación. Los datos de tu tarjeta los procesa directamente la pasarela de pago; CPA Academy no los almacena.</li>
<li>Académicos: programa, asistencia, avance en el aula virtual, exámenes simulados, calificaciones, certificados, encuestas de satisfacción y, en programas que preparan para un examen externo, tu número de estudiante ante el organismo certificador y la sesión de examen.</li>
<li>Imagen y voz: las clases en vivo se graban. Si activas tu cámara o micrófono, o escribes en el chat, tu imagen, voz o mensajes pueden quedar en la grabación que ven los participantes del programa.</li>
<li>Navegación: dirección IP, dispositivo, navegador y uso del sitio, mediante cookies (ver Política de Cookies).</li>
<li>Reclamos y consultas: lo que nos envíes por formularios, correo, WhatsApp o el Libro de Reclamaciones.</li>
</ul>
<p>No solicitamos datos sensibles. Los datos marcados como obligatorios en los formularios son necesarios para matricularte; sin ellos no podemos prestar el servicio.</p>
HTML,
                    ],
                    [
                        'title' => '5. Finalidades',
                        'body' => <<<'HTML'
<p>Necesarias para el servicio (no requieren consentimiento adicional): gestionar tu matrícula, pagos y comprobantes; darte acceso al aula virtual, clases y materiales; registrar asistencia, simulacros y calificaciones; emitir y validar certificados; brindarte soporte académico, técnico y administrativo; atender reclamos; cumplir obligaciones legales y tributarias; y, en programas ACCA, registrar tus datos en el Servicio de Resultados de ACCA (ver cláusula 6).</p>
<p>Adicionales (solo con tu consentimiento, libre y revocable):</p>
<ul>
<li>Enviarte información comercial sobre programas, eventos y promociones por correo, WhatsApp, llamadas o SMS.</li>
<li>Usar tu nombre, imagen o testimonio en materiales de difusión.</li>
<li>Mostrarte publicidad personalizada mediante cookies de marketing.</li>
</ul>
<p>Negarte a estas finalidades adicionales o retirar tu consentimiento no afecta tu matrícula ni el servicio contratado.</p>
HTML,
                    ],
                    [
                        'title' => '6. Destinatarios y transferencias',
                        'body' => <<<'HTML'
<p>Compartimos datos solo en la medida necesaria para estas finalidades:</p>
<table>
<thead>
<tr><th>Destinatario</th><th>Para qué</th><th>País</th></tr>
</thead>
<tbody>
<tr><td>ACCA (Association of Chartered Certified Accountants)</td><td>Servicio de Resultados: análisis de tasas de aprobación de los estudiantes que preparamos</td><td>Reino Unido</td></tr>
<tr><td>Zoom Video Communications</td><td>Clases en vivo y grabaciones</td><td>Estados Unidos</td></tr>
<tr><td>Proveedor de hosting del sitio y aula virtual</td><td>Alojamiento de la plataforma y sus datos</td><td>Perú</td></tr>
<tr><td>Pasarelas de pago (Mercado Pago u otras)</td><td>Procesar pagos</td><td>Perú</td></tr>
<tr><td>Google, Meta y Microsoft</td><td>Correo, analítica y publicidad (ver Política de Cookies)</td><td>Estados Unidos</td></tr>
<tr><td>Herramientas de automatización y mensajería (n8n, WhatsApp Business)</td><td>Envío de accesos, recordatorios y avisos</td><td>Perú</td></tr>
<tr><td>SUNAT y RENIEC</td><td>Validación de identidad y emisión de comprobantes electrónicos</td><td>Perú</td></tr>
</tbody>
</table>
<p>Las transferencias a otros países se realizan con proveedores que ofrecen niveles adecuados de protección, conforme a la Ley N.° 29733 y su Reglamento. También podemos comunicar datos cuando una autoridad competente lo exija. Nunca vendemos tus datos.</p>
HTML,
                    ],
                    [
                        'title' => '7. Conservación',
                        'body' => <<<'HTML'
<ul>
<li>Datos de estudiantes: mientras dure la relación y, después, por los plazos que exigen las normas tributarias y contables, y para validar certificados.</li>
<li>Grabaciones de clases: mientras el programa esté disponible en el aula virtual.</li>
<li>Libro de Reclamaciones: al menos 2 años desde la fecha del reclamo.</li>
<li>Datos para fines comerciales: hasta que retires tu consentimiento.</li>
</ul>
HTML,
                    ],
                    [
                        'title' => '8. Seguridad',
                        'body' => <<<'HTML'
<p>Aplicamos medidas técnicas, organizativas y legales: conexión cifrada (HTTPS/TLS) en el sitio y el aula virtual, acceso con usuario y contraseña personal y recuperación de contraseña, acceso interno limitado a quien lo necesita y copias de respaldo.</p>
<p>Si ocurre un incidente de seguridad que afecte tus datos, lo comunicamos a la Autoridad Nacional de Protección de Datos Personales y a los afectados en los plazos del Reglamento.</p>
HTML,
                    ],
                    [
                        'title' => '9. Tus derechos',
                        'body' => <<<'HTML'
<p>Puedes ejercer tus derechos de información, acceso, rectificación, cancelación, oposición y revocación del consentimiento, y los demás que reconozca la normativa.</p>
<p>Escribe a capacitacion@globalcpaperu.com con el asunto "Datos personales", indicando tu nombre, el derecho que ejerces y adjuntando tu documento de identidad (o el poder de tu representante). Respondemos en los plazos del Reglamento de la Ley N.° 29733.</p>
<p>Si consideras que no atendimos tu solicitud, puedes presentar una reclamación ante la Autoridad Nacional de Protección de Datos Personales del Ministerio de Justicia y Derechos Humanos.</p>
HTML,
                    ],
                    [
                        'title' => '10. Menores de edad',
                        'body' => <<<'HTML'
<p>Nuestros programas están dirigidos a mayores de 18 años. No recopilamos datos de menores de edad sin el consentimiento de sus padres o tutores.</p>
HTML,
                    ],
                    [
                        'title' => '11. Cambios',
                        'body' => <<<'HTML'
<p>Publicamos en esta página la versión vigente con su fecha de actualización. Si un cambio afecta las finalidades o los destinatarios, te lo informamos por correo.</p>
HTML,
                    ],
                ],
            ],

            CmsLegalDocument::TYPE_COOKIES => [
                'title' => 'Política de Cookies',
                'lead' => 'Qué cookies usa el sitio, para qué sirven y cómo puedes aceptarlas, rechazarlas o configurarlas.',
                'items' => [
                    [
                        'title' => '1. Quién las usa',
                        'body' => <<<'HTML'
<p>GLOBAL CPA BUSINESS SCHOOL S.A.C., RUC 20613668323, que utiliza el nombre comercial CPA Academy, usa cookies y tecnologías similares (píxeles, etiquetas y almacenamiento local del navegador) en academy.globalcpaperu.com y su aula virtual. En esta política, "cookies" incluye todas ellas.</p>
HTML,
                    ],
                    [
                        'title' => '2. Qué son',
                        'body' => <<<'HTML'
<p>Son pequeños archivos que el sitio guarda en tu dispositivo para funcionar, recordar tus preferencias y medir su uso. Pueden ser propias o de terceros, y de sesión (se borran al cerrar el navegador) o persistentes.</p>
HTML,
                    ],
                    [
                        'title' => '3. Tu consentimiento',
                        'body' => <<<'HTML'
<p>Al entrar por primera vez verás un aviso con tres opciones: Aceptar todas, Rechazar y Configurar. Las cookies necesarias funcionan siempre. Las analíticas y de marketing solo se activan si las aceptas, y no se cargan antes de tu decisión. Puedes cambiar tu elección en cualquier momento desde el enlace "Configurar cookies" al pie de cada página.</p>
<p>Base legal: Ley N.° 29733 y su Reglamento (D.S. N.° 016-2024-JUS); para visitantes de la Unión Europea, el RGPD y la Directiva sobre privacidad electrónica.</p>
HTML,
                    ],
                    [
                        'title' => '4. Cookies que usamos',
                        'body' => <<<'HTML'
<table>
<thead>
<tr><th>Cookie o herramienta</th><th>Proveedor</th><th>Para qué</th><th>Tipo</th><th>Duración</th></tr>
</thead>
<tbody>
<tr><td>Sesión del sitio y XSRF-TOKEN</td><td>CPA Academy</td><td>Mantener tu sesión y proteger los formularios</td><td>Necesaria</td><td>Sesión</td></tr>
<tr><td>Carrito (almacenamiento local)</td><td>CPA Academy</td><td>Recordar los cursos de tu carrito</td><td>Necesaria</td><td>Hasta que lo vacíes</td></tr>
<tr><td>Preferencia de cookies y tema claro/oscuro</td><td>CPA Academy</td><td>Recordar tu elección y preferencias</td><td>Necesaria</td><td>12 meses</td></tr>
<tr><td>_ga, ga* (Google Analytics, mediante Google Tag Manager)</td><td>Google</td><td>Estadísticas de visitas y navegación</td><td>Analítica</td><td>Hasta 2 años</td></tr>
<tr><td>_clck, _clsk (Microsoft Clarity)</td><td>Microsoft</td><td>Mapas de calor y grabación anónima de la navegación para mejorar el sitio; los campos de formularios se ocultan</td><td>Analítica</td><td>Hasta 1 año / 1 día</td></tr>
<tr><td>_fbp (Píxel de Meta)</td><td>Meta</td><td>Medir campañas y mostrar publicidad en Facebook e Instagram</td><td>Marketing</td><td>90 días</td></tr>
</tbody>
</table>
<p>Además, el sitio carga tipografías (Google Fonts) y librerías técnicas (jsDelivr, Cloudflare, unpkg). Estos servicios reciben tu dirección IP para entregar los archivos, pero no se usan para medición ni publicidad.</p>
HTML,
                    ],
                    [
                        'title' => '5. Cómo desactivarlas',
                        'body' => <<<'HTML'
<p>Además de "Configurar cookies", puedes bloquearlas o borrarlas desde tu navegador: Chrome (Configuración › Privacidad y seguridad), Firefox (Ajustes › Privacidad y seguridad), Safari (Ajustes › Privacidad) o Edge (Configuración › Cookies y permisos del sitio). Si bloqueas las necesarias, el carrito y el inicio de sesión pueden dejar de funcionar.</p>
HTML,
                    ],
                    [
                        'title' => '6. Más información',
                        'body' => <<<'HTML'
<p>El uso de los datos obtenidos con cookies se rige por nuestra Política de Privacidad, donde explicamos cómo ejercer tus derechos. Consultas: capacitacion@globalcpaperu.com.</p>
HTML,
                    ],
                    [
                        'title' => '7. Cambios',
                        'body' => <<<'HTML'
<p>Si agregamos o quitamos herramientas, actualizamos esta tabla y la fecha de esta página.</p>
HTML,
                    ],
                ],
            ],

            CmsLegalDocument::TYPE_COMPLAINTS_BOOK => [
                'title' => 'Política de Quejas y Reclamos',
                'lead' => 'Cómo presentar una queja o un reclamo y los plazos con los que respondemos.',
                'items' => [
                    [
                        'title' => 'Presentación',
                        'body' => <<<'HTML'
<p>GLOBAL CPA BUSINESS SCHOOL S.A.C., que utiliza el nombre comercial CPA Academy, con RUC 20613668323 y domicilio en Jr. Pedro Conde N.° 514, Of. 204, Lince, Lima, Perú, atiende toda queja o reclamo sobre sus programas, docentes, aula virtual o atención de forma transparente, confidencial y dentro de plazos definidos.</p>
HTML,
                    ],
                    [
                        'title' => '1. Qué es un reclamo y qué es una queja',
                        'body' => <<<'HTML'
<ul>
<li>Reclamo: disconformidad con el servicio contratado (por ejemplo, una clase no dictada, un cobro incorrecto o un certificado no emitido).</li>
<li>Queja: malestar con la atención recibida, no relacionado directamente con el servicio (por ejemplo, demora en responder o mal trato).</li>
</ul>
HTML,
                    ],
                    [
                        'title' => '2. Cómo presentarlo',
                        'body' => <<<'HTML'
<ul>
<li>Libro de Reclamaciones virtual (formulario estándar): academy.globalcpaperu.com/libro-de-reclamaciones. Al enviarlo recibes por correo una copia con su número correlativo.</li>
<li>Correo: capacitacion@globalcpaperu.com, con el asunto "Reclamo" o "Queja". Indica tu nombre, documento, programa, qué ocurrió y qué solución esperas. Puedes adjuntar pruebas.</li>
</ul>
HTML,
                    ],
                    [
                        'title' => '3. Plazos',
                        'body' => <<<'HTML'
<table>
<thead>
<tr><th>Paso</th><th>Plazo máximo</th></tr>
</thead>
<tbody>
<tr><td>Confirmación de recepción</td><td>2 días hábiles</td></tr>
<tr><td>Respuesta por escrito</td><td>15 días hábiles</td></tr>
<tr><td>Presentar una apelación</td><td>5 días hábiles desde la respuesta</td></tr>
<tr><td>Respuesta a la apelación</td><td>10 días hábiles</td></tr>
</tbody>
</table>
<p>La respuesta se envía al correo que indicaste.</p>
HTML,
                    ],
                    [
                        'title' => '4. Quién lo revisa y confidencialidad',
                        'body' => <<<'HTML'
<p>Lo revisa la Coordinación Académica y Administrativa. Si el caso involucra a la propia coordinación o a un docente, lo revisa la Dirección. Solo participan las personas necesarias para resolverlo, y tus datos se tratan conforme a la Política de Privacidad.</p>
<p>Presentar un reclamo nunca afecta tu evaluación ni tu acceso al programa.</p>
HTML,
                    ],
                    [
                        'title' => '5. Apelación',
                        'body' => <<<'HTML'
<p>Si no estás de acuerdo con la respuesta, puedes apelar a capacitacion@globalcpaperu.com con el asunto "Apelación", explicando por qué. La Dirección revisa el caso completo y su respuesta cierra el procedimiento interno.</p>
HTML,
                    ],
                    [
                        'title' => '6. Programas de preparación para ACCA',
                        'body' => <<<'HTML'
<p>Si tu queja sobre un programa de preparación para exámenes de ACCA no se resolvió a tu satisfacción después de este procedimiento, puedes escalarla a ACCA: accaglobal.com – Unhappy with our service. Si también se agota el proceso de ACCA, puedes acudir al regulador que corresponda.</p>
HTML,
                    ],
                    [
                        'title' => '7. Tus derechos como consumidor',
                        'body' => <<<'HTML'
<p>Presentar un reclamo en el Libro de Reclamaciones no impide que acudas a otras vías, como el INDECOPI. Esta política no limita los derechos del Código de Protección y Defensa del Consumidor (Ley N.° 29571).</p>
HTML,
                    ],
                    [
                        'title' => '8. Registro y mejora',
                        'body' => <<<'HTML'
<p>Registramos cada queja y reclamo con su fecha, tipo, responsable, respuesta y acciones tomadas, y conservamos los del Libro de Reclamaciones por al menos 2 años. Los revisamos en las reuniones de revisión de cursos para mejorar el servicio.</p>
HTML,
                    ],
                ],
            ],
        ];
    }
};
