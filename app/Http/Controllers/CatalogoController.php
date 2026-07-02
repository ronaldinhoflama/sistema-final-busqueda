<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TipoDocumento;
use App\Models\Departamento;
use App\Models\ArchivadoEn;
use App\Models\Correspondencia;

class CatalogoController extends Controller
{
    // ══════════════ TIPOS DE DOCUMENTO ══════════════

    public function tipos(Request $request)
    {
        $tipos = TipoDocumento::orderBy('tipo')->get();
        if ($request->wantsJson()) return response()->json($tipos);
        return view('documents.tipos', compact('tipos'));
    }

    public function storeTipo(Request $request)
    {
        $request->validate([
            'tipo' => 'required|string|max:100|unique:tipo_documento,tipo',
        ], [
            'tipo.required' => 'El nombre del tipo es obligatorio.',
            'tipo.unique'   => 'Ya existe ese tipo de documento.',
        ]);

        $tipo = TipoDocumento::create(['tipo' => $request->tipo]);

        if ($request->wantsJson()) return response()->json(['ok' => true, 'item' => $tipo]);
        return redirect()->route('tipos.index')->with('ok', 'Tipo creado.');
    }

    public function updateTipo(Request $request, int $id)
    {
        $tipo = TipoDocumento::findOrFail($id);
        $request->validate([
            'tipo' => "required|string|max:100|unique:tipo_documento,tipo,{$id},id_tipo",
        ]);
        $tipo->update(['tipo' => $request->tipo]);

        if ($request->wantsJson()) return response()->json(['ok' => true, 'item' => $tipo]);
        return redirect()->route('tipos.index')->with('ok', 'Tipo actualizado.');
    }

    public function destroyTipo(int $id)
    {
        if (Correspondencia::where('id_tipo', $id)->exists()) {
            $msg = 'No se puede eliminar: hay correspondencia usando este tipo.';
            if (request()->wantsJson()) return response()->json(['ok' => false, 'error' => $msg], 422);
            return redirect()->route('tipos.index')->with('error', $msg);
        }

        TipoDocumento::findOrFail($id)->delete();
        if (request()->wantsJson()) return response()->json(['ok' => true]);
        return redirect()->route('tipos.index')->with('ok', 'Tipo eliminado.');
    }

    // ══════════════ DEPARTAMENTOS ══════════════

    public function departamentos(Request $request)
    {
        $departamentos = Departamento::orderBy('nombre')->get();
        if ($request->wantsJson()) return response()->json($departamentos);
        return view('documents.departamentos', compact('departamentos'));
    }

    public function storeDepartamento(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:100|unique:departamentos,nombre',
        ], [
            'nombre.required' => 'El nombre del departamento es obligatorio.',
            'nombre.unique'   => 'Ya existe ese departamento.',
        ]);

        $depto = Departamento::create(['nombre' => $request->nombre]);

        if ($request->wantsJson()) return response()->json(['ok' => true, 'item' => $depto]);
        return redirect()->route('departamentos.index')->with('ok', 'Departamento creado.');
    }

    public function updateDepartamento(Request $request, int $id)
    {
        $depto = Departamento::findOrFail($id);
        $request->validate([
            'nombre' => "required|string|max:100|unique:departamentos,nombre,{$id},id_departamento",
        ]);
        $depto->update(['nombre' => $request->nombre]);

        if ($request->wantsJson()) return response()->json(['ok' => true, 'item' => $depto]);
        return redirect()->route('departamentos.index')->with('ok', 'Departamento actualizado.');
    }

    public function destroyDepartamento(int $id)
    {
        if (Correspondencia::where('id_departamento', $id)->exists()) {
            $msg = 'No se puede eliminar: hay correspondencia usando este departamento.';
            if (request()->wantsJson()) return response()->json(['ok' => false, 'error' => $msg], 422);
            return redirect()->route('departamentos.index')->with('error', $msg);
        }

        Departamento::findOrFail($id)->delete();
        if (request()->wantsJson()) return response()->json(['ok' => true]);
        return redirect()->route('departamentos.index')->with('ok', 'Departamento eliminado.');
    }

    // ══════════════ ARCHIVADORES ══════════════

    public function archivadores(Request $request)
    {
        $archivos = ArchivadoEn::orderBy('nombre')->get();
        if ($request->wantsJson()) return response()->json($archivos);
        return view('documents.archivos', compact('archivos'));
    }

    public function storeArchivador(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:100|unique:archivado_en,nombre',
        ], [
            'nombre.required' => 'El nombre de la ubicación es obligatorio.',
            'nombre.unique'   => 'Ya existe esa ubicación.',
        ]);

        $arch = ArchivadoEn::create(['nombre' => $request->nombre]);

        if ($request->wantsJson()) return response()->json(['ok' => true, 'item' => $arch]);
        return redirect()->route('archivos.index')->with('ok', 'Ubicación creada.');
    }

    public function updateArchivador(Request $request, int $id)
    {
        $arch = ArchivadoEn::findOrFail($id);
        $request->validate([
            'nombre' => "required|string|max:100|unique:archivado_en,nombre,{$id},id_archivador",
        ]);
        $arch->update(['nombre' => $request->nombre]);

        if ($request->wantsJson()) return response()->json(['ok' => true, 'item' => $arch]);
        return redirect()->route('archivos.index')->with('ok', 'Ubicación actualizada.');
    }

    public function destroyArchivador(int $id)
    {
        if (Correspondencia::where('id_archivador', $id)->exists()) {
            $msg = 'No se puede eliminar: hay correspondencia usando esta ubicación.';
            if (request()->wantsJson()) return response()->json(['ok' => false, 'error' => $msg], 422);
            return redirect()->route('archivos.index')->with('error', $msg);
        }

        ArchivadoEn::findOrFail($id)->delete();
        if (request()->wantsJson()) return response()->json(['ok' => true]);
        return redirect()->route('archivos.index')->with('ok', 'Ubicación eliminada.');
    }
}