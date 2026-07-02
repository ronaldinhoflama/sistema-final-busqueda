<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $rol): Response
    {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        // 'rol' en minúscula porque así está en la BD
        if ($request->user()->rol !== $rol) {
            $ruta = match($request->user()->rol) {
                'admin_sistema' => 'personas.index',
                'admin_unidad'  => 'correspondencias.index',
                default         => 'login',
            };
            return redirect()->route($ruta)
                ->with('error', 'No tienes permiso para acceder a esa sección.');
        }

        return $next($request);
    }
}