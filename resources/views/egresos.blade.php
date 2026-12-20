@extends('layouts.app')

@section('titulo', 'Egresos | Atlas')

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
@php $res = $resumen_egresos ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="user-minus" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Desvinculación <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Módulo de Egresos</h1>
            <p class="text-sm text-slate-300">Desactivación lógica garantizada. Flujo: Solicitud → Revisión Jefa RRHH → Aprobación Regional → Cierre / Caracas.</p>
        </div>
    </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total Egresos</span>
            </div>
            <p id="kpi-egr-total" class="mt-4 text-3xl font-bold">{{ $res['total'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
            <i data-lucide="clock" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">En Solicitud</span>
            </div>
            <p id="kpi-egr-solicitud" class="mt-4 text-3xl font-bold text-yellow-800">{{ $res['en_solicitud'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="clipboard-check" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Revisión / Gerencia</span>
            </div>
            <p id="kpi-egr-revision" class="mt-4 text-3xl font-bold text-sky-800">{{ ($res['en_revision'] ?? 0) + ($res['aprobacion_regional'] ?? 0) }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-red-600 text-white shadow-atlas-card">
            <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Cerrados Caracas</span>
            </div>
            <p id="kpi-egr-cerrados" class="mt-4 text-3xl font-bold text-red-800">{{ $res['cerrados'] ?? 0 }}</p>
        </div>
    </article>
    </div>

    <section class="col-span-full lg:col-span-4 self-start rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Registrar Solicitud de Egreso</h2>
            <p class="text-xs text-zinc-500">Los recaudos obligatorios se validan automáticamente según la categoría seleccionada.</p>
        </header>

        <form id="form-nuevo-egreso" enctype="multipart/form-data" class="space-y-4" novalidate>
            @component('components.alerta_formulario') @endcomponent
            @component('components.select', [
                'label' => 'Empleado',
                'id' => 'egr_empleado_id',
                'name' => 'empleado_id',
                'placeholder' => 'Buscar empleado activo...',
                'search' => true,
                'required' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => ['' => 'Seleccionar trabajador...'],
            ]) @endcomponent

            @component('components.select', [
                'label' => 'Categoría de egreso',
                'id' => 'egr_categoria',
                'name' => 'categoria_egreso',
                'required' => true,
                'options' => [
                    'JUBILACION' => 'Jubilación',
                    'PRESTACION_SERVICIOS' => 'Prestación de Servicios (Desvinculación)',
                    'PENSION' => 'Pensión (Vejez / Invalidez / Incapacidad)',
                    'FALLECIMIENTO' => 'Fallecimiento',
                ],
            ]) @endcomponent

            @component('components.select', [
                'label' => 'Subtipo',
                'id' => 'egr_subtipo',
                'name' => 'subtipo_egreso',
                'options' => ['' => 'Seleccionar subtipo...'],
            ]) @endcomponent

            @component('components.select', [
                'label' => 'Tipo legal (Catálogo BD)',
                'id' => 'egr_tipo_id',
                'name' => 'tpegreso_id',
                'required' => true,
                'options' => $tipos_egreso ?? [],
            ]) @endcomponent

            @component('components.input', [
                'label' => 'N° Resolución / Oficio',
                'id' => 'egr_resolucion',
                'name' => 'num_resolucion_egreso',
                'required' => true,
                'placeholder' => 'EGR-2026-001',
            ]) @endcomponent

            <div class="space-y-1.5">
                <label for="egr_fecha_notif" class="block text-sm font-medium text-zinc-900">Fecha de notificación</label>
                <div class="relative">
                    <input id="egr_fecha_notif" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="egr_fecha_notif_iso" name="fecha_notificacion" />
                </div>
            </div>

            <div id="egr-recaudos-dinamicos" class="hidden space-y-2.5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-3.5"></div>

            <div>
                <label for="egr_descripcion" class="block text-sm font-medium text-zinc-900 mb-1.5">Observaciones / Motivo</label>
                <textarea id="egr_descripcion" name="descripcion" rows="2" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm"></textarea>
            </div>

            @component('components.boton', [
                'tipo' => 'submit', 'id' => 'btn-guardar-egreso', 'variante' => 'negro',
                'texto' => 'Registrar Solicitud de Egreso', 'clasesExtra' => 'sm:w-full',
            ]) @endcomponent
        </form>
</section>

    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8',
        'idTitulo' => 'titulo-tabla-egresos',
        'icono' => 'user-x',
        'titulo' => 'Registro de Egresos <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Controla las etapas de validación y consulta el historial de cada trabajador.',
        'tablaId' => 'tabla-egresos',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', ['id' => 'opciones-egresos', 'variante' => 'negro'])
                <a href="/jubilados" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                    <i data-lucide="award" class="h-4 w-4 text-zinc-600"></i><span>Registro de Jubilados</span>
                </a>
                <a href="/movimientos/historial" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                    <i data-lucide="history" class="h-4 w-4 text-zinc-600"></i><span>Historial General</span>
                </a>
            @endcomponent
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            @component('components.select', [
                'id' => 'filtro-egr-cat', 'name' => 'categoria_egreso', 'label' => 'Categoría', 'selected' => 'todos',
                'options' => [
                    'todos' => 'Todas',
                    'JUBILACION' => 'Jubilación',
                    'PRESTACION_SERVICIOS' => 'Prest. Servicios',
                    'PENSION' => 'Pensión',
                    'FALLECIMIENTO' => 'Fallecimiento',
                ],
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-egr-flujo', 'name' => 'estatus_flujo', 'label' => 'Etapa', 'selected' => 'todos',
                'options' => [
                    'todos' => 'Todas',
                    'SOLICITUD' => 'Solicitud',
                    'REVISION_JEFA_RRHH' => 'Revisión Jefa RRHH',
                    'APROBACION_REGIONAL' => 'Aprobación Regional',
                    'CERRADO_ENVIADO_CARACAS' => 'Cerrado Caracas',
                    'RECHAZADO' => 'Rechazado',
                ],
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-egr-depto', 'name' => 'departamento_id', 'label' => 'Departamento', 'selected' => 'todos', 'search' => true,
                'options' => ['todos' => 'Todos'] + ($departamentos ?? []),
            ]) @endcomponent
            <div class="space-y-1.5">
                <label for="filtro-egr-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                <div class="relative">
                    <input id="filtro-egr-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-egr-inicio-iso" />
                </div>
            </div>
            <div class="space-y-1.5">
                <label for="filtro-egr-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                <div class="relative">
                    <input id="filtro-egr-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-egr-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-egresos" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Trabajador</th>
                    <th>Categoría / Tipo</th>
                    <th>Resolución</th>
                    <th class="text-center">Etapa Flujo</th>
                    <th>Fecha</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal avanzar etapa --}}
@component('components.modal', [
    'id' => 'modal-etapa-egreso',
    'titulo' => 'Actualizar Etapa de Egreso',
    'tamano' => 'md',
    'mostrarPie' => false,
])
    <form id="form-etapa-egreso" class="space-y-4" novalidate>
        @component('components.alerta_formulario') @endcomponent
        <input type="hidden" id="etapa_dtegreso_id" value="">
        <p id="etapa-info-empleado" class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-zinc-700"></p>
        <div class="space-y-1.5">
            <label for="etapa_nuevo_estatus" class="block text-sm font-medium text-zinc-900">Siguiente etapa</label>
            <select id="etapa_nuevo_estatus" name="estatus_flujo" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"></select>
        </div>
        <div>
            <label for="etapa_observacion" class="block text-sm font-medium text-zinc-900 mb-1.5">Observación / Justificación</label>
            <textarea id="etapa_observacion" name="observacion_etapa" rows="2" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm"></textarea>
        </div>
        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200">
            @component('components.boton', ['tipo' => 'button', 'id' => 'btn-cancelar-etapa', 'variante' => 'red', 'texto' => 'Cancelar']) @endcomponent
            @component('components.boton', ['tipo' => 'submit', 'id' => 'btn-confirmar-etapa', 'variante' => 'negro', 'texto' => 'Actualizar Etapa']) @endcomponent
        </div>
    </form>
@endcomponent

@component('components.modal', ['id' => 'modal-historial-movimientos', 'titulo' => 'Historial de Movimientos', 'tamano' => 'lg']) @endcomponent

<script nonce="{{ $csp_nonce ?? '' }}">
    window.ATLAS_SUBTIPOS_EGRESO = @json($subtipos_por_categoria ?? []);
</script>
@endsection

@push('scripts')
    <script type="module" src="/js/egresos.js"></script>
@endpush
