<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TInstitution;
use App\Models\TPrestador;
use App\Models\TSistemaAgua;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Prestadores y sistemas de agua (datos DATASS cargados a mano) y su vínculo con cada institución.
 */
class AguaController extends Controller
{
    private const PRESTADOR_RULES = [
        'codigo'                    => 'nullable|string|max:30',
        'name'                      => 'required|string|max:255',
        'tipo'                      => 'nullable|string|max:120',
        'origen'                    => 'nullable|string|max:40',
        'presidente'                => 'nullable|string|max:150',
        'presidente_telefono'       => 'nullable|string|max:30',
        'operador'                  => 'nullable|string|max:150',
        'operador_telefono'         => 'nullable|string|max:30',
        'tesorero'                  => 'nullable|string|max:150',
        'ultima_eleccion'           => 'nullable|date',
        'asociados'                 => 'nullable|integer|min:0',
        'cobra_cuota'               => 'nullable|boolean',
        'cuota_familiar'            => 'nullable|numeric|min:0',
        'inscrito_municipalidad'    => 'nullable|boolean',
        'supervisado_municipalidad' => 'nullable|boolean',
        'fecha_datass'              => 'nullable|date',
        'observacion'               => 'nullable|string|max:2000',
    ];

    private const SISTEMA_RULES = [
        'idPrestador'            => 'nullable|string|exists:tprestador,idPrestador',
        'codigo'                 => 'nullable|string|max:30',
        'name'                   => 'required|string|max:255',
        'centro_poblado'         => 'nullable|string|max:150',
        'ubigeo_ccpp'            => 'nullable|string|max:12',
        'estado_infraestructura' => 'nullable|string|max:40',
        'tipo_sistema'           => 'nullable|string|max:80',
        'agua_24h'               => 'nullable|boolean',
        'tiene_clorador'         => 'nullable|boolean',
        'clora'                  => 'nullable|boolean',
        'tipo_clorador'          => 'nullable|string|max:80',
        'recarga_cloro'          => 'nullable|string|max:40',
        'mide_cloro'             => 'nullable|boolean',
        'poblacion'              => 'nullable|integer|min:0',
        'viviendas'              => 'nullable|integer|min:0',
        'observacion'            => 'nullable|string|max:2000',
    ];

    // ── Prestadores ─────────────────────────────────────────────────────────

    public function prestadores()
    {
        $data = TPrestador::withCount('tSistemaAgua as sistemas_count')->orderBy('name')->get();
        $counts = $this->institutionCounts('idPrestador');
        $data->each(fn ($p) => $p->instituciones_count = $counts[$p->idPrestador] ?? 0);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function storePrestador(Request $request)
    {
        $data = $request->validate(self::PRESTADOR_RULES);
        $p = new TPrestador($data);
        $p->idPrestador = uniqid();
        $p->save();

        return response()->json(['success' => true, 'data' => $p], 201);
    }

    public function updatePrestador(Request $request, $id)
    {
        $p = TPrestador::find($id);
        if (!$p) return response()->json(['success' => false, 'message' => 'Prestador no encontrado.'], 404);

        $data = $request->validate(self::PRESTADOR_RULES);
        DB::transaction(function () use ($p, $data) {
            $p->fill($data)->save();
            // `lender` es el texto que usan reportes y pantallas antiguas: se mantiene igual al nombre del prestador
            TInstitution::where('idPrestador', $p->idPrestador)->update(['lender' => $p->name]);
        });

        return response()->json(['success' => true, 'data' => $p]);
    }

    public function destroyPrestador($id)
    {
        $p = TPrestador::find($id);
        if (!$p) return response()->json(['success' => false, 'message' => 'Prestador no encontrado.'], 404);

        DB::transaction(function () use ($p) {
            // Los colegios conservan el nombre en `lender`; solo se suelta el vínculo
            TInstitution::where('idPrestador', $p->idPrestador)->update(['idPrestador' => null]);
            TSistemaAgua::where('idPrestador', $p->idPrestador)->update(['idPrestador' => null]);
            $p->delete();
        });

        return response()->json(['success' => true]);
    }

    // ── Sistemas de agua ────────────────────────────────────────────────────

    public function sistemas()
    {
        $data = TSistemaAgua::with('tPrestador:idPrestador,name')->orderBy('name')->get();
        $counts = $this->institutionCounts('idSistema');
        $data->each(fn ($s) => $s->instituciones_count = $counts[$s->idSistema] ?? 0);

        return response()->json(['success' => true, 'data' => $data]);
    }

    // tinstitution está en utf8mb4_general_ci y las tablas de agua en unicode_ci: un withCount las compara
    // en SQL y MySQL da "Illegal mix of collations". Contando aparte no se cruzan columnas.
    private function institutionCounts(string $column): array
    {
        return TInstitution::whereNotNull($column)
            ->groupBy($column)
            ->pluck(DB::raw('count(*)'), $column)
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    public function storeSistema(Request $request)
    {
        $data = $request->validate(self::SISTEMA_RULES);
        $sis = new TSistemaAgua($data);
        $sis->idSistema = uniqid();
        $sis->save();

        return response()->json(['success' => true, 'data' => $sis->load('tPrestador:idPrestador,name')], 201);
    }

    public function updateSistema(Request $request, $id)
    {
        $sis = TSistemaAgua::find($id);
        if (!$sis) return response()->json(['success' => false, 'message' => 'Sistema no encontrado.'], 404);

        $sis->fill($request->validate(self::SISTEMA_RULES))->save();

        return response()->json(['success' => true, 'data' => $sis->load('tPrestador:idPrestador,name')]);
    }

    public function destroySistema($id)
    {
        $sis = TSistemaAgua::find($id);
        if (!$sis) return response()->json(['success' => false, 'message' => 'Sistema no encontrado.'], 404);

        DB::transaction(function () use ($sis) {
            TInstitution::where('idSistema', $sis->idSistema)->update(['idSistema' => null]);
            $sis->delete();
        });

        return response()->json(['success' => true]);
    }

    // ── Vínculo con la institución ──────────────────────────────────────────

    public function institutionWater($id)
    {
        $inst = TInstitution::with(['tPrestador', 'tSistemaAgua.tPrestador:idPrestador,name'])->find($id);
        if (!$inst) return response()->json(['success' => false, 'message' => 'No encontrada.'], 404);

        return response()->json(['success' => true, 'data' => [
            'prestador' => $inst->tPrestador,
            'sistema'   => $inst->tSistemaAgua,
        ]]);
    }

    public function linkInstitution(Request $request, $id)
    {
        $inst = TInstitution::find($id);
        if (!$inst) return response()->json(['success' => false, 'message' => 'No encontrada.'], 404);

        $data = $request->validate([
            'idPrestador' => 'nullable|string|exists:tprestador,idPrestador',
            'idSistema'   => 'nullable|string|exists:tsistema_agua,idSistema',
        ]);

        $inst->idPrestador = $data['idPrestador'] ?? null;
        $inst->idSistema   = $data['idSistema'] ?? null;
        if ($inst->idPrestador) $inst->lender = TPrestador::find($inst->idPrestador)->name;
        $inst->save();

        return $this->institutionWater($id);
    }
}
