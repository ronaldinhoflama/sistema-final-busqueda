{{--
    admin/dc_admin_sistema.blade.php — VERSIÓN CORREGIDA
    ════════════════════════════════════════════════════════
    
    CAMBIOS REALIZADOS:
    1. Agregar método enviarFormularioPersona() en Alpine.js
    2. Cambiar form de POST tradicional a @submit.prevent="enviarFormularioPersona()"
    3. Mostrar errores en el modal sin cerrar
    4. Solo cerrar modal cuando la validación pase (respuesta 201/200)
    
    GESTIÓN DE PERSONAS — solo admin_sistema.
    Recibe del controlador (personaController@index):
      $personas      → paginación con usuario eager-loaded
      $q             → texto de búsqueda actual

    MODALES:
      modalpersona → crear / editar persona (AHORA CON AJAX)
      modalDel     → confirmar eliminación
--}}
@extends('layouts.app')

@section('titulo', 'Gestión de personas — Data Center')
@section('topbar_titulo', 'Gestión de personas')
@section('topbar_sub', 'personas')
@section('sb_rol', 'Admin Sistema')
{{-- BACKEND: auth()->user()->persona->iniciales --}}
@section('usr_iniciales', auth()->user()->persona->iniciales ?? 'AS')
@section('usr_nombre',    auth()->user()->persona->nombre ?? 'Admin')
@section('usr_rol', 'Administrador Sistema')

{{-- ── SidEBAR ── --}}
@section('sidebar_menu')
<div class="sb-label">Menú</div>
<a class="nav-i {{ request()->routeIs('correspondencias.*') ? 'active' : '' }}" href="{{ route('correspondencias.index') }}" data-tip="Correspondencia">
    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <span class="nav-i-txt">Correspondencia</span>
</a>

<a class="nav-i {{ request()->routeIs('personas.*') ? 'active' : '' }}" href="{{ route('personas.index') }}" data-tip="personas">
    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
    <span class="nav-i-txt">Gestión de personas</span>
</a>
<a class="nav-i {{ request()->routeIs('usuarios.*') ? 'active' : '' }}" href="{{ route('usuarios.index') }}" data-tip="Usuarios">
    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
    <span class="nav-i-txt">Gestión de Usuarios</span>
</a>
@endsection

@section('contenido')
{{-- ════════════════════════════════════════════════════
     Alpine scope: gestiona los modales de esta vista
════════════════════════════════════════════════════ --}}
<div x-data="{
    modalpersona: false,
    modalDel: false,
    modoEditar: false,
    editId: null,
    editnombre: '',
    editci: '',
    edittelefono: '',
    delId: null,
    delnombre: '',
    erroresForm: [],
    cargando: false,

    // Abre el modal en modo CREAR (campos vacíos)
    abrirCrear() {
        this.modoEditar = false;
        this.editId = null; 
        this.editnombre = ''; 
        this.editci = ''; 
        this.edittelefono = '';
        this.erroresForm = [];
        this.modalpersona = true;
    },

    // Abre el modal en modo EDITAR (rellena campos con datos existentes)
    abrirEditar(id, nombre, ci, tel) {
        this.modoEditar = true;
        this.editId = id; 
        this.editnombre = nombre; 
        this.editci = ci; 
        this.edittelefono = tel;
        this.erroresForm = [];
        this.modalpersona = true;
    },

    // Abre modal de confirmación de eliminación
    abrirDel(id, nombre) {
        this.delId = id; 
        this.delnombre = nombre; 
        this.modalDel = true;
    },

    // ✅ NUEVO: Enviar formulario con AJAX
    async enviarFormularioPersona() {
        this.erroresForm = [];
        this.cargando = true;

        const form = document.getElementById('formpersona');
        const formData = new FormData(form);
        if (this.modoEditar) {
            formData.append('_method', 'PUT');
        }

        // Determinar URL y método
        const metodo = 'POST';
        const url = this.modoEditar
        ? `/personas/${this.editId}`
        : '{{ route('personas.store') }}';

        try {
            const response = await fetch(url, {
                method: metodo,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: formData
            });

            // ✓ Si la respuesta es exitosa (201 o 200)
            if (response.ok) {
                // Mostrar mensaje de éxito y recargar
                const data = await response.json();
                
                // Crear toast/alert de éxito
                const mensaje = this.modoEditar 
                    ? 'Persona actualizada correctamente.' 
                    : 'Persona registrada correctamente.';
                
                // Cerrar modal y recargar página
                this.modalpersona = false;
                window.location.href = '{{ route('personas.index') }}';
                return;
            }

            // ✗ Si la respuesta es error de validación (422)
            if (response.status === 422) {
                const data = await response.json();
                
                // Extraer los errores y mostrarlos
                // Laravel devuelve: { message: '...', errors: { campo: ['error1', 'error2'] } }
                if (data.errors) {
                    const errores = [];
                    for (const campo in data.errors) {
                        errores.push(...data.errors[campo]);
                    }
                    this.erroresForm = errores;
                } else {
                    this.erroresForm = ['Error en la validación. Intenta de nuevo.'];
                }
                
                // ⚠️ El modal PERMANECE ABIERTO para que corrija los datos
                return;
            }

            // ✗ Otros errores
            throw new Error(`Error ${response.status}`);

        } catch (error) {
            console.error('Error:', error);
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
                <svg viewBox="0 0 24 24" style="stroke:var(--azul-mid)"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </div>
            <div class="s-label">Total personas</div>
            {{-- BACKEND: persona::count() --}}
            <div class="s-value">{{ $personas->total() }}</div>
            <div class="s-sub">registradas en el sistema</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--verde-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--verde)"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
            </div>
            <div class="s-label">Con Cuenta</div>
            {{-- BACKEND: persona::has('usuario')->count() --}}
            <div class="s-value">{{ \App\Models\Persona::has('usuario')->count() }}</div>
            <div class="s-sub">tienen acceso al sistema</div>
        </div>
        <div class="stat-card">
            <div class="s-ico" style="background:var(--amber-soft);">
                <svg viewBox="0 0 24 24" style="stroke:var(--amber)"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><line x1="12" y1="11" x2="12" y2="17"/><line x1="9" y1="14" x2="15" y2="14"/></svg>
            </div>
            <div class="s-label">Sin Cuenta</div>
            <div class="s-value">{{ \App\Models\Persona::doesntHave('usuario')->count() }}</div>
            <div class="s-sub">pendientes de cuenta</div>
        </div>
    </div>

    {{-- ── CABECERA ── --}}
    <div class="sec-header">
        <div class="sec-header-l">
            <h2>personas Registradas</h2>
            <p>Gestiona las personas del sistema antes de asignarles cuenta</p>
        </div>
        <div class="sec-header-r">
            <form method="GET" action="{{ route('personas.index') }}" style="display:contents;">
                <div class="buscador">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Buscar nombre o ci…"/>
                </div>
            </form>
            <button @click="abrirCrear()" class="btn btn-azul">
                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Nueva persona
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
                        <th>nombre Completo</th>
                        <th>ci</th>
                        <th>Teléfono CELULAR</th>
                        <th>Estado cuenta</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($personas as $persona)
                    <tr>
                        <td style="color:var(--text-3);font-size:12px;">{{ $personas->firstItem() + $loop->index }}</td>
                        <td style="font-weight:500;">{{ $persona->nombre }}</td>
                        <td><span class="badge badge-gris">{{ $persona->ci }}</span></td>
                        <td>{{ $persona->telefono ?: '—' }}</td>
                        <td>
                            @if($persona->usuario)
                                <span class="badge badge-verde">
                                    <span class="badge-dot"></span>
                                    Tiene cuenta ({{ $persona->usuario->ROL === 'admin_sistema' ? 'Admin Sistema' : 'Admin Unidad' }})
                                </span>
                            @else
                                <span class="badge badge-amber">Sin cuenta aún</span>
                            @endif
                        </td>
                        <td>
                            <div class="td-acc">
                                {{-- Editar persona --}}
                                <button @click="abrirEditar({{ $persona->id_persona }}, '{{ addslashes($persona->nombre) }}', '{{ $persona->ci }}', '{{ $persona->telefono }}')"
                                    class="act-btn" title="Editar persona">
                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                {{-- Eliminar persona --}}
                                <button @click="abrirDel({{ $persona->id_persona }}, '{{ addslashes($persona->nombre) }}')"
                                    class="act-btn" title="Eliminar persona">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center;color:var(--text-3);padding:40px;">
                            <svg viewBox="0 0 24 24" style="width:48px;height:48px;margin-bottom:10px;opacity:0.5;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            <p>No hay personas registradas</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="t-footer">
            <div class="t-info">Mostrando <strong>{{ $personas->count() }}</strong> de <strong>{{ $personas->total() }}</strong> personas</div>
            {{-- Paginación de Laravel --}}
            <div class="pagination">
                @if($personas->onFirstPage())
                    <button class="pag-btn" disabled><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></button>
                @else
                    <a href="{{ $personas->previousPageUrl() }}" class="pag-btn"><svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg></a>
                @endif
                @foreach($personas->getUrlRange(1, $personas->lastPage()) as $page => $url)
                    <a href="{{ $url }}" class="pag-btn {{ $page == $personas->currentPage() ? 'active' : '' }}">{{ $page }}</a>
                @endforeach
                @if($personas->hasMorePages())
                    <a href="{{ $personas->nextPageUrl() }}" class="pag-btn"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></a>
                @else
                    <button class="pag-btn" disabled><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></button>
                @endif
            </div>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════
         MODAL: CREAR / EDITAR persona (VERSIÓN CORREGIDA CON AJAX)
    ════════════════════════════════════════════════ --}}
    <div x-show="modalpersona" class="m-ov" style="display:none;" @click.self="modalpersona=false" x-transition>
        <div class="modal">
            <div class="m-head">
                <div class="m-head-l">
                    <div class="m-ico azul">
                        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </div>
                    <div>
                        <h4 x-text="modoEditar ? 'Editar persona' : 'Nueva persona'"></h4>
                        <p>Datos personales del registro</p>
                    </div>
                </div>
                <button class="btn-x" @click="modalpersona=false">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            {{-- ✅ CAMBIO: @submit.prevent en lugar de POST tradicional --}}
            <form @submit.prevent="enviarFormularioPersona()" id="formpersona">
                @csrf
                {{-- Si es edición, agregar el método PUT --}}
                <template x-if="modoEditar && editId">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="m-body">
                    {{-- ✅ NUEVO: Mostrar errores en el modal sin cerrar --}}
                    <div x-show="erroresForm.length > 0" class="flash flash-err" style="margin-bottom:14px;">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <div>
                            <template x-for="error in erroresForm" :key="error">
                                <div x-text="error"></div>
                            </template>
                        </div>
                    </div>

                    <div class="campo">
                        <label>nombre Completo *</label>
                        <div class="iw">
                            <input type="text"
                            name="nombre"
                            x-model="editnombre"
                            placeholder="Ej: Juan Pérez López"
                            required
                            maxlength="150"
                            oninput="this.value = this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ ]/g, '')"
                            title="El nombre solo puede contener letras y espacios"/>
                            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        </div>
                    </div>

                    <div class="campo-row">
                        <div class="campo">
                            <label>ci *</label>
                            <div class="iw">
                                <input type="text"
                                name="ci"
                                x-model="editci"
                                placeholder="Carnet de identidad"
                                required
                                maxlength="10"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"/>
                                <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                            </div>
                        </div>
                        <div class="campo">
                            <label>Teléfono Celular</label>
                            <div class="iw">
                                <input type="text"
                                x-model="edittelefono"
                                name="telefono"
                                placeholder="Ej: 71802918"
                                maxlength="8"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                title="Ingrese un número celular válido de 8 dígitos que empiece entre 1 y 8"/>
                                <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 2.18h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="m-footer">
                    <button type="button" class="btn btn-outline" @click="modalpersona=false">Cancelar</button>
                    <button type="submit" class="btn btn-azul" :disabled="cargando">
                        <template x-if="!cargando">
                            <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        </template>
                        <template x-if="cargando">
                            <svg viewBox="0 0 24 24" style="animation: spin 1s linear infinite;"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 2a10 10 0 0 1 10 10" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                        </template>
                        <span x-text="modoEditar ? 'Guardar Cambios' : 'Registrar persona'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ════════════════════════════════════════════════
        MODAL: CONFIRMAR ELIMINAciÓN
    ════════════════════════════════════════════════ --}}
    <div x-show="modalDel" class="m-ov" style="display:none;" @click.self="modalDel=false" x-transition>
        <div class="modal" style="max-width:420px;">
            <div class="m-head">
                <div class="m-head-l">
                    <div class="m-ico rojo">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                    </div>
                    <div>
                        <h4>Eliminar persona</h4>
                        <p>Esta acción no se puede deshacer</p>
                    </div>
                </div>
                <button class="btn-x" @click="modalDel=false">
                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="m-body">
                <div class="alert-box">
                    <p>¿Eliminar a <strong x-text="delnombre"></strong>? Si tiene una cuenta de usuario, también se eliminará </p>
                </div>
            </div>
            <div class="m-footer">
                <button type="button" class="btn btn-outline" @click="modalDel=false">Cancelar</button>
                <form method="POST" :action="'/personas/' + delId" style="display:inline;">
                    @csrf
                    <input type="hidden" name="_method" value="DELETE"/>
                    <button type="submit" class="btn btn-rojo">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                        Sí, eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>{{-- fin Alpine --}}
@endsection