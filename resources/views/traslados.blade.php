@extends('layouts.app')

@section('titulo', 'Traslados | Atlas')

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
@php $res = $resumen_traslados ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="arrow-left-right" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Movilidad de Personal <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Módulo de Traslados</h1>
            <p class="text-sm text-slate-300">Cambios de departamento, otros centros/sedes INCES y comisiones de servicio con memorando obligatorio.</p>
        </div>
    </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="arrow-left-right" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total Traslados</span>
            </div>
            <p id="kpi-tr-total" class="mt-4 text-3xl font-bold">{{ $res['total'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-marca text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Internos Depto.</span>
            </div>
            <p id="kpi-tr-internos" class="mt-4 text-3xl font-bold text-zinc-900">{{ $res['internos'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Otros Centros</span>
            </div>
            <p id="kpi-tr-sedes" class="mt-4 text-3xl font-bold text-sky-800">{{ $res['otras_sedes'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Comisiones Serv.</span>
            </div>
            <p id="kpi-tr-comision" class="mt-4 text-3xl font-bold text-yellow-800">{{ $res['comision_servicio'] ?? 0 }}</p>
        </div>
    </article>
    </div>

    <section class="col-span-full lg:col-span-4 self-start rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Registrar Traslado</h2>
            <p class="text-xs text-zinc-500">Exige memorando de soporte y conserva intacta la trayectoria del empleado.</p>
        </header>

        <form id="form-nuevo-traslado" enctype="multipart/form-data" class="space-y-4" novalidate>
            @component('components.alerta_formulario') @endcomponent

            @component('components.select', [
                'label' => 'Empleado',
                'id' => 'tr_empleado_id',
                'name' => 'empleado_id',
                'placeholder' => 'Buscar empleado activo...',
                'search' => true,
                'required' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => ['' => 'Seleccionar trabajador...'],
            ]) @endcomponent

            <div id="tr-info-actual" class="hidden rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs text-sky-900"></div>

            @component('components.select', [
                'label' => 'Modalidad de traslado',
                'id' => 'tr_tipo',
                'name' => 'tipo_traslado',
                'required' => true,
                'options' => [
                    'INTERNO_DEPARTAMENTO' => 'Cambio de Departamento Interno',
                    'OTRO_CENTRO_SEDE' => 'Otro Centro / Sede INCES',
                    'COMISION_SERVICIO' => 'Comisión de Servicio (Ente Público)',
                ],
            ]) @endcomponent

            <div id="tr-wrap-sede" class="hidden">
                @component('components.select', [
                    'label' => 'Centro / Sede destino',
                    'id' => 'tr_dependencia_destino_id',
                    'name' => 'dependencia_destino_id',
                    'search' => true,
                    'options' => $dependencias ?? [],
                ]) @endcomponent
            </div>

            <div id="tr-wrap-depto">
                @component('components.select', [
                    'label' => 'Departamento destino',
                    'id' => 'tr_departamento_destino_id',
                    'name' => 'departamento_destino_id',
                    'search' => true,
                    'options' => $departamentos ?? [],
                ]) @endcomponent
            </div>

            <div id="tr-wrap-comision" class="hidden space-y-3">
                @component('components.input', [
                    'label' => 'Ente público receptor',
                    'id' => 'tr_ente_externo',
                    'name' => 'ente_externo',
                    'placeholder' => 'Ej. Ministerio del Poder Popular...',
                ]) @endcomponent
                <div class="space-y-1.5">
                    <label for="tr_fecha_fin_comision" class="block text-sm font-medium text-zinc-900">Fin estimado de comisión (opcional)</label>
                    <div class="relative">
                        <input id="tr_fecha_fin_comision" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                        <input type="hidden" id="tr_fecha_fin_comision_iso" name="fecha_fin_comision" />
                    </div>
                </div>
            </div>

            @component('components.input', ['label' => 'N° de Memorando *', 'id' => 'tr_memorando', 'name' => 'numero_memorando', 'required' => true, 'placeholder' => 'MEM-2026-042']) @endcomponent

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label for="tr_fecha_notif" class="block text-sm font-medium text-zinc-900">Fecha notif.</label>
                    <div class="relative">
                        <input id="tr_fecha_notif" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                        <input type="hidden" id="tr_fecha_notif_iso" name="fecha_notificacion" />
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label for="tr_fecha_efectiva" class="block text-sm font-medium text-zinc-900">Fecha efectiva</label>
                    <div class="relative">
                        <input id="tr_fecha_efectiva" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                        <input type="hidden" id="tr_fecha_efectiva_iso" name="fecha_efectiva" />
                    </div>
                </div>
            </div>

            <div>
                <label for="tr_motivo" class="block text-sm font-medium text-zinc-900 mb-1.5">Motivo del traslado *</label>
                <textarea id="tr_motivo" name="motivo_traslado" rows="2" required class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm"></textarea>
            </div>

            @component('components.file', [
                'label' => 'Documento / Memorando de soporte *',
                'id' => 'tr_documento_memorando',
                'name' => 'documento_memorando',
                'required' => true,
            ]) @endcomponent

            @component('components.boton', [
                'tipo' => 'submit', 'id' => 'btn-guardar-traslado', 'variante' => 'negro',
                'texto' => 'Ejecutar Traslado', 'clasesExtra' => 'sm:w-full',
            ]) @endcomponent
        </form>
</section>

    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8',
        'idTitulo' => 'titulo-tabla-traslados',
        'icono' => 'arrow-left-right',
        'titulo' => 'Trayectoria de Traslados y Comisiones',
        'subtitulo' => 'Filtra por modalidad, departamento, sede y rango de fechas.',
        'tablaId' => 'tabla-traslados',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', ['id' => 'opciones-traslados', 'variante' => 'negro'])
                <a href="/movimientos/historial" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                    <i data-lucide="history" class="h-4 w-4 text-zinc-600"></i><span>Historial General</span>
                </a>
            @endcomponent
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            @component('components.select', [
                'id' => 'filtro-tr-tipo', 'name' => 'tipo_traslado', 'label' => 'Modalidad', 'selected' => 'todos',
                'options' => [
                    'todos' => 'Todas',
                    'INTERNO_DEPARTAMENTO' => 'Interno Depto.',
                    'OTRO_CENTRO_SEDE' => 'Otro Centro/Sede',
                    'COMISION_SERVICIO' => 'Comisión de Servicio',
                ],
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-tr-depto', 'name' => 'departamento_id', 'label' => 'Departamento', 'selected' => 'todos', 'search' => true,
                'options' => ['todos' => 'Todos'] + ($departamentos ?? []),
            ]) @endcomponent
            @php
                $opcionesSedesFiltro = ['todos' => 'Todas'];
                foreach (($dependencias ?? []) as $sVal => $sItem) {
                    if (is_array($sItem)) {
                        $opcionesSedesFiltro[(string) ($sItem['value'] ?? $sVal)] = (string) ($sItem['label'] ?? '');
                    } else {
                        $opcionesSedesFiltro[(string) $sVal] = (string) $sItem;
                    }
                }
            @endphp
            @component('components.select', [
                'id' => 'filtro-tr-sede', 'name' => 'dependencia_id', 'label' => 'Centro / Sede', 'selected' => 'todos', 'search' => true,
                'options' => $opcionesSedesFiltro,
            ]) @endcomponent
            <div class="space-y-1.5">
                <label for="filtro-tr-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                <div class="relative">
                    <input id="filtro-tr-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-tr-inicio-iso" />
                </div>
            </div>
            <div class="space-y-1.5">
                <label for="filtro-tr-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                <div class="relative">
                    <input id="filtro-tr-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-tr-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-traslados" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Trabajador</th>
                    <th class="text-center">Modalidad</th>
                    <th>Origen → Destino</th>
                    <th>Memorando</th>
                    <th>Fecha</th>
                    <th class="text-center">Estatus</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    @endcomponent
</div>

@component('components.modal', ['id' => 'modal-historial-movimientos', 'titulo' => 'Historial de Movimientos', 'tamano' => 'lg']) @endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/traslados.js"></script>
@endpush
