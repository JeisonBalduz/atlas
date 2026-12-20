@extends('layouts.app')

@section('titulo', 'Auditoría del Sistema | Atlas')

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
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-5 sm:gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera de Auditoría --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="shield-check" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2.5">
            <div class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-medium text-zinc-200">
                <span>Seguridad y Trazabilidad <span class="text-red-400 font-bold">INCES</span></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Auditoría del Sistema <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-slate-300 max-w-2xl">
                Supervisa cada inserción, modificación o eliminación registrada en PostgreSQL con trazabilidad de usuario, empleado, IP y payload JSON
            </p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Total de Eventos Auditados --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="shield-check" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-marca-100">Eventos Auditados</span>
        </div>
        <div class="mt-4">
            <p id="resumen-auditoria-total" class="text-3xl font-bold tracking-tight">{{ $resumen_auditoria['total'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-marca-100">
                <span id="resumen-auditoria-hoy">{{ $resumen_auditoria['hoy'] ?? 0 }}</span> eventos registrados hoy
            </p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca): Desglose por Tipo de Cambio con colores sólidos --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="activity" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-zinc-500">Tipos de Cambio</span>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-1.5">
            <span class="inline-flex items-center rounded-md bg-green-600 px-2 py-0.5 text-xs font-semibold text-white">
                INSERT: <span id="resumen-auditoria-inserts" class="ml-1">{{ $resumen_auditoria['inserts'] ?? 0 }}</span>
            </span>
            <span class="inline-flex items-center rounded-md bg-yellow-600 px-2 py-0.5 text-xs font-semibold text-white">
                UPDATE: <span id="resumen-auditoria-updates" class="ml-1">{{ $resumen_auditoria['updates'] ?? 0 }}</span>
            </span>
            <span class="inline-flex items-center rounded-md bg-red-600 px-2 py-0.5 text-xs font-semibold text-white">
                DELETE: <span id="resumen-auditoria-deletes" class="ml-1">{{ $resumen_auditoria['deletes'] ?? 0 }}</span>
            </span>
        </div>
    </div>
    </article>

    {{-- Tabla Server-Side de Auditoría completa --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-auditoria',
        'icono' => 'file-search',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Registro Histórico de Auditoría <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Consulta eventos totales o filtra por usuario, tipo de cambio, tabla afectada y rango de fechas.',
    ])
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-auditoria-usuario',
                    'name' => 'filtro_auditoria_usuario',
                    'label' => 'Usuario',
                    'placeholder' => 'Todos los usuarios',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los usuarios'] + ($filtros_auditoria['usuarios'] ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-auditoria-accion',
                    'name' => 'filtro_auditoria_accion',
                    'label' => 'Tipo de cambio',
                    'placeholder' => 'Todas las acciones',
                    'selected' => 'todos',
                    'options' => ['todos' => 'Todas las acciones'] + ($filtros_auditoria['acciones'] ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-auditoria-tabla',
                    'name' => 'filtro_auditoria_tabla',
                    'label' => 'Tabla afectada',
                    'placeholder' => 'Todas las tablas',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las tablas'] + ($filtros_auditoria['tablas'] ?? []),
                ])
                @endcomponent
            </div>

            <div class="space-y-1.5">
                <label for="filtro-auditoria-fecha-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                <div class="relative">
                    <input
                        id="filtro-auditoria-fecha-inicio"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-auditoria-fecha-inicio-iso" />
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="filtro-auditoria-fecha-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                <div class="relative">
                    <input
                        id="filtro-auditoria-fecha-fin"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-auditoria-fecha-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-auditoria" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>ID</th>
                    <th>Empleado</th>
                    <th>Usuario</th>
                    <th>Fecha</th>
                    <th class="text-center">Acción</th>
                    <th>Código</th>
                    <th>Tabla</th>
                    <th class="text-center">Campos</th>
                    <th>IP</th>
                    <th>Navegador</th>
                    <th>S.O.</th>
                    <th class="text-right">JSON</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- [MODAL_AUDITORIA_JSON] Modal para inspeccionar el payload JSON completo de auditoría --}}
@component('components.modal_detalle', [
    'id' => 'modal-detalle-auditoria',
    'titulo' => 'Detalle de Registro de Auditoría',
    'subtitulo' => 'Inspección completa de datos de usuario, valores anteriores y valores nuevos.',
    'tamano' => 'xl',
    'textoCancelar' => 'Cerrar',
])
    <div id="contenido-modal-auditoria" class="space-y-4"></div>
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/auditoria.js"></script>
@endpush
