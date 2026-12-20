@extends('layouts.app')

@section('titulo', 'Registro de Vacaciones')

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
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de vacaciones --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="palmtree" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Períodos y Disfrute Vacacional <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Registro de Vacaciones</h1>
            <p class="text-sm text-slate-300">Solicitud en días hábiles, control de saldo acumulado desde los períodos más antiguos e historial de aprobaciones</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Personal activo elegible (Dato 100% real de BD) --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="user-check" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Personal Elegible</span>
        </div>
        <div class="mt-4">
            <p id="resumen-vacaciones-elegibles" class="text-4xl font-bold tracking-tight text-white">{{ $total_empleados_activos ?? 0 }}</p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento Sky): Conteo real de solicitudes en BD --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="calendar-check-2" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Solicitudes en Sistema</span>
        </div>
        <div class="mt-4">
            <p id="resumen-vacaciones-aprobadas" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resumen_vacaciones['aprobadas'] ?? 0 }}</p>
            <p id="resumen-vacaciones-pendientes" class="mt-2 text-xs font-medium text-zinc-500">
                {{ $resumen_vacaciones['pendientes'] ?? 0 }} pendientes · {{ $resumen_vacaciones['suspendidas'] ?? 0 }} suspendidas / reposo
            </p>
        </div>
    </div>
    </article>

    {{-- Bloque 1: Formulario de nueva solicitud de vacaciones --}}
    <section class="self-start col-span-full lg:col-span-4 xl:col-span-4 rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Nueva Solicitud</h2>
            <p class="text-sm text-zinc-500">Excluye automáticamente sábados, domingos y feriados INCES.</p>
        </header>

        <form id="formulario-vacaciones" class="space-y-5" novalidate>
            @component('components.alerta_formulario')
            @endcomponent

            @component('components.select', [
                'label' => 'Empleado solicitante',
                'id' => 'empleado_id',
                'name' => 'empleado_id',
                'placeholder' => 'Buscar empleado por nombre o cédula...',
                'required' => true,
                'search' => true,
                'remoteUrl' => '/api/select/empleados',
                'options' => $empleados ?? [],
            ])
            @endcomponent

            {{-- Tarjeta de saldo de días pendientes del empleado --}}
            <article id="tarjeta-saldo-vacaciones" class="hidden rounded-xl border border-sky-200 bg-sky-50 p-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-sky-800">Días pendientes acumulados</p>
                        <p id="saldo-dias-pendientes" data-dias="0" class="mt-0.5 text-2xl font-bold text-sky-900">0 días</p>
                    </div>
                    <div class="text-right text-xs text-sky-800">
                        <p id="saldo-periodos-activos" class="font-medium"></p>
                    </div>
                </div>
            </article>

            {{-- Alerta de bloqueo por reposo médico activo --}}
            <article
                id="alerta-reposo-activo-vacaciones"
                role="alert"
                class="hidden rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-[0_15px_30px_rgba(0,0,0,0.05)]"
            >
                <div class="flex items-start gap-3">
                    <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0 text-red-600" aria-hidden="true"></i>
                    <div class="space-y-1">
                        <p class="font-semibold text-red-800">Solicitud bloqueada por reposo médico activo</p>
                        <p id="texto-alerta-reposo-vacaciones" class="text-xs leading-relaxed text-red-800"></p>
                    </div>
                </div>
            </article>

            {{-- Alerta de bloqueo por vacaciones vigentes en curso --}}
            <article
                id="alerta-vacacion-vigente"
                role="alert"
                class="hidden rounded-xl border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800 shadow-[0_15px_30px_rgba(0,0,0,0.05)]"
            >
                <div class="flex items-start gap-3">
                    <i data-lucide="calendar-off" class="mt-0.5 h-5 w-5 shrink-0 text-yellow-700" aria-hidden="true"></i>
                    <div class="space-y-1">
                        <p class="font-semibold text-yellow-800">Solicitud bloqueada por vacaciones en curso</p>
                        <p id="texto-alerta-vacacion-vigente" class="text-xs leading-relaxed text-yellow-800"></p>
                    </div>
                </div>
            </article>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label
                        for="fecha_inicio"
                        class="block text-sm font-medium text-zinc-900">
                        Fecha de inicio
                    </label>
                    <div class="relative">
                        <input
                            id="fecha_inicio"
                            type="text"
                            placeholder="Fecha"
                            autocomplete="off"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <input
                            type="hidden"
                            id="fecha_inicio_iso"
                            name="fecha_inicio"
                            value=""
                        />
                    </div>
                    <p id="fecha_inicio-error"
                       class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                       role="alert">
                    </p>
                </div>

                @component('components.input', [
                    'label' => 'Días a disfrutar',
                    'id' => 'dias_solicitado',
                    'name' => 'dias_solicitado',
                    'type' => 'number',
                    'placeholder' => '1',
                    'required' => true,
                ])
                @endcomponent
            </div>

            <div>
                <div class="space-y-1.5">
                    <label
                        for="fecha_final"
                        class="block text-sm font-medium text-zinc-900">
                        Fecha final último día hábil
                    </label>
                    <div class="relative">
                        <input
                            id="fecha_final"
                            type="text"
                            placeholder="Fecha"
                            autocomplete="off"
                            readonly
                            required
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-3 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <input
                            type="hidden"
                            id="fecha_final_iso"
                            name="fecha_final"
                            value=""
                        />
                    </div>
                    <p id="fecha_final-error"
                       class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                       role="alert">
                    </p>
                </div>
                <p id="texto-reincorporacion-vacaciones" class="hidden mt-1.5 text-xs font-medium text-zinc-500"></p>
            </div>

            {{-- Switch / checkbox de autorización gerencial --}}
            <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 cursor-pointer">
                <div>
                    <span class="block text-sm font-medium text-zinc-900">Requiere firma de Gerencia</span>
                    <span class="block text-xs text-zinc-500">Marca esta casilla si el solicitante pertenece a nivel gerencial.</span>
                </div>
                <input
                    type="checkbox"
                    id="gerencia"
                    name="gerencia"
                    class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-2 focus:ring-marca-500"
                />
            </label>

            <div class="atlas-dock-bottom">
                <button
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                Registrar Solicitud
            </button>
            </div>
        </form>
</section>

    {{-- Bloque 2: Tabla de solicitudes de vacaciones (DataTables 3.1.5) --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8 xl:col-span-8',
        'idTitulo' => 'titulo-tabla-vacaciones',
        'icono' => 'calendar-days',
        'titulo' => 'Solicitudes de Vacaciones <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Consulta el estatus de aprobación y el desglose de períodos descontados.',
    ])
        @slot('acciones')
            <div id="contenedor-dropdown-colectivas" class="relative z-40 w-full sm:w-auto">
                <button
                    type="button"
                    id="btn-dropdown-colectivas"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="sliders-horizontal" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Opciones</span>
                    <i data-lucide="chevron-down" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                </button>

                <div
                    id="menu-dropdown-colectivas"
                    role="menu"
                    class="hidden absolute right-0 mt-2 w-72 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-50"
                >
                    @if (!empty($info_colectivas['tiene_precarga_pendiente']))
                        <a
                            href="/vacaciones/colectivas/precarga"
                            id="btn-revisar-precarga-colectivas"
                            role="menuitem"
                            class="flex w-full items-center justify-between gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors border-b border-slate-100 mb-1 pb-2"
                        >
                            <span class="flex items-center gap-2.5">
                                <i data-lucide="clipboard-check" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                                <span>Revisar Precarga Colectiva</span>
                            </span>
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-xl bg-zinc-900 px-1.5 text-xs font-bold leading-none text-white">{{ $info_colectivas['total_precarga_pendiente'] ?? 0 }}</span>
                        </a>
                    @endif
                    <button
                        type="button"
                        id="opcion-vacaciones-colectivas"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="users" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                        <span>Colectivas</span>
                    </button>
                    <button
                        type="button"
                        id="opcion-vacaciones-semana-santa"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="sun" class="h-4 w-4 text-yellow-600 shrink-0" aria-hidden="true"></i>
                        <span>Semana Santa</span>
                    </button>
                    <a
                        href="/vacaciones/detalles"
                        id="opcion-detalles-vacaciones"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors border-t border-slate-100 mt-1 pt-2"
                    >
                        <i data-lucide="calendar-search" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                        <span>Detalles</span>
                    </a>
                    <button
                        type="button"
                        id="opcion-suspender-vacaciones"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-yellow-800 hover:bg-yellow-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="pause-circle" class="h-4 w-4 text-yellow-600 shrink-0" aria-hidden="true"></i>
                        <span>Suspender</span>
                    </button>
                </div>
            </div>
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mb-4">
            <div class="relative">
                <input
                    id="filtro-vac-fecha-inicio"
                    type="text"
                    placeholder="Fecha"
                    aria-label="Filtrar vacaciones desde fecha inicio"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-vac-fecha-inicio-iso" />
            </div>

            <div class="relative">
                <input
                    id="filtro-vac-fecha-fin"
                    type="text"
                    placeholder="Fecha"
                    aria-label="Filtrar vacaciones hasta fecha fin"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-vac-fecha-fin-iso" />
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-estatus-vacaciones',
                    'name' => 'filtro_estatus_vacaciones',
                    'placeholder' => 'Todos los estatus',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => [
                        'todos' => 'Todos los estatus',
                        'Pendiente' => 'Pendiente',
                        'Aprobada por Talento Humano' => 'Aprobada por Talento Humano',
                        'Negada por Talento Humano' => 'Negada por Talento Humano',
                        'Aprobada por Gerencia' => 'Aprobada por Gerencia',
                        'Negada por Gerencia' => 'Negada por Gerencia',
                        'Reposo' => 'Reposo',
                        'Suspendida' => 'Suspendida',
                        'Terminada' => 'Terminada',
                    ],
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-vacaciones" data-es-admin="{{ !empty($es_administrador) ? '1' : '0' }}" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Empleado</th>
                    <th>Cédula</th>
                    <th class="text-center">Días</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th class="text-center">Estatus</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal de desglose de períodos descontados e historial --}}
@component('components.modal_detalle', [
    'id' => 'modal-detalle-vacaciones',
    'titulo' => 'Detalle de solicitud de vacaciones',
    'subtitulo' => 'Desglose de períodos descontados e historial de movimientos.',
])
@endcomponent

{{-- Modal reutilizable para editar o suspender vacaciones --}}
@component('components.modal', [
    'id' => 'modal-accion-vacaciones',
    'titulo' => 'Gestionar solicitud de vacaciones',
    'subtitulo' => 'Actualiza o suspende el disfrute vacacional seleccionado.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar cambios',
    'varianteConfirmar' => 'green',
])
@endcomponent

{{-- Modal informativo y de configuración previa para Vacaciones Colectivas --}}
@component('components.modal', [
    'id' => 'modal-vacaciones-colectivas',
    'titulo' => 'Vacaciones Colectivas Anuales',
    'subtitulo' => 'Genera la precarga colectiva anual conforme al Contrato Colectivo INCES.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Generar precarga colectiva',
    'varianteConfirmar' => 'green',
])
    <form id="form-vacaciones-colectivas" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        <article class="rounded-xl border border-sky-200 bg-sky-50 p-4 space-y-1.5">
            <span id="colectivas-clausula" class="inline-flex items-center rounded-full bg-white border border-sky-200 px-2.5 py-0.5 text-xs font-semibold text-sky-900">
                {{ $info_colectivas['clausula'] }}
            </span>
            <p id="colectivas-descripcion" class="text-xs text-sky-900 leading-relaxed">
                {{ $info_colectivas['descripcion_clausula'] }}
            </p>
        </article>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-xs font-medium text-zinc-500">Trabajadores elegibles</p>
                <p id="colectivas-total-elegibles" class="mt-1 text-2xl font-bold text-zinc-900">{{ $info_colectivas['total_elegibles'] }}</p>
                <p class="text-[11px] text-zinc-500">Solo nómina activa sin jubilados ni inactivos</p>
            </article>

            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-xs font-medium text-zinc-500">Período anual</p>
                <p id="colectivas-anio" class="mt-1 text-2xl font-bold text-marca">{{ $info_colectivas['anio'] }}</p>
                <p class="text-[11px] text-zinc-500">Base contractual: 30 días/año</p>
            </article>
        </div>

        <div id="colectivas-alerta-bloqueo" class="hidden rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs font-medium text-red-800 space-y-2" role="alert">
            <p id="colectivas-mensaje-bloqueo"></p>
            <a id="colectivas-enlace-precarga" href="/vacaciones/colectivas/precarga" class="hidden items-center gap-1.5 font-semibold underline text-red-900">
                <span>Ir a la precarga colectiva pendiente</span>
                <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1.5">
                <label for="colectivas_fecha_inicio" class="block text-sm font-medium text-zinc-900">Fecha de inicio *</label>
                <div class="relative">
                    <input
                        id="colectivas_fecha_inicio"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
                    />
                    <input type="hidden" id="colectivas_fecha_inicio_iso" name="fecha_inicio" />
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="colectivas_fecha_fin" class="block text-sm font-medium text-zinc-900">Fecha fin (cálculo automático) *</label>
                <div class="relative">
                    <input
                        id="colectivas_fecha_fin"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        readonly
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-100 py-2.5 pl-3 pr-3 text-sm font-semibold text-zinc-700 outline-none cursor-not-allowed"
                    />
                    <input type="hidden" id="colectivas_fecha_fin_iso" name="fecha_fin" />
                </div>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="colectivas_dias" class="block text-sm font-medium text-zinc-900">
                Días a otorgar por vacaciones colectivas *
            </label>
            <input
                id="colectivas_dias"
                name="dias_colectivos"
                type="number"
                min="1"
                max="30"
                step="1"
                value="{{ $info_colectivas['dias_defecto'] ?? 17 }}"
                required
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
            />
            <p id="colectivas-resumen-remanente" class="text-xs font-medium text-zinc-500">
                De 30 días anuales, se descontarán <strong>17</strong> días colectivos y cada trabajador acumulará <strong>13</strong> días pendientes.
            </p>
        </div>
    </form>
@endcomponent

{{-- Modal informativo y de configuración para Semana Santa (1 a 3 días descontados al año) --}}
@component('components.modal', [
    'id' => 'modal-vacaciones-semana-santa',
    'titulo' => 'Vacaciones de Semana Santa',
    'subtitulo' => 'Descuenta de 1 a 3 días hábiles del período vacacional anual del personal activo.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Cargar Semana Santa',
    'varianteConfirmar' => 'green',
])
    <form id="form-vacaciones-semana-santa" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-xs font-medium text-zinc-500">Trabajadores elegibles</p>
                <p id="semana-santa-total-elegibles" class="mt-1 text-2xl font-bold text-zinc-900">{{ $info_semana_santa['total_elegibles'] }}</p>
                <p class="text-[11px] text-zinc-500">Solo nómina activa sin jubilados ni inactivos</p>
            </article>

            <article class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-xs font-medium text-zinc-500">Período anual</p>
                <p id="semana-santa-anio" class="mt-1 text-2xl font-bold text-marca">{{ $info_semana_santa['anio'] }}</p>
                <p class="text-[11px] text-zinc-500">Máximo permitido: 1 carga por año</p>
            </article>
        </div>

        <div id="semana-santa-alerta-bloqueo" class="hidden rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs font-medium text-red-800" role="alert">
            <p id="semana-santa-mensaje-bloqueo"></p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1.5">
                <label for="semana_santa_fecha_inicio" class="block text-sm font-medium text-zinc-900">Fecha de inicio *</label>
                <div class="relative">
                    <input
                        id="semana_santa_fecha_inicio"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
                    />
                    <input type="hidden" id="semana_santa_fecha_inicio_iso" name="fecha_inicio" />
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="semana_santa_fecha_fin" class="block text-sm font-medium text-zinc-900">Fecha fin *</label>
                <div class="relative">
                    <input
                        id="semana_santa_fecha_fin"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
                    />
                    <input type="hidden" id="semana_santa_fecha_fin_iso" name="fecha_fin" />
                </div>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="semana_santa_dias" class="block text-sm font-medium text-zinc-900">
                Días a descontar por Semana Santa *
            </label>
            <input
                id="semana_santa_dias"
                name="dias_semana_santa"
                type="number"
                min="1"
                max="3"
                step="1"
                placeholder="1"
                value="{{ $info_semana_santa['dias_defecto'] ?? 3 }}"
                required
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
            />
            <p id="semana-santa-resumen-dias" class="text-xs font-medium text-zinc-500">
                Valor permitido: entre <strong>1</strong> y <strong>3</strong> días (por defecto 3 días hábiles descontados del saldo vacacional).
            </p>
        </div>
    </form>
@endcomponent

{{-- Plantilla HTML reutilizable para editar una solicitud de vacaciones --}}
<template id="tpl-form-editar-vacaciones">
    <form id="form-editar-vacaciones" class="space-y-4" novalidate>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="edit-vac-inicio" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha de inicio *</label>
                <div class="relative">
                    <input
                        id="edit-vac-inicio"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="edit-vac-inicio-iso" name="fecha_inicio" />
                </div>
                <p id="edit-vac-inicio-error" class="hidden mt-1 text-xs font-medium text-red-600" role="alert"></p>
            </div>
            <div>
                <label for="edit-vac-dias" class="block text-sm font-medium text-zinc-900 mb-1.5">Días a disfrutar *</label>
                <input
                    id="edit-vac-dias"
                    name="dias_solicitados"
                    type="number"
                    min="1"
                    step="1"
                    inputmode="numeric"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
                <p id="edit-vac-dias-error" class="hidden mt-1 text-xs font-medium text-red-600" role="alert"></p>
            </div>
        </div>
        <div>
            <label for="edit-vac-fin" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha final último día hábil *</label>
            <input
                id="edit-vac-fin"
                type="text"
                placeholder="Fecha"
                readonly
                required
                class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-zinc-700 outline-none cursor-not-allowed"
            />
            <input type="hidden" id="edit-vac-fin-iso" name="fecha_final" />
            <p id="edit-vac-reincorporacion" class="hidden mt-1.5 text-xs font-medium text-zinc-500"></p>
        </div>
        <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 cursor-pointer">
            <span class="text-sm font-medium text-zinc-900">Requiere firma de Gerencia</span>
            <input type="checkbox" name="gerencia" class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
        </label>
    </form>
</template>

{{-- Plantilla HTML reutilizable para suspender una solicitud de vacaciones --}}
<template id="tpl-form-suspender-vacaciones">
    <form id="form-suspender-vacaciones" class="space-y-4" novalidate>
        <div data-slot-alerta-suspender></div>
        <div>
            <label for="susp-fecha-corte" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha hasta donde disfrutó</label>
            <div class="relative">
                <input
                    id="susp-fecha-corte"
                    type="text"
                    placeholder="Fecha"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
                <input type="hidden" id="susp-fecha-corte-iso" name="fecha_corte" />
            </div>
            <p id="susp-fecha-corte-error" class="mt-1 text-xs text-red-600 hidden"></p>
            <p data-susp-rango-ayuda class="mt-1 text-xs text-zinc-500"></p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="susp-dias-disfrutados" class="block text-sm font-medium text-zinc-900 mb-1.5">Días disfrutados</label>
                <input
                    id="susp-dias-disfrutados"
                    name="dias_disfrutados"
                    type="text"
                    readonly
                    value="0"
                    class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-zinc-700 cursor-not-allowed outline-none"
                />
            </div>
            <div>
                <label for="susp-dias-reintegrar" class="block text-sm font-medium text-zinc-900 mb-1.5">Días a reintegrar</label>
                <input
                    id="susp-dias-reintegrar"
                    name="dias_reintegrar"
                    type="text"
                    readonly
                    class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-green-800 cursor-not-allowed outline-none"
                />
            </div>
        </div>
        <div>
            <label for="susp-observacion" class="block text-sm font-medium text-zinc-900 mb-1.5">Motivo de suspensión</label>
            <input
                id="susp-observacion"
                name="observacion"
                type="text"
                maxlength="200"
                placeholder="Motivo de la suspensión"
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
            />
        </div>
    </form>
</template>

{{-- Plantilla HTML para seleccionar y suspender vacaciones desde el menú global Opciones --}}
<template id="tpl-form-suspender-vacaciones-global">
    <form id="form-suspender-vacaciones-global" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        <div id="susp-global-slot-select"></div>

        <div id="susp-global-estado-vacio" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4 text-center text-xs text-zinc-500">
            No existen solicitudes de vacaciones activas o pendientes disponibles para suspender.
        </div>

        <div id="susp-global-detalle-campos" class="hidden space-y-4">
            <div data-slot-alerta-suspender></div>
            <div>
                <label for="susp-global-fecha-corte" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha hasta donde disfrutó</label>
                <div class="relative">
                    <input
                        id="susp-global-fecha-corte"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="susp-global-fecha-corte-iso" name="fecha_corte" />
                </div>
                <p id="susp-global-fecha-corte-error" class="mt-1 text-xs text-red-600 hidden"></p>
                <p data-susp-rango-ayuda class="mt-1 text-xs text-zinc-500"></p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="susp-global-dias-disfrutados" class="block text-sm font-medium text-zinc-900 mb-1.5">Días disfrutados</label>
                    <input
                        id="susp-global-dias-disfrutados"
                        name="dias_disfrutados"
                        type="text"
                        readonly
                        value="0"
                        class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-zinc-700 cursor-not-allowed outline-none"
                    />
                </div>
                <div>
                    <label for="susp-global-dias-reintegrar" class="block text-sm font-medium text-zinc-900 mb-1.5">Días a reintegrar</label>
                    <input
                        id="susp-global-dias-reintegrar"
                        name="dias_reintegrar"
                        type="text"
                        readonly
                        class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-green-800 cursor-not-allowed outline-none"
                    />
                </div>
            </div>
            <div>
                <label for="susp-global-observacion" class="block text-sm font-medium text-zinc-900 mb-1.5">Motivo de suspensión</label>
                <input
                    id="susp-global-observacion"
                    name="observacion"
                    type="text"
                    maxlength="200"
                    placeholder="Motivo de la suspensión"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
            </div>
        </div>
    </form>
</template>
@include('components.templates.detalle_vacaciones')
@endsection

@push('scripts')
    <script type="module" src="/js/registro_vacaciones.js"></script>
@endpush
