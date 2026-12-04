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
        $origenColIdx = false;
        $parcelaColIdx = false;
        $variedadColIdx = false;
        $caracterColIdx = false;
        $proyectoColIdx = false;
        $ingenioColIdx = false;
        $haciendaColIdx = false;
        $loteColIdx = false;

        foreach ($header as $idx => $col) {
            $colLower = strtolower($col);
            if ($viveroColIdx === false && (str_contains($colLower, 'vivero') || str_contains($colLower, 'identificador'))) $viveroColIdx = $idx;
            if ($origenColIdx === false && (str_contains($colLower, 'origen') || str_contains($colLower, 'id plot'))) $origenColIdx = $idx;
            if ($parcelaColIdx === false && (str_contains($colLower, 'parcela') || $colLower === 'plot' || $colLower === 'prcla')) $parcelaColIdx = $idx;
            if ($variedadColIdx === false && (str_contains($colLower, 'variedad') || str_contains($colLower, 'clon') || $colLower === 'vrdad')) $variedadColIdx = $idx;
            if ($caracterColIdx === false && (str_contains($colLower, 'caracter') || str_contains($colLower, 'crcter'))) $caracterColIdx = $idx;
            if ($proyectoColIdx === false && str_contains($colLower, 'proyecto')) $proyectoColIdx = $idx;
            if ($ingenioColIdx === false && str_contains($colLower, 'ingenio')) $ingenioColIdx = $idx;
            if ($haciendaColIdx === false && str_contains($colLower, 'hacienda')) $haciendaColIdx = $idx;
            if ($loteColIdx === false && ($colLower === 'lote' || $colLower === 'suerte')) $loteColIdx = $idx;
        }

        if ($viveroColIdx === false && $origenColIdx === false) {
            if (count($header) > 6) $viveroColIdx = 6;
            else return response()->json(['error' => 'No se encontró la columna de Vivero ni de Origen en el encabezado.'], 400);
        }

        // Obtener proyectos de remote_pg_sipro para sugerir proyecto_id desde el Excel
        $proyectos = DB::connection('sivar')->table('remote_pg_sipro')
            ->whereNotNull('cd_cntble')
            ->where('cd_cntble', '!=', '')
            ->select('id_prycto', 'nm_prycto', 'cd_cntble')
            ->orderBy('cd_cntble')
            ->get();
        $proyectosNormMap = [];
        foreach ($proyectos as $p) {
            $proyectosNormMap[$this->normalizeVarietyName($p->nm_prycto)] = $p->id_prycto;
        }

        $viverosCounts = [];
        $sampleData = [];
        $caracteresDetectados = [];
        $viverosMeta = [];

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (empty(array_filter($row, fn($v) => $v !== null && trim((string)$v) !== ''))) continue;

            $pNum = ($parcelaColIdx !== false && isset($row[$parcelaColIdx])) ? trim((string)$row[$parcelaColIdx]) : '';
            $rawOrigen = ($origenColIdx !== false && isset($row[$origenColIdx])) ? trim((string)$row[$origenColIdx]) : '';
            $vName = ($viveroColIdx !== false && isset($row[$viveroColIdx])) ? trim((string)$row[$viveroColIdx]) : '';
            if ($vName === '' && $rawOrigen !== '') {
                $vName = $this->extractViveroPrefixFromOrigen($rawOrigen, $pNum);
            }

            if ($vName !== '') {
                $viverosCounts[$vName] = ($viverosCounts[$vName] ?? 0) + 1;
                if (!isset($sampleData[$vName])) {
                    $sampleData[$vName] = [];
                    $caracteresDetectados[$vName] = [];
                    $viverosMeta[$vName] = [
                        'max_parcela' => 0,
                        'parcelas_set' => [],
                        'ingenio' => null,
                        'hacienda' => null,
                        'lote' => null,
                        'proyecto_id' => null,
                        'sample_origen' => null,
                    ];
                }

                if (is_numeric($pNum) && (int)$pNum > 0) {
                    $pInt = (int)$pNum;
                    $viverosMeta[$vName]['parcelas_set'][$pInt] = true;
                    if ($pInt > $viverosMeta[$vName]['max_parcela']) {
                        $viverosMeta[$vName]['max_parcela'] = $pInt;
                    }
                }
                if (!$viverosMeta[$vName]['sample_origen'] && $rawOrigen !== '') {
                    $viverosMeta[$vName]['sample_origen'] = $rawOrigen;
                }
                if (!$viverosMeta[$vName]['ingenio'] && $ingenioColIdx !== false && !empty($row[$ingenioColIdx])) {
                    $viverosMeta[$vName]['ingenio'] = trim((string)$row[$ingenioColIdx]);
                }
                if (!$viverosMeta[$vName]['hacienda'] && $haciendaColIdx !== false && !empty($row[$haciendaColIdx])) {
                    $viverosMeta[$vName]['hacienda'] = trim((string)$row[$haciendaColIdx]);
                }
                if (!$viverosMeta[$vName]['lote'] && $loteColIdx !== false && isset($row[$loteColIdx]) && trim((string)$row[$loteColIdx]) !== '') {
                    $viverosMeta[$vName]['lote'] = trim((string)$row[$loteColIdx]);
                }
                if (!$viverosMeta[$vName]['proyecto_id'] && $proyectoColIdx !== false && !empty($row[$proyectoColIdx])) {
                    $normP = $this->normalizeVarietyName((string)$row[$proyectoColIdx]);
                    if (isset($proyectosNormMap[$normP])) {
                        $viverosMeta[$vName]['proyecto_id'] = $proyectosNormMap[$normP];
                    }
                }

                $cName = ($caracterColIdx !== false && isset($row[$caracterColIdx])) ? trim((string)$row[$caracterColIdx]) : '';
                if ($cName !== '' && !in_array($cName, $caracteresDetectados[$vName])) {
                    $caracteresDetectados[$vName][] = $cName;
                }

                if (count($sampleData[$vName]) < 5) {
                    $vVar = ($variedadColIdx !== false && isset($row[$variedadColIdx])) ? trim((string)$row[$variedadColIdx]) : '';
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
            $meta = $viverosMeta[$vName] ?? [];
            $parsedLoc = $this->parseLocationFromIdentifier($meta['sample_origen'] ? $this->extractViveroPrefixFromOrigen($meta['sample_origen']) : $vName);

            $distinctParcelas = isset($meta['parcelas_set']) ? count($meta['parcelas_set']) : 0;
            $maxParcela = max((int)($meta['max_parcela'] ?? 0), $distinctParcelas, 1);

            $results[] = [
                'excel_name' => $vName,
                'count' => $count,
                'status' => $matched ? 'matched' : 'missing',
                'matched_vivero_id' => $matched ? $matched->id : null,
                'matched_vivero_name' => $matched ? $matched->identificador_unico : null,
                'is_exact' => $matched ? ($matched->identificador_unico === $vName) : false,
                'samples' => $sampleData[$vName] ?? [],
                'caracteres' => $caracteresDetectados[$vName] ?? [],
                'max_parcela' => $maxParcela,
                'distinct_parcelas_count' => $distinctParcelas,
                'sample_origen' => $meta['sample_origen'] ?? null,
                'suggested_ingenio' => $meta['ingenio'] ?: $parsedLoc['ingenio'],
                'suggested_hacienda' => $meta['hacienda'] ?: $parsedLoc['hacienda'],
                'suggested_suerte' => $meta['lote'] ?: $parsedLoc['suerte'],
                'suggested_consecutivo' => $parsedLoc['consecutivo'],
                'suggested_proyecto_id' => $meta['proyecto_id'] ?? null,
            ];
        }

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
            'fecha_siembra' => 'nullable|string',
            'total_parcelas' => 'nullable|integer|min:1',
            'capacidad_maxima' => 'nullable|integer|min:1',
            'confirm_action' => 'nullable|string'
        ]);

        $file = $request->file('file');
        $sheetName = $request->input('sheet_name');
        $excelViveroName = trim($request->input('excel_vivero_name'));
        $identificadorUnico = trim($request->input('identificador_unico'));
        $proyectoId = (int)$request->input('proyecto_id');
        $ingenio = trim($request->input('ingenio') ?: 'MY');
        $haciendaInput = trim($request->input('hacienda') ?: 'La Aurora');
        $suerte = trim($request->input('suerte') ?: '2B');
        $consecutivo = trim((string)($request->input('consecutivo') ?: '1'));
        $consecutivoInt = is_numeric($consecutivo) ? (int)$consecutivo : null;
        $confirmAction = $request->input('confirm_action');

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
            return response()->json(['message' => 'La hoja seleccionada está vacía.'], 400);
        }
        $header = array_map('trim', $rows[0]);

        $viveroColIdx = false;
        $origenColIdx = false;
        $parcelaColIdx = false;
        $variedadColIdx = false;
        $caracterColIdx = false;
        $proyectoColIdx = false;

        foreach ($header as $idx => $col) {
            $colLower = strtolower($col);
            if ($viveroColIdx === false && (str_contains($colLower, 'vivero') || str_contains($colLower, 'identificador'))) $viveroColIdx = $idx;
            if ($origenColIdx === false && (str_contains($colLower, 'origen') || str_contains($colLower, 'id plot'))) $origenColIdx = $idx;
            if ($parcelaColIdx === false && (str_contains($colLower, 'parcela') || $colLower === 'plot' || $colLower === 'prcla')) $parcelaColIdx = $idx;
            if ($variedadColIdx === false && (str_contains($colLower, 'variedad') || str_contains($colLower, 'clon') || $colLower === 'vrdad')) $variedadColIdx = $idx;
            if ($caracterColIdx === false && (str_contains($colLower, 'caracter') || str_contains($colLower, 'crcter'))) $caracterColIdx = $idx;
            if ($proyectoColIdx === false && str_contains($colLower, 'proyecto')) $proyectoColIdx = $idx;
        }

        if ($viveroColIdx === false && $origenColIdx === false) $viveroColIdx = 6;
        if ($parcelaColIdx === false) $parcelaColIdx = 7;
        if ($variedadColIdx === false) $variedadColIdx = 9;
        if ($caracterColIdx === false) $caracterColIdx = 11;

        $parcelasRows = [];
        $cleanTargetV = preg_replace('/[^a-z0-9]/', '', strtolower($excelViveroName));
        $maxParcelaExcel = 0;
        $sampleOrigen = null;

        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            if (empty(array_filter($r, fn($v) => $v !== null && trim((string)$v) !== ''))) continue;

            $pNum = isset($r[$parcelaColIdx]) ? trim((string)$r[$parcelaColIdx]) : '';
            $rawOrigen = ($origenColIdx !== false && isset($r[$origenColIdx])) ? trim((string)$r[$origenColIdx]) : '';
            $vRow = ($viveroColIdx !== false && isset($r[$viveroColIdx])) ? trim((string)$r[$viveroColIdx]) : '';
            if ($vRow === '' && $rawOrigen !== '') {
                $vRow = $this->extractViveroPrefixFromOrigen($rawOrigen, $pNum);
            }

            $cleanRowV = preg_replace('/[^a-z0-9]/', '', strtolower($vRow));
            if ($cleanRowV !== $cleanTargetV) continue;

            $vName = isset($r[$variedadColIdx]) ? trim((string)$r[$variedadColIdx]) : '';
            $cName = ($caracterColIdx !== false && isset($r[$caracterColIdx])) ? trim((string)$r[$caracterColIdx]) : '';
            $prName = ($proyectoColIdx !== false && isset($r[$proyectoColIdx])) ? trim((string)$r[$proyectoColIdx]) : '';

            if ($pNum !== '' && is_numeric($pNum) && (int)$pNum > 0 && $vName !== '') {
                $pInt = (int)$pNum;
                if ($pInt > $maxParcelaExcel) {
                    $maxParcelaExcel = $pInt;
                }
                if (!$sampleOrigen && $rawOrigen !== '') {
                    $sampleOrigen = $rawOrigen;
                }
                $parcelasRows[$pInt] = [
                    'parcela' => $pInt,
                    'variedad' => $vName,
                    'caracter' => $cName,
                    'proyecto' => $prName,
                    'origen' => $rawOrigen
                ];
            }
        }

        if (empty($parcelasRows)) {
            return response()->json(['message' => 'No se encontraron parcelas válidas para este vivero en el archivo.'], 400);
        }

        $requestedTotalParcelas = (int)($request->input('total_parcelas') ?: 0);
        $finalTotalParcelas = max($requestedTotalParcelas, $maxParcelaExcel, count($parcelasRows));
        $requestedCapacidad = max(1, (int)($request->input('capacidad_maxima') ?: 1));

        // Normalizar equivalencia de hacienda en lotes (ej. La Aurora / La_Aurora <-> 620)
        $haciendaVariants = $this->getHaciendaVariants($ingenio, $haciendaInput);
        $loteHaciendaCodigo = $this->getCanonicalLoteHacienda($ingenio, $haciendaInput);

        $lote = DB::connection('sivar')->table('lotes')
            ->whereRaw('UPPER(TRIM(ingenio_codigo)) = ?', [strtoupper($ingenio)])
            ->whereRaw('UPPER(TRIM(nombre_lote)) = ?', [strtoupper($suerte)])
            ->where(function ($q) use ($haciendaVariants) {
                foreach ($haciendaVariants as $hv) {
                    $q->orWhereRaw('UPPER(TRIM(hacienda_codigo)) = ?', [strtoupper($hv)]);
                }
            })
            ->first();

        $cleanNewId = preg_replace('/[^a-z0-9]/', '', strtolower($identificadorUnico));
        $fechaSiembraInput = $request->input('fecha_siembra')
            ? Carbon::parse($request->input('fecha_siembra'))->format('Y-m-d')
            : Carbon::now()->format('Y-m-d');

        // Extraer el año del identificador (ej. CN2027-... -> 2027) o de fecha_siembra
        $anioVivero = preg_match('/^[A-Za-z]{2}(\d{4})/', $identificadorUnico, $ym)
            ? (int)$ym[1]
            : (int)substr($fechaSiembraInput, 0, 4);

        // Si fecha_siembra quedó con el año actual por defecto pero el identificador es de otro año (ej. 2027), alinear año
        if ((int)substr($fechaSiembraInput, 0, 4) !== $anioVivero) {
            $fechaSiembraInput = sprintf('%04d-%s', $anioVivero, substr($fechaSiembraInput, 5));
        }

        $resolveCvYear = function ($cv): int {
            if (!empty($cv->identificador_unico) && preg_match('/^[A-Za-z]{2}(\d{4})/', $cv->identificador_unico, $m)) {
                return (int)$m[1];
            }
            if (!empty($cv->fecha_siembra)) {
                return (int)substr((string)$cv->fecha_siembra, 0, 4);
            }
            return 0;
        };

        $candidateViveros = DB::connection('sivar')->table('viveros')
            ->whereNull('deleted_at')
            ->get();

        // 1. Validar disponibilidad de consecutivo_vivero_ingenio por INGENIO y AÑO en otros lotes
        if ($consecutivoInt !== null) {
            $otherLoteConflict = $candidateViveros->first(function ($cv) use ($consecutivoInt, $lote, $ingenio, $anioVivero, $cleanNewId, $resolveCvYear) {
                if ((int)$cv->consecutivo_vivero_ingenio !== $consecutivoInt) return false;
                if (empty($cv->lote_id)) return false;
                if ($lote && (int)$cv->lote_id === (int)$lote->id) return false;
                if (!empty($cv->estado) && $cv->estado === 'Cosechado') return false;
                if (strtoupper(trim((string)$cv->ingenio)) !== strtoupper($ingenio)) return false;
                if ($resolveCvYear($cv) !== $anioVivero) return false;
                $cleanConflictId = preg_replace('/[^a-z0-9]/', '', strtolower((string)$cv->identificador_unico));
                return $cleanConflictId !== $cleanNewId;
            });

            if ($otherLoteConflict) {
                return response()->json([
                    'status' => 'conflict_consecutivo',
                    'message' => "El consecutivo N° {$consecutivoInt} del año {$anioVivero} ya está asignado en otro lote ({$otherLoteConflict->identificador_unico} — Ingenio {$otherLoteConflict->ingenio}, Hacienda {$otherLoteConflict->hacienda}, Lote {$otherLoteConflict->suerte}). Ingrese otro consecutivo."
                ], 409);
            }
        }

        // 2. Buscar si el mismo vivero ya existe (por identificador_unico normalizado o por lote_id + consecutivo + mismo año)
        $existingSameVivero = $candidateViveros->first(function ($cv) use ($cleanNewId, $lote, $consecutivoInt, $anioVivero, $resolveCvYear) {
            $cleanCv = preg_replace('/[^a-z0-9]/', '', strtolower((string)$cv->identificador_unico));
            if ($cleanCv === $cleanNewId) return true;
            if ($lote && $consecutivoInt !== null && (int)$cv->lote_id === (int)$lote->id && (int)$cv->consecutivo_vivero_ingenio === $consecutivoInt && $resolveCvYear($cv) === $anioVivero) {
                return true;
            }
            return false;
        });

        if ($existingSameVivero) {
            $hasExistingVarieties = DB::connection('sivar')->table('vivero_parcelas')
                ->where('vivero_id', $existingSameVivero->id)
                ->whereNotNull('variedad_id')
                ->exists();
            $isOccupied = ($existingSameVivero->proyecto_id !== null) || $hasExistingVarieties;

            if ($isOccupied && $confirmAction !== 'replace_vivero') {
                return response()->json([
                    'requires_confirmation' => true,
                    'confirm_action' => 'replace_vivero',
                    'message' => "El vivero {$existingSameVivero->identificador_unico} ya existe con información registrada. ¿Desea limpiar su estructura actual de parcelas y actualizarla con la nueva información del Excel?"
                ], 409);
            }
        } elseif ($lote) {
            // Es un vivero NUEVO dentro de un lote existente: validar capacidad_maxima del lote para ese mismo año
            $activeInLote = $candidateViveros->filter(function ($cv) use ($lote, $anioVivero, $resolveCvYear) {
                return (int)$cv->lote_id === (int)$lote->id
                    && $cv->proyecto_id !== null
                    && (empty($cv->estado) || $cv->estado !== 'Cosechado')
                    && $resolveCvYear($cv) === $anioVivero;
            })->count();

            if ($activeInLote >= (int)$lote->capacidad_maxima && $confirmAction !== 'expand_lote') {
                $newCap = $activeInLote + 1;
                return response()->json([
                    'requires_confirmation' => true,
                    'confirm_action' => 'expand_lote',
                    'message' => "El lote {$suerte} ya está siendo usado en {$anioVivero} ({$activeInLote} de {$lote->capacidad_maxima} viveros activos). Como {$identificadorUnico} es un vivero nuevo en este lote, ¿desea ampliar la capacidad máxima del lote a {$newCap} para agregarlo?"
                ], 409);
            }
        }

        // Mapas de proyectos y proyecto_caracteres para poblar parcelas correctamente
        $proyectosMap = DB::connection('sivar')->table('remote_pg_sipro')
            ->select('id_prycto', 'nm_prycto')
            ->get()
            ->mapWithKeys(fn($p) => [$this->normalizeVarietyName($p->nm_prycto) => $p->id_prycto])
            ->toArray();

        $proyCaracteresList = DB::connection('sivar')->table('proyecto_caracteres')
            ->select('id', 'proyecto_id', 'nombre')
            ->get();

        // Detectar origen_vivero_id si el prefijo de Origen apunta a OTRO vivero ya existente
        $origenViveroId = null;
        if ($sampleOrigen) {
            $origenPrefix = $this->extractViveroPrefixFromOrigen($sampleOrigen);
            $cleanOrigenPrefix = preg_replace('/[^a-z0-9]/', '', strtolower($origenPrefix));
            if ($cleanOrigenPrefix !== '' && $cleanOrigenPrefix !== $cleanNewId) {
                $matchedOrigenVivero = $candidateViveros->first(function ($cv) use ($cleanOrigenPrefix) {
                    return preg_replace('/[^a-z0-9]/', '', strtolower($cv->identificador_unico)) === $cleanOrigenPrefix;
                });
                if ($matchedOrigenVivero) {
                    $origenViveroId = $matchedOrigenVivero->id;
                }
            }
        }

        return DB::connection('sivar')->transaction(function () use (
            $fechaSiembraInput,
            $anioVivero,
            $lote,
            $ingenio,
            $haciendaInput,
            $loteHaciendaCodigo,
            $suerte,
            $consecutivoInt,
            $consecutivo,
            $identificadorUnico,
            $proyectoId,
            $finalTotalParcelas,
            $requestedCapacidad,
            $confirmAction,
            $existingSameVivero,
            $origenViveroId,
            $parcelasRows,
            $proyectosMap,
            $proyCaracteresList
        ) {
            $now = now();
            $fechaSiembra = $fechaSiembraInput;

            // 1. Crear o actualizar Lote
            if (!$lote) {
                $loteId = DB::connection('sivar')->table('lotes')->insertGetId([
                    'ingenio_codigo' => $ingenio,
                    'hacienda_codigo' => $loteHaciendaCodigo,
                    'nombre_lote' => $suerte,
                    'capacidad_maxima' => $requestedCapacidad,
                    'total_parcelas_vivero' => $finalTotalParcelas,
                    'created_at' => $now,
                    'updated_at' => $now
                ]);
            } else {
                $loteId = $lote->id;
                $loteUpdates = ['updated_at' => $now];
                if ($confirmAction === 'expand_lote') {
                    $activeInLote = DB::connection('sivar')->table('viveros')
                        ->where('lote_id', $loteId)
                        ->whereNull('deleted_at')
                        ->whereNotNull('proyecto_id')
                        ->whereYear('fecha_siembra', $anioVivero)
                        ->where(function ($q) {
                            $q->whereNull('estado')->orWhere('estado', '!=', 'Cosechado');
                        })
                        ->count();
                    $loteUpdates['capacidad_maxima'] = max((int)$lote->capacidad_maxima, $activeInLote + 1);
                }
                if ((int)$lote->total_parcelas_vivero === 0) {
                    $loteUpdates['total_parcelas_vivero'] = $finalTotalParcelas;
                }
                DB::connection('sivar')->table('lotes')->where('id', $loteId)->update($loteUpdates);
            }

            // 2. Crear o actualizar Vivero (preservando ID si ya existía para no romper historial de floración/cruzamientos)
            if ($existingSameVivero) {
                $viveroId = $existingSameVivero->id;
                DB::connection('sivar')->table('viveros')->where('id', $viveroId)->update([
                    'identificador_unico' => $identificadorUnico,
                    'nombre' => $identificadorUnico,
                    'ingenio' => $ingenio,
                    'hacienda' => $loteHaciendaCodigo === '620' ? '620' : $haciendaInput,
                    'suerte' => $suerte,
                    'lote_id' => $loteId,
                    'consecutivo_vivero_ingenio' => $consecutivoInt ?? $consecutivo,
                    'proyecto_id' => $proyectoId,
                    'origen_vivero_id' => $origenViveroId ?? $existingSameVivero->origen_vivero_id,
                    'fecha_siembra' => $fechaSiembra,
                    'total_parcelas' => $finalTotalParcelas,
                    'parcela_inicio' => 1,
                    'estado' => 'Activo',
                    'updated_at' => $now
                ]);

                // Limpiar datos previos de parcelas y asegurar secuencia 1..finalTotalParcelas
                DB::connection('sivar')->table('vivero_parcelas')
                    ->where('vivero_id', $viveroId)
                    ->where('numero_parcela', '>', $finalTotalParcelas)
                    ->delete();

                DB::connection('sivar')->table('vivero_parcelas')
                    ->where('vivero_id', $viveroId)
                    ->update([
                        'variedad_id' => null,
                        'id_plot_origen' => null,
                        'caracter_id' => null,
                        'proyecto_id' => null,
                        'updated_at' => $now
                    ]);

                $existingPlotNums = DB::connection('sivar')->table('vivero_parcelas')
                    ->where('vivero_id', $viveroId)
                    ->pluck('numero_parcela')
                    ->map(fn($n) => (int)$n)
                    ->flip()
                    ->toArray();

                $missingPlots = [];
                for ($p = 1; $p <= $finalTotalParcelas; $p++) {
                    if (!isset($existingPlotNums[$p])) {
                        $missingPlots[] = [
                            'vivero_id' => $viveroId,
                            'numero_parcela' => $p,
                            'created_at' => $now,
                            'updated_at' => $now
                        ];
                    }
                }
                foreach (array_chunk($missingPlots, 300) as $chunk) {
                    DB::connection('sivar')->table('vivero_parcelas')->insert($chunk);
                }
            } else {
                $viveroId = DB::connection('sivar')->table('viveros')->insertGetId([
                    'identificador_unico' => $identificadorUnico,
                    'nombre' => $identificadorUnico,
                    'ingenio' => $ingenio,
                    'hacienda' => $loteHaciendaCodigo === '620' ? '620' : $haciendaInput,
                    'suerte' => $suerte,
                    'lote_id' => $loteId,
                    'consecutivo_vivero_ingenio' => $consecutivoInt ?? $consecutivo,
                    'proyecto_id' => $proyectoId,
                    'origen_vivero_id' => $origenViveroId,
                    'fecha_siembra' => $fechaSiembra,
                    'total_parcelas' => $finalTotalParcelas,
                    'parcela_inicio' => 1,
                    'estado' => 'Activo',
                    'created_at' => $now,
                    'updated_at' => $now
                ]);

                $emptyPlots = [];
                for ($p = 1; $p <= $finalTotalParcelas; $p++) {
                    $emptyPlots[] = [
                        'vivero_id' => $viveroId,
                        'numero_parcela' => $p,
                        'created_at' => $now,
                        'updated_at' => $now
                    ];
                }
                foreach (array_chunk($emptyPlots, 300) as $chunk) {
                    DB::connection('sivar')->table('vivero_parcelas')->insert($chunk);
                }
            }

            // 3. Poblar las parcelas presentes en el Excel con su variedad, proyecto, carácter e id_plot_origen
            $detectedProjectIds = [$proyectoId => true];
            $detectedCaracterIds = [];

            foreach ($parcelasRows as $pNum => $pData) {
                $variedadNombre = $pData['variedad'];
                $varObj = DB::connection('sivar')->table('maestro_V_VIC_BG')
                    ->whereRaw('LOWER(TRIM(nm_vrdad)) = ?', [strtolower($variedadNombre)])
                    ->first();

                $varId = $varObj
                    ? $varObj->id_nm_vrdad
                    : DB::connection('sivar')->table('maestro_V_VIC_BG')->insertGetId([
                        'nm_vrdad' => $variedadNombre,
                        'fcha_edcion' => $now
                    ], 'id_nm_vrdad');

                $rowProyectoId = $proyectoId;
                if (!empty($pData['proyecto'])) {
                    $normProy = $this->normalizeVarietyName($pData['proyecto']);
                    if (isset($proyectosMap[$normProy])) {
                        $rowProyectoId = $proyectosMap[$normProy];
                    }
                }
                $detectedProjectIds[$rowProyectoId] = true;

                $rowCaracterId = null;
                if (!empty($pData['caracter'])) {
                    $normCar = $this->normalizeVarietyName($pData['caracter']);
                    $matchedCar = $proyCaracteresList->first(fn($c) => $c->proyecto_id == $rowProyectoId && $this->normalizeVarietyName($c->nombre) === $normCar)
                        ?? $proyCaracteresList->first(fn($c) => $this->normalizeVarietyName($c->nombre) === $normCar);
                    if ($matchedCar) {
                        $rowCaracterId = $matchedCar->id;
                        $detectedCaracterIds[$rowCaracterId] = true;
                    }
                }

                $plotIdOrigen = $this->formatPlotOrigenValue($pData['origen'] ?? '', $pNum, $identificadorUnico);

                DB::connection('sivar')->table('vivero_parcelas')
                    ->where('vivero_id', $viveroId)
                    ->where('numero_parcela', (int)$pNum)
                    ->update([
                        'variedad_id' => $varId,
                        'id_plot_origen' => $plotIdOrigen,
                        'caracter_id' => $rowCaracterId,
                        'proyecto_id' => $rowProyectoId,
                        'updated_at' => $now
                    ]);
            }

            // 4. Sincronizar tablas pivote vivero_proyectos y vivero_caracteres
            DB::connection('sivar')->table('vivero_proyectos')->where('vivero_id', $viveroId)->delete();
            foreach (array_keys($detectedProjectIds) as $pid) {
                if ($pid) {
                    DB::connection('sivar')->table('vivero_proyectos')->insert([
                        'vivero_id' => $viveroId,
                        'proyecto_id' => $pid,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
                }
            }

            if (!empty($detectedCaracterIds)) {
                DB::connection('sivar')->table('vivero_caracteres')->where('vivero_id', $viveroId)->delete();
                foreach (array_keys($detectedCaracterIds) as $cid) {
                    DB::connection('sivar')->table('vivero_caracteres')->insert([
                        'vivero_id' => $viveroId,
                        'caracter_id' => $cid,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
                }
            }

            $vivero = DB::connection('sivar')->table('viveros')->where('id', $viveroId)->first();

            return response()->json([
                'message' => "Vivero configurado exitosamente en lote {$suerte} ({$finalTotalParcelas} parcelas totales, " . count($parcelasRows) . " con variedad del Excel).",
                'vivero' => $vivero,
                'parcelas_count' => $finalTotalParcelas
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
                $pNumKey = (int)$p->numero_parcela;
                $parcelasMap[$pNumKey] = $p->nm_vrdad ? trim($p->nm_vrdad) : null;
                $plotOrigenMap[$pNumKey] = $p->id_plot_origen ? trim($p->id_plot_origen) : null;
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
        $missingPlotsTracker = [];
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
                $k = $f->id_smbra_cmpo . '_' . (int)$f->prcla . '_' . strtolower(trim($f->vrdad)) . '_' . trim($f->fcha_str);
                return [$k => true];
            })
            ->toArray();

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $parcelaIdx = $colIndex['parcela'] ?? false;
            $variedadIdx = $colIndex['variedad'] ?? false;

            if ($parcelaIdx === false || $variedadIdx === false || !isset($row[$parcelaIdx]) || !isset($row[$variedadIdx]) || trim((string)$row[$parcelaIdx]) === '') {
                $totalRows--;
                continue;
            }

            $excelVivero = $colIndex['vivero'] !== false && isset($row[$colIndex['vivero']]) ? trim((string)$row[$colIndex['vivero']]) : null;
            $excelParcelaRaw = trim((string)$row[$parcelaIdx]);
            $excelVariedad = trim((string)$row[$variedadIdx]);
            $excelProyecto = $colIndex['proyecto'] !== false && isset($row[$colIndex['proyecto']]) ? trim((string)$row[$colIndex['proyecto']]) : null;

            if (!is_numeric($excelParcelaRaw) || (int)$excelParcelaRaw <= 0 || (float)$excelParcelaRaw != (int)$excelParcelaRaw) {
                $errors[] = ['row' => $i + 1, 'message' => "La parcela '{$excelParcelaRaw}' no es un número entero positivo válido."];
                continue;
            }
            $excelParcela = (int)$excelParcelaRaw;

            // Determinar el vivero en SIVAR (soportando columna Vivero directa o columna Origen con -parcela al final)
            $targetViveroId = $this->resolveMappedViveroId($excelVivero, (string)$excelParcela, $viverosMapping, $viveroId);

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

            // Validar existencia de parcela o registrar expansión automática 1..N en viveros incompletos
            if (!array_key_exists($excelParcela, $parcelasMap)) {
                $missingPlotsTracker[$targetViveroId][$excelParcela] = true;
                $viverosCache[$targetViveroId]['parcelasMap'][$excelParcela] = $excelVariedad;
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
                $hasExplicitCarResolution = isset($caracterResolutions[$excelCaracter]) && trim((string)$caracterResolutions[$excelCaracter]) !== '';
                $carCheck = $hasExplicitCarResolution ? trim((string)$caracterResolutions[$excelCaracter]) : $excelCaracter;
                $normCar = $this->normalizeVarietyName($carCheck);
                if (!$hasExplicitCarResolution && !isset($caracteresValidos[$normCar])) {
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

        $missingPlotsSummary = [];
        foreach ($missingPlotsTracker as $vId => $plotsSet) {
            $vObj = $viverosCache[$vId]['vivero'];
            $currentTotal = (int)($vObj->total_parcelas ?? 0);
            $maxNewPlot = max(array_keys($plotsSet));
            $newTotal = max($currentTotal, $maxNewPlot);
            $missingPlotsSummary[] = [
                'vivero_id' => $vId,
                'vivero' => $vObj->identificador_unico,
                'new_plots_count' => count($plotsSet),
                'current_total' => $currentTotal,
                'new_total' => $newTotal
            ];
        }

        return response()->json([
            'varietyConflicts' => array_values($varietyConflicts),
            'projectConflicts' => array_values($projectConflicts),
            'caracterConflicts' => array_values($caracterConflicts),
            'missingPlotsSummary' => $missingPlotsSummary,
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
                $parcelasMap[(int)$p->numero_parcela] = [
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
                $k = $f->id_smbra_cmpo . '_' . (int)$f->prcla . '_' . strtolower(trim($f->vrdad)) . '_' . trim($f->fcha_str);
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
        $detectedProjectsPerVivero = [];
        $detectedCaracteresPerVivero = [];
        $now = Carbon::now();

        DB::connection('sivar')->beginTransaction();
        try {
        // Pre-escaneo de la parcela máxima por vivero en este Excel para completar secuencias 1..N faltantes
        $maxPlotPerVivero = [];
        $parcelaColIdx = $colIndex['parcela'] ?? false;
        $variedadColIdx = $colIndex['variedad'] ?? false;
        $viveroColIdx = $colIndex['vivero'] ?? false;
        if ($parcelaColIdx !== false && $variedadColIdx !== false) {
            for ($r = 1; $r < count($rows); $r++) {
                $rData = $rows[$r];
                if (!isset($rData[$parcelaColIdx]) || !isset($rData[$variedadColIdx]) || trim((string)$rData[$parcelaColIdx]) === '') {
                    continue;
                }
                $pVal = trim((string)$rData[$parcelaColIdx]);
                if (!is_numeric($pVal) || (int)$pVal <= 0) {
                    continue;
                }
                $pInt = (int)$pVal;
                $evVal = ($viveroColIdx !== false && isset($rData[$viveroColIdx])) ? trim((string)$rData[$viveroColIdx]) : null;
                $tVivId = $this->resolveMappedViveroId($evVal, (string)$pInt, $viverosMapping, $viveroId);
                if ($tVivId && isset($viverosCache[$tVivId])) {
                    $maxPlotPerVivero[$tVivId] = max($maxPlotPerVivero[$tVivId] ?? 0, $pInt);
                }
            }
        }

        foreach ($viverosCache as $vId => &$vCacheEntry) {
            $vObj = $vCacheEntry['vivero'];
            $currentTotal = (int)($vObj->total_parcelas ?? 0);
            $desiredTotal = max($currentTotal, $maxPlotPerVivero[$vId] ?? 0);
            if ($desiredTotal <= 0) {
                continue;
            }

            $missingPlotRows = [];
            for ($p = 1; $p <= $desiredTotal; $p++) {
                if (!isset($vCacheEntry['parcelas'][$p])) {
                    $missingPlotRows[] = [
                        'vivero_id' => $vId,
                        'numero_parcela' => $p,
                        'created_at' => $now,
                        'updated_at' => $now
                    ];
                    $vCacheEntry['parcelas'][$p] = [
                        'id_plot_origen' => null,
                        'caracter_id' => null,
                        'variedad_id' => null
                    ];
                }
            }
            if (!empty($missingPlotRows)) {
                foreach (array_chunk($missingPlotRows, 300) as $chunk) {
                    DB::connection('sivar')->table('vivero_parcelas')->insert($chunk);
                }
            }

            // Si el vivero fue creado sin lote_id (viveros previos) y existe el lote en SIVAR, vincularlo
            $resolvedLoteId = $vObj->lote_id;
            if (!$resolvedLoteId && !empty($vObj->ingenio) && !empty($vObj->suerte)) {
                $hacClean = strtolower(preg_replace('/[\s_-]+/', '', trim((string)$vObj->hacienda)));
                $isAurora = strtoupper(trim($vObj->ingenio)) === 'MY' && ($hacClean === 'laaurora' || $hacClean === '620');
                $loteQuery = DB::connection('sivar')->table('lotes')
                    ->whereRaw('UPPER(TRIM(ingenio_codigo)) = ?', [strtoupper(trim($vObj->ingenio))])
                    ->whereRaw('UPPER(TRIM(nombre_lote)) = ?', [strtoupper(trim($vObj->suerte))]);
                if ($isAurora) {
                    $loteQuery->where(function ($q) {
                        $q->whereRaw('TRIM(hacienda_codigo) = ?', ['620'])
                          ->orWhereRaw("LOWER(REPLACE(REPLACE(TRIM(hacienda_codigo), '_', ''), ' ', '')) = 'laaurora'");
                    });
                } elseif (!empty($vObj->hacienda)) {
                    $loteQuery->whereRaw('UPPER(TRIM(hacienda_codigo)) = ?', [strtoupper(trim($vObj->hacienda))]);
                }
                $foundLote = $loteQuery->first();
                if ($foundLote) {
                    $resolvedLoteId = $foundLote->id;
                }
            }

            if ($desiredTotal > $currentTotal || $resolvedLoteId != $vObj->lote_id || empty($vObj->parcela_inicio)) {
                DB::connection('sivar')->table('viveros')
                    ->where('id', $vId)
                    ->update([
                        'total_parcelas' => $desiredTotal,
                        'parcela_inicio' => $vObj->parcela_inicio ?: 1,
                        'lote_id' => $resolvedLoteId,
                        'updated_at' => $now
                    ]);
                $vCacheEntry['vivero']->total_parcelas = $desiredTotal;
                $vCacheEntry['vivero']->lote_id = $resolvedLoteId;

                if ($resolvedLoteId) {
                    $loteRow = DB::connection('sivar')->table('lotes')->where('id', $resolvedLoteId)->first();
                    if ($loteRow && $desiredTotal > (int)($loteRow->total_parcelas_vivero ?? 0)) {
                        DB::connection('sivar')->table('lotes')
                            ->where('id', $resolvedLoteId)
                            ->update(['total_parcelas_vivero' => $desiredTotal, 'updated_at' => $now]);
                    }
                }
            }
        }
        unset($vCacheEntry);

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $parcelaIdx = $colIndex['parcela'] ?? false;
            $variedadIdx = $colIndex['variedad'] ?? false;

            if ($parcelaIdx === false || $variedadIdx === false || !isset($row[$parcelaIdx]) || !isset($row[$variedadIdx]) || trim((string)$row[$parcelaIdx]) === '') {
                continue;
            }

            $viveroIdx = $colIndex['vivero'] ?? false;
            $proyectoIdx = $colIndex['proyecto'] ?? false;
            $excelVivero = $viveroIdx !== false && isset($row[$viveroIdx]) ? trim((string)$row[$viveroIdx]) : null;
            $excelParcelaRaw = trim((string)$row[$parcelaIdx]);
            if (!is_numeric($excelParcelaRaw) || (int)$excelParcelaRaw <= 0) {
                continue;
            }
            $excelParcela = (int)$excelParcelaRaw;
            $excelVariedad = trim((string)$row[$variedadIdx]);
            $excelProyecto = $proyectoIdx !== false && isset($row[$proyectoIdx]) ? trim((string)$row[$proyectoIdx]) : null;

            $targetViveroId = $this->resolveMappedViveroId($excelVivero, (string)$excelParcela, $viverosMapping, $viveroId);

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

            $origenIdx = $colIndex['id_plot_origen'] ?? false;
            $excelOrigen = $origenIdx !== false && isset($row[$origenIdx]) ? trim((string)$row[$origenIdx]) : '';
            if ($excelOrigen !== '') {
                $plotIdOrigen = $this->formatPlotOrigenValue($excelOrigen, $excelParcela, $vivero->identificador_unico);
            } else {
                $plotIdOrigen = ($pRecord && !empty($pRecord['id_plot_origen'])) ? $pRecord['id_plot_origen'] : ($vivero->identificador_unico . '-' . $excelParcela);
            }
            $caracterId = $pRecord ? $pRecord['caracter_id'] : ($vivero->caracter_id ?? null);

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

            if ($rowProyectoId) {
                $detectedProjectsPerVivero[$targetViveroId][$rowProyectoId] = true;
            }

            $parcelaUpdate = ['proyecto_id' => $rowProyectoId, 'updated_at' => $now];
            if ($excelOrigen !== '') {
                $parcelaUpdate['id_plot_origen'] = $plotIdOrigen;
            } elseif (empty($pRecord['id_plot_origen'])) {
                $parcelaUpdate['id_plot_origen'] = $plotIdOrigen;
            }
            $caracterColIdx = $colIndex['caracter'] ?? false;
            $excelCaracter = $caracterColIdx !== false && isset($row[$caracterColIdx]) ? trim((string)$row[$caracterColIdx]) : null;
            $parcelaCaracterId = null;
            $floracionCaracterId = $caracterId;
            if (!empty($excelCaracter)) {
                $resolvedCar = trim((string)($caracterResolutions[$excelCaracter] ?? $excelCaracter));
                $normCar = $this->normalizeVarietyName($resolvedCar);
                if (isset($validCaracteresMap[$normCar])) {
                    $floracionCaracterId = $validCaracteresMap[$normCar];
                } elseif ($resolvedCar !== '') {
                    $newCarId = DB::connection('sivar')->table('caracteres')->insertGetId([
                        'nmbre_crcter' => $resolvedCar,
                    ], 'id_crcter');
                    $validCaracteresMap[$normCar] = $newCarId;
                    $floracionCaracterId = $newCarId;
                }
                $matchedCar = $proyCaracteresMap->first(fn($c) => $c->proyecto_id == $rowProyectoId && $this->normalizeVarietyName($c->nombre) === $normCar)
                    ?? $proyCaracteresMap->first(fn($c) => $this->normalizeVarietyName($c->nombre) === $normCar);
                if ($matchedCar) {
                    $parcelaCaracterId = $matchedCar->id;
                } elseif ($rowProyectoId && $resolvedCar !== '') {
                    $newProyCarId = DB::connection('sivar')->table('proyecto_caracteres')->insertGetId([
                        'proyecto_id' => $rowProyectoId,
                        'nombre' => $resolvedCar,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $newProyCarObj = (object)[
                        'id' => $newProyCarId,
                        'proyecto_id' => $rowProyectoId,
                        'nombre' => $resolvedCar,
                    ];
                    $proyCaracteresMap->push($newProyCarObj);
                    $parcelaCaracterId = $newProyCarId;
                }
            }
            if ($parcelaCaracterId) {
                $parcelaUpdate['caracter_id'] = $parcelaCaracterId;
                $detectedCaracteresPerVivero[$targetViveroId][$parcelaCaracterId] = true;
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

        // Sincronizar aditivamente proyectos y caracteres asociados a los viveros actualizados
        foreach ($detectedProjectsPerVivero as $vId => $pIds) {
            $existingPIds = DB::connection('sivar')->table('vivero_proyectos')
                ->where('vivero_id', $vId)
                ->pluck('proyecto_id')
                ->flip()
                ->toArray();
            foreach (array_keys($pIds) as $pid) {
                if ($pid && !isset($existingPIds[$pid])) {
                    DB::connection('sivar')->table('vivero_proyectos')->insert([
                        'vivero_id' => $vId,
                        'proyecto_id' => $pid,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
                }
            }
        }

        foreach ($detectedCaracteresPerVivero as $vId => $cIds) {
            $existingCIds = DB::connection('sivar')->table('vivero_caracteres')
                ->where('vivero_id', $vId)
                ->pluck('caracter_id')
                ->flip()
                ->toArray();
            foreach (array_keys($cIds) as $cid) {
                if ($cid && !isset($existingCIds[$cid])) {
                    DB::connection('sivar')->table('vivero_caracteres')->insert([
                        'vivero_id' => $vId,
                        'caracter_id' => $cid,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]);
                }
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

    /**
     * Extrae el prefijo del vivero quitando el -parcela final de un ID Plot Origen (ej. CN2025-EESA2-37-20 -> CN2025-EESA2-37).
     */
    private function extractViveroPrefixFromOrigen(string $origen, string $parcela = ''): string
    {
        $val = trim($origen);
        if ($val === '') return '';
        if ($parcela !== '' && str_ends_with($val, '-' . trim($parcela))) {
            return substr($val, 0, -strlen('-' . trim($parcela)));
        }
        // Si tiene al menos 2 guiones y termina en número de parcela, quitar el último segmento
        if (substr_count($val, '-') >= 2 && preg_match('/^(.+)-\d+$/', $val, $m)) {
            return $m[1];
        }
        return $val;
    }

    /**
     * Formatea el id_plot_origen asegurando que conserve el valor del Excel y agregando -parcela solo si venía sin parcela.
     */
    private function formatPlotOrigenValue(string $rawOrigen, $parcelaNum, string $fallbackViveroId): string
    {
        $val = trim($rawOrigen);
        $pStr = trim((string)$parcelaNum);
        if ($val === '') {
            return $fallbackViveroId . '-' . $pStr;
        }
        if (preg_match('/-\d+$/', $val)) {
            return $val;
        }
        return $val . '-' . $pStr;
    }

    /**
     * Resuelve el targetViveroId a partir del mapeo de viveros soportando tanto nombre de vivero como ID Plot con parcela al final.
     */
    private function resolveMappedViveroId(?string $excelVivero, string $excelParcela, array $viverosMapping, $fallbackViveroId = null): ?int
    {
        if (!empty($viverosMapping) && $excelVivero) {
            $candidates = [$excelVivero];
            $stripped = $this->extractViveroPrefixFromOrigen($excelVivero, $excelParcela);
            if ($stripped !== '' && $stripped !== $excelVivero) {
                $candidates[] = $stripped;
            }

            foreach ($candidates as $cand) {
                if (isset($viverosMapping[$cand]) && $viverosMapping[$cand]) {
                    return (int)$viverosMapping[$cand];
                }
                $cleanCand = preg_replace('/[^a-z0-9]/', '', strtolower($cand));
                foreach ($viverosMapping as $kEv => $sId) {
                    if ($sId && preg_replace('/[^a-z0-9]/', '', strtolower($kEv)) === $cleanCand) {
                        return (int)$sId;
                    }
                }
            }
        }
        if ($fallbackViveroId) {
            return (int)$fallbackViveroId;
        }
        return null;
    }

    /**
     * Deduce ingenio, hacienda, suerte y consecutivo a partir de un identificador tipo CN2025-EESA2-37 o MY2026-La Aurora2A-8.
     */
    private function parseLocationFromIdentifier(string $identifier): array
    {
        $id = trim($identifier);
        $ingenio = 'MY';
        $hacienda = 'La Aurora';
        $suerte = '2B';
        $consecutivo = '1';

        if (preg_match('/^([A-Za-z]{2})\d{4}-(.+)-(\d+)$/', $id, $m)) {
            $ingenio = strtoupper($m[1]);
            $mid = trim($m[2]);
            $consecutivo = $m[3];

            if (str_contains($mid, '-')) {
                $parts = explode('-', $mid, 2);
                $hacienda = str_replace('_', ' ', trim($parts[0]));
                $suerte = trim($parts[1]);
            } elseif (preg_match('/^(EESA|La[\s_]*Aurora)(.+)$/i', $mid, $hm)) {
                $hacienda = str_ireplace('eesa', 'EESA', str_replace('_', ' ', trim($hm[1])));
                if (stripos($hacienda, 'aurora') !== false) $hacienda = 'La Aurora';
                $suerte = ltrim(trim($hm[2]), '-_ ');
            } else {
                $hacienda = str_replace('_', ' ', $mid);
            }
        } else {
            if (stripos($id, 'EESA') !== false) {
                $ingenio = 'CN';
                $hacienda = 'EESA';
                $suerte = '2';
            }
            $parts = explode('-', $id);
            if (count($parts) > 1 && ctype_digit(end($parts))) {
                $consecutivo = end($parts);
            }
        }

        return [
            'ingenio' => $ingenio,
            'hacienda' => $hacienda,
            'suerte' => $suerte ?: '1',
            'consecutivo' => $consecutivo,
        ];
    }

    private function getHaciendaVariants(string $ingenio, string $hacienda): array
    {
        $h = trim($hacienda);
        $norm = strtolower(str_replace('_', ' ', $h));
        if ($h === '620' || str_contains($norm, 'aurora')) {
            return ['620', 'La Aurora', 'La_Aurora'];
        }
        return array_values(array_unique([$h, str_replace(' ', '_', $h), str_replace('_', ' ', $h)]));
    }

    private function getCanonicalLoteHacienda(string $ingenio, string $hacienda): string
    {
        $h = trim($hacienda);
        $norm = strtolower(str_replace('_', ' ', $h));
        if (strtoupper(trim($ingenio)) === 'MY' && ($h === '620' || str_contains($norm, 'aurora'))) {
            return '620';
        }
        return $h;
    }
}
