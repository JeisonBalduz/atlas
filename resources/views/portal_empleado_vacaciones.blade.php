@extends('layouts.app')

@section('titulo', 'Mis Vacaciones | Mi Portal')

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
@php $res = $resumen_portal_vac ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 Negra (Bento Hero) --}}
    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="palmtree" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Mi Portal <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Mis Vacaciones</h1>
            <p class="text-sm text-slate-300">Consulta tu saldo de días hábiles, revisa tus períodos acumulados y solicita tus vacaciones.</p>
        </div>
    </div>
    </header>

    {{-- Sub-grid KPIs reactivas --}}
    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
                <i data-lucide="sun" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 text-white flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Disponibles</span>
                </div>
                <div class="mt-4">
                    <p id="kpi-portal-vac-disponibles" class="text-3xl font-bold text-white tabular-nums">{{ $res['dias_disponibles'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-marca-100">Días hábiles acumulados</p>
                </div>
            </div>
        </article>

        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
                <i data-lucide="check-circle-2" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Disfrutados</span>
                </div>
                <div class="mt-4">
                    <p id="kpi-portal-vac-disfrutados" class="text-3xl font-bold text-zinc-900 tabular-nums">{{ $res['dias_disfrutados'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-zinc-500">Total histórico disfrutado</p>
                </div>
            </div>
        </article>

        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
                <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Períodos Act.</span>
                </div>
                <div class="mt-4">
                    <p id="kpi-portal-vac-periodos" class="text-3xl font-bold text-zinc-900 tabular-nums">{{ $res['periodos_pendientes'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-zinc-500">Con saldo pendiente</p>
                </div>
            </div>
        </article>

        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
                <i data-lucide="calendar-clock" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Solicitudes</span>
                </div>
                <div class="mt-4">
                    <p id="kpi-portal-vac-solicitudes" class="text-3xl font-bold text-zinc-900 tabular-nums">{{ $res['total_solicitudes'] ?? 0 }}</p>
                    <p class="mt-1 text-xs text-zinc-500">En la vista filtrada</p>
                </div>
            </div>
        </article>
    </div>

    @if (!empty($error_portal))
        <div class="col-span-full rounded-2xl border border-red-200 bg-red-50 p-5 text-sm font-medium text-red-800">{{ $error_portal }}</div>
    @else
        {{-- Formulario de solicitud propia (mismo formulario que Vacaciones, sin opción de Gerencia) --}}
        <section class="col-span-full lg:col-span-4 self-start rounded-2xl bg-white shadow-atlas-card p-6">
            <header class="mb-5">
                <h2 class="text-lg font-semibold text-zinc-900">Nueva Solicitud</h2>
                <p class="text-sm text-zinc-500">Excluye automáticamente sábados, domingos y feriados INCES.</p>
            </header>

            <form id="form-portal-vacaciones" class="space-y-5" novalidate>
                @component('components.alerta_formulario') @endcomponent

                {{-- Tarjeta de saldo de días pendientes del empleado --}}
                <article id="tarjeta-saldo-portal-vacaciones" class="rounded-xl border border-sky-200 bg-sky-50 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-sky-800">Días pendientes acumulados</p>
                            <p id="saldo-dias-pendientes-portal" data-dias="{{ $res['dias_disponibles'] ?? 0 }}" class="mt-0.5 text-2xl font-bold text-sky-900">{{ $res['dias_disponibles'] ?? 0 }} días</p>
                        </div>
                        <div class="text-right text-xs text-sky-800">
                            <p id="saldo-periodos-activos-portal" class="font-medium">{{ $res['periodos_pendientes'] ?? 0 }} período(s) activo(s)</p>
                        </div>
                    </div>
                </article>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label
                            for="pv_fecha_inicio"
                            class="block text-sm font-medium text-zinc-900">
                            Fecha de inicio
                        </label>
                        <div class="relative">
                            <input
                                id="pv_fecha_inicio"
                                type="text"
                                placeholder="Fecha"
                                autocomplete="off"
                                required
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                            />
                            <input
                                type="hidden"
                                id="pv_fecha_inicio_iso"
                                name="fecha_inicio"
                                value=""
                            />
                        </div>
                        <p id="pv_fecha_inicio-error"
                           class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                           role="alert">
                        </p>
                    </div>

                    @component('components.input', [
                        'label' => 'Días a disfrutar',
                        'id' => 'pv_dias_solicitado',
                        'name' => 'dias_solicitado',
                        'type' => 'number',
                        'placeholder' => '1',
                        'required' => true,
                        'min' => '1',
                        'max' => ($res['dias_disponibles'] ?? 0) > 0 ? (string) $res['dias_disponibles'] : '0',
                    ]) @endcomponent
                </div>

                <div>
                    <div class="space-y-1.5">
                        <label
                            for="pv_fecha_final"
                            class="block text-sm font-medium text-zinc-900">
                            Fecha final último día hábil
                        </label>
                        <div class="relative">
                            <input
                                id="pv_fecha_final"
                                type="text"
                                placeholder="Fecha"
                                autocomplete="off"
                                readonly
                                required
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-3 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                            />
                            <input
                                type="hidden"
                                id="pv_fecha_final_iso"
                                name="fecha_final"
                                value=""
                            />
                        </div>
                        <p id="pv_fecha_final-error"
                           class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                           role="alert">
                        </p>
                    </div>
                    <p id="texto-reincorporacion-portal" class="hidden mt-1.5 text-xs font-medium text-zinc-500"></p>
                </div>

                <div class="atlas-dock-bottom">
                    <button
                    type="submit"
                    id="btn-enviar-portal-vacaciones"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    Registrar Solicitud
                </button>
                </div>
            </form>
</section>

        {{-- Períodos e historial --}}
        <div class="col-span-full lg:col-span-8 space-y-6">
            <section class="rounded-2xl bg-white shadow-atlas-card p-6">
                <header class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-zinc-900">Mis Períodos Vacacionales</h2>
                        <p class="text-xs text-zinc-500">Desglose por año, días correspondientes, disfrutados y pendientes.</p>
                    </div>
                </header>
                <div class="overflow-x-auto">
                    <table id="tabla-portal-periodos" class="w-full text-sm text-left">
                        <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-600 border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3">Período</th>
                                <th class="py-2.5 px-3 text-center">Correspondientes</th>
                                <th class="py-2.5 px-3 text-center">Disfrutados</th>
                                <th class="py-2.5 px-3 text-center">Pendientes</th>
                                <th class="py-2.5 px-3 text-center">Tipo</th>
                                <th class="py-2.5 px-3 text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-portal-periodos" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
</section>

            @component('components.contenedor_tabla', [
                'idTitulo' => 'titulo-portal-solicitudes',
                'icono' => 'palmtree',
                'titulo' => 'Historial de Mis Solicitudes',
                'subtitulo' => 'Filtra por estatus y rango de fechas.',
                'tablaId' => 'tabla-portal-vacaciones',
            ])
                @slot('acciones')
                    @component('components.dropdown_opciones', [
                        'id' => 'opciones-portal-vac',
                        'variante' => 'negro',
                    ])
                        <a href="/mi-portal/ausencias" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                            <i data-lucide="file-text" class="h-4 w-4 text-zinc-600"></i><span>Mis Permisos y Reposos</span>
                        </a>
                        <a href="/mi-portal/perfil" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                            <i data-lucide="user" class="h-4 w-4 text-zinc-600"></i><span>Mi Perfil</span>
                        </a>
                    @endcomponent
                @endslot

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
                    <div>
                        @component('components.select', [
                            'id' => 'filtro-pv-estatus',
                            'name' => 'filtro_pv_estatus',
                            'label' => 'Estatus',
                            'placeholder' => 'Todos los estatus',
                            'selected' => 'todos',
                            'options' => [
                                'todos' => 'Todos los estatus',
                                '1' => 'Pendiente',
                                '2' => 'Aprobado RRHH',
                                '4' => 'Aprobado Gerencia',
                                '0' => 'Terminado',
                                '3' => 'Negado RRHH',
                                '6' => 'Suspendido por reposo',
                            ],
                        ]) @endcomponent
                    </div>
                    <div class="space-y-1.5">
                        <label for="filtro-pv-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                        <div class="relative">
                            <input id="filtro-pv-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                            <input type="hidden" id="filtro-pv-inicio-iso" />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <label for="filtro-pv-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                        <div class="relative">
                            <input id="filtro-pv-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                            <input type="hidden" id="filtro-pv-fin-iso" />
                        </div>
                    </div>
                </div>

                <table id="tabla-portal-vacaciones" class="w-full text-sm text-left">
                    <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                        <tr>
                            <th>Inicio</th>
                            <th>Finalización</th>
                            <th class="text-center">Días</th>
                            <th class="text-center">Estatus</th>
                            <th class="text-center">Disfrute</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            @endcomponent
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script type="module" src="/js/portal_empleado_vacaciones.js"></script>
@endpush
