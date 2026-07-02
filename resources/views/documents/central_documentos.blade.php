{{--
    documents/central_documentos.blade.php
    ════════════════════════════════════════
    Vista principal de correspondencia.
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
<script type="application/json" id="data-facultades">@json($facultades->map(fn($f) => ['id_facultad' => $f->id_facultad, 'facultad' => $f->facultad]))</script>
<script type="application/json" id="data-programas">@json($programas->map(fn($p) => ['id_programa' => $p->id_programa, 'programa' => $p->programa, 'id_facultad' => $p->id_facultad]))</script>
<div id="docApp" x-data="{
    modalDoc:   false,
    modalVer:   false,
    modalDel:   false,

    modoEditar: false,
    editid:     null,

    fCodigo: '', fDetalle: '',
    fHoras: '', fTipo: '', fArchivador: '', fDepto: '',
    fFacultad: '', fPrograma: '',
    fProvidencia: '', fRutaDestino: '',
    ffechaMostrar: '', fHoraMostrar: '',

    fArchivoActual: false, fArchivoUrl: '',
    todasFacultades: JSON.parse(document.getElementById('data-facultades').textContent),
    todosProgramas: JSON.parse(document.getElementById('data-programas').textContent),
    get carrerasFiltradas() {
        if (!this.fFacultad) return this.todosProgramas;
        return this.todosProgramas.filter(p => String(p.id_facultad) === String(this.fFacultad));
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

    abrirCrear() {
        this.modoEditar = false; this.editid = null;
        this.fCodigo=''; this.fDetalle='';
        this.fHoras=''; this.fTipo=''; this.fArchivador=''; this.fDepto='';
        this.fFacultad=''; this.fPrograma='';
        this.fProvidencia=''; this.fRutaDestino='';
        this.ffechaMostrar=''; this.fHoraMostrar='';
        this.fArchivoActual=false; this.fArchivoUrl='';
        this.modalDoc = true;
    },

    async abrirEditar(id) {
        try {
            const r = await fetch('/correspondencias/' + id, { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            const d = await r.json();
            this.editid = d.id_correspondencia;
            this.fCodigo = d.codigo; this.fDetalle = d.detalle || '';
            this.ffechaMostrar = d.fecha; this.fHoraMostrar = (d.hora || '').substring(0,5);
            this.fHoras = d.horas || ''; this.fTipo = d.id_tipo || '';
            this.fArchivador = d.id_archivador || '';
            this.fDepto = d.id_departamento || '';
            this.fFacultad = d.id_facultad || ''; this.fPrograma = d.id_programa || '';
            this.fProvidencia = d.providencia || '';
            this.fRutaDestino = d.ruta_destino || '';
            this.fArchivoActual = !!d.tiene_archivo;
            this.fArchivoUrl = this.fArchivoActual ? ('/correspondencias/' + id + '/archivo') : '';
            this.modoEditar = true; this.modalDoc = true;
        } catch(e) { alert('Error al cargar el documento.'); }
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

    {{-- ── FILTROS Y BUSCADOR ── --}}
    <div class="card card-pad" style="margin-bottom:16px;">
        <form method="GET" action="{{ route('correspondencias.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="campo" style="margin:0;flex:1;min-width:160px;">
                <label>Buscar</label>
                <div class="buscador" style="width:100%;">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Código, detalle…" style="width:100%;"/>
                </div>
            </div>
            <div class="campo" style="margin:0;min-width:130px;">
                <label>Tipo</label>
                <div class="sel-wrap">
                    <select name="tipo" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text-1);font-size:13px;width:100%;appearance:none;">
                        <option value="">Todos</option>
                        @foreach($tipos as $t)
                        <option value="{{ $t->id_tipo }}" {{ $tipo == $t->id_tipo ? 'selected' : '' }}>{{ $t->tipo }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="campo" style="margin:0;min-width:130px;">
                <label>Departamento</label>
                <div class="sel-wrap">
                    <select name="depto" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text-1);font-size:13px;width:100%;appearance:none;">
                        <option value="">Todos</option>
                        @foreach($departamentos as $d)
                        <option value="{{ $d->id_departamento }}" {{ $depto == $d->id_departamento ? 'selected' : '' }}>{{ $d->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="campo" style="margin:0;min-width:110px;">
                <label>Desde</label>
                <input type="date" name="desde" value="{{ $desde }}" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text-1);font-size:13px;"/>
            </div>
            <div class="campo" style="margin:0;min-width:110px;">
                <label>Hasta</label>
                <input type="date" name="hasta" value="{{ $hasta }}" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:9px;background:var(--surface);color:var(--text-1);font-size:13px;"/>
            </div>
            <button type="submit" class="btn btn-azul">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Filtrar
            </button>
            @if($q || $tipo || $depto || $desde || $hasta)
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
                        <th>Código</th>
                        <th>Fecha / Hora</th>
                        <th>Procedencia</th>
                        <th>Tipo</th>
                        <th>Recibido por</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($correspondencias as $doc)
                    @php
                        $facultadNombre = $doc->id_facultad ? optional($facultades->firstWhere('id_facultad', $doc->id_facultad))->facultad : null;
                        $programaNombre = $doc->id_programa ? optional($programas->firstWhere('id_programa', $doc->id_programa))->programa : null;
                    @endphp
                    <tr>
                        <td style="color:var(--text-3);font-size:12px;">{{ $correspondencias->firstItem() + $loop->index }}</td>
                        <td>
                            <span style="font-family:monospace;font-size:12.5px;font-weight:600;color:var(--azul-mid);">
                                {{ $doc->codigo }}
                            </span>
                        </td>
                        <td style="white-space:nowrap;color:var(--text-2);">
                            {{ $doc->fecha?->format('d/m/Y') }}
                            <br><span style="color:var(--text-3);font-size:12px;">{{ $doc->hora ? substr($doc->hora,0,5) : '' }}</span>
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
                        <td>
                            @if($doc->tipo)
                            <span class="badge badge-azul">{{ $doc->tipo->tipo }}</span>
                            @else
                            <span style="color:var(--text-3);">—</span>
                            @endif
                        </td>
                        <td class="truncate">{{ $doc->recibido_por ?: '—' }}</td>
                        <td>
                            <div class="td-acc">
                                <button @click="abrirVer({{ $doc->id_correspondencia }})" class="act-btn view-btn" title="Ver detalle">
                                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                                <button @click="abrirEditar({{ $doc->id_correspondencia }})" class="act-btn" title="Editar">
                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                <button @click="abrirDel({{ $doc->id_correspondencia }}, '{{ addslashes($doc->codigo) }}')" class="act-btn del" title="Eliminar">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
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
<div x-show="modalDoc" class="m-ov" style="display:none;" @click.self="modalDoc=false" x-transition>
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
            <button class="btn-x" @click="modalDoc=false"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>

        <form
            method="POST"
            :action="modoEditar ? `/correspondencias/${editid}` : '/correspondencias'"
            enctype="multipart/form-data">

            @csrf
            <input type="hidden" name="_method" :value="modoEditar ? 'PUT' : 'POST'">

            <div class="m-body">
                @if($errors->any())
                <div class="flash flash-err" style="margin-bottom:14px;">
                    {{ $errors->first() }}
                </div>
                @endif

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
                        <div class="iw" style="background:var(--surface-2, #f4f6f9); border-style:dashed;">
                            <template x-if="!modoEditar">
                                <span style="color:var(--text-3);font-size:13px;padding:8px 0;">Se registra automáticamente al guardar</span>
                            </template>
                            <template x-if="modoEditar">
                                <span style="color:var(--text-2);font-size:13px;padding:8px 0;" x-text="ffechaMostrar + ' — ' + fHoraMostrar"></span>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="procedencia-box">
                    <label class="procedencia-title">Procedencia * (elige una opción)</label>

                    <div class="campo-row">
                        <div class="campo" style="margin-bottom:0;">
                            <label>Facultad</label>
                            <div class="sel-wrap">
                                <select name="id_facultad" x-model="fFacultad" @change="fPrograma = ''; fDepto = ''">
                                    <option value="">— Sin facultad —</option>
                                    @foreach($facultades as $f)
                                    <option value="{{ $f->id_facultad }}">{{ $f->facultad }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="campo" style="margin-bottom:0;">
                            <label>Carrera</label>
                            <div class="sel-wrap">
                                <select name="id_programa" x-model="fPrograma">
                                    <option value="">— Sin carrera —</option>
                                    <template x-for="p in carrerasFiltradas" :key="p.id_programa">
                                        <option :value="p.id_programa" x-text="p.programa"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="procedencia-or">— o —</div>

                    <div class="campo" style="margin-bottom:0;">
                        <label>Departamento</label>
                        <div class="sel-wrap">
                            <select name="id_departamento" x-model="fDepto" @change="fFacultad = ''; fPrograma = ''">
                                <option value="">— Sin departamento —</option>
                                @foreach($departamentos as $d)
                                <option value="{{ $d->id_departamento }}">{{ $d->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="campo-row">
                    <div class="campo">
                        <label>Tipo de Documento</label>  
                        <div class="sel-wrap">
                            <select name="id_tipo" x-model="fTipo">
                                <option value="">— Sin tipo —</option>
                                @foreach($tipos as $t)
                                <option value="{{ $t->id_tipo }}">{{ $t->tipo }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="campo">
                    <label>Documento adjunto (PDF o foto) *</label>
                    <div class="iw">
                        <input type="file" name="documento" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/*" :required="!modoEditar"/>
                        <svg viewBox="0 0 24 24"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    </div>
                    <p x-show="fArchivoActual" x-cloak style="margin:6px 0 0;font-size:12.5px;">
                        <span style="color:var(--text-3);">Archivo actual:</span>
                        <a :href="fArchivoUrl" target="_blank" style="color:var(--azul-mid);font-weight:600;">Ver archivo</a>
                        <span style="color:var(--text-3);"> — sube uno nuevo para reemplazarlo.</span>
                    </p>
                </div>

                <div class="campo">
                    <label>Archivado en</label>
                    <div class="sel-wrap">
                        <select name="id_archivador" x-model="fArchivador">
                            <option value="">— Sin ubicación —</option>
                            @foreach($archivadores as $a)
                            <option value="{{ $a->id_archivador }}">{{ $a->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="campo">
                    <label>Detalle *</label>
                    <textarea name="detalle" x-model="fDetalle" placeholder="Descripción o detalle del documento…" rows="3" required></textarea>
                </div>

                <div class="campo">
                    <label>Providencia <span style="color:var(--text-3);font-weight:400;">(opcional, se suele llenar después)</span></label>
                    <textarea name="providencia" x-model="fProvidencia" placeholder="Instrucción o resolución dictada sobre este documento…" rows="2"></textarea>
                </div>

                <div class="campo">
                    <label>Ruta - Destino <span style="color:var(--text-3);font-weight:400;">(opcional, se suele llenar después)</span></label>
                    <div class="iw">
                        <input type="text" name="ruta_destino" x-model="fRutaDestino" placeholder="A dónde se derivó el documento" maxlength="150"/>
                        <svg viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg>
                    </div>
                </div>
            </div>

            <div class="m-footer">
                <button type="button" class="btn btn-outline" @click="modalDoc=false">Cancelar</button>
                <button type="submit" class="btn btn-azul">
                    <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
                    <span x-text="modoEditar ? 'Guardar Cambios' : 'Registrar'"></span>
                </button>
            </div>
        </form>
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
                    <div class="ficha-item"><label>Fecha</label><span x-text="verDoc.fecha || '—'"></span></div>
                    <div class="ficha-item"><label>Hora</label><span x-text="(verDoc.hora || '—').substring(0,5)"></span></div>
                    <div class="ficha-item"><label>Facultad</label><span x-text="verDoc.facultad_nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Carrera</label><span x-text="verDoc.programa_nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Tipo</label><span x-text="verDoc.tipo?.tipo || '—'"></span></div>
                    <div class="ficha-item"><label>Departamento</label><span x-text="verDoc.departamento?.nombre || '—'"></span></div>
                    <div class="ficha-item"><label>Recibido por</label><span x-text="verDoc.recibido_por || '—'"></span></div>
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