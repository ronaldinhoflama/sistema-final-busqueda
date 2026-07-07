<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Usuario;
use App\Models\Auditoria; // <-- Importante para registrar los ingresos/salidas

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirigirSegunRol(Auth::user());
        }
        return view('auth.dc_login');
    }

    public function login(Request $request)
    {
        // 1. Cambiado de 'ci' a 'usuario'
        $request->validate([
            'usuario'  => 'required|string',
            'password' => 'required|string',
        ], [
            'usuario.required'  => 'El usuario es obligatorio.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        // 2. Ahora busca directamente por la columna 'usuario' de la tabla usuarios
        $usuario = Usuario::with('persona')
            ->where('usuario', $request->usuario)
            ->where('activo', true)
            ->first();

        // 3. Mantenemos tu typo original '$usuario->pasword' con una sola "s" para que no rompa
        if (!$usuario || !Hash::check($request->password, $usuario->pasword)) {
            return back()
                ->withErrors(['login' => 'Usuario o contraseña incorrectos. Verifica tus datos.'])
                ->withInput(['usuario' => $request->usuario]);
        }

        Auth::login($usuario, $request->boolean('recordar'));
        $request->session()->regenerate();

        // 4. ¡AUDITORÍA DE INICIO DE SESIÓN!
        Auditoria::registrar('login', $usuario, null, ['usuario' => $usuario->usuario]);

        return $this->redirigirSegunRol($usuario);
    }

    public function logout(Request $request)
    {
        $usuario = Auth::user();

        // 5. ¡AUDITORÍA DE CIERRE DE SESIÓN!
        Auditoria::registrar('logout', $usuario, null, null);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('ok', 'Sesión cerrada correctamente.');
    }

    private function redirigirSegunRol($usuario)
    {
        return match ($usuario->rol) {
            'admin_sistema' => redirect()->route('personas.index'),
            'admin_unidad'  => redirect()->route('correspondencias.index'),
            default         => redirect()->route('correspondencias.index'),
        };
    }
}