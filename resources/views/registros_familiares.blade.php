@extends('layouts.app') {{-- CARGAR PAGINA PRINCIPAL --}}

@section('titulo', 'Registros de Familiares') {{-- TÍTULO DE LA PÁGINA --}}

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

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de carga familiar --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="heart-handshake" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Filiación y Carga Familiar <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Registros de Familiares</h1>
            <p class="text-sm text-slate-300">Control centralizado de carga familiar, parentescos y datos de actas civiles asociados al personal del instituto</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Vínculos de parentesco --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="network" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Tipos de parentesco</span>
        </div>
        <div class="mt-4">
            <p class="text-4xl sm:text-5xl font-bold tracking-tight text-white">{{ count($parentescos ?? []) }}</p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento): Familiares mostrados según filtro --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Familiares registrados</span>
        </div>
        <div class="mt-4">
            <p id="resumen-total-familiares" class="text-4xl sm:text-5xl font-bold tracking-tight text-zinc-900">0</p>
        </div>
    </div>
    </article>

    {{-- Card 4 (Bento 12 Columnas): Tabla de familiares registrados (DataTables 3.1.5 Server-Side) --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-carga-familiar',
        'icono' => 'users',
        'titulo' => 'Carga Familiar de los trabajadores <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Incluye vínculo con el titular, parentesco, cálculo automático de edad y datos de acta civil.',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-familiares',
            ])
                <a
                    href="/empleado/registros"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                    <span>Directorio de Empleados</span>
                </a>
                <a
                    href="/empleado/registrar/familiar"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="user-plus" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Registrar Familiar</span>
                </a>
            @endcomponent
        @endslot
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-empleado-familiar',
                    'name' => 'filtro_empleado_familiar',
                    'placeholder' => 'Todos los titulares',
                    'selected' => '',
                    'search' => true,
                    'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                    'options' => ['' => 'Todos los titulares'],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-parentesco',
                    'name' => 'filtro_parentesco',
                    'placeholder' => 'Todos los parentescos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los parentescos'] + ($parentescos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-genero-familiar',
                    'name' => 'filtro_genero_familiar',
                    'placeholder' => 'Todos los géneros',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los géneros',
                        'F' => 'Femenino',
                        'M' => 'Masculino',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-edad-familiar',
                    'name' => 'filtro_edad_familiar',
                    'placeholder' => 'Todas las edades',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todas las edades',
                        'menores_12' => 'Menores de 12 años',
                        '12_18' => 'Entre 12 y 18 años',
                        'mayores_18' => 'Mayores de 18 años',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-discapacidad-familiar',
                    'name' => 'filtro_discapacidad_familiar',
                    'placeholder' => 'Con y sin discapacidad',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Con y sin discapacidad',
                        '1' => 'Con discapacidad',
                        '0' => 'Sin discapacidad',
                    ],
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-familiares" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Cédula Titular</th>
                    <th>Empleado Titular</th>
                    <th>Cédula Familiar</th>
                    <th>Nombre del Familiar</th>
                    <th>Parentesco</th>
                    <th class="text-center">Edad</th>
                    <th class="text-center">Género</th>
                    <th class="text-center">Tomo / Folio</th>
                    <th class="text-center">Discapacidad</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal de detalle del familiar y acta --}}
@component('components.modal_detalle', [
    'id' => 'modal-detalle-familiar',
    'titulo' => 'Detalle del familiar',
    'subtitulo' => 'Datos personales y registro de acta.',
])
@endcomponent

{{-- Modal de gestión de discapacidad del familiar --}}
@component('components.modal', [
    'id' => 'modal-discapacidad-familiar',
    'titulo' => 'Asignar discapacidad',
    'subtitulo' => 'Registra o actualiza los datos CONAPDIS y certificado del familiar.',
    'tamano' => 'lg',
    'textoConfirmar' => 'Guardar discapacidad',
    'varianteConfirmar' => 'green',
])
@endcomponent

{{-- Modal de confirmación para eliminar familiar --}}
@component('components.modal_confirmacion', [
    'id' => 'modal-eliminar-familiar',
    'titulo' => 'Eliminar carga familiar',
    'subtitulo' => 'Esta acción eliminará el vínculo familiar del trabajador.',
    'textoConfirmar' => 'Eliminar registro',
])
@endcomponent

@include('components.templates.form_discapacidad')
@endsection

@push('scripts') {{-- CARGAR SCRIPTS DE JS --}}
    <script type="module" src="/js/registros_familiares.js"></script>
@endpush
