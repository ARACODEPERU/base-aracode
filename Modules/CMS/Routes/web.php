<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Illuminate\Support\Facades\Route;
use Modules\CMS\Http\Controllers\CmsAdvertisingController;
use Modules\CMS\Http\Controllers\CMSController;
use Modules\CMS\Http\Controllers\CmsItemController;
use Modules\CMS\Http\Controllers\CmsPageController;
use Modules\CMS\Http\Controllers\CmsPageSectionController;
use Modules\CMS\Http\Controllers\CmsSectionController;
use Modules\CMS\Http\Controllers\CmsSectionItemController;
use Modules\CMS\Http\Controllers\CmsSubscriberController;
use Modules\CMS\Http\Controllers\CmsTestimonyController;
use Modules\CMS\Http\Controllers\OneFreeCourseController;
use Modules\CMS\Http\Controllers\OneFreeCoursePublicController;
use Modules\CMS\Http\Controllers\CmsContactMessageController;
use Modules\CMS\Http\Controllers\CmsLegalDocumentController;
use Modules\CMS\Http\Controllers\CmsBlogSubscribersController;
use Modules\CMS\Http\Controllers\CmsRobotsLlmsController;

Route::middleware(['auth', 'verified', 'user_activity_log'])->prefix('cms')->group(function () {
    Route::get('dashboard', [CMSController::class, 'dashboard'])->name('cms_dashboard');
    Route::get('pages', [CmsPageController::class, 'index'])->name('cms_pages_list');
    Route::get('pages/data', [CmsPageController::class, 'getData'])->name('cms_pages_data');
    Route::get('pages/create', [CmsPageController::class, 'create'])->name('cms_pages_create');
    Route::post('pages/store', [CmsPageController::class, 'store'])->name('cms_pages_store');
    Route::get('pages/edit/{id}', [CmsPageController::class, 'edit'])->name('cms_pages_edit');
    Route::put('pages/update/{id}', [CmsPageController::class, 'update'])->name('cms_pages_update');
    Route::delete('pages/destroy/{id}', [CmsPageController::class, 'destroy'])->name('cms_pages_destroy');

    Route::get('pages/sections/{id}', [CmsPageSectionController::class, 'index'])->name('cms_pages_section_list');
    Route::post('pages/sections/add', [CmsPageSectionController::class, 'store'])->name('cms_pages_section_add');
    Route::get('pages/section_item_data/{id}', [CmsPageSectionController::class, 'getSectionItems'])->name('cms_pages_section_items_data');
    Route::post('pages/section_item_data_save', [CmsPageSectionController::class, 'updateItems'])->name('cms_pages_section_items_save');
    Route::delete('pages/section_item_data_delete/{id}', [CmsPageSectionController::class, 'destroySection'])->name('cms_pages_section_items_delete');
    Route::post('pages/section_group_create', [CmsPageSectionController::class, 'groupSectionStore'])->name('cms_pages_section_group_save');

    Route::get('sections', [CmsSectionController::class, 'index'])->name('cms_section_list');
    Route::get('sections/data', [CmsSectionController::class, 'getData'])->name('cms_sections_data');
    Route::get('sections/create', [CmsSectionController::class, 'create'])->name('cms_section_create');
    Route::post('sections/store', [CmsSectionController::class, 'store'])->name('cms_section_store');
    Route::get('sections/edit/{id}', [CmsSectionController::class, 'edit'])->name('cms_section_edit');
    Route::put('sections/update/{id}', [CmsSectionController::class, 'update'])->name('cms_section_update');
    Route::delete('sections/destroy/{id}', [CmsSectionController::class, 'destroy'])->name('cms_section_destroy');


    Route::get('sections/items/{id}', [CmsSectionItemController::class, 'index'])->name('cms_section_items');
    Route::post('sections/items/store', [CmsSectionItemController::class, 'store'])->name('cms_section_items_store');
    Route::delete('sections/items/destroy/{id}', [CmsSectionItemController::class, 'destroy'])->name('cms_section_items_destroy');
    Route::get('sections/group/items/{id}', [CmsSectionItemController::class, 'groupItems'])->name('cms_section_group_items');
    Route::post('sections/store/group/items', [CmsSectionItemController::class, 'groupItemsStore'])->name('cms_section_group_items_store');
    Route::delete('sections/destroy/group/{id}', [CmsSectionItemController::class, 'groupItemsDestroy'])->name('cms_section_group_items_destroy');

    Route::get('items', [CmsItemController::class, 'index'])->name('cms_items_list');
    Route::get('items/create', [CmsItemController::class, 'create'])->name('cms_items_create');
    Route::post('items/store', [CmsItemController::class, 'store'])->name('cms_items_store');
    Route::get('items/edit/{id}', [CmsItemController::class, 'edit'])->name('cms_items_edit');
    Route::post('items/update', [CmsItemController::class, 'update'])->name('cms_items_update');
    Route::delete('items/destroy/{id}', [CmsItemController::class, 'destroy'])->name('cms_items_destroy');
    Route::get('items/data', [CmsItemController::class, 'getData'])->name('cms_items_data');

    Route::get('blog-subscriber', 'CmsSubscriberController@list_subscribers')->name('blog_subscriber');

    Route::middleware(['permission:cms_suscriptores_exportar_excel'])
        ->post('export/subscribers-excel', [CmsSubscriberController::class, 'exportSubscribersExcel'])
        ->name('cms_export_subscribers_excel');

    Route::middleware(['permission:cms_suscriptores_exportar_excel'])
        ->get('export/subscribers-excel/status/{jobId}', [CmsSubscriberController::class, 'exportSubscribersExcelStatus'])
        ->name('cms_export_subscribers_excel_status');

    Route::middleware(['permission:cms_testimonios'])->get('testimonies', [CmsTestimonyController::class, 'index'])->name('cms_testimonies_list');
    Route::middleware(['permission:cms_testimonios_nuevo'])->get('testimonies/create', [CmsTestimonyController::class, 'create'])->name('cms_testimonies_create');
    Route::middleware(['permission:cms_testimonios_nuevo'])->post('testimonies/store', [CmsTestimonyController::class, 'store'])->name('cms_testimonies_store');
    Route::middleware(['permission:cms_testimonios_editar'])->post('testimonies/update', [CmsTestimonyController::class, 'update'])->name('cms_testimonies_update');
    Route::middleware(['permission:cms_testimonios_editar'])->get('testimonies/edit/{id}', [CmsTestimonyController::class, 'edit'])->name('cms_testimonies_edit');
    Route::middleware(['permission:cms_testimonios_eliminar'])->delete('testimonies/destroy/{id}', [CmsTestimonyController::class, 'destroy'])->name('cms_testimonies_destroy');

    // Testimonios de alumnos: aprobacion/rechazo y creacion manual por el admin.
    Route::middleware(['permission:cms_testimonios_aprobar'])->post('testimonies/approve/{id}', [CmsTestimonyController::class, 'approve'])->name('cms_testimonies_approve');
    Route::middleware(['permission:cms_testimonios_aprobar'])->post('testimonies/reject/{id}', [CmsTestimonyController::class, 'reject'])->name('cms_testimonies_reject');
    Route::middleware(['permission:cms_testimonios_nuevo'])->get('testimonies/students/create', [CmsTestimonyController::class, 'createStudent'])->name('cms_testimonies_students_create');
    Route::middleware(['permission:cms_testimonios_nuevo'])->post('testimonies/students/store', [CmsTestimonyController::class, 'storeStudent'])->name('cms_testimonies_students_store');

    // Correccion con IA y modificacion completa desde el panel.
    Route::middleware(['permission:cms_testimonios_editar'])->post('testimonies/ia/correct', [CmsTestimonyController::class, 'correctWithIa'])->name('cms_testimonies_ia_correct');
    Route::middleware(['permission:cms_testimonios_editar'])->post('testimonies/admin-update', [CmsTestimonyController::class, 'adminUpdate'])->name('cms_testimonies_admin_update');

    // Documentos legales del sitio: Términos y Condiciones, Política de
    // Devoluciones, Reembolsos y Transferencias, y Política de Privacidad.
    // Cada tipo guarda sus propias versiones y solo una puede estar vigente.
    Route::middleware(['permission:cms_documentos_legales'])
        ->get('legal-documents', [CmsLegalDocumentController::class, 'index'])->name('cms_legal_documents_list');
    Route::middleware(['permission:cms_documentos_legales_nuevo'])
        ->get('legal-documents/create', [CmsLegalDocumentController::class, 'create'])->name('cms_legal_documents_create');
    Route::middleware(['permission:cms_documentos_legales_nuevo'])
        ->post('legal-documents/store', [CmsLegalDocumentController::class, 'store'])->name('cms_legal_documents_store');
    Route::middleware(['permission:cms_documentos_legales_editar'])
        ->get('legal-documents/edit/{id}', [CmsLegalDocumentController::class, 'edit'])->name('cms_legal_documents_edit');
    Route::middleware(['permission:cms_documentos_legales_editar'])
        ->put('legal-documents/update/{id}', [CmsLegalDocumentController::class, 'update'])->name('cms_legal_documents_update');
    Route::middleware(['permission:cms_documentos_legales_publicar'])
        ->post('legal-documents/activate/{id}', [CmsLegalDocumentController::class, 'activate'])->name('cms_legal_documents_activate');
    Route::middleware(['permission:cms_documentos_legales_nuevo'])
        ->post('legal-documents/duplicate/{id}', [CmsLegalDocumentController::class, 'duplicate'])->name('cms_legal_documents_duplicate');
    Route::middleware(['permission:cms_documentos_legales_eliminar'])
        ->delete('legal-documents/destroy/{id}', [CmsLegalDocumentController::class, 'destroy'])->name('cms_legal_documents_destroy');

    Route::middleware(['permission:cms_publicidad'])->get('advertising', [CmsAdvertisingController::class, 'index'])->name('cms_advertising_list');
    Route::middleware(['permission:cms_publicidad'])->get('advertising/create', [CmsAdvertisingController::class, 'create'])->name('cms_advertising_create');

    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->get('one/free/course/{menu_id}', [OneFreeCourseController::class, 'index'])
        ->name('cms_landing_course_free');
    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->post('one/free/course/store', [OneFreeCourseController::class, 'store'])
        ->name('cms_landing_course_free_store');

    // Vista previa del landing publico: mismo diseno, sin guardar formularios.
    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->get('one/free/course/{menu_id}/preview', [OneFreeCoursePublicController::class, 'preview'])
        ->name('cms_landing_course_free_preview');

    // Enlaces UTM del landing y atribucion de los leads del formulario.
    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->put('one/free/course/{menu_id}/utm-config', [OneFreeCourseController::class, 'updateUtmConfig'])
        ->name('cms_landing_course_free_update_utm_config');
    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->get('one/free/course/{menu_id}/utm-stats', [OneFreeCourseController::class, 'getUtmStats'])
        ->name('cms_landing_course_free_utm_stats');

    // Registros (leads del formulario) de este landing y sus exportaciones.
    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->get('one/free/course/{menu_id}/registros', [OneFreeCourseController::class, 'getRegistros'])
        ->name('cms_landing_course_free_registros');
    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->get('one/free/course/{menu_id}/registros/excel', [OneFreeCourseController::class, 'exportRegistrosExcel'])
        ->name('cms_landing_course_free_registros_excel');
    Route::middleware(['permission:cms_landing_curso_gratis'])
        ->get('one/free/course/{menu_id}/registros/pdf', [OneFreeCourseController::class, 'exportRegistrosPdf'])
        ->name('cms_landing_course_free_registros_pdf');

    // Mensajes de Contacto
    Route::middleware(['permission:cms_mensajes_contacto'])
        ->get('contact-messages', [CmsContactMessageController::class, 'index'])->name('cms_contact_messages_list');
    Route::middleware(['permission:cms_mensajes_contacto_ver'])
        ->get('contact-messages/{id}', [CmsContactMessageController::class, 'show'])->name('cms_contact_messages_show');
    Route::middleware(['permission:cms_mensajes_contacto_editar'])
        ->put('contact-messages/{id}', [CmsContactMessageController::class, 'update'])->name('cms_contact_messages_update');
    Route::middleware(['permission:cms_mensajes_contacto_editar'])
        ->post('contact-messages/{id}/reply', [CmsContactMessageController::class, 'reply'])->name('cms_contact_messages_reply');
    // Borrado del mensaje. Permiso propio (`cms_mensajes_contacto_eliminar`),
    // aparte de ver y editar: es el boton con el que se limpia el spam, y el
    // que decide de verdad quien puede usarlo es este middleware, no el boton.
    Route::middleware(['permission:cms_mensajes_contacto_eliminar'])
        ->delete('contact-messages/{id}', [CmsContactMessageController::class, 'destroy'])->name('cms_contact_messages_destroy');

    // Blog Subscribers (nueva versión Inertia)
    Route::middleware(['permission:cms_blog_suscriptores'])
        ->get('blog-subscribers-admin', [CmsBlogSubscribersController::class, 'index'])->name('cms_blog_subscribers_list');
    Route::middleware(['permission:cms_blog_suscriptores'])
        ->delete('blog-subscribers-admin/{id}', [CmsBlogSubscribersController::class, 'destroy'])->name('cms_blog_subscribers_destroy');
    Route::middleware(['permission:cms_blog_suscriptores_exportar'])
        ->get('blog-subscribers-admin/export', [CmsBlogSubscribersController::class, 'export'])->name('cms_blog_subscribers_export');

    // LLMs / Robots: edita public/llms.txt y public/robots.txt como texto plano.
    Route::middleware(['permission:cms_llms_robots'])
        ->get('robots-llms', [CmsRobotsLlmsController::class, 'index'])->name('cms_robots_llms');
    Route::middleware(['permission:cms_llms_robots_editar'])
        ->put('robots-llms/{file}', [CmsRobotsLlmsController::class, 'update'])->name('cms_robots_llms_update');

    Route::get('sitemap', [CMSController::class, 'sitemap'])->name('cms_sitemap');
    Route::post('sitemap/generate', [CMSController::class, 'sitemapGenerate'])->name('cms_sitemap_generate');

});


Route::post('subscriber', 'CmsSubscriberController@store')->name('subscriber_public');

// Archivos publicos que se editan en el CMS. Se sirven desde storage/app, asi
// que no dependen del permiso de escritura de public/.
Route::get('robots.txt', [CmsRobotsLlmsController::class, 'show'])
    ->defaults('file', 'robots')->name('robots_txt_public');
Route::get('llms.txt', [CmsRobotsLlmsController::class, 'show'])
    ->defaults('file', 'llms')->name('llms_txt_public');
