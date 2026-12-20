@extends('layouts.app')

@section('titulo', 'Base de Datos | Atlas')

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

    {{-- Card 1 (Bento Hero Oscura): Cabecera Base de Datos --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="database" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2.5">
            <div class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-medium text-zinc-200">
                <span>Administración PostgreSQL <span class="text-red-400 font-bold">INCES</span></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Base de Datos <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-slate-300 max-w-2xl">
                Genera y descarga respaldos completos (.sql o .backup), restaura copias de seguridad y audita cada operación ejecutada
            </p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Respaldos realizados --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="database-backup" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-marca-100">Respaldos Generados</span>
        </div>
        <div class="mt-4">
            <p id="resumen-bd-respaldos" class="text-3xl font-bold tracking-tight">{{ $resumen_bd['total_respaldos'] ?? 0 }}</p>
            <p id="resumen-bd-ultimo" class="mt-1 text-xs text-marca-100">
                {{ !empty($resumen_bd['ultimo_respaldo']) ? 'Último: ' . $resumen_bd['ultimo_respaldo'] : 'Sin respaldos registrados' }}
            </p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca): Restauraciones y total --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-marca text-white shadow-atlas-card">
            <i data-lucide="rotate-ccw" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-zinc-500">Restauraciones</span>
        </div>
        <div class="mt-4">
            <p id="resumen-bd-restauraciones" class="text-3xl font-bold tracking-tight text-zinc-900">{{ $resumen_bd['total_restauraciones'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                <span id="resumen-bd-total">{{ $resumen_bd['total_operaciones'] ?? 0 }}</span> operaciones totales registradas
            </p>
        </div>
    </div>
    </article>

    {{-- Columna Izquierda: Acciones de Respaldo y Restauración --}}
    <div class="col-span-full lg:col-span-4 space-y-6 self-start">
        {{-- [CARD_RESPALDO] Generar y descargar respaldo --}}
        <section class="rounded-2xl bg-white shadow-atlas-card p-6 space-y-4">
            <header class="space-y-1">
                <h2 class="text-lg font-semibold text-zinc-900">Realizar Respaldo</h2>
                <p class="text-xs text-zinc-500">Exporta toda la estructura y registros actuales de PostgreSQL.</p>
            </header>

            <form id="form-respaldo-bd" class="space-y-4" novalidate>
                <div id="alerta-exito-respaldo-bd" role="status" class="hidden rounded-xl bg-green-600 px-4 py-3 text-xs font-semibold text-white"></div>

                @component('components.select', [
                    'label' => 'Formato del respaldo',
                    'id' => 'formato_respaldo_bd',
                    'name' => 'formato',
                    'selected' => '.sql',
                    'options' => [
                        '.sql' => 'SQL Plano (.sql)',
                        '.backup' => 'Binario PostgreSQL (.backup)',
                    ],
                ])
                @endcomponent

                <div class="atlas-dock-bottom">
                    <button
                    type="submit"
                    id="btn-descargar-respaldo-bd"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                >
                    <i data-lucide="download" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span id="texto-btn-respaldo-bd">Generar y descargar respaldo</span>
                </button>
                </div>
            </form>
</section>

        {{-- [CARD_RESTAURACION] Cargar y restaurar respaldo --}}
        <section class="rounded-2xl bg-white shadow-atlas-card p-6 space-y-4">
            <header class="space-y-1">
                <h2 class="text-lg font-semibold text-zinc-900">Restaurar Base de Datos</h2>
                <p class="text-xs text-zinc-500">Carga un archivo .sql o .backup para restaurar los registros.</p>
            </header>

            <form id="form-restauracion-bd" enctype="multipart/form-data" class="space-y-4" novalidate>
                @component('components.alerta_formulario')
                @endcomponent

                <div class="space-y-1.5">
                    <label for="archivo_respaldo_bd" class="block text-sm font-medium text-zinc-900">
                        Archivo de respaldo (.sql o .backup)
                    </label>
                    <input
                        id="archivo_respaldo_bd"
                        name="archivo_respaldo"
                        type="file"
                        accept=".sql,.backup"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-zinc-700 outline-none transition duration-200 focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-zinc-800 cursor-pointer"
                    />
                </div>

                <div class="atlas-dock-bottom">
                    <button
                    type="submit"
                    id="btn-restaurar-bd"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-zinc-900 px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                >
                    <i data-lucide="upload" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span id="texto-btn-restaurar-bd">Cargar y restaurar respaldo</span>
                </button>
                </div>
            </form>
</section>
    </div>

    {{-- Columna Derecha: Tabla de Historial de Operaciones --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8',
        'idTitulo' => 'titulo-tabla-historial-bd',
        'icono' => 'history',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Historial de Respaldos y Restauraciones <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Control cronológico de descargas y restauraciones ejecutadas sobre la base de datos.',
    ])
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-bd-tipo',
                    'name' => 'filtro_bd_tipo',
                    'placeholder' => 'Todas las operaciones',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todas las operaciones',
                        'RESPALDO' => 'Respaldo',
                        'RESTAURACION' => 'Restauración',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-bd-formato',
                    'name' => 'filtro_bd_formato',
                    'placeholder' => 'Todos los formatos',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los formatos',
                        '.sql' => '.sql',
                        '.backup' => '.backup',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-bd-usuario',
                    'name' => 'filtro_bd_usuario',
                    'placeholder' => 'Todos los usuarios',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los usuarios'] + ($usuarios_bd ?? []),
                ])
                @endcomponent
            </div>

            <div class="relative">
                <input
                    id="filtro-bd-fecha-inicio"
                    type="text"
                    placeholder="Fecha desde"
                    aria-label="Filtrar operaciones desde fecha"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-bd-fecha-inicio-iso" />
            </div>

            <div class="relative">
                <input
                    id="filtro-bd-fecha-fin"
                    type="text"
                    placeholder="Fecha hasta"
                    aria-label="Filtrar operaciones hasta fecha"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-bd-fecha-fin-iso" />
            </div>
        </div>

        <table id="tabla-historial-bd" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Fecha y Hora</th>
                    <th>Usuario</th>
                    <th class="text-center">Operación</th>
                    <th class="text-center">Formato</th>
                    <th>Archivo</th>
                    <th class="text-right">Tamaño</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal de confirmación crítica antes de restaurar la BD --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-restauracion-bd',
    'titulo' => 'Confirmar restauración de base de datos',
    'mensaje' => 'Esta acción sobrescribirá las tablas y registros actuales con el contenido del archivo seleccionado. ¿Deseas continuar?',
    'variante' => 'red',
    'varianteCancelar' => 'secundario',
    'textoCancelar' => 'Cancelar',
    'varianteAceptar' => 'red',
    'textoAceptar' => 'Sí, restaurar BD',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/base_datos.js"></script>
@endpush
