{{--
    admin/dc_admin_usuarios.blade.php
    ═════════════════════════════════
    Gestión de usuarioS del sistema — solo admin_sistema.

    CONCEPTO CLAVE:
      Primero se registra una PERSONA → luego se le crea una CUENTA.
      El modal de "Nuevo Usuario" tiene un selector "Asignar a persona"
      que solo muestra las personas que AÚN NO tienen cuenta.

    Recibe del controlador (UsuarioController@index):
      $usuarios         → paginación de usuarios con su persona
      $personasSinCuenta → personas disponibles para recibir cuenta
      $q                → texto de búsqueda
--}}
@extends('layouts.app')

@section('titulo', 'Gestión de Usuarios — Data Center')
@section('topbar_titulo', 'Gestión de Usuarios')
@section('topbar_sub', 'Usuarios')
@section('sb_rol', 'Admin Sistema')
@section('usr_iniciales', auth()->user()->persona->iniciales ?? 'AS')
@section('usr_nombre',    auth()->user()->persona->nombre ?? 'Admin')
@section('usr_rol', 'Administrador Sistema')

@section('sidebar_menu')
<div class="sb-label">Menú</div>
<a class="nav-i {{ request()->routeIs('correspondencias.*') ? 'active' : '' }}" href="{{ route('correspondencias.index') }}" data-tip="Correspondencia">
    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <span class="nav-i-txt">Correspondencia</span>
</a>

<a class="nav-i {{ request()->routeIs('personas.*') ? 'active' : '' }}" href="{{ route('personas.index') }}" data-tip="Personas">
    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
    <span class="nav-i-txt">Gestión de Personas</span>
</a>
<a class="nav-i {{ request()->routeIs('usuarios.*') ? 'active' : '' }}" href="{{ route('usuarios.index') }}" data-tip="Usuarios">
    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
    <span class="nav-i-txt">Gestión de Usuarios</span>
</a>
@endsection

@section('contenido')
<div x-data="{
    modalUsuario: false,
    modalDel: false,
    modoEditar: false,
    editid: null,
    editUsuario: '',
    editRol: 'admin_unidad',
    editactivo: true,
    delid: null,
    delUsuario: '',
    selPersona: '',
    mostrarPass: false,
    mostrarPassConf: false,
    erroresForm: [],
    cargando: false,

    limpiarPasswords() {
        // Solo limpiamos los campos de contraseña (no tienen x-model),
        // sin tocar usuario/rol/activo que sí deben quedar pre-rellenados.
        const form = document.getElementById('formUsuario');
        if (form) {
            if (form.pasword) form.pasword.value = '';
            if (form.pasword_confirmation) form.pasword_confirmation.value = '';
        }
    },
    abrirCrear() {
        this.modoEditar = false;
        this.editid = null; this.editUsuario = ''; this.editRol = 'admin_unidad'; this.editactivo = true;
        this.selPersona = '';
        this.erroresForm = [];
        this.modalUsuario = true;
        this.$nextTick(() => this.limpiarPasswords());
    },
    abrirEditar(id, usuario, rol, activo) {
        this.modoEditar = true;
        this.editid = id; this.editUsuario = usuario; this.editRol = rol; this.editactivo = activo;
        this.erroresForm = [];
        this.modalUsuario = true;
        this.$nextTick(() => this.limpiarPasswords());
    },
    abrirDel(id, usuario) {
        this.delid = id; this.delUsuario = usuario; this.modalDel = true;
    },

    async enviarFormularioUsuario() {
        this.erroresForm = [];
        this.cargando = true;

        const form = document.getElementById('formUsuario');
        const formData = new FormData(form);

        if (this.modoEditar) {
            formData.set('_method', 'PUT');
            // Forzamos el valor real del checkbox (marcado o no)
            formData.set('activo', this.editactivo ? '1' : '0');
        }

        const url = this.modoEditar
            ? '{{ url('usuarios') }}/' + this.editid
            : '{{ route('usuarios.store') }}';

        // Token CSRF de respaldo, por si la sesión expiró y el campo _token está viejo
        const csrfMeta = document.querySelector('meta[name=csrf-token]');

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    ...(csrfMeta ? { 'X-CSRF-TOKEN': csrfMeta.content } : {})
                },
                body: formData
            });

            // ✅ Éxito
            if (response.ok) {
                this.modalUsuario = false;
                window.location.href = '{{ route('usuarios.index') }}';
                return;
            }

            // ❌ Errores de validación
            if (response.status === 422) {
                const data = await response.json();
                if (data.errors) {
                    const errores = [];
                    for (const campo in data.errors) {
                        errores.push(...data.errors[campo]);
                    }
                    this.erroresForm = errores;
                } else {
                    this.erroresForm = [data.message || 'Error en la validación.'];
                }
                return;
            }

            // ⚠️ Sesión expirada → CSRF token inválido
            if (response.status === 419) {
                this.erroresForm = ['Tu sesión expiró. La página se recargará para renovarla.'];
                setTimeout(() => window.location.reload(), 2000);
                return;
            }

            // 🔎 Cualquier otro error: mostramos el detalle real en vez de esconderlo
            let detalle = `Error ${response.status}`;
            try {
                const text = await response.text();
                console.error('Respuesta del servidor:', text);
                detalle += ' — revisa la consola (F12) para el detalle completo.';
            } catch (e) {}
            this.erroresForm = [detalle];

        } catch (error) {
            console.error('Error de red:', error);
            this.erroresForm = ['Error en la conexión. Verifica tu internet e intenta de nuevo.'];
        } finally {
            this.cargando = false;
        }
    }
}">

    {{-- ── STATS ── --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="s-ico" style="background:var(--azul-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--azul-mid)"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
            </div>
            <div class="s-label">Total Usuarios</div>
            <div class="s-value">{{ $usuarios->total() }}</div>
            <div class="s-sub">cuentas registradas</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--verde-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--verde)"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div class="s-label">activos</div>
            <div class="s-value">{{ \App\Models\Usuario::where('activo', true)->count() }}</div>
            <div class="s-sub">con acceso habilitado</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--rojo-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--rojo)"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
            </div>
            <div class="s-label">Inactivos</div>
            <div class="s-value">{{ \App\Models\Usuario::where('activo', false)->count() }}</div>
            <div class="s-sub">acceso deshabilitado</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--amber-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--amber)"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div class="s-label">Sin Cuenta</div>
            <div class="s-value">{{ $personasSinCuenta->count() }}</div>
            <div class="s-sub">personas esperando cuenta</div>
        </div>
    </div>

    {{-- ── CABECERA ── --}}
    <div class="sec-header">
        <div class="sec-header-l">
            <h2>Cuentas de Acceso</h2>
            <p>Asigna cuentas a personas ya registradas en el sistema</p>
        </div>
        <div class="sec-header-r">
            <form method="GET" action="{{ route('usuarios.index') }}" style="display:contents;">
                <div class="buscador">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Buscar usuario o persona…"/>
                </div>
            </form>
            <button @click="abrirCrear()" class="btn btn-azul"
                {{ $personasSinCuenta->isEmpty() ? 'disabled title=Todas las personas ya tienen cuenta' : '' }}>
                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Nuevo Usuario
            </button>
        </div>
    </div>

    {{-- Aviso si no hay personas disponibles --}}
    @if($personasSinCuenta->isEmpty())
    <div class="flash flash-ok" style="margin-bottom:16px;">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        Todas las personas registradas ya tienen cuenta. Para agregar un nuevo usuario, primero registra una nueva persona.
        <a href="{{ route('personas.index') }}" style="margin-left:8px;font-weight:600;color:var(--verde);">Ir a Personas →</a>
    </div>
    @endif

    {{-- ── TABLA ── --}}
    <div class="card">
        <div class="t-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Persona Vinculada</th>
                        <th>ci</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($usuarios as $usuario)
                    <tr>
                        <td style="color:var(--text-3);font-size:12px;">{{ $usuarios->firstItem() + $loop->index }}</td>
                        <td style="font-weight:500;">{{ $usuario->persona->nombre ?? '—' }}</td>
                        <td><span class="badge badge-gris">{{ $usuario->persona->ci ?? '—' }}</span></td>
                        <td style="font-family:monospace;font-size:13px;color:var(--azul-mid);">{{ $usuario->usuario }}</td>
                        <td>
                            @if($usuario->rol === 'admin_sistema')
                                <span class="badge badge-azul">Admin Sistema</span>
                            @else
                                <span class="badge badge-rojo">Admin Unidad</span>
                            @endif
                        </td>
                        <td>
                            {{-- Toggle de estado activo/inactivo --}}
                            <form method="POST" action="{{ route('usuarios.toggle', $usuario->id_usuario) }}" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="badge {{ $usuario->activo ? 'badge-verde' : 'badge-gris' }}"
                                    style="border:none;cursor:pointer;" title="Clic para cambiar estado">
                                    <span class="badge-dot"></span>
                                    {{ $usuario->activo ? 'activo' : 'Inactivo' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <div class="td-acc">
                                <button @click="abrirEditar({{ $usuario->id_usuario }}, '{{ addslashes($usuario->usuario) }}', '{{ $usuario->rol }}', {{ $usuario->activo ? 'true' : 'false' }})"
                                    class="act-btn" title="Editar">
                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                {{-- No puede eliminarse a sí mismo --}}
                                @if($usuario->id_usuario !== auth()->id())
                                <button @click="abrirDel({{ $usuario->id_usuario }}, '{{ addslashes($usuario->usuario) }}')"
                                    class="act-btn del" title="Eliminar">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="gap-empty">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
                                <p>No hay usuarios registrados{{ $q ? " que coincidan con \"{$q}\"" : '' }}.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="t-footer">
            <div class="t-info">Mostrando <strong>{{ $usuarios->count() }}</strong> de <strong>{{ $usuarios->total() }}</strong> usuarios</div>
            <div class="pagination">
                @if($usuarios->onFirstPage())
                    <button class="pag-btn" disabled><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>
                @else
                    <a href="{{ $usuarios->previousPageUrl() }}" class="pag-btn"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></a>
                @endif
                @foreach($usuarios->getUrlRange(1, $usuarios->lastPage()) as $page => $url)
                    <a href="{{ $url }}" class="pag-btn {{ $page == $usuarios->currentPage() ? 'active' : '' }}">{{ $page }}</a>
                @endforeach
                @if($usuarios->hasMorePages())
                    <a href="{{ $usuarios->nextPageUrl() }}" class="pag-btn"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></a>
                @else
                    <button class="pag-btn" disabled><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>
                @endif
            </div>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════
        MODAL: CREAR / EDITAR CUENTA
        ════════════════════════════════════════════════
        FLUJO: 1) Elige persona → 2) Define usuario → 3) Contraseña → 4) Rol
    ════════════════════════════════════════════════ --}}
    <div x-show="modalUsuario" class="m-ov" style="display:none;" @click.self="modalUsuario=false" x-transition>
        <div class="modal modal-lg">
            <div class="m-head">
                <div class="m-head-l">
                    <div class="m-ico azul">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
                    </div>
                    <div>
                        <h4 x-text="modoEditar ? 'Editar Cuenta de Usuario' : 'Crear Cuenta de Usuario'"></h4>
                        <p x-show="!modoEditar">Vincula la cuenta a una persona registrada</p>
                        <p x-show="modoEditar">Actualiza credenciales o rol del usuario</p>
                    </div>
                </div>
                <button class="btn-x" @click="modalUsuario=false">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form @submit.prevent="enviarFormularioUsuario()" id="formUsuario">
                @csrf
                <div class="m-body">
                    <div x-show="erroresForm.length > 0" class="flash flash-err" style="margin-bottom:14px;">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <div>
                            <template x-for="error in erroresForm" :key="error">
                                <div x-text="error"></div>
                            </template>
                        </div>
                    </div>

                    {{-- PASO 1: Elegir persona (solo en modo crear) --}}
                    <div x-show="!modoEditar">
                        <div class="campo">
                            <label>Asignar a Persona *</label>
                            {{-- CORRECCIÓN: select con buscador integrado (Search Box).
                                 Solo muestra personas sin cuenta --}}
                            <input type="hidden" name="id_persona" :value="selPersona"/>
                            <script type="application/json" id="data-personas-sc">@json($personasSinCuenta->map(fn($p) => ['id' => $p->id_persona, 'label' => $p->nombre.' (ci: '.$p->ci.')']))</script>
                            <div class="ss" :class="open && 'open'" x-data="ssel({ options: JSON.parse(document.getElementById('data-personas-sc').textContent), placeholder: '— Seleccionar persona —' })" x-modelable="value" x-model="selPersona" @click.outside="open=false">
                                <button type="button" class="ss-btn" @click="toggle()">
                                    <span class="ss-txt" :class="vacio && 'ss-ph'" x-text="etiqueta"></span>
                                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <div class="ss-panel" x-show="open" x-transition.opacity x-cloak>
                                    <div class="ss-search">
                                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                        <input type="text" x-ref="buscar" x-model="q" placeholder="Buscar por nombre o CI…"/>
                                    </div>
                                    <div class="ss-list">
                                        <button type="button" class="ss-opt" :class="!value && 'sel'" @click="elegir('')">— Seleccionar persona —</button>
                                        <template x-for="o in filtradas" :key="o.id">
                                            <button type="button" class="ss-opt" :class="o.id === String(value) && 'sel'" @click="elegir(o.id)" x-text="o.label"></button>
                                        </template>
                                        <div class="ss-empty" x-show="q && !filtradas.length">Sin resultados</div>
                                    </div>
                                </div>
                            </div>
                            <span style="font-size:11.5px;color:var(--text-3);margin-top:5px;display:block;">
                                Solo se muestran personas que aún no tienen cuenta de acceso.
                            </span>
                        </div>
                    </div>

                    {{-- PASO 2: nombre de usuario --}}
                    <div class="campo">
                        <label>nombre de Usuario *</label>
                        <div class="iw">
                            <input type="text" name="usuario" x-model="editUsuario"
                                placeholder="Ej: jperez2024" required maxlength="50"
                                autocomplete="off"/>
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
                        </div>
                    </div>

                    <div class="campo-row">
                        {{-- PASO 3: Contraseña --}}
                        <div class="campo">
                            <label x-text="modoEditar ? 'Nueva Contraseña (opcional)' : 'Contraseña *'"></label>
                            <div class="iw">
                                <input :type="mostrarPass ? 'text' : 'password'" name="pasword"
                                    :required="!modoEditar"
                                    placeholder="Mínimo 6 caracteres" minlength="6" autocomplete="new-password"/>
                                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </div>
                        </div>

                        {{-- Confirmar contraseña --}}
                        <div class="campo">
                            <label x-text="modoEditar ? 'Confirmar nueva (opcional)' : 'Confirmar Contraseña *'"></label>
                            <div class="iw">
                                <input :type="mostrarPassConf ? 'text' : 'password'" name="pasword_confirmation"
                                    :required="!modoEditar"
                                    placeholder="Repetir contraseña" autocomplete="new-password"/>
                                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </div>
                        </div>
                    </div>

                    {{-- PASO 4: Rol --}}
                    <div class="campo-row">
                        <div class="campo">
                            <label>Rol del Usuario *</label>
                            <div class="iw sel-wrap">
                                <select name="rol" x-model="editRol" required>
                                    <option value="admin_unidad">Admin Unidad — Gestión de documentos</option>
                                    <option value="admin_sistema">Admin Sistema — Control total</option>
                                </select>
                                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </div>
                        </div>

                        {{-- Estado (solo en edición) --}}
                        <div class="campo" x-show="modoEditar">
                            <label>Estado de la Cuenta</label>
                            <div style="display:flex;align-items:center;gap:10px;margin-top:8px;">
                                <input type="checkbox" name="activo" value="1" x-model="editactivo"
                                    id="chkactivo" style="width:18px;height:18px;cursor:pointer;"/>
                                <label for="chkactivo" style="font-size:13px;text-transform:none;letter-spacing:0;color:var(--text-1);cursor:pointer;">
                                    Cuenta activa (puede iniciar sesión)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="m-footer">
                    <button type="button" class="btn btn-outline" @click="modalUsuario=false" :disabled="cargando">Cancelar</button>
                    <button type="submit" class="btn btn-azul" :disabled="cargando">
                        <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>
                        <span x-text="cargando ? 'Guardando...' : (modoEditar ? 'Guardar Cambios' : 'Crear Cuenta')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL: Confirmar eliminación de usuario --}}
    <div x-show="modalDel" class="m-ov" style="display:none;" @click.self="modalDel=false" x-transition>
        <div class="modal" style="max-width:420px;">
            <div class="m-head">
                <div class="m-head-l">
                    <div class="m-ico rojo">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                    </div>
                    <div>
                        <h4>Eliminar Usuario</h4>
                        <p>La persona permanece en el sistema</p>
                    </div>
                </div>
                <button class="btn-x" @click="modalDel=false">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="m-body">
                <div class="alert-box">
                    <p>¿Eliminar la cuenta <strong x-text="'@' + delUsuario"></strong>? La persona vinculada no se eliminará, y podrá recibir una nueva cuenta en el futuro.</p>
                </div>
            </div>
            <div class="m-footer">
                <button type="button" class="btn btn-outline" @click="modalDel=false">Cancelar</button>
                <form method="POST" :action="'/usuarios/' + delid" style="display:inline;">
                    @csrf <input type="hidden" name="_method" value="DELETE"/>
                    <button type="submit" class="btn btn-rojo">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                        Eliminar cuenta
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection