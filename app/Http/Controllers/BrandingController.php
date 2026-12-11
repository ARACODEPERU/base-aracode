<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BrandingController extends Controller
{
    /**
     * Roles de color que se pueden configurar en cada modo. Deben coincidir con
     * los de resources/js/utils/colorMarca.js.
     */
    private const ROLES = [
        'primary',
        'buttonText',
        'secondary',
        'secondaryText',
        'link',
        'heading',
        'body',
        'muted',
        'bg',
        'card',
        'border',
        'sidebarBg',
        'sidebarText',
        'sidebarActiveBg',
        'sidebarActiveText',
        'sidebarModuleActiveBg',
        'sidebarModuleActiveText',
        'bannerFrom',
        'bannerTo',
        'headerBg',
        'headerText',
        'footerBg',
        'footerText',
        'inputBg',
        'inputText',
        'tableBg',
        'tableHeaderBg',
    ];

    /**
     * Configuraciones → Branding: los colores de marca de la instalación.
     *
     * Sin colores guardados la vista muestra la paleta de fábrica; al guardar,
     * el layout del panel inyecta las variables `--brand-*` solo con sesión
     * iniciada.
     */
    public function show()
    {
        $company = Company::first();

        return Inertia::render('Company/Branding', [
            'colores' => [
                'primary' => $company?->brand_primary,
                'secondary' => $company?->brand_secondary,
            ],
            'paleta' => $company?->brand_palette ?: null,
        ]);
    }

    /**
     * Guarda la paleta de marca. Un valor vacío devuelve ese rol a la paleta de
     * fábrica del ERP.
     */
    public function update(Request $request)
    {
        $rules = [
            'brand_primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_secondary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_palette' => ['nullable', 'array'],
        ];

        foreach (['claro', 'oscuro'] as $modo) {
            $rules['brand_palette.' . $modo] = ['nullable', 'array'];
            $rules['brand_palette.alumno.' . $modo] = ['nullable', 'array'];

            foreach (self::ROLES as $rol) {
                $rules['brand_palette.' . $modo . '.' . $rol] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
                $rules['brand_palette.alumno.' . $modo . '.' . $rol] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
            }
        }

        $request->validate($rules);

        $entrada = $request->input('brand_palette', []);
        $paleta = $this->limpiarPaleta($entrada);

        // Colores exclusivos del rol de alumno: se guardan aparte y solo se
        // aplican en el campus del alumno.
        $alumno = $this->limpiarPaleta($entrada['alumno'] ?? []);

        if ($alumno) {
            $paleta['alumno'] = $alumno;
        }
        $primario = $request->get('brand_primary') ?: null;

        $company = Company::first();
        $datos = [
            'brand_primary' => $primario,
            // Con la paleta vacía se guarda null: la instalación usa la de fábrica.
            'brand_palette' => $paleta ?: null,
        ];

        // El color secundario solo se toca si el formulario lo envía.
        if ($request->exists('brand_secondary')) {
            $datos['brand_secondary'] = $request->get('brand_secondary') ?: null;
        }

        $company?->update($datos);

        $sinMarca = ! $primario && ! $request->get('brand_secondary') && ! $paleta;

        return redirect()->route('branding_show')->with(
            'message',
            $sinMarca
                ? 'La instalación volvió a los colores de fábrica.'
                : 'Colores de marca guardados: ya se aplican al panel.'
        );
    }

    /**
     * Deja solo roles conocidos, con valores válidos, y descarta modos vacíos.
     *
     * @param  array<string,mixed>  $paleta
     * @return array<string,array<string,string>>
     */
    private function limpiarPaleta(array $paleta): array
    {
        $limpia = [];

        foreach (['claro', 'oscuro'] as $modo) {
            $colores = [];

            foreach (self::ROLES as $rol) {
                $valor = $paleta[$modo][$rol] ?? null;

                if (is_string($valor) && preg_match('/^#[0-9a-fA-F]{6}$/', $valor)) {
                    $colores[$rol] = strtolower($valor);
                }
            }

            if ($colores) {
                $limpia[$modo] = $colores;
            }
        }

        return $limpia;
    }
}
