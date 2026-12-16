<?php
// Rutas de todos los controladores para ser consumidos en la interfaz de usuario y esta cumpla con los procesos esperados

use Illuminate\Support\Facades\Route;

Route::get('test', function () {
    return response()->json(['result' => 'ok'], 200);
})->name('test');


Route::group([
    'middleware' => 'api',
    'prefix' => 'auth'

], function ($router) {
    Route::post('login', [\App\Http\Controllers\JWTAuthController::class, 'login'])->name('login');
    Route::post('logout', [\App\Http\Controllers\JWTAuthController::class, 'logout'])->name('logout');
    Route::post('refresh', [\App\Http\Controllers\JWTAuthController::class, 'refresh'])->name('refresh');
    Route::post('me', [\App\Http\Controllers\JWTAuthController::class, 'me'])->name('me');
});

Route::group([
    'middleware' => ['api', 'auth:api'],

], function ($router) {
    Route::get('links', [\App\Http\Controllers\LinksController::class, 'links']);
    Route::post('links', [\App\Http\Controllers\LinksController::class, 'links']);
    Route::get('processes', [\App\Http\Controllers\ProcessesController::class, 'processes']);
    Route::post('processes', [\App\Http\Controllers\ProcessesController::class, 'processes']);
    Route::get('processesList', [\App\Http\Controllers\ProcessesListController::class, 'processesList']);
    Route::post('processesList', [\App\Http\Controllers\ProcessesListController::class, 'processesList']);
    Route::get('floweringList', [\App\Http\Controllers\FloweringController::class, 'floweringList']);
    // Route::get('/flowering/list', [\App\Http\Controllers\FloweringController::class, 'floweringList']);
    Route::get('/variety/{var}', [\App\Http\Controllers\VarietyController::class, 'getVarietyById']);
    Route::get('/varietyProfile/{var}', [\App\Http\Controllers\VarietyController::class, 'getVarietyProfile'])->where('var', '.*');
    Route::get('/varietyCrossingsHistory/{var}', [\App\Http\Controllers\VarietyController::class, 'getVarietyCrossingsHistory'])->where('var', '.*');
    Route::get('/variety', [\App\Http\Controllers\VarietyController::class, 'getVariety']);
    Route::get('/varietysList', [\App\Http\Controllers\VarietyController::class, 'varietysList']);
    Route::post('/varietys', [\App\Http\Controllers\VarietyController::class, 'store']);
    Route::get('/germoplasmBankList', [\App\Http\Controllers\VarietyController::class, 'germoplasmBankList']);
    Route::get('/historyDatatable', [\App\Http\Controllers\VarietyController::class, 'historyDatatable']);
    Route::get('historyDatatable/{var}/{estado}/{tipo}', [\App\Http\Controllers\VarietyController::class, 'historyDatatable']);
    // Route::get('getParentsRecursion/{var}', [\App\Http\Controllers\VarietyController::class, 'getParentsRecursion']);
    Route::get('getParentsRecursion/{var}/{parents}/{relationship}/{type}', [\App\Http\Controllers\VarietyController::class, 'getParentsRecursion']);
    Route::get('getParentsNivelRecursion/{var}/{parents}/{relationship}/{type}/{nivel}', [\App\Http\Controllers\VarietyController::class, 'getParentsNivelRecursion']);
    Route::get('getParentsLevel/{var}', [\App\Http\Controllers\VarietyController::class, 'getParentsLevel'])->where('var', '.*');
    Route::get('getParents/{var}', [\App\Http\Controllers\VarietyController::class, 'getParents'])->where('var', '.*');

    Route::get('crossingList', [\App\Http\Controllers\CrossingController::class, 'crossingList']);
    Route::get('crossingInitialData', [\App\Http\Controllers\CrossingController::class, 'crossingInitialData']);
    Route::get('listarFlores/{proyectos}/{fechai}/{fechaf}', [\App\Http\Controllers\CrossingController::class, 'listarFlores']);
    Route::get('parametizeWeightedCrossing/{proyecto}/{mega_ambiente}', [\App\Http\Controllers\CrossingController::class, 'parametizeWeightedCrossing']);
    Route::post('modifyFeatures/{caracteristica}/{proyecto}/{nivel}/{ponderado}/{ambiente}/{nuevo}', [\App\Http\Controllers\CrossingController::class, 'modifyFeatures']);
    Route::get('crearOrigenCruzamiento/{id_cruzamiento}', [\App\Http\Controllers\CrossingController::class, 'crearOrigenCruzamiento']);
    Route::get('generateMatrix/{proyectos}/{proyecto}/{testigo}/{ambiente}/{caracter?}', [\App\Http\Controllers\CrossingController::class, 'generateMatrix']);
    Route::get('suggestionCrossings/{proyectos}/{proyecto}/{testigo}/{ambiente}', [\App\Http\Controllers\CrossingController::class, 'suggestionCrossings']);
    Route::get('suggestionCrossingsPerProject/{proyectos}/{proyecto}/{testigo}/{ambiente}/{caracter?}', [\App\Http\Controllers\CrossingController::class, 'suggestionCrossingsPerProject']);
    Route::get('/crossing/programming/change_proyect_flower/{variedad}/{proyecto}/{bolsa}', [\App\Http\Controllers\CrossingController::class, 'enviarFlorAProyecto']);
    Route::post('/crossing/programming/assign_flower_to_project', [\App\Http\Controllers\CrossingController::class, 'assignFlowerToProject']);
    Route::get('/crossing/programming/flores_otros_proyectos', [\App\Http\Controllers\CrossingController::class, 'floresOtrosProyectos']);
    Route::get('/crossing/programming/devolver_flor_bolsa_comun/{variedad}/{proyecto}', [\App\Http\Controllers\CrossingController::class, 'devolverFlorABolsaComun']);
    Route::post('/crossing/programming/return_flower_to_common_bag', [\App\Http\Controllers\CrossingController::class, 'returnFlowerToCommonBag']);
    Route::post('/crossing/programming/vaciar_bolsa_comun', [\App\Http\Controllers\CrossingController::class, 'vaciarBolsaComun']);
    Route::post('/crossing/programming/vaciar_todas_flores', [\App\Http\Controllers\CrossingController::class, 'vaciarTodasLasFlores']);
    Route::get('sugerenciasCruzamientosBolsaComun/{proyectos}/{proyecto}/{testigo}/{ambiente}', [\App\Http\Controllers\CrossingController::class, 'sugerenciasCruzamientosBolsaComun']);
    Route::get('/crossing/programming/send_common_bag/{variedad}', [\App\Http\Controllers\CrossingController::class, 'enviarABolsaComun']);
    Route::get('/crossing/programming/criteria/', [\App\Http\Controllers\CrossingController::class, 'criteriosBancoGermoplasma']);
    Route::get('criteriosBancoGermoplasmaPorVariedad/{variedad}', [\App\Http\Controllers\CrossingController::class, 'criteriosBancoGermoplasmaPorVariedad']);
    Route::get('proyectosConFlores', [\App\Http\Controllers\CrossingController::class, 'proyectosConFlores']);
    Route::post('/crossing/programming/save_crossing', [\App\Http\Controllers\CrossingController::class, 'guardarCruzamiento']);
    Route::post('/crossing/programming/send_free_to_common_bag', [\App\Http\Controllers\CrossingController::class, 'enviarFloresLibresABolsaComun']);
    Route::post('/crossing/programming/manual_send_to_common_bag', [\App\Http\Controllers\CrossingController::class, 'manualSendToCommonBag']);

    Route::get('consultarHistoricoCruzamiento/{madre}/{padres}', [\App\Http\Controllers\CrossingController::class, 'consultarHistoricoCruzamiento']);
    Route::get('/crossing/programming/save_weight/{proyecto?}', [\App\Http\Controllers\CrossingController::class, 'guardarPonderados']);
    Route::get('/crossing/consolidated', [\App\Http\Controllers\CrossingController::class, 'consolidado']);
    Route::get('/crossing/programming/get_by_ponderado/{idPonderado}', [\App\Http\Controllers\CrossingController::class, 'obtenerCruzamientosPorPonderado']);
    Route::get('/crossing/programming/send_mail/{string}', [\App\Http\Controllers\CrossingController::class, 'enviarCorreoPracticos']);
    Route::get('/consolidadoDatatable/{tipo}', [\App\Http\Controllers\CrossingController::class, 'consolidadoDatatable']);
    Route::get('/crossing/upload', [\App\Http\Controllers\CrossingController::class, 'cargarCruzamientos']);
    Route::post('/crossing/upload', [\App\Http\Controllers\CrossingController::class, 'cargarCruzamientosPost']);
    Route::get('/crossing/upload1/{proyecto}/{usuario}/{cruzamiento_id}/{madre}/{padre}/{porcentaje_germinacion}/{gramos}/{plantulas_estimadas}', [\App\Http\Controllers\CrossingController::class, 'cargarCruzamientoMexico']);
    Route::get('/crossing/modify/{id}', [\App\Http\Controllers\CrossingController::class, 'modificarCruzamiento']);
    Route::post('/crossing/modify', [\App\Http\Controllers\CrossingController::class, 'modificarCruzamientoPost']);
    Route::get('/obtenerIdFlorCruzamiento/{a}/{b}/{c}', [\App\Http\Controllers\CrossingController::class, 'obtenerIdFlorCruzamiento']);

    //Experimentos
    Route::get('getSearchParameters', [\App\Http\Controllers\ExperimentosController::class, 'getSearchParameters']);
    Route::get('getAreasProgram/{id_area}', [\App\Http\Controllers\ExperimentosController::class, 'getAreasProgram']);
    Route::get('getProjectsArea/{id_area_trbjo}', [\App\Http\Controllers\ExperimentosController::class, 'getProjectsArea']);
    Route::get('getExperiment/{id_pr}/{srie}/{estdo}', [\App\Http\Controllers\ExperimentosController::class, 'getExperiment']);  
    Route::get('listarExperimentosCreados', [\App\Http\Controllers\ExperimentosController::class, 'listarExperimentosCreados']);  
    Route::get('getCriteriosSeleccion', [\App\Http\Controllers\ExperimentosController::class, 'getCriteriosSeleccion']);   
    Route::post('grabarEncabezado', [\App\Http\Controllers\ExperimentosController::class, 'grabarEncabezado']);  
    Route::get('getTreatmentsSeason/{ano}/{id_dsno_enc}/{min_plantulas}/{plantulas_ttles}', [\App\Http\Controllers\ExperimentosController::class, 'getTreatmentsSeason']);
    Route::get('getTreatmentsExperiments/{id_dsno_enc_f}/{id_dsno_enc_i}', [\App\Http\Controllers\ExperimentosController::class, 'getTreatmentsExperiments']);
    Route::post('addDisenoDetalle/{id_dsno_enc}/{cTestigo}/{nTipoParcela}/{nTotalPlantas}/{arrIds}', [\App\Http\Controllers\ExperimentosController::class, 'addDisenoDetalle']);  
    Route::post('addDisenoDetalles/{id_dsno_enc}/{nTipoParcela}/{cTestigo}/{nTotalPlantas}/{arrIds}', [\App\Http\Controllers\ExperimentosController::class, 'addDisenosDetalles']);  
    Route::post('addDesingsDetails', [\App\Http\Controllers\ExperimentosController::class, 'addDisenosDetalles']);  
    Route::post('addDisenoDetalles', [\App\Http\Controllers\ExperimentosController::class, 'addDisenosDetalles']);  
    Route::post('removeDetalle/{id_dsno_enc}/{arrIds}', [\App\Http\Controllers\ExperimentosController::class, 'removeDetalle']);  
    Route::post('removeDesingsDetails', [\App\Http\Controllers\ExperimentosController::class, 'removeDesingsDetails']);  
    Route::get('getRegistros/{tipo}/{tipo_registro}/{search}/{id_dsno_enc}', [\App\Http\Controllers\ExperimentosController::class, 'getRegistros']);
    Route::post('grabarDiseno', [\App\Http\Controllers\ExperimentosController::class, 'grabarDiseno']);  
    Route::post('grabarDiseno/{id_dsno_enc}/{arrIds?}', [\App\Http\Controllers\ExperimentosController::class, 'grabarDiseno']);  
    Route::post('saveGenericDesign/{id_dsno_enc}', [\App\Http\Controllers\ExperimentosController::class, 'saveGenericDesign']);
    Route::post('generateDesign/{id_dsno_enc}', [\App\Http\Controllers\ExperimentosController::class, 'generateDesign']);
    Route::get('getMapaParcelas/{id_dsno_enc}', [\App\Http\Controllers\ExperimentosController::class, 'getMapaParcelas']);
    Route::get('getMapaParcelasProject/{id_pr}/{srie}/{estdo}', [\App\Http\Controllers\ExperimentosController::class, 'getMapaParcelasProject']);

    //Libro de Campo
    Route::get('getLibroCampo/{id_pr}/{srie}/{estdo}', [\App\Http\Controllers\LibroCampoController::class, 'getLibroCampo']);
    Route::post('crearLibroCampo', [\App\Http\Controllers\LibroCampoController::class, 'crearLibroCampo']);
    Route::post('actualizarValoresLibroCampo', [\App\Http\Controllers\LibroCampoController::class, 'actualizarValoresLibroCampo']);

    // Módulo de Registro de Ensayos
    Route::get('/ensayos/dashboard', [\App\Http\Controllers\EnsayoController::class, 'dashboard'])->name('ensayos.dashboard');
    Route::get('/ensayos', [\App\Http\Controllers\EnsayoController::class, 'index'])->name('ensayos.index');
    Route::get('/ensayos/export', [\App\Http\Controllers\EnsayoController::class, 'export'])->name('ensayos.export');
    Route::post('/ensayos/import', [\App\Http\Controllers\EnsayoController::class, 'store'])->name('ensayos.import');
    Route::post('/ensayos/import/confirm', [\App\Http\Controllers\EnsayoController::class, 'confirmImport'])->name('ensayos.confirm-import');
    Route::patch('/ensayos/{ensayo}', [\App\Http\Controllers\EnsayoController::class, 'update'])->name('ensayos.update');
    Route::get('/ensayos/standardization/preview', [\App\Http\Controllers\EnsayoController::class, 'standardizationPreview'])->name('ensayos.standardization.preview');
    Route::post('/ensayos/standardization/execute', [\App\Http\Controllers\EnsayoController::class, 'standardizationExecute'])->name('ensayos.standardization.execute');

    // Catálogos Maestros
    Route::get('catalogos', [\App\Http\Controllers\CatalogoController::class, 'index'])->name('catalogos.index');
    Route::post('catalogos', [\App\Http\Controllers\CatalogoController::class, 'store'])->name('catalogos.store');
    Route::put('catalogos/{catalogo}', [\App\Http\Controllers\CatalogoController::class, 'update'])->name('catalogos.update');
    Route::delete('catalogos/{catalogo}', [\App\Http\Controllers\CatalogoController::class, 'destroy'])->name('catalogos.destroy');
    Route::post('catalogos/merge', [\App\Http\Controllers\CatalogoController::class, 'merge'])->name('catalogos.merge');

    // Historial & Auditoría
    Route::get('actividades', [\App\Http\Controllers\ActividadController::class, 'index'])->name('actividades.index');

    // Módulo de Mapas y Adjuntos
    Route::get('/ensayos/{ensayo}/adjuntos', [\App\Http\Controllers\AdjuntoController::class, 'index'])->name('adjuntos.index');
    Route::post('/ensayos/{ensayo}/adjuntos', [\App\Http\Controllers\AdjuntoController::class, 'store'])->name('adjuntos.store');
    Route::get('/adjuntos/{adjunto}/download', [\App\Http\Controllers\AdjuntoController::class, 'download'])->name('adjuntos.download');
    Route::delete('/adjuntos/{adjunto}', [\App\Http\Controllers\AdjuntoController::class, 'destroy'])->name('adjuntos.destroy');

    // Módulo Laboratorio - Inventario    
    // Módulo Siembra-Campo: Viveros
        Route::get('siembra-campo/viveros/search-import', [\App\Http\Controllers\ViveroController::class, 'searchForImport']);
    Route::post('siembra-campo/floracion/download-sheets', [\App\Http\Controllers\FloracionImportController::class, 'downloadSheets']);
    Route::post('siembra-campo/floracion/scan-viveros', [\App\Http\Controllers\FloracionImportController::class, 'scanViveros']);
    Route::post('siembra-campo/floracion/quick-create-vivero', [\App\Http\Controllers\FloracionImportController::class, 'quickCreateVivero']);
    Route::post('siembra-campo/floracion/validate-import', [\App\Http\Controllers\FloracionImportController::class, 'validateImport']);
    Route::post('siembra-campo/floracion/execute-import', [\App\Http\Controllers\FloracionImportController::class, 'executeImport']);

    Route::get('siembra-campo/viveros', [\App\Http\Controllers\ViveroController::class, 'index']);

    Route::post('siembra-campo/viveros', [\App\Http\Controllers\ViveroController::class, 'store']);
    Route::get('siembra-campo/viveros/next-corte-consecutivo', [\App\Http\Controllers\ViveroController::class, 'getNextCorteConsecutivo']);
    Route::get('siembra-campo/viveros/next-consecutivos', [\App\Http\Controllers\ViveroController::class, 'getNextConsecutivosGlobal']);
    Route::get('siembra-campo/viveros/{id}/estructura', [\App\Http\Controllers\ViveroController::class, 'getEstructura']);
    Route::get('siembra-campo/viveros/{id}', [\App\Http\Controllers\ViveroController::class, 'show']);
    Route::put('siembra-campo/viveros/{id}', [\App\Http\Controllers\ViveroController::class, 'update']);
    Route::delete('siembra-campo/viveros/{id}', [\App\Http\Controllers\ViveroController::class, 'destroy']);

    Route::post('siembra-campo/viveros/{id}/cosechar', [\App\Http\Controllers\ViveroController::class, 'registrarCosecha']);
    Route::post('siembra-campo/viveros/{id}/marcar-cosechado', [\App\Http\Controllers\ViveroController::class, 'marcarComoCosechado']);
    Route::get('siembra-campo/viveros/{id}/cosechas', [\App\Http\Controllers\ViveroController::class, 'getHistorialCosechas']);
    Route::post('siembra-campo/viveros/{id}/trasladar-lote', [\App\Http\Controllers\ViveroController::class, 'trasladarLote']);

    // Módulo Siembra-Campo: Lotes por Ingenio
    Route::get('siembra-campo/lotes', [\App\Http\Controllers\LoteController::class, 'index']);
    Route::post('siembra-campo/lotes', [\App\Http\Controllers\LoteController::class, 'store']);
    Route::put('siembra-campo/lotes/{id}', [\App\Http\Controllers\LoteController::class, 'update']);
    Route::delete('siembra-campo/lotes/{id}', [\App\Http\Controllers\LoteController::class, 'destroy']);

    // Módulo Siembra-Campo: Vivero Parcelas
    Route::get('siembra-campo/viveros/{id}/parcelas', [\App\Http\Controllers\ViveroParcelaController::class, 'index']);
    Route::post('siembra-campo/viveros/{id}/parcelas', [\App\Http\Controllers\ViveroParcelaController::class, 'store']);
    Route::post('siembra-campo/viveros/{id}/parcelas/import-batch', [\App\Http\Controllers\ViveroParcelaController::class, 'importBatch']);
    Route::delete('siembra-campo/viveros/{vivero_id}/parcelas', [\App\Http\Controllers\ViveroParcelaController::class, 'clearAll']);
    Route::delete('siembra-campo/viveros/{vivero_id}/parcelas/{parcela_id}', [\App\Http\Controllers\ViveroParcelaController::class, 'destroy']);
    Route::put('siembra-campo/viveros/{vivero_id}/parcelas/{parcela_id}', [\App\Http\Controllers\ViveroParcelaController::class, 'update']);

    Route::get('siembra-campo/ingenios', [\App\Http\Controllers\ViveroController::class, 'getIngenios']);
    Route::get('siembra-campo/haciendas/{ingenio}', [\App\Http\Controllers\ViveroController::class, 'getHaciendas']);
    Route::get('siembra-campo/suertes/{hacienda}', [\App\Http\Controllers\ViveroController::class, 'getSuertes']);

    Route::get('siembra-campo/proyectos', [\App\Http\Controllers\ViveroController::class, 'getProyectos']);
    Route::get('siembra-campo/proyectos/{id}/caracteres', [\App\Http\Controllers\ViveroController::class, 'getCaracteresPorProyecto']);
    Route::post('siembra-campo/proyectos/{id}/caracteres', [\App\Http\Controllers\ViveroController::class, 'storeCaracter']);
    
    Route::get('siembra-campo/responsables', [\App\Http\Controllers\ViveroController::class, 'getResponsables']);
    Route::get('siembra-campo/ambientes', [\App\Http\Controllers\ViveroController::class, 'getAmbientes']);

    // Módulo de Administración de Proyectos y Permisos
    Route::get('admin/proyectos', [\App\Http\Controllers\ProjectManagementController::class, 'index']);
    Route::get('admin/proyectos/{id}/detalles', [\App\Http\Controllers\ProjectManagementController::class, 'getDetalleProyecto']);
    Route::get('admin/proyectos/{id}/estabilidad-agronomica', [\App\Http\Controllers\ProjectManagementController::class, 'getEstabilidadAgronomica']);
    Route::get('admin/proyectos/{id}/usuarios', [\App\Http\Controllers\ProjectManagementController::class, 'getUsuariosProyecto']);
    Route::post('admin/proyectos/{id}/usuarios', [\App\Http\Controllers\ProjectManagementController::class, 'assignUsuarioProyecto']);
    Route::delete('admin/proyectos/{id}/usuarios/{usuarioId}', [\App\Http\Controllers\ProjectManagementController::class, 'removeUsuarioProyecto']);
    Route::get('admin/usuarios-disponibles', [\App\Http\Controllers\ProjectManagementController::class, 'getUsuariosDisponibles']);
});
