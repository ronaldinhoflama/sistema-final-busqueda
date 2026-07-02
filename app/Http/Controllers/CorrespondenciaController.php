<?php
namespace App\Http\Controllers;

use App\Models\ArchivadoEn;
use App\Models\Departamento;
use App\Models\Correspondencia;
use App\Models\TipoDocumento;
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
        $desde = $request->desde;
        $hasta = $request->hasta;

        $correspondencias = Correspondencia::with([
            'tipo',
            'archivador',
            'departamento',
            'usuario.persona',
            'usuarioRecibido.persona',
        ])
        ->buscar($q)
        ->entreFechas($desde, $hasta)
        ->when($tipo, function ($query) use ($tipo) {
            $query->where('id_tipo', $tipo);
        })
        ->when($depto, function ($query) use ($depto) {
            $query->where('id_departamento', $depto);
        })
        ->orderByDesc('fecha')
        ->orderByDesc('hora')
        ->paginate(20)
        ->withQueryString();

        $tipos = TipoDocumento::orderBy('tipo')->get();
        $departamentos = Departamento::orderBy('nombre')->get();
        $archivadores = ArchivadoEn::orderBy('nombre')->get();

        $facultades = DB::table('alm_programas_facultades')->orderBy('facultad')->get();
        $programas  = DB::table('alm_programas')->orderBy('programa')->get();

        return view('documents.central_documentos', compact(
            'correspondencias', 'tipos', 'departamentos',
            'archivadores', 'facultades', 'programas',
            'q', 'tipo', 'depto', 'desde', 'hasta'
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
            'horas' => 'nullable|integer|min:0',
            'providencia' => 'nullable|string',
            'ruta_destino' => 'nullable|string|max:150',
            'id_tipo' => 'nullable|exists:tipo_documento,id_tipo',
            'id_archivador' => 'nullable|exists:archivado_en,id_archivador',
            'id_departamento' => 'nullable|exists:departamentos,id_departamento',
            'id_facultad' => 'nullable|exists:alm_programas_facultades,id_facultad',
            'id_programa' => 'nullable|exists:alm_programas,id_programa',
            'documento' => ($idActual ? 'nullable' : 'required') . '|file|mimes:pdf,jpg,jpeg,png|max:10240',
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
            'codigo', 'detalle', 'horas', 'providencia', 'ruta_destino',
            'id_tipo', 'id_archivador',
            'id_departamento', 'id_facultad', 'id_programa',
        ]);

        $data['fecha'] = now()->toDateString();
        $data['hora'] = now()->format('H:i:s');
        $data['id_usuario'] = Auth::id();
        $data['id_usuario_recibido'] = Auth::id();
        $data['recibido_por'] = Auth::user()->usuario;

        $file = $request->file('documento');
        $data['documento_img'] = base64_encode(file_get_contents($file->getRealPath()));
        $data['documento_nombre'] = $file->getClientOriginalName();
        $data['documento_mime'] = $file->getClientMimeType();

        Correspondencia::create($data);

        return redirect()->route('correspondencias.index')->with('ok', 'Correspondencia registrada correctamente.');
    }

    public function show(int $id)
    {
        $c = Correspondencia::with([
            'tipo', 'archivador', 'departamento',
            'usuario.persona', 'usuarioRecibido.persona',
        ])->findOrFail($id);

        if (request()->wantsJson()) {
            $arr = $c->toArray();
            unset($arr['documento_img']);
            return response()->json($arr);
        }

        return redirect()->route('correspondencias.index');
    }

    public function update(Request $request, int $id)
    {
        $c = Correspondencia::findOrFail($id);

        $request->validate($this->reglas($id));

        $data = $request->only([
            'codigo', 'detalle', 'horas', 'providencia', 'ruta_destino',
            'id_tipo', 'id_archivador',
            'id_departamento', 'id_facultad', 'id_programa',
        ]);

        if ($request->hasFile('documento')) {
            $file = $request->file('documento');
            $data['documento_img'] = base64_encode(file_get_contents($file->getRealPath()));
            $data['documento_nombre'] = $file->getClientOriginalName();
            $data['documento_mime'] = $file->getClientMimeType();
        }

        $c->update($data);

        return redirect()->route('correspondencias.index')->with('ok', 'Correspondencia actualizada correctamente.');
    }

    public function archivo(int $id)
    {
        $c = Correspondencia::findOrFail($id);

        if (!$c->documento_img) {
            abort(404);
        }

        return response(base64_decode($c->documento_img), 200)
            ->header('Content-Type', $c->documento_mime ?: 'application/octet-stream')
            ->header('Content-Disposition', 'inline; filename="' . ($c->documento_nombre ?: 'archivo') . '"');
    }

    public function destroy(int $id)
    {
        $c = Correspondencia::findOrFail($id);
        $c->delete();

        return redirect()->route('correspondencias.index')->with('ok', 'Correspondencia eliminada correctamente.');
    }
}