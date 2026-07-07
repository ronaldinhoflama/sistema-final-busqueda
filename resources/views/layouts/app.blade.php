{{--
    layouts/app.blade.php
    Layout principal del sistema. Extienden: admin, documents, etc.
    Incluye: sidebar, topbar, modo oscuro, responsive.
    BACKEND usa: auth()->user() para nombre, rol, iniciales.
--}}
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>@yield('titulo', 'Data Center Académico')</title>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="{{ asset('css/dc_app.css') }}"/>
    {{-- Alpine.js — manejo de modales sin jQuery --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('styles')
</head>
{{-- data-theme se inyecta desde JS según preferencia guardada --}}
<body>
<div class="app-layout">

    {{-- ── SIDEBAR OVERLAY (solo mobile) ── --}}
    <div class="sb-overlay" id="sbOverlay" onclick="cerrarSidebar()"></div>

    {{-- ════════════════════════════════════════
         SIDEBAR — Navegación lateral
    ════════════════════════════════════════ --}}
    <aside class="sb" id="sidebar">
        {{-- Logo / Brand --}}
        <div class="sb-logo">
            <div class="sb-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M20 7H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/>
                    <path d="M16 12h.01M12 12h.01"/>
                </svg>
            </div>
            <div class="sb-brand">
                Data Center
                {{-- BACKEND: auth()->user()->rol formateado --}}
                <small>@yield('sb_rol', 'Sistema')</small>
            </div>
        </div>

        {{-- Menú según rol (inyectado por cada vista) --}}
        <nav class="sb-nav">
            @yield('sidebar_menu')

            <div class="sb-spacer"></div>

            {{-- Cerrar sesión --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-i danger" data-tip="Cerrar sesión">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span class="nav-i-txt">Cerrar Sesión</span>
                </button>
            </form>
        </nav>
    </aside>

    {{-- ════════════════════════════════════════
         CONTENIDO PRINCIPAL
    ════════════════════════════════════════ --}}
    <div class="main">

        {{-- ── TOPBAR ── --}}
        <header class="topbar">
            <button class="btn-menu" id="btnMenu" onclick="abrirSidebar()">
                <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="topbar-l">
                <h1>@yield('topbar_titulo', 'Panel')</h1>
                <p>Data Center Académico / <span>@yield('topbar_sub', '')</span></p>
            </div>
            <div class="topbar-r">
                {{-- Fecha --}}
                <div class="chip-fecha" id="fechaChip"></div>

                {{-- Toggle modo oscuro --}}
                <button class="btn-theme" id="btnTheme" title="Cambiar tema" onclick="toggleTema()">
                    <svg id="iconTheme" viewBox="0 0 24 24">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>

                {{-- Usuario actual --}}
                <div class="usr-chip">
                    {{-- BACKEND: iniciales = strtoupper(substr(auth()->user()->persona->nombre, 0, 2)) --}}
                    <div class="usr-av @yield('usr_av_class', '')">@yield('usr_iniciales', 'US')</div>
                    <div>
                        {{-- BACKEND: auth()->user()->persona->nombre --}}
                        <div class="usr-nm">@yield('usr_nombre', 'Usuario')</div>
                        <div class="usr-rl">@yield('usr_rol', 'Admin')</div>
                    </div>
                </div>
            </div>
        </header>

        {{-- Flash de éxito/error (viene del controlador con session()) --}}
        <div style="padding:0 var(--pad-x);" class="mt-4">
            @if(session('ok'))
                <div class="flash flash-ok">
                    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ session('ok') }}
                </div>
            @endif
            @if(session('error'))
                <div class="flash flash-err">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    {{ session('error') }}
                </div>
            @endif
        </div>

        {{-- Contenido de cada vista --}}
        <div class="contenido">
            @yield('contenido')
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════
     SCRIPTS GLOBALES
════════════════════════════════════════ --}}
<script>
    // ── Fecha en topbar ──────────────────────────────────────────────
    (function() {
        const d = new Date();
        const dias   = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
        const meses  = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
        document.getElementById('fechaChip').textContent =
            `${dias[d.getDay()]}, ${d.getDate()} ${meses[d.getMonth()]} ${d.getFullYear()}`;
    })();

    // ── Modo oscuro ──────────────────────────────────────────────────
    // Lee preferencia guardada en localStorage al cargar la página
    (function() {
        const guardado = localStorage.getItem('dc_tema') || 'light';
        document.documentElement.setAttribute('data-theme', guardado);
        actualizarIconoTema(guardado);
    })();

    function toggleTema() {
        const actual = document.documentElement.getAttribute('data-theme');
        const nuevo  = actual === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', nuevo);
        localStorage.setItem('dc_tema', nuevo);
        actualizarIconoTema(nuevo);
    }

    // Cambia el ícono entre sol (claro) y luna (oscuro)
    function actualizarIconoTema(tema) {
        const ico = document.getElementById('iconTheme');
        if (!ico) return;
        if (tema === 'dark') {
            ico.innerHTML = '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>';
        } else {
            ico.innerHTML = '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>';
        }
    }

    // ── Componente global: Select con buscador (Search Box) ─────────
    // Uso:  x-data="ssel({ options: () => [...{id,label}], placeholder: '…' })"
    //       x-modelable="value" x-model="propiedadDelPadre"
    document.addEventListener('alpine:init', () => {
        Alpine.data('ssel', (cfg = {}) => ({
            open: false,
            q: '',
            value: '',
            get opts() {
                const o = typeof cfg.options === 'function' ? cfg.options() : (cfg.options || []);
                return o.map(x => ({ id: String(x.id), label: String(x.label) }));
            },
            get filtradas() {
                const t = this.q.trim().toLowerCase();
                if (!t) return this.opts;
                return this.opts.filter(o => o.label.toLowerCase().includes(t));
            },
            get etiqueta() {
                const s = this.opts.find(o => o.id === String(this.value));
                return s ? s.label : (cfg.placeholder || '— Seleccionar —');
            },
            get vacio() { return !this.opts.some(o => o.id === String(this.value)); },
            toggle() {
                this.open = !this.open;
                if (this.open) { this.q = ''; this.$nextTick(() => this.$refs.buscar?.focus()); }
            },
            elegir(id) { this.value = id; this.open = false; this.q = ''; },
        }));
    });

    // ── Sidebar mobile ───────────────────────────────────────────────
    function abrirSidebar() {
        document.getElementById('sidebar').classList.add('open');
        document.getElementById('sbOverlay').classList.add('visible');
    }
    function cerrarSidebar() {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('sbOverlay').classList.remove('visible');
    }
</script>

@stack('scripts')
</body>
</html>