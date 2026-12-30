<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\MedicalController;
use App\Http\Controllers\NurseController;
use App\Http\Controllers\ExtraMaterialController;
use App\Http\Controllers\SedeController;
use App\Http\Controllers\SedeSessionController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\OperationalAreaController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LaboratoryOrderController;
use App\Http\Controllers\LaboratoryEvolutionController;
use App\Http\Controllers\FuaConfigurationController;
use App\Http\Controllers\FuaController;
use App\Http\Controllers\NephrologyConsultationController;
use App\Http\Controllers\MedicationCatalogController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\InitialClinicalHistoryController;
use App\Http\Controllers\HemodialysisConsentController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\NutritionAssessmentController;
use App\Http\Controllers\MisAssessmentController;
use App\Http\Controllers\PsychologyAssessmentController;
use App\Http\Controllers\Eq5dAssessmentController;
use App\Http\Controllers\SocialWorkAssessmentController;
use App\Http\Controllers\NursingAnnexController;
use App\Http\Controllers\RemainingAnnexController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\MonthlyAttendanceReportController;
use App\Http\Controllers\DialysisSupplyLotController;
use App\Http\Controllers\SectorizationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::middleware(['auth', 'ensure.sede'])->group(function () {
    Route::get('sectorizacion', [SectorizationController::class, 'index'])->name('sectorization.index');
    Route::get('sectorizacion/plantilla', [SectorizationController::class, 'downloadTemplate'])->middleware('permission:sectorization.view')->name('sectorization.template');
    Route::patch('sectorizacion/corte', [SectorizationController::class, 'saveCutoff'])->middleware('permission:sectorization.edit')->name('sectorization.cutoff');
    Route::patch('sectorizacion/pacientes/{patient}', [SectorizationController::class, 'update'])->name('sectorization.update');
    Route::patch('sectorizacion/turno', [SectorizationController::class, 'updateTurn'])->middleware('permission:sectorization.edit')->name('sectorization.turn.update');
    Route::get('reportes/atenciones/exportar', [AttendanceReportController::class, 'export'])->name('reports.attendances.export');
    Route::get('reportes/atenciones', [AttendanceReportController::class, 'index'])->name('reports.attendances.index');
    Route::get('reportes/control-atenciones/exportar', [MonthlyAttendanceReportController::class, 'export'])->name('reports.monthly-attendances.export');
    Route::get('reportes/control-atenciones', [MonthlyAttendanceReportController::class, 'index'])->name('reports.monthly-attendances.index');
    Route::get('auditoria/historias', [AuditController::class, 'histories'])->name('audit.histories');
    Route::get('auditoria/fissal', [AuditController::class, 'fissal'])->name('audit.fissal');
    Route::get('auditoria/consultas', [AuditController::class, 'consultations'])->name('audit.consultations');
    Route::get('auditoria/ktv', [AuditController::class, 'ktv'])->name('audit.ktv');
    Route::get('auditoria/pendientes', [AuditController::class, 'pendingDocuments'])->name('audit.pending-documents');
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::get('/home/export/pdf', [App\Http\Controllers\HomeController::class, 'exportPdf'])->name('home.export.pdf');
    Route::get('/home/export/excel', [App\Http\Controllers\HomeController::class, 'exportExcel'])->name('home.export.excel');
});

Route::middleware(['auth'])->group(function () {
    Route::post('/respaldos/base-de-datos', [DatabaseBackupController::class, 'store'])->name('database-backups.store');
    Route::get('/seleccionar-sede', [SedeSessionController::class, 'select'])->name('sede.select');
    Route::post('/seleccionar-sede', [SedeSessionController::class, 'store'])->name('sede.store');
    Route::get('/mi-perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/mi-perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/mi-perfil/contrasena', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::resource('empresas', EmpresaController::class)->only(['index', 'store', 'update']);
});

Route::middleware(['auth', 'ensure.sede'])->group(function () {
    Route::resource('users', UserController::class);
    Route::resource('sedes', SedeController::class)->only(['index', 'store', 'update']);
    Route::resource('areas-operativas', OperationalAreaController::class)
        ->only(['index', 'store', 'update'])
        ->names('operational-areas');

    Route::get('catalogo', [CatalogController::class, 'index'])->name('catalog.index');
    Route::put('catalogo', [CatalogController::class, 'update'])->name('catalog.update');
    Route::get('fuas/configuracion', [FuaConfigurationController::class, 'edit'])->name('fuas.configuration.edit');
    Route::put('fuas/configuracion', [FuaConfigurationController::class, 'update'])->name('fuas.configuration.update');
    Route::get('configuracion/lotes-hemodialisis', [DialysisSupplyLotController::class, 'index'])->name('dialysis-supply-lots.index');
    Route::post('configuracion/lotes-hemodialisis', [DialysisSupplyLotController::class, 'store'])->name('dialysis-supply-lots.store');
    Route::delete('configuracion/lotes-hemodialisis/{dialysisSupplyLot}', [DialysisSupplyLotController::class, 'destroy'])->name('dialysis-supply-lots.destroy');
    Route::get('fuas', [FuaController::class, 'index'])->name('fuas.index');
    Route::get('impresiones/fuas-hemodialisis', [FuaController::class, 'hemodialysisIndex'])->name('fuas.hemodialysis.index');
    Route::post('impresiones/fuas-hemodialisis/imprimir', [FuaController::class, 'bulkPdf'])->name('fuas.hemodialysis.bulk-pdf');
    Route::put('impresiones/fuas-hemodialisis/responsable', [FuaController::class, 'bulkUpdateResponsible'])->name('fuas.hemodialysis.responsible.bulk-update');
    Route::get('impresiones/fuas-consultas', [FuaController::class, 'nephrologyIndex'])->name('fuas.nephrology.index');
    Route::post('impresiones/fuas-consultas/imprimir', [FuaController::class, 'nephrologyBulkPdf'])->name('fuas.nephrology.bulk-pdf');
    Route::get('impresiones/fuas-multisectoriales', [FuaController::class, 'multisectorialIndex'])->name('fuas.multisectorial.index');
    Route::get('impresiones/subsanacion', [FuaController::class, 'correctionIndex'])->name('fuas.corrections.index');
    Route::get('impresiones/subsanacion/nueva', [FuaController::class, 'correctionCreate'])->name('fuas.corrections.create');
    Route::get('impresiones/subsanacion/buscar', [FuaController::class, 'correctionSearch'])->name('fuas.corrections.search');
    Route::post('impresiones/subsanacion/imprimir-bloque', [FuaController::class, 'correctionBulkPdf'])->name('fuas.corrections.bulk-pdf');
    Route::post('impresiones/subsanacion/{fua}/generar', [FuaController::class, 'generateCorrection'])->name('fuas.corrections.generate');
    Route::put('impresiones/subsanacion/{correction}', [FuaController::class, 'correctionUpdate'])->name('fuas.corrections.update');
    Route::get('impresiones/subsanacion/{correction}/pdf', [FuaController::class, 'correctionPdf'])->name('fuas.corrections.pdf');
    Route::post('impresiones/fuas-multisectoriales/imprimir', [FuaController::class, 'multisectorialBulkPdf'])->name('fuas.multisectorial.bulk-pdf');
    Route::post('fuas/generar-multisectorial', [FuaController::class, 'bulkGenerate'])->name('fuas.multisectorial.generate-bulk');
    Route::post('orders/{order}/fua', [FuaController::class, 'generateForOrder'])->name('fuas.orders.generate');
    Route::post('fuas/{fua}/subsanacion', [FuaController::class, 'storeCorrection'])->name('fuas.corrections.store');
    Route::get('fuas/{fua}/vista-previa', [FuaController::class, 'preview'])->name('fuas.preview');
    Route::put('fuas/{fua}/responsable', [FuaController::class, 'updateResponsible'])->name('fuas.responsible.update');
    Route::get('fuas/{fua}/pdf', [FuaController::class, 'pdf'])->name('fuas.pdf');
    Route::get('catalogo/listado', [CatalogController::class, 'list'])->name('catalog.list');
    Route::get('catalogo/areas/{area}/editar', [CatalogController::class, 'editArea'])->name('catalog.areas.edit');
    Route::put('catalogo/areas/{area}', [CatalogController::class, 'updateArea'])->name('catalog.areas.update');
    Route::get('catalogo/perfiles/{profile}/editar', [CatalogController::class, 'editProfile'])->name('catalog.profiles.edit');
    Route::put('catalogo/perfiles/{profile}', [CatalogController::class, 'updateProfile'])->name('catalog.profiles.update');
    Route::delete('catalogo/perfiles/{profile}', [CatalogController::class, 'destroyProfile'])->name('catalog.profiles.destroy');
    Route::post('catalogo', [CatalogController::class, 'store'])->name('catalog.store');
    Route::get('catalogo-medicamentos', [MedicationCatalogController::class, 'index'])->name('medication-catalog.index');
    Route::put('catalogo-medicamentos', [MedicationCatalogController::class, 'update'])->name('medication-catalog.update');
    Route::get('catalogo-medicamentos/buscar', [MedicationCatalogController::class, 'search'])->name('medication-catalog.search');

    Route::get('laboratory/orders/generated', [LaboratoryOrderController::class, 'generatedOrdersIndex'])->name('laboratory.orders.generated-index');
    Route::get('laboratory/orders/trash', [LaboratoryOrderController::class, 'trashedOrdersIndex'])->name('laboratory.orders.trash-index');
    Route::post('laboratory/orders/{laboratoryOrder}/restore', [LaboratoryOrderController::class, 'restoreTrashedOrder'])->name('laboratory.orders.restore')->middleware('permission:laboratory.results.update');
    Route::get('laboratory/orders/create', [LaboratoryOrderController::class, 'create'])->name('laboratory.orders.create');
    Route::post('laboratory/orders', [LaboratoryOrderController::class, 'store'])->name('laboratory.orders.store');
    Route::post('laboratory/orders/import', [LaboratoryOrderController::class, 'import'])->name('laboratory.orders.import');
    Route::post('laboratory/orders/import/confirm', [LaboratoryOrderController::class, 'confirmLegacyImport'])->name('laboratory.orders.import-confirm');
    Route::get('laboratory/orders/import/template', [LaboratoryOrderController::class, 'downloadImportTemplate'])->name('laboratory.orders.import-template');
    Route::get('laboratory/results', [LaboratoryOrderController::class, 'results'])->name('laboratory.results.index');
    Route::get('laboratory/evolution', [LaboratoryEvolutionController::class, 'index'])->name('laboratory.evolution.index');
    Route::get('laboratory/evolution/export', [LaboratoryEvolutionController::class, 'export'])->name('laboratory.evolution.export');
    Route::get('laboratory/results/export/excel', [LaboratoryOrderController::class, 'export'])->name('laboratory.results.export');
    Route::get('laboratory/results/{laboratoryOrder}', [LaboratoryOrderController::class, 'show'])->name('laboratory.results.show');
    Route::get('laboratory/results/{laboratoryOrder}/pdf', [LaboratoryOrderController::class, 'pdf'])->name('laboratory.results.pdf');
    Route::post('laboratory/results/generate-missing', [LaboratoryOrderController::class, 'bulkGenerateMissingResults'])->name('laboratory.results.bulk-generate-missing')->middleware('permission:laboratory.results.update');
    Route::post('laboratory/results/pdf/bulk', [LaboratoryOrderController::class, 'bulkPdf'])->name('laboratory.results.bulk-pdf');
    Route::patch('laboratory/results/bulk', [LaboratoryOrderController::class, 'bulkUpdate'])->name('laboratory.results.bulk-update');
    Route::delete('laboratory/results/bulk', [LaboratoryOrderController::class, 'bulkDestroyEmpty'])->name('laboratory.results.bulk-destroy-empty')->middleware('permission:laboratory.results.update');
    Route::delete('laboratory/results/empty/by-date', [LaboratoryOrderController::class, 'removeEmptyByDate'])->name('laboratory.results.remove-empty-by-date')->middleware('permission:laboratory.results.update');
    Route::delete('laboratory/results/incomplete/by-date-range', [LaboratoryOrderController::class, 'removeIncompleteByDateRange'])->name('laboratory.results.remove-incomplete-by-date-range')->middleware('permission:laboratory.results.update');
    Route::delete('laboratory/results/duplicates', [LaboratoryOrderController::class, 'removeDuplicates'])->name('laboratory.results.remove-duplicates')->middleware('permission:laboratory.results.update');
    Route::delete('laboratory/results/wrong-sequence', [LaboratoryOrderController::class, 'removeWrongSequence'])->name('laboratory.results.remove-wrong-sequence')->middleware('permission:laboratory.results.update');
    Route::put('laboratory/results/{laboratoryOrder}', [LaboratoryOrderController::class, 'updateResults'])->name('laboratory.results.update');
    Route::post('laboratory/results/{laboratoryOrder}/regenerate-electrolytes', [LaboratoryOrderController::class, 'regenerateElectrolyteResults'])->middleware('permission:laboratory.results.update')->name('laboratory.results.regenerate-electrolytes');
    Route::patch('laboratory/results/{laboratoryOrder}/quick-results', [LaboratoryOrderController::class, 'quickUpdateResults'])->name('laboratory.results.quick-update');
    Route::put('laboratory/profile/digital-seal', [LaboratoryOrderController::class, 'updateDigitalSeal'])
        ->middleware('permission:laboratory.results.update')->name('laboratory.profile.digital-seal.update');
    Route::delete('laboratory/profile/digital-seal', [LaboratoryOrderController::class, 'destroyDigitalSeal'])
        ->middleware('permission:laboratory.results.update')->name('laboratory.profile.digital-seal.destroy');

    Route::post('/users/roles', [UserController::class, 'storeRole'])->name('users.roles.store');
    Route::post('/users/permissions', [UserController::class, 'storePermission'])->name('users.permissions.store');
    Route::post('/users/bulk-permissions', [UserController::class, 'bulkAssignPermissions'])->name('users.bulk-permissions');
    Route::get('/users/permisos/gestion', [UserController::class, 'permissionsManager'])->name('users.permissions-manager');
    Route::post('/users/permisos/usuario', [UserController::class, 'updateUserPermissions'])->name('users.permissions-manager.update-user');
    Route::post('/users/permisos/masivo', [UserController::class, 'bulkUpdatePermissions'])->name('users.permissions-manager.bulk-update');

    Route::get('patients/export/excel', [PatientController::class, 'export'])->name('patients.export')->middleware('permission:patients.view');
    Route::resource('patients', App\Http\Controllers\PatientController::class);
    Route::get('patients/import/template', [PatientController::class, 'downloadImportTemplate'])->name('patients.import-template')->middleware('permission:patients.view');
    Route::post('patients/import', [PatientController::class, 'import'])->name('patients.import')->middleware('permission:patients.create');
    Route::get('historias-iniciales/{initialHistory}/pdf', [InitialClinicalHistoryController::class, 'pdf'])->name('initial-histories.pdf');
    Route::resource('historias-iniciales', InitialClinicalHistoryController::class)->except(['destroy'])->parameters(['historias-iniciales' => 'initialHistory'])->names('initial-histories');
    Route::get('consentimientos/{consent}/pdf', [HemodialysisConsentController::class, 'pdf'])->name('consents.pdf');
    Route::post('consentimientos/pdf/bloque', [HemodialysisConsentController::class, 'bulkPdf'])->name('consents.bulk-pdf');
    Route::resource('consentimientos', HemodialysisConsentController::class)->only(['index', 'create', 'store', 'show'])->parameters(['consentimientos' => 'consent'])->names('consents');
    Route::get('nutricion/{nutrition}/pdf', [NutritionAssessmentController::class, 'pdf'])->name('nutrition.pdf');
    Route::get('nutricion/orden/{order}/crear', [NutritionAssessmentController::class, 'create'])->name('nutrition.create');
    Route::post('nutricion/orden/{order}', [NutritionAssessmentController::class, 'store'])->name('nutrition.store');
    Route::get('nutricion', [NutritionAssessmentController::class, 'index'])->name('nutrition.index');
    Route::get('nutricion/{nutrition}', [NutritionAssessmentController::class, 'show'])->name('nutrition.show');
    Route::get('nutricion/{nutrition}/editar', [NutritionAssessmentController::class, 'edit'])->name('nutrition.edit');
    Route::put('nutricion/{nutrition}', [NutritionAssessmentController::class, 'update'])->name('nutrition.update');
    Route::get('mis', [MisAssessmentController::class, 'index'])->name('mis.index');
    Route::get('mis/nutricion/{nutrition}/crear', [MisAssessmentController::class, 'create'])->name('mis.create');
    Route::post('mis/nutricion/{nutrition}', [MisAssessmentController::class, 'store'])->name('mis.store');
    Route::get('mis/{mis}/pdf', [MisAssessmentController::class, 'pdf'])->name('mis.pdf');
    Route::get('mis/{mis}', [MisAssessmentController::class, 'show'])->name('mis.show');
    Route::get('psicologia/{psychology}/pdf',[PsychologyAssessmentController::class,'pdf'])->name('psychology.pdf');
    Route::get('psicologia/orden/{order}/crear',[PsychologyAssessmentController::class,'create'])->name('psychology.create');
    Route::post('psicologia/orden/{order}',[PsychologyAssessmentController::class,'store'])->name('psychology.store');
    Route::get('psicologia',[PsychologyAssessmentController::class,'index'])->name('psychology.index');
    Route::get('psicologia/{psychology}',[PsychologyAssessmentController::class,'show'])->name('psychology.show');
    Route::get('psicologia/{psychology}/editar',[PsychologyAssessmentController::class,'edit'])->name('psychology.edit');
    Route::put('psicologia/{psychology}',[PsychologyAssessmentController::class,'update'])->name('psychology.update');
    Route::get('eq5d/psicologia/{psychology}/crear',[Eq5dAssessmentController::class,'create'])->name('eq5d.create');
    Route::post('eq5d/psicologia/{psychology}',[Eq5dAssessmentController::class,'store'])->name('eq5d.store');
    Route::get('eq5d/{eq5d}/pdf',[Eq5dAssessmentController::class,'pdf'])->name('eq5d.pdf');
    Route::get('eq5d/{eq5d}',[Eq5dAssessmentController::class,'show'])->name('eq5d.show');
    Route::get('servicio-social/{socialWork}/pdf',[SocialWorkAssessmentController::class,'pdf'])->name('social-work.pdf');
    Route::get('servicio-social/orden/{order}/crear',[SocialWorkAssessmentController::class,'create'])->name('social-work.create');
    Route::post('servicio-social/orden/{order}',[SocialWorkAssessmentController::class,'store'])->name('social-work.store');
    Route::get('servicio-social',[SocialWorkAssessmentController::class,'index'])->name('social-work.index');
    Route::get('servicio-social/{socialWork}',[SocialWorkAssessmentController::class,'show'])->name('social-work.show');
    Route::get('servicio-social/{socialWork}/editar',[SocialWorkAssessmentController::class,'edit'])->name('social-work.edit');
    Route::put('servicio-social/{socialWork}',[SocialWorkAssessmentController::class,'update'])->name('social-work.update');
    Route::get('anexos/enfermeria', [NursingAnnexController::class, 'index'])->name('nursing-annexes.index');
    Route::post('anexos/enfermeria/anexo-12', [NursingAnnexController::class, 'storeCare'])->name('nursing-annexes.care.store');
    Route::get('anexos/enfermeria/anexo-12/{annex}/pdf', [NursingAnnexController::class, 'generatedCarePdf'])->name('nursing-annexes.care.generated-pdf');
    Route::get('anexos/enfermeria/anexo-12/{annex}/excel', [NursingAnnexController::class, 'generatedCareXlsx'])->name('nursing-annexes.care.generated-xlsx');
    Route::post('anexos/enfermeria/{order}/descarte', [NursingAnnexController::class, 'storeDiscard'])->name('nursing-annexes.discards.store');
    Route::get('anexos/enfermeria/descarte/{category}/pdf', [NursingAnnexController::class, 'discardPdf'])->name('nursing-annexes.discards.pdf');
    Route::get('anexos/enfermeria/descarte/{category}/excel', [NursingAnnexController::class, 'discardXlsx'])->name('nursing-annexes.discards.xlsx');
    Route::get('anexos/enfermeria/atenciones/pdf', [NursingAnnexController::class, 'carePdf'])->name('nursing-annexes.care.pdf');
    Route::get('homologacion/pacientes', [RemainingAnnexController::class, 'patientReports'])->name('homologation.patients');
    Route::post('homologacion/pacientes/{patient}/evento', [RemainingAnnexController::class, 'storePatientEvent'])->name('homologation.patient-events.store');
    Route::get('homologacion/acceso-vascular', [RemainingAnnexController::class, 'vascularAccess'])->name('homologation.vascular');
    Route::get('homologacion/tecnica', [RemainingAnnexController::class, 'technical'])->name('homologation.technical');
    Route::post('homologacion/maquinas', [RemainingAnnexController::class, 'storeMachine'])->name('homologation.machines.store');
    Route::post('homologacion/agua', [RemainingAnnexController::class, 'storeWater'])->name('homologation.water.store');
    Route::post('homologacion/desinfeccion', [RemainingAnnexController::class, 'storeDisinfection'])->name('homologation.disinfection.store');
    Route::get('homologacion/epidemiologia', [RemainingAnnexController::class, 'epidemiology'])->name('homologation.epidemiology');
    Route::post('homologacion/epidemiologia', [RemainingAnnexController::class, 'storeEpidemiology'])->name('homologation.epidemiology.store');
    Route::get('homologacion/anexo/{annex}/pdf', [RemainingAnnexController::class, 'pdf'])->name('homologation.pdf');
    Route::get('/patients-search', [App\Http\Controllers\PatientController::class, 'search'])->name('patients.search');
    Route::resource('referrals', App\Http\Controllers\ReferralController::class);
    Route::get('/referrals/{id}/pdf', [App\Http\Controllers\ReferralController::class, 'downloadPdf'])->name('referrals.pdf');
    Route::get('/referrals/{id}/pdf-essalud', [App\Http\Controllers\ReferralController::class, 'downloadPdfEssalud'])->name('referrals.pdf_essalud');
    Route::get('/cie10-search', [App\Http\Controllers\ReferralController::class, 'searchCie10'])->name('referrals.cie10.search');

    Route::get('orders/nephrology/create', [App\Http\Controllers\OrderController::class, 'createNephrology'])->name('orders.nephrology.create');
    Route::post('orders/nephrology', [App\Http\Controllers\OrderController::class, 'storeNephrology'])->name('orders.nephrology.store');
    Route::get('orders/multisectorial', [OrderController::class, 'multisectorialIndex'])->name('orders.multisectorial.index');
    Route::get('orders/multisectorial/create', [OrderController::class, 'createMultisectorial'])->name('orders.multisectorial.create');
    Route::post('orders/multisectorial', [OrderController::class, 'storeMultisectorial'])->name('orders.multisectorial.store');
    Route::post('orders/multisectorial/bulk', [OrderController::class, 'storeMultisectorialBulk'])->name('orders.multisectorial.store-bulk');
    Route::delete('orders/bulk/duplicates', [OrderController::class, 'destroyBulk'])->name('orders.destroy-bulk');
    Route::patch('orders/bulk', [OrderController::class, 'bulkUpdate'])->name('orders.bulk-update');
    Route::resource('orders', App\Http\Controllers\OrderController::class);
    Route::post('orders/store-bulk', [App\Http\Controllers\OrderController::class, 'storeBulk'])
        ->name('orders.store_bulk');
        
    Route::patch('medicals/medications/bulk', [App\Http\Controllers\MedicalController::class, 'bulkUpdateMedications'])
        ->middleware('permission:medicals.edit')
        ->name('medicals.medications.bulk-update');
    Route::patch('medicals/{medical}/medications', [App\Http\Controllers\MedicalController::class, 'updateMedications'])
        ->middleware('permission:medicals.edit')
        ->name('medicals.medications.update');
    Route::get('medicina/configuracion-horarios', [App\Http\Controllers\MedicalController::class, 'editModuleSchedules'])
        ->name('medicals.schedules.edit');
    Route::put('medicina/configuracion-horarios', [App\Http\Controllers\MedicalController::class, 'updateModuleSchedules'])
        ->name('medicals.schedules.update');
    Route::resource('medicals', App\Http\Controllers\MedicalController::class);
    Route::get('consultas/{consultation}/consulta.pdf', [NephrologyConsultationController::class, 'consultationPdf'])->name('consultations.pdf');
    Route::get('consultas/{consultation}/receta.pdf', [NephrologyConsultationController::class, 'prescriptionPdf'])->name('consultations.prescription.pdf');
    Route::post('consultas/imprimir/bloque', [NephrologyConsultationController::class, 'bulkPdf'])->name('consultations.bulk-pdf');
    Route::patch('consultas/fecha/bloque', [NephrologyConsultationController::class, 'updateDates'])->name('consultations.dates.update');
    Route::delete('consultas/duplicados', [NephrologyConsultationController::class, 'destroyDuplicates'])->name('consultations.duplicates.destroy');
    Route::patch('consultas/{consultation}/fecha', [NephrologyConsultationController::class, 'updateDate'])->name('consultations.date.update');
    Route::resource('consultas', NephrologyConsultationController::class)
        ->only(['index', 'edit', 'update'])
        ->parameters(['consultas' => 'consultation'])
        ->names('consultations');
    Route::resource('nurses', NurseController::class);
    Route::get('enfermeria/csrf-token', [NurseController::class, 'csrfToken'])
        ->name('nurses.csrf-token');
    Route::post('enfermeria/modulo-diario', [NurseController::class, 'storeModuleAssignment'])
        ->name('nurses.module-assignment.store');
    Route::get('enfermeria/configuracion-horarios', [NurseController::class, 'editModuleSchedules'])
        ->name('nurses.schedules.edit');
    Route::put('enfermeria/configuracion-horarios', [NurseController::class, 'updateModuleSchedules'])
        ->name('nurses.schedules.update');
    Route::put('enfermeria/{nurse}/reservar-hora', [NurseController::class, 'reserveStartTime'])
        ->name('nurses.start-time.reserve');
    Route::get('/enfermeria/imprimir-bloque/verificar', [NurseController::class, 'checkBulkPrint'])->name('enfermeria.print.bulk.check');
    Route::get('/enfermeria/imprimir-bloque', [NurseController::class, 'printBulk'])->name('enfermeria.print.bulk');
    Route::get('/enfermeria/imprimir/{id}', [NurseController::class, 'printSingle'])->name('enfermeria.print.single');

    Route::get('extra-materials', [ExtraMaterialController::class, 'index'])->name('extra-materials.index');
    Route::post('extra-materials', [ExtraMaterialController::class, 'store'])->name('extra-materials.store');
    Route::delete('extra-materials/{extraMaterial}', [ExtraMaterialController::class, 'destroy'])->name('extra-materials.destroy');
    Route::patch('extra-materials/base/{material}', [ExtraMaterialController::class, 'updateStock'])->name('extra-materials.base.update');
    Route::delete('extra-materials/base/{material}', [ExtraMaterialController::class, 'destroyBaseMaterial'])->name('extra-materials.base.destroy');
    Route::post('extra-materials/base', [ExtraMaterialController::class, 'storeBaseMaterial'])->name('extra-materials.base.store');
    Route::get('extra-materials/report/monthly', [ExtraMaterialController::class, 'monthlyReport'])->name('extra-materials.report.monthly');


    Route::get('almacen/dashboard', [App\Http\Controllers\WarehouseRequestController::class, 'dashboard'])->name('warehouse.dashboard');
    Route::get('almacen/configuracion', [App\Http\Controllers\WarehouseRequestController::class, 'configuration'])->name('warehouse.configuration.edit');
    Route::put('almacen/configuracion', [App\Http\Controllers\WarehouseRequestController::class, 'updateConfiguration'])->name('warehouse.configuration.update');
    Route::get('almacen/solicitudes', [App\Http\Controllers\WarehouseRequestController::class, 'index'])->name('warehouse.requests.index');
    Route::get('almacen/solicitudes-por-area', [App\Http\Controllers\WarehouseRequestController::class, 'byArea'])->name('warehouse.requests.by-area');
    Route::get('almacen/categorias', [App\Http\Controllers\WarehouseRequestController::class, 'categories'])->name('warehouse.categories.index');
    Route::post('almacen/categorias', [App\Http\Controllers\WarehouseRequestController::class, 'storeCategory'])->name('warehouse.categories.store');
    Route::get('almacen/materiales', [App\Http\Controllers\WarehouseRequestController::class, 'materials'])->name('warehouse.materials.index');
    Route::post('almacen/materiales', [App\Http\Controllers\WarehouseRequestController::class, 'storeMaterial'])->name('warehouse.materials.store');
    Route::put('almacen/materiales/{warehouseMaterial}', [App\Http\Controllers\WarehouseRequestController::class, 'updateMaterial'])->name('warehouse.materials.update');
    Route::delete('almacen/materiales/{warehouseMaterial}', [App\Http\Controllers\WarehouseRequestController::class, 'destroyMaterial'])->name('warehouse.materials.destroy');
    Route::get('almacen/ingresos', [App\Http\Controllers\WarehouseRequestController::class, 'entries'])->name('warehouse.entries.index');
    Route::post('almacen/ingresos', [App\Http\Controllers\WarehouseRequestController::class, 'storeEntry'])->name('warehouse.entries.store');
    Route::get('almacen/proveedores', [App\Http\Controllers\WarehouseRequestController::class, 'suppliers'])->name('warehouse.suppliers.index');
    Route::post('almacen/proveedores', [App\Http\Controllers\WarehouseRequestController::class, 'storeSupplier'])->name('warehouse.suppliers.store');
    Route::patch('almacen/materiales/{warehouseMaterial}/consumo', [App\Http\Controllers\WarehouseRequestController::class, 'updateAutomaticConsumption'])->name('warehouse.materials.consumption');
    Route::get('almacen/stocks', [App\Http\Controllers\WarehouseRequestController::class, 'stocks'])->name('warehouse.stocks.index');
    Route::get('almacen/movimientos', [App\Http\Controllers\WarehouseRequestController::class, 'movements'])->name('warehouse.movements.index');
    Route::patch('almacen/stocks/{warehouseStock}', [App\Http\Controllers\WarehouseRequestController::class, 'updateStock'])->name('warehouse.stocks.update');
    Route::get('almacen/alertas/descargar', [App\Http\Controllers\WarehouseRequestController::class, 'downloadAlerts'])->name('warehouse.alerts.download');
    Route::post('almacen/solicitudes', [App\Http\Controllers\WarehouseRequestController::class, 'store'])->name('warehouse.requests.store');
    Route::patch('almacen/solicitudes/{warehouseRequest}/estado', [App\Http\Controllers\WarehouseRequestController::class, 'updateStatus'])->name('warehouse.requests.update-status');
    Route::post('almacen/solicitudes/{warehouseRequest}/despacho', [App\Http\Controllers\WarehouseRequestController::class, 'dispatch'])->name('warehouse.requests.dispatch');
    Route::post('almacen/solicitudes/{warehouseRequest}/recepcion', [App\Http\Controllers\WarehouseRequestController::class, 'receive'])->name('warehouse.requests.receive');
    Route::get('almacen/solicitudes/{warehouseRequest}/imprimir-solicitud', [App\Http\Controllers\WarehouseRequestController::class, 'printRequest'])->name('warehouse.requests.print-request');
    Route::get('almacen/solicitudes/{warehouseRequest}/imprimir-despacho', [App\Http\Controllers\WarehouseRequestController::class, 'printDispatch'])->name('warehouse.requests.print-dispatch');
});
