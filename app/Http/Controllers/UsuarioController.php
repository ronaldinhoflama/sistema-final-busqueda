<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Usuario;
use App\Models\Persona;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->input('q');

        $usuarios = Usuario::with('persona')
            ->when($q, function ($query) use ($q) {
                $query->where('usuario', 'ilike', "%{$q}%")
                      ->orWhereHas('persona', function ($pq) use ($q) {
                          $pq->where('nombre', 'ilike', "%{$q}%")
                             ->orWhere('ci', 'ilike', "%{$q}%");
                      });
            })
            ->orderBy('id_usuario', 'desc')
            ->paginate(15)
            ->withQueryString();

        $personasSinCuenta = Persona::whereDoesntHave('usuario')
            ->orderBy('nombre')
            ->get(['id_persona', 'nombre', 'ci']);

        return view('admin.dc_admin_usuarios', compact('usuarios', 'personasSinCuenta', 'q'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_persona' => 'required|exists:persona,id_persona|unique:usuarios,id_persona',
            'usuario'    => 'required|string|max:50|unique:usuarios,usuario',
            'pasword'    => 'required|string|min:6|confirmed',
            'rol'        => 'required|in:admin_sistema,admin_unidad',
        ], [
            'id_persona.required' => 'Debes seleccionar una persona.',
            'id_persona.exists'   => 'La persona seleccionada no existe.',
            'id_persona.unique'   => 'Esta persona ya tiene una cuenta.',
            'usuario.unique'      => 'Ese nombre de usuario ya existe.',
            'pasword.min'         => 'La contraseña debe tener al menos 6 caracteres.',
            'pasword.confirmed'   => 'Las contraseñas no coinciden.',
        ]);

        Usuario::create([
            'id_persona' => $request->id_persona,
            'usuario'    => $request->usuario,
            'pasword'    => Hash::make($request->pasword),
            'rol'        => $request->rol,
            'activo'     => true,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Usuario creado correctamente.'], 201);
        }

        return redirect()->route('usuarios.index')->with('ok', 'Usuario creado correctamente.');
    }

    public function update(Request $request, int $id)
    {
        $usuario = Usuario::findOrFail($id);

        $rules = [
            'usuario' => "required|string|max:50|unique:usuarios,usuario,{$id},id_usuario",
            'rol'     => 'required|in:admin_sistema,admin_unidad',
            'activo'  => 'nullable|boolean',
        ];

        if ($request->filled('pasword')) {
            $rules['pasword'] = 'string|min:6|confirmed';
        }

        $request->validate($rules, [
            'usuario.required'  => 'El nombre de usuario es obligatorio.',
            'usuario.unique'    => 'Ese nombre de usuario ya existe.',
            'rol.required'      => 'Debes seleccionar un rol.',
            'pasword.min'       => 'La contraseña debe tener al menos 6 caracteres.',
            'pasword.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $datos = [
            'usuario' => $request->usuario,
            'rol'     => $request->rol,
            'activo'  => $request->boolean('activo'),
        ];

        if ($request->filled('pasword')) {
            $datos['pasword'] = Hash::make($request->pasword);
        }

        $usuario->update($datos);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Usuario actualizado correctamente.']);
        }

        return redirect()->route('usuarios.index')->with('ok', 'Usuario actualizado correctamente.');
    }

    public function toggleActivo(int $id)
    {
        $usuario = Usuario::findOrFail($id);
        $usuario->update(['activo' => !$usuario->activo]);
        $estado = $usuario->activo ? 'activado' : 'desactivado';

        return redirect()->route('usuarios.index')->with('ok', "Usuario {$estado} correctamente.");
    }

    public function destroy(int $id)
    {
        $usuario = Usuario::findOrFail($id);
        $usuario->delete();

        return redirect()->route('usuarios.index')->with('ok', 'Usuario eliminado correctamente.');
    }
}