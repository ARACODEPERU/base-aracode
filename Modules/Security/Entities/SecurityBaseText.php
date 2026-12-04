<?php

namespace Modules\Security\Entities;

use Illuminate\Database\Eloquent\Model;

/**
 * Texto base editable desde Configuraciones → Textos base.
 *
 * Los bloques se reutilizan en varias pantallas comerciales:
 *  A  titular de la empresa que presta el servicio (landings y negociación).
 *  B  vigencia del acceso (cursos, ficha de negociación y carrito).
 *  C  texto ACCA (ficha de negociación).
 *  D  fechas del curso (ficha de negociación). Usa los marcadores {inicio},
 *     {fin} y {sesiones}, que se reemplazan con los datos del curso asociado.
 *  E  texto ACCA (ficha de negociación).
 *  F  ya no es un texto: las casillas legales se editan y guardan en
 *     SecurityBaseTextOption (texto, enlace y visibilidad de cada check).
 *
 * Un bloque sin `body` no se muestra en pantalla: así C y E quedan ocultos
 * hasta que el negocio escriba su texto.
 */
class SecurityBaseText extends Model
{
    protected $table = 'security_base_texts';

    protected $fillable = [
        'code',
        'name',
        'place',
        'body',
    ];

    /**
     * Filas de fábrica con las que se crea la tabla. Los textos A, B, D y F se
     * copian tal cual los definió el negocio; C y E quedan vacíos a propósito.
     *
     * @return array<int, array<string, string|null>>
     */
    public static function defaultRows(): array
    {
        return [
            [
                'code' => 'A',
                'name' => 'Titular',
                'place' => 'Landings de cursos y detalle de la negociación',
                'body' => 'CPA Academy es el nombre comercial que utiliza GLOBAL CPA BUSINESS SCHOOL S.A.C., con RUC 20613668323 y domicilio en Jr. Pedro Conde N.° 514, Of. 204, Lince, Lima, Perú. Esta empresa es la que presta el servicio que estás contratando y la que emite tu comprobante de pago.',
            ],
            [
                'code' => 'B',
                'name' => 'Vigencia del acceso',
                'place' => 'Cursos, ficha de negociación y carrito',
                'body' => 'Los materiales y las grabaciones de todas las clases no tienen fecha de vencimiento. El acceso se mantiene activo mientras no tengas cuotas vencidas pendientes de pago; si las tuvieras, se suspende temporalmente y se reactiva al regularizar el pago.',
            ],
            [
                'code' => 'C',
                'name' => null,
                'place' => 'Ficha de negociación',
                'body' => null,
            ],
            [
                'code' => 'D',
                'name' => 'Fechas',
                'place' => 'Ficha de negociación',
                'body' => 'Inicio: {inicio} · Fin: {fin} · {sesiones} sesiones en vivo.',
            ],
            [
                'code' => 'E',
                'name' => null,
                'place' => 'Ficha de negociación',
                'body' => null,
            ],
            // El bloque F son las casillas legales: no tiene texto plano, su
            // contenido vive en SecurityBaseTextOption. La fila se mantiene para
            // que la migración que ya la sembró siga siendo válida.
            [
                'code' => 'F',
                'name' => 'Casillas',
                'place' => 'Ficha de negociación y carrito',
                'body' => null,
            ],
        ];
    }

    /**
     * Textos de fábrica indexados por código, para mostrarlos como referencia
     * en la pantalla.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (self::defaultRows() as $row) {
            $body = trim((string) ($row['body'] ?? ''));

            if ($body !== '') {
                $defaults[$row['code']] = $body;
            }
        }

        return $defaults;
    }

    /**
     * Bloques ordenados por código.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function ordered()
    {
        return self::query()->orderBy('code')->get();
    }
}
