<?php

namespace Modules\Emails\Support;

/**
 * Datos de prueba y grupos de variables que ve el editor de plantillas.
 */
class EmailTemplateVariables
{
    /**
     * @return array<int, array{group: string, label: string, fields: array<int, array{key: string, label: string}>}>
     */
    public static function groups(): array
    {
        $groups = [
            'alumno' => ['Alumno', ['nombre' => 'Nombre completo', 'correo' => 'Correo', 'dni' => 'DNI', 'telefono' => 'Teléfono']],
            'cliente' => ['Cliente', ['nombre' => 'Nombre completo', 'documento' => 'Documento', 'correo' => 'Correo', 'telefono' => 'Teléfono', 'ubicacion' => 'Ubicación', 'direccion' => 'Dirección']],
            'contacto' => ['Contacto', ['nombre' => 'Nombre']],
            'consulta' => ['Consulta', ['mensaje' => 'Mensaje original', 'servicio' => 'Servicio', 'fecha' => 'Fecha']],
            'mensaje' => ['Mensaje', ['contenido' => 'Contenido']],
            'persona' => ['Persona', ['nombre' => 'Nombre']],
            'empresa' => ['Empresa', ['nombre' => 'Nombre de la marca']],
            'empresa_factura' => ['Datos de facturación', ['ruc' => 'RUC', 'razon_social' => 'Razón social', 'direccion' => 'Dirección']],
            'acuerdo' => ['Acuerdo', ['titulo' => 'Título', 'total' => 'Total', 'monto' => 'Monto', 'moneda' => 'Moneda', 'tipo_pago' => 'Tipo de pago', 'cuotas' => 'Número de cuotas', 'primera_cuota' => 'Primera cuota', 'plazo_dias' => 'Plazo en días', 'fecha' => 'Fecha', 'estado' => 'Estado', 'cantidad' => 'Cantidad de cursos', 'cursos' => 'Cursos (lista)']],
            'pago' => ['Pago', ['tipo' => 'Tipo de pago', 'cuotas' => 'Cuotas', 'primera_cuota' => 'Primera cuota', 'plazo_dias' => 'Plazo en días', 'medio' => 'Medio de pago']],
            'comprobante' => ['Comprobante', ['titulo' => 'Título del correo', 'tipo' => 'Tipo', 'serie' => 'Serie', 'numero' => 'Número', 'fecha' => 'Fecha', 'total' => 'Total', 'cursos' => 'Cursos (lista)']],
            'carrito' => ['Carrito', ['items' => 'Cursos (lista)', 'total' => 'Total']],
            'credenciales' => ['Credenciales', ['usuario' => 'Usuario', 'clave' => 'Contraseña']],
            'suscripcion' => ['Suscripción', ['plan' => 'Plan', 'monto' => 'Monto', 'moneda' => 'Moneda', 'periodo_inicio' => 'Inicio del periodo', 'periodo_fin' => 'Fin del periodo', 'proximo_cobro' => 'Próximo cobro', 'dias_gracia' => 'Días de gracia', 'id' => 'ID de suscripción', 'inicio' => 'Inicio', 'fin' => 'Fin']],
            'asesor' => ['Asesor', ['nombre' => 'Nombre']],
            'enlaces' => ['Enlaces', ['plataforma' => 'Acceso a la plataforma', 'recuperar_clave' => 'Recuperar contraseña', 'cotizacion' => 'Cotización pública', 'revision' => 'Revisión de la negociación', 'carrito' => 'Carrito de compras']],
        ];

        $result = [];

        foreach ($groups as $group => [$label, $fields]) {
            $result[] = [
                'group' => $group,
                'label' => $label,
                'fields' => array_map(
                    fn ($key, $fieldLabel) => ['key' => $key, 'label' => $fieldLabel],
                    array_keys($fields),
                    array_values($fields),
                ),
            ];
        }

        return $result;
    }

    /**
     * Datos ficticios de la vista previa y del correo de prueba.
     *
     * @return array<string, mixed>
     */
    public static function sample(): array
    {
        $cursos = [
            ['titulo' => 'Curso de prueba: NIIF avanzadas', 'monto' => '700.00', 'precio' => 'S/ 700.00', 'descripcion' => 'Contabilidad bajo normas internacionales.', 'imagen' => url('/img/curso.jpeg'), 'nombre' => 'Curso de prueba: NIIF avanzadas'],
            ['titulo' => 'Curso de prueba: Auditoría interna', 'monto' => '500.00', 'precio' => 'S/ 500.00', 'descripcion' => 'Control interno y gestión de riesgos.', 'imagen' => url('/img/curso.jpeg'), 'nombre' => 'Curso de prueba: Auditoría interna'],
        ];

        return [
            'alumno' => [
                'nombre' => 'María Fernanda Quispe Rojas',
                'correo' => 'alumno.prueba@example.com',
                'dni' => '74581236',
                'telefono' => '+51 987 654 321',
            ],
            'cliente' => [
                'nombre' => 'María Fernanda Quispe Rojas',
                'documento' => '74581236',
                'correo' => 'alumno.prueba@example.com',
                'telefono' => '+51 987 654 321',
                'ubicacion' => 'LIMA - LIMA - LINCE',
                'direccion' => 'Jr. Pedro Conde 514, Of. 204',
            ],
            'contacto' => [
                'nombre' => 'María Fernanda Quispe Rojas',
            ],
            'consulta' => [
                'mensaje' => 'Quisiera información sobre los cursos de contabilidad.',
                'servicio' => 'Capacitación',
                'fecha' => '16/12/2026 10:30',
            ],
            'mensaje' => [
                'contenido' => "Hola, gracias por escribirnos.\nTe enviamos la información solicitada.",
            ],
            'persona' => [
                'nombre' => 'María Fernanda Quispe Rojas',
            ],
            'empresa' => [
                'nombre' => (string) config('app.name', 'CPA Academy'),
            ],
            'empresa_factura' => [
                'ruc' => '20613668323',
                'razon_social' => 'GLOBAL CPA BUSINESS SCHOOL S.A.C.',
                'direccion' => 'Jr. Pedro Conde 514, Of. 204, Lince, Lima',
            ],
            'acuerdo' => [
                'titulo' => 'Programa de Especialización de prueba',
                'total' => 'S/ 1,200.00',
                'monto' => '1,200.00',
                'moneda' => 'PEN',
                'tipo_pago' => 'Pago en cuotas',
                'cuotas' => '3',
                'primera_cuota' => '20/12/2026',
                'plazo_dias' => '15',
                'fecha' => '11/12/2026 10:30',
                'estado' => 'Confirmada por el cliente',
                'cantidad' => '2',
                'asesor' => 'Asesor de prueba',
                'cursos' => $cursos,
            ],
            'pago' => [
                'tipo' => 'Pago en cuotas',
                'cuotas' => '3',
                'primera_cuota' => '20/12/2026',
                'plazo_dias' => '15',
                'medio' => 'Transferencia bancaria',
            ],
            'comprobante' => [
                'titulo' => 'Boleta electrónica de prueba',
                'tipo' => 'BOLETA',
                'serie' => 'B001',
                'numero' => '00001234',
                'fecha' => '16/12/2026',
                'total' => '1,200.00',
                'cursos' => $cursos,
            ],
            'carrito' => [
                'items' => [
                    ['nombre' => 'Curso de prueba: NIIF avanzadas'],
                    ['nombre' => 'Curso de prueba: Auditoría interna'],
                ],
                'total' => '1,200.00',
            ],
            'credenciales' => [
                'usuario' => 'alumno.prueba@example.com',
                'clave' => '74581236',
            ],
            'suscripcion' => [
                'plan' => 'Plan mensual de prueba',
                'monto' => '99.00',
                'moneda' => 'PEN',
                'periodo_inicio' => '01/12/2026',
                'periodo_fin' => '31/12/2026',
                'proximo_cobro' => '01/01/2027',
                'dias_gracia' => '7',
                'id' => 'PREAPPROVAL-PRUEBA-001',
                'inicio' => '01/11/2026',
                'fin' => '30/11/2026',
            ],
            'asesor' => [
                'nombre' => 'Asesor de prueba',
            ],
            'enlaces' => [
                'plataforma' => url('/login'),
                'recuperar_clave' => url('/recuperar-clave/ejemplo-de-prueba'),
                'cotizacion' => url('/commercial/negociacion/ejemplo-de-prueba'),
                'revision' => url('/commercial/negotiations/show/1'),
                'carrito' => url('/carrito'),
            ],
        ];
    }

    /**
     * Convierte un mapa plano de variables escritas por el usuario
     * ("alumno.nombre" => "Ana") en la estructura anidada que usa el motor.
     *
     * @param  array<string, mixed>  $flat
     * @return array<string, mixed>
     */
    public static function fromFlat(array $flat): array
    {
        $data = [];

        foreach ($flat as $path => $value) {
            if (! is_string($path) || $path === '') {
                continue;
            }

            if (is_string($value)) {
                $value = trim($value);
            }

            data_set($data, $path, $value);
        }

        return $data;
    }
}
