<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class FloracionImportController extends Controller
{
    public function downloadSheets(Request $request)
    {
        $request->validate([
            'url' => 'required|url'
        ]);

        $url = $request->url;
        
        if (preg_match('/spreadsheets\/d\/([a-zA-Z0-9-_]+)/', $url, $matches)) {
            $id = $matches[1];
            $exportUrl = "https://docs.google.com/spreadsheets/d/{$id}/export?format=xlsx";
        } else {
            return response()->json(['message' => 'URL de Google Sheets inválida.'], 400);
        }

        try {
            $opts = [
                "http" => [
                    "method" => "GET",
                    "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)\r\n"
                ]
            ];
            $context = stream_context_create($opts);
            $fileContent = file_get_contents($exportUrl, false, $context);
            
            if ($fileContent === false) {
                return response()->json(['message' => 'No se pudo descargar el archivo. Verifique que el enlace sea público.'], 400);
            }
            
            return response($fileContent)
                ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->header('Content-Disposition', 'attachment; filename="google_sheets_export.xlsx"');

        } catch (\Exception $e) {
            return response()->json(['message' => 'Error al descargar: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Escanea el archivo Excel/Sheets para detectar todos los viveros únicos presentes
     * y cruzarlos contra la base de datos de SIVAR sugiriendo coincidencias automáticas.
     */
    public function scanViveros(Request $request)
    {
        set_time_limit(180);
        $request->validate([
            'file' => 'required|file',
            'sheet_name' => 'required|string'
        ]);

        $file = $request->file('file');
        $sheetName = $request->input('sheet_name');

        $reader = IOFactory::createReaderForFile($file->getPathname());
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheetName]);
        $spreadsheet = $reader->load($file->getPathname());
        $worksheet = $spreadsheet->getSheetByName($sheetName);
        if (!$worksheet) {
            $worksheet = $spreadsheet->getActiveSheet();
        }

        $rows = $this->worksheetToEvaluatedArray($worksheet);
        if (empty($rows)) {
            return response()->json(['error' => 'La hoja seleccionada está vacía.'], 400);
        }

        $header = array_map('trim', $rows[0]);
        $viveroColIdx = false;
        $parcelaColIdx = false;
        $variedadColIdx = false;
        $caracterColIdx = false;

        foreach ($header as $idx => $col) {
            $colLower = strtolower($col);
            if ($viveroColIdx === false && (str_contains($colLower, 'vivero') || str_contains($colLower, 'identificador'))) $viveroColIdx = $idx;
            if ($parcelaColIdx === false && (str_contains($colLower, 'parcela') || $colLower === 'plot' || $colLower === 'prcla')) $parcelaColIdx = $idx;
            if ($variedadColIdx === false && (str_contains($colLower, 'variedad') || str_contains($colLower, 'clon') || $colLower === 'vrdad')) $variedadColIdx = $idx;
            if ($caracterColIdx === false && (str_contains($colLower, 'caracter') || str_contains($colLower, 'crcter'))) $caracterColIdx = $idx;
        }

        if ($viveroColIdx === false) {
            if (count($header) > 6) $viveroColIdx = 6;
            else return response()->json(['error' => 'No se encontró la columna de Vivero en el encabezado.'], 400);
        }

        $viverosCounts = [];
        $sampleData = [];
        $caracteresDetectados = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (empty(array_filter($row, fn($v) => $v !== null && trim($v) !== ''))) continue;

            $vName = isset($row[$viveroColIdx]) ? trim($row[$viveroColIdx]) : '';
            if ($vName !== '') {
                $viverosCounts[$vName] = ($viverosCounts[$vName] ?? 0) + 1;
                if (!isset($sampleData[$vName])) {
                    $sampleData[$vName] = [];
                    $caracteresDetectados[$vName] = [];
                }
                
                $cName = ($caracterColIdx !== false && isset($row[$caracterColIdx])) ? trim($row[$caracterColIdx]) : '';
                if ($cName !== '' && !in_array($cName, $caracteresDetectados[$vName])) {
                    $caracteresDetectados[$vName][] = $cName;
                }

                if (count($sampleData[$vName]) < 5) {
                    $pNum = ($parcelaColIdx !== false && isset($row[$parcelaColIdx])) ? trim($row[$parcelaColIdx]) : '';
                    $vVar = ($variedadColIdx !== false && isset($row[$variedadColIdx])) ? trim($row[$variedadColIdx]) : '';
                    $sampleData[$vName][] = [
                        'parcela' => $pNum,
                        'variedad' => $vVar,
                        'caracter' => $cName
                    ];
                }
            }
        }

        // Consultar viveros activos en SIVAR
        $dbViveros = DB::connection('sivar')->table('viveros')
            ->whereNull('deleted_at')
            ->leftJoin('remote_pg_sipro', 'remote_pg_sipro.id_prycto', '=', 'viveros.proyecto_id')
            ->select(
                'viveros.id',
                'viveros.identificador_unico',
                'viveros.hacienda',
                'viveros.suerte',
                'viveros.ingenio',
                'viveros.proyecto_id',
                'remote_pg_sipro.nm_prycto as proyecto_nombre',
                'remote_pg_sipro.cd_cntble as proyecto_codigo'
            )
            ->get();

        $normMap = [];
        foreach ($dbViveros as $dv) {
            $clean = preg_replace('/[^a-z0-9]/', '', strtolower($dv->identificador_unico));
            $normMap[$clean] = $dv;
        }

        $results = [];
        foreach ($viverosCounts as $vName => $count) {
            $cleanV = preg_replace('/[^a-z0-9]/', '', strtolower($vName));
            $matched = $normMap[$cleanV] ?? null;

            $results[] = [
                'excel_name' => $vName,
                'count' => $count,
                'status' => $matched ? 'matched' : 'missing',
                'matched_vivero_id' => $matched ? $matched->id : null,
                'matched_vivero_name' => $matched ? $matched->identificador_unico : null,
                'is_exact' => $matched ? ($matched->identificador_unico === $vName) : false,
                'samples' => $sampleData[$vName] ?? [],
                'caracteres' => $caracteresDetectados[$vName] ?? []
            ];
        }

        // Obtener proyectos de remote_pg_sipro
        $proyectos = DB::connection('sivar')->table('remote_pg_sipro')
            ->whereNotNull('cd_cntble')
            ->where('cd_cntble', '!=', '')
            ->select('id_prycto', 'nm_prycto', 'cd_cntble')
            ->orderBy('cd_cntble')
            ->get();

        return response()->json([
            'viveros' => $results,
            'sivar_viveros' => $dbViveros,
            'proyectos' => $proyectos
        ]);
    }

    /**
     * Creación rápida de vivero faltante junto con la auto-generación de sus parcelas
     * y variedades validadas contra maestro_V_VIC_BG a partir de las filas del Excel.
     */
    public function quickCreateVivero(Request $request)
    {
        $request->validate([
            'file' => 'required|file',
            'sheet_name' => 'required|string',
            'excel_vivero_name' => 'required|string',
            'identificador_unico' => 'required|string',
            'proyecto_id' => 'required|integer',
            'ingenio' => 'nullable|string',
            'hacienda' => 'nullable|string',
            'suerte' => 'nullable|string',
            'consecutivo' => 'nullable|string',
            'fecha_siembra' => 'nullable|string'
        ]);

        $file = $request->file('file');
        $sheetName = $request->input('sheet_name');
        $excelViveroName = trim($request->input('excel_vivero_name'));
        $identificadorUnico = trim($request->input('identificador_unico'));
        $proyectoId = (int)$request->input('proyecto_id');

        $existing = DB::connection('sivar')->table('viveros')
            ->where('identificador_unico', $identificadorUnico)
            ->whereNull('deleted_at')
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'El vivero ya existe en SIVAR.',
                'vivero' => $existing
            ], 200);
        }

        $reader = IOFactory::createReaderForFile($file->getPathname());
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheetName]);
        $spreadsheet = $reader->load($file->getPathname());
        $worksheet = $spreadsheet->getSheetByName($sheetName);
        if (!$worksheet) {
            $worksheet = $spreadsheet->getActiveSheet();
        }

        $rows = $this->worksheetToEvaluatedArray($worksheet);
        $header = array_map('trim', $rows[0]);

        $viveroColIdx = false;
        $parcelaColIdx = false;
        $variedadColIdx = false;
        $caracterColIdx = false;

        foreach ($header as $idx => $col) {
            $colLower = strtolower($col);
            if ($viveroColIdx === false && (str_contains($colLower, 'vivero') || str_contains($colLower, 'identificador'))) $viveroColIdx = $idx;
            if ($parcelaColIdx === false && (str_contains($colLower, 'parcela') || $colLower === 'plot' || $colLower === 'prcla')) $parcelaColIdx = $idx;
            if ($variedadColIdx === false && (str_contains($colLower, 'variedad') || str_contains($colLower, 'clon') || $colLower === 'vrdad')) $variedadColIdx = $idx;
            if ($caracterColIdx === false && (str_contains($colLower, 'caracter') || str_contains($colLower, 'crcter'))) $caracterColIdx = $idx;
        }

        if ($viveroColIdx === false) $viveroColIdx = 6;
        if ($parcelaColIdx === false) $parcelaColIdx = 7;
        if ($variedadColIdx === false) $variedadColIdx = 9;
        if ($caracterColIdx === false) $caracterColIdx = 11;

        $parcelasRows = [];
        $cleanTargetV = preg_replace('/[^a-z0-9]/', '', strtolower($excelViveroName));

        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            if (empty(array_filter($r, fn($v) => $v !== null && trim($v) !== ''))) continue;

            $vRow = isset($r[$viveroColIdx]) ? trim($r[$viveroColIdx]) : '';
            $cleanRowV = preg_replace('/[^a-z0-9]/', '', strtolower($vRow));
            if ($cleanRowV !== $cleanTargetV) continue;

            $pNum = isset($r[$parcelaColIdx]) ? trim($r[$parcelaColIdx]) : '';
            $vName = isset($r[$variedadColIdx]) ? trim($r[$variedadColIdx]) : '';
            $cName = ($caracterColIdx !== false && isset($r[$caracterColIdx])) ? trim($r[$caracterColIdx]) : '';

            if ($pNum !== '' && $vName !== '') {
                $parcelasRows[$pNum] = [
                    'parcela' => $pNum,
                    'variedad' => $vName,
                    'caracter' => $cName
                ];
            }
        }

        if (empty($parcelasRows)) {
            return response()->json(['message' => 'No se encontraron parcelas válidas para este vivero en el archivo.'], 400);
        }

        return DB::connection('sivar')->transaction(function() use ($request, $identificadorUnico, $proyectoId, $parcelasRows) {
            $fechaSiembra = $request->input('fecha_siembra') ? Carbon::parse($request->input('fecha_siembra'))->format('Y-m-d') : Carbon::now()->format('Y-m-d');

            $viveroId = DB::connection('sivar')->table('viveros')->insertGetId([
                'identificador_unico' => $identificadorUnico,
                'nombre' => $identificadorUnico,
                'ingenio' => $request->input('ingenio') ?? 'MY',
                'hacienda' => $request->input('hacienda') ?? 'La Aurora',
                'suerte' => $request->input('suerte') ?? '2B',
                'consecutivo_vivero_ingenio' => $request->input('consecutivo') ?? '1',
                'proyecto_id' => $proyectoId,
                'fecha_siembra' => $fechaSiembra,
                'total_parcelas' => count($parcelasRows),
                'parcela_inicio' => 1,
                'estado' => 'Activo',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $createdParcelasCount = 0;
            foreach ($parcelasRows as $pNum => $pData) {
                $variedadNombre = $pData['variedad'];
                
                $varObj = DB::connection('sivar')->table('maestro_V_VIC_BG')
                    ->whereRaw('LOWER(TRIM(nm_vrdad)) = ?', [strtolower($variedadNombre)])
                    ->first();

                if (!$varObj) {
                    $varId = DB::connection('sivar')->table('maestro_V_VIC_BG')->insertGetId([
                        'nm_vrdad' => $variedadNombre,
                        'fcha_edcion' => now()
                    ], 'id_nm_vrdad');
                } else {
                    $varId = $varObj->id_nm_vrdad;
                }

                $caracterId = null;
                if ($pData['caracter'] !== '') {
                    $carObj = DB::connection('sivar')->table('caracteres')
                        ->whereRaw('LOWER(TRIM(nmbre_crcter)) = ?', [strtolower(trim($pData['caracter']))])
                        ->first();

                    if (!$carObj) {
                        $caracterId = DB::connection('sivar')->table('caracteres')->insertGetId([
                            'nmbre_crcter' => trim($pData['caracter'])
                        ], 'id_crcter');
                    } else {
                        $caracterId = $carObj->id_crcter;
                    }
                }

                DB::connection('sivar')->table('vivero_parcelas')->insert([
                    'vivero_id' => $viveroId,
                    'numero_parcela' => (int)$pNum,
                    'variedad_id' => $varId,
                    'id_plot_origen' => $identificadorUnico . '-' . $pNum,
                    'caracter_id' => $caracterId,
                    'proyecto_id' => $proyectoId,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                $createdParcelasCount++;
            }

            $vivero = DB::connection('sivar')->table('viveros')->where('id', $viveroId)->first();

            return response()->json([
                'message' => "Vivero creado exitosamente con {$createdParcelasCount} parcelas.",
                'vivero' => $vivero,
                'parcelas_count' => $createdParcelasCount
            ], 201);
        });
    }

    /**
     * Valida la importación soportando tanto un vivero_id individual como viveros_mapping (multi-vivero).
     */
    public function validateImport(Request $request)
    {
        set_time_limit(300);

        $request->validate([
            'file' => 'required|file',
            'sheet_name' => 'required|string',
            'mapping' => 'required|string',
            'vivero_id' => 'nullable|integer',
            'viveros_mapping' => 'nullable|string'
        ]);

        $viveroId = $request->vivero_id;
        $sheetName = $request->sheet_name;
        $mapping = json_decode($request->mapping, true);
        $viverosMapping = $request->viveros_mapping ? json_decode($request->viveros_mapping, true) : [];
        $overwriteDuplicates = filter_var($request->input('overwrite_duplicates', false), FILTER_VALIDATE_BOOLEAN);
        $varietyResolutions = json_decode($request->input('variety_resolutions', '{}'), true) ?? [];
        $projectResolutions = json_decode($request->input('project_resolutions', '{}'), true) ?? [];
        $caracterResolutions = json_decode($request->input('caracter_resolutions', '{}'), true) ?? [];

        $distinctViveroIds = array_values(array_filter($viverosMapping));
        if ($viveroId) {
            $distinctViveroIds[] = (int)$viveroId;
        }
        $distinctViveroIds = array_unique($distinctViveroIds);

        if (empty($distinctViveroIds)) {
            return response()->json(['errors' => [['row' => '-', 'message' => 'No se seleccionó ningún vivero de destino para importar.']]]);
        }

        $viverosCache = [];
        foreach ($distinctViveroIds as $vId) {
            $vObj = DB::connection('sivar')->table('viveros')->where('id', $vId)->first();
            if (!$vObj) continue;

            $proy = DB::connection('sivar')->table('remote_pg_sipro')->where('id_prycto', $vObj->proyecto_id)->first();
            $proyNombre = $proy ? $proy->nm_prycto : null;

            $parcelas = DB::connection('sivar')->table('vivero_parcelas')
                ->leftJoin('maestro_V_VIC_BG', DB::raw('CAST("maestro_V_VIC_BG"."id_nm_vrdad" AS text)'), '=', 'vivero_parcelas.variedad_id')
                ->where('vivero_parcelas.vivero_id', $vId)
                ->select(
                    'vivero_parcelas.numero_parcela',
                    'vivero_parcelas.id_plot_origen',
                    'vivero_parcelas.caracter_id',
                    'vivero_parcelas.variedad_id',
                    'maestro_V_VIC_BG.nm_vrdad'
                )
                ->get();
            $parcelasMap = [];
            $plotOrigenMap = [];
            foreach ($parcelas as $p) {
                $parcelasMap[$p->numero_parcela] = $p->nm_vrdad ? trim($p->nm_vrdad) : null;
                $plotOrigenMap[$p->numero_parcela] = $p->id_plot_origen ? trim($p->id_plot_origen) : null;
            }

            $viverosCache[$vId] = [
                'vivero' => $vObj,
                'proyectoNombre' => $proyNombre,
                'parcelasMap' => $parcelasMap,
                'plotOrigenMap' => $plotOrigenMap
            ];
        }

        $file = $request->file('file');
        $reader = IOFactory::createReaderForFile($file->getPathname());
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheetName]);
        $spreadsheet = $reader->load($file->getPathname());
        $worksheet = $spreadsheet->getSheetByName($sheetName);
        if (!$worksheet) {
            $worksheet = $spreadsheet->getActiveSheet();
        }

        $rows = $this->worksheetToEvaluatedArray($worksheet);
        $header = array_map('trim', $rows[0]);
        $proyectosLista = DB::connection('sivar')->table('remote_pg_sipro')
            ->orderBy('nm_prycto')
            ->pluck('nm_prycto')
            ->unique()
            ->values()
            ->toArray();
        $proyectosValidos = collect($proyectosLista)
            ->mapWithKeys(fn($n) => [$this->normalizeVarietyName($n) => $n])
            ->toArray();

        $caracteresLista = DB::connection('sivar')->table('proyecto_caracteres')
            ->pluck('nombre')
            ->merge(DB::connection('sivar')->table('caracteres')->pluck('nmbre_crcter'))
            ->map(fn($n) => trim((string)$n))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->toArray();
        $caracteresValidos = collect($caracteresLista)
            ->mapWithKeys(fn($n) => [$this->normalizeVarietyName($n) => $n])
            ->toArray();

        $errors = [];
        $varietyConflicts = [];
        $projectConflicts = [];
        $caracterConflicts = [];
        $validCount = 0;
        $ignoredCount = 0;
        $totalRows = count($rows) - 1;

        $colIndex = [];
        foreach ($mapping as $key => $colName) {
            $colIndex[$key] = array_search($colName, $header);
        }

        // Cargar duplicados existentes en 1 sola consulta agrupada
        // Mapeo seguro de caracteres para evitar violación de llaves foráneas
        $validCaracteresMap = DB::connection('sivar')->table('caracteres')
            ->select('id_crcter', 'nmbre_crcter')
            ->get()
            ->mapWithKeys(function($c) {
                return [$this->normalizeVarietyName($c->nmbre_crcter) => $c->id_crcter];
            })
            ->toArray();
        $validCaracterIds = array_values($validCaracteresMap);

        $existingDuplicates = DB::connection('sivar')->table('floracion')
            ->whereIn('id_smbra_cmpo', $distinctViveroIds)
            ->select('id_smbra_cmpo', 'prcla', 'vrdad', DB::raw("to_char(fcha, 'YYYY-MM-DD') as fcha_str"))
            ->get()
            ->mapWithKeys(function($f) {
                $k = $f->id_smbra_cmpo . '_' . trim($f->prcla) . '_' . strtolower(trim($f->vrdad)) . '_' . trim($f->fcha_str);
                return [$k => true];
            })
            ->toArray();

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $parcelaIdx = $colIndex['parcela'] ?? false;
            $variedadIdx = $colIndex['variedad'] ?? false;

            if ($parcelaIdx === false || $variedadIdx === false || !isset($row[$parcelaIdx]) || !isset($row[$variedadIdx]) || trim($row[$parcelaIdx]) === '') {
                $totalRows--;
                continue;
            }

            $excelVivero = $colIndex['vivero'] !== false && isset($row[$colIndex['vivero']]) ? trim($row[$colIndex['vivero']]) : null;
            $excelParcela = trim($row[$parcelaIdx]);
            $excelVariedad = trim($row[$variedadIdx]);
            $excelProyecto = $colIndex['proyecto'] !== false && isset($row[$colIndex['proyecto']]) ? trim($row[$colIndex['proyecto']]) : null;
            $excelProyecto = $colIndex['proyecto'] !== false && isset($row[$colIndex['proyecto']]) ? trim($row[$colIndex['proyecto']]) : null;

            // Determinar el vivero en SIVAR
            $targetViveroId = null;
            if (!empty($viverosMapping) && $excelVivero) {
                if (isset($viverosMapping[$excelVivero])) {
                    $targetViveroId = (int)$viverosMapping[$excelVivero];
                } else {
                    $cleanEv = preg_replace('/[^a-z0-9]/', '', strtolower($excelVivero));
                    foreach ($viverosMapping as $kEv => $sId) {
                        if (preg_replace('/[^a-z0-9]/', '', strtolower($kEv)) === $cleanEv) {
                            $targetViveroId = (int)$sId;
                            break;
                        }
                    }
                }
            }
            if (!$targetViveroId && $viveroId) {
                $targetViveroId = (int)$viveroId;
            }

            if (!$targetViveroId || !isset($viverosCache[$targetViveroId])) {
                $ignoredCount++;
                continue;
            }

            $vData = $viverosCache[$targetViveroId];
            $vivero = $vData['vivero'];
            $parcelasMap = $vData['parcelasMap'];
            $proyectoNombre = $vData['proyectoNombre'];

            if (empty($viverosMapping) && $excelVivero) {
                $plotIdComputed = $vivero->identificador_unico . '-' . $excelParcela;
                $plotIdOrigen = $vData['plotOrigenMap'][$excelParcela] ?? null;
                $evLower = preg_replace('/[^A-Za-z0-9]/', '', strtolower($excelVivero));
                $vLower = preg_replace('/[^A-Za-z0-9]/', '', strtolower($vivero->identificador_unico));
                $plotLower = preg_replace('/[^A-Za-z0-9]/', '', strtolower($plotIdComputed));
                $origenLower = $plotIdOrigen ? preg_replace('/[^A-Za-z0-9]/', '', strtolower($plotIdOrigen)) : null;

                $viveroMatch = (str_starts_with($evLower, $vLower) || str_starts_with($evLower, $plotLower) || ($origenLower && str_starts_with($evLower, $origenLower)));
                if (!$viveroMatch) {
                    $ignoredCount++;
                    continue;
                }
            }

            // Validar existencia de parcela
            if (!array_key_exists($excelParcela, $parcelasMap)) {
                // Parcela no existe en la estructura del vivero
                $errors[] = ['row' => $i + 1, 'message' => "La parcela {$excelParcela} no existe en la estructura del vivero {$vivero->identificador_unico} en SIVAR."];
                continue;
            } else {
                $dbVariedad = $parcelasMap[$excelParcela];
                $resKey = $targetViveroId . '_' . $excelParcela;
                // Si la parcela ya tenía variedad y es distinta a la del Excel, pedir confirmación al usuario
                if ($dbVariedad !== null && strtolower(trim($dbVariedad)) !== strtolower(trim($excelVariedad)) && !isset($varietyResolutions[$resKey])) {
                    $varietyConflicts[$resKey] = [
                        'key' => $resKey,
                        'vivero' => $vivero->identificador_unico,
                        'parcela' => $excelParcela,
                        'excel_variedad' => $excelVariedad,
                        'sivar_variedad' => $dbVariedad
                    ];
                    continue;
                }
            }

            // Validar Proyecto contra remote_pg_sipro
            if (!empty($excelProyecto)) {
                $proyCheck = $projectResolutions[$excelProyecto] ?? $excelProyecto;
                $normProy = $this->normalizeVarietyName($proyCheck);
                if (!isset($proyectosValidos[$normProy])) {
                    $projectConflicts[$excelProyecto] = ['key' => $excelProyecto, 'excel_name' => $excelProyecto];
                    continue;
                }
            }

            // Validar Carácter contra proyecto_caracteres / caracteres
            $excelCaracter = ($colIndex['caracter'] ?? false) !== false && isset($row[$colIndex['caracter']]) ? trim($row[$colIndex['caracter']]) : null;
            if (!empty($excelCaracter)) {
                $carCheck = $caracterResolutions[$excelCaracter] ?? $excelCaracter;
                $normCar = $this->normalizeVarietyName($carCheck);
                if (!isset($caracteresValidos[$normCar])) {
                    $caracterConflicts[$excelCaracter] = ['key' => $excelCaracter, 'excel_name' => $excelCaracter];
                    continue;
                }
            }

            // Parsear fecha
            $fecha = $colIndex['fecha'] !== false && isset($row[$colIndex['fecha']]) ? trim($row[$colIndex['fecha']]) : null;
            if (is_numeric($fecha)) {
                $fechaParsed = ExcelDate::excelToDateTimeObject($fecha)->format('Y-m-d');
            } else {
                try {
                    $fechaParsed = Carbon::parse(str_replace('/', '-', $fecha))->format('Y-m-d');
                } catch (\Exception $e) {
                    $fechaParsed = Carbon::now()->format('Y-m-d');
                }
            }

            // Verificar duplicados en memoria
            $resKey = $targetViveroId . '_' . $excelParcela;
            if (isset($varietyResolutions[$resKey]) && trim($varietyResolutions[$resKey]) !== '') {
                $excelVariedad = trim($varietyResolutions[$resKey]);
            }

            $dupKey = $targetViveroId . '_' . $excelParcela . '_' . strtolower($excelVariedad) . '_' . $fechaParsed;
            if (isset($existingDuplicates[$dupKey]) && !$overwriteDuplicates) {
                $ignoredCount++;
                continue;
            }

            $validCount++;
        }

        if (count($errors) > 0) {
            return response()->json(['errors' => $errors]);
        }

        return response()->json([
            'varietyConflicts' => array_values($varietyConflicts),
            'projectConflicts' => array_values($projectConflicts),
            'caracterConflicts' => array_values($caracterConflicts),
            'allProjects' => $proyectosLista,
            'allCaracteres' => $caracteresLista,
            'validCount' => $validCount,
            'ignoredCount' => $ignoredCount,
            'totalRows' => $totalRows
        ]);
    }

    /**
     * Ejecuta la importación masiva insertando las flores en la base de datos
     */
    public function executeImport(Request $request)
    {
        set_time_limit(300);

        $request->validate([
            'file' => 'required|file',
            'sheet_name' => 'required|string',
            'mapping' => 'required|string',
            'vivero_id' => 'nullable|integer',
            'viveros_mapping' => 'nullable|string'
        ]);

        $viveroId = $request->vivero_id;
        $sheetName = $request->input('sheet_name');
        $mapping = json_decode($request->mapping, true);
        $viverosMapping = $request->viveros_mapping ? json_decode($request->viveros_mapping, true) : [];
        $overwriteDuplicates = filter_var($request->input('overwrite_duplicates', false), FILTER_VALIDATE_BOOLEAN);
        $varietyResolutions = json_decode($request->input('variety_resolutions', '{}'), true) ?? [];
        $projectResolutions = json_decode($request->input('project_resolutions', '{}'), true) ?? [];
        $caracterResolutions = json_decode($request->input('caracter_resolutions', '{}'), true) ?? [];

        $distinctViveroIds = array_values(array_filter($viverosMapping));
        if ($viveroId) {
            $distinctViveroIds[] = (int)$viveroId;
        }
        $distinctViveroIds = array_unique($distinctViveroIds);

        $viverosCache = [];
        foreach ($distinctViveroIds as $vId) {
            $vObj = DB::connection('sivar')->table('viveros')->where('id', $vId)->first();
            if (!$vObj) continue;

            $parcelas = DB::connection('sivar')->table('vivero_parcelas')
                ->where('vivero_id', $vId)
                ->select('numero_parcela', 'id_plot_origen', 'caracter_id', 'variedad_id')
                ->get();
            $parcelasMap = [];
            foreach ($parcelas as $p) {
                $parcelasMap[$p->numero_parcela] = [
                    'id_plot_origen' => $p->id_plot_origen ? trim($p->id_plot_origen) : null,
                    'caracter_id' => $p->caracter_id,
                    'variedad_id' => $p->variedad_id
                ];
            }

            $viverosCache[$vId] = [
                'vivero' => $vObj,
                'parcelas' => $parcelasMap
            ];
        }

        $file = $request->file('file');
        $reader = IOFactory::createReaderForFile($file->getPathname());
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheetName]);
        $spreadsheet = $reader->load($file->getPathname());
        $worksheet = $spreadsheet->getSheetByName($sheetName);
        if (!$worksheet) {
            $worksheet = $spreadsheet->getActiveSheet();
        }

        $rows = $this->worksheetToEvaluatedArray($worksheet);
        $header = array_map('trim', $rows[0]);

        $colIndex = [];
        foreach ($mapping as $key => $colName) {
            $colIndex[$key] = array_search($colName, $header);
        }

        // Cargar duplicados existentes en 1 sola consulta agrupada
        // Mapeo seguro de caracteres para evitar violación de llaves foráneas
        $validCaracteresMap = DB::connection('sivar')->table('caracteres')
            ->select('id_crcter', 'nmbre_crcter')
            ->get()
            ->mapWithKeys(function($c) {
                return [$this->normalizeVarietyName($c->nmbre_crcter) => $c->id_crcter];
            })
            ->toArray();
        $validCaracterIds = array_values($validCaracteresMap);

        $existingDuplicates = DB::connection('sivar')->table('floracion')
            ->whereIn('id_smbra_cmpo', $distinctViveroIds)
            ->select('id_smbra_cmpo', 'prcla', 'vrdad', DB::raw("to_char(fcha, 'YYYY-MM-DD') as fcha_str"))
            ->get()
            ->mapWithKeys(function($f) {
                $k = $f->id_smbra_cmpo . '_' . trim($f->prcla) . '_' . strtolower(trim($f->vrdad)) . '_' . trim($f->fcha_str);
                return [$k => true];
            })
            ->toArray();

        $proyectosMap = DB::connection('sivar')->table('remote_pg_sipro')
            ->select('id_prycto', 'nm_prycto')
            ->get()
            ->mapWithKeys(fn($p) => [$this->normalizeVarietyName($p->nm_prycto) => $p->id_prycto])
            ->toArray();

        $proyCaracteresMap = DB::connection('sivar')->table('proyecto_caracteres')
            ->select('id', 'proyecto_id', 'nombre')
            ->get();

        $inserts = [];
        $deletedDupKeys = [];
        $now = Carbon::now();

        DB::connection('sivar')->beginTransaction();
        try {
        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $parcelaIdx = $colIndex['parcela'] ?? false;
            $variedadIdx = $colIndex['variedad'] ?? false;

            if ($parcelaIdx === false || $variedadIdx === false || !isset($row[$parcelaIdx]) || !isset($row[$variedadIdx]) || trim($row[$parcelaIdx]) === '') {
                continue;
            }

            $viveroIdx = $colIndex['vivero'] ?? false;
            $proyectoIdx = $colIndex['proyecto'] ?? false;
            $excelVivero = $viveroIdx !== false && isset($row[$viveroIdx]) ? trim($row[$viveroIdx]) : null;
            $excelParcela = trim($row[$parcelaIdx]);
            $excelVariedad = trim($row[$variedadIdx]);
            $excelProyecto = $proyectoIdx !== false && isset($row[$proyectoIdx]) ? trim($row[$proyectoIdx]) : null;

            $targetViveroId = null;
            if (!empty($viverosMapping) && $excelVivero) {
                if (isset($viverosMapping[$excelVivero])) {
                    $targetViveroId = (int)$viverosMapping[$excelVivero];
                } else {
                    $cleanEv = preg_replace('/[^a-z0-9]/', '', strtolower($excelVivero));
                    foreach ($viverosMapping as $kEv => $sId) {
                        if (preg_replace('/[^a-z0-9]/', '', strtolower($kEv)) === $cleanEv) {
                            $targetViveroId = (int)$sId;
                            break;
                        }
                    }
                }
            }
            if (!$targetViveroId && $viveroId) {
                $targetViveroId = (int)$viveroId;
            }

            if (!$targetViveroId || !isset($viverosCache[$targetViveroId])) {
                continue;
            }

            $vData = $viverosCache[$targetViveroId];
            $vivero = $vData['vivero'];
            $pRecord = $vData['parcelas'][$excelParcela] ?? null;

            $resKey = $targetViveroId . '_' . $excelParcela;
            $hasExplicitVarResolution = isset($varietyResolutions[$resKey]) && trim($varietyResolutions[$resKey]) !== '';
            if ($hasExplicitVarResolution) {
                $excelVariedad = trim($varietyResolutions[$resKey]);
            }

            // Si la parcela no tenía variedad asignada o el usuario eligió actualizarla con otra variedad, asignarla y vincularla
            if ($pRecord && (empty($pRecord['variedad_id']) || $hasExplicitVarResolution)) {
                $varObj = DB::connection('sivar')->table('maestro_V_VIC_BG')
                    ->whereRaw('LOWER(TRIM(nm_vrdad)) = ?', [strtolower($excelVariedad)])
                    ->first();
                $assignedVarId = $varObj ? $varObj->id_nm_vrdad : DB::connection('sivar')->table('maestro_V_VIC_BG')->insertGetId(['nm_vrdad' => $excelVariedad, 'fcha_edcion' => now()], 'id_nm_vrdad');

                if (empty($pRecord['variedad_id']) || $pRecord['variedad_id'] != $assignedVarId) {
                    DB::connection('sivar')->table('vivero_parcelas')
                        ->where('vivero_id', $targetViveroId)
                        ->where('numero_parcela', $excelParcela)
                        ->update([
                            'variedad_id' => $assignedVarId,
                            'id_plot_origen' => $pRecord['id_plot_origen'] ?: ($vivero->identificador_unico . '-' . $excelParcela),
                            'proyecto_id' => $vivero->proyecto_id,
                            'updated_at' => now()
                        ]);
                    $viverosCache[$targetViveroId]['parcelas'][$excelParcela]['variedad_id'] = $assignedVarId;
                    $pRecord = $viverosCache[$targetViveroId]['parcelas'][$excelParcela];
                }
            }

            $plotIdOrigen = $pRecord ? $pRecord['id_plot_origen'] : ($vivero->identificador_unico . '-' . $excelParcela);
            $caracterId = $pRecord ? $pRecord['caracter_id'] : $vivero->caracter_id;

            // Asegurar que el id_crcter exista en la tabla caracteres
            if ($caracterId && !in_array($caracterId, $validCaracterIds)) {
                $caracterId = null;
            }
            if (!$caracterId && !empty($excelProyecto) && isset($validCaracteresMap[$this->normalizeVarietyName($excelProyecto)])) {
                $caracterId = $validCaracteresMap[$this->normalizeVarietyName($excelProyecto)];
            }

            $sexoIdx = $colIndex['sexo'] ?? false;
            $polenIdx = $colIndex['polen'] ?? false;
            $floracionIdx = $colIndex['floracion'] ?? false;
            $fechaIdx = $colIndex['fecha'] ?? false;

            $sexo = $sexoIdx !== false && isset($row[$sexoIdx]) ? trim($row[$sexoIdx]) : null;
            $polen = $polenIdx !== false && isset($row[$polenIdx]) ? trim($row[$polenIdx]) : null;
            $floracionTipo = $floracionIdx !== false && isset($row[$floracionIdx]) ? trim($row[$floracionIdx]) : null;
            $fecha = $fechaIdx !== false && isset($row[$fechaIdx]) ? trim($row[$fechaIdx]) : null;

            $mappedSexo = null;
            $sexoUpper = strtoupper((string)$sexo);
            if ($sexo !== null && (stripos($sexo, 'macho') !== false || in_array($sexoUpper, ['M', 'MD', 'MF'], true))) {
                $mappedSexo = in_array($sexoUpper, ['MD', 'MF'], true) ? $sexoUpper : 'Macho';
            } elseif ($sexo !== null && (stripos($sexo, 'hembra') !== false || in_array($sexoUpper, ['H', 'HD', 'HF'], true))) {
                $mappedSexo = in_array($sexoUpper, ['HD', 'HF'], true) ? $sexoUpper : 'Hembra';
            } else {
                // Regla biológica SIVAR: si no viene sexo explícito válido, inferir por % de polen (<= 20% Hembra, > 20% Macho)
                $polenNum = is_numeric($polen) ? (float)$polen : 0;
                $mappedSexo = $polenNum > 20 ? 'Macho' : 'Hembra';
            }

            if ($fecha !== null && $fecha !== '' && is_numeric($fecha)) {
                $fechaParsed = ExcelDate::excelToDateTimeObject($fecha)->format('Y-m-d');
            } elseif ($fecha !== null && $fecha !== '') {
                try {
                    $fechaParsed = Carbon::parse(str_replace('/', '-', $fecha))->format('Y-m-d');
                } catch (\Exception $e) {
                    $fechaParsed = $now->format('Y-m-d');
                }
            } else {
                $fechaParsed = $now->format('Y-m-d');
            }

            // Saltar si ya existía previamente en BD (salvo sobrescritura), permitiendo múltiples filas de la misma parcela en el mismo Excel
            $dupKey = $targetViveroId . '_' . $excelParcela . '_' . strtolower($excelVariedad) . '_' . $fechaParsed;
            if (isset($existingDuplicates[$dupKey])) {
                if (!$overwriteDuplicates) {
                    continue;
                }
                if (!isset($deletedDupKeys[$dupKey])) {
                    DB::connection('sivar')->table('floracion')
                        ->where('id_smbra_cmpo', $targetViveroId)
                        ->where('prcla', (int)$excelParcela)
                        ->whereRaw('LOWER(TRIM(vrdad)) = ?', [strtolower($excelVariedad)])
                        ->whereDate('fcha', $fechaParsed)
                        ->delete();
                    $deletedDupKeys[$dupKey] = true;
                }
            }

            $floresIdx = $colIndex['flores'] ?? false;
            $floresCantStr = $floresIdx !== false && isset($row[$floresIdx]) ? trim($row[$floresIdx]) : '1';
            $floresCant = is_numeric($floresCantStr) && (int)$floresCantStr > 0 ? (int)$floresCantStr : 1;

            $rowProyectoId = $vivero->proyecto_id;
            if (!empty($excelProyecto)) {
                $resolvedProy = $projectResolutions[$excelProyecto] ?? $excelProyecto;
                $normProy = $this->normalizeVarietyName($resolvedProy);
                if (isset($proyectosMap[$normProy])) {
                    $rowProyectoId = $proyectosMap[$normProy];
                }
            }

            $parcelaUpdate = ['proyecto_id' => $rowProyectoId, 'updated_at' => $now];
            $caracterColIdx = $colIndex['caracter'] ?? false;
            $excelCaracter = $caracterColIdx !== false && isset($row[$caracterColIdx]) ? trim($row[$caracterColIdx]) : null;
            $parcelaCaracterId = null;
            $floracionCaracterId = $caracterId;
            if (!empty($excelCaracter)) {
                $resolvedCar = $caracterResolutions[$excelCaracter] ?? $excelCaracter;
                $normCar = $this->normalizeVarietyName($resolvedCar);
                if (isset($validCaracteresMap[$normCar])) {
                    $floracionCaracterId = $validCaracteresMap[$normCar];
                }
                $matchedCar = $proyCaracteresMap->first(fn($c) => $c->proyecto_id == $rowProyectoId && $this->normalizeVarietyName($c->nombre) === $normCar)
                    ?? $proyCaracteresMap->first(fn($c) => $this->normalizeVarietyName($c->nombre) === $normCar);
                if ($matchedCar) {
                    $parcelaCaracterId = $matchedCar->id;
                }
            }
            if ($parcelaCaracterId) {
                $parcelaUpdate['caracter_id'] = $parcelaCaracterId;
            }
            DB::connection('sivar')->table('vivero_parcelas')
                ->where('vivero_id', $targetViveroId)
                ->where('numero_parcela', $excelParcela)
                ->update($parcelaUpdate);

            for ($k = 0; $k < $floresCant; $k++) {
                $inserts[] = [
                    'ingnio' => $vivero->ingenio,
                    'hcnda' => $vivero->hacienda,
                    'fcha' => $fechaParsed,
                    'lte' => $vivero->suerte,
                    'prcla' => $excelParcela,
                    'vrdad' => $excelVariedad,
                    'flrcion' => $floracionTipo ?? 'Natural',
                    'sxo' => $mappedSexo,
                    'polen' => is_numeric($polen) ? (int)$polen : null,
                    'grpo' => $plotIdOrigen,
                    'vivero' => $vivero->identificador_unico,
                    'id_smbra_cmpo' => $vivero->id,
                    'estado' => '0',
                    'id_pr' => $rowProyectoId,
                    'id_crcter' => $floracionCaracterId,
                    'usrio_edto' => auth()->id() ?? 1,
                    'fcha_edto' => $now
                ];
            }
        }

        if (!empty($inserts)) {
            foreach (array_chunk($inserts, 200) as $chunk) {
                DB::connection('sivar')->table('floracion')->insert($chunk);
            }
        }

        DB::connection('sivar')->commit();
        return response()->json(['success' => true, 'count' => count($inserts)]);
        } catch (\Throwable $e) {
            if (DB::connection('sivar')->transactionLevel() > 0) {
                DB::connection('sivar')->rollBack();
            }
            \Log::error('Error en executeImport floracion: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error durante la importación de floración.'], 500);
        }
    }

    /**
     * Convierte una hoja de PhpSpreadsheet a arreglo evaluando fórmulas
     * (prioriza el valor cacheado por Excel para soportar referencias externas como [2]Libro...).
     */
    private function worksheetToEvaluatedArray($worksheet): array
    {
        $rows = $worksheet->toArray(null, false, false, false);
        foreach ($rows as $rIdx => $row) {
            foreach ($row as $cIdx => $val) {
                if (is_string($val) && str_starts_with(trim($val), '=')) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
                    $cell = $worksheet->getCell($colLetter . ($rIdx + 1));
                    $cached = $cell->getOldCalculatedValue();
                    if ($cached !== null && $cached !== '') {
                        $rows[$rIdx][$cIdx] = $cached;
                    } else {
                        try {
                            $rows[$rIdx][$cIdx] = $cell->getCalculatedValue();
                        } catch (\Throwable $e) {
                            $rows[$rIdx][$cIdx] = null;
                        }
                    }
                }
            }
        }
        return $rows;
    }

    private function normalizeVarietyName(?string $name): string
    {
        $s = mb_strtolower(trim((string) $name), 'UTF-8');
        return strtr($s, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u',
            'ñ' => 'n'
        ]);
    }
}
