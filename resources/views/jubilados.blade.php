@extends('layouts.app')

@section('titulo', 'Registro de Jubilados | Atlas')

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
@php $res = $resumen_jubilados ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="award" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Talento Humano <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Registro de Jubilados</h1>
            <p class="text-sm text-slate-300">Reglamentaria (55/15 M · 60/25 H · 35 años), Especial, Reconvención Laboral y control de Fe de Vida.</p>
        </div>
    </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
                <i data-lucide="award" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 text-white flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total Jubilados</span>
                </div>
                <p id="kpi-jub-total" class="mt-4 text-3xl font-bold text-white tabular-nums">{{ $res['total'] ?? 0 }}</p>
            </div>
        </article>
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
                <i data-lucide="shield-check" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Reglamentaria</span>
                </div>
                <p id="kpi-jub-reg" class="mt-4 text-3xl font-bold text-green-800 tabular-nums">{{ $res['reglamentaria'] ?? 0 }}</p>
            </div>
        </article>
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
                <i data-lucide="file-badge" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Especial / Recon.</span>
                </div>
                <p id="kpi-jub-esp" class="mt-4 text-3xl font-bold text-zinc-900 tabular-nums">{{ ($res['especial'] ?? 0) + ($res['reconvencion'] ?? 0) }}</p>
            </div>
        </article>
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-red-600 text-white shadow-atlas-card">
                <i data-lucide="alert-circle" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Fe de Vida Pend.</span>
                </div>
                <p id="kpi-jub-fevida" class="mt-4 text-3xl font-bold text-red-800 tabular-nums">{{ $res['fe_vida_pendiente'] ?? 0 }}</p>
            </div>
        </article>
    </div>

    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-jubilados',
        'icono' => 'award',
        'titulo' => 'Padrón de Jubilados <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Consulta por modalidad de jubilación, vigencia de Fe de Vida y rango de fechas.',
        'tablaId' => 'tabla-jubilados',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-jubilados',
                'variante' => 'negro',
            ])
                <button type="button" id="btn-abrir-modal-jubilado" role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 cursor-pointer">
                    <i data-lucide="plus-circle" class="h-4 w-4 text-marca"></i><span>Nuevo Registro de Jubilado</span>
                </button>
                <a href="/egresos" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                    <i data-lucide="user-minus" class="h-4 w-4 text-zinc-600"></i><span>Ir a Egresos</span>
                </a>
                <a href="/movimientos/historial" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                    <i data-lucide="history" class="h-4 w-4 text-zinc-600"></i><span>Historial de Movimientos</span>
                </a>
            @endcomponent
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-jub-tipo',
                    'name' => 'tipo_jubilacion',
                    'label' => 'Tipo',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los tipos',
                        'REGLAMENTARIA' => 'Reglamentaria',
                        'ESPECIAL' => 'Especial',
                        'RECONVENCION_LABORAL' => 'Reconvención Laboral',
                    ],
                ]) @endcomponent
            </div>
            <div>
                @component('components.select', [
                    'id' => 'filtro-jub-fevida',
                    'name' => 'fe_vida_vigente',
                    'label' => 'Fe de Vida',
                    'selected' => 'todos',
                    'options' => ['todos' => 'Todas', '1' => 'Vigente', '0' => 'Pendiente / Vencida'],
                ]) @endcomponent
            </div>
            <div>
                @component('components.select', [
                    'id' => 'filtro-jub-estatus',
                    'name' => 'estatus',
                    'label' => 'Estatus',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos',
                        'EN_TRAMITE' => 'En trámite',
                        'ACTIVO' => 'Activo',
                        'SUSPENDIDO_FE_VIDA' => 'Suspendido Fe de Vida',
                        'FALLECIDO' => 'Fallecido',
                    ],
                ]) @endcomponent
            </div>
            <div class="space-y-1.5">
                <label for="filtro-jub-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                <div class="relative">
                    <input id="filtro-jub-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                    <input type="hidden" id="filtro-jub-inicio-iso" />
                </div>
            </div>
            <div class="space-y-1.5">
                <label for="filtro-jub-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                <div class="relative">
                    <input id="filtro-jub-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                    <input type="hidden" id="filtro-jub-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-jubilados" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Trabajador</th>
                    <th class="text-center">Modalidad</th>
                    <th class="text-center">Edad / Servicio</th>
                    <th>F. Jubilación</th>
                    <th class="text-center">Fe de Vida</th>
                    <th class="text-center">Estatus</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal Registro / Edición Base de Jubilado --}}
@component('components.modal', [
    'id' => 'modal-registrar-jubilado',
    'titulo' => 'Registrar Jubilado INCES',
    'subtitulo' => 'Evaluación automática según reglas reglamentarias, especiales o reconvención laboral y control de Fe de Vida.',
    'tamano' => 'lg',
    'mostrarPie' => false,
])
    <form id="form-jubilado" enctype="multipart/form-data" class="space-y-5" novalidate>
        @component('components.alerta_formulario') @endcomponent

        @component('components.select', [
            'label' => 'Empleado',
            'id' => 'jub_empleado_id',
            'name' => 'empleado_id',
            'placeholder' => 'Buscar por nombre o cédula...',
            'search' => true,
            'required' => true,
            'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
            'options' => ['' => 'Seleccionar trabajador...'],
        ]) @endcomponent

        <div id="jub-panel-evaluacion" class="hidden rounded-2xl border border-sky-200 bg-sky-50 p-4 text-xs text-sky-900 space-y-1">
            <p class="font-bold uppercase tracking-wider">Evaluación de Elegibilidad INCES</p>
            <p id="jub-eval-detalle">—</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @component('components.select', [
                'label' => 'Tipo de jubilación',
                'id' => 'jub_tipo',
                'name' => 'tipo_jubilacion',
                'required' => true,
                'options' => [
                    'REGLAMENTARIA' => 'Reglamentaria (55/15 M · 60/25 H · 35 años)',
                    'ESPECIAL' => 'Especial (Gerencia General)',
                    'RECONVENCION_LABORAL' => 'Reconvención Laboral',
                ],
            ]) @endcomponent

            <div id="jub-wrap-subtipo" class="hidden">
                @component('components.select', [
                    'label' => 'Subtipo Especial',
                    'id' => 'jub_subtipo',
                    'name' => 'subtipo_especial',
                    'options' => [
                        'COMPENSACION_EDAD' => 'Compensación edad por servicio',
                        'SALUD_INCAPACIDAD' => 'Salud / Incapacidad',
                        'MERITO' => 'Mérito institucional',
                    ],
                ]) @endcomponent
            </div>

            <div class="space-y-1.5">
                <label for="jub_fecha" class="block text-sm font-medium text-zinc-900">Fecha de jubilación</label>
                <div class="relative">
                    <input id="jub_fecha" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                    <input type="hidden" id="jub_fecha_iso" name="fecha_jubilacion" />
                </div>
            </div>

            @component('components.input', [
                'label' => 'N° Resolución',
                'id' => 'jub_resolucion',
                'name' => 'numero_resolucion',
                'placeholder' => 'RES-2026-001',
            ]) @endcomponent
        </div>

        <label id="jub-wrap-aprob-gerencia" class="hidden flex items-center gap-2.5 rounded-xl border border-yellow-200 bg-yellow-50 px-3.5 py-2.5 text-xs font-medium text-yellow-900 cursor-pointer">
            <input type="checkbox" name="aprobacion_gerencia_general" value="1" class="h-4 w-4 rounded border-yellow-400">
            <span>Cuenta con aprobación de Gerencia General (requerido para Jubilación Especial)</span>
        </label>

        {{-- Bloque dinámico de recaudos según modalidad --}}
        <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
            <legend class="px-2 text-xs font-bold uppercase tracking-wider text-zinc-600">Recaudos de Jubilación (Expediente)</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="jub-recaudos-base">
                @component('components.file', ['label' => 'Cédula de Identidad', 'id' => 'jub_doc_cedula', 'name' => 'doc_cedula']) @endcomponent
                @component('components.file', ['label' => 'Partida de Nacimiento', 'id' => 'jub_doc_partida', 'name' => 'doc_partida']) @endcomponent
                @component('components.file', ['label' => 'Carta de Solicitud', 'id' => 'jub_doc_carta', 'name' => 'doc_carta_solicitud']) @endcomponent
                @component('components.file', ['label' => 'Última Constancia de Trabajo INCES', 'id' => 'jub_doc_constancia', 'name' => 'doc_constancia_trabajo']) @endcomponent
            </div>
            <div id="jub-recaudos-salud" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200">
                @component('components.file', ['label' => 'Informe Médico IVSS / Sanidad Pública', 'id' => 'jub_doc_ivss', 'name' => 'doc_informe_ivss']) @endcomponent
            </div>
            <div id="jub-recaudos-reconvencion" class="hidden grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-200">
                @component('components.file', ['label' => 'Cómputo de Años de Servicio', 'id' => 'jub_doc_computo', 'name' => 'doc_computo_servicio']) @endcomponent
                @component('components.file', ['label' => 'Informe Perfil Técnico / Eval.', 'id' => 'jub_doc_perfil', 'name' => 'doc_perfil_tecnico']) @endcomponent
                @component('components.file', ['label' => 'Acta de Aceptación del Trabajador', 'id' => 'jub_doc_acta', 'name' => 'doc_acta_aceptacion']) @endcomponent
            </div>
        </fieldset>

        {{-- Bloque Control de Fe de Vida --}}
        <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
            <legend class="px-2 text-xs font-bold uppercase tracking-wider text-zinc-600">Control de Fe de Vida</legend>
            <div class="flex flex-wrap gap-4">
                <label class="flex items-center gap-2 text-xs font-medium text-zinc-800 cursor-pointer">
                    <input type="checkbox" name="fe_vida_vigente" value="1" class="h-4 w-4 rounded border-slate-300">
                    <span>Fe de Vida vigente</span>
                </label>
                <label class="flex items-center gap-2 text-xs font-medium text-zinc-800 cursor-pointer">
                    <input type="checkbox" id="jub_reside_exterior" name="reside_exterior" value="1" class="h-4 w-4 rounded border-slate-300">
                    <span>Reside fuera del país</span>
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @component('components.file', ['label' => 'Planilla de Fe de Vida', 'id' => 'jub_doc_fevida', 'name' => 'doc_planilla_fe_vida']) @endcomponent
                @component('components.file', ['label' => 'RIF Actualizado', 'id' => 'jub_doc_rif', 'name' => 'doc_rif']) @endcomponent
            </div>
            <div id="jub-wrap-exterior" class="hidden space-y-3 pt-2 border-t border-slate-200">
                @component('components.input', ['label' => 'País de residencia', 'id' => 'jub_pais_exterior', 'name' => 'pais_residencia', 'placeholder' => 'Ej. Colombia / España']) @endcomponent
                @component('components.file', ['label' => 'Exposición de motivos (Residencia en el exterior)', 'id' => 'jub_doc_exterior', 'name' => 'doc_exposicion_exterior']) @endcomponent
            </div>
        </fieldset>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200">
            @component('components.boton', ['tipo' => 'button', 'id' => 'btn-cancelar-jub', 'variante' => 'red', 'texto' => 'Cancelar']) @endcomponent
            @component('components.boton', ['tipo' => 'submit', 'id' => 'btn-guardar-jub', 'variante' => 'negro', 'texto' => 'Guardar Registro']) @endcomponent
        </div>
    </form>
@endcomponent

@component('components.modal', ['id' => 'modal-historial-movimientos', 'titulo' => 'Historial de Movimientos', 'tamano' => 'lg']) @endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/jubilados.js"></script>
@endpush
