@extends('layouts.app')

@section('titulo', 'Cargar Archivos | Atlas')

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera pura sin botones internos --}}
    <header class="atlas-bento-card col-span-full relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-grafito-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="folder-up" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-3 h-full">
            <div class="space-y-2">
                <span class="inline-flex w-fit items-center rounded-md bg-white/12 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider leading-none text-white">
                    <span>Expediente Digital <span class="font-bold text-red-500">INCES</span></span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Cargar Archivos del Trabajador</h1>
                <p class="text-sm text-slate-300">Consulta los documentos cargados y faltantes de cada empleado y sube o actualiza recaudos individualmente.</p>
            </div>
        </div>
    </header>

    {{-- Card de selección del trabajador con dock de botones incrustado .atlas-dock-tr --}}
    <section class="col-span-full rounded-2xl bg-white shadow-atlas-card">
        <header class="relative z-40 flex flex-col gap-3 rounded-t-2xl border-b border-slate-100 px-5 sm:px-6 pt-5 pb-4 sm:flex-row sm:items-start sm:justify-between sm:pr-0 sm:pt-0">
            <div class="sm:pt-5">
                <h2 class="text-base sm:text-lg font-semibold leading-snug text-zinc-900">Selección de Trabajador</h2>
                <p class="text-xs sm:text-[13px] leading-relaxed text-zinc-500 mt-1">
                    Busca al empleado por nombre o cédula para gestionar sus recaudos digitales.
                </p>
            </div>

            <div class="atlas-dock-tr shrink-0">
                @component('components.boton_refrescar_tabla', [
                    'id' => 'btn-refrescar-carga-expediente',
                    'titulo' => 'Refrescar expediente del trabajador seleccionado',
                ])
                @endcomponent

                @component('components.dropdown_opciones', [
                    'id' => 'opciones-cargar-archivos',
                    'variante' => 'negro',
                    'claseContenedor' => 'shrink-0',
                ])
                    <a
                        href="/archivos"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                    >
                        <i data-lucide="folder-tree" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                        <span>Ir al Explorador</span>
                    </a>
                @endcomponent
            </div>
        </header>

        <div class="p-5 sm:p-6">
            @component('components.select', [
                'id' => 'carga_archivos_empleado_id',
                'name' => 'empleado_id',
                'label' => 'Buscar trabajador por nombre o cédula',
                'placeholder' => 'Escribe nombre completo o número de cédula...',
                'search' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => [],
            ])
            @endcomponent
        </div>
    </section>

    {{-- Estado inicial sin trabajador seleccionado --}}
    <section id="carga-archivos-estado-vacio" class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-atlas-card space-y-3">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-marca-50 text-marca">
            <i data-lucide="file-up" class="h-7 w-7" aria-hidden="true"></i>
        </div>
        <div class="max-w-md mx-auto space-y-1">
            <h2 class="text-base font-semibold text-zinc-900">Selecciona un trabajador</h2>
            <p class="text-sm text-zinc-500">Elige un trabajador del buscador superior para verificar qué documentos tiene cargados, cuáles le faltan y cargar archivos uno por uno.</p>
        </div>
    </section>

    {{-- Estado de carga AJAX --}}
    <section id="carga-archivos-cargando" class="hidden col-span-full rounded-2xl bg-white p-10 text-center shadow-atlas-card">
        <p class="text-sm font-medium text-zinc-500">Consultando recaudos y expediente digital...</p>
    </section>

    {{-- Ficha resumen del trabajador seleccionado --}}
    @component('components.perfil_trabajador_card', [
        'prefijo' => 'carga-emp',
        'oculto' => true,
        'claseExtra' => 'col-span-full',
    ])
    @endcomponent

    {{-- Panel de cumplimiento y tarjetas de recaudos (filtro incrustado en .atlas-dock-tr) --}}
    <section id="panel-carga-recaudos" class="hidden col-span-full rounded-2xl bg-white shadow-atlas-card">
        <header class="relative z-40 flex flex-col gap-3 rounded-t-2xl border-b border-slate-100 px-5 sm:px-6 pt-5 pb-4 sm:flex-row sm:items-start sm:justify-between sm:pr-0 sm:pt-0">
            <div class="flex flex-wrap items-center gap-2 sm:pt-5">
                <span id="badge-contador-obligatorios" class="inline-flex items-center gap-1.5 rounded-md bg-yellow-600 px-3 py-1 text-xs font-semibold text-white">
                    <span id="texto-contador-obligatorios">Obligatorios vigentes: 0 / 0</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-md bg-green-600 px-3 py-1 text-xs font-semibold text-white">
                    <span id="texto-contador-totales">Cargados totales: 0 / 0</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-md bg-red-600 px-3 py-1 text-xs font-semibold text-white">
                    <span id="texto-contador-faltantes">Faltantes: 0</span>
                </span>
            </div>

            {{-- Filtro rápido visual incrustado: Todos | Faltantes | Cargados --}}
            <div class="atlas-dock-tr shrink-0">
                <div class="inline-flex items-center gap-1 rounded-lg bg-white p-0.5 shadow-atlas-card" role="group" aria-label="Filtrar estado de documentos">
                    <button type="button" data-filtro-recaudo="todos" class="btn-filtro-recaudo rounded-md bg-marca px-3 py-1.5 text-xs font-semibold text-white transition-[transform,background-color,color] duration-150 cursor-pointer">Todos</button>
                    <button type="button" data-filtro-recaudo="faltantes" class="btn-filtro-recaudo rounded-md px-3 py-1.5 text-xs font-semibold text-zinc-500 hover:text-zinc-900 transition-[transform,background-color,color] duration-150 cursor-pointer">Faltantes</button>
                    <button type="button" data-filtro-recaudo="cargados" class="btn-filtro-recaudo rounded-md px-3 py-1.5 text-xs font-semibold text-zinc-500 hover:text-zinc-900 transition-[transform,background-color,color] duration-150 cursor-pointer">Cargados</button>
                </div>
            </div>
        </header>

        <div id="contenedor-recaudos-carga" class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="/js/cargar_archivos.js"></script>
@endpush
