@extends('layouts.app')

@section('titulo', 'Marcar Asistencia | Atlas')

@section('main_class', 'ml-20 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php
    $tieneSalidaPendiente = (bool) ($estado_marcaje['tiene_salida_pendiente'] ?? false);
    $jornadaCompletadaHoy = (bool) ($estado_marcaje['jornada_completada_hoy'] ?? false);
    $enReposo = (bool) ($estado_marcaje['en_reposo'] ?? false);
    $accion = $tieneSalidaPendiente ? 'SALIDA' : 'ENTRADA';
    $ultimo = $estado_marcaje['ultimo_registro'] ?? null;
    $bloqueado = !empty($error_estado) || (!$tieneSalidaPendiente && ($enReposo || $jornadaCompletadaHoy));
@endphp

<div class="min-h-[calc(100vh-8rem)] flex items-center justify-center atlas-vista-entrada">
    <section class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col items-center text-center gap-6">

        {{-- [CABECERA_MARCAJE] Datos del trabajador autenticado y estado sólido --}}
        <header class="w-full space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center rounded-full bg-zinc-950 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white">
                    Asistencia <span class="ml-1 text-red-500">INCES</span>
                </span>
                <span
                    id="badge-estado-marcaje"
                    class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold {{ $tieneSalidaPendiente ? 'bg-yellow-400 text-zinc-900' : ($jornadaCompletadaHoy ? 'bg-green-600 text-white' : 'bg-zinc-700 text-white') }}"
                >
                    {{ $tieneSalidaPendiente ? 'En jornada' : ($jornadaCompletadaHoy ? 'Jornada completada hoy' : 'Fuera de jornada') }}
                </span>
            </div>

            <h1 id="marcaje-nombre-empleado" class="text-xl font-bold tracking-tight text-zinc-900 pt-2">
                {{ $estado_marcaje['nombre_completo'] ?? ($usuario->username ?? 'Trabajador') }}
            </h1>
            <p id="marcaje-cargo-empleado" class="text-xs text-zinc-500">
                @if (!empty($estado_marcaje))
                    {{ $estado_marcaje['cedula'] ?? '' }} · {{ $estado_marcaje['cargo'] ?? '' }}
                @else
                    Control personal de asistencia
                @endif
            </p>
        </header>

        {{-- [RELOJ_TIEMPO_REAL] Fecha y hora actual --}}
        <div class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
            <p id="marcaje-reloj-hora" class="text-2xl font-bold tracking-tight text-zinc-900">--:--:--</p>
            <p id="marcaje-reloj-fecha" class="text-xs text-zinc-500 capitalize">Cargando fecha...</p>
        </div>

        {{-- [ALERTA_BLOQUEO] Error de ficha o reposo médico activo --}}
        @if (!empty($error_estado))
            <div id="alerta-marcaje-bloqueo" role="alert" class="w-full rounded-xl bg-red-600 px-4 py-3 text-xs font-semibold text-white">
                {{ $error_estado }}
            </div>
        @else
            <div id="alerta-marcaje-bloqueo" role="alert" class="{{ $bloqueado ? '' : 'hidden' }} w-full rounded-xl {{ $enReposo ? 'bg-red-600 text-white' : 'bg-sky-600 text-white' }} px-4 py-3 text-xs font-semibold">
                @if ($enReposo && !empty($estado_marcaje['reposo']))
                    Posees un reposo médico vigente ({{ $estado_marcaje['reposo']['tipo_reposo'] ?? 'Reposo' }}) hasta el {{ $estado_marcaje['reposo']['fecha_fin'] ?? '' }}.
                @elseif ($jornadaCompletadaHoy)
                    Ya completaste tu jornada laboral de hoy. Podrás registrar una nueva entrada a partir de mañana.
                @endif
            </div>
        @endif

        {{-- [BOTON_UNICO_MARCAJE] Botón grande único: ENTRADA (verde sólido) o SALIDA (rojo sólido) --}}
        <div class="py-2">
            <button
                type="button"
                id="btn-marcar-asistencia-empleado"
                data-accion-actual="{{ $accion }}"
                {{ $bloqueado ? 'disabled' : '' }}
                class="flex h-48 w-48 sm:h-52 sm:w-52 flex-col items-center justify-center gap-2 rounded-full text-2xl font-extrabold tracking-wider text-white shadow-[0_20px_40px_rgba(0,0,0,0.15)] transition-all duration-200 hover:scale-[1.03] active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-offset-4 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100 cursor-pointer {{ $tieneSalidaPendiente ? 'bg-red-600 hover:bg-red-700 focus:ring-red-500' : 'bg-green-600 hover:bg-green-700 focus:ring-green-500' }}"
            >
                <i data-lucide="{{ $tieneSalidaPendiente ? 'log-out' : 'log-in' }}" class="h-10 w-10 shrink-0" aria-hidden="true"></i>
                <span id="texto-btn-marcaje">{{ $accion }}</span>
            </button>
        </div>

        {{-- [RESUMEN_ULTIMA_MARCA] Información del último marcaje registrado en BD --}}
        <footer id="resumen-ultima-marca" class="w-full border-t border-slate-200 pt-4 text-xs text-zinc-500">
            @if ($ultimo)
                @if ($tieneSalidaPendiente)
                    Entrada abierta el <strong class="text-zinc-900">{{ $ultimo['fecha_entrada'] }}</strong> a las <strong class="text-zinc-900">{{ $ultimo['hora_entrada_12h'] }}</strong>. Debes marcar salida para completar la jornada.
                @else
                    Última jornada: <strong class="text-zinc-900">{{ $ultimo['fecha_entrada'] }}</strong> ({{ $ultimo['hora_entrada_12h'] }} — {{ $ultimo['hora_salida_12h'] }}).
                @endif
            @else
                Sin registros previos de asistencia.
            @endif
        </footer>
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="/js/asistencia_empleado.js"></script>
@endpush
