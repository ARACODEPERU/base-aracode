<?php

namespace Tests\Unit\Modules\Security;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Commercial\Support\BaseTexts;
use Modules\Commercial\Support\LegalChecks;
use Modules\Security\Entities\SecurityBaseText;
use Modules\Security\Entities\SecurityBaseTextCourse;
use Modules\Security\Entities\SecurityBaseTextOption;
use Tests\TestCase;

/**
 * Visibilidad de los textos base por bloque y por curso.
 *
 * Lo que se verifica aquí:
 *   - el visible maestro manda sobre el curso;
 *   - sin «permitir configurar en el curso» el bloque se ve en todos los cursos;
 *   - con un único curso manda el check del curso; con dos cursos manda Textos base;
 *   - en el carrito la casilla se muestra si al menos un curso la pide (unión),
 *     siempre bajo Textos base;
 *   - los cursos existentes siguen con todo visible y la sincronización ignora
 *     las claves que Textos base no permite configurar.
 */
class BaseTextVisibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ($this->tables() as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('security_base_texts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 1)->unique('security_base_texts_code_unique');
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

        Schema::create('security_base_text_options', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique('security_base_text_options_key_unique');
            $table->string('label', 255)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('legal_type', 40)->nullable();
            $table->boolean('visible')->default(true);
            $table->timestamps();
        });

        foreach (SecurityBaseTextOption::defaultRows() as $row) {
            SecurityBaseTextOption::query()->create($row);
        }

        Schema::create('security_base_text_courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id')->index();
            $table->string('key', 30);
            $table->boolean('visible')->default(true);
            $table->timestamps();
            $table->unique(['course_id', 'key']);
        });

        // Parametros del sistema: de aqui salen los enlaces legales (PN00002-PN00004).
        Schema::create('parameters', function (Blueprint $table) {
            $table->id();
            $table->string('parameter_code')->nullable();
            $table->text('value_default')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach ($this->tables() as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    /**
     * @return array<int, string>
     */
    private function tables(): array
    {
        return [
            'security_base_text_courses',
            'security_base_text_options',
            'security_base_texts',
            'parameters',
        ];
    }

    public function test_el_visible_maestro_manda_sobre_el_curso(): void
    {
        SecurityBaseText::query()->where('code', 'A')->update(['visible' => false]);
        SecurityBaseTextCourse::query()->create(['course_id' => 1, 'key' => 'A', 'visible' => true]);

        $this->assertArrayNotHasKey('A', BaseTexts::forNegotiation([1]));

        SecurityBaseTextOption::query()->where('key', 'privacidad')->update(['visible' => false]);
        SecurityBaseTextCourse::query()->create(['course_id' => 1, 'key' => 'privacidad', 'visible' => true]);

        $this->assertNotContains('privacidad', array_column(LegalChecks::options([1]), 'key'));
    }

    public function test_sin_permiso_en_textos_base_el_bloque_se_ve_en_cualquier_curso(): void
    {
        SecurityBaseText::query()->where('code', 'B')->update(['allow_course_config' => false]);
        SecurityBaseTextCourse::query()->create(['course_id' => 1, 'key' => 'B', 'visible' => false]);

        $this->assertArrayHasKey('B', BaseTexts::forNegotiation([1]));

        SecurityBaseText::query()->where('code', 'F')->update(['allow_course_config' => false]);
        SecurityBaseTextCourse::query()->create(['course_id' => 1, 'key' => 'terminos', 'visible' => false]);

        $this->assertContains('terminos', array_column(LegalChecks::options([1]), 'key'));
    }

    public function test_un_curso_con_el_check_apagado_oculta_el_bloque(): void
    {
        SecurityBaseTextCourse::query()->create(['course_id' => 1, 'key' => 'A', 'visible' => false]);

        $this->assertArrayNotHasKey('A', BaseTexts::forNegotiation([1]));

        // Sin curso manda solo la configuracion de Textos base.
        $this->assertArrayHasKey('A', BaseTexts::forNegotiation());
    }

    public function test_dos_cursos_ignoran_el_check_del_curso(): void
    {
        SecurityBaseTextCourse::query()->create(['course_id' => 1, 'key' => 'A', 'visible' => false]);
        SecurityBaseTextCourse::query()->create(['course_id' => 2, 'key' => 'A', 'visible' => true]);

        $this->assertArrayHasKey('A', BaseTexts::forNegotiation([1, 2]));

        // Al reves tambien manda Textos base aunque el unico curso la tenga apagada.
        SecurityBaseTextCourse::query()->where('course_id', 2)->update(['visible' => false]);

        $this->assertArrayHasKey('A', BaseTexts::forNegotiation([1, 2]));
    }

    public function test_la_union_del_carrito_muestra_la_casilla_si_un_curso_la_pide(): void
    {
        SecurityBaseTextCourse::query()->create(['course_id' => 1, 'key' => 'terminos', 'visible' => false]);
        SecurityBaseTextCourse::query()->create(['course_id' => 2, 'key' => 'terminos', 'visible' => true]);

        $this->assertContains('terminos', array_column(LegalChecks::options([1, 2]), 'key'));
        $this->assertArrayHasKey('accepted_terminos', LegalChecks::rules([1, 2]));

        // Un solo curso apagado no la exige.
        $this->assertNotContains('terminos', array_column(LegalChecks::options([1]), 'key'));
        $this->assertArrayNotHasKey('accepted_terminos', LegalChecks::rules([1]));

        // Si todos los cursos la apagan, no se muestra ni se exige.
        SecurityBaseTextCourse::query()->where('course_id', 2)->update(['visible' => false]);

        $this->assertNotContains('terminos', array_column(LegalChecks::options([1, 2]), 'key'));
        $this->assertArrayNotHasKey('accepted_terminos', LegalChecks::rules([1, 2]));
    }

    public function test_los_cursos_existentes_siguen_con_todo_visible(): void
    {
        $settings = SecurityBaseText::courseSettings(1);

        $block = collect($settings['blocks'])->firstWhere('code', 'A');
        $option = collect($settings['options'])->firstWhere('key', 'terminos');

        $this->assertTrue($block['value']);
        $this->assertTrue($block['editable']);
        $this->assertTrue($option['value']);
        $this->assertTrue($option['editable']);

        SecurityBaseTextCourse::syncFromRequest(1, ['A' => false, 'terminos' => false]);

        $this->assertFalse(SecurityBaseTextCourse::visibleFor(1, 'A'));
        $this->assertFalse(SecurityBaseTextCourse::visibleFor(1, 'terminos'));

        $settings = SecurityBaseText::courseSettings(1);

        $this->assertFalse(collect($settings['blocks'])->firstWhere('code', 'A')['value']);
        $this->assertFalse(collect($settings['options'])->firstWhere('key', 'terminos')['value']);
    }

    public function test_la_sincronizacion_ignora_las_claves_que_textos_base_no_permite(): void
    {
        SecurityBaseText::query()->where('code', 'A')->update(['allow_course_config' => false]);
        SecurityBaseTextCourse::syncFromRequest(1, ['A' => false]);

        $this->assertTrue(SecurityBaseTextCourse::visibleFor(1, 'A'));
        $this->assertSame([], SecurityBaseTextCourse::valuesFor(1));

        SecurityBaseText::query()->where('code', 'F')->update(['allow_course_config' => false]);
        SecurityBaseTextCourse::syncFromRequest(1, ['terminos' => false]);

        $this->assertTrue(SecurityBaseTextCourse::visibleFor(1, 'terminos'));
    }

    public function test_un_bloque_sin_texto_no_se_muestra(): void
    {
        // C y E se crean sin texto: no viajan a la ficha hasta que el negocio
        // escriba su contenido.
        $this->assertArrayNotHasKey('C', BaseTexts::forNegotiation([1]));
        $this->assertArrayNotHasKey('E', BaseTexts::forNegotiation([1]));

        $settings = SecurityBaseText::courseSettings(1);
        $block = collect($settings['blocks'])->firstWhere('code', 'C');

        $this->assertFalse($block['editable']);
        $this->assertSame('sin_texto', $block['note']);
    }
}
