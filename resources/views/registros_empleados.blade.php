@extends('layouts.app') {{-- CARGAR PAGINA PRINCIPAL --}}

@section('titulo', 'Registros de Empleados') {{-- TÍTULO DE LA PÁGINA --}}

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-20 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50') {{-- CSS DE LA ETIQUETA MAIN --}}

@section('menu_lateral'){{-- CARGAR HTML EN ESTE APARTADO --}}
    @include('layouts.menu_lateral'){{-- CARGAR menu_lateral  --}} 
@endsection

@section('header'){{-- CARGAR HTML EN ESTE APARTADO --}}
    @include('layouts.header'){{-- CARGAR HEADER  --}} 
@endsection

@section('contenido') {{-- CARGAR CONTENIDO PRINCIPAL --}}
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de empleados --}}
    <header class="col-span-full xl:col-span-5 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-5">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Gestión de Personal <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Registros de Empleados</h1>
            <p class="text-sm text-zinc-400">Consulta general de expedientes, ubicación administrativa, carga familiar y estatus laboral del personal</p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-800 pt-4">
            <a
                href="/empleado/registros/familiar"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-zinc-800 px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-500 focus:ring-offset-2 focus:ring-offset-zinc-950"
            >
                <i data-lucide="users" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Ver Carga Familiar</span>
            </a>

            <a
                href="/empleado/registrar"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 focus:ring-offset-zinc-950"
            >
                <i data-lucide="user-plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Registrar Empleado</span>
            </a>
        </div>
    </header>

    {{-- Card 2 (Bento Marca): Total registrados --}}
    <article class="col-span-full sm:col-span-4 xl:col-span-3 rounded-3xl border border-marca bg-marca p-6 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total registrados</span>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-marca-700 text-white">
                <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div class="mt-4">
            <p id="resumen-total-empleados" class="text-4xl sm:text-5xl font-bold tracking-tight text-white">{{ $resumen['total'] ?? 0 }}</p>
            <p class="mt-2 text-xs font-medium text-marca-100">Expedientes en base de datos</p>
        </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento Verde): Personal activo --}}
    <article class="col-span-full sm:col-span-4 xl:col-span-2 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Personal activo</span>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-800">
                <i data-lucide="user-check" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div class="mt-4">
            <p id="resumen-empleados-activos" class="text-3xl sm:text-4xl font-bold tracking-tight text-green-800">{{ $resumen['activos'] ?? 0 }}</p>
            <p class="mt-2 text-xs font-medium text-zinc-500">Nómina activa en estatus 1</p>
        </div>
    </article>

    {{-- Card 4 (Bento Blanca con Acento Rojo): En reposo / inactivos --}}
    <article class="col-span-full sm:col-span-4 xl:col-span-2 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Inactivos / Baja</span>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-100 text-red-800">
                <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div class="mt-4">
            <p id="resumen-empleados-inactivos" class="text-3xl sm:text-4xl font-bold tracking-tight text-red-800">{{ $resumen['inactivos'] ?? 0 }}</p>
            <p class="mt-2 text-xs font-medium text-zinc-500">Egresados o desactivados</p>
        </div>
    </article>

    {{-- Card 5 (Bento 12 Columnas): Tabla principal de empleados (DataTables 3.1.5 Server-Side) --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-directorio-personal',
        'icono' => 'id-card',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Nómina de los trabajadores <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Filtra por estatus laboral o estado en nómina; pulsa Familiares para consultar su carga familiar en tiempo real.',
    ])
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-2.5 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-cargo-empleado',
                    'name' => 'filtro_cargo_empleado',
                    'placeholder' => 'Todos los cargos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los cargos'] + ($cargos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-estatus-empleado',
                    'name' => 'filtro_estatus_empleado',
                    'placeholder' => 'Todos los estatus',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los estatus'] + ($estatus_catalogo ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-dependencia-empleado',
                    'name' => 'filtro_dependencia_empleado',
                    'placeholder' => 'Todas las dependencias',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las dependencias'] + ($dependencias ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-departamento-empleado',
                    'name' => 'filtro_departamento_empleado',
                    'placeholder' => 'Todos los departamentos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los departamentos'] + ($departamentos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-nivel-academico-empleado',
                    'name' => 'filtro_nivel_academico_empleado',
                    'placeholder' => 'Todos los niveles',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los niveles'] + ($niveles_academicos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-carrera-empleado',
                    'name' => 'filtro_carrera_empleado',
                    'placeholder' => 'Todas las carreras',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las carreras'] + ($carreras ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-activo-empleado',
                    'name' => 'filtro_activo_empleado',
                    'placeholder' => 'Todos los estados',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los estados',
                        '1' => 'Solo activos',
                        '2' => 'Documentos pendientes',
                        '3' => 'Sin contratar',
                        '0' => 'Solo inactivos',
                    ],
                ])
                @endcomponent
            </div>
        </div>
        <table id="tabla-empleados" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Cédula</th>
                    <th>Nombre completo</th>
                    <th class="text-center">Edad</th>
                    <th>Cargo</th>
                    <th>Departamento</th>
                    <th>Dependencia</th>
                    <th class="text-center">Discapacidad</th>
                    <th class="text-center">Estatus</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal para asignar discapacidad a un trabajador --}}
@component('components.modal', [
    'id' => 'modal-discapacidad-empleado',
    'titulo' => 'Asignar discapacidad al trabajador',
    'subtitulo' => 'Registra el carnet CONAPDIS y el grado de discapacidad en el expediente.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar discapacidad',
    'varianteConfirmar' => 'marca',
])
@endcomponent

{{-- Modal de carga familiar asociada al trabajador --}}
@component('components.modal_detalle', [
    'id' => 'modal-familiares-empleado',
    'titulo' => 'Carga familiar del trabajador',
    'subtitulo' => 'Familiares registrados asociados al empleado titular.',
    'tamano' => 'xl',
])
@endcomponent

{{-- Modal compacto para consultar teléfonos de contacto del trabajador --}}
@component('components.modal_detalle', [
    'id' => 'modal-telefonos-empleado',
    'titulo' => 'Teléfonos de contacto',
    'subtitulo' => 'Líneas registradas para el trabajador.',
    'tamano' => 'sm',
])
@endcomponent

{{-- Modal de confirmación para desactivar/eliminar empleado --}}
@component('components.modal_confirmacion', [
    'id' => 'modal-eliminar-empleado',
    'titulo' => 'Desactivar empleado',
    'subtitulo' => 'Esta acción actualizará el estatus actual del trabajador.',
    'textoConfirmar' => 'Confirmar baja',
])
@endcomponent

@include('components.templates.form_discapacidad')
@include('components.templates.modal_tabla_familiares')
@endsection

@push('scripts') {{-- CARGAR SCRIPTS DE JS --}}
    <script type="module" src="/js/registros_empleados.js"></script>
@endpush
