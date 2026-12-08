<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\CMS\Entities\CmsLegalDocument;

/**
 * Deja Términos y Condiciones con el contenido del PDF oficial.
 *
 * La versión que existía se cargó a mano y quedó con los textos en un solo
 * bloque. Esta migración la reemplaza por la misma estructura del resto de
 * documentos legales: cabecera con la fecha de actualización y las 19
 * cláusulas numeradas del PDF.
 *
 * Se actualiza la fila existente (no se borra) para conservar su id y las
 * referencias que ya tengan las constancias de aceptación. Es idempotente:
 * si el documento ya tiene exactamente estas secciones y este contenido no
 * hace nada.
 */
return new class extends Migration
{
    /** Fecha de vigencia del PDF entregado. */
    private const EFFECTIVE_FROM = '2026-10-06';

    private const DATE_TEXT = 'Última actualización: 06 de octubre de 2026';

    public function up(): void
    {
        if (! Schema::hasTable('cms_legal_documents')) {
            return;
        }

        $sections = $this->sections();
        $content = CmsLegalDocument::htmlFromSections($sections);

        $document = DB::table('cms_legal_documents')
            ->where('type', CmsLegalDocument::TYPE_TERMS)
            ->orderBy('version')
            ->first();

        if ($document !== null && $this->yaTieneElContenido($document, $sections, $content)) {
            return;
        }

        $payload = [
            'title' => 'Términos y Condiciones',
            'content' => $content,
            'sections' => json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'design' => json_encode(CmsLegalDocument::DEFAULT_DESIGN, JSON_UNESCAPED_UNICODE),
            'effective_from' => self::EFFECTIVE_FROM,
            'is_active' => true,
            'published_at' => now(),
            'updated_at' => now(),
        ];

        if ($document !== null) {
            DB::table('cms_legal_documents')
                ->where('id', $document->id)
                ->update($payload);

            // La versión reemplazada queda como la única vigente del tipo.
            DB::table('cms_legal_documents')
                ->where('type', CmsLegalDocument::TYPE_TERMS)
                ->where('id', '<>', $document->id)
                ->update(['is_active' => false]);

            return;
        }

        DB::table('cms_legal_documents')->insert(array_merge($payload, [
            'type' => CmsLegalDocument::TYPE_TERMS,
            'version' => ((int) DB::table('cms_legal_documents')
                ->where('type', CmsLegalDocument::TYPE_TERMS)
                ->max('version')) + 1,
            'created_by' => null,
            'updated_by' => null,
            'created_at' => now(),
        ]));
    }

    /**
     * No se puede restaurar el texto manual que reemplazó esta migración, así
     * que la reversión no toca los datos.
     */
    public function down(): void
    {
        //
    }

    /** Compara el documento guardado con lo que carga esta migración. */
    private function yaTieneElContenido(object $document, array $sections, string $content): bool
    {
        $guardadas = json_decode((string) $document->sections, true);

        // Comparación no estricta: la columna JSON de MySQL reordena las claves
        // de cada bloque al guardar, y eso no cambia el contenido.
        return $guardadas == $sections
            && trim((string) $document->content) === trim($content);
    }

    /**
     * Bloques del documento: cabecera y las cláusulas del PDF.
     *
     * @return array<int, array<string, mixed>>
     */
    private function sections(): array
    {
        return [
            [
                'kind' => 'hero',
                'visible' => true,
                'eyebrow' => CmsLegalDocument::TYPES[CmsLegalDocument::TYPE_TERMS],
                'title' => 'Términos y Condiciones',
                'date_text' => self::DATE_TEXT,
                'body' => 'Condiciones que regulan el uso del sitio, del aula virtual y la contratación de los programas de CPA Academy.',
            ],
            [
                'kind' => 'legal_sections',
                'visible' => true,
                'title' => '',
                'body' => '',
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
        ];
    }
};
