<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Persona;

class PersonaController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->input('q');

        $personas = Persona::with('usuario')
            ->when($q, function($query) use ($q) {
                $query->where('nombre', 'ilike', "%$q%")
                      ->orWhere('ci', 'ilike', "%$q%");
            })
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('admin.dc_admin_sistema', compact('personas', 'q'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'regex:/^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/'],
            'ci' => ['required', 'digits_between:5,10', 'regex:/^[0-9]+$/', 'unique:persona,ci'],
            'telefono' => ['nullable', 'digits:8', 'regex:/^[1-8][0-9]{7}$/'],
        ], [
            'nombre.regex'    => 'El nombre solo puede contener letras y espacios.',
            'nombre.required' => 'El nombre es obligatorio.',
            'ci.required'     => 'El ci es obligatorio.',
            'ci.unique'       => 'Ya existe una persona con ese ci.',
            'telefono.digits' => 'El número celular debe tener exactamente 8 dígitos.',
            'telefono.regex'  => 'El número celular debe comenzar con un dígito entre 1 y 8.',
        ]);

        Persona::create($request->only('nombre', 'ci', 'telefono'));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Persona registrada correctamente.']);
        }

        return redirect()->route('personas.index')->with('ok', 'Persona registrada correctamente.');
    }

    public function update(Request $request, int $id)
    {
        $persona = Persona::findOrFail($id);

        $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'regex:/^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/'],
            'ci' => ['required', 'digits_between:5,10', 'regex:/^[0-9]+$/', "unique:persona,ci,{$id},id_persona"],
            'telefono' => ['nullable', 'digits:8', 'regex:/^[1-8][0-9]{7}$/'],
        ], [
            'nombre.regex'    => 'El nombre solo puede contener letras y espacios.',
            'nombre.required' => 'El nombre es obligatorio.',
            'ci.required'     => 'El ci es obligatorio.',
            'ci.unique'       => 'Ya existe una persona con ese ci.',
            'telefono.digits' => 'El número celular debe tener exactamente 8 dígitos.',
            'telefono.regex'  => 'El número celular debe comenzar con un dígito entre 1 y 8.',
        ]);

        $persona->update($request->only('nombre', 'ci', 'telefono'));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Persona actualizada correctamente.']);
        }

        return redirect()->route('personas.index')->with('ok', 'Persona actualizada correctamente.');
    }

    public function destroy(int $id)
    {
        $persona = Persona::findOrFail($id);
        $persona->delete();

        return redirect()->route('personas.index')->with('ok', 'Persona eliminada.');
    }
}