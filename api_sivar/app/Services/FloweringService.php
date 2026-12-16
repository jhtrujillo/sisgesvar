<?php

namespace App\Services;

use App\Models\Flowering;

class FloweringService
{
    /**
     * Get the list of flowerings, either all history or just recent uncompleted ones.
     *
     * @param bool $historico
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getFloweringList(bool $historico, bool $soloDisponibles = false)
    {
        // Aumentar temporalmente el límite de memoria para permitir cargar miles de flores del vivero
        ini_set('memory_limit', '512M');
        
        $query = Flowering::leftJoin('remote_pg_sipro', 'remote_pg_sipro.id_prycto', '=', 'floracion.id_pr')
            ->leftJoin('caracteres', 'caracteres.id_crcter', '=', 'floracion.id_crcter')
            ->leftJoin('proyecto_caracteres', 'proyecto_caracteres.id', '=', 'floracion.id_crcter')
            ->leftJoin('usuario', 'usuario.id_usrio', '=', 'floracion.usrio_edto');
            
        if ($soloDisponibles) {
            $query->where('floracion.estado', '0')
                  ->where('floracion.bolsa_comun', 0);
        } elseif (!$historico) {
            $fechaf = now()->format('Y-m-d');
            $fechai = now()->subDay()->format('Y-m-d');
            $query->where('floracion.estado', '0')
                  ->whereBetween('floracion.fcha', [$fechai, $fechaf]);
        }

        return $query->select(
            'floracion.*',
            'remote_pg_sipro.nm_prycto',
            'remote_pg_sipro.cd_cntble',
            \Illuminate\Support\Facades\DB::raw('COALESCE(caracteres.nmbre_crcter, proyecto_caracteres.nombre) as nmbre_crcter'),
            'usuario.prmer_nmbre',
            'usuario.aplldo'
        )->get();
    }
}
