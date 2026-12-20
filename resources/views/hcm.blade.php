@extends('layouts.app')

@section('titulo', 'Póliza HCM')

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
    $resumenInicial = $resumen_hcm ?? [];
    $opcionesParentesco = [
        'todos' => 'Todos los tipos',
        'titular' => 'Solo Titular',
    ] + ($parentescos ?? []);
@endphp

<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo HCM --}}
    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="heart-pulse" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Salud y Bienestar <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Póliza HCM <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-slate-300">Gestión integral de incorporaciones por lote, confirmaciones de Caracas, exclusiones y trazabilidad documental</p>
        </div>
    </div>
    </header>

    {{-- Sub-grid de 4 Cards Reactivas de Resumen (sincronizadas con la tabla) --}}
    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card KPI 1: Incorporados --}}
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
                <i data-lucide="shield-check" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 text-white flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Incorporados</span>
                </div>
                <div class="mt-4">
                    <p id="resumen-hcm-incorporados" class="text-3xl font-bold tracking-tight text-white tabular-nums">{{ $resumenInicial['incorporados'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-marca-100">Activos en póliza HCM</p>
                </div>
            </div>
        </article>

        {{-- Card KPI 2: Pendientes de Incorporación --}}
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
                <i data-lucide="clock" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Pend. Incorporación</span>
                </div>
                <div class="mt-4">
                    <p id="resumen-hcm-pend-inc" class="text-3xl font-bold tracking-tight text-zinc-900 tabular-nums">{{ $resumenInicial['pendientes_incorporacion'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-zinc-500">Esperando confirmación Caracas</p>
                </div>
            </div>
        </article>

        {{-- Card KPI 3: Pendientes de Exclusión --}}
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
                <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Pend. Exclusión</span>
                </div>
                <div class="mt-4">
                    <p id="resumen-hcm-pend-exc" class="text-3xl font-bold tracking-tight text-zinc-900 tabular-nums">{{ $resumenInicial['pendientes_exclusion'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-zinc-500">En trámite de retiro</p>
                </div>
            </div>
        </article>

        {{-- Card KPI 4: Excluidos --}}
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-red-600 text-white shadow-atlas-card">
                <i data-lucide="shield-off" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Excluidos</span>
                </div>
                <div class="mt-4">
                    <p id="resumen-hcm-excluidos" class="text-3xl font-bold tracking-tight text-red-800 tabular-nums">{{ $resumenInicial['excluidos'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-zinc-500">Confirmados fuera de póliza</p>
                </div>
            </div>
        </article>
    </div>

    {{-- Columna 1: Formulario de Incorporación por Lote (Titular + Familiares) --}}
    <section class="col-span-full lg:col-span-4 self-start h-fit rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Registro de póliza de HCM</h2>
            <p class="text-sm text-zinc-500">Selecciona al trabajador titular y marca uno o varios familiares registrados para incorporarlos juntos al HCM.</p>
        </header>

        <form id="formulario-hcm-lote" enctype="multipart/form-data" class="space-y-5" novalidate>
            @component('components.alerta_formulario')
            @endcomponent

            {{-- Buscador de empleado existente --}}
            <div>
                @component('components.select', [
                    'label' => 'Empleado titular',
                    'id' => 'hcm_empleado_id',
                    'name' => 'empleado_id',
                    'placeholder' => 'Buscar por nombre o cédula...',
                    'search' => true,
                    'required' => true,
                    'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                    'options' => ['' => 'Seleccionar trabajador...'],
                ])
                @endcomponent
            </div>

            {{-- Bloque dinámico de titular + selector múltiple de familiares --}}
            <div id="hcm-bloque-lote" class="hidden space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-600">Integrantes del Lote</span>
                    <span id="hcm-badge-contador-lote" class="inline-flex items-center rounded-full bg-marca px-2.5 py-0.5 text-xs font-semibold text-white">0 seleccionados</span>
                </div>

                {{-- Casilla del titular --}}
                <label id="hcm-wrap-titular" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 cursor-pointer hover:border-marca-300 transition-colors">
                    <input type="checkbox" id="hcm_incluir_titular" name="incluir_titular" value="1" checked
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500 cursor-pointer">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span id="hcm-titular-nombre" class="text-sm font-semibold text-zinc-900">—</span>
                            <span id="hcm-titular-badge-estado"></span>
                        </div>
                        <p id="hcm-titular-detalle" class="mt-0.5 text-xs text-zinc-500">Titular Principal</p>
                    </div>
                </label>

                {{-- Selector múltiple de familiares registrados --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-zinc-600">Familiares registrados del trabajador</span>
                        <button type="button" id="btn-hcm-seleccionar-todos-fam" class="text-xs font-medium text-marca hover:underline cursor-pointer">
                            Marcar disponibles
                        </button>
                    </div>
                    <div id="hcm-lista-familiares-lote" class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        <p class="text-xs text-zinc-500 text-center py-3">Selecciona un empleado para cargar sus familiares.</p>
                    </div>
                </div>
            </div>

            {{-- Área dinámica reservada para documentos faltantes (se activa en Fase 3 / Fase 6) --}}
            <div id="hcm-contenedor-documentos-dinamicos" class="hidden rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 p-4 space-y-2">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-zinc-600">
                    <i data-lucide="file-check-2" class="h-4 w-4 text-marca" aria-hidden="true"></i>
                    <span>Recaudos Documentales HCM</span>
                </div>
                <div id="hcm-lista-recaudos-dinamicos" class="space-y-2 text-xs text-zinc-500"></div>
            </div>

            {{-- Documento soporte opcional sincronizado automáticamente al Expediente --}}
            <div>
                <label for="hcm_documento_soporte" class="block text-sm font-medium text-zinc-700 mb-1.5">
                    Documento soporte inicial <span class="text-xs font-normal text-zinc-400">(opcional · se guarda en Expediente)</span>
                </label>
                <input
                    type="file"
                    id="hcm_documento_soporte"
                    name="documento_soporte"
                    accept=".pdf,.jpg,.jpeg,.png,.webp"
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-zinc-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-zinc-800 hover:file:bg-slate-200 cursor-pointer transition-[transform,background-color,border-color,color,opacity]"
                >
            </div>

            {{-- Observaciones opcionales --}}
            <div>
                <label for="hcm_observaciones" class="block text-sm font-medium text-zinc-700 mb-1.5">Observaciones (opcional)</label>
                <textarea id="hcm_observaciones" name="observaciones" rows="2"
                    placeholder="Notas de remisión a Caracas o detalles del lote..."
                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-marca-500 focus:outline-none focus:ring-2 focus:ring-marca-500/20 transition-[transform,background-color,border-color,color,opacity]"></textarea>
            </div>

            <div class="atlas-dock-bottom">
                <button
                type="submit"
                id="btn-registrar-hcm-lote"
                class="inline-flex w-full items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-semibold text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                Registrar Solicitud HCM
            </button>
            </div>
        </form>
</section>

    {{-- Columna 2: Tabla de Empleados en HCM --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8',
        'idTitulo' => 'titulo-tabla-hcm',
        'icono' => 'heart-pulse',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Afiliados en Póliza HCM <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Consulta empleados titulares, carga familiar afiliada, estatus actual y trazabilidad de Caracas.',
    ])
        @slot('acciones')
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    data-refrescar-tabla
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-slate-50 hover:text-zinc-900 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Refrescar</span>
                </button>
            </div>
        @endslot

        {{-- Filtros: Empleado, Parentesco/Tipo y Estatus --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-hcm-empleado',
                    'name' => 'filtro_hcm_empleado',
                    'label' => 'Empleado',
                    'placeholder' => 'Todos los empleados',
                    'selected' => '',
                    'search' => true,
                    'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                    'options' => ['' => 'Todos los empleados'],
                ])
                @endcomponent
            </div>
            <div>
                @component('components.select', [
                    'id' => 'filtro-hcm-parentesco',
                    'name' => 'filtro_hcm_parentesco',
                    'label' => 'Parentesco / Tipo',
                    'placeholder' => 'Todos los tipos',
                    'selected' => 'todos',
                    'options' => $opcionesParentesco,
                ])
                @endcomponent
            </div>
            <div>
                @component('components.select', [
                    'id' => 'filtro-hcm-estatus',
                    'name' => 'filtro_hcm_estatus',
                    'label' => 'Estatus HCM',
                    'placeholder' => 'Todos los estatus',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los estatus',
                        'PENDIENTE_INCORPORACION' => 'Pendiente Incorporación',
                        'INCORPORADO' => 'Incorporado',
                        'PENDIENTE_EXCLUSION' => 'Pendiente Exclusión',
                        'EXCLUIDO' => 'Excluido',
                    ],
                ])
                @endcomponent
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="tabla-hcm" class="w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th>Trabajador Titular</th>
                        <th class="text-center">Familiares HCM</th>
                        <th class="text-center">Estatus</th>
                        <th class="text-center">Fecha Ingreso</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    @endcomponent
</div>

{{-- Modal: Familiares del Trabajador en HCM --}}
@component('components.modal', [
    'id' => 'modal-hcm-familiares',
    'titulo' => 'Familiares en Póliza HCM',
    'subtitulo' => 'Listado de dependientes afiliados bajo el trabajador titular.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cerrar',
])
@endcomponent

{{-- Modal Fase 3: Confirmación de Caracas (INCORPORADO / EXCLUIDO con documento obligatorio) --}}
@component('components.modal', [
    'id' => 'modal-hcm-caracas',
    'titulo' => 'Respuesta de Caracas · Cambio de Estatus',
    'subtitulo' => 'Adjunta obligatoriamente el documento oficial emitido por Caracas para confirmar el cambio.',
    'tamano' => 'md',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Confirmar con Documento',
    'varianteConfirmar' => 'green',
])
    <form id="form-hcm-caracas" enctype="multipart/form-data" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        <div>
            <label for="caracas_dthcm_id" class="block text-sm font-medium text-zinc-700 mb-1.5">Integrante en trámite</label>
            <select id="caracas_dthcm_id" name="dthcm_id"
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-marca-500 focus:outline-none focus:ring-2 focus:ring-marca-500/20"></select>
        </div>

        <div id="caracas-resumen-transicion" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-zinc-700"></div>

        <label id="caracas-wrap-lote" class="hidden flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-medium text-zinc-700 cursor-pointer">
            <input type="checkbox" id="caracas_aplicar_lote" name="aplicar_lote" value="1" checked
                class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500 cursor-pointer">
            <span>Aplicar esta confirmación de Caracas a todos los integrantes pendientes del mismo lote</span>
        </label>

        <div>
            <label for="caracas_documento" class="block text-sm font-medium text-zinc-700 mb-1.5">
                Documento oficial de Caracas <span class="text-red-600 font-semibold">(obligatorio)</span>
            </label>
            <input type="file" id="caracas_documento" name="documento_caracas" accept=".pdf,.jpg,.jpeg,.png,.webp" required
                class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-zinc-700 file:mr-3 file:rounded-lg file:border-0 file:bg-marca file:px-3 py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-marca-700 cursor-pointer">
            <p class="mt-1 text-[11px] text-zinc-500">Se guardará y vinculará automáticamente en el Expediente del trabajador.</p>
        </div>

        <div>
            <label for="caracas_observaciones" class="block text-sm font-medium text-zinc-700 mb-1.5">Observaciones (opcional)</label>
            <textarea id="caracas_observaciones" name="observaciones" rows="2"
                placeholder="Número de oficio, fecha de recepción de Caracas u observaciones..."
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-marca-500 focus:outline-none focus:ring-2 focus:ring-marca-500/20"></textarea>
        </div>
    </form>
@endcomponent

{{-- Modal Fase 3: Historial Inmutable HCM --}}
@component('components.modal', [
    'id' => 'modal-hcm-historial',
    'titulo' => 'Historial de Movimientos HCM',
    'subtitulo' => 'Trazabilidad completa de incorporaciones, confirmaciones de Caracas y exclusiones.',
    'tamano' => 'xl',
    'textoCancelar' => 'Cerrar',
])
@endcomponent

{{-- Modal Fase 4: Solicitud de Exclusión HCM --}}
@component('components.modal', [
    'id' => 'modal-hcm-exclusion',
    'titulo' => 'Solicitar Exclusión de Póliza HCM',
    'subtitulo' => 'Adjunta los recaudos obligatorios según el motivo de exclusión.',
    'tamano' => 'md',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Registrar Exclusión',
    'varianteConfirmar' => 'red',
])
    <form id="form-hcm-exclusion" enctype="multipart/form-data" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        <input type="hidden" id="exclusion_dthcm_id" name="dthcm_id" value="">

        <div id="exclusion-info-persona" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-zinc-700"></div>

        <div>
            <label for="exclusion_motivo" class="block text-sm font-medium text-zinc-700 mb-1.5">Motivo de exclusión</label>
            <select id="exclusion_motivo" name="motivo_exclusion"
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-marca-500 focus:outline-none focus:ring-2 focus:ring-marca-500/20">
                @foreach (($motivos_exclusion ?? []) as $claveMotivo => $etiquetaMotivo)
                    <option value="{{ $claveMotivo }}">{{ $etiquetaMotivo }}</option>
                @endforeach
            </select>
        </div>

        <div id="exclusion-wrap-doc-respaldo">
            <label id="exclusion-label-doc-respaldo" for="exclusion_doc_respaldo" class="block text-sm font-medium text-zinc-700 mb-1.5">
                Acta de Divorcio <span class="text-red-600 font-semibold">(obligatorio)</span>
            </label>
            <input type="file" id="exclusion_doc_respaldo" name="documento_respaldo" accept=".pdf,.jpg,.jpeg,.png,.webp"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-zinc-700 file:mr-3 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-zinc-800 cursor-pointer">
        </div>

        <div>
            <label for="exclusion_exposicion_texto" class="block text-sm font-medium text-zinc-700 mb-1.5">
                Exposición de motivos <span class="text-red-600 font-semibold">(obligatorio)</span>
            </label>
            <textarea id="exclusion_exposicion_texto" name="exposicion_motivos" rows="3"
                placeholder="Describe detalladamente el motivo de la exclusión para la remisión a Caracas..."
                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-marca-500 focus:outline-none focus:ring-2 focus:ring-marca-500/20"></textarea>
        </div>

        <div>
            <label for="exclusion_doc_exposicion" class="block text-sm font-medium text-zinc-700 mb-1.5">
                Adjuntar Exposición de motivos firmada <span class="text-xs font-normal text-zinc-400">(opcional si se redacta arriba)</span>
            </label>
            <input type="file" id="exclusion_doc_exposicion" name="documento_exposicion" accept=".pdf,.jpg,.jpeg,.png,.webp"
                class="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-zinc-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 py-1.5 file:text-xs file:font-semibold file:text-zinc-800 hover:file:bg-slate-200 cursor-pointer">
        </div>
    </form>
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/hcm.js"></script>
@endpush
