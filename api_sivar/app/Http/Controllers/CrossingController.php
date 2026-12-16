<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Crossing;
use App\Models\Projects;
use App\Models\PonderadoVM;
use App\Models\Flowering;
use App\Models\PonderadoCruzamiento;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Exception;
use App\Services\CrossingService;
use App\Http\Requests\StoreCruzamientoRequest;

class CrossingController extends Controller
{
    protected $crossingService;

    public function __construct(CrossingService $crossingService)
    {
        $this->crossingService = $crossingService;
    }

    public function generateMatrix(Request $request, $proyectos, $proyecto, $testigo, $ambiente = 'Semiseco', $caracter = null)
    {
        set_time_limit(300);
        ini_set('memory_limit', '1024M');
        \Log::info("Called generateMatrix: proyectos=$proyectos, ambiente=$ambiente, caracter=" . ($caracter ?: 'NULL'));
        return $this->crossingService->generateMatrix($proyectos, $proyecto, $testigo, $ambiente, $caracter);
    }

    public function suggestionCrossings(Request $request, $proyectos, $proyecto, $testigo, $ambiente)
    {
        set_time_limit(300);
        ini_set('memory_limit', '1024M');
        return $this->crossingService->suggestionCrossings($proyectos, $proyecto, $testigo, $ambiente);
    }

    public function sugerenciasCruzamientosBolsaComun(Request $request, $proyectos, $proyecto, $testigo, $ambiente)
    {
        set_time_limit(300);
        ini_set('memory_limit', '1024M');
        return $this->crossingService->sugerenciasCruzamientosBolsaComun($proyectos, $proyecto, $testigo, $ambiente);
    }

    public function suggestionCrossingsPerProject(Request $request, $proyectos, $proyecto, $testigo, $ambiente, $caracter = null)
    {
        set_time_limit(300);
        ini_set('memory_limit', '1024M');
        return $this->crossingService->suggestionCrossingsPerProject($proyectos, $proyecto, $testigo, $ambiente, $caracter);
    }

    public function crossingList(Request $request)
    {
        try {
            $perPage = $request->input('perPage', 10);
            $search = $request->input('search');
            $filtersJson = $request->input('filters');

            $model = $this->crossingService->crossingList($perPage, $search, $filtersJson);

            return response()->json($model);
        } catch (\Exception $ex) {
            return response($ex->getMessage(), 500);
        }
    }

    public function crossingInitialData(Request $request)
    {
        $proyectosConFlores = $this->crossingService->crossingInitialData();
        return response()->json($proyectosConFlores);
    }
    public function listarFlores(Request $request, $proyectos, $fechai, $fechaf)
    {
        $flores = $this->crossingService->listarFlores($proyectos, $fechai, $fechaf);
        return response()->json($flores);
    }

    public function parametizeWeightedCrossing(Request $request, $proyecto, $ambiente)
    {
        $response = $this->crossingService->parametizeWeightedCrossing($proyecto, $ambiente);
        return response()->json($response);
    }

    public function modifyFeatures(Request $request, $car, $proyecto, $nivel, $ponderado, $ambiente, $nuevo)
    {
        $this->crossingService->modifyFeatures($car, $proyecto, $nivel, $ponderado, $ambiente, $nuevo);
        return response()->json(['message' => 'Se modificó correctamente la caracteristica.']);
    }



    public function enviarABolsaComun(Request $request, $variedad)
    {
        $result = $this->crossingService->enviarABolsaComun($variedad);
        
        if ($result['status']) {
            return response()->json(['message' => $result['message']]);
        } else {
            return response()->json(['message' => $result['message']], 404);
        }
    }

    public function enviarFlorAProyecto(Request $request, $variedad, $proyecto, $bolsa)
    {
        $result = $this->crossingService->enviarFlorAProyecto($variedad, $proyecto, $bolsa);

        if ($result['status']) {
            return response()->json(['message' => $result['message']]);
        } else {
            return response()->json(['message' => $result['message']], 404);
        }
    }

    public function assignFlowerToProject(Request $request)
    {
        $result = $this->crossingService->asignarFloresAProyecto($request->all());

        if ($result['status']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, $result['code'] ?? 404);
        }
    }

    public function floresOtrosProyectos(Request $request)
    {
        $proyectoActual = $request->query('proyecto_actual', '');
        $flores = $this->crossingService->floresOtrosProyectos($proyectoActual);
        return response()->json($flores);
    }

    public function devolverFlorABolsaComun(Request $request, $variedad, $proyecto)
    {
        $result = $this->crossingService->devolverFlorABolsaComun($variedad, $proyecto);
        if ($result['status']) {
            return response()->json(['message' => $result['message']]);
        } else {
            return response()->json(['message' => $result['message']], 404);
        }
    }

    public function returnFlowerToCommonBag(Request $request)
    {
        $result = $this->crossingService->devolverFloresABolsaComun($request->all());
        if ($result['status']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, $result['code'] ?? 404);
        }
    }

    public function vaciarBolsaComun(Request $request)
    {
        $user = auth('api')->user();
        if (!$user || !in_array($user->role, ['JEFE', 'ADMIN', 'LIDER'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'No tienes permisos para vaciar la Bolsa Común.'
            ], 403);
        }

        $updated = \Illuminate\Support\Facades\DB::connection('sivar')
            ->table('floracion')
            ->where('bolsa_comun', 1)
            ->where('estado', '0')
            ->update(['bolsa_comun' => 0]);

        return response()->json([
            'status' => true,
            'count' => $updated,
            'message' => $updated > 0
                ? "Se vació la bolsa común ({$updated} flores devueltas a su proyecto)."
                : 'La bolsa común ya se encontraba vacía.'
        ]);
    }

    public function vaciarTodasLasFlores(Request $request)
    {
        $user = auth('api')->user();
        if (!$user || !in_array($user->role, ['JEFE', 'ADMIN', 'LIDER'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'No tienes permisos para vaciar las flores de todos los proyectos.'
            ], 403);
        }

        $updated = \Illuminate\Support\Facades\DB::connection('sivar')
            ->table('floracion')
            ->where('estado', '0')
            ->update(['estado' => '1', 'bolsa_comun' => 0]);

        return response()->json([
            'status' => true,
            'count' => $updated,
            'message' => $updated > 0
                ? "Se vaciaron {$updated} flores disponibles en todos los proyectos."
                : 'No había flores disponibles para vaciar.'
        ]);
    }
    public function criteriosBancoGermoplasma(Request $request)
    {
        $bg = "";

        return response()->json($bg);
    }

    public function criteriosBancoGermoplasmaPorVariedad(Request $request, $variedad)
    {
        $criterios = $this->crossingService->criteriosBancoGermoplasmaPorVariedad($variedad);
        return response()->json(['criterios' => $criterios]);
    }

    public function proyectosConFlores(Request $request)
    {
        $term = trim($request->q);
        $modelName = trim($request->model);
        $id = $request->id;
        $text = $request->text;

        $formattedTags = $this->crossingService->proyectosConFlores($modelName, $term, $id, $text);

        if ($formattedTags === null) {
            return response()->json(['error' => 'Model not found.'], 404);
        }

        return response()->json($formattedTags);
    }


    public function guardarCruzamiento(Request $request, $madre = null, $padres = null, $observaciones = null, $idPonderado = null, $proyectos = null, $autofecundado = null)
    {
        set_time_limit(180);
        $crossings = $request->input('crossings');

        $usuario = auth('api')->user();
        if (!$usuario) {
            $usuario = \App\Models\User::first();
        }

        if (is_array($crossings)) {
            try {
                DB::connection('sivar')->beginTransaction();

                $crossingsToInsert = [];
                $usedIdsInBatch = [];

                foreach ($crossings as $cData) {
                    $madreVal = $cData['madre'] ?? '';
                    $padresVal = $cData['padres'] ?? '';
                    $obsVal = $cData['observaciones'] ?? 'Programacion de Cruzamientos';
                    if (!empty($cData['emasculado']) && $cData['emasculado'] == true) {
                        $obsVal = "[EMASCULAR MADRE] " . $obsVal;
                    }
                    $idPondVal = $cData['id_ponderados'] ?? $request->input('id_ponderados') ?? $request->input('id_ponderado');
                    $autoVal = $cData['autofecundado'] ?? 0;
                    $cantMadre = isset($cData['flores_madre']) ? max(1, (int)$cData['flores_madre']) : 1;
                    $cantPadre = isset($cData['flores_padre']) ? max(1, (int)$cData['flores_padre']) : 1;

                    $parsedMadre = CrossingService::parseFlorToken((string) $madreVal);
                    $varMadre = $parsedMadre['vrdad'];
                    $projMadreRaw = $parsedMadre['id_pr'];
                    $caracterMadre = $parsedMadre['id_crcter'];
                    $idPrMadre = $this->resolveProjectId($projMadreRaw) ?? ((isset($projMadreRaw) && is_numeric($projMadreRaw) && trim((string)$projMadreRaw) !== '') ? (int)$projMadreRaw : null);

                    $padre = explode(",", $padresVal);
                    $firstPadreItem = trim($padre[0] ?? '');
                    $firstPadreVar = $firstPadreItem !== '' ? CrossingService::parseFlorToken($firstPadreItem)['vrdad'] : '';
                    $isSelfing = ($autoVal == 1) || ($varMadre !== '' && $varMadre === $firstPadreVar);

                    // Regla biológica: la autofecundación de machos no consume panojas del inventario ni se duplica
                    if ($isSelfing) {
                        $idFlrMadre = null;
                        if (stripos($obsVal, '[AUTOFECUNDACIÓN]') === false) {
                            $obsVal = "[AUTOFECUNDACIÓN] " . $obsVal;
                        }
                    } else {
                        $madreFlowerIds = $this->obtenerYDesactivarFlores($varMadre, $projMadreRaw, $caracterMadre, $cantMadre, $usedIdsInBatch);
                        $idFlrMadre = !empty($madreFlowerIds) ? $madreFlowerIds[0] : null;
                    }

                    $crossingRecord = [
                        "pias de procedencia" => "Colombia",
                        "Sitio de cruzamiento" => "CNC",
                        "Estacion_Experimental" => "EESA",
                        "vrdad_mdre" => $varMadre,
                        "id_pr_mdre" => $idPrMadre,
                        "usuario_creacion" => $usuario ? $usuario->id_usrio : null,
                        "obsrvcnes" => $obsVal,
                        "fcha_crzmnto" => now(),
                        "proyecto" => $projMadreRaw,
                        "id_ponderados" => $idPondVal,
                        "grpo_crzmnto_mdre" => $caracterMadre,
                        "id_flrcion_mdre" => $idFlrMadre,
                    ];

                    $caracter_padre = "";
                    for ($i = 1; $i <= count($padre); $i++) {
                        $pItem = trim($padre[$i - 1]);
                        if ($pItem !== "") {
                            $parsedPadre = CrossingService::parseFlorToken($pItem);
                            $varPadre = $parsedPadre['vrdad'];
                            $projPadreRaw = $parsedPadre['id_pr'];
                            $carPadre = $parsedPadre['id_crcter'];
                            if ($carPadre !== null) {
                                $caracter_padre = $caracter_padre . "," . $carPadre;
                            }

                            $idPrPadre = $this->resolveProjectId($projPadreRaw) ?? ((isset($projPadreRaw) && is_numeric($projPadreRaw) && trim((string)$projPadreRaw) !== '') ? (int)$projPadreRaw : null);

                            if ($isSelfing) {
                                $idFlrPadre = null;
                            } else {
                                $padreFlowerIds = $this->obtenerYDesactivarFlores($varPadre, $projPadreRaw, $carPadre, $cantPadre, $usedIdsInBatch);
                                $idFlrPadre = !empty($padreFlowerIds) ? $padreFlowerIds[0] : null;
                            }

                            $caracteristica = "vrdad_pdre" . $i;
                            $origen = "id_pr_pdre" . $i;
                            $id_flrcion_col = "id_flrcion_pdre" . $i;

                            $crossingRecord[$caracteristica] = $varPadre;
                            $crossingRecord[$origen] = $idPrPadre;
                            $crossingRecord["grpo_crzmnto_pdre"] = ltrim($caracter_padre, ',');
                            $crossingRecord[$id_flrcion_col] = $idFlrPadre;
                        }
                    }
                    $crossingsToInsert[] = $crossingRecord;
                }

                // Insertar fila por fila dentro de la transacción para soportar distinta cantidad de padres/columnas en el mismo lote
                foreach ($crossingsToInsert as $record) {
                    DB::connection('sivar')->table('cruzamientos')->insert($record);
                }

                DB::connection('sivar')->commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Todos los cruzamientos se guardaron correctamente en lote y las flores fueron descontadas.'
                ]);
            } catch (\Throwable $ex) {
                if (DB::connection('sivar')->transactionLevel() > 0) {
                    DB::connection('sivar')->rollBack();
                }
                \Log::error("Error en guardarCruzamiento: " . $ex->getMessage(), [
                    'exception' => $ex,
                    'crossings' => $crossings
                ]);
                return response()->json([
                    'error' => 'Error al guardar los cruzamientos. Revise los logs del servidor para más detalles.'
                ], 500);
            }
        }

        $madre = $madre ?? $request->input('madre');
        $padres = $padres ?? $request->input('padres');
        $observaciones = $observaciones ?? $request->input('observaciones');
        $idPonderado = $idPonderado ?? $request->input('id_ponderados') ?? $request->input('id_ponderado');
        $proyectos = $proyectos ?? $request->input('proyectos');
        $autofecundado = $autofecundado ?? $request->input('autofecundado');

        $parsedMadre = CrossingService::parseFlorToken((string) $madre);
        $varMadre = $parsedMadre['vrdad'];
        $projMadreRaw = $parsedMadre['id_pr'];
        $caracterMadre = $parsedMadre['id_crcter'];
        $idPrMadre = $this->resolveProjectId($projMadreRaw) ?? ((isset($projMadreRaw) && is_numeric($projMadreRaw) && trim((string)$projMadreRaw) !== '') ? (int)$projMadreRaw : null);

        $padre = explode(",", (string)$padres);
        $firstPadreSingle = trim($padre[0] ?? '');
        $firstPadreSingleVar = $firstPadreSingle !== '' ? CrossingService::parseFlorToken($firstPadreSingle)['vrdad'] : '';
        $isSelfingSingle = ($autofecundado == 1) || ($varMadre !== '' && $varMadre === $firstPadreSingleVar);

        if ($isSelfingSingle && stripos((string)$observaciones, '[AUTOFECUNDACIÓN]') === false) {
            $observaciones = trim("[AUTOFECUNDACIÓN] " . (string)$observaciones);
        }

        // Crea un nuevo objeto Crossing
        $cruzamiento = new Crossing;
        $cruzamiento->{"pias de procedencia"} = "Colombia";
        $cruzamiento->{"Sitio de cruzamiento"} = "CNC";
        $cruzamiento->{"Estacion_Experimental"} = "EESA";
        $cruzamiento->vrdad_mdre = $varMadre;
        $cruzamiento->id_pr_mdre = $idPrMadre;
        $cruzamiento->usuario_creacion = $usuario ? $usuario->id_usrio : null;
        $cruzamiento->obsrvcnes = $observaciones;
        $cruzamiento->fcha_crzmnto = now();
        $cruzamiento->proyecto = $projMadreRaw;
        $cruzamiento->id_ponderados = $idPonderado;
        $cruzamiento->grpo_crzmnto_mdre = $caracterMadre;

        // La autofecundación no descuenta panojas del inventario
        $cruzamiento->id_flrcion_mdre = $isSelfingSingle
            ? null
            : $this->obtenerIdFlorCruzamiento($projMadreRaw, $varMadre, $caracterMadre);

        $caracter_padre = "";
        for ($i = 1; $i <= count($padre); $i++) {
            $pItem = trim($padre[$i - 1]);
            if ($pItem !== "") {
                $parsedPadre = CrossingService::parseFlorToken($pItem);
                $varPadre = $parsedPadre['vrdad'];
                $projPadreRaw = $parsedPadre['id_pr'];
                $carPadre = $parsedPadre['id_crcter'];
                if ($carPadre !== null) {
                    $caracter_padre = $caracter_padre . "," . $carPadre;
                }

                $idPrPadre = $this->resolveProjectId($projPadreRaw) ?? ((isset($projPadreRaw) && is_numeric($projPadreRaw) && trim((string)$projPadreRaw) !== '') ? (int)$projPadreRaw : null);

                $caracteristica = "vrdad_pdre" . $i;
                $origen = "id_pr_pdre" . $i;
                $col_id_flr = "id_flrcion_pdre" . $i;
                $cruzamiento->$caracteristica = $varPadre;
                $cruzamiento->$origen = $idPrPadre;
                $cruzamiento->grpo_crzmnto_pdre = ltrim($caracter_padre, ',');
                $cruzamiento->$col_id_flr = $isSelfingSingle
                    ? null
                    : $this->obtenerIdFlorCruzamiento($projPadreRaw, $varPadre, $carPadre);
            }
        }
        $cruzamiento->save();

        return response()->json([
            'success' => true,
            'message' => 'Cruzamiento guardado con éxito'
        ]);
    }

    private function resolveProjectId($proyecto): ?int
    {
        if ($proyecto === null) {
            return null;
        }
        $raw = trim((string)$proyecto);
        if ($raw === '' || strtolower($raw) === 'null' || strtolower($raw) === 'undefined' || strtolower($raw) === 'general') {
            return null;
        }

        // 1. Buscar primero por cd_cntble exacto (códigos como '010120' empiezan en 0 y son < 100000 como entero)
        $byCode = DB::connection('sivar')
            ->table('remote_pg_sipro')
            ->whereRaw('TRIM(CAST(cd_cntble AS TEXT)) = ?', [$raw])
            ->value('id_prycto');
        if ($byCode !== null) {
            return (int)$byCode;
        }

        // 2. Si no coincidió con ningún cd_cntble y es numérico entero, buscar por id_prycto
        if (ctype_digit($raw)) {
            $byId = DB::connection('sivar')
                ->table('remote_pg_sipro')
                ->where('id_prycto', (int)$raw)
                ->value('id_prycto');
            if ($byId !== null) {
                return (int)$byId;
            }
        }

        return null;
    }

    private function obtenerYDesactivarFlores($vrdad, $proyecto = null, $caracter = null, $cantidad = 1, &$usedIdsInBatch = [])
    {
        if ($cantidad <= 0) {
            return [];
        }

        if ($proyecto === 'null' || $proyecto === 'undefined' || trim((string)$proyecto) === '') {
            $proyecto = null;
        }
        if ($caracter === 'null' || $caracter === 'undefined' || trim((string)$caracter) === '') {
            $caracter = null;
        }

        $idPrycto = $this->resolveProjectId($proyecto);

        $fechai = Carbon::yesterday()->format('Y-m-d');
        $fechaf = Carbon::today()->format('Y-m-d');

        $query = DB::connection('sivar')
            ->table('floracion')
            ->where('vrdad', $vrdad)
            ->where('estado', '0')
            ->whereBetween('fcha', [$fechai, $fechaf])
            ->orderBy('bolsa_comun', 'asc')
            ->orderBy('fcha', 'desc')
            ->orderBy('id_flrcion', 'desc');

        if (!empty($usedIdsInBatch)) {
            $query->whereNotIn('id_flrcion', $usedIdsInBatch);
        }

        // Las flores de un proyecto tienen bolsa_comun = 0 (las asignadas desde Bolsa Común ya se transfirieron con bolsa_comun = 0)
        $candQuery = clone $query;
        if ($idPrycto) {
            $candQuery->where('id_pr', $idPrycto)->where('bolsa_comun', 0);
        }
        if ($caracter !== null && is_numeric($caracter)) {
            $candQuery->where('id_crcter', (int)$caracter);
        }

        $floresEncontradas = $candQuery->limit($cantidad)->get();

        if ($floresEncontradas->count() < $cantidad && $caracter !== null) {
            $candQuery2 = clone $query;
            if ($idPrycto) {
                $candQuery2->where('id_pr', $idPrycto)->where('bolsa_comun', 0);
            }
            $existingFound = $floresEncontradas->pluck('id_flrcion')->toArray();
            if (!empty($existingFound)) {
                $candQuery2->whereNotIn('id_flrcion', array_merge($usedIdsInBatch, $existingFound));
            }
            $faltantes = $cantidad - $floresEncontradas->count();
            $moreFlores = $candQuery2->limit($faltantes)->get();
            $floresEncontradas = $floresEncontradas->merge($moreFlores);
        }

        // Solo buscar sin filtro de proyecto si no se especificó proyecto (evita tomar flores privadas de otros proyectos)
        if (!$idPrycto && $floresEncontradas->count() < $cantidad) {
            $existingFound = $floresEncontradas->pluck('id_flrcion')->toArray();
            $candQuery3 = clone $query;
            if (!empty($existingFound)) {
                $candQuery3->whereNotIn('id_flrcion', array_merge($usedIdsInBatch, $existingFound));
            }
            $faltantes = $cantidad - $floresEncontradas->count();
            $moreFlores = $candQuery3->limit($faltantes)->get();
            $floresEncontradas = $floresEncontradas->merge($moreFlores);
        }

        $selectedIds = $floresEncontradas->pluck('id_flrcion')->toArray();

        if (!empty($selectedIds)) {
            DB::connection('sivar')
                ->table('floracion')
                ->whereIn('id_flrcion', $selectedIds)
                ->update(['estado' => '1']);

            foreach ($selectedIds as $id) {
                $usedIdsInBatch[] = $id;
            }
        }

        return $selectedIds;
    }

    public function obtenerIdFlorCruzamiento($proyecto, $vrdad, $caracter)
    {
        $usedIds = [];
        $ids = $this->obtenerYDesactivarFlores($vrdad, $proyecto, $caracter, 1, $usedIds);
        return !empty($ids) ? $ids[0] : null;
    }
    public function guardarPonderados(Request $request, $proyecto = null)
    {
        $proyecto = ($proyecto && trim($proyecto) !== '') ? trim($proyecto) : '010105';
        $ambiente = $request->query('ambiente');
        $ambiente = ($ambiente && trim($ambiente) !== '') ? trim($ambiente) : null;
        $proyectoEtiqueta = $request->query('proyecto_etiqueta');
        $proyectoEtiqueta = ($proyectoEtiqueta && trim($proyectoEtiqueta) !== '') ? trim($proyectoEtiqueta) : $proyecto;

        $idPonderado = Carbon::now()->toDateTimeString() . "++" . $proyectoEtiqueta;

        $ponderados = collect();
        if ($ambiente) {
            $hasAmbRows = DB::connection('sivar')
                ->table('ponderados_valor_merito')
                ->where('id_proyecto', $proyecto)
                ->where('ambiente', $ambiente)
                ->exists();

            if ($hasAmbRows) {
                $ponderados = DB::connection('sivar')
                    ->table('caracteristicas_valor_merito')
                    ->leftJoin('ponderados_valor_merito', function ($join) use ($proyecto, $ambiente) {
                        $join->on('ponderados_valor_merito.id_caracteristica', '=', 'caracteristicas_valor_merito.id_caracteristica')
                            ->where('ponderados_valor_merito.id_proyecto', $proyecto)
                            ->where('ponderados_valor_merito.ambiente', $ambiente);
                    })
                    ->select('ponderados_valor_merito.*', 'caracteristicas_valor_merito.nombre', 'caracteristicas_valor_merito.id_caracteristica')
                    ->get();
            }
        }

        if ($ponderados->isEmpty()) {
            $ponderados = DB::connection('sivar')
                ->table('caracteristicas_valor_merito')
                ->leftJoin('ponderados_valor_merito', function ($join) use ($proyecto) {
                    $join->on('ponderados_valor_merito.id_caracteristica', '=', 'caracteristicas_valor_merito.id_caracteristica')
                        ->where('ponderados_valor_merito.id_proyecto', $proyecto);
                })
                ->select('ponderados_valor_merito.*', 'caracteristicas_valor_merito.nombre', 'caracteristicas_valor_merito.id_caracteristica')
                ->get();
        }

        $procesados = [];
        foreach ($ponderados as $ponderado) {
            if (in_array($ponderado->id_caracteristica, $procesados)) {
                continue;
            }
            $procesados[] = $ponderado->id_caracteristica;

            $nuevoPonderado = new PonderadoCruzamiento();
            $nuevoPonderado->id_ponderado = $idPonderado;
            $nuevoPonderado->id_caracteristica = $ponderado->id_caracteristica;
            $nuevoPonderado->nivel = $ponderado->nivel;
            $nuevoPonderado->ponderado = $ponderado->ponderado;
            $nuevoPonderado->save();
        }

        return $idPonderado;
    }
    public function obtenerCruzamientosPorPonderado($idPonderado)
    {
        $cruzamientos = DB::connection('sivar')
            ->table('cruzamientos')
            ->leftJoin('floracion as f_mdre', 'cruzamientos.id_flrcion_mdre', '=', 'f_mdre.id_flrcion')
            ->leftJoin('floracion as f_pdre', 'cruzamientos.id_flrcion_pdre1', '=', 'f_pdre.id_flrcion')
            ->where('cruzamientos.id_ponderados', $idPonderado)
            ->select(
                'cruzamientos.*',
                'f_mdre.vivero as mdre_vivero', 'f_mdre.lte as mdre_lte', 'f_mdre.prcla as mdre_prcla', 'f_mdre.polen as mdre_polen', 'f_mdre.grpo as mdre_origen', 'f_mdre.fcha as mdre_fecha_flor',
                'f_pdre.vivero as pdre_vivero', 'f_pdre.lte as pdre_lte', 'f_pdre.prcla as pdre_prcla', 'f_pdre.polen as pdre_polen', 'f_pdre.grpo as pdre_origen', 'f_pdre.fcha as pdre_fecha_flor'
            )
            ->get();
        return response()->json($cruzamientos);
    }
    
    public function consolidado(Request $request)
    {
        $primerDiaDelAno = Carbon::parse('first day of January');

        $cruzamientos = Crossing::where('fcha_crzmnto', '>', $primerDiaDelAno)
            ->orderBy('vrdad_mdre')
            ->orderBy('vrdad_pdre1')
            ->orderByDesc('vrdad_pdre2')
            ->get();

        $consolidadoData = [];

        foreach ($cruzamientos as $cruzamiento) {
            $usuario = User::where('id_usrio', $cruzamiento->usuario_creacion)->first();
            $origen = $this->crearOrigenCruzamiento($cruzamiento->id_crzmnto);

            $consolidadoData[] = [
                'id_crzmnto' => $cruzamiento->id_crzmnto,
                'vrdad_mdre' => $cruzamiento->vrdad_mdre,
                'usuario' => $usuario ? $usuario->nmbre : 'N/A',
                'origen' => $origen,
                // Agrega otros campos según tus necesidades
            ];
        }

        return response()->json(['consolidado' => $consolidadoData]);
    }
    // public function crearOrigenCruzamiento($id_cruzamiento)
    // {
    //     $cruzamiento = Crossing::where('id_crzmnto', $id_cruzamiento)->first();
    //     $origen = '';

    //     if ($cruzamiento) {
    //         $florMadre = Flowering::where('id_flrcion', $cruzamiento->id_pr_mdre)->first();
    //         if ($florMadre) {
    //             $origen = "CN" . $florMadre->vivero . "-" . $florMadre->prcla . " x ";
    //             for ($i = 1; $i <= 15; $i++) {
    //                 $origenPadre = "id_pr_pdre" . $i;
    //                 if ($cruzamiento->$origenPadre != null && $cruzamiento->$origenPadre != "") {
    //                     $florPadre = Flowering::where('id_flrcion', $cruzamiento->$origenPadre)->first();
    //                     $origen .= "CN" . $florPadre->vivero . "-" . $florPadre->prcla . " x ";
    //                 }
    //             }
    //             $origen = substr($origen, 0, -3);
    //         }
    //     }

    //     return $origen;
    // }
    public function crearOrigenCruzamiento($id_cruzamiento)
    {
        // Obtener el registro de cruzamiento por ID
        $cruzamiento = Crossing::where('id_crzmnto', $id_cruzamiento)->first();

        if (!$cruzamiento) {
            return "--";
        }

        // Obtener el registro de la flor madre usando id_flrcion_mdre
        $florMadre = $cruzamiento->id_flrcion_mdre
            ? Flowering::where('id_flrcion', $cruzamiento->id_flrcion_mdre)->first()
            : null;
        if (!$florMadre) {
            return "--";
        }

        // Inicializar el origen con la información de la madre
        $origen = "CN" . $florMadre->vivero . "-" . $florMadre->prcla;

        // Agregar la información de los padres en un loop usando id_flrcion_pdre{i}
        $padresExistentes = false;
        for ($i = 1; $i <= 15; $i++) {
            $origenPadre = "id_flrcion_pdre" . $i;

            // Verificar si el padre actual tiene un valor asignado
            if (!empty($cruzamiento->$origenPadre)) {
                $florPadre = Flowering::where('id_flrcion', $cruzamiento->$origenPadre)->first();

                // Añadir la información del padre si existe en la base de datos
                if ($florPadre) {
                    $origen .= " x CN" . $florPadre->vivero . "-" . $florPadre->prcla;
                    $padresExistentes = true;
                }
            }
        }

        // Si no existen padres registrados, retorna "--"
        return $padresExistentes ? $origen : "--";
    }


    public function consultarHistoricoCruzamiento(Request $request, $madre, $padres)
    {
        $padre = explode(",", $padres);
        $anoActual = date('2019-01-01');
        $result = [];

        // Cruzamiento múltiple === más de un padre
        if (sizeof($padre) > 1) {
            $cruzamientos = DB::connection('sivar')->table('cruzamientos')
                ->where('vrdad_mdre', "=", $madre)
                ->whereNotNull('vrdad_pdre1')
                ->whereNotNull('vrdad_pdre2')
                ->whereIn('vrdad_pdre1', $padre)
                ->whereIn('vrdad_pdre2', $padre)
                ->where('fcha_crzmnto', '>=', $anoActual)
                ->count();

            $result['numero'] = $cruzamientos;
        }
        // Cruzamiento simple === un solo padre
        else {
            $cruzamientos = DB::connection('sivar')->table('cruzamientos')
                ->where('vrdad_mdre', "=", $madre)
                ->where('vrdad_pdre1', "=", $padre[0])
                ->where('fcha_crzmnto', '>=', $anoActual)
                ->count();

            $result['numero'] = $cruzamientos;
        }

        return response()->json($result);
    }
    public function enviarCorreoPracticos(Request $request, $stringMadrePadre)
    {
        $usuario = $request->user();
        $cruzamientos = explode("$$$", $stringMadrePadre);
        $nuevosCruzamientos = [];

        foreach ($cruzamientos as $key => $cruzamiento) {
            if ($cruzamiento != "") {
                $c = explode("+++", $cruzamiento);
                $parsedMadre = CrossingService::parseFlorToken($c[0] ?? '');
                $variedadMadre = $parsedMadre['vrdad'];
                $proyectoMadre = $this->resolveProjectId($parsedMadre['id_pr']);
                $variedadMadreProyecto = $proyectoMadre ? DB::connection('sivar')->table('remote_pg_sipro')
                    ->where('id_prycto', "=", $proyectoMadre)->select('nm_prycto')->first() : null;
                $carMadreToken = $parsedMadre['id_crcter'];
                $variedadMadreCaracter = ($carMadreToken !== null && ctype_digit((string)$carMadreToken))
                    ? (DB::connection('sivar')->table('caracteres')->where('id_crcter', (int)$carMadreToken)->value('nmbre_crcter')
                        ?? DB::connection('sivar')->table('proyecto_caracteres')->where('id', (int)$carMadreToken)->value('nombre'))
                    : null;

                $nomProyMadre = $variedadMadreProyecto->nm_prycto ?? 'N/A';
                $nomCarMadre = $variedadMadreCaracter ?? 'N/A';
                $nuevoCruzamiento = $variedadMadre . "_" . $nomProyMadre . "_" . $nomCarMadre . "+++";

                $padres = explode(",", $c[1] ?? '');
                foreach ($padres as $k => $p) {
                    if ($p != "") {
                        $parsedPadre = CrossingService::parseFlorToken($p);
                        $variedadPadre = $parsedPadre['vrdad'];
                        $proyectoPadre = $this->resolveProjectId($parsedPadre['id_pr']);
                        $variedadPadreProyecto = $proyectoPadre ? DB::connection('sivar')->table('remote_pg_sipro')
                            ->where('id_prycto', "=", $proyectoPadre)->select('nm_prycto')->first() : null;
                        $carPadreToken = $parsedPadre['id_crcter'];
                        $variedadPadreCaracter = ($carPadreToken !== null && ctype_digit((string)$carPadreToken))
                            ? (DB::connection('sivar')->table('caracteres')->where('id_crcter', (int)$carPadreToken)->value('nmbre_crcter')
                                ?? DB::connection('sivar')->table('proyecto_caracteres')->where('id', (int)$carPadreToken)->value('nombre'))
                            : null;

                        $nomProyPadre = $variedadPadreProyecto->nm_prycto ?? 'N/A';
                        $nomCarPadre = $variedadPadreCaracter ?? 'N/A';
                        $nuevoCruzamiento .= "" . $variedadPadre . "_" . $nomProyPadre . "_" . $nomCarPadre . ",";
                    }
                }

                $nuevoCruzamiento .= "+++1+++" . ($c[3] ?? '');
                $nuevosCruzamientos[] = $nuevoCruzamiento;
            }
        }
        $correoData = [
            'usuario' => $usuario,
            'cruzamientos' => $nuevosCruzamientos,
        ];

        if (class_exists(\App\Mail\ProgramacionCruzamientos::class)) {
            $destinatario = config('mail.crossings_recipient', env('MAIL_CROSSINGS_TO', 'lfbedoya@cenicana.org'));
            Mail::to($destinatario)->send(new \App\Mail\ProgramacionCruzamientos($correoData));
        } else {
            \Log::warning('Mailable App\\Mail\\ProgramacionCruzamientos no encontrado; correo omitido.');
        }

        return response()->json(['message' => 'Datos de cruzamientos procesados correctamente', 'cruzamientos' => $nuevosCruzamientos]);
    }

    public function consolidadoDatatable(Request $request, $tipo)
    {
        $anoactual = date('Y');
        $contador = 0;
        $contador_id = 0;
        $pais = "pias de procedencia";
        $sitio = "Sitio de cruzamiento";
        $estacion = "Estacion_Experimental";
        $cruzamientos = [];

        if ($tipo == 1) {
            $cruzamientos = Crossing::where('fcha_crzmnto', '>', '2018-01-01')
                ->whereNull('vrdad_pdre2')
                ->whereRaw('vrdad_mdre != vrdad_pdre1')
                ->get();
        } elseif ($tipo == 2) {
            $cruzamientos = Crossing::where('fcha_crzmnto', '>', '2018-01-01')
                ->whereNotNull('vrdad_pdre2')
                ->get();
        } elseif ($tipo == 3) {
            $cruzamientos = Crossing::where('fcha_crzmnto', '>', '2018-01-01')
                ->whereRaw('vrdad_mdre = vrdad_pdre1')
                ->get();
        }

        $result = [];

        foreach ($cruzamientos as $key => $cruzamiento) {
            // $usuario = 'App\Models\User'::where('id_usuario', '=', $cruzamiento->usuario_creacion)->first();
            // $cruzamiento->usuario = $usuario->nombre_usuario;
            $cruzamiento->origen = $this->crearOrigenCruzamiento($cruzamiento->id_crzmnto);

            $contador++;
            $contador_id++;

            if ($tipo == 1) {
                $cruzamiento->id_cruzamiento = $contador . '' . $cruzamiento->$sitio . '' . $anoactual;
                $cruzamiento->pedigree = "(" . $cruzamiento->vrdad_mdre . " x " . $cruzamiento->vrdad_pdre1 . ") HC" . $contador_id;
            } elseif ($tipo == 2) {
                $cruzamiento->id_cruzamiento = $contador . '' . $cruzamiento->$sitio . '' . $anoactual;
                $cruzamiento->pedigree = "(" . $cruzamiento->vrdad_mdre . " x ?) HM" . $contador_id;
            } elseif ($tipo == 3) {
                $cruzamiento->id_cruzamiento = $contador . '' . $cruzamiento->$sitio . '' . $anoactual;
                $cruzamiento->pedigree = "(" . $cruzamiento->vrdad_mdre . " x " . $cruzamiento->vrdad_pdre1 . ") AUTO" . $contador_id;
            }

            $result[] = $cruzamiento;
        }

        return response()->json($result);
    }

    public function cargarCruzamientos(Request $request)
    {
        $response = [
            'success' => true,
            'message' => 'Carga de cruzamientos externos exitosa',
        ];

        return response()->json($response);
    }
    public function modificarCruzamiento(Request $request, $idCruzamiento)
    {
        $cruzamiento = Crossing::find($idCruzamiento);
        if (!$cruzamiento) {
            return response()->json(['success' => false, 'message' => 'Cruzamiento no encontrado'], 404);
        }

        $ponderados = DB::connection('sivar')->table('ponderados_cruzamiento')
            ->where('id_ponderado', '=', $cruzamiento->id_ponderados)
            ->leftJoin('caracteristicas_valor_merito', 'caracteristicas_valor_merito.id_caracteristica', '=', 'ponderados_cruzamiento.id_caracteristica')
            ->get();

        return response()->json([
            'success' => true,
            'cruzamiento' => $cruzamiento,
            'ponderados' => $ponderados,
        ]);
    }
    public function modificarCruzamientoPost(Request $request)
    {
        try {
            $cruzamiento = Crossing::find($request->id_cruzamiento);
            if (!$cruzamiento) {
                return response()->json(['success' => false, 'message' => 'Cruzamiento no encontrado'], 404);
            }

            if ($request->has('nevera')) {
                $cruzamiento->cngldor = $request->nevera;
            }
            if ($request->has('peso')) {
                $cruzamiento->pso_smlla_actual = $request->peso;
            }
            if ($request->filled('fecha_cosecha')) {
                $cruzamiento->fcha_cscha = $request->fecha_cosecha;
            }
            if ($request->filled('fecha_siembra')) {
                $cruzamiento->fcha_smbra_smllro = $request->fecha_siembra;
            }
            if ($request->filled('fecha_germinacion')) {
                $cruzamiento->fcha_grmncion = $request->fecha_germinacion;
            }
            if ($request->filled('fecha_seleccion')) {
                $cruzamiento->fcha_slccion = $request->fecha_seleccion;
            }
            if ($request->has('numero_plantas_sembradas')) {
                $cruzamiento->plntlas_ttles = $request->numero_plantas_sembradas;
            }
            if ($request->has('numero_plantas_germinadas')) {
                $cruzamiento->plntlas_grmndas = $request->numero_plantas_germinadas;
            }
            if ($request->has('numero_plantas_terrazas')) {
                $cruzamiento->plntlas_trrzas = $request->numero_plantas_terrazas;
            }
            if ($request->has('numero_plantas_finales')) {
                $cruzamiento->plantas_finales_seleccion = $request->numero_plantas_finales;
            }
            if ($request->has('numero_plantas_roya')) {
                $cruzamiento->plntas_con_rya = $request->numero_plantas_roya;
            }
            if ($request->has('numero_plantas_mosaico')) {
                $cruzamiento->plntas_con_msco = $request->numero_plantas_mosaico;
            }
            if ($request->has('numero_plantas_carbon')) {
                $cruzamiento->plntas_con_crbon = $request->numero_plantas_carbon;
            }
            if ($request->has('numero_plantas_roya_naranja')) {
                $cruzamiento->plntas_con_rya_nrnja = $request->numero_plantas_roya_naranja;
            }
            if ($request->has('observaciones')) {
                $cruzamiento->obsrvcnes = $request->observaciones;
            }
            $cruzamiento->save();

            $response = [
                'success' => true,
                'message' => 'Cruzamiento modificado con éxito',
            ];

            return response()->json($response);
        } catch (\Exception $e) {
            $response = [
                'success' => false,
                'message' => 'Ha ocurrido un error, por favor contacte un administrador.',
            ];

            return response()->json($response, 500); // Puedes devolver un código de estado 500 en caso de error
        }
    }

    public function cargarCruzamientosPost(Request $request)
    {
        $EXTENSIONES_VALIDAS = ['xls', 'xlsx'];
        $tipo = 'error';
        $mensaje = '';
        $ext = strtolower($request->excel->getClientOriginalExtension());

        if (in_array($ext, $EXTENSIONES_VALIDAS)) {
            try {
                $user = auth('api')->user();
                $usuario = $user ? $user->id_usrio : \App\Models\User::first()?->id_usrio;
                \Excel::load($request->excel, function ($reader) use ($usuario) {
                    $excel = $reader->get();
                    $objExcel = $reader->getExcel();
                    $sheet = $objExcel->getSheet(0);
                    $highestRow = $sheet->getHighestRow();
                    $highestColumn = $sheet->getHighestColumn();
                    for ($row = 6; $row <= $highestRow; $row++) {
                        $rowData = $sheet->rangeToArray('A' . $row . ':' . $highestColumn . $row, null, true, false);
                        $cruzamiento_id = $rowData[0][0];
                        $madre = $rowData[0][1];
                        $padre = $rowData[0][3];
                        $porcentaje_germinacion = $rowData[0][4];
                        $gramos = $rowData[0][5];
                        $plantulas_estimadas = $rowData[0][6];
                        $ambiente_seco = $rowData[0][7];
                        $ambiente_humedo = $rowData[0][8];
                        #010108 humedo #010106 seco semiseco #010110 pie de monte
                        if ($cruzamiento_id) {
                            if ($ambiente_seco != "" && $ambiente_humedo != "") {
                                $this->cargarCruzamientoMexico('010106', $usuario, $cruzamiento_id, $madre, $padre, $porcentaje_germinacion / 2, $gramos / 2, $plantulas_estimadas / 2);
                                $this->cargarCruzamientoMexico('010108', $usuario, $cruzamiento_id, $madre, $padre, $porcentaje_germinacion / 2, $gramos / 2, $plantulas_estimadas / 2);
                            } else {
                                if ($ambiente_seco != "") {
                                    $this->cargarCruzamientoMexico('010106', $usuario, $cruzamiento_id, $madre, $padre, $porcentaje_germinacion, $gramos, $plantulas_estimadas);
                                }
                                if ($ambiente_humedo != "") {
                                    $this->cargarCruzamientoMexico('010108', $usuario, $cruzamiento_id, $madre, $padre, $porcentaje_germinacion, $gramos, $plantulas_estimadas);
                                }
                            }
                        }
                    }
                });
                $tipo = 'success';
                $mensaje = 'Se cargó satisfactoriamente el archivo';
            } catch (\Exception $e) {
                //echo $e;exit;
                $mensaje = 'Ha ocurrido un error en la carga, por favor contacte un administrador.';
            }
        } else {
            $mensaje = 'Ha ocurrido un error en la carga, por favor revisar el formato del archivo';
        }

        return response()->json(['tipo' => $tipo, 'mensaje' => $mensaje]);
    }
    public function cargarCruzamientoMexico(
        $proyectoOrRequest,
        $usuario = null,
        $cruzamiento_id = null,
        $madre = null,
        $padre = null,
        $porcentaje_germinacion = null,
        $gramos = null,
        $plantulas_estimadas = null
    ) {
        if ($proyectoOrRequest instanceof Request) {
            $proyecto = $proyectoOrRequest->input('proyecto');
            $usuario = $proyectoOrRequest->input('usuario');
            $cruzamiento_id = $proyectoOrRequest->input('cruzamiento_id');
            $madre = $proyectoOrRequest->input('madre');
            $padre = $proyectoOrRequest->input('padre');
            $porcentaje_germinacion = $proyectoOrRequest->input('porcentaje_germinacion');
            $gramos = $proyectoOrRequest->input('gramos');
            $plantulas_estimadas = $proyectoOrRequest->input('plantulas_estimadas');
        } else {
            $proyecto = $proyectoOrRequest;
        }

        $anoactual = date('Y');

        $cruzamiento = new Crossing;
        $cruzamiento->vrdad_mdre = $madre;
        $cruzamiento->vrdad_pdre1 = $padre;
        $cruzamiento->orgen = "CIDCA" . $anoactual . $cruzamiento_id;
        $cruzamiento->usuario_creacion = $usuario;
        $cruzamiento->fcha_crzmnto = now();
        $cruzamiento->ano = $anoactual;
        $cruzamiento->pais = "Mexico";
        $cruzamiento->sitio = "TAM";
        $cruzamiento->estacion = "CIDCA";
        $cruzamiento->no_crzmnto1 = $cruzamiento_id;
        $cruzamiento->nm_fmlias = $cruzamiento_id . "TAM" . date('y');
        $cruzamiento->prcntje_grmncion = $porcentaje_germinacion;
        $cruzamiento->pso_smlla_actual = $gramos;
        $cruzamiento->plntlas_ttles_estmdas = round($plantulas_estimadas);
        $cruzamiento->proyecto = $proyecto;
        $cruzamiento->save();

        return response()->json(['message' => 'Cruzamiento cargado con éxito']);
    }

    public function enviarFloresLibresABolsaComun(Request $request)
    {
        $proyecto = $request->input('proyecto');
        $caracter = $request->input('caracter');

        if (empty($proyecto)) {
            return response()->json(['error' => 'Proyecto es requerido'], 400);
        }

        // Siempre buscar el id_prycto real a partir del cd_cntble primero
        $idPrycto = null;
        $projDb = DB::connection('sivar')
            ->table('remote_pg_sipro')
            ->where('cd_cntble', (string)$proyecto)
            ->first();
        if ($projDb) {
            $idPrycto = $projDb->id_prycto;
        } elseif (is_numeric($proyecto) && (int)$proyecto < 100000) {
            // Fallback: si no se encuentra por cd_cntble, asumir que ya es un id_prycto
            $idPrycto = (int)$proyecto;
        }

        $variedades = $request->input('variedades');
        $fechaI = $request->input('fecha_i');
        $fechaF = $request->input('fecha_f');

        // Si se especifican las variedades libres exactas con su remanente
        if (!empty($variedades) && is_array($variedades)) {
            $totalActualizadas = 0;

            foreach ($variedades as $item) {
                $vrdad = is_array($item) ? ($item['vrdad'] ?? null) : null;
                $cantidad = is_array($item) ? (int)($item['cantidad'] ?? 0) : 0;

                if (!$vrdad || $cantidad <= 0) {
                    continue;
                }

                $query = DB::connection('sivar')
                    ->table('floracion')
                    ->where(function ($q) {
                        $q->where('estado', 0)->orWhere('estado', '0');
                    })
                    ->where('bolsa_comun', 0)
                    ->where('vrdad', $vrdad);

                if ($idPrycto) {
                    $query->where('id_pr', $idPrycto);
                }

                if (!empty($fechaI) && !empty($fechaF)) {
                    $query->whereBetween('fcha', [$fechaI, $fechaF]);
                }

                $ids = $query->orderBy('fcha', 'desc')
                    ->limit($cantidad)
                    ->pluck('id_flrcion');

                // Si por rango estricto de fecha no alcanzó la cantidad esperada, buscar las más recientes disponibles sin restricción de fecha
                if ($ids->count() < $cantidad) {
                    $faltantes = $cantidad - $ids->count();
                    $fallbackQuery = DB::connection('sivar')
                        ->table('floracion')
                        ->where(function ($q) {
                            $q->where('estado', 0)->orWhere('estado', '0');
                        })
                        ->where('bolsa_comun', 0)
                        ->where('vrdad', $vrdad);

                    if ($idPrycto) {
                        $fallbackQuery->where('id_pr', $idPrycto);
                    }

                    if ($ids->isNotEmpty()) {
                        $fallbackQuery->whereNotIn('id_flrcion', $ids);
                    }

                    $moreIds = $fallbackQuery->orderBy('fcha', 'desc')
                        ->limit($faltantes)
                        ->pluck('id_flrcion');

                    $ids = $ids->merge($moreIds);
                }

                if ($ids->isNotEmpty()) {
                    $updated = DB::connection('sivar')
                        ->table('floracion')
                        ->whereIn('id_flrcion', $ids)
                        ->update(['bolsa_comun' => 1]);

                    $totalActualizadas += $updated;
                }
            }

            return response()->json([
                'success' => true,
                'updated_count' => $totalActualizadas,
                'message' => "Se enviaron {$totalActualizadas} flores libres a la Bolsa Común con éxito."
            ]);
        }

        $idPrycto = $this->resolveProjectId($proyecto);
        if (!$idPrycto) {
            return response()->json(['error' => 'No se encontró el proyecto especificado en SIVAR.'], 404);
        }

        // Solo enviar las flores sobrantes de la jornada activa (ayer–hoy) para no resucitar flores vencidas de meses anteriores
        $fechai = Carbon::yesterday()->format('Y-m-d');
        $fechaf = Carbon::today()->format('Y-m-d');

        $query = DB::connection('sivar')
            ->table('floracion')
            ->where('estado', '0')
            ->where('bolsa_comun', 0)
            ->where('id_pr', $idPrycto)
            ->whereBetween('fcha', [$fechai, $fechaf]);

        // Si el usuario trabajó filtrado por caracteres específicos, enviar solo sobrantes de esos caracteres
        if ($caracter !== null && trim((string)$caracter) !== '' && strtolower(trim((string)$caracter)) !== 'null') {
            $carIds = array_values(array_unique(array_map('intval', array_filter(
                array_map('trim', explode(',', (string)$caracter)),
                fn($v) => ctype_digit($v)
            ))));
            if (!empty($carIds)) {
                $query->whereIn('id_crcter', $carIds);
            }
        }

        if (!empty($fechaI) && !empty($fechaF)) {
            $query->whereBetween('fcha', [$fechaI, $fechaF]);
        }

        $updatedCount = $query->update(['bolsa_comun' => 1]);

        return response()->json([
            'success' => true,
            'updated_count' => $updatedCount,
            'message' => $updatedCount > 0
                ? "Se enviaron {$updatedCount} flores libres de la jornada actual a la Bolsa Común con éxito."
                : 'No había flores libres de la jornada actual en este proyecto para enviar a la Bolsa Común.'
        ]);
    }

    public function manualSendToCommonBag(Request $request)
    {
        $tipoFiltro = $request->input('tipo_filtro'); // 'variedad', 'caracter', 'proyecto_caracter', 'completo'
        $valorFiltro = $request->input('valor_filtro');
        $proyectoId = $request->input('proyecto_id');
        $caracterId = $request->input('caracter_id');
        $soloRecientes = filter_var($request->input('solo_recientes', false), FILTER_VALIDATE_BOOLEAN);
        $cantidad = (int)$request->input('cantidad');

        if (!in_array($tipoFiltro, ['variedad', 'caracter', 'proyecto_caracter', 'completo']) || $valorFiltro === null || $valorFiltro === '' || $cantidad <= 0) {
            return response()->json(['error' => 'Parámetros inválidos.'], 400);
        }

        $query = DB::connection('sivar')
            ->table('floracion')
            ->where('estado', '0')
            ->where('bolsa_comun', 0);

        if ($soloRecientes) {
            $query->whereBetween('fcha', [Carbon::yesterday()->format('Y-m-d'), Carbon::today()->format('Y-m-d')]);
        }

        if ($tipoFiltro === 'variedad') {
            $query->where('vrdad', $valorFiltro);
        } else if ($tipoFiltro === 'caracter') {
            if ($valorFiltro === '__NULL__') {
                $query->whereNull('id_crcter');
            } elseif (ctype_digit((string)$valorFiltro)) {
                $query->where('id_crcter', (int)$valorFiltro);
            } else {
                return response()->json(['error' => 'Carácter inválido.'], 400);
            }
        } else if ($tipoFiltro === 'proyecto_caracter') {
            $resolvedPr = $this->resolveProjectId($proyectoId);
            if (!$resolvedPr) {
                return response()->json(['error' => 'Proyecto inválido.'], 400);
            }
            $query->where('id_pr', $resolvedPr);
            if ($valorFiltro === '__NULL__') {
                $query->whereNull('id_crcter');
            } elseif (ctype_digit((string)$valorFiltro)) {
                $query->where('id_crcter', (int)$valorFiltro);
            } else {
                return response()->json(['error' => 'Carácter inválido.'], 400);
            }
        } else if ($tipoFiltro === 'completo') {
            $resolvedPr = $this->resolveProjectId($proyectoId);
            if (!$resolvedPr) {
                return response()->json(['error' => 'Proyecto inválido.'], 400);
            }
            $query->where('id_pr', $resolvedPr)
                  ->where('vrdad', $valorFiltro);
            if ($caracterId === '__NULL__') {
                $query->whereNull('id_crcter');
            } elseif ($caracterId !== null && $caracterId !== '' && ctype_digit((string)$caracterId)) {
                $query->where('id_crcter', (int)$caracterId);
            } elseif ($caracterId !== null && $caracterId !== '') {
                return response()->json(['error' => 'Carácter inválido.'], 400);
            }
        }

        // Priorizar las flores más recientes para que correspondan a la floración activa
        $ids = $query->orderBy('fcha', 'desc')
            ->orderBy('id_flrcion', 'desc')
            ->limit($cantidad)
            ->pluck('id_flrcion');

        if ($ids->isEmpty()) {
            return response()->json(['error' => 'No se encontraron flores disponibles que coincidan con la búsqueda.'], 404);
        }

        $hoy = Carbon::today()->format('Y-m-d');
        $updatedCount = DB::connection('sivar')
            ->table('floracion')
            ->whereIn('id_flrcion', $ids)
            ->update([
                'bolsa_comun' => 1,
                'fcha' => $hoy,
            ]);

        return response()->json([
            'success' => true,
            'updated_count' => $updatedCount,
            'message' => "Se enviaron {$updatedCount} flores a la Bolsa Común con éxito."
        ]);
    }

}
