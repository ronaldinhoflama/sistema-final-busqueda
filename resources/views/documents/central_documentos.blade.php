{{--
    documents/central_documentos.blade.php
    ════════════════════════════════════════
    Vista principal de correspondencia.

    CORRECCIONES FRONT-END aplicadas:
    - Tabla con columnas: # | Fecha/Hora | N° de Carta | Procedencia | Detalle |
      Recibido por | Providencia | Carta | Ruta-Destino | Tipo | Acciones
    - Fecha/Hora se llena con la hora actual y es editable
    - Selects con buscador integrado (Search Box) en filtros y formulario
    - Documento adjunto opcional (ver nota backend en el campo)
    - Botón "+" junto a Tipo / Departamento / Archivado en para crear
      el catálogo desde un modal sin salir del formulario
    - Detalle muestra la fecha/hora de registro (createdAt)

    BUSCADOR AVANZADO (fusión con la barra de filtros de cambio.txt):
    - Buscar (texto libre) con el ícono de lupa corregido (clase .iw)
    - Facultad y Carrera pasaron de <select> plano a buscador tipo .ss,
      igual que en el formulario de Nuevo/Editar. Carrera se filtra
      según la Facultad elegida (carrerasFiltradasFiltro).
    - Se agregaron los filtros Recibido por / Asignado a / Archivado en,
      también como .ss con buscador (requiere que el controlador siga
      pasando $usuariosRecibieron a la vista, igual que antes).
    - Asignar personal y Archivar/Finalizar ya eran editables vía modal
      (abrirAsignar/guardarAsignar, abrirFinalizar/guardarFinalizar).
      Ahora además: los botones "Asignar" y "Archivar" quedan visibles
      SIEMPRE en la tabla (antes desaparecían según el estado), y al
      abrirlos se precarga el valor ya guardado (personal asignado /
      ubicación / providencia / ruta), para poder corregir un error
      sin perder lo que ya se había cargado. IMPORTANTE: esto requiere
      que las rutas /asignar y /finalizar en el backend acepten
      reasignar o re-archivar un registro que ya tenía esos datos
      (no solo la primera vez); si el controlador valida el estado
      actual antes de permitirlo, hay que relajar esa validación ahí.
--}}
@extends('layouts.app')

@section('titulo', 'Correspondencia — Data Center')
@section('topbar_titulo', 'Gestión de Correspondencia')
@section('topbar_sub', 'Correspondencia')
@section('sb_rol', auth()->user()->rol === 'admin_sistema' ? 'Admin Sistema' : 'Admin Unidad')
@section('usr_iniciales', auth()->user()->persona->iniciales ?? 'AU')
@section('usr_nombre',    auth()->user()->persona->nombre ?? 'Usuario')
@section('usr_rol', auth()->user()->rol_label ?? 'Admin')

@section('sidebar_menu')
<div class="sb-label">Principal</div>
<a class="nav-i {{ request()->routeIs('correspondencias.*') ? 'active' : '' }}" href="{{ route('correspondencias.index') }}" data-tip="Correspondencia">
    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <span class="nav-i-txt">Correspondencia</span>
</a>

<div class="sb-label">Catálogos</div>
<a class="nav-i" href="#" onclick="event.preventDefault(); window.__openCatalog('tipos')" data-tip="Tipos">
    <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
    <span class="nav-i-txt">Tipos de Doc.</span>
</a>
<a class="nav-i" href="#" onclick="event.preventDefault(); window.__openCatalog('departamentos')" data-tip="Departamentos">
    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
    <span class="nav-i-txt">Departamentos</span>
</a>
<a class="nav-i" href="#" onclick="event.preventDefault(); window.__openCatalog('archivadores')" data-tip="Archivos">
    <svg viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
    <span class="nav-i-txt">Archivado en</span>
</a>

@if(auth()->user()->rol === 'admin_sistema')
<div class="sb-label">Sistema</div>
<a class="nav-i" href="{{ route('personas.index') }}" data-tip="Personas">
    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
    <span class="nav-i-txt">Personas</span>
</a>
<a class="nav-i" href="{{ route('usuarios.index') }}" data-tip="Usuarios">
    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
    <span class="nav-i-txt">Usuarios</span>
</a>
@endif
@endsection

@section('contenido')
{{-- Datos para los selects con buscador (Search Box) --}}
<script type="application/json" id="data-facultades">@json($facultades->map(fn($f) => ['id_facultad' => $f->id_facultad, 'facultad' => $f->facultad]))</script>
<script type="application/json" id="data-programas">@json($programas->map(fn($p) => ['id_programa' => $p->id_programa, 'programa' => $p->programa, 'id_facultad' => $p->id_facultad]))</script>
<script type="application/json" id="data-tipos">@json($tipos->map(fn($t) => ['id' => $t->id_tipo, 'label' => $t->tipo]))</script>
<script type="application/json" id="data-deptos">@json($departamentos->map(fn($d) => ['id' => $d->id_departamento, 'label' => $d->nombre]))</script>
<script type="application/json" id="data-archivadores">@json($archivadores->map(fn($a) => ['id' => $a->id_archivador, 'label' => $a->nombre]))</script>
<script type="application/json" id="data-personal">@json($personal->map(fn($p) => ['id' => $p->id_usuario, 'label' => $p->persona->nombre ?? $p->usuario]))</script>
<script type="application/json" id="data-recibidos">@json($usuariosRecibieron->map(fn($u) => ['id' => $u->id_usuario, 'label' => $u->persona->nombre ?? $u->usuario]))</script>

<div id="docApp" x-data="{
    modalDoc:   false,
    modalVer:   false,
    modalDel:   false,
    modalAsignar: false,
    modalFinalizar: false,

    modoEditar: false,
    editid:     null,

    fCodigo: '', fDetalle: '',
    fHoras: '', fTipo: '', fDepto: '',
    fFacultad: '', fPrograma: '',
    ffechaMostrar: '', fHoraMostrar: '',
    fEstado: 'recibido', fArchivador: '',

    fArchivoActual: false, fArchivoUrl: '',

    formError: '', guardando: false,

    asignarId: null, asignarCodigo: '', fPersonalAsignado: '',
    asignarError: '', asignarGuardando: false,

    finalizarId: null, finalizarCodigo: '',
    fArchivadorFin: '', fProvidenciaFin: '', fRutaDestinoFin: '',
    finalizarError: '', finalizarGuardando: false,

    {{-- Filtros (barra superior) --}}
    filtroTipo: '{{ $tipo }}',
    filtroDepto: '{{ $depto }}',

    {{-- Catálogos en memoria (alimentan los selects con buscador) --}}
    todasFacultades: JSON.parse(document.getElementById('data-facultades').textContent),
    todosProgramas: JSON.parse(document.getElementById('data-programas').textContent),
    listaTipos: JSON.parse(document.getElementById('data-tipos').textContent),
    listaDeptos: JSON.parse(document.getElementById('data-deptos').textContent),
    listaArchivadores: JSON.parse(document.getElementById('data-archivadores').textContent),
    listaPersonal: JSON.parse(document.getElementById('data-personal').textContent),
    listaRecibidos: JSON.parse(document.getElementById('data-recibidos').textContent),

    {{-- Filtros avanzados (Facultad / Carrera / Recibido por / Asignado a / Archivado en) --}}
    filtroFacultad: '{{ request('facultad') }}',
    filtroPrograma: '{{ request('programa') }}',
    filtroRecibido: '{{ request('id_usuario_recibido') }}',
    filtroAsignado: '{{ request('id_usuario_asignado') }}',
    filtroArchivador: '{{ request('id_archivador') }}',

    sincronizando: false,

    init() {
        {{-- Procedencia excluyente: facultad limpia depto y viceversa --}}
        this.$watch('fFacultad', v => {
            if (this.sincronizando) return;
            if (v) this.fDepto = '';
            this.fPrograma = '';
        });
        this.$watch('fDepto', v => {
            if (this.sincronizando) return;
            if (v) this.fFacultad = '';
        });
    },

    get carrerasFiltradas() {
        if (!this.fFacultad) return this.todosProgramas;
        return this.todosProgramas.filter(p => String(p.id_facultad) === String(this.fFacultad));
    },
    get carrerasFiltradasFiltro() {
        if (!this.filtroFacultad) return this.todosProgramas;
        return this.todosProgramas.filter(p => String(p.id_facultad) === String(this.filtroFacultad));
    },
    nombreFacultad(id) {
        const f = this.todasFacultades.find(x => String(x.id_facultad) === String(id));
        return f ? f.facultad : null;
    },
    nombrePrograma(id) {
        const p = this.todosProgramas.find(x => String(x.id_programa) === String(id));
        return p ? p.programa : null;
    },

    verDoc: {},

    delid: null, delCodigo: '',

    {{-- Modal '+ Nuevo' de catálogos (tipos / departamentos / archivadores) --}}
    miniCat: null, miniNombre: '', miniError: '', miniGuardando: false,
    get miniTitulo() {
        return { tipos: 'Nuevo Tipo de Documento', departamentos: 'Nuevo Departamento', archivadores: 'Nueva Ubicación de Archivo' }[this.miniCat] || '';
    },
    abrirMiniCat(cual) { this.miniCat = cual; this.miniNombre = ''; this.miniError = ''; },
    async guardarMiniCat() {
        const cfg = {
            tipos:         { url: '{{ route('tipos.store') }}',         campo: 'tipo',   idKey: 'id_tipo',         labelKey: 'tipo',   lista: 'listaTipos',        modelo: 'fTipo' },
            departamentos: { url: '{{ route('departamentos.store') }}', campo: 'nombre', idKey: 'id_departamento', labelKey: 'nombre', lista: 'listaDeptos',       modelo: 'fDepto' },
            archivadores:  { url: '{{ route('archivos.store') }}',      campo: 'nombre', idKey: 'id_archivador',   labelKey: 'nombre', lista: 'listaArchivadores', modelo: 'fArchivador' },
        }[this.miniCat];
        if (!cfg || !this.miniNombre.trim()) { this.miniError = 'Escribe un nombre.'; return; }
        this.miniGuardando = true; this.miniError = '';
        try {
            const r = await fetch(cfg.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ [cfg.campo]: this.miniNombre.trim() }),
            });
            const j = await r.json();
            if (!r.ok || !j.ok) {
                this.miniError = (j.errors ? Object.values(j.errors)[0][0] : (j.message || j.error)) || 'No se pudo guardar.';
                return;
            }
            {{-- Añade el nuevo registro a la lista y lo deja seleccionado --}}
            this[cfg.lista].push({ id: j.item[cfg.idKey], label: j.item[cfg.labelKey] });
            this[cfg.lista].sort((a, b) => String(a.label).localeCompare(String(b.label)));
            this[cfg.modelo] = String(j.item[cfg.idKey]);
            this.miniCat = null;
        } catch (e) {
            this.miniError = 'Error de conexión con el servidor.';
        } finally {
            this.miniGuardando = false;
        }
    },

    fechaHoy() {
        const d = new Date(), p = n => String(n).padStart(2, '0');
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
    },
    horaAhora() {
        const d = new Date(), p = n => String(n).padStart(2, '0');
        return p(d.getHours()) + ':' + p(d.getMinutes());
    },

    abrirCrear() {
        this.sincronizando = true;
        this.modoEditar = false; this.editid = null;
        this.fCodigo=''; this.fDetalle='';
        this.fHoras=''; this.fTipo=''; this.fDepto='';
        this.fFacultad=''; this.fPrograma='';
        this.ffechaMostrar = this.fechaHoy();
        this.fHoraMostrar = this.horaAhora();
        this.fEstado = 'recibido'; this.fArchivador = '';
        this.fArchivoActual=false; this.fArchivoUrl='';
        this.formError = '';
        this.modalDoc = true;
        this.$nextTick(() => this.sincronizando = false);
    },

    async abrirEditar(id) {
        try {
            const r = await fetch('/correspondencias/' + id, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            const d = await r.json();
            this.sincronizando = true;
            this.editid = d.id_correspondencia;
            this.fCodigo = d.codigo; this.fDetalle = d.detalle || '';
            this.ffechaMostrar = (d.fecha || '').substring(0, 10);
            this.fHoraMostrar = (d.hora || '').substring(0, 5);
            this.fHoras = d.horas || ''; this.fTipo = d.id_tipo || '';
            this.fDepto = d.id_departamento || '';
            this.fFacultad = d.id_facultad || ''; this.fPrograma = d.id_programa || '';
            this.fEstado = d.estado || 'recibido';
            this.fArchivador = d.id_archivador || '';
            this.fArchivoActual = !!d.tiene_archivo;
            this.fArchivoUrl = this.fArchivoActual ? ('/correspondencias/' + id + '/archivo') : '';
            this.formError = '';
            this.modoEditar = true; this.modalDoc = true;
            this.$nextTick(() => this.sincronizando = false);
        } catch(e) { alert('Error al cargar el documento.'); }
    },

    cerrarModalDoc() {
        this.modalDoc = false;
        this.formError = '';
    },

    async guardarDoc(event) {
        this.guardando = true;
        this.formError = '';
        const form = event.target;
        const url = this.modoEditar ? '/correspondencias/' + this.editid : '/correspondencias';
        try {
            const r = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: new FormData(form),
            });
            const j = await r.json();
            if (!r.ok) {
                this.formError = j.errors ? Object.values(j.errors)[0][0] : (j.message || 'No se pudo guardar.');
                return;
            }
            this.modalDoc = false;
            this.formError = '';
            window.location.reload();
        } catch (e) {
            this.formError = 'Error de conexión con el servidor.';
        } finally {
            this.guardando = false;
        }
    },

    async abrirVer(id) {
        try {
            const r = await fetch('/correspondencias/' + id, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            const d = await r.json();
            d.facultad_nombre = this.nombreFacultad(d.id_facultad);
            d.programa_nombre = this.nombrePrograma(d.id_programa);
            this.verDoc = d;
            this.modalVer = true;
        } catch(e) { alert('Error al cargar.'); }
    },

    abrirDel(id, codigo) { this.delid = id; this.delCodigo = codigo; this.modalDel = true; },

    async abrirAsignar(id, codigo) {
        this.asignarId = id; this.asignarCodigo = codigo;
        this.fPersonalAsignado = ''; this.asignarError = '';
        {{-- Precarga el personal ya asignado, por si quieres corregirlo --}}
        try {
            const r = await fetch('/correspondencias/' + id, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            const d = await r.json();
            this.fPersonalAsignado = d.id_usuario_asignado || '';
        } catch (e) { /* si falla la precarga, simplemente queda vacío */ }
        this.modalAsignar = true;
    },
    async guardarAsignar() {
        if (!this.fPersonalAsignado) { this.asignarError = 'Selecciona al personal encargado.'; return; }
        this.asignarGuardando = true; this.asignarError = '';
        try {
            const r = await fetch('/correspondencias/' + this.asignarId + '/asignar', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ id_usuario_asignado: this.fPersonalAsignado }),
            });
            const j = await r.json();
            if (!r.ok || !j.ok) {
                this.asignarError = j.errors ? Object.values(j.errors)[0][0] : (j.error || 'No se pudo asignar.');
                return;
            }
            this.modalAsignar = false;
            window.location.reload();
        } catch (e) {
            this.asignarError = 'Error de conexión con el servidor.';
        } finally {
            this.asignarGuardando = false;
        }
    },

    async abrirFinalizar(id, codigo) {
        this.finalizarId = id; this.finalizarCodigo = codigo;
        this.fArchivadorFin = ''; this.fProvidenciaFin = ''; this.fRutaDestinoFin = '';
        this.finalizarError = '';
        {{-- Precarga la ubicación / providencia / ruta ya guardadas, por si quieres corregirlas --}}
        try {
            const r = await fetch('/correspondencias/' + id, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            const d = await r.json();
            this.fArchivadorFin = d.id_archivador || '';
            this.fProvidenciaFin = d.providencia || '';
            this.fRutaDestinoFin = d.ruta_destino || '';
        } catch (e) { /* si falla la precarga, simplemente queda vacío */ }
        this.modalFinalizar = true;
    },
    async guardarFinalizar() {
        if (!this.fArchivadorFin) { this.finalizarError = 'Selecciona dónde se archivará.'; return; }
        this.finalizarGuardando = true; this.finalizarError = '';
        try {
            const r = await fetch('/correspondencias/' + this.finalizarId + '/finalizar', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({
                    id_archivador: this.fArchivadorFin,
                    providencia: this.fProvidenciaFin,
                    ruta_destino: this.fRutaDestinoFin,
                }),
            });
            const j = await r.json();
            if (!r.ok || !j.ok) {
                this.finalizarError = j.errors ? Object.values(j.errors)[0][0] : (j.error || 'No se pudo finalizar.');
                return;
            }
            this.modalFinalizar = false;
            window.location.reload();
        } catch (e) {
            this.finalizarError = 'Error de conexión con el servidor.';
        } finally {
            this.finalizarGuardando = false;
        }
    },

    tiempoTranscurrido(fechaIso) {
        if (!fechaIso) return '—';
        const diffMs = Date.now() - new Date(fechaIso).getTime();
        const min = Math.floor(diffMs / 60000);
        if (min < 1) return 'Hace instantes';
        if (min < 60) return 'Hace ' + min + ' min';
        const horas = Math.floor(min / 60);
        if (horas < 24) return 'Hace ' + horas + ' h';
        const dias = Math.floor(horas / 24);
        return 'Hace ' + dias + ' día(s)';
    },
}">

    {{-- ── STATS ── --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="s-ico" style="background:var(--azul-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--azul-mid)"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
            </div>
            <div class="s-label">Total Correspondencia</div>
            <div class="s-value">{{ $correspondencias->total() }}</div>
            <div class="s-sub">en el archivo</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--verde-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--verde)"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div class="s-label">Este Mes</div>
            <div class="s-value">{{ \App\Models\Correspondencia::whereMonth('fecha', now()->month)->whereYear('fecha', now()->year)->count() }}</div>
            <div class="s-sub">registros del mes</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--rojo-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--rojo)"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/></svg>
            </div>
            <div class="s-label">Tipos</div>
            <div class="s-value">{{ $tipos->count() }}</div>
            <div class="s-sub">categorías disponibles</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--amber-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--amber)"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
            </div>
            <div class="s-label">Departamentos</div>
            <div class="s-value">{{ $departamentos->count() }}</div>
            <div class="s-sub">unidades registradas</div>
        </div>
    </div>

{{-- ── FILTROS Y BUSCADOR AVANZADO COMPLETO ── --}}
<div class="card card-pad" style="margin-bottom:16px;overflow:visible;">
    <form method="GET" action="{{ route('correspondencias.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">

        <div class="campo" style="margin:0;flex:1;min-width:180px;">
            <label>Buscar (Texto libre)</label>
            <div class="iw" style="width:100%;">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="q" value="{{ $q }}" placeholder="Código, detalle, recibido por…" style="width:100%;"/>
            </div>
        </div>

        {{-- Filtro Tipo --}}
        <div class="campo" style="margin:0;min-width:140px;">
            <label>Tipo</label>
            <input type="hidden" name="tipo" :value="filtroTipo"/>
            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaTipos, placeholder: 'Todos' })" x-modelable="value" x-model="filtroTipo" @click.outside="open=false">
                <button type="button" class="ss-btn" @click="toggle()">
                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                    <div class="ss-search"><input type="text" x-ref="buscar" x-model="q" placeholder="Buscar…"/></div>
                    <div class="ss-list">
                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">Todos</button>
                        <template x-for="o in filtradas" :key="o.id">
                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtro Departamento --}}
        <div class="campo" style="margin:0;min-width:140px;">
            <label>Departamento</label>
            <input type="hidden" name="depto" :value="filtroDepto"/>
            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaDeptos, placeholder: 'Todos' })" x-modelable="value" x-model="filtroDepto" @click.outside="open=false">
                <button type="button" class="ss-btn" @click="toggle()">
                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                    <div class="ss-search"><input type="text" x-ref="buscar" x-model="q" placeholder="Buscar…"/></div>
                    <div class="ss-list">
                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">Todos</button>
                        <template x-for="o in filtradas" :key="o.id">
                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtro Facultad (buscador avanzado) --}}
        <div class="campo" style="margin:0;min-width:150px;">
            <label>Facultad</label>
            <input type="hidden" name="facultad" :value="filtroFacultad"/>
            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => todasFacultades.map(f => ({ id: f.id_facultad, label: f.facultad })), placeholder: 'Todas' })" x-modelable="value" x-model="filtroFacultad" @click.outside="open=false">
                <button type="button" class="ss-btn" @click="toggle()">
                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                    <div class="ss-search">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar facultad…"/>
                    </div>
                    <div class="ss-list">
                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">Todas</button>
                        <template x-for="o in filtradas" :key="o.id">
                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                        </template>
                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtro Carrera (buscador avanzado, depende de la Facultad elegida) --}}
        <div class="campo" style="margin:0;min-width:150px;">
            <label>Carrera</label>
            <input type="hidden" name="programa" :value="filtroPrograma"/>
            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => carrerasFiltradasFiltro.map(p => ({ id: p.id_programa, label: p.programa })), placeholder: 'Todas' })" x-modelable="value" x-model="filtroPrograma" @click.outside="open=false">
                <button type="button" class="ss-btn" @click="toggle()">
                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                    <div class="ss-search">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar carrera…"/>
                    </div>
                    <div class="ss-list">
                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">Todas</button>
                        <template x-for="o in filtradas" :key="o.id">
                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                        </template>
                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtro Recibido por (buscador avanzado) --}}
        <div class="campo" style="margin:0;min-width:150px;">
            <label>Recibido por</label>
            <input type="hidden" name="id_usuario_recibido" :value="filtroRecibido"/>
            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaRecibidos, placeholder: 'Todos' })" x-modelable="value" x-model="filtroRecibido" @click.outside="open=false">
                <button type="button" class="ss-btn" @click="toggle()">
                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                    <div class="ss-search">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar…"/>
                    </div>
                    <div class="ss-list">
                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">Todos</button>
                        <template x-for="o in filtradas" :key="o.id">
                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                        </template>
                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtro Asignado a (buscador avanzado) --}}
        <div class="campo" style="margin:0;min-width:150px;">
            <label>Asignado a</label>
            <input type="hidden" name="id_usuario_asignado" :value="filtroAsignado"/>
            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaPersonal, placeholder: 'Todos' })" x-modelable="value" x-model="filtroAsignado" @click.outside="open=false">
                <button type="button" class="ss-btn" @click="toggle()">
                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                    <div class="ss-search">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar…"/>
                    </div>
                    <div class="ss-list">
                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">Todos</button>
                        <template x-for="o in filtradas" :key="o.id">
                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                        </template>
                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtro Archivado en (buscador avanzado) --}}
        <div class="campo" style="margin:0;min-width:150px;">
            <label>Archivado en</label>
            <input type="hidden" name="id_archivador" :value="filtroArchivador"/>
            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaArchivadores, placeholder: 'Todos' })" x-modelable="value" x-model="filtroArchivador" @click.outside="open=false">
                <button type="button" class="ss-btn" @click="toggle()">
                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                    <div class="ss-search">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar…"/>
                    </div>
                    <div class="ss-list">
                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">Todos</button>
                        <template x-for="o in filtradas" :key="o.id">
                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                        </template>
                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="campo" style="margin:0;min-width:100px;">
            <label>Desde</label>
            <input type="date" name="desde" value="{{ $desde }}" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text-1);font-size:13px;width:100%;"/>
        </div>
        <div class="campo" style="margin:0;min-width:100px;">
            <label>Hasta</label>
            <input type="date" name="hasta" value="{{ $hasta }}" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text-1);font-size:13px;width:100%;"/>
        </div>

        <button type="submit" class="btn btn-azul">Filtrar</button>
        @if($q || $tipo || $depto || $desde || $hasta || request('facultad') || request('programa') || request('id_usuario_recibido') || request('id_usuario_asignado') || request('id_archivador'))
            <a href="{{ route('correspondencias.index') }}" class="btn btn-outline">Limpiar</a>
        @endif
    </form>
</div>

    {{-- ── CABECERA ── --}}
    <div class="sec-header">
        <div class="sec-header-l">
            <h2>Archivo de Correspondencia</h2>
            <p>{{ $correspondencias->total() }} registro(s) encontrado(s)</p>
        </div>
        <div class="sec-header-r">
            <button @click="abrirCrear()" class="btn btn-azul">
                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Nueva Correspondencia
            </button>
        </div>
    </div>

    {{-- ── TABLA ── --}}
    <div class="card">
        <div class="t-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha / Hora</th>
                        <th>N° de Carta</th>
                        <th>Procedencia</th>
                        <th>Detalle</th>
                        <th>Recibido por</th>
                        <th>Estado</th>
                        <th>Carta</th>
                        <th>Tipo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($correspondencias as $doc)
                    @php
                        $facultadNombre = $doc->id_facultad ? optional($facultades->firstWhere('id_facultad', $doc->id_facultad))->facultad : null;
                        $programaNombre = $doc->id_programa ? optional($programas->firstWhere('id_programa', $doc->id_programa))->programa : null;
                        $estadoBadge = match($doc->estado) {
                            'en_progreso' => ['badge-amber', 'En Progreso'],
                            'finalizado'  => ['badge-verde', 'Finalizado'],
                            default       => ['badge-azul', 'Recibido'],
                        };
                    @endphp
                    <tr>
                        <td style="color:var(--text-3);font-size:12px;">{{ $correspondencias->firstItem() + $loop->index }}</td>
                        <td style="white-space:nowrap;color:var(--text-2);">
                            {{ $doc->fecha?->format('d/m/Y') }}
                            <br><span style="color:var(--text-3);font-size:12px;">{{ $doc->hora ? substr($doc->hora,0,5) : '' }}</span>
                        </td>
                        <td>
                            <span style="font-family:monospace;font-size:12.5px;font-weight:600;color:var(--azul-mid);">
                                {{ $doc->codigo }}
                            </span>
                        </td>
                        <td class="truncate" title="{{ $doc->departamento?->nombre }} {{ $facultadNombre }} {{ $programaNombre }}">
                            @if($facultadNombre)
                                {{ $facultadNombre }}
                                @if($programaNombre)<br><span style="color:var(--text-3);font-size:12px;">{{ $programaNombre }}</span>@endif
                            @elseif($doc->departamento)
                                {{ $doc->departamento->nombre }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="truncate-sm" title="{{ $doc->detalle }}">{{ $doc->detalle ?: '—' }}</td>
                        <td class="truncate-sm">{{ $doc->recibido_por ?: '—' }}</td>
                        <td>
                            <span class="badge {{ $estadoBadge[0] }}">{{ $estadoBadge[1] }}</span>
                            @if($doc->estado === 'en_progreso' && $doc->usuarioAsignado)
                            <br><span style="color:var(--text-3);font-size:11px;">{{ $doc->usuarioAsignado->persona->nombre ?? $doc->usuarioAsignado->usuario }}</span>
                            @endif
                        </td>
                        <td>
                            @if($doc->tiene_archivo)
                            <a href="{{ route('correspondencias.archivo', $doc->id_correspondencia) }}" target="_blank"
                               class="act-btn view-btn" style="display:inline-flex;text-decoration:none;"
                               title="Ver carta{{ $doc->documento_nombre ? ' — '.$doc->documento_nombre : '' }}">
                                <svg viewBox="0 0 24 24"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                            </a>
                            @else
                            <span style="color:var(--text-3);">—</span>
                            @endif
                        </td>
                        <td>
                            @if($doc->tipo)
                            <span class="badge badge-azul">{{ $doc->tipo->tipo }}</span>
                            @else
                            <span style="color:var(--text-3);">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="td-acc">
                                <button @click="abrirVer({{ $doc->id_correspondencia }})" class="act-btn view-btn" title="Ver detalle">
                                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                                <button @click="abrirEditar({{ $doc->id_correspondencia }})" class="act-btn" title="Editar">
                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                {{-- Siempre visible: permite asignar o corregir la asignación aunque ya esté en progreso/finalizado --}}
                                <button @click="abrirAsignar({{ $doc->id_correspondencia }}, '{{ addslashes($doc->codigo) }}')" class="act-btn" title="{{ $doc->id_usuario_asignado ? 'Reasignar personal' : 'Asignar personal' }}">
                                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                </button>
                                {{-- Siempre visible: permite archivar/finalizar o corregir dónde quedó archivado --}}
                                <button @click="abrirFinalizar({{ $doc->id_correspondencia }}, '{{ addslashes($doc->codigo) }}')" class="act-btn" title="{{ $doc->estado === 'finalizado' ? 'Editar archivo' : 'Archivar / Finalizar' }}">
                                    <svg viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                                </button>
                                <button @click="abrirDel({{ $doc->id_correspondencia }}, '{{ addslashes($doc->codigo) }}')" class="act-btn del" title="Eliminar">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10">
                            <div class="gap-empty">
                                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                <p>No hay correspondencia{{ $q ? " que coincida con \"{$q}\"" : '' }}.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="t-footer">
            <div class="t-info">Mostrando <strong>{{ $correspondencias->count() }}</strong> de <strong>{{ $correspondencias->total() }}</strong></div>
            <div class="pagination">
                @if($correspondencias->onFirstPage())
                    <button class="pag-btn" disabled><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>
                @else
                    <a href="{{ $correspondencias->previousPageUrl() }}" class="pag-btn"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></a>
                @endif
                @foreach($correspondencias->getUrlRange(max(1,$correspondencias->currentPage()-2), min($correspondencias->lastPage(),$correspondencias->currentPage()+2)) as $page => $url)
                    <a href="{{ $url }}" class="pag-btn {{ $page == $correspondencias->currentPage() ? 'active' : '' }}">{{ $page }}</a>
                @endforeach
                @if($correspondencias->hasMorePages())
                    <a href="{{ $correspondencias->nextPageUrl() }}" class="pag-btn"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></a>
                @else
                    <button class="pag-btn" disabled><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>
                @endif
            </div>
        </div>
    </div>

{{-- ════ MODAL: CREAR / EDITAR ════ --}}
<div x-show="modalDoc" class="m-ov" style="display:none;" @click.self="cerrarModalDoc()" x-transition>
    <div class="modal modal-lg modal-clip">
        <div class="m-head">
            <div class="m-head-l">
                <div class="m-ico azul">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
                </div>
                <div>
                    <h4 x-text="modoEditar ? 'Editar Correspondencia' : 'Registrar Correspondencia'"></h4>
                    <p>Completa los datos</p>
                </div>
            </div>
            <button class="btn-x" @click="cerrarModalDoc()"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>

        <form
            @submit.prevent="guardarDoc($event)"
            :action="modoEditar ? `/correspondencias/${editid}` : '/correspondencias'"
            enctype="multipart/form-data">

            @csrf
            <input type="hidden" name="_method" :value="modoEditar ? 'PUT' : 'POST'">

            <div class="m-body">
                <div class="flash flash-err" x-show="formError" x-cloak style="margin-bottom:14px;" x-text="formError"></div>

                <div class="campo-row">
                    <div class="campo">
                        <label>Nro. Carta / Código *</label>
                        <div class="iw">
                            <input type="text" name="codigo" x-model="fCodigo" placeholder="Ej: R-0042" required maxlength="50"/>
                            <svg viewBox="0 0 24 24"><path d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                        </div>
                    </div>
                    <div class="campo">
                        <label>Fecha / Hora</label>
                        <div style="display:flex;gap:8px;">
                            <input type="date" name="fecha" x-model="ffechaMostrar" style="flex:1.2;min-width:0;"/>
                            <input type="time" name="hora" x-model="fHoraMostrar" style="flex:1;min-width:0;"/>
                        </div>
                    </div>
                </div>

                <div class="procedencia-box">
                    <label class="procedencia-title">Procedencia * (elige una opción)</label>

                    <div class="campo-row">
                        <div class="campo" style="margin-bottom:0;">
                            <label>Facultad</label>
                            <input type="hidden" name="id_facultad" :value="fFacultad"/>
                            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => todasFacultades.map(f => ({ id: f.id_facultad, label: f.facultad })), placeholder: '— Sin facultad —' })" x-modelable="value" x-model="fFacultad" @click.outside="open=false">
                                <button type="button" class="ss-btn" @click="toggle()">
                                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                                    <div class="ss-search">
                                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar facultad…"/>
                                    </div>
                                    <div class="ss-list">
                                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">— Sin facultad —</button>
                                        <template x-for="o in filtradas" :key="o.id">
                                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                                        </template>
                                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="campo" style="margin-bottom:0;">
                            <label>Carrera</label>
                            <input type="hidden" name="id_programa" :value="fPrograma"/>
                            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => carrerasFiltradas.map(p => ({ id: p.id_programa, label: p.programa })), placeholder: '— Sin carrera —' })" x-modelable="value" x-model="fPrograma" @click.outside="open=false">
                                <button type="button" class="ss-btn" @click="toggle()">
                                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                                    <div class="ss-search">
                                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar carrera…"/>
                                    </div>
                                    <div class="ss-list">
                                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">— Sin carrera —</button>
                                        <template x-for="o in filtradas" :key="o.id">
                                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                                        </template>
                                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="procedencia-or">— o —</div>

                    <div class="campo" style="margin-bottom:0;">
                        <label>Departamento</label>
                        <input type="hidden" name="id_departamento" :value="fDepto"/>
                        <div class="campo-add">
                            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaDeptos, placeholder: '— Sin departamento —' })" x-modelable="value" x-model="fDepto" @click.outside="open=false">
                                <button type="button" class="ss-btn" @click="toggle()">
                                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                                    <div class="ss-search">
                                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar departamento…"/>
                                    </div>
                                    <div class="ss-list">
                                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">— Sin departamento —</button>
                                        <template x-for="o in filtradas" :key="o.id">
                                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                                        </template>
                                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn-add-cat" @click="abrirMiniCat('departamentos')" title="Nuevo departamento">
                                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="campo-row">
                    <div class="campo">
                        <label>Tipo de Documento</label>
                        <input type="hidden" name="id_tipo" :value="fTipo"/>
                        <div class="campo-add">
                            <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaTipos, placeholder: '— Sin tipo —' })" x-modelable="value" x-model="fTipo" @click.outside="open=false">
                                <button type="button" class="ss-btn" @click="toggle()">
                                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                                    <div class="ss-search">
                                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar tipo…"/>
                                    </div>
                                    <div class="ss-list">
                                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">— Sin tipo —</button>
                                        <template x-for="o in filtradas" :key="o.id">
                                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                                        </template>
                                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn-add-cat" @click="abrirMiniCat('tipos')" title="Nuevo tipo de documento">
                                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Habilitar edición del Archivador si el documento está Finalizado --}}
                <div x-show="modoEditar && fEstado === 'finalizado'" x-cloak class="campo" style="margin-top:14px; background: rgba(var(--verde), 0.05); padding:12px; border-radius:8px; border:1.5px solid var(--border);">
                    <label style="font-weight: 700;">Ubicación de Archivo (Trámite Finalizado)</label>
                    <input type="hidden" name="id_archivador" :value="fArchivador"/>
                    <div class="campo-add">
                        <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaArchivadores, placeholder: '— Seleccionar ubicación —' })" x-modelable="value" x-model="fArchivador" @click.outside="open=false">
                            <button type="button" class="ss-btn" @click="toggle()">
                                <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                                <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>
                            <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                                <div class="ss-search">
                                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                    <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar ubicación…"/>
                                </div>
                                <div class="ss-list">
                                    <template x-for="o in filtradas" :key="o.id">
                                        <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                                    </template>
                                    <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-add-cat" @click="abrirMiniCat('archivadores')" title="Nueva ubicación de archivo">
                            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        </button>
                    </div>
                </div>

                <div class="campo">
                    <label>Documento adjunto (PDF o foto) <span style="color:var(--text-3);font-weight:400;">(opcional)</span></label>
                    <div class="iw">
                        <input type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/*"/>
                        <svg viewBox="0 0 24 24"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    </div>
                    <p x-show="fArchivoActual" x-cloak style="margin:6px 0 0;font-size:12.5px;">
                        <span style="color:var(--text-3);">Archivo actual:</span>
                        <a :href="fArchivoUrl" target="_blank" style="color:var(--azul-mid);font-weight:600;">Ver archivo</a>
                        <span style="color:var(--text-3);"> — sube uno nuevo para reemplazarlo.</span>
                    </p>
                </div>

                <div class="campo">
                    <label>Detalle *</label>
                    <textarea name="detalle" x-model="fDetalle" placeholder="Descripción o detalle del documento…" rows="3" required></textarea>
                </div>
            </div>

            <div class="m-footer">
                <button type="button" class="btn btn-outline" @click="cerrarModalDoc()">Cancelar</button>
                <button type="submit" class="btn btn-azul" :disabled="guardando">
                    <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
                    <span x-text="guardando ? 'Guardando…' : (modoEditar ? 'Guardar Cambios' : 'Registrar')"></span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ════ MODAL: ASIGNAR PERSONAL (Estado 2 — En Progreso) ════ --}}
<div x-show="modalAsignar" class="m-ov" style="display:none;" @click.self="modalAsignar=false" x-transition>
    <div class="modal" style="max-width:440px;">
        <div class="m-head">
            <div class="m-head-l">
                <div class="m-ico azul">
                    <svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                </div>
                <div>
                    <h4>Asignar Personal</h4>
                    <p x-text="'Código: ' + asignarCodigo"></p>
                </div>
            </div>
            <button class="btn-x" @click="modalAsignar=false"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>
        <div class="m-body">
            <div class="flash flash-err" x-show="asignarError" x-cloak style="margin-bottom:12px;" x-text="asignarError"></div>
            <div class="campo" style="margin:0;">
                <label>Personal encargado *</label>
                <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaPersonal, placeholder: '— Seleccionar —' })" x-modelable="value" x-model="fPersonalAsignado" @click.outside="open=false">
                    <button type="button" class="ss-btn" @click="toggle()">
                        <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                        <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                        <div class="ss-search">
                            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar personal…"/>
                        </div>
                        <div class="ss-list">
                            <template x-for="o in filtradas" :key="o.id">
                                <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                            </template>
                            <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="m-footer">
            <button type="button" class="btn btn-outline" @click="modalAsignar=false">Cancelar</button>
            <button type="button" class="btn btn-azul" :disabled="asignarGuardando" @click="guardarAsignar()">
                <span x-text="asignarGuardando ? 'Guardando…' : 'Asignar'"></span>
            </button>
        </div>
    </div>
</div>

{{-- ════ MODAL: ARCHIVAR / FINALIZAR (Estado 3) ════ --}}
<div x-show="modalFinalizar" class="m-ov" style="display:none;" @click.self="modalFinalizar=false" x-transition>
    <div class="modal modal-lg">
        <div class="m-head">
            <div class="m-head-l">
                <div class="m-ico verde">
                    <svg viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                </div>
                <div>
                    <h4>Archivar y Finalizar</h4>
                    <p x-text="'Código: ' + finalizarCodigo"></p>
                </div>
            </div>
            <button class="btn-x" @click="modalFinalizar=false"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>
        <div class="m-body">
            <div class="flash flash-err" x-show="finalizarError" x-cloak style="margin-bottom:12px;" x-text="finalizarError"></div>

            <div class="campo">
                <label>Archivado en *</label>
                <div class="campo-add">
                    <div class="ss" :class="open && 'open'" x-data="ssel({ options: () => listaArchivadores, placeholder: '— Seleccionar ubicación —' })" x-modelable="value" x-model="fArchivadorFin" @click.outside="open=false">
                        <button type="button" class="ss-btn" @click="toggle()">
                            <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                            <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                            <div class="ss-search">
                                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar ubicación…"/>
                            </div>
                            <div class="ss-list">
                                <template x-for="o in filtradas" :key="o.id">
                                    <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                                </template>
                                <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-add-cat" @click="abrirMiniCat('archivadores')" title="Nueva ubicación de archivo">
                        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    </button>
                </div>
            </div>

            <div class="campo">
                <label>Providencia <span style="color:var(--text-3);font-weight:400;">(opcional)</span></label>
                <textarea x-model="fProvidenciaFin" placeholder="Instrucción o resolución dictada sobre este documento…" rows="2"></textarea>
            </div>

            <div class="campo">
                <label>Ruta - Destino <span style="color:var(--text-3);font-weight:400;">(opcional)</span></label>
                <div class="iw">
                    <input type="text" x-model="fRutaDestinoFin" placeholder="A dónde se derivó el documento" maxlength="150"/>
                    <svg viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg>
                </div>
            </div>
        </div>
        <div class="m-footer">
            <button type="button" class="btn btn-outline" @click="modalFinalizar=false">Cancelar</button>
            <button type="button" class="btn btn-azul" :disabled="finalizarGuardando" @click="guardarFinalizar()">
                <span x-text="finalizarGuardando ? 'Guardando…' : 'Archivar y Finalizar'"></span>
            </button>
        </div>
    </div>
</div>

    {{-- ════ MODAL: NUEVO CATÁLOGO (tipo / departamento / archivado en) ════ --}}
    <div x-show="miniCat" class="m-ov" style="display:none;z-index:10000;" @click.self="miniCat=null" x-transition>
        <div class="modal" style="max-width:380px;">
            <div class="m-head">
                <div class="m-head-l">
                    <div class="m-ico azul">
                        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    </div>
                    <div>
                        <h4 x-text="miniTitulo"></h4>
                        <p>Se guarda y se selecciona al instante</p>
                    </div>
                </div>
                <button class="btn-x" @click="miniCat=null"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
            </div>
            <div class="m-body">
                <div class="flash flash-err" x-show="miniError" x-cloak style="margin-bottom:12px;" x-text="miniError"></div>
                <div class="campo" style="margin:0;">
                    <label>Nombre *</label>
                    <div class="iw">
                        <input type="text" x-model="miniNombre" maxlength="100" placeholder="Escribe el nombre…"
                               @keydown.enter.prevent="guardarMiniCat()"/>
                        <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                    </div>
                </div>
            </div>
            <div class="m-footer">
                <button type="button" class="btn btn-outline" @click="miniCat=null">Cancelar</button>
                <button type="button" class="btn btn-azul" :disabled="miniGuardando" @click="guardarMiniCat()">
                    <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
                    <span x-text="miniGuardando ? 'Guardando…' : 'Guardar'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- ════ MODAL: VER DETALLE ════ --}}
    <div x-show="modalVer" class="m-ov" style="display:none;" @click.self="modalVer=false" x-transition>
        <div class="modal modal-lg">
            <div class="m-head">
                <div class="m-head-l">
                    <div class="m-ico verde">
                        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </div>
                    <div>
                        <h4>Detalle de Correspondencia</h4>
                        <p x-text="'Código: ' + (verDoc.codigo || '')"></p>
                    </div>
                </div>
                <button class="btn-x" @click="modalVer=false"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
            </div>
            <div class="m-body">
                <div class="ficha-grid">
                    <div class="ficha-item"><label>Código</label><span x-text="verDoc.codigo || '—'"></span></div>
                    <div class="ficha-item"><label>Fecha</label><span x-text="(verDoc.fecha || '—').substring(0,10)"></span></div>
                    <div class="ficha-item"><label>Hora</label><span x-text="(verDoc.hora || '—').substring(0,5)"></span></div>
                    <div class="ficha-item">
                        <label>Estado</label>
                        <span x-text="{recibido:'Recibido', en_progreso:'En Progreso', finalizado:'Finalizado'}[verDoc.estado] || 'Recibido'"></span>
                    </div>
                    <div class="ficha-item"><label>Creado</label><span x-text="verDoc.created_at ? new Date(verDoc.created_at).toLocaleString() : '—'"></span></div>
                    <div class="ficha-item"><label>Última actualización </label><span x-text="verDoc.updated_at ? new Date(verDoc.updated_at).toLocaleString() : '—'"></span></div>
                    <div class="ficha-item"><label>Tiempo transcurrido</label><span x-text="tiempoTranscurrido(verDoc.created_at)"></span></div>
                    <div class="ficha-item"><label>Facultad</label><span x-text="verDoc.facultad_nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Carrera</label><span x-text="verDoc.programa_nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Tipo</label><span x-text="verDoc.tipo?.tipo || '—'"></span></div>
                    <div class="ficha-item"><label>Departamento</label><span x-text="verDoc.departamento?.nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Recibido por</label><span x-text="verDoc.recibido_por || '—'"></span></div>
                    <div class="ficha-item"><label>Asignado a</label><span x-text="verDoc.usuario_asignado?.persona?.nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Archivado en</label><span x-text="verDoc.archivador?.nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Ruta - Destino</label><span x-text="verDoc.ruta_destino || '—'"></span></div>
                    <hr class="ficha-sep"/>
                    <div class="ficha-item" style="grid-column:1/-1;">
                        <label>Archivo adjunto</label>
                        <template x-if="verDoc.tiene_archivo">
                            <div>
                                <a :href="'/correspondencias/' + verDoc.id_correspondencia + '/archivo'" target="_blank" style="color:var(--azul-mid);font-weight:600;font-size:12.5px;">Abrir en pestaña nueva</a>
                                <div class="doc-preview">
                                    <template x-if="(verDoc.documento_mime || '').includes('pdf')">
                                        <iframe :src="'/correspondencias/' + verDoc.id_correspondencia + '/archivo'" class="doc-preview-frame"></iframe>
                                    </template>
                                    <template x-if="(verDoc.documento_mime || '').includes('image')">
                                        <img :src="'/correspondencias/' + verDoc.id_correspondencia + '/archivo'" class="doc-preview-img"/>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <template x-if="!verDoc.tiene_archivo">
                            <span style="color:var(--text-3);">—</span>
                        </template>
                    </div>
                    <hr class="ficha-sep"/>
                    <div class="ficha-item" style="grid-column:1/-1;">
                        <label>Detalle</label>
                        <span x-text="verDoc.detalle || 'Sin detalle registrado.'"></span>
                    </div>
                    <div class="ficha-item" style="grid-column:1/-1;">
                        <label>Providencia</label>
                        <span x-text="verDoc.providencia || 'Sin providencia registrada.'"></span>
                    </div>
                    <div class="ficha-item"><label>Registrado por</label><span x-text="verDoc.usuario?.persona?.nombre || '—'"></span></div>
                </div>
            </div>
            <div class="m-footer">
                <button type="button" class="btn btn-outline" @click="modalVer=false">Cerrar</button>
                <button type="button" class="btn btn-azul" @click="modalVer=false; abrirEditar(verDoc.id_correspondencia)">
                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Editar
                </button>
            </div>
        </div>
    </div>

    {{-- ════ MODAL: ELIMINAR ════ --}}
    <div x-show="modalDel" class="m-ov" style="display:none;" @click.self="modalDel=false" x-transition>
        <div class="modal" style="max-width:420px;">
            <div class="m-head">
                <div class="m-head-l">
                    <div class="m-ico rojo"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg></div>
                    <div><h4>Eliminar Correspondencia</h4><p>Esta acción es permanente</p></div>
                </div>
                <button class="btn-x" @click="modalDel=false"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
            </div>
            <div class="m-body">
                <div class="alert-box">
                    <p>¿Eliminar el registro <strong x-text="delCodigo"></strong>? Esta acción no se puede deshacer.</p>
                </div>
            </div>
            <div class="m-footer">
                <button type="button" class="btn btn-outline" @click="modalDel=false">Cancelar</button>
                <form method="POST" :action="'/correspondencias/' + delid" style="display:inline;">
                    @csrf <input type="hidden" name="_method" value="DELETE"/>
                    <button type="submit" class="btn btn-rojo">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                        Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>{{-- fin Alpine --}}
@endsection

@push('scripts')
<script>
window.__openCatalog = function(cual) {
    const rutas = {
        tipos: '/catalogos/tipos',
        departamentos: '/catalogos/departamentos',
        archivadores: '/catalogos/archivadores'
    };

    window.location.href = rutas[cual] || '/correspondencias';
};
</script>
@endpush