@extends('layouts.app')

@section('titulo', 'Gestión de Usuarios')

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-20 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php
    $resSeg = $resumen_seguridad ?? [
        'total_usuarios' => 0,
        'activos' => 0,
        'inactivos' => 0,
        'total_roles' => 0,
        'total_permisos' => 0,
    ];
@endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Hero Oscura): Bienvenida al módulo y acción principal --}}
    <header class="col-span-full lg:col-span-6 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Seguridad del Sistema <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Gestión de Usuarios</h1>
            <p class="text-sm text-zinc-400">Administra las cuentas de acceso del personal, asigna roles institucionales y personaliza los permisos por usuario</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 border-t border-zinc-800 pt-4">
            <a href="/roles-permisos"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-zinc-800 px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-500 focus:ring-offset-2 focus:ring-offset-zinc-950">
                <i data-lucide="key-round" class="h-4 w-4" aria-hidden="true"></i>
                <span>Roles y Permisos</span>
            </a>

            <button
                type="button"
                id="btn-crear-usuario"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 focus:ring-offset-zinc-950 cursor-pointer"
            >
                <i data-lucide="user-plus" class="h-4 w-4" aria-hidden="true"></i>
                <span>Crear</span>
            </button>
        </div>
    </header>

    {{-- Card 2: Total de usuarios creados --}}
    <article class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Usuarios Creados</span>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-marca-100 text-marca-800">
                <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div class="mt-4">
            <p id="resumen-usuarios-totales" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resSeg['total_usuarios'] ?? 0 }}</p>
            <p class="mt-2 text-xs font-medium text-zinc-500">Cuentas registradas en el sistema</p>
        </div>
    </article>

    {{-- Card 3: Usuarios desactivados (estatus = 0) --}}
    <article class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Usuarios Desactivados</span>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-100 text-red-800">
                <i data-lucide="user-x" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div class="mt-4">
            <p id="resumen-usuarios-desactivados" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resSeg['inactivos'] ?? 0 }}</p>
            <p class="mt-2 text-xs font-medium text-zinc-500">Cuentas con acceso suspendido</p>
        </div>
    </article>

    {{-- Tabla principal de usuarios con filtros --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full',
        'idTitulo' => 'titulo-tabla-usuarios',
        'icono' => 'users',
        'titulo' => 'Usuarios del Sistema <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Busca por trabajador, cédula o usuario y filtra por estado.',
    ])
        @slot('filtros')
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <input
                    id="buscar-usuarios"
                    type="search"
                    placeholder="Buscar por trabajador, cédula o usuario..."
                    aria-label="Buscar usuarios por trabajador, cédula o usuario"
                    class="w-full sm:w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-zinc-900 outline-none focus:border-black"
                />

                <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1" role="group" aria-label="Filtrar por estado">
                    <button type="button" data-filtro-estado="todos" class="btn-filtro-usuario rounded-lg bg-marca px-3 py-1.5 text-xs font-medium text-white transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Todos</button>
                    <button type="button" data-filtro-estado="Activo" class="btn-filtro-usuario rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 transition-all duration-200 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Activos</button>
                    <button type="button" data-filtro-estado="Desactivado" class="btn-filtro-usuario rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 transition-all duration-200 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Desactivados</button>
                </div>
            </div>
        @endslot

        <table id="tabla-usuarios" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Cédula</th>
                    <th>Trabajador</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th class="text-center">Estado</th>
                    <th class="text-center">Permisos</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal 1: Crear usuario con permisos dinámicos por rol --}}
@component('components.modal', [
    'id' => 'modal-crear-usuario',
    'titulo' => 'Crear usuario',
    'subtitulo' => 'Selecciona un trabajador, asigna su rol y personaliza sus permisos.',
    'tamano' => 'xl',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Crear usuario',
    'varianteConfirmar' => 'marca',
])
    <form id="form-crear-usuario"
        class="grid grid-cols-1 md:grid-cols-12 gap-6"
        data-catalogo-permisos="{{ htmlspecialchars(json_encode($catalogo_permisos ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}"
        novalidate>

        @component('components.alerta_formulario')
        @endcomponent

        <div class="col-span-full lg:col-span-5 space-y-4">
            @component('components.select', [
                'id' => 'crear_empleado_id',
                'name' => 'empleado_id',
                'label' => 'Empleado titular',
                'placeholder' => 'Buscar empleado por nombre o cédula...',
                'required' => true,
                'search' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1&sin_usuario=1',
                'options' => [],
            ])
            @endcomponent

            @component('components.input', [
                'id' => 'crear_nombre_usuario',
                'name' => 'nombre_usuario',
                'label' => 'Nombre de usuario',
                'placeholder' => 'Ej: jperez',
                'maxlength' => 30,
                'leftIcon' => 'at-sign',
                'required' => true,
            ])
            @endcomponent

            @component('components.input', [
                'id' => 'crear_contrasena',
                'name' => 'contrasena',
                'label' => 'Contraseña',
                'type' => 'password',
                'placeholder' => 'Mínimo 6 caracteres',
                'leftIcon' => 'lock',
                'required' => true,
            ])
            @endcomponent

            @component('components.select', [
                'id' => 'crear_rol_id',
                'name' => 'rol_id',
                'label' => 'Rol del sistema',
                'placeholder' => 'Seleccionar rol...',
                'required' => true,
                'options' => $roles ?? [],
            ])
            @endcomponent
        </div>

        <section class="col-span-full lg:col-span-7 space-y-3">
            <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 pb-3">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900">Permisos del rol asignado</h3>
                    <p class="text-xs text-zinc-500">Desmarca las acciones que no deseas habilitar para este usuario.</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" data-marcar-permisos="1" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-medium text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                        Todos
                    </button>
                    <button type="button" data-marcar-permisos="0" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-medium text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                        Ninguno
                    </button>
                </div>
            </header>

            <div id="contenedor-permisos-usuario" class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-[56vh] overflow-y-auto pr-1">
                <p class="col-span-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500">
                    Selecciona un rol para desplegar sus permisos.
                </p>
            </div>
        </section>
    </form>
@endcomponent

{{-- Modales reutilizables para edición, permisos individuales y cambio de estatus --}}
@component('components.modal', [
    'id' => 'modal-gestion-usuario',
    'titulo' => 'Gestionar usuario',
    'subtitulo' => '',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar',
    'varianteConfirmar' => 'marca',
])
@endcomponent

@component('components.modal', [
    'id' => 'modal-estatus-usuario',
    'titulo' => 'Cambiar estatus',
    'subtitulo' => '',
    'tamano' => 'sm',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Confirmar',
    'varianteConfirmar' => 'red',
])
@endcomponent

{{-- Modal 2: Confirmación de creación de usuario --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-crear-usuario',
    'titulo' => 'Confirmar creación de usuario',
    'mensaje' => '¿Estás seguro de crear este usuario?',
    'variante' => 'yellow',
    'varianteCancelar' => 'red',
    'textoCancelar' => 'Cancelar',
    'varianteAceptar' => 'green',
    'textoAceptar' => 'Aceptar',
])
@endcomponent

{{-- Plantilla HTML reutilizable para edición de cuenta de usuario --}}
<template id="tpl-form-editar-usuario">
    <form id="form-editar-usuario" class="space-y-4" novalidate>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="edit-usr-nombre" class="block text-sm font-medium text-zinc-900 mb-1.5">Nombre de usuario *</label>
                <input
                    id="edit-usr-nombre"
                    name="nombre_usuario"
                    type="text"
                    maxlength="30"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
            </div>
            <div data-slot-rol></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="edit-usr-clave" class="block text-sm font-medium text-zinc-900 mb-1.5">Nueva contraseña opcional</label>
                <input
                    id="edit-usr-clave"
                    name="contrasena"
                    type="password"
                    placeholder="Dejar vacío para mantener"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
            </div>
            <div>
                <label for="edit-usr-pin" class="block text-sm font-medium text-zinc-900 mb-1.5">PIN opcional</label>
                <input
                    id="edit-usr-pin"
                    name="pin"
                    type="number"
                    placeholder="Ej: 1234"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
            </div>
        </div>
        <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 cursor-pointer">
            <div>
                <span class="block text-sm font-medium text-zinc-900">Restablecer permisos base del rol</span>
                <span class="block text-xs text-zinc-500">Sincroniza los permisos de este usuario con la plantilla de su rol.</span>
            </div>
            <input type="checkbox" name="heredar_permisos_rol" class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
        </label>
    </form>
</template>
@include('components.templates.grupos_permisos')
@endsection

@push('scripts')
    <script type="module" src="/js/usuarios.js"></script>
@endpush
