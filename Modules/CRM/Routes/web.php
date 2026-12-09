<?php

use App\Http\Controllers\ComplaintsBookAttentionController;
use App\Http\Controllers\ComplaintsBookController;
use Illuminate\Support\Facades\Route;
use Modules\CRM\Http\Controllers\ComplaintsBookExportController;
use Modules\CRM\Http\Controllers\CrmAgentChatController;
use Modules\CRM\Http\Controllers\CrmChatAsistenteController;
use Modules\CRM\Http\Controllers\CrmChatbotController;
use Modules\CRM\Http\Controllers\CrmChatController;
use Modules\CRM\Http\Controllers\CrmContactsController;
use Modules\CRM\Http\Controllers\CRMController;
use Modules\CRM\Http\Controllers\CrmConversationController;
use Modules\CRM\Http\Controllers\CrmExportController;
use Modules\CRM\Http\Controllers\CrmIaController;
use Modules\CRM\Http\Controllers\CrmInformationBankController;
use Modules\CRM\Http\Controllers\CrmMessagesController;
use Modules\CRM\Http\Controllers\CrmMailboxController;
use Modules\CRM\Http\Controllers\CrmNewRecruitmentsController;
use Modules\CRM\Http\Controllers\CrmPersonController;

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

Route::middleware(['auth', 'verified', 'user_activity_log'])->prefix('crm')->group(function () {
    Route::middleware(['middleware' => 'permission:crm_dashboard'])
        ->get('dashboard', [CRMController::class, 'index'])
        ->name('crm_dashboard');

    Route::middleware(['middleware' => 'permission:crm_contactos_listado'])
        ->get('contacts/list', [CrmContactsController::class, 'index'])
        ->name('crm_contacts_list');

    Route::middleware(['middleware' => 'permission:crm_contactos_listado'])
        ->get('contacts/list/data', [CrmContactsController::class, 'getData'])
        ->name('crm_contacts_list_data');

    Route::middleware(['middleware' => 'permission:crm_chat_dashboard'])
        ->get('chat/dashboard', [CrmChatController::class, 'index'])
        ->name('crm_chat_dashboard');

    // Chat de consultas: los admins entran como un asistente y responden por el.
    Route::middleware(['middleware' => 'permission:crm_chat_asistente'])
        ->get('chat/asistentes', [CrmChatAsistenteController::class, 'index'])
        ->name('crm_chat_asistente');

    Route::middleware(['middleware' => 'permission:crm_chat_notifications|crm_chat_asistente'])
        ->get('chat/notifications', [CrmConversationController::class, 'getConversations'])
        ->name('crm_chat_notifications');

    Route::middleware(['middleware' => 'permission:crm_chat_dashboard|crm_chat_asistente'])
        ->get('chat/contacts', [CrmChatController::class, 'getContacts'])
        ->name('crm_chat_contacts_data');

    Route::get('chat/conversation/{id}/status', [CrmConversationController::class, 'updateConversationStatus'])
        ->name('crm_chat_conveersation_status');


    Route::middleware(['middleware' => 'permission:crm_chat_messages|crm_chat_asistente'])
        ->post('conversations/messages', [CrmMessagesController::class, 'sendMessage'])
        ->name('crm_send_message');

    Route::middleware(['middleware' => 'permission:crm_chat_dashboard'])
        ->post('conversations/email/messages', [CrmMessagesController::class, 'sendMessageEmail'])
        ->name('crm_send_message_email');

    Route::middleware(['middleware' => 'permission:crm_chat_messages|crm_chat_asistente'])
        ->post('conversations/messages/list', [CrmMessagesController::class, 'getMessages'])
        ->name('crm_list_message');

    Route::middleware(['middleware' => 'permission:crm_chat_messages|crm_chat_asistente|crm_clientes_preguntas_ia'])
        ->put('conversations/messages/update', [CrmMessagesController::class, 'updateMessage'])
        ->name('crm_chat_message_update');

    Route::middleware(['middleware' => 'permission:crm_chat_messages|crm_chat_asistente'])
        ->delete('conversations/messages/destroy', [CrmMessagesController::class, 'destroyMessage'])
        ->name('crm_chat_message_destroy');

    Route::middleware(['middleware' => 'permission:crm_chat_dashboard|crm_chat_asistente'])
        ->post('conversations/messages/upload/audio', [CrmMessagesController::class, 'uploadMessagesAudio'])
        ->name('crm_upload_message_audio');

    Route::middleware(['middleware' => 'permission:crm_chat_dashboard|crm_chat_asistente'])
        ->post('conversations/messages/delete/file', [CrmMessagesController::class, 'deleteFile'])
        ->name('crm_delete_message_file');

    Route::middleware(['middleware' => 'permission:crm_chat_dashboard|crm_chat_asistente'])
        ->post('conversations/messages/upload/file', [CrmMessagesController::class, 'uploadMessagesFile'])
        ->name('crm_upload_message_file');

    Route::middleware(['middleware' => 'permission:crm_clientes_preguntas_ia'])
        ->get('contacts/docents/chat', [CrmContactsController::class, 'contactsDocentsChat'])
        ->name('crm_contacts_docents_chat');

    Route::get('download-file/{message_id}', [CrmMessagesController::class, 'downloadMessageFile'])->name('crm_download_message_file');

    Route::middleware(['middleware' => 'permission:crm_mailbox_dashboard'])
        ->get('mailbox/dashboard', [CrmMailboxController::class, 'index'])
        ->name('crm_mailbox_dashboard');

    Route::middleware(['middleware' => 'permission:crm_envio_correo_masivo'])
        ->get('contacts/mass/mailing', [CrmContactsController::class, 'massMailing'])
        ->name('crm_send_mass_mailing');


    Route::middleware(['middleware' => 'permission:crm_envio_correo_masivo'])
        ->post('contacts/list/pagination', [CrmContactsController::class, 'getContactsPagination'])
        ->name('crm_contacts_list_pagination');

    Route::middleware(['middleware' => 'permission:crm_empresas_listado'])
        ->get('companies/list', [CrmContactsController::class, 'companies'])
        ->name('crm_companies_list');

    Route::middleware(['middleware' => 'permission:crm_empresas_listado'])
        ->get('companies/list/pagination', [CrmContactsController::class, 'getCompanies'])
        ->name('crm_companies_list_pagination');

    Route::middleware(['middleware' => 'permission:crm_empresas_nuevo'])
        ->get('companies/create', [CrmContactsController::class, 'companiesCreate'])
        ->name('crm_companies_create');

    Route::middleware(['middleware' => 'permission:crm_empresas_nuevo'])
        ->post('companies/store', [CrmContactsController::class, 'companiesStore'])
        ->name('crm_companies_store');

    Route::middleware(['middleware' => 'permission:crm_empresas_editar'])
        ->get('contacts/{id}/edit', [CrmContactsController::class, 'companiesEdit'])
        ->name('crm_companies_edit');

    Route::middleware(['middleware' => 'permission:crm_empresas_editar'])
        ->post('companies/update', [CrmContactsController::class, 'companiesUpdate'])
        ->name('crm_companies_update');

    Route::middleware(['middleware' => 'permission:crm_empresas_eliminar'])
        ->delete('companies/destroy/{id}', [CrmContactsController::class, 'companiesDestroy'])
        ->name('crm_companies_destroy');

    Route::middleware(['middleware' => 'permission:crm_empresas_empleados'])
        ->get('companies/{id}/employees', [CrmContactsController::class, 'companiesEmployees'])
        ->name('crm_companies_employees');


    Route::middleware(['middleware' => 'permission:crm_clientes_preguntas_ia'])
        ->get('application-ai-prompt', [CrmIaController::class, 'clientDashboard'])
        ->name('crm_application_ai_prompt');

    /*
     * Gemini se llama ahora desde PHP (antes iba al servidor Node) para poder
     * registrar tokens y costo. El guardado en Banco de Consultas se hace en
     * el mismo endpoint de censura.
     */
    Route::middleware(['middleware' => 'permission:crm_clientes_preguntas_ia'])
        ->post('application-ai-prompt/send/messages/geminiai', [CrmIaController::class, 'geminiQuestionService'])
        ->name('crm_application_ai_prompt_send_message');

    /*
     * Chat con los agentes especializados: el mensaje se guarda y la consulta
     * va a la cola, para que la respuesta llegue aunque el alumno cierre la
     * ventana.
     */
    Route::middleware(['middleware' => 'permission:crm_clientes_preguntas_ia'])
        ->post('application-ai-prompt/agent/send', [CrmAgentChatController::class, 'send'])
        ->name('crm_agent_chat_send');

    Route::middleware(['middleware' => 'permission:crm_clientes_preguntas_ia'])
        ->get('application-ai-prompt/agent/messages', [CrmAgentChatController::class, 'messages'])
        ->name('crm_agent_chat_messages');

    Route::middleware(['middleware' => 'permission:crm_clientes_preguntas_ia'])
        ->post('application-ai-prompt/respond/messages/geminiai', [CrmIaController::class, 'geminiCensorAndStoreService'])
        ->name('crm_gemini_censor_and_store');

    Route::middleware(['middleware' => 'permission:crm_clientes_preguntas_ia|crm_chat_asistente'])
        ->post('application-ai-prompt/send/messages/openai', [CrmIaController::class, 'basicQuestionService'])
        ->name('crm_application_ai_prompt_send_message_openai');

    Route::post('persons/search/company', [CrmPersonController::class, 'searchPerson'])
        ->name('crm_persons_search_company');

    Route::middleware(['middleware' => 'permission:crm_empresas_agregar_empleados'])
        ->post('persons/store/company', [CrmPersonController::class, 'store'])
        ->name('crm_persons_store_company');

    Route::middleware(['middleware' => 'permission:crm_empresas_empleados'])
        ->get('companies/{company_id}/employee/{person_id}/details', [CrmPersonController::class, 'personDetails'])
        ->name('crm_persons_details_courses_company');

    Route::post('application-ai-prompt/respond/messages/openai', [CrmIaController::class, 'censorTextService'])
        ->name('crm_respond_frequently_questions_store');

    Route::post('common-questions/store', [CrmMessagesController::class, 'frequentlyQuestionsStore'])
        ->name('crm_common_questions_store');

    Route::middleware(['middleware' => 'permission:crm_dudas_comunes'])
        ->get('common-questions', [CrmInformationBankController::class, 'index'])
        ->name('crm_common_questions');

    Route::middleware(['middleware' => 'permission:crm_dudas_comunes_edicion'])
        ->put('common-questions/{id}/update', [CrmInformationBankController::class, 'update'])
        ->name('crm_common_questions_update');

    Route::middleware(['middleware' => 'permission:crm_dudas_comunes_edicion'])
        ->get('common-questions/{id}/edit', [CrmInformationBankController::class, 'edit'])
        ->name('crm_common_questions_edit');

    Route::middleware(['middleware' => 'permission:crm_dudas_comunes_edicion'])
        ->delete('common-questions/{id}/destroy', [CrmInformationBankController::class, 'destroy'])
        ->name('crm_common_questions_destroy');

    Route::middleware(['middleware' => 'permission:crm_chatbot'])
        ->get('chatbot/index', [CrmChatbotController::class, 'index'])
        ->name('crm_dasboard_chatbot');

    Route::middleware(['middleware' => 'permission:crm_nuevas_captaciones'])
        ->get('new_catchments', [CrmNewRecruitmentsController::class, 'index'])
        ->name('crm_new_catchments');

    Route::middleware(['middleware' => 'permission:crm_nuevas_captaciones'])
        ->post('new_catchments/list', [CrmNewRecruitmentsController::class, 'getCatchments'])
        ->name('crm_new_catchments_list');

    Route::post('new_catchments/export', [CrmNewRecruitmentsController::class, 'exportCrmContacts'])
        ->name('crm_new_catchments_export');
    Route::get('/export-status/{id}', [CrmExportController::class, 'exportStatus'])->name('crm_export_status');

    Route::get('complaints-book', [ComplaintsBookController::class, 'index'])->name('complaints_book_list');

    // Exportaciones del libro: el listado por rango de fechas y un reclamo con
    // sus atenciones. El formato viaja en ?format=pdf|xlsx.
    Route::get('complaints-book/export', [ComplaintsBookExportController::class, 'exportList'])
        ->name('complaints_book_export');
    Route::get('complaints-book/{id}/export', [ComplaintsBookExportController::class, 'exportOne'])
        ->whereNumber('id')
        ->name('complaints_book_export_one');
    Route::post('complaints-book/attention/store', [ComplaintsBookAttentionController::class, 'store'])->name('complaints_book_attention_store');
    Route::delete('complaints-book/attention/{id}/destroy', [ComplaintsBookAttentionController::class, 'destroy'])->name('complaints_book_attention_destroy');
});
