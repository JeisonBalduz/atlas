@extends('layouts.app') {{-- CARGAR PAGINA PRINCIPAL --}}

@section('titulo', 'Registros de Empleados') {{-- TÍTULO DE LA PÁGINA --}}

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

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de empleados --}}
    <header class="atlas-bento-card col-span-full xl:col-span-5 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="users" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Gestión de Personal <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Registros de Empleados</h1>
            <p class="text-sm text-slate-300">Consulta general de expedientes, ubicación administrativa, carga familiar y estatus laboral del personal</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Total registrados --}}
    <article class="atlas-bento-card col-span-full sm:col-span-4 xl:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total registrados</span>
        </div>
        <div class="mt-4">
            <p id="resumen-total-empleados" class="text-4xl sm:text-5xl font-bold tracking-tight text-white">{{ $resumen['total'] ?? 0 }}</p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento Verde): Personal activo --}}
    <article class="atlas-bento-card col-span-full sm:col-span-4 xl:col-span-2 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="user-check" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Personal activo</span>
        </div>
        <div class="mt-4">
            <p id="resumen-empleados-activos" class="text-3xl sm:text-4xl font-bold tracking-tight text-green-800">{{ $resumen['activos'] ?? 0 }}</p>
        </div>
    </div>
    </article>

    {{-- Card 4 (Bento Blanca con Acento Rojo): En reposo / inactivos --}}
    <article class="atlas-bento-card col-span-full sm:col-span-4 xl:col-span-2 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-red-600 text-white shadow-atlas-card">
            <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Inactivos / Baja</span>
        </div>
        <div class="mt-4">
            <p id="resumen-empleados-inactivos" class="text-3xl sm:text-4xl font-bold tracking-tight text-red-800">{{ $resumen['inactivos'] ?? 0 }}</p>
        </div>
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
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-empleados',
            ])
                <a
                    href="/empleado/registros/familiar"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="users" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                    <span>Ver Carga Familiar</span>
                </a>
                <a
                    href="/empleado/registrar"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="user-plus" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Registrar Empleado</span>
                </a>
            @endcomponent
        @endslot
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
    'varianteConfirmar' => 'green',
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
    'tamano' => 'md',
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
