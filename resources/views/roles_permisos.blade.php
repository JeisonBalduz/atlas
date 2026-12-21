@extends('layouts.app')

@section('titulo', 'Roles y Permisos')

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera de Roles y Permisos --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-grafito-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="key-round" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/12 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider leading-none text-white">
                <span>Matriz RBAC <span class="font-bold text-red-500">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Roles y Permisos</h1>
            <p class="text-sm text-slate-300">Administra los roles institucionales y define qué permisos puede ejecutar cada perfil</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Roles configurados --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="award" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Roles Configurados</span>
        </div>
        <div class="mt-4">
            <p id="resumen-total-roles" class="text-4xl font-bold tracking-tight text-white">{{ $resumen_seguridad['total_roles'] ?? 0 }}</p>
            <p class="mt-2 text-xs font-medium text-marca-100">{{ $resumen_seguridad['total_usuarios'] ?? 0 }} cuentas vinculadas a roles</p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca): Total de permisos --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="lock-keyhole" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Permisos del Sistema</span>
        </div>
        <div class="mt-4">
            <p class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resumen_seguridad['total_permisos'] ?? 0 }}</p>
        </div>
    </div>
    </article>

    {{-- Bloque 1: Tabla de Roles (5 columnas) --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-5',
        'idTitulo' => 'titulo-tabla-roles',
        'icono' => 'shield',
        'titulo' => 'Roles del Sistema <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Selecciona un rol para configurar sus permisos.',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-roles-permisos',
            ])
                <a
                    href="/usuarios"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                    <span>Ir a Usuarios</span>
                </a>
                <button
                    type="button"
                    id="btn-nuevo-rol"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                >
                    <i data-lucide="plus" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Nuevo Rol</span>
                </button>
            @endcomponent
        @endslot
        <table id="tabla-roles" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Rol</th>
                    <th class="text-center">Usuarios</th>
                    <th class="text-center">Permisos</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent

    {{-- Bloque 2: Matriz de permisos del rol seleccionado (7 columnas) --}}
    <section class="col-span-full lg:col-span-7 rounded-2xl bg-white shadow-atlas-card flex flex-col justify-between">
        <form id="formulario-permisos-rol"
            data-catalogo-permisos="{{ htmlspecialchars(json_encode($catalogo_permisos ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}"
            class="flex flex-col h-full justify-between"
            novalidate>
            <header class="relative z-40 flex flex-col gap-3 rounded-t-2xl border-b border-slate-100 px-5 sm:px-6 pt-5 pb-4 sm:flex-row sm:items-start sm:justify-between sm:pr-0 sm:pt-0">
                <div class="sm:pt-5">
                    <h2 id="titulo-matriz-rol" class="text-base sm:text-lg font-semibold leading-snug text-zinc-900">Permisos del Rol</h2>
                    <p id="subtitulo-matriz-rol" class="text-xs sm:text-[13px] leading-relaxed text-zinc-500 mt-1">Selecciona un rol en la tabla izquierda para editar sus permisos ejecutables.</p>
                </div>

                <div class="atlas-dock-tr shrink-0">
                    <button type="button" id="btn-rol-marcar-todos" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-zinc-800 shadow-atlas-card transition-[transform,background-color,color] duration-150 hover:bg-marca hover:text-white active:scale-[0.97] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                        Todos
                    </button>
                    <button type="button" id="btn-rol-desmarcar-todos" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-zinc-800 shadow-atlas-card transition-[transform,background-color,color] duration-150 hover:bg-grafito-950 hover:text-white active:scale-[0.97] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                        Ninguno
                    </button>
                </div>
            </header>

            <div class="px-5 sm:px-6 pt-5 space-y-5 flex-1">
            @component('components.alerta_formulario')
            @endcomponent

            <div id="contenedor-modulos-permisos" class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-[56vh] overflow-y-auto pr-1">
                @foreach ($catalogo_permisos ?? [] as $grupo)
                    <article class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-600">{{ $grupo['modulo'] }}</h3>
                        <div class="space-y-2">
                            @foreach ($grupo['permisos'] as $perm)
                                <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white p-2.5 text-xs hover:bg-slate-50 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="permiso_ids[]"
                                        value="{{ $perm['id'] }}"
                                        class="check-permiso-rol mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500"
                                    />
                                    <span class="min-w-0">
                                        <strong class="block text-zinc-900">{{ $perm['codigo'] }}</strong>
                                        <span class="block text-zinc-500">{{ $perm['descripcion'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
            </div>

            <div class="atlas-dock-br-wrap mt-6 pt-2">
            <footer class="atlas-dock-br">
                <label class="flex items-center gap-2.5 text-xs font-medium text-zinc-700 cursor-pointer">
                    <input type="checkbox" id="sincronizar_usuarios" name="sincronizar_usuarios" checked class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
                    <span>Sincronizar permisos en las cuentas actuales de este rol</span>
                </label>

                <button
                    type="submit"
                    id="btn-guardar-permisos-rol"
                    class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    Guardar Permisos del Rol
                </button>
            </footer>
        </div>
        </form>
</section>
</div>

{{-- Modal para crear o renombrar rol --}}
@component('components.modal', [
    'id' => 'modal-formulario-rol',
    'titulo' => 'Nuevo rol',
    'subtitulo' => 'Define el nombre del rol institucional.',
    'tamano' => 'md',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar rol',
    'varianteConfirmar' => 'green',
])
@endcomponent

<template id="tpl-form-rol">
    <form id="form-modal-rol" class="space-y-4" novalidate>
        <div>
            <label for="input-nombre-rol" class="block text-sm font-medium text-zinc-900 mb-1.5">Nombre del rol *</label>
            <input
                id="input-nombre-rol"
                name="rol"
                type="text"
                maxlength="50"
                placeholder="Nombre del rol"
                required
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
            />
        </div>
    </form>
</template>
@endsection

@push('scripts')
    <script type="module" src="/js/roles_permisos.js"></script>
@endpush
