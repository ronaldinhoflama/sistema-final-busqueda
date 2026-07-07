<?php

namespace App\Http\Controllers;

use App\Models\ArchivadoEn;
use App\Models\Departamento;
use App\Models\Correspondencia;
use App\Models\TipoDocumento;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CorrespondenciaController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->q;
        $tipo = $request->tipo;
        $depto = $request->depto;
        $facultad = $request->facultad;
        $programa = $request->programa;
        $desde = $request->desde;
        $hasta = $request->hasta;
        $id_usuario_recibido = $request->id_usuario_recibido;
        $id_usuario_asignado = $request->id_usuario_asignado;
        $id_archivador = $request->id_archivador;

        $correspondencias = Correspondencia::with([
            'tipo',
            'archivador',
            'departamento',
            'usuario.persona',
            'usuarioRecibido.persona',
            'usuarioAsignado.persona',
        ])
        ->buscar($q)
        ->entreFechas($desde, $hasta)
        ->when($tipo, function ($query) use ($tipo) {
            $query->where('id_tipo', $tipo);
        })
        ->when($depto, function ($query) use ($depto) {
            $query->where('id_departamento', $depto);
        })
        ->when($facultad, function ($query) use ($facultad) {
            $query->where('id_facultad', $facultad);
        })
        ->when($programa, function ($query) use ($programa) {
            $query->where('id_programa', $programa);
        })
        ->when($id_usuario_recibido, function ($query) use ($id_usuario_recibido) {
            $query->where('id_usuario_recibido', $id_usuario_recibido);
        })
        ->when($id_usuario_asignado, function ($query) use ($id_usuario_asignado) {
            $query->where('id_usuario_asignado', $id_usuario_asignado);
        })
        ->when($id_archivador, function ($query) use ($id_archivador) {
            $query->where('id_archivador', $id_archivador);
        })
        ->orderByDesc('fecha')
        ->orderByDesc('hora')
        ->paginate(20)
        ->withQueryString();

        $tipos = TipoDocumento::orderBy('tipo')->get();
        $departamentos = Departamento::orderBy('nombre')->get();
        $archivadores = ArchivadoEn::orderBy('nombre')->get();
        
        $personal = Usuario::with('persona')->where('activo', true)->orderBy('id_usuario')->get();
        
        $usuariosRecibieron = Usuario::with('persona')
            ->whereIn('id_usuario', function($subquery) {
                $subquery->select('id_usuario_recibido')->from('correspondencia');
            })
            ->orderBy('id_usuario')
            ->get();

        $facultades = DB::table('alm_programas_facultades')->orderBy('facultad')->get();
        $programas  = DB::table('alm_programas')->orderBy('programa')->get();

        return view('documents.central_documentos', compact(
            'correspondencias', 'tipos', 'departamentos',
            'archivadores', 'facultades', 'programas', 'personal', 'usuariosRecibieron',
            'q', 'tipo', 'depto', 'desde', 'hasta', 'facultad', 'programa', 
            'id_usuario_recibido', 'id_usuario_asignado', 'id_archivador'
        ));
    }

    private function reglas(?int $idActual = null): array
    {
        return [
            'codigo' => [
                'required', 'string', 'max:50',
                Rule::unique('correspondencia', 'codigo')->ignore($idActual, 'id_correspondencia'),
            ],
            'detalle' => 'required|string',
            'fecha' => 'nullable|date',
            'hora' => 'nullable',
            'horas' => 'nullable|integer|min:0',
            'id_tipo' => 'nullable|exists:tipo_documento,id_tipo',
            'id_departamento' => 'nullable|exists:departamentos,id_departamento',
            'id_facultad' => 'nullable',
            'id_programa' => 'nullable',
            'documento' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'id_archivador' => 'nullable|exists:archivado_en,id_archivador',
            'providencia' => 'nullable|string',
            'ruta_destino' => 'nullable|string|max:150',
            'procedencia_check' => [
                function ($attribute, $value, $fail) {
                    if (!request('id_departamento') && !request('id_facultad') && !request('id_programa')) {
                        $fail('Debes indicar al menos una Procedencia: Departamento, Facultad o Carrera.');
                    }
                },
            ],
        ];
    }

    public function store(Request $request)
    {
        $request->validate($this->reglas());

        $data = $request->only([
            'codigo', 'detalle', 'horas',
            'id_tipo', 'id_departamento', 'id_facultad', 'id_programa',
        ]);

        $data['fecha'] = $request->filled('fecha') ? $request->fecha : now()->toDateString();
        $data['hora'] = $request->filled('hora') ? $request->hora : now()->format('H:i:s');
        $data['estado'] = 'recibido';
        $data['id_usuario'] = Auth::id();
        $data['id_usuario_recibido'] = Auth::id();
        $data['recibido_por'] = Auth::user()->persona ? Auth::user()->persona->nombre : Auth::user()->usuario;

        if ($request->hasFile('documento')) {
            $file = $request->file('documento');
            $data['documento_nombre'] = $file->getClientOriginalName();
            $data['documento_mime']   = $file->getMimeType();
            $data['documento_img']    = base64_encode(file_get_contents($file->getRealPath()));
        }

        $item = Correspondencia::create($data);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'item' => $item]);
        }

        return redirect()->route('correspondencias.index')->with('ok', 'Correspondencia registrada con éxito.');
    }

    public function show(int $id)
    {
        $c = Correspondencia::with([
            'tipo',
            'archivador',
            'departamento',
            'usuario.persona',
            'usuarioRecibido.persona',
            'usuarioAsignado.persona',
        ])->findOrFail($id);
        return response()->json($c);
    }

    public function update(Request $request, int $id)
    {
        $c = Correspondencia::findOrFail($id);
        $request->validate($this->reglas($id));

        $data = $request->only([
            'codigo', 'detalle', 'horas',
            'id_tipo', 'id_departamento', 'id_facultad', 'id_programa',
        ]);

        if ($request->filled('fecha')) $data['fecha'] = $request->fecha;
        if ($request->filled('hora')) $data['hora'] = $request->hora;

        if ($request->hasFile('documento')) {
            $file = $request->file('documento');
            $data['documento_nombre'] = $file->getClientOriginalName();
            $data['documento_mime']   = $file->getMimeType();
            $data['documento_img']    = base64_encode(file_get_contents($file->getRealPath()));
        }

        $c->update($data);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'item' => $c->fresh(['tipo', 'departamento'])]);
        }

        return redirect()->route('correspondencias.index')->with('ok', 'Correspondencia actualizada con éxito.');
    }

    public function asignar(Request $request, int $id)
    {
        $request->validate([
            'id_usuario_asignado' => 'required|exists:usuarios,id_usuario',
        ]);

        $c = Correspondencia::findOrFail($id);
        $c->update([
            'id_usuario_asignado' => $request->id_usuario_asignado,
            'fecha_asignacion'    => now(),
            'estado'              => 'en_progreso', 
        ]);

        return response()->json(['ok' => true, 'item' => $c->fresh(['usuarioAsignado.persona'])]);
    }

    public function finalizar(Request $request, int $id)
    {
        $c = Correspondencia::findOrFail($id);

        $request->validate([
            'id_archivador' => 'required|exists:archivado_en,id_archivador',
            'providencia'   => 'nullable|string',
            'ruta_destino'  => 'nullable|string|max:150',
        ], [
            'id_archivador.required' => 'Debes indicar dónde se archivará el documento.',
        ]);

        $c->update([
            'id_archivador'    => $request->id_archivador,
            'providencia'      => $request->providencia,
            'ruta_destino'     => $request->ruta_destino,
            'estado'           => 'finalizado',
            'fecha_finalizado' => now(), 
        ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'item' => $c->fresh(['archivador'])]);
        }

        return redirect()->route('correspondencias.index')->with('ok', 'Información de archivado registrada correctamente.');
    }

    public function archivo(int $id)
    {
        $c = Correspondencia::findOrFail($id);
        if (!$c->documento_img) abort(404);

        return response(base64_decode($c->documento_img), 200)
            ->header('Content-Type', $c->documento_mime ?: 'application/octet-stream')
            ->header('Content-Disposition', 'inline; filename="' . ($c->documento_nombre ?: 'archivo') . '"');
    }

    public function destroy(int $id)
    {
        $c = Correspondencia::findOrFail($id);
        $c->delete();

        return redirect()->route('correspondencias.index')->with('ok', 'Registro eliminado permanentemente.');
    }
}