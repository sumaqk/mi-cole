<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TGaleria;
use App\Models\TGaleriaFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Galerías de fotos (Rutas del Agua). Lectura pública; gestión solo para el Súper usuario.
 * Las rutas de archivo se devuelven relativas a public/: el frontend les antepone API_BASE.
 */
class GaleriaController extends Controller
{
    private const RULES = [
        'title'       => 'required|string|max:150',
        'place'       => 'nullable|string|max:120',
        'audience'    => 'nullable|string|max:40',
        'event_date'  => 'nullable|date',
        'description' => 'nullable|string|max:2000',
        'status'      => 'required|boolean',
    ];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $roles = array_map('trim', explode(',', $request->user()->role ?? ''));
            if (!in_array('Súper usuario', $roles, true)) {
                return response()->json(['success' => false, 'message' => 'Solo el súper usuario puede gestionar galerías.'], 403);
            }
            return $next($request);
        })->except(['publicIndex', 'publicShow']);
    }

    // ── Público ─────────────────────────────────────────────────────────────

    public function publicIndex()
    {
        return response()->json(['success' => true, 'data' => TGaleria::publicadas()->get()->map(fn ($g) => $this->summary($g))]);
    }

    public function publicShow($id)
    {
        return response()->json(['success' => true, 'data' => TGaleria::publicadas()->findOrFail($id)]);
    }

    // ── Panel ───────────────────────────────────────────────────────────────

    public function index()
    {
        $data = TGaleria::with('fotos')->orderByDesc('created_at')->orderBy('id')->get();
        return response()->json(['success' => true, 'data' => $data->map(fn ($g) => $this->summary($g))]);
    }

    public function show($id)
    {
        return response()->json(['success' => true, 'data' => TGaleria::with('fotos')->findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $g = TGaleria::create($request->validate(self::RULES));
        return response()->json(['success' => true, 'data' => $g->fresh('fotos')], 201);
    }

    public function update(Request $request, $id)
    {
        $g = TGaleria::findOrFail($id);
        $g->update($request->validate(self::RULES));
        return response()->json(['success' => true, 'data' => $g->load('fotos')]);
    }

    public function destroy($id)
    {
        $g = TGaleria::findOrFail($id);
        if ($g->is_protected) {
            return response()->json(['success' => false, 'message' => 'Esta galería es original del sitio y no se puede eliminar. Puedes ocultarla.'], 422);
        }
        $g->delete();
        Storage::disk('archivos')->deleteDirectory("galerias/{$g->id}");
        return response()->json(['success' => true]);
    }

    public function setCover(Request $request, $id)
    {
        $g = TGaleria::findOrFail($id);
        $g->cover_id = $g->fotos()->findOrFail($request->input('foto_id'))->id;
        $g->save();
        return response()->json(['success' => true]);
    }

    public function reorder(Request $request, $id)
    {
        $data = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        DB::transaction(function () use ($id, $data) {
            foreach ($data['ids'] as $i => $fotoId) {
                TGaleriaFoto::where('galeria_id', $id)->where('id', $fotoId)->update(['sort_order' => $i]);
            }
        });
        return response()->json(['success' => true]);
    }

    // Una foto por petición: así no se choca con max_file_uploads ni post_max_size del servidor
    public function storeFoto(Request $request, $id)
    {
        $g = TGaleria::findOrFail($id);
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,webp|max:10240',
            'thumb' => 'required|image|mimes:jpeg,png,webp|max:2048',
        ]);

        $photo = $request->file('photo');
        $dir   = "galerias/{$g->id}";
        $name  = Str::random(20);
        $file  = $photo->storeAs($dir, "{$name}.{$photo->extension()}", 'archivos');
        $thumb = $request->file('thumb')->storeAs($dir, "{$name}_thumb.{$request->file('thumb')->extension()}", 'archivos');
        if (!$file || !$thumb) {
            return response()->json(['success' => false, 'message' => 'El servidor no pudo guardar el archivo.'], 500);
        }
        [$w, $h] = getimagesize($photo->getRealPath());

        $foto = $g->fotos()->create([
            'path' => "archivos/{$file}", 'thumb' => "archivos/{$thumb}", 'width' => $w, 'height' => $h,
            'sort_order' => (int) TGaleriaFoto::where('galeria_id', $g->id)->max('sort_order') + 1,
        ]);
        return response()->json(['success' => true, 'data' => $foto->fresh()], 201);
    }

    public function updateFoto(Request $request, $id, $fotoId)
    {
        $foto = TGaleriaFoto::where('galeria_id', $id)->findOrFail($fotoId);
        $foto->update($request->validate(['caption' => 'nullable|string|max:200']));
        return response()->json(['success' => true, 'data' => $foto]);
    }

    public function destroyFoto($id, $fotoId)
    {
        $foto = TGaleriaFoto::where('galeria_id', $id)->findOrFail($fotoId);
        if ($foto->is_protected) {
            return response()->json(['success' => false, 'message' => 'Esta foto es original del sitio y no se puede eliminar.'], 422);
        }
        $foto->delete();
        TGaleria::where('id', $id)->where('cover_id', $foto->id)->update(['cover_id' => null]);
        Storage::disk('archivos')->delete([Str::after($foto->path, 'archivos/'), Str::after($foto->thumb, 'archivos/')]);
        return response()->json(['success' => true]);
    }

    /** Datos del álbum con portada y tres fotos de muestra, sin la lista completa. */
    private function summary(TGaleria $g): array
    {
        $cover = $g->fotos->firstWhere('id', $g->cover_id) ?? $g->fotos->first();
        return collect($g->toArray())->except('fotos')->merge([
            'fotos_count' => $g->fotos->count(),
            'cover'       => $cover,
            'preview'     => $g->fotos->where('id', '!=', $cover?->id)->take(3)->values(),
        ])->all();
    }
}
