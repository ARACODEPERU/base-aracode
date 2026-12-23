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

use App\Http\Controllers\ApisnetPeController;
use App\Http\Controllers\LocalSaleController;
use Illuminate\Support\Facades\Route;
use Modules\Sales\Http\Controllers\AccountsReceivableController;
use Modules\Sales\Http\Controllers\AccountsReceivableDashboardController;
use Modules\Sales\Http\Controllers\Facturador3ImportController;
use Modules\Sales\Http\Controllers\GuiaRemisionController;
use Modules\Sales\Http\Controllers\InvoiceReportsController;
use Modules\Sales\Http\Controllers\PaymentMethodController;
use Modules\Sales\Http\Controllers\PettyCashController;
use Modules\Sales\Http\Controllers\ProductController;
use Modules\Sales\Http\Controllers\ProviderController;
use Modules\Sales\Http\Controllers\ReportController;
use Modules\Sales\Http\Controllers\SaleController;
use Modules\Sales\Http\Controllers\SaleCreditNotesController;
use Modules\Sales\Http\Controllers\SaleDocumentController;
use Modules\Sales\Http\Controllers\SaleLowCommunicationController;
use Modules\Sales\Http\Controllers\SalePaymentQuotaController;
use Modules\Sales\Http\Controllers\SalePhysicalDocumentController;
use Modules\Sales\Http\Controllers\SaleProductBrandController;
use Modules\Sales\Http\Controllers\SaleProductCategoryController;
use Modules\Sales\Http\Controllers\SaleExchangeRateController;
use Modules\Sales\Http\Controllers\SalesController;
use Modules\Sales\Http\Controllers\SalesPrintTemplateController;
use Modules\Sales\Http\Controllers\SaleSummaryController;
use Modules\Sales\Http\Controllers\SerieController;
use Modules\Sales\Http\Controllers\ServicesController;
use Modules\Sales\Http\Controllers\SireConfiguracionController;
use Modules\Sales\Http\Controllers\SirePresentacionController;
use Modules\Sales\Http\Controllers\SirePropuestaController;
use Modules\Sales\Http\Controllers\SireRceComprasController;
use Modules\Sales\Http\Controllers\SireRvieVentasController;
use Modules\Sales\Http\Controllers\QuickSaleController;
use Modules\Sales\Http\Controllers\QuickSaleStoreController;

Route::middleware(['auth', 'verified', 'user_activity_log'])->prefix('sales')->group(function () {
    route::get('dashboard', [SalesController::class, 'index'])->name('sales_dashboard');
    Route::resource('products', ProductController::class);
    Route::resource('pettycash', PettyCashController::class);
    Route::resource('providers', ProviderController::class);

    Route::post('petty/cash/close/{petty_id}', [PettyCashController::class, 'close_petty'])->name('close_petty_cash');

    Route::post('petty/cash/expense/store', [PettyCashController::class, 'store_expense'])->name('store_expense');

    Route::resource('sales', SaleController::class);

    Route::get('pdf/sales/ticket/{id}/print', [SaleController::class, 'ticketPdf'])->name('ticketpdf_sales');
    Route::get('pdf/sales/A4/{id}/print', [SaleController::class, 'printA4Pdf'])->name('printA4pdf_sales');

    Route::get('pdf/product/print/barcode/{id}', [ProductController::class, 'printBarcode'])->name('product_print_barcode');

    Route::post('search/products', [ProductController::class, 'searchProduct'])->name('search_product');

    Route::post('search/products/all', [ProductController::class, 'searchProductAll'])->name('search_product_all');

    // TPV - Punto de Venta Rápido
    Route::get('quick-sale', [QuickSaleController::class, 'index'])->name('sales_quick_sale');
    Route::post('quick-sale', [QuickSaleStoreController::class, 'store'])->name('sales_quick_sale_store');

    Route::post('get/product/local/', [ProductController::class, 'getProductByLocal'])->name('get_product_by_local');

    Route::post('search/scaner/products', [ProductController::class, 'searchScanerProduct'])->name('search_scaner_product');

    Route::post('show/detail_product', [ProductController::class, 'showDetailProduct'])->name('show_detail_product');

    Route::post('showdetails/products/{id}', [ProductController::class, 'showdetails'])->name('showdetails');

    Route::post('input/products', [ProductController::class, 'saveInput'])->name('input_products');

    Route::middleware(['middleware' => 'permission:productos'])
        ->get('administration/print-templates', [SalesPrintTemplateController::class, 'index'])
        ->name('sales_print_templates_index');
    Route::middleware(['middleware' => 'permission:productos'])
        ->post('administration/print-templates', [SalesPrintTemplateController::class, 'update'])
        ->name('sales_print_templates_update');

    // Mantenimiento de métodos de pago (Ventas > Administración)
    Route::middleware(['middleware' => 'permission:sale_medios_pago'])
        ->get('administration/payment-methods', [PaymentMethodController::class, 'index'])
        ->name('sale_payment_methods_list');
    Route::middleware(['middleware' => 'permission:sale_medios_pago_nuevo'])
        ->post('administration/payment-methods', [PaymentMethodController::class, 'store'])
        ->name('sale_payment_methods_store');
    Route::middleware(['middleware' => 'permission:sale_medios_pago_editar'])
        ->put('administration/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])
        ->name('sale_payment_methods_update');
    Route::middleware(['middleware' => 'permission:sale_medios_pago_eliminar'])
        ->delete('administration/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])
        ->name('sale_payment_methods_destroy');

    Route::post('local/series', [LocalSaleController::class, 'series'])->name('localseriesbyid');

    Route::get('get/locals', [LocalSaleController::class, 'get_locals'])->name('get_locals');

    Route::resource('series', SerieController::class);

    Route::get('reports/list', [ReportController::class, 'index'])->name('reports');
    Route::get('reports/sales/by/dates/{start?}/{end?}/{local_id?}/{consulta?}', [ReportController::class, 'sales_report_dates'])->name('sales_report_dates');

    Route::post('upload/image/product', [ProductController::class, 'imageUpload'])->name('product_upload_image');

    Route::post('prices/product/bylocal', [ProductController::class, 'savePrices'])->name('product_prices_establishments');

    Route::get('prices/product/{id}', [ProductController::class, 'getPricesProduct'])->name('product_prices');
    Route::get('reports/saleindate', [ReportController::class, 'sales_report'])->name('sale_report');
    Route::get('reports/pettycash/{petty_cash_id}/report', [ReportController::class, 'PettyCashReport'])->name('PettyCashReport');

    Route::get('reports/inventory/report/products', [ReportController::class, 'inventoryReportProducts'])->name('inventory_report_products');
    Route::post('reports/inventory/report/products/data', [ReportController::class, 'inventoryReportProductsData'])->name('inventory_report_products_data');
    Route::get('reports/inventory/kardex', [ReportController::class, 'inventoryKardexReport'])->name('inventory_kardex_report');
    Route::post('reports/inventory/kardex/data', [ReportController::class, 'inventoryKardexReportData'])->name('inventory_kardex_report_data');
    Route::post('reports/inventory/kardex/sizes', [ReportController::class, 'inventoryKardexReportSizes'])->name('inventory_kardex_report_sizes');
    Route::post('reports/inventory/kardex/export', [ReportController::class, 'inventoryKardexReportExport'])->name('inventory_kardex_report_export');
    Route::get('reports/inventory/kardex/export/{id}/status', [ReportController::class, 'inventoryKardexExportStatus'])->name('inventory_kardex_export_status');

    Route::get('reports/inventoryindate', [ReportController::class, 'inventory_report_export'])->name('inventory_report');

    Route::get('reports/inventory/{local_id}', [ReportController::class, 'inventory_report_by_local'])->name('inventory_report_by_local');

    Route::get('reports/sales/{begin_date}/{end_date}/{download}', [ReportController::class, 'sales_report_export'])->name('sales_report_export');

    Route::get('print/sales/user/{date}', [SaleController::class, 'printSalesDay'])->name('print_sale_user');

    Route::post('relocate/product/sizes', [ProductController::class, 'saveRelocate'])->name('relocate_product_sizes');

    Route::get('reports/payment/method/motals', [ReportController::class, 'reportPaymentMethodTotals'])->name('report_payment_method_totals');

    Route::post('data/payment/method/motals', [ReportController::class, 'dataPaymentMethodTotals'])->name('data_payment_method_totals');

    Route::post('import/product/data', [ProductController::class, 'import'])->name('import_product_data');

    Route::middleware(['permission:sale_importar_facturador3'])->group(function () {
        Route::post('import/facturador3/preview', [Facturador3ImportController::class, 'preview'])->name('facturador3_import_preview');
        Route::post('import/facturador3/search', [Facturador3ImportController::class, 'search'])->name('facturador3_import_search');
        Route::post('import/facturador3/map', [Facturador3ImportController::class, 'saveEstablishmentMap'])->name('facturador3_import_save_map');
        Route::post('import/facturador3/exclusions', [Facturador3ImportController::class, 'saveExclusions'])->name('facturador3_import_save_exclusions');
        Route::delete('import/facturador3/exclusions', [Facturador3ImportController::class, 'removeExclusion'])->name('facturador3_import_remove_exclusion');
        Route::post('import/facturador3/process', [Facturador3ImportController::class, 'process'])->name('facturador3_import_process');
        Route::get('import/facturador3/status/{id}', [Facturador3ImportController::class, 'status'])->name('facturador3_import_status');
    });
    // ////reports//////////
    Route::get('reports/product/sellers/dates', [ReportController::class, 'reportProductSellersDates'])->name('report_product_sellers_dates');
    Route::post('reports/product/sellers/table', [ReportController::class, 'reportProductSellersTable'])->name('report_product_sellers_table');
    Route::get('reports/sales/expenses', [ReportController::class, 'reportSalesExpenses'])->name('report_sales_expenses');
    Route::post('reports/sales/expenses/data', [ReportController::class, 'reportSalesExpensesData'])->name('report_sales_expenses_data');
    Route::get('record/sales/income/period', [ReportController::class, 'recordSalesIncomePeriod'])->name('record_sales_income_period');

    Route::get('sale_document_series/{id}', [SaleDocumentController::class, 'getSerieByDocumentType'])->name('sale_document_series');

    // /rutas de docuemntos de ventas boletas y facturas
    Route::middleware(['middleware' => 'permission:invo_documento_nuevo'])
        ->get('saledocuments', [SaleDocumentController::class, 'create'])->name('saledocuments_create');
    Route::middleware(['middleware' => 'permission:invo_documento_nuevo'])
        ->post('saledocuments/store', [SaleDocumentController::class, 'store'])->name('saledocuments_store');
    Route::post('saledocuments/store_from_ticket', [SaleDocumentController::class, 'storeFromTicket'])->name('saledocuments_store_from_ticket');
    Route::middleware(['middleware' => 'permission:invo_documento_lista'])
        ->get('saledocuments/list', [SaleDocumentController::class, 'index'])->name('saledocuments_list');
    Route::get('saledocuments/send/{id}/{type}', [SaleDocumentController::class, 'sendSunatDocument'])->name('saledocuments_send');
    Route::post('saledocuments/update/details', [SaleDocumentController::class, 'updateDetailsAndHeader'])->name('saledocuments_update_details');
    Route::get('saledocuments/create/fromticket/{id}', [SaleDocumentController::class, 'createFromFicket'])->name('saledocuments_create_from_ticket');
    Route::get('saledocuments/download/{id}/{type}/{file}/{format?}', [SaleDocumentController::class, 'printDocument'])->name('saledocuments_download');
    Route::post('saledocuments/update/head', [SaleDocumentController::class, 'updateHead'])->name('saledocuments_update_head');

    Route::middleware(['permission:invo_documento_anular'])
        ->post('saledocuments/cancellation/send', [SaleDocumentController::class, 'cancelDocument'])->name('saledocuments_cancel_document');

    Route::get('saledocuments/table', [SaleDocumentController::class, 'tableDocument'])->name('saledocuments_table_document');

    // //rutas de resumen diario
    Route::middleware(['permission:invo_resumenes_lista'])->group(function () {
        Route::get('salesummary/list', [SaleSummaryController::class, 'index'])->name('salesummaries_list');
        Route::get('salesummary/search/{date}', [SaleSummaryController::class, 'searchDocuments'])->name('salesummaries_search_date');
        Route::post('salesummary/store', [SaleSummaryController::class, 'store'])->name('salesummaries_store_date');
        Route::get('salesummary/check/{id}/{ticket}', [SaleSummaryController::class, 'checkSummary'])->name('salesummaries_store_check');
        Route::get('salesummary/destroy/{id}', [SaleSummaryController::class, 'destroySummary'])->name('salesummaries_destroy');
        Route::get('salesummary/download/{id}/{type}', [SaleSummaryController::class, 'downloadFile'])->name('salesummaries_download');
        Route::get('salesummary/retry/{id}', [SaleSummaryController::class, 'retrySummary'])->name('salesummaries_retry');
        Route::post('salesummary/status/{id}', [SaleSummaryController::class, 'updateStatus'])->name('salesummaries_update_status');
    });

    // //tipo de cambio SUNAT (via Migo): consulta y estado, con permiso propio
    Route::middleware(['permission:invo_tipo_cambio'])->group(function () {
        Route::get('sale/exchange-rates/current', [SaleExchangeRateController::class, 'current'])->name('sale_exchange_rates_current');
        Route::post('sale/exchange-rates/fetch', [SaleExchangeRateController::class, 'fetch'])->name('sale_exchange_rates_fetch');
    });

    // //rutas de comunicacion de baja
    Route::middleware(['permission:invo_comunicacion_baja'])->group(function () {
        Route::get('lowcommunication/list', [SaleLowCommunicationController::class, 'index'])->name('low_communication_list');
        Route::get('lowcommunication/search/{date}', [SaleLowCommunicationController::class, 'searchDocuments'])->name('low_communication_search_date');
        Route::post('lowcommunication/store', [SaleLowCommunicationController::class, 'store'])->name('low_communication_store');
        Route::get('lowcommunication/check/{id}/{ticket}', [SaleLowCommunicationController::class, 'check'])->name('low_communication_check');
        Route::get('lowcommunication/destroy/{id}', [SaleLowCommunicationController::class, 'destroy'])->name('low_communication_destroy');
        Route::get('lowcommunication/download/{id}/{type}', [SaleLowCommunicationController::class, 'downloadFile'])->name('low_communication_download');
    });

    // //guias de remision electronica (remitente)
    Route::middleware(['permission:invo_guia_remision_lista'])->group(function () {
        Route::get('guiaremision/list', [GuiaRemisionController::class, 'index'])->name('guias_remision_list');
        Route::get('guiaremision/download/{id}/{type}', [GuiaRemisionController::class, 'download'])->name('guias_remision_download');
        Route::get('guiaremision/check/{id}', [GuiaRemisionController::class, 'check'])->name('guias_remision_check');
    });
    Route::middleware(['permission:invo_guia_remision_nuevo'])
        ->post('guiaremision/store', [GuiaRemisionController::class, 'store'])->name('guias_remision_store');
    Route::middleware(['permission:invo_guia_remision_envio_sunat'])
        ->get('guiaremision/send/{id}', [GuiaRemisionController::class, 'send'])->name('guias_remision_send');
    Route::middleware(['permission:invo_guia_remision_anular'])
        ->get('guiaremision/destroy/{id}', [GuiaRemisionController::class, 'destroy'])->name('guias_remision_destroy');

    // //consulta asincrona de tickets y descarga centralizada de XML / CDR
    Route::middleware(['permission:invo_documento_lista'])->group(function () {
        Route::get('sunat/tickets/{entity}/{id}', [\Modules\Sales\Http\Controllers\SunatTrackingController::class, 'check'])->name('sunat_ticket_check');
        Route::get('sunat/files/{entity}/{id}/{type}', [\Modules\Sales\Http\Controllers\SunatTrackingController::class, 'download'])->name('sunat_file_download');
    });
    // //rutas de notas de credito
    Route::get('creditnote/list', [SaleCreditNotesController::class, 'index'])->name('sale_credit_notes_list');
    Route::get('creditnote/table', [SaleCreditNotesController::class, 'tableDocument'])->name('sale_credit_notes_table');
    Route::get('creditnote/create', [SaleCreditNotesController::class, 'create'])->name('sale_credit_notes_create');
    Route::post('creditnote/search/invoice', [SaleCreditNotesController::class, 'searchInvoice'])->name('sale_credit_notes_search_invoice');
    Route::post('creditnote/store', [SaleCreditNotesController::class, 'validateDocument'])->name('sale_all_notes_store');

    // /////////nuevo cambios en productos
    Route::middleware(['middleware' => 'permission:sale_categorias'])
        ->get('category/list', [SaleProductCategoryController::class, 'index'])
        ->name('sale_category_product_list');
    Route::middleware(['middleware' => 'permission:sale_categorias_nuevo'])
        ->get('category/create', [SaleProductCategoryController::class, 'create'])
        ->name('sale_category_product_create');
    Route::middleware(['middleware' => 'permission:sale_categorias_editar'])
        ->get('category/{id}/edit', [SaleProductCategoryController::class, 'edit'])
        ->name('sale_category_product_edit');
    Route::post('category/products/store/direct', [SaleProductCategoryController::class, 'storeDirect'])->name('sale_category_product_store');
    Route::post('category/products/store', [SaleProductCategoryController::class, 'store'])->name('sale_category_product_store_2');
    Route::post('category/products/update', [SaleProductCategoryController::class, 'update'])->name('sale_category_product_update_2');
    Route::delete('category/products/destroy/{id}', [SaleProductCategoryController::class, 'destroy'])->name('sale_category_product_destroy');

    Route::middleware(['middleware' => 'permission:sale_marcas'])
        ->get('brands/list', [SaleProductBrandController::class, 'index'])
        ->name('sale_brands_product_list');
    Route::middleware(['middleware' => 'permission:sale_marcas_nuevo'])
        ->get('brands/create', [SaleProductBrandController::class, 'create'])
        ->name('sale_brands_product_create');
    Route::middleware(['middleware' => 'permission:sale_marcas_nuevo'])
        ->get('brands/{id}/edit', [SaleProductBrandController::class, 'edit'])
        ->name('sale_brands_product_edit');

    Route::post('brand/products/store', [SaleProductBrandController::class, 'storeDirect'])->name('sale_brand_product_store');
    Route::post('brands/store', [SaleProductBrandController::class, 'store'])->name('sale_brand_product_store_2');
    Route::post('brands/update', [SaleProductBrandController::class, 'update'])->name('sale_brand_product_update');
    Route::delete('brands/destroy/{id}', [SaleProductBrandController::class, 'destroy'])->name('sale_brand_product_destroy');

    // /////documentos fisico o de otra plataforma
    Route::get('physicaldocument/list', [SalePhysicalDocumentController::class, 'index'])->name('sale_physical_document_list');
    Route::middleware(['permission:sale_documento_fisico_nuevo'])->group(function () {
        Route::get('physicaldocument/create', [SalePhysicalDocumentController::class, 'create'])->name('sale_physical_document_create');
        Route::post('physicaldocument/store', [SalePhysicalDocumentController::class, 'store'])->name('sale_physical_document_store');
    });
    Route::middleware(['permission:sale_documento_fisico_eliminar'])
        ->delete('physicaldocument/destroy/{id}', [SalePhysicalDocumentController::class, 'destroy'])->name('sale_physical_document_destroy');

    Route::get('services/list', [ServicesController::class, 'index'])->name('sales_services');
    Route::get('services/{id}/edit', [ServicesController::class, 'edit'])->name('sales_services_edit');
    Route::get('services/create', [ServicesController::class, 'create'])->name('create_service');
    Route::post('services/store', [ServicesController::class, 'store'])->name('store_service');
    Route::put('services/update/{id}', [ServicesController::class, 'update'])->name('update_service');
    Route::delete('services/destroy/{id}', [ServicesController::class, 'destroy'])->name('destroy_service');

    Route::get('dashboard/minimum/stock', [SalesController::class, 'minimumStock'])->name('sales_dashboard_minimum_stock');
    Route::post('dashboard/total/balance/table', [SalesController::class, 'totalBalanceTables'])->name('sales_dashboard_total_balance');
    Route::post('dashboard/total/summary/document', [SalesController::class, 'getSummaryTotals'])->name('sales_dashboard_total_summary');
    Route::post('netapies/search/person', [ApisnetPeController::class, 'consultMigo'])->name('sales_search_person_apies');

    Route::middleware(['middleware' => 'permission:invo_dashboard'])
        ->get('reports/invoice', [InvoiceReportsController::class, 'index'])
        ->name('reports_invoice');

    // SIRE: credenciales de la API (cifradas) y modo de trabajo de la empresa.
    Route::middleware(['middleware' => 'permission:sire_api'])->group(function () {
        Route::get('sire/configuracion', [SireConfiguracionController::class, 'index'])->name('sire_configuracion');
        Route::post('sire/configuracion', [SireConfiguracionController::class, 'update'])->name('sire_configuracion_update');
        Route::post('sire/configuracion/probar', [SireConfiguracionController::class, 'probar'])->name('sire_configuracion_probar');
    });

    // SIRE: registro de ventas electrónico (RVIE) del período.
    Route::middleware(['middleware' => 'permission:sire_rvie_ventas'])->group(function () {
        Route::get('sire/rvie-ventas', [SireRvieVentasController::class, 'index'])->name('sire_rvie_ventas_index');
        Route::get('sire/rvie-ventas/txt', [SireRvieVentasController::class, 'txt'])->name('sire_rvie_ventas_txt');
        Route::get('sire/rvie-ventas/zip', [SireRvieVentasController::class, 'zip'])->name('sire_rvie_ventas_zip');
        // Solo lectura: descarga la propuesta de SUNAT, no envía reemplazos.
        Route::post('sire/rvie-ventas/propuesta', [SirePropuestaController::class, 'ventas'])->name('sire_rvie_ventas_propuesta');

        // Comparación, reemplazo y aceptación de la propuesta (escritura en SUNAT).
        Route::post('sire/rvie-ventas/comparar', [SirePresentacionController::class, 'comparar'])->defaults('tipo', 'ventas')->name('sire_rvie_ventas_comparar');
        Route::post('sire/rvie-ventas/estado', [SirePresentacionController::class, 'estado'])->defaults('tipo', 'ventas')->name('sire_rvie_ventas_estado');
        Route::post('sire/rvie-ventas/reemplazar', [SirePresentacionController::class, 'reemplazar'])->defaults('tipo', 'ventas')->middleware('permission:sire_api')->name('sire_rvie_ventas_reemplazar');
        Route::post('sire/rvie-ventas/aceptar', [SirePresentacionController::class, 'aceptar'])->defaults('tipo', 'ventas')->middleware('permission:sire_api')->name('sire_rvie_ventas_aceptar');
    });

    // SIRE: registro de compras electrónico (RCE) del período.
    Route::middleware(['middleware' => 'permission:sire_rce_compras'])->group(function () {
        Route::get('sire/rce-compras', [SireRceComprasController::class, 'index'])->name('sire_rce_compras_index');
        Route::get('sire/rce-compras/txt', [SireRceComprasController::class, 'txt'])->name('sire_rce_compras_txt');
        Route::get('sire/rce-compras/zip', [SireRceComprasController::class, 'zip'])->name('sire_rce_compras_zip');
        Route::post('sire/rce-compras/propuesta', [SirePropuestaController::class, 'compras'])->name('sire_rce_compras_propuesta');

        Route::post('sire/rce-compras/comparar', [SirePresentacionController::class, 'comparar'])->defaults('tipo', 'compras')->name('sire_rce_compras_comparar');
        Route::post('sire/rce-compras/estado', [SirePresentacionController::class, 'estado'])->defaults('tipo', 'compras')->name('sire_rce_compras_estado');
        Route::post('sire/rce-compras/reemplazar', [SirePresentacionController::class, 'reemplazar'])->defaults('tipo', 'compras')->middleware('permission:sire_api')->name('sire_rce_compras_reemplazar');
        Route::post('sire/rce-compras/aceptar', [SirePresentacionController::class, 'aceptar'])->defaults('tipo', 'compras')->middleware('permission:sire_api')->name('sire_rce_compras_aceptar');
    });

    Route::middleware(['middleware' => 'permission:acco_dashboard'])
        ->get('accountsreceivable/dashboard', [AccountsReceivableDashboardController::class, 'index'])
        ->name('acco_dashboard');
    Route::middleware(['middleware' => 'permission:acco_dashboard'])
        ->get('accountsreceivable/document/list', [AccountsReceivableController::class, 'index'])
        ->name('acco_document_list');
    Route::middleware(['middleware' => 'permission:acco_dashboard'])
        ->get('accountsreceivable/document/table', [AccountsReceivableController::class, 'tableDocument'])
        ->name('acco_table_document');
    Route::middleware(['middleware' => 'permission:acco_dashboard'])
        ->post('accountsreceivable/document/payments/store', [SalePaymentQuotaController::class, 'store'])
        ->name('acco_table_document_payment_store');
    Route::middleware(['middleware' => 'permission:acco_dashboard'])
        ->delete('accountsreceivable/document/payments/destroy/{id}', [SalePaymentQuotaController::class, 'destroy'])
        ->name('acco_table_document_payment_destroy');
    Route::middleware(['middleware' => 'permission:acco_dashboard'])
        ->post('accountsreceivable/document/paymentsfull/store', [SalePaymentQuotaController::class, 'storePayFull'])
        ->name('acco_table_document_payment_full_store');

    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales'])
        ->get('accountsreceivable/special/rates', [AccountsReceivableController::class, 'specialRates'])
        ->name('acco_sales_special_rates');
    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales_nuevo'])
        ->get('accountsreceivable/special/rates/create', [AccountsReceivableController::class, 'specialRatesCreate'])
        ->name('acco_sales_special_rates_create');
    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales_nuevo'])
        ->post('accountsreceivable/special/rates/store', [AccountsReceivableController::class, 'specialRatesStore'])
        ->name('acco_sales_special_rates_store');

    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales_nuevo'])
        ->get('accountsreceivable/special/rates/quota/{id}/form/{fromId}', [AccountsReceivableController::class, 'spaceSalesCreate'])
        ->name('acco_sales_special_rates_quota_create');

    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales_nuevo'])
        ->get('accountsreceivable/special/rates/quota/{id}/data', [AccountsReceivableController::class, 'getFeeDocumentData'])
        ->name('acco_sales_special_rates_quota_data');

    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales_nuevo'])
        ->put('accountsreceivable/special/rates/quota/{id}/store', [AccountsReceivableController::class, 'storeSpacePayments'])
        ->name('acco_sales_special_rates_quota_store');

    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales_nuevo'])
        ->post('accountsreceivable/special/rates/auto-register', [AccountsReceivableController::class, 'autoRegisterStudent'])
        ->name('acco_sales_special_rates_auto_register');

    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales'])
        ->put('accountsreceivable/special/rates/quota/{id}/update', [AccountsReceivableController::class, 'updateSchedules'])
        ->name('acco_sales_special_rates_update');

    Route::middleware(['middleware' => 'permission:acco_pagos_cuotas_especiales_excel'])
        ->post('accountsreceivable/special/rates/quota/export/excel', [AccountsReceivableController::class, 'paymentDestinationsExportExcel'])
        ->name('acco_sales_special_rates_quota_excel');

    Route::middleware(['middleware' => 'permission:acco_dashboard'])
        ->get('accountsreceivable/special/rates/quota/export/{id}/excel', [AccountsReceivableController::class, 'exportStatus'])
        ->name('acco_export_status');

    Route::post('accountsreceivable/quota/unlink-document', [AccountsReceivableController::class, 'unlinkDocumentFromQuota'])
        ->name('acco_quota_unlink_document');

});
