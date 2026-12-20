@extends('layouts.app')

@section('titulo', 'Control de Asistencia')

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

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de asistencia --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="calendar-check-2" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Jornada Laboral <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Control de Asistencia</h1>
            <p class="text-sm text-slate-300">Marcaje diario de entrada y salida con verificación en tiempo real de reposos médicos vigentes</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Presentes en la fecha seleccionada --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="user-check" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Presentes del Día</span>
        </div>
        <div class="mt-4">
            <p id="resumen-asistencia-presentes" class="text-4xl font-bold tracking-tight text-white">{{ $resumen_asistencia['presentes_hoy'] ?? 0 }}</p>
            <p id="resumen-asistencia-jornada" class="mt-2 text-xs font-medium text-marca-100">
                {{ $resumen_asistencia['en_jornada_hoy'] ?? 0 }} en jornada · {{ $resumen_asistencia['cerradas_hoy'] ?? 0 }} salidas marcadas
            </p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca): Personal en reposo médico hoy --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
            <i data-lucide="stethoscope" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">En Reposo Médico</span>
        </div>
        <div class="mt-4">
            <p id="resumen-asistencia-reposos" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resumen_asistencia['en_reposo_hoy'] ?? 0 }}</p>
            <p id="resumen-asistencia-nomina" class="mt-2 text-xs font-medium text-zinc-500">
                Bloqueados para marcar entrada · {{ $resumen_asistencia['nomina_activa'] ?? 0 }} activos en nómina
            </p>
        </div>
    </div>
    </article>

    {{-- Bloque 1: Formulario de marcaje Entrada / Salida --}}
    <section class="col-span-full lg:col-span-5 xl:col-span-4 self-start h-fit rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Registrar Entrada o Salida</h2>
            <p class="text-sm text-zinc-500">Selecciona al trabajador activo para registrar su movimiento.</p>
        </header>

        <form id="formulario-asistencia" class="space-y-5" novalidate>
            @component('components.alerta_formulario')
            @endcomponent

            @component('components.select', [
                'label' => 'Trabajador',
                'id' => 'empleado_id',
                'name' => 'empleado_id',
                'placeholder' => 'Buscar empleado por nombre o cédula...',
                'required' => true,
                'search' => true,
                'remoteUrl' => '/api/select/empleados',
                'options' => [],
            ])
            @endcomponent

            {{-- Tarjeta de estado en vivo del trabajador (disponibilidad o reposo médico activo) --}}
            <article id="tarjeta-estado-empleado-asistencia" class="hidden rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span id="asis-emp-nombre" class="text-sm font-bold text-zinc-900"></span>
                    <span id="asis-emp-badge"></span>
                </div>
                <p id="asis-emp-meta" class="text-zinc-600"></p>
                <p id="asis-emp-aviso" class="font-medium"></p>
            </article>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @php
                    $fechaJornadaIso = (string) ($fecha_actual ?? date('Y-m-d'));
                    $fechaJornadaDt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($fechaJornadaIso, 0, 10));
                    $fechaJornadaVisual = $fechaJornadaDt ? $fechaJornadaDt->format('d-m-Y') : date('d-m-Y');
                @endphp
                <div class="space-y-1.5">
                    <label
                        for="fecha_asistencia"
                        class="block text-sm font-medium text-zinc-900">
                        Fecha de jornada
                    </label>
                    <div class="relative">
                        <input
                            id="fecha_asistencia"
                            type="text"
                            value="{{ $fechaJornadaVisual }}"
                            placeholder="Fecha"
                            autocomplete="off"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <input
                            type="hidden"
                            id="fecha_asistencia_iso"
                            name="fecha"
                            value="{{ $fechaJornadaIso }}"
                        />
                    </div>
                    <p id="fecha_asistencia-error"
                       class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                       role="alert">
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label for="hora_asistencia_hora" class="block text-sm font-medium text-zinc-900">
                        Hora (12h AM / PM) *
                    </label>
                    <div class="grid grid-cols-3 gap-2">
                        <input
                            id="hora_asistencia_hora"
                            type="number"
                            min="1"
                            max="12"
                            step="1"
                            value="{{ date('h') }}"
                            aria-label="Hora en formato 12 horas"
                            placeholder="08"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-2.5 text-center text-sm font-medium text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <input
                            id="hora_asistencia_minuto"
                            type="number"
                            min="0"
                            max="59"
                            step="1"
                            value="{{ date('i') }}"
                            aria-label="Minutos"
                            placeholder="00"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-2.5 text-center text-sm font-medium text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <div>
                            @component('components.select', [
                                'id' => 'hora_asistencia_periodo',
                                'name' => 'hora_periodo',
                                'selected' => date('A'),
                                'options' => [
                                    'AM' => 'AM',
                                    'PM' => 'PM',
                                ],
                            ])
                            @endcomponent
                        </div>
                    </div>
                    <input type="hidden" id="hora_asistencia" name="hora" value="{{ date('H:i:s') }}" />
                </div>
            </div>

            @component('components.select', [
                'label' => 'Turno laboral',
                'id' => 'turno',
                'name' => 'turno',
                'selected' => 'Diurno',
                'options' => [
                    'Diurno' => 'Diurno de 7:30 a.m. a 4:00 p.m.',
                    'Mañana' => 'Mañana',
                    'Tarde' => 'Tarde',
                    'Especial' => 'Especial / Guardia',
                ],
            ])
            @endcomponent

            {{-- 2 Botones claros: Entrada y Salida --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <button
                    type="button"
                    id="btn-marcar-entrada"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
                >
                    Entrada
                </button>

                <button
                    type="button"
                    id="btn-marcar-salida"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
                >
                    Salida
                </button>
            </div>
        </form>
</section>

    {{-- Bloque 2: Tabla de asistencias registradas (DataTables 3.1.5) --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-7 xl:col-span-8',
        'idTitulo' => 'titulo-tabla-asistencia',
        'icono' => 'clipboard-list',
        'titulo' => 'Registros de Asistencia <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Consulta las entradas y salidas registradas en la base de datos.',
    ])
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-2.5 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-asistencia-departamento',
                    'name' => 'filtro_asistencia_departamento',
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
                    'id' => 'filtro-asistencia-turno',
                    'name' => 'filtro_asistencia_turno',
                    'label' => 'Turno',
                    'placeholder' => 'Todos los turnos',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los turnos',
                        'Diurno' => 'Diurno',
                        'Mañana' => 'Mañana',
                        'Tarde' => 'Tarde',
                        'Especial' => 'Especial / Guardia',
                    ],
                ])
                @endcomponent
            </div>

            <div class="space-y-1.5">
                <label for="filtro-asistencia-fecha-inicio" class="block text-sm font-medium text-zinc-900">Fecha inicio</label>
                <div class="relative">
                    <input
                        id="filtro-asistencia-fecha-inicio"
                        type="text"
                        placeholder="Fecha"
                        aria-label="Filtrar asistencia desde fecha inicio"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-asistencia-fecha-inicio-iso" />
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="filtro-asistencia-fecha-fin" class="block text-sm font-medium text-zinc-900">Fecha fin</label>
                <div class="relative">
                    <input
                        id="filtro-asistencia-fecha-fin"
                        type="text"
                        placeholder="Fecha"
                        aria-label="Filtrar asistencia hasta fecha fin"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-asistencia-fecha-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-asistencia" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Cédula</th>
                    <th>Trabajador</th>
                    <th>Departamento</th>
                    <th class="text-center">Turno</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th class="text-center">Estado</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal de detalle de asistencia --}}
@component('components.modal_detalle', [
    'id' => 'modal-detalle-asistencia',
    'titulo' => 'Detalle de jornada laboral',
    'subtitulo' => 'Información registrada en el control de asistencia.',
    'tamano' => 'lg',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/registro_asistencia.js"></script>
@endpush
