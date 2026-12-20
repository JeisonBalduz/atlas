@extends('layouts.app') {{-- CARGAR PAGINA PRINCIPAL --}}

@section('titulo', 'Tabla Maestras del Sistema') {{-- TÍTULO DE LA PÁGINA --}}

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6') {{-- CSS DE LA ETIQUETA MAIN --}}

@section('menu_lateral'){{-- CARGAR HTML EN ESTE APARTADO --}}
    @include('layouts.menu_lateral'){{-- CARGAR menu_lateral  --}} 
@endsection

@section('header'){{-- CARGAR HTML EN ESTE APARTADO --}}
    @include('layouts.header'){{-- CARGAR HEADER  --}} 
@endsection

@section('contenido') {{-- CARGAR CONTENIDO PRINCIPAL --}}
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera del gestor de Tabla Maestras --}}
    <header class="atlas-bento-card col-span-full xl:col-span-5 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="sliders-horizontal" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Configuración Maestra <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Gestión de Tablas Maestras</h1>
            <p class="text-sm text-slate-300">Administración centralizada de estatus, dependencias, departamentos, cargos, niveles académicos, carreras y ubicación geográfica</p>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-zinc-800 pt-4">
            <span class="text-xs font-medium text-slate-300">25 Tablas Maestras institucionales conectadas</span>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Selector de Pestañas): 7 columnas --}}
    <nav aria-label="Selector de Tabla Maestras" class="atlas-bento-card col-span-full xl:col-span-7 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-marca text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 flex flex-col justify-between gap-4 h-full">
        <div class="flex flex-wrap items-center justify-between gap-2 pr-14">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Módulos de Tabla Maestra</p>
                <p class="text-sm font-medium text-zinc-900">Selecciona una categoría para consultar o editar sus registros</p>
            </div>
        </div>

        <div id="pestanas-catalogo" role="tablist" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2 rounded-2xl border border-slate-200 bg-slate-50 p-2 max-h-64 overflow-y-auto">
            <button type="button" role="tab" data-catalogo="estatus" aria-selected="true"
                class="pestana-catalogo rounded-xl bg-marca px-3 py-2 text-xs sm:text-sm font-medium text-white transition-[transform,background-color,border-color,color,opacity] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Estatus
            </button>
            <button type="button" role="tab" data-catalogo="dependencias" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Dependencias
            </button>
            <button type="button" role="tab" data-catalogo="departamentos" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Departamentos
            </button>
            <button type="button" role="tab" data-catalogo="cargo" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Cargo
            </button>
            <button type="button" role="tab" data-catalogo="nivel_academicos" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Nivel Académico
            </button>
            <button type="button" role="tab" data-catalogo="carrera" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Carrera
            </button>
            <button type="button" role="tab" data-catalogo="estados" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Estados
            </button>
            <button type="button" role="tab" data-catalogo="municipios" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Municipios
            </button>
            <button type="button" role="tab" data-catalogo="parroquias" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Parroquias
            </button>
            <button type="button" role="tab" data-catalogo="ciudades" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Ciudades
            </button>
            <button type="button" role="tab" data-catalogo="estado_civil" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Estado Civil
            </button>
            <button type="button" role="tab" data-catalogo="tipo_permisos" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Permiso
            </button>
            <button type="button" role="tab" data-catalogo="tipo_reposos" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Reposo
            </button>
            <button type="button" role="tab" data-catalogo="tipo_institucion_emisora" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Instituciones Emisoras
            </button>
            <button type="button" role="tab" data-catalogo="tipo_documentos" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Documento
            </button>
            <button type="button" role="tab" data-catalogo="tipo_parentesco" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Parentesco
            </button>
            <button type="button" role="tab" data-catalogo="tipo_beneficios" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Beneficio
            </button>
            <button type="button" role="tab" data-catalogo="tipo_discapacidad" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Discapacidad
            </button>
            <button type="button" role="tab" data-catalogo="grado_discapacidad" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Grados Discapacidad
            </button>
            <button type="button" role="tab" data-catalogo="tipo_patologias" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Patología
            </button>
            <button type="button" role="tab" data-catalogo="tipo_egresos" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Egreso
            </button>
            <button type="button" role="tab" data-catalogo="tipo_movimientos" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Movimiento
            </button>
            <button type="button" role="tab" data-catalogo="tipo_sanciones" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Sanción
            </button>
            <button type="button" role="tab" data-catalogo="tipo_tramite" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Tipos de Trámite
            </button>
            <button type="button" role="tab" data-catalogo="dias_feriados" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Días Feriados
            </button>
            <button type="button" role="tab" data-catalogo="parametros_sistema" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Parámetros del Sistema
            </button>
        </div>
        </div>
    </nav>

    {{-- Card 3 (Bento 12 Columnas): Tabla dinámica del Tabla Maestra activo (DataTables 3.1.5) --}}
    @component('components.contenedor_tabla', [
        'idSeccion' => 'contenedor-tabla-catalogo',
        'idTitulo' => 'titulo-tabla-catalogo',
        'idEnvoltura' => 'envoltura-tabla-catalogo',
        'icono' => 'database',
        'titulo' => 'Tabla Maestra de Estatus <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Los encabezados y el formulario se adaptan automáticamente a la Tabla Maestra seleccionada.',
        'atributosSeccion' => 'data-estados="' . htmlspecialchars(json_encode($estados ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . '"',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-tabla-maestra',
            ])
                <button
                    type="button"
                    id="btn-nuevo-catalogo"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                >
                    <i data-lucide="plus" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Nuevo Registro</span>
                </button>
            @endcomponent
        @endslot
        <div id="filtros-tabla-catalogo" class="grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mb-4 hidden">
            <div id="envoltura-filtro-estado" class="w-full hidden">
                @component('components.select', [
                    'id' => 'filtro-catalogo-estado',
                    'name' => 'filtro_catalogo_estado',
                    'placeholder' => 'Todos los estados',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los estados'] + ($estados ?? []),
                ])
                @endcomponent
            </div>

            <div id="envoltura-filtro-municipio" class="w-full hidden">
                @component('components.select', [
                    'id' => 'filtro-catalogo-municipio',
                    'name' => 'filtro_catalogo_municipio',
                    'placeholder' => 'Todos los municipios',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los municipios'],
                ])
                @endcomponent
            </div>

            <div id="envoltura-filtro-activo" class="w-full hidden">
                @component('components.select', [
                    'id' => 'filtro-catalogo-activo',
                    'name' => 'filtro_catalogo_activo',
                    'placeholder' => 'Todos',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos',
                        '1' => 'Solo activos',
                        '0' => 'Solo inactivos',
                    ],
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-catalogo" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700"></thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal dinámico para crear o editar registro del Tabla Maestra activo --}}
@component('components.modal', [
    'id' => 'modal-formulario-catalogo',
    'titulo' => 'Nuevo registro',
    'subtitulo' => 'Completa los campos de la Tabla Maestra seleccionada.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar cambios',
    'varianteConfirmar' => 'green',
])
@endcomponent

{{-- Modal de confirmación para eliminar/cambiar estado --}}
@component('components.modal_confirmacion', [
    'id' => 'modal-eliminar-catalogo',
    'titulo' => 'Eliminar registro de Tabla Maestra',
    'subtitulo' => 'Confirma la operación sobre el registro de la Tabla Maestra.',
    'textoConfirmar' => 'Eliminar',
])
@endcomponent
@include('components.templates.form_tabla_maestra')
@endsection

@push('scripts') {{-- CARGAR SCRIPTS DE JS --}}
    <script type="module" src="/js/catalogo.js"></script>
@endpush
