<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Usuario;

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
        $request->validate([
            'ci'       => 'required|string',
            'password' => 'required|string',
        ], [
            'ci.required'       => 'El CI es obligatorio.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        $usuario = Usuario::with('persona')
            ->whereHas('persona', fn($q) => $q->where('ci', $request->ci))
            ->where('activo', true)
            ->first();

        if (!$usuario || !Hash::check($request->password, $usuario->pasword)) {
            return back()
                ->withErrors(['login' => 'CI o contraseña incorrectos. Verifica tus datos.'])
                ->withInput(['ci' => $request->ci]);
        }

        Auth::login($usuario, $request->boolean('recordar'));
        $request->session()->regenerate();

        return $this->redirigirSegunRol($usuario);
    }

    public function logout(Request $request)
    {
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