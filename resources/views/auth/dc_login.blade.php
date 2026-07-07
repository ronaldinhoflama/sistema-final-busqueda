{{--
    auth/dc_login.blade.php
    Vista de acceso. NO extiende layouts/app.blade.php.
    BACKEND: AuthController@showLogin (GET) y AuthController@login (POST)
--}}
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1.0"/>
<title>Data Center Académico — Acceso</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="{{ asset('css/dc_app.css') }}"/>
<style>
    body { display:flex; min-height:100vh; background:var(--gris-f); }
    .campo { margin-bottom:22px; }
    .campo label { font-size:11.5px; letter-spacing:1.2px; margin-bottom:9px; }
    .campo input { padding:13px 14px 13px 46px; font-size:14px; }
    /* Botón tema en login */
    .login-theme-btn {
        position:fixed; top:16px; right:16px;
        width:36px; height:36px; border-radius:9px;
        border:1.5px solid var(--border); background:var(--surface);
        cursor:pointer; display:flex; align-items:center; justify-content:center;
        z-index:10;
    }
    .login-theme-btn svg { width:16px; height:16px; stroke:var(--text-2); fill:none; stroke-width:1.8; stroke-linecap:round; }
</style>
</head>
<body>

{{-- Botón modo oscuro --}}
<button class="login-theme-btn" onclick="toggleTema()" title="Cambiar tema">
    <svg id="loginThemeIco" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
</button>

{{-- PANEL IZQUIERDO — Decorativo --}}
<div class="panel-izq">
    <div class="izq-logo">
        <div class="izq-logo-icon">
            <svg viewBox="0 0 24 24">
                <path d="M20 7H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/>
                <path d="M16 12h.01M12 12h.01"/>
            </svg>
        </div>
        <div class="izq-logo-txt">Data Center Académico</div>
    </div>
    <div class="izq-body">
        <div class="izq-tag">Sistema de Gestión</div>
        <h1 class="izq-titulo">Registro de<span>Documentos</span></h1>
    </div>
    <div style="color:rgba(255,255,255,0.3);font-size:11px;">© {{ date('Y') }} Data Center Académico</div>
</div>

{{-- PANEL DERECHO — Formulario de login --}}
<div class="panel-der">
    <div class="form-wrap">
        <div class="form-titulo">
            <h2>Iniciar Sesión</h2>
            <p>Ingresa tus credenciales para acceder al sistema</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}">
            @csrf

            @error('login')
                <div class="flash flash-err" style="margin-bottom:18px;">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/></svg>
                    {{ $message }}
                </div>
            @enderror

            <div class="campo">
                <label>Usuario</label>
                <div class="iw">
                    <input type="text" id="usuario" name="usuario"
                        value="{{ old('usuario') }}"
                        placeholder="Ej: jperez"
                        class="{{ $errors->has('usuario') ? 'input-error' : '' }}"
                        autocomplete="username" required autofocus/>
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
                </div>
                @error('usuario')<span class="error-msg">{{ $message }}</span>@enderror
            </div>

            <div class="campo">
                <label>Contraseña</label>
                <div class="iw iw-pass">
                    <input type="password" id="password" name="password"
                        placeholder="••••••••"
                        class="{{ $errors->has('password') ? 'input-error' : '' }}"
                        autocomplete="current-password" required/>
                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    {{-- Ojito: mostrar/ocultar contraseña --}}
                    <button type="button" class="pw-eye" onclick="togglePass(this)" title="Mostrar contraseña" aria-label="Mostrar contraseña">
                        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
                @error('password')<span class="error-msg">{{ $message }}</span>@enderror
            </div>

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:22px;">
                <input type="checkbox" name="recordar" id="recordar" value="1" style="width:16px;height:16px;cursor:pointer;"/>
                <label for="recordar" style="font-size:13px;color:var(--text-2);cursor:pointer;text-transform:none;letter-spacing:0;">
                    Recordar sesión
                </label>
            </div>

            <button type="submit" class="btn-ingresar">Ingresar al Sistema</button>
        </form>

        <p class="form-pie">Acceso restringido — Solo personal autorizado</p>
    </div>
</div>

<script>
// Ojito: alterna entre mostrar y ocultar la contraseña
function togglePass(btn) {
    const inp = document.getElementById('password');
    const visible = inp.type === 'text';
    inp.type = visible ? 'password' : 'text';
    btn.title = visible ? 'Mostrar contraseña' : 'Ocultar contraseña';
    btn.innerHTML = visible
        ? '<svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
        : '<svg viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
}
(function() {
    const t = localStorage.getItem('dc_tema') || 'light';
    document.documentElement.setAttribute('data-theme', t);
    actualizarIco(t);
})();
function toggleTema() {
    const a = document.documentElement.getAttribute('data-theme');
    const n = a === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', n);
    localStorage.setItem('dc_tema', n);
    actualizarIco(n);
}
function actualizarIco(t) {
    const i = document.getElementById('loginThemeIco');
    if (!i) return;
    if (t === 'dark') {
        i.innerHTML = '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>';
    } else {
        i.innerHTML = '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>';
    }
}
</script>
</body>
</html>