<?php

namespace Modules\CMS\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\CMS\Entities\CmsLegalDocument;

/**
 * Página pública de un documento legal del CMS.
 *
 * Muestra siempre la versión vigente (`is_active`) del tipo pedido, de modo
 * que los enlaces de aceptación de la web (términos, devoluciones y
 * privacidad) apunten a la última versión publicada sin tocar el código.
 */
class CmsLegalDocumentPublicController extends Controller
{
    public function show(string $type)
    {
        abort_unless(array_key_exists($type, CmsLegalDocument::TYPES), 404);

        $document = CmsLegalDocument::query()
            ->where('type', $type)
            ->where('is_active', true)
            ->orderByDesc('version')
            ->first();

        abort_if($document === null, 404);

        return view('pages.legal-document', [
            'document' => $document,
            'sections' => $document->displaySections(),
            'design' => $document->displayDesign(),
        ]);
    }
}
