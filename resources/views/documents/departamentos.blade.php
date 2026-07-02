{{--
    departamentos.blade.php  →  Catálogo de Departamentos (conectado al backend real)
    BACKEND: CatalogoController@departamentos / storeDepartamento / updateDepartamento / destroyDepartamento
    Recibe: $departamentos = Departamento::orderBy('nombre')->get()
--}}
@extends('layouts.app')

@section('titulo', 'Departamentos — Data Center')
@section('topbar_titulo', 'Departamentos')
@section('topbar_sub', 'Catálogos')
@section('sb_rol', auth()->user()->rol === 'admin_sistema' ? 'Admin Sistema' : 'Admin Unidad')
@section('usr_iniciales', auth()->user()->persona->iniciales ?? 'AU')
@section('usr_nombre',    auth()->user()->persona->nombre ?? 'Usuario')
@section('usr_rol', auth()->user()->rol_label ?? 'Admin')

@section('sidebar_menu')
    <div class="sb-label">Principal</div>
    <a class="nav-i {{ request()->routeIs('correspondencias.*') ? 'active' : '' }}" href="{{ route('correspondencias.index') }}">
        <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>
        Correspondencia
    </a>

    <div class="sb-label">Catálogos</div>
    <a class="nav-i" href="{{ route('tipos.index') }}">
        <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
        Tipos de Doc.
    </a>
    <a class="nav-i active" href="{{ route('departamentos.index') }}">
        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
        Departamentos
    </a>
    <a class="nav-i" href="{{ route('archivos.index') }}">
        <svg viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
        Archivado en
    </a>

    @if(auth()->user()->rol === 'admin_sistema')
    <div class="sb-label">Sistema</div>
    <a class="nav-i" href="{{ route('personas.index') }}">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
        Personas
    </a>
    <a class="nav-i" href="{{ route('usuarios.index') }}">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/></svg>
        Usuarios
    </a>
    @endif
@endsection

@section('contenido')

<div x-data="{
    modalForm: false,
    modalDel: false,
    tituloForm: '',
    editId: null,
    nombreVal: '',
    delId: null,
    delNombre: '',

    abrirCrear() {
        this.editId = null; this.nombreVal = '';
        this.tituloForm = 'Nuevo Departamento';
        this.modalForm = true;
    },
    abrirEditar(id, nombre) {
        this.editId = id; this.nombreVal = nombre;
        this.tituloForm = 'Editar Departamento';
        this.modalForm = true;
    },
    abrirDel(id, nombre) {
        this.delId = id; this.delNombre = nombre;
        this.modalDel = true;
    }
}" style="min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 20px;">

    <div class="modal" style="position: relative; margin: 0; width: 100%; max-width: 550px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); z-index: 10;">

        <div class="m-head" style="padding: 16px 20px; border-bottom: 1px solid rgba(0,0,0,0.08); display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h4 style="font-weight: 600; margin: 0; font-size: 16px;">Departamentos</h4>
                <span style="font-size: 12px; color: var(--gris-m)">Catálogo activo</span>
            </div>
            <button type="button" @click="abrirCrear()" class="btn btn-azul" style="padding: 6px 12px; font-size: 13px;">
                <svg viewBox="0 0 24 24" width="14" height="14"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Añadir
            </button>
        </div>

        @if(session('ok'))
        <div class="flash flash-ok" style="margin:12px 20px 0;">{{ session('ok') }}</div>
        @endif
        @if($errors->any())
        <div class="flash flash-err" style="margin:12px 20px 0;">{{ $errors->first() }}</div>
        @endif

        <div class="m-body" style="padding: 0; max-height: 420px; overflow-y: auto;">
            <table style="margin: 0; border-radius: 0; border: none; width: 100%;">
                <thead style="position: sticky; top: 0; background: var(--blanco); z-index: 12; box-shadow: 0 1px 0 rgba(0,0,0,0.05);">
                    <tr>
                        <th style="width: 70px; padding: 12px 20px;">#</th>
                        <th style="padding: 12px 20px;">Nombre</th>
                        <th style="width: 110px; text-align: center; padding: 12px 20px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departamentos as $d)
                    <tr>
                        <td style="padding: 12px 20px;">{{ $loop->iteration }}</td>
                        <td style="padding: 12px 20px;"><span class="badge badge-azul">{{ $d->nombre }}</span></td>
                        <td style="padding: 12px 20px;">
                            <div class="td-acc" style="justify-content: center;">
                                <button type="button" @click="abrirEditar({{ $d->id_departamento }}, '{{ addslashes($d->nombre) }}')" class="act-btn" title="Editar">
                                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                                <button type="button" @click="abrirDel({{ $d->id_departamento }}, '{{ addslashes($d->nombre) }}')" class="act-btn del" title="Eliminar">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" style="text-align:center;padding:24px;color:var(--gris-m);">No hay registros en el catálogo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="m-foot" style="padding: 12px 20px; justify-content: flex-start; border-top: 1px solid rgba(0,0,0,0.08);">
            <span style="font-size: 13px; color: var(--gris-m);">Total: <strong>{{ $departamentos->count() }}</strong> registrados</span>
        </div>
    </div>

    {{-- SUBMODAL: CREAR / EDITAR --}}
    <div x-show="modalForm" class="m-ov" x-cloak @click.self="modalForm = false" x-transition.opacity style="z-index: 10000; background: rgba(0,0,0,0.3);">
        <div class="modal" x-show="modalForm" x-transition.scale.95 style="max-width: 380px;">
            <div class="m-head" style="padding: 14px 20px;">
                <h4 x-text="tituloForm" style="font-size: 15px; font-weight: 600; margin: 0;"></h4>
                <button type="button" class="btn-x" @click="modalForm = false">✕</button>
            </div>
            <form method="POST" :action="editId ? '{{ url('/catalogos/departamentos') }}/' + editId : '{{ route('departamentos.store') }}'">
                @csrf
                <template x-if="editId"><input type="hidden" name="_method" value="PUT"/></template>
                <div class="m-body" style="padding: 20px;">
                    <div class="campo" style="margin: 0;">
                        <label style="font-size: 13px; margin-bottom: 6px; font-weight: 500; display:block;">Nombre del Departamento</label>
                        <input type="text" name="nombre" x-model="nombreVal" class="input-modern" placeholder="Ej: Recursos Humanos, Sistemas..." required maxlength="100" style="padding: 8px 12px; width:100%; box-sizing:border-box;">
                    </div>
                </div>
                <div class="m-foot" style="padding: 12px 20px;">
                    <button type="button" class="btn" @click="modalForm = false" style="padding: 6px 12px; font-size: 13px;">Cancelar</button>
                    <button type="submit" class="btn btn-azul" x-text="editId ? 'Actualizar' : 'Guardar Departamento'" style="padding: 6px 14px; font-size: 13px;"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- SUBMODAL: ELIMINAR --}}
    <div x-show="modalDel" class="m-ov" x-cloak @click.self="modalDel = false" x-transition.opacity style="z-index: 10100; background: rgba(0,0,0,0.3);">
        <div class="modal" x-show="modalDel" x-transition.scale.95 style="max-width: 340px;">
            <div class="m-head" style="padding: 14px 20px; border-bottom: none;">
                <h4 style="font-size: 15px; font-weight: 600; color: #e53e3e; margin: 0;">¿Eliminar departamento?</h4>
                <button type="button" class="btn-x" @click="modalDel = false">✕</button>
            </div>
            <div class="m-body" style="padding: 0 20px 16px; text-align: center;">
                <p style="color: var(--gris-o); font-size: 13px; margin: 0;">¿Estás seguro de eliminar <strong x-text="delNombre"></strong>? Esta acción no se puede deshacer.</p>
            </div>
            <div class="m-foot" style="padding: 12px 20px; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn" @click="modalDel = false" style="padding: 6px 12px; font-size: 13px;">Cancelar</button>
                <form method="POST" :action="'{{ url('/catalogos/departamentos') }}/' + delId">
                    @csrf <input type="hidden" name="_method" value="DELETE"/>
                    <button type="submit" class="btn" style="background: #e53e3e; color: #fff; padding: 6px 14px; font-size: 13px; border: none; border-radius: 6px;">Eliminar</button>
                </form>
            </div>
        </div>
    </div>

</div>

@endsection
