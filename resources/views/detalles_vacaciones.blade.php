@extends('layouts.app')

@section('titulo', 'Detalles de Vacaciones | Atlas')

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
@php
    $aniosOpciones = ['todos' => 'Todos los años'];
    foreach (($anios_disponibles ?? []) as $anioItem) {
        $aniosOpciones[(string) $anioItem] = (string) $anioItem;
    }
@endphp
<div class="grid grid-cols-1 md:grid-cols-12 gap-5 sm:gap-6">

    {{-- Card Negro Bento Hero Oscura --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="palmtree" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2.5">
            <div class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-medium text-zinc-200">
                <span>Vacaciones Generales y Colectivas <span class="text-red-400 font-bold">INCES</span></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Detalles de Vacaciones <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-slate-300 max-w-2xl">
                Supervisa todos los períodos vacacionales, vacaciones colectivas anuales y el historial individual por trabajador
            </p>
        </div>
    </div>
    </header>

    {{-- Métrica 1: Períodos Registrados --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="calendar-range" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-marca-100">Períodos Generados</span>
        </div>
        <div class="mt-4">
            <p id="resumen-detalles-total" class="text-3xl font-bold tracking-tight">{{ $resumen_detalles['total_periodos'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-marca-100">Registros individuales y colectivos</p>
        </div>
    </div>
    </article>

    {{-- Métrica 2: Colectivas y Saldo Pendiente --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-zinc-500">Períodos Colectivos</span>
        </div>
        <div class="mt-4">
            <p id="resumen-detalles-colectivas" class="text-3xl font-bold tracking-tight text-zinc-900">{{ $resumen_detalles['total_colectivas'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                <span id="resumen-detalles-pendientes">{{ $resumen_detalles['total_pendientes'] ?? 0 }}</span> períodos en estado pendiente
            </p>
        </div>
    </div>
    </article>

    {{-- Tabla General de Detalles de Vacaciones --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-detalles-vacaciones',
        'icono' => 'calendar-check-2',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Vacaciones y Colectivas <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Filtra por año, cédula o nombre y pulsa Ver para consultar el historial vertical individual',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-detalles-vacaciones',
            ])
                <a
                    href="/vacaciones"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                    <span>Volver a Solicitudes</span>
                </a>
                <button
                    type="button"
                    id="btn-abrir-historial-vacaciones"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                >
                    <i data-lucide="history" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Historial Individual</span>
                </button>
            @endcomponent
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-anio-vacaciones',
                    'name' => 'filtro_anio_vacaciones',
                    'label' => 'Filtrar por Año',
                    'placeholder' => 'Todos los años',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => $aniosOpciones,
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-modalidad-vacaciones',
                    'name' => 'filtro_modalidad_vacaciones',
                    'label' => 'Modalidad',
                    'placeholder' => 'Todas las modalidades',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todas las modalidades',
                        'individual' => 'Individual',
                        'colectiva' => 'Colectiva',
                        'semana_santa' => 'Semana Santa',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-cargo-vacaciones',
                    'name' => 'filtro_cargo_vacaciones',
                    'label' => 'Cargo',
                    'placeholder' => 'Todos los cargos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los cargos'] + ($cargos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-departamento-vacaciones',
                    'name' => 'filtro_departamento_vacaciones',
                    'label' => 'Departamento',
                    'placeholder' => 'Todos los departamentos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los departamentos'] + ($departamentos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-dependencia-vacaciones',
                    'name' => 'filtro_dependencia_vacaciones',
                    'label' => 'Dependencia',
                    'placeholder' => 'Todas las dependencias',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las dependencias'] + ($dependencias ?? []),
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-detalles-vacaciones" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-10"></th>
                    <th>Trabajador</th>
                    <th>Cédula</th>
                    <th>Cargo y Depto</th>
                    <th class="text-center">Períodos</th>
                    <th class="text-center">Corresp.</th>
                    <th class="text-center">Disfrutados</th>
                    <th class="text-center">Pendientes</th>
                    <th class="text-center">Estatus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal Grande para Consulta de Historial Individual --}}
@component('components.modal', [
    'id' => 'modal-historial-empleado-vacaciones',
    'titulo' => 'Historial Individual de Vacaciones',
    'subtitulo' => 'Selecciona un trabajador por cédula o nombre para ver su expediente vacacional completo',
    'tamano' => 'xl',
    'textoCerrar' => 'Cerrar',
])
    <div class="space-y-5">
        <div>
            @component('components.select', [
                'id' => 'select-historial-empleado',
                'name' => 'select_historial_empleado',
                'label' => 'Buscar trabajador por cédula o nombre',
                'placeholder' => 'Escribe cédula o nombre completo...',
                'search' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => [],
            ])
            @endcomponent
        </div>

        <div id="historial-vac-estado-vacio" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-marca-100 text-marca-800">
                <i data-lucide="user-search" class="h-6 w-6" aria-hidden="true"></i>
            </div>
            <p class="text-sm font-semibold text-zinc-900">Ningún trabajador seleccionado</p>
            <p class="mt-1 text-xs text-zinc-500">Utiliza el buscador superior para desplegar el perfil y los años vacacionales del empleado</p>
        </div>

        <div id="historial-vac-cargando" class="hidden py-8 text-center text-sm text-zinc-500">
            Consultando ficha e historial de vacaciones...
        </div>

        <div id="historial-vac-contenido" class="hidden space-y-5">
            @component('components.perfil_trabajador_card', [
                'prefijo' => 'historial-vac',
                'oculto' => false,
            ])
            @endcomponent

            <section class="space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-700">Historial por año</h4>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span id="historial-vac-resumen-totales" class="text-xs font-medium text-zinc-500"></span>
                        <button
                            type="button"
                            id="btn-abrir-ajuste-dias-vacaciones"
                            class="hidden inline-flex items-center justify-center gap-1.5 rounded-xl bg-marca px-3.5 py-2 text-xs font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                        >
                            <i data-lucide="calendar-cog" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
                            <span>Ajustar días</span>
                        </button>
                        @component('components.boton_refrescar_tabla', [
                            'id' => 'btn-refrescar-historial-vacaciones',
                            'titulo' => 'Refrescar historial del trabajador',
                        ])
                        @endcomponent
                    </div>
                </header>

                <ul id="lista-historial-anual-vacaciones" class="space-y-3"></ul>
            </section>

            <section class="space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-700">Solicitudes de Vacaciones Registradas</h4>
                    <span id="historial-vac-resumen-solicitudes" class="text-xs font-medium text-zinc-500"></span>
                </header>

                <ul id="lista-historial-solicitudes-vacaciones" class="space-y-2.5"></ul>
            </section>
        </div>
    </div>
@endcomponent

{{-- Modal compacto para sumar o quitar días de vacaciones a un año del trabajador --}}
@component('components.modal', [
    'id' => 'modal-ajustar-dias-vacaciones',
    'titulo' => 'Ajustar días de vacaciones',
    'subtitulo' => 'Suma o descuenta días de un año vacacional específico indicando el motivo obligatorio.',
    'tamano' => 'md',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Aplicar ajuste',
    'varianteConfirmar' => 'green',
])
    <form id="form-ajustar-dias-vacaciones" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        <div>
            @component('components.select', [
                'id' => 'ajuste-vac-periodo',
                'name' => 'periodo_vacaciones_id',
                'label' => 'Año vacacional del trabajador',
                'placeholder' => 'Selecciona un año...',
                'required' => true,
                'options' => [],
            ])
            @endcomponent
        </div>

        <div id="ajuste-vac-saldo-actual" class="grid grid-cols-3 gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-center">
            <div>
                <span class="block text-[11px] font-medium uppercase tracking-wider text-zinc-500">Corresp.</span>
                <strong id="ajuste-vac-saldo-corresp" class="text-base font-bold text-zinc-900">0</strong>
            </div>
            <div>
                <span class="block text-[11px] font-medium uppercase tracking-wider text-zinc-500">Disfrutados</span>
                <strong id="ajuste-vac-saldo-disf" class="text-base font-bold text-red-600">0</strong>
            </div>
            <div>
                <span class="block text-[11px] font-medium uppercase tracking-wider text-zinc-500">Disponibles</span>
                <strong id="ajuste-vac-saldo-pend" class="text-base font-bold text-green-600">0</strong>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                @component('components.select', [
                    'id' => 'ajuste-vac-operacion',
                    'name' => 'operacion',
                    'label' => 'Tipo de ajuste',
                    'placeholder' => 'Selecciona el tipo de ajuste...',
                    'required' => true,
                    'selected' => 'sumar',
                    'options' => [
                        'sumar' => 'Sumar días',
                        'quitar' => 'Quitar días',
                    ],
                ])
                @endcomponent
            </div>

            <div class="space-y-1.5">
                <label for="ajuste-vac-dias" class="block text-sm font-medium text-zinc-900">
                    Cantidad de días
                </label>
                <input
                    id="ajuste-vac-dias"
                    name="dias"
                    type="number"
                    min="1"
                    step="1"
                    placeholder="Días"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
                />
            </div>
        </div>

        <p id="ajuste-vac-vista-previa" class="hidden rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-zinc-700"></p>

        <div class="space-y-1.5">
            <label for="ajuste-vac-motivo" class="block text-sm font-medium text-zinc-900">
                Motivo del ajuste *
            </label>
            <textarea
                id="ajuste-vac-motivo"
                name="motivo"
                rows="3"
                minlength="5"
                maxlength="500"
                required
                placeholder="Indica la razón del ajuste (ej. corrección de saldo, días adicionales por contrato colectivo, descuento administrativo)..."
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2 resize-y"
            ></textarea>
        </div>
    </form>
@endcomponent
@endsection

@push('scripts')
<script type="module" src="/js/detalles_vacaciones.js"></script>
@endpush
