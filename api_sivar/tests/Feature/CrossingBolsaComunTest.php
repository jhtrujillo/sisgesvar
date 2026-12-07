<?php

namespace Tests\Feature;

use App\Http\Controllers\CrossingController;
use App\Http\Controllers\ViveroController;
use App\Models\User;
use App\Services\CrossingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CrossingBolsaComunTest extends TestCase
{
    protected CrossingService $crossingService;
    protected CrossingController $crossingController;
    protected ViveroController $viveroController;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crossingService = app(CrossingService::class);
        $this->crossingController = app(CrossingController::class);
        $this->viveroController = app(ViveroController::class);

        DB::connection('sivar')->beginTransaction();
    }

    protected function tearDown(): void
    {
        while (DB::connection('sivar')->transactionLevel() > 0) {
            DB::connection('sivar')->rollBack();
        }
        parent::tearDown();
    }

    private function pickAvailableFlowers(int $limit = 3): \Illuminate\Support\Collection
    {
        $rows = DB::connection('sivar')->table('floracion')
            ->where('estado', '0')
            ->orderByDesc('id_flrcion')
            ->limit($limit)
            ->get();

        $this->assertCount($limit, $rows, "Se requieren al menos {$limit} flores disponibles en floracion para las pruebas.");
        return $rows;
    }

    public function test_timezone_is_colombia(): void
    {
        $this->assertSame('America/Bogota', config('app.timezone'));
    }

    public function test_get_caracteres_por_proyecto_uses_canonical_caracteres_without_id_collision(): void
    {
        $flower = $this->pickAvailableFlowers(1)->first();
        $today = Carbon::today()->format('Y-m-d');

        // id_crcter = 39 es "SLR Roya" en caracteres, mientras proyecto_caracteres.id = 39 es "Dobles haploides"
        DB::connection('sivar')->table('floracion')
            ->where('id_flrcion', $flower->id_flrcion)
            ->update([
                'id_pr' => 84,
                'id_crcter' => 39,
                'bolsa_comun' => 0,
                'estado' => '0',
                'fcha' => $today,
            ]);

        $response = $this->viveroController->getCaracteresPorProyecto(84);
        $this->assertSame(200, $response->getStatusCode());

        $items = json_decode($response->getContent(), true);
        $doblesHaploides = collect($items)->first(fn($c) => mb_strtoupper(trim($c['nombre'] ?? '')) === 'DOBLES HAPLOIDES');
        $slrRoya = collect($items)->first(fn($c) => (int)($c['id_crcter'] ?? 0) === 39);

        if ($doblesHaploides) {
            $this->assertSame(0, (int)$doblesHaploides['total_flores'], 'Dobles haploides no debe heredar flores de SLR Roya (id_crcter=39).');
        }
        $this->assertNotNull($slrRoya, 'SLR Roya (id_crcter=39) debe aparecer en caracteres del proyecto.');
        $this->assertGreaterThanOrEqual(1, (int)$slrRoya['total_flores']);
    }

    public function test_aplicar_filtro_caracter_does_not_leak_colliding_ids(): void
    {
        $method = new \ReflectionMethod(CrossingService::class, 'aplicarFiltroCaracter');
        $method->setAccessible(true);

        $q39 = DB::connection('sivar')->table('floracion');
        $method->invoke($this->crossingService, $q39, '39');
        $this->assertSame([39], $q39->getBindings());

        $q19 = DB::connection('sivar')->table('floracion');
        $method->invoke($this->crossingService, $q19, '19');
        $this->assertSame([19], $q19->getBindings());
    }

    public function test_asignar_flores_preserves_canonical_caracter_destino_and_null_caracter(): void
    {
        $two = $this->pickAvailableFlowers(2);
        $today = Carbon::today()->format('Y-m-d');
        $idOlder = min($two[0]->id_flrcion, $two[1]->id_flrcion);
        $idNewer = max($two[0]->id_flrcion, $two[1]->id_flrcion);
        $varName = 'M 1156/66';

        // Dos flores de la misma variedad con caracteres distintos: NULL vs 39
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $idOlder)->update([
            'vrdad' => $varName,
            'id_pr' => 84,
            'id_crcter' => null,
            'sxo' => 'Hembra',
            'polen' => 0,
            'bolsa_comun' => 1,
            'estado' => '0',
            'fcha' => $today,
        ]);
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $idNewer)->update([
            'vrdad' => $varName,
            'id_pr' => 84,
            'id_crcter' => 39,
            'sxo' => 'Hembra',
            'polen' => 0,
            'bolsa_comun' => 1,
            'estado' => '0',
            'fcha' => $today,
        ]);

        // 1. Asignar explícitamente la fila id_crcter=NULL a proyecto destino por cd_cntble ('010105' -> id_prycto)
        $destCode = trim((string) DB::connection('sivar')->table('remote_pg_sipro')->where('id_prycto', 86)->value('cd_cntble'));
        $res1 = $this->crossingService->asignarFloresAProyecto([
            'vrdad' => $varName,
            'id_pr_origen' => 84,
            'id_crcter' => null,
            'sxo' => 'Hembra',
            'polen' => 0,
            'proyecto_destino' => $destCode,
            'bolsa_comun' => 1,
            'cantidad' => 1,
        ]);

        $this->assertTrue($res1['status']);
        $this->assertSame(86, (int)$res1['target_project_id']);

        $olderAfter = DB::connection('sivar')->table('floracion')->where('id_flrcion', $idOlder)->first();
        $newerAfter = DB::connection('sivar')->table('floracion')->where('id_flrcion', $idNewer)->first();
        $this->assertSame(86, (int)$olderAfter->id_pr, 'Debe mover la flor con id_crcter=NULL.');
        $this->assertSame(0, (int)$olderAfter->bolsa_comun);
        $this->assertSame(84, (int)$newerAfter->id_pr, 'NO debe robar la flor con id_crcter=39.');
        $this->assertSame(1, (int)$newerAfter->bolsa_comun);

        // 2. Asignar la flor restante con caracter_destino = "19" (colisiona con proyecto_caracteres) -> debe quedar en caracteres.id_crcter = 19
        $res2 = $this->crossingService->asignarFloresAProyecto([
            'vrdad' => $varName,
            'id_pr_origen' => 84,
            'id_crcter' => 39,
            'sxo' => 'Hembra',
            'polen' => 0,
            'proyecto_destino' => $destCode,
            'bolsa_comun' => 1,
            'cantidad' => 1,
            'caracter_destino' => '19',
        ]);
        $this->assertTrue($res2['status']);
        $newerAfter2 = DB::connection('sivar')->table('floracion')->where('id_flrcion', $idNewer)->first();
        $this->assertSame(19, (int)$newerAfter2->id_crcter, 'caracter_destino debe respetar caracteres.id_crcter = 19.');
    }

    public function test_devolver_y_enviar_libres_no_resurrect_expired_and_respect_caracter_filter(): void
    {
        $three = $this->pickAvailableFlowers(3);
        $today = Carbon::today()->format('Y-m-d');
        $oldDate = Carbon::today()->subDays(30)->format('Y-m-d');

        // Flor 0: vencida en proyecto 84 (carácter 39)
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[0]->id_flrcion)->update([
            'vrdad' => 'TEST_EXPIRED_VAR',
            'id_pr' => 84,
            'id_crcter' => 39,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $oldDate,
        ]);
        // Flor 1: vigente hoy en proyecto 84 (carácter 39)
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[1]->id_flrcion)->update([
            'vrdad' => 'TEST_ACTIVE_CAR39',
            'id_pr' => 84,
            'id_crcter' => 39,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $today,
        ]);
        // Flor 2: vigente hoy en proyecto 84 (carácter 40)
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[2]->id_flrcion)->update([
            'vrdad' => 'TEST_ACTIVE_CAR40',
            'id_pr' => 84,
            'id_crcter' => 40,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $today,
        ]);

        // 1. devolverFloresABolsaComun NO debe resucitar la flor vencida
        $devRes = $this->crossingService->devolverFloresABolsaComun([
            'vrdad' => 'TEST_EXPIRED_VAR',
            'proyecto' => 84,
            'id_crcter' => 39,
            'cantidad' => 1,
        ]);
        $this->assertFalse($devRes['status']);

        // 2. enviarFloresLibresABolsaComun con caracter='39' solo debe enviar Flor 1, dejando intactas Flor 0 (vencida) y Flor 2 (carácter 40)
        $cd84 = trim((string) DB::connection('sivar')->table('remote_pg_sipro')->where('id_prycto', 84)->value('cd_cntble'));
        $req = Request::create('/api/crossing/programming/send_free_to_common_bag', 'POST', [
            'proyecto' => $cd84,
            'caracter' => '39',
        ]);
        $resp = $this->crossingController->enviarFloresLibresABolsaComun($req);
        $payload = json_decode($resp->getContent(), true);

        $this->assertSame(200, $resp->getStatusCode());
        $this->assertSame(1, (int)$payload['updated_count']);

        $f0 = DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[0]->id_flrcion)->first();
        $f1 = DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[1]->id_flrcion)->first();
        $f2 = DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[2]->id_flrcion)->first();

        $this->assertSame(0, (int)$f0->bolsa_comun, 'Flor vencida no debe enviarse a Bolsa Común.');
        $this->assertSame(1, (int)$f1->bolsa_comun, 'Flor activa de carácter 39 sí debe enviarse.');
        $this->assertSame(0, (int)$f2->bolsa_comun, 'Flor activa de otro carácter (40) no debe enviarse.');
    }

    public function test_manual_send_to_common_bag_handles_null_caracter_safely(): void
    {
        $flower = $this->pickAvailableFlowers(1)->first();
        $today = Carbon::today()->format('Y-m-d');

        DB::connection('sivar')->table('floracion')->where('id_flrcion', $flower->id_flrcion)->update([
            'id_pr' => 84,
            'id_crcter' => null,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $today,
        ]);

        $req = Request::create('/api/crossing/programming/manual_send_to_common_bag', 'POST', [
            'tipo_filtro' => 'caracter',
            'valor_filtro' => '__NULL__',
            'cantidad' => 1,
            'solo_recientes' => true,
        ]);
        $resp = $this->crossingController->manualSendToCommonBag($req);
        $this->assertSame(200, $resp->getStatusCode());
        $data = json_decode($resp->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(1, (int)$data['updated_count']);
    }

    public function test_vaciar_bolsa_comun_and_vaciar_todas_enforce_roles(): void
    {
        $regularUser = User::whereRaw("LOWER(COALESCE(lgin, '')) <> 'estuvar4'")
            ->whereRaw("LOWER(COALESCE(email, '')) NOT IN ('lolopez@cenicana.org', 'jhtrujillo@cenicana.org')")
            ->first();

        if ($regularUser) {
            auth('api')->setUser($regularUser);
            $rBolsa = $this->crossingController->vaciarBolsaComun(new Request());
            $rTodas = $this->crossingController->vaciarTodasLasFlores(new Request());
            $this->assertSame(403, $rBolsa->getStatusCode());
            $this->assertSame(403, $rTodas->getStatusCode());
        }

        $jefe = User::whereRaw("LOWER(lgin) = 'estuvar4'")->first();
        if ($jefe) {
            auth('api')->setUser($jefe);
            $rBolsaOk = $this->crossingController->vaciarBolsaComun(new Request());
            $this->assertSame(200, $rBolsaOk->getStatusCode());
        }
    }

    public function test_suggestion_crossings_per_project_unifies_duplicate_caracter_rows_and_handles_cd_cntble_and_general(): void
    {
        $two = $this->pickAvailableFlowers(2);
        $today = Carbon::today()->format('Y-m-d');
        $varName = 'CP 83 Mis # 15';
        $cd84 = trim((string) DB::connection('sivar')->table('remote_pg_sipro')->where('id_prycto', 84)->value('cd_cntble'));

        DB::connection('sivar')->table('floracion')->where('id_flrcion', $two[0]->id_flrcion)->update([
            'vrdad' => $varName,
            'id_pr' => 84,
            'id_crcter' => 39,
            'sxo' => 'Hembra',
            'polen' => 0,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $today,
        ]);
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $two[1]->id_flrcion)->update([
            'vrdad' => $varName,
            'id_pr' => 84,
            'id_crcter' => 40,
            'sxo' => 'Hembra',
            'polen' => 0,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $today,
        ]);

        // Debe aceptar cd_cntble ("010106") y unificar en 1 sola fila de viabilidades para la misma variedad
        $resp = $this->crossingService->suggestionCrossingsPerProject($cd84, $cd84, 'CC 85-92', 'Semiseco', null);
        $this->assertSame(200, $resp->getStatusCode());
        $data = json_decode($resp->getContent(), true);
        $matchingRows = array_filter($data['flores_bg'] ?? [], fn($f) => ($f['vrdad'] ?? '') === $varName);
        $this->assertCount(1, $matchingRows, 'La misma variedad con 2 caracteres distintos debe unificarse en 1 sola fila.');

        // "General" no debe lanzar error 22P02
        $respGen = $this->crossingService->suggestionCrossingsPerProject('General', 'General', 'CC 85-92', 'Semiseco', null);
        $this->assertSame(200, $respGen->getStatusCode());
    }

    public function test_generate_matrix_never_leaks_other_projects_or_bolsa_comun(): void
    {
        $two = $this->pickAvailableFlowers(2);
        $today = Carbon::today()->format('Y-m-d');
        $cd84 = trim((string) DB::connection('sivar')->table('remote_pg_sipro')->where('id_prycto', 84)->value('cd_cntble'));
        $cd86 = trim((string) DB::connection('sivar')->table('remote_pg_sipro')->where('id_prycto', 86)->value('cd_cntble'));

        // Poner todas las flores de hoy del proyecto 86 fuera de juego, dejando 1 en Bolsa Común (86) y 1 propia en proyecto 84
        DB::connection('sivar')->table('floracion')
            ->where('id_pr', 86)
            ->whereBetween('fcha', [Carbon::yesterday()->format('Y-m-d'), $today])
            ->update(['estado' => '1']);

        DB::connection('sivar')->table('floracion')->where('id_flrcion', $two[0]->id_flrcion)->update([
            'vrdad' => 'ONLY_IN_BOLSA_86',
            'id_pr' => 86,
            'bolsa_comun' => 1,
            'estado' => '0',
            'fcha' => $today,
        ]);
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $two[1]->id_flrcion)->update([
            'vrdad' => 'PRIVATE_IN_84',
            'id_pr' => 84,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $today,
        ]);

        $resp = $this->crossingService->generateMatrix($cd86, $cd86, 'CC 85-92', 'Semiseco', null);
        $data = json_decode($resp->getContent(), true);
        $this->assertSame(200, $resp->getStatusCode());
        $this->assertEmpty($data['flores'] ?? [], 'Proyecto sin flores propias activas no debe filtrar flores de Bolsa Común ni de otros proyectos.');

        // Mientras tanto, crossingInitialData SÍ debe incluir al proyecto 86 con bolsa_flores >= 1
        $init = $this->crossingService->crossingInitialData();
        $proj86 = $init->firstWhere('id_prycto', 86);
        $this->assertNotNull($proj86);
        $this->assertGreaterThanOrEqual(1, (int)$proj86->bolsa_flores);
        $this->assertNotSame('', $cd84);
    }

    public function test_guardar_cruzamiento_saves_emasculado_and_never_consumes_bolsa_or_expired_flowers(): void
    {
        $three = $this->pickAvailableFlowers(3);
        $today = Carbon::today()->format('Y-m-d');
        $oldDate = Carbon::today()->subDays(45)->format('Y-m-d');

        // Flor 0: propia hoy (Madre)
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[0]->id_flrcion)->update([
            'vrdad' => 'TEST_MADRE_EMASC',
            'id_pr' => 84,
            'id_crcter' => 39,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $today,
        ]);
        // Flor 1: en Bolsa Común hoy (Padre — NO debe consumirse al guardar en proyecto 84)
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[1]->id_flrcion)->update([
            'vrdad' => 'TEST_PADRE_BOLSA',
            'id_pr' => 84,
            'id_crcter' => 39,
            'bolsa_comun' => 1,
            'estado' => '0',
            'fcha' => $today,
        ]);
        // Flor 2: vencida de hace 45 días (NO debe consumirse)
        DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[2]->id_flrcion)->update([
            'vrdad' => 'TEST_PADRE_BOLSA',
            'id_pr' => 84,
            'id_crcter' => 39,
            'bolsa_comun' => 0,
            'estado' => '0',
            'fcha' => $oldDate,
        ]);

        $ponderadoKey = 'TEST_AUDIT_POND_' . uniqid();
        $req = Request::create('/api/crossing/programming/save_crossing', 'POST', [
            'crossings' => [
                [
                    'madre' => 'TEST_MADRE_EMASC_84_39',
                    'padres' => 'TEST_PADRE_BOLSA_84_39',
                    'observaciones' => 'Prueba auditoria',
                    'id_ponderados' => $ponderadoKey,
                    'proyectos' => '84',
                    'autofecundado' => 0,
                    'emasculado' => true,
                    'flores_madre' => 1,
                    'flores_padre' => 1,
                ],
                [
                    'madre' => 'TEST_MADRE_EMASC_84_39',
                    'padres' => 'TEST_MADRE_EMASC_84_39',
                    'observaciones' => 'Auto prueba',
                    'id_ponderados' => $ponderadoKey,
                    'proyectos' => '84',
                    'autofecundado' => 1,
                    'flores_madre' => 0,
                    'flores_padre' => 0,
                ],
            ],
        ]);

        $resp = $this->crossingController->guardarCruzamiento($req);
        $this->assertSame(200, $resp->getStatusCode());

        $saved = DB::connection('sivar')->table('cruzamientos')->where('id_ponderados', $ponderadoKey)->get();
        $this->assertCount(2, $saved);

        $cross = $saved->firstWhere('vrdad_pdre1', 'TEST_PADRE_BOLSA');
        $self = $saved->firstWhere('vrdad_pdre1', 'TEST_MADRE_EMASC');

        $this->assertStringContainsString('[EMASCULAR MADRE]', (string)$cross->obsrvcnes);
        $this->assertSame((int)$three[0]->id_flrcion, (int)$cross->id_flrcion_mdre);
        $this->assertNull($cross->id_flrcion_pdre1, 'No debe consumir flores en Bolsa Común ni flores vencidas.');
        $this->assertStringContainsString('[AUTOFECUNDACIÓN]', (string)$self->obsrvcnes);
        $this->assertNull($self->id_flrcion_mdre);

        $f0 = DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[0]->id_flrcion)->first();
        $f1 = DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[1]->id_flrcion)->first();
        $f2 = DB::connection('sivar')->table('floracion')->where('id_flrcion', $three[2]->id_flrcion)->first();
        $this->assertSame('1', (string)$f0->estado);
        $this->assertSame('0', (string)$f1->estado, 'La flor en Bolsa Común debe seguir libre.');
        $this->assertSame('0', (string)$f2->estado, 'La flor vencida no debe ser tocada.');
    }

    public function test_crossing_list_global_search_handles_numeric_id_in_postgres(): void
    {
        $page = $this->crossingService->crossingList(5, '100', null);
        $this->assertIsInt($page->total());
    }
}
