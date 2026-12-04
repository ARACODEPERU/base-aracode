<?php

namespace Tests\Unit\Modules\Commercial;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Modules\Commercial\Support\LegalChecks;
use Modules\Security\Entities\SecurityBaseText;
use Modules\Security\Entities\SecurityBaseTextCourse;
use Modules\Security\Entities\SecurityBaseTextOption;
use Tests\TestCase;

/**
 * Casillas legales del bloque F compartidas por la ficha y el carrito.
 *
 * Lo que se verifica aquí:
 *   - el carrito recibe las mismas casillas visibles que la ficha, con su
 *     enlace resuelto a URL y el texto partido para pintar el enlace;
 *   - una casilla oculta no se exige ni se pinta (solo se exigen las visibles);
 *   - sin las tres marcadas el pago falla con el aviso de la casilla que falta,
 *     y con las tres marcadas pasa.
 */
class LegalChecksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('security_base_text_options');
        Schema::dropIfExists('parameters');

        // Esquema del bloque F con la columna legal_type que agregó la migración
        // del tipo de documento, y las tres casillas de fábrica sembradas.
        Schema::create('security_base_text_options', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();
            $table->string('label', 255)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('legal_type', 40)->nullable();
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        foreach (SecurityBaseTextOption::defaultRows() as $row) {
            SecurityBaseTextOption::query()->create($row);
        }

        // Bloques de Textos base: de aquí sale el permiso del bloque F y el
        // visible maestro; sin sus filas no se puede resolver la visibilidad.
        Schema::create('security_base_texts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 1)->unique();
            $table->string('name', 120)->nullable();
            $table->string('place', 255)->nullable();
            $table->longText('body')->nullable();
            $table->boolean('visible')->default(true);
            $table->boolean('allow_course_config')->default(true);
            $table->timestamps();
        });

        foreach (SecurityBaseText::defaultRows() as $row) {
            SecurityBaseText::query()->create($row);
        }

        // Visibilidad de los bloques por curso (vacía: todo sigue visible).
        Schema::create('security_base_text_courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id')->index();
            $table->string('key', 30);
            $table->boolean('visible')->default(true);
            $table->timestamps();
            $table->unique(['course_id', 'key']);
        });

        // Respaldo de los enlaces en los parámetros legados (PN00002-PN00004).
        Schema::create('parameters', function (Blueprint $table) {
            $table->id();
            $table->string('parameter_code')->nullable();
            $table->text('value_default')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('security_base_text_courses');
        Schema::dropIfExists('security_base_texts');
        Schema::dropIfExists('security_base_text_options');
        Schema::dropIfExists('parameters');

        parent::tearDown();
    }

    public function test_el_carrito_recibe_las_tres_casillas_visibles_con_su_enlace_resuelto(): void
    {
        $options = LegalChecks::options();

        $this->assertCount(3, $options);
        $this->assertSame(['terminos', 'devoluciones', 'privacidad'], array_column($options, 'key'));

        $this->assertSame(url('/terminos-condiciones'), $options[0]['url']);
        $this->assertSame('https://academy.globalcpaperu.com/politicas-de-devolucion', $options[1]['url']);
        $this->assertSame(url('/politica-privacidad'), $options[2]['url']);

        $this->assertSame('He leído y comprendido los ', $options[0]['label_parts']['before']);
        $this->assertSame('Términos y Condiciones', $options[0]['label_parts']['link']);
        $this->assertSame('.', $options[0]['label_parts']['after']);
    }

    public function test_una_casilla_oculta_no_se_pinta_ni_se_exige(): void
    {
        SecurityBaseTextOption::query()->where('key', 'privacidad')->update(['visible' => false]);

        $this->assertCount(2, LegalChecks::options());
        $this->assertSame(['accepted_terminos', 'accepted_devoluciones'], array_keys(LegalChecks::rules()));
    }

    public function test_sin_marcar_las_casillas_el_pago_falla_con_el_aviso_de_la_casilla(): void
    {
        $validator = Validator::make([
            'accepted_terminos' => 1,
            'accepted_devoluciones' => 0,
            'accepted_privacidad' => 0,
        ], LegalChecks::rules(), LegalChecks::messages());

        $this->assertTrue($validator->fails());
        $this->assertSame(
            'Debes aceptar la Política de Devoluciones, Reembolsos y Transferencias para continuar.',
            $validator->errors()->first('accepted_devoluciones')
        );
    }

    public function test_con_las_tres_casillas_marcadas_el_pago_pasa(): void
    {
        $validator = Validator::make([
            'accepted_terminos' => 1,
            'accepted_devoluciones' => 1,
            'accepted_privacidad' => 1,
        ], LegalChecks::rules(), LegalChecks::messages());

        $this->assertFalse($validator->fails());
    }

    public function test_un_texto_sin_corchetes_se_pinta_como_enlace(): void
    {
        $this->assertSame(
            ['before' => '', 'link' => 'Texto sin enlace', 'after' => ''],
            LegalChecks::labelParts('Texto sin enlace')
        );
    }
}
