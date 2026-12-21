@extends('layouts.app')

@section('titulo', 'Panel Principal')

@push('styles')
    {{-- ApexCharts --}}
    <script defer src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('main_class', 'flex-1 h-screen overflow-y-auto')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php
    $metricasInicio = $metricas ?? [];
    $activosLista = array_values(array_filter($usuarios_activos ?? [], static fn ($item) => !empty($item['activo'])));
@endphp

{{-- BENTO GRID EDITORIAL 12 COLUMNAS (RADIOS EQUILIBRADOS + ICONOS EN TODAS LAS CARDS) --}}
<div class="w-full max-w-none grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-5">
    {{-- CABECERA LIMPIA Y FORMAL --}}
    <header class="col-span-full pt-1 pb-1">
        <h1 data-animar-texto class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-zinc-900">Panel Principal</h1>
        <p data-animar-texto class="mt-1 text-sm font-medium text-zinc-500">
            Bienvenido, {{ $usuario->username ?? 'Usuario' }} · Resumen ejecutivo de gestión institucional
        </p>
    </header>

    {{-- FILA 1: BIENVENIDA ESCULPIDA (8 cols) + NÓMINA ACTIVA ESCULPIDA (4 cols) --}}
    <div id="welcome-card" class="atlas-bento-card col-span-full lg:col-span-8 relative min-h-56">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-grafito-950 shadow-atlas overflow-hidden">
            <div id="welcome-gradient" class="absolute inset-0 bg-grafito-950"></div>
            <img id="welcome-img"
                src="/assets/img/inicio__inces.webp"
                alt=""
                aria-hidden="true"
                decoding="async"
                class="hidden sm:block absolute right-0 top-0 w-[46%] h-full object-cover opacity-[0.18] pointer-events-none" />
            <div class="hidden sm:block absolute right-0 top-0 w-[50%] h-full bg-linear-to-r from-grafito-950 via-grafito-950/75 to-transparent pointer-events-none"></div>
        </div>

        <a href="/empleado/registros"
            title="Ver empleados"
            aria-label="Ir a empleados"
            class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card transition-[transform,background-color,color] duration-150 hover:bg-marca hover:text-white active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
            <i data-lucide="arrow-up-right" class="w-5 h-5" aria-hidden="true"></i>
        </a>

        <div class="relative z-10 flex flex-col justify-between h-full p-6 sm:p-8 pr-14 sm:pr-16 max-w-2xl">
            <div>
                <span class="inline-flex w-fit items-center rounded-md bg-white/12 px-3 py-1 mb-4 text-[11px] font-semibold uppercase tracking-wider leading-none text-white">
                    <span>Talento Humano <span class="font-bold text-red-500">INCES</span></span>
                </span>
                <h2 id="welcome-title" data-animar-texto class="font-display mb-2.5 text-2xl sm:text-3xl font-bold tracking-tight text-white">
                    Bienvenido al entorno Atlas, {{ $usuario->username ?? 'Usuario' }}
                </h2>
                <p id="welcome-text" class="text-sm font-normal leading-relaxed text-slate-300 max-w-xl">
                    Es un excelente día para impulsar, cuidar y acompañar a tu equipo, construyendo un entorno de bienestar
                    donde cada persona se sienta valorada y tenga el apoyo necesario para crecer.
                </p>
            </div>
        </div>
    </div>

    {{-- NÓMINA ACTIVA TOTAL (4 cols — Color Marca #052659 con icono circular en recorte) --}}
    <div class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-4 relative min-h-56">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas overflow-hidden">
            <div class="absolute bottom-0 right-0 w-40 h-40 translate-y-1/3 translate-x-1/4 rounded-full bg-[radial-gradient(circle,rgba(255,255,255,0.16),transparent_70%)] pointer-events-none"></div>
        </div>

        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="users" class="w-5 h-5" aria-hidden="true"></i>
        </div>

        <div class="relative z-10 flex flex-col justify-between h-full p-6 sm:p-7 text-white">
            <span class="inline-flex w-fit items-center rounded-md bg-white/12 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider leading-none text-white">
                Personal activo
            </span>
            <div class="mt-6">
                <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-marca-200">Nómina Activa Total</p>
                <h3 id="metrica-nomina-activa" data-kpi-animado class="font-display text-4xl sm:text-5xl font-bold tracking-tight text-white tabular-nums">{{ $metricasInicio['nomina_activa'] ?? 0 }}</h3>
            </div>
        </div>
    </div>

    {{-- FILA 2: CARD UNIFICADA DE 6 INDICADORES OPERATIVOS (6 cols) + GRÁFICO ARCHIVOS (6 cols) --}}
    <section class="atlas-bento-card col-span-full lg:col-span-6 rounded-2xl bg-white p-5 sm:p-6 shadow-atlas-card flex flex-col justify-between">
        <div class="flex items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-display text-base sm:text-lg font-bold tracking-tight text-zinc-900">Resumen Operativo</h3>
                <p class="text-xs text-zinc-500">Indicadores clave de gestión de personal</p>
            </div>
            <span class="inline-flex items-center rounded-md bg-marca px-2.5 py-1 text-xs font-semibold text-white shrink-0">6 módulos</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <div class="group rounded-xl bg-slate-50/80 p-4 transition-colors duration-150 hover:bg-marca-50/70 flex flex-col justify-between min-h-28">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-white text-marca shadow-xs">
                        <i data-lucide="palmtree" class="w-4 h-4"></i>
                    </span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-zinc-300 transition-colors duration-150 group-hover:text-marca"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider uppercase text-zinc-500">Vacaciones</p>
                    <h4 id="metrica-vacaciones" data-kpi-animado class="font-display text-2xl sm:text-3xl font-bold text-zinc-900 tabular-nums mt-0.5">{{ $metricasInicio['vacaciones'] ?? 0 }}</h4>
                </div>
            </div>

            <div class="group rounded-xl bg-slate-50/80 p-4 transition-colors duration-150 hover:bg-marca-50/70 flex flex-col justify-between min-h-28">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-white text-marca shadow-xs">
                        <i data-lucide="clock" class="w-4 h-4"></i>
                    </span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-zinc-300 transition-colors duration-150 group-hover:text-marca"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider uppercase text-zinc-500">Permisos</p>
                    <h4 id="metrica-permisos" data-kpi-animado class="font-display text-2xl sm:text-3xl font-bold text-zinc-900 tabular-nums mt-0.5">{{ $metricasInicio['permisos'] ?? 0 }}</h4>
                </div>
            </div>

            <div class="group rounded-xl bg-slate-50/80 p-4 transition-colors duration-150 hover:bg-marca-50/70 flex flex-col justify-between min-h-28">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-white text-marca shadow-xs">
                        <i data-lucide="stethoscope" class="w-4 h-4"></i>
                    </span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-zinc-300 transition-colors duration-150 group-hover:text-marca"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider uppercase text-zinc-500">Reposos</p>
                    <h4 id="metrica-reposos" data-kpi-animado class="font-display text-2xl sm:text-3xl font-bold text-zinc-900 tabular-nums mt-0.5">{{ $metricasInicio['reposos'] ?? 0 }}</h4>
                </div>
            </div>

            <div class="group rounded-xl bg-slate-50/80 p-4 transition-colors duration-150 hover:bg-marca-50/70 flex flex-col justify-between min-h-28">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-white text-marca shadow-xs">
                        <i data-lucide="gift" class="w-4 h-4"></i>
                    </span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-zinc-300 transition-colors duration-150 group-hover:text-marca"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider uppercase text-zinc-500">Beneficios</p>
                    <h4 id="metrica-beneficios" data-kpi-animado class="font-display text-2xl sm:text-3xl font-bold text-zinc-900 tabular-nums mt-0.5">{{ $metricasInicio['beneficios'] ?? 0 }}</h4>
                </div>
            </div>

            <div class="group rounded-xl bg-slate-50/80 p-4 transition-colors duration-150 hover:bg-marca-50/70 flex flex-col justify-between min-h-28">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-white text-marca shadow-xs">
                        <i data-lucide="folder-check" class="w-4 h-4"></i>
                    </span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-zinc-300 transition-colors duration-150 group-hover:text-marca"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider uppercase text-zinc-500">Expedientes</p>
                    <h4 id="metrica-expedientes" data-kpi-animado class="font-display text-2xl sm:text-3xl font-bold text-zinc-900 tabular-nums mt-0.5">{{ $metricasInicio['expedientes'] ?? 0 }}</h4>
                </div>
            </div>

            <div class="group rounded-xl bg-slate-50/80 p-4 transition-colors duration-150 hover:bg-marca-50/70 flex flex-col justify-between min-h-28">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-white text-marca shadow-xs">
                        <i data-lucide="heart-handshake" class="w-4 h-4"></i>
                    </span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-zinc-300 transition-colors duration-150 group-hover:text-marca"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold tracking-wider uppercase text-zinc-500">Familiares</p>
                    <h4 id="metrica-familiares" data-kpi-animado class="font-display text-2xl sm:text-3xl font-bold text-zinc-900 tabular-nums mt-0.5">{{ $metricasInicio['familiares'] ?? 0 }}</h4>
                </div>
            </div>
        </div>
    </section>

    {{-- GRÁFICO DE ARCHIVOS CARGADOS (6 cols) --}}
    <div class="atlas-bento-card col-span-full lg:col-span-6 bg-white rounded-2xl p-5 sm:p-6 shadow-atlas-card flex flex-col justify-between relative overflow-hidden min-h-72">
        <div class="flex items-center justify-between w-full mb-3 pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-display text-base sm:text-lg font-bold tracking-tight text-zinc-900">Archivos Cargados</h3>
                <p class="text-xs text-zinc-500">Histórico de documentos registrados</p>
            </div>
            <span class="inline-flex items-center rounded-md bg-marca px-2.5 py-1 text-xs font-semibold text-white shrink-0">
                Últimos 6 meses
            </span>
        </div>
        <div id="chart" data-serie="{{ htmlspecialchars(json_encode($serie_archivos ?? ['etiquetas' => [], 'valores' => []], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}" class="w-full z-10 overflow-hidden"></div>
    </div>

    {{-- FILA 3: CARD UNIFICADA DE ASISTENCIA + CUENTAS ACTIVAS (6 cols) + ACTIVIDAD RECIENTE (6 cols) --}}
    <section class="atlas-bento-card col-span-full lg:col-span-6 relative min-h-56">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden">
            <div class="absolute bottom-0 left-0 w-44 h-44 translate-y-1/2 -translate-x-1/4 rounded-full bg-[radial-gradient(circle,rgba(255,255,255,0.14),transparent_70%)] pointer-events-none"></div>
        </div>

        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="calendar-check-2" class="w-5 h-5" aria-hidden="true"></i>
        </div>

        <div class="relative z-10 grid grid-cols-1 sm:grid-cols-12 gap-5 h-full p-6 sm:p-7 text-white items-center">
            <div class="sm:col-span-7 flex flex-col justify-between h-full">
                <p class="text-xs font-semibold tracking-wider uppercase text-marca-200">Asistencia de Hoy</p>
                <div class="my-3">
                    <h3 class="font-display text-4xl sm:text-5xl font-bold tracking-tight text-white tabular-nums">
                        <span id="metrica-asistencia-porcentaje" data-kpi-animado>{{ $metricasInicio['porcentaje_asistencia_hoy'] ?? 0 }}</span><span class="text-2xl text-marca-200">%</span>
                    </h3>
                </div>
                <div class="pt-3 border-t border-white/15 space-y-0.5">
                    <p id="metrica-asistencia-detalle" class="text-sm font-medium text-marca-100 tabular-nums">{{ $metricasInicio['presentes_hoy'] ?? 0 }} / {{ $metricasInicio['nomina_activa'] ?? 0 }} presentes</p>
                    <p id="metrica-ausencias-hoy" class="text-xs text-marca-200 tabular-nums">{{ $metricasInicio['ausencias_hoy'] ?? 0 }} ausencias activas hoy</p>
                </div>
            </div>

            <div class="sm:col-span-5 rounded-xl bg-white/12 p-4 flex flex-col items-center justify-center text-center">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-white mb-2">
                    <i data-lucide="user-check" class="w-4 h-4" aria-hidden="true"></i>
                </span>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-marca-200 mb-1">Cuentas Activas</p>
                <h3 id="metrica-usuarios-activos" data-kpi-animado class="font-display mb-3 text-3xl sm:text-4xl font-bold tracking-tight text-white tabular-nums">{{ $metricasInicio['usuarios_activos'] ?? 0 }}</h3>
                <div id="inicio-avatares-usuarios" class="flex -space-x-2">
                    @foreach (array_slice($activosLista, 0, 3) as $indiceUsuario => $usuarioActivo)
                        @php
                            $coloresAvatar = ['bg-white text-marca', 'bg-sky-100 text-sky-900', 'bg-green-100 text-green-900'];
                        @endphp
                        <span class="inline-flex items-center justify-center w-8 h-8 text-[11px] font-bold border-2 border-marca-700 rounded-full {{ $coloresAvatar[$indiceUsuario % 3] }}">
                            {{ strtoupper(substr($usuarioActivo['nombre_mostrar'] ?? 'U', 0, 2)) }}
                        </span>
                    @endforeach
                    @if (($metricasInicio['usuarios_activos'] ?? 0) > 3)
                        <div class="flex items-center justify-center w-8 h-8 text-[11px] font-bold border-2 border-marca-700 rounded-full bg-marca-900 text-white">
                            +{{ ($metricasInicio['usuarios_activos'] ?? 0) - 3 }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ACTIVIDADES RECIENTES (6 cols — con dock incrustado a la derecha) --}}
    <div class="atlas-bento-card col-span-full lg:col-span-6 rounded-2xl bg-white shadow-atlas-card overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 px-5 sm:pl-6 sm:pr-0 pt-5 sm:pt-0 pb-4 border-b border-slate-100">
            <div class="sm:pt-5">
                <h3 class="font-display text-base sm:text-lg font-bold tracking-tight text-zinc-900">Actividad Reciente</h3>
                <p class="text-xs text-zinc-500">Últimos movimientos registrados</p>
            </div>
            <div class="atlas-dock-tr shrink-0">
                <button type="button" id="btn-ver-bitacora" class="inline-flex items-center gap-1.5 rounded-lg bg-grafito-950 px-3.5 py-2 text-xs font-semibold text-white transition-[transform,background-color] duration-150 hover:bg-marca active:scale-[0.97] cursor-pointer focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
                    <span>Ver bitácora</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <div id="inicio-lista-actividad" class="divide-y divide-slate-100 px-5 sm:px-6 py-4">
            @forelse ($actividades_recientes ?? [] as $idxAct => $act)
                <div class="flex items-center gap-3.5 py-3 first:pt-1 last:pb-0">
                    <span class="font-display text-xs font-bold text-marca/60 tabular-nums w-6 shrink-0">
                        {{ str_pad((string) ($idxAct + 1), 2, '0', STR_PAD_LEFT) }}
                    </span>
                    <div class="w-9 h-9 rounded-xl bg-marca-50 flex items-center justify-center shrink-0 text-marca">
                        <i data-lucide="{{ $act['icono'] ?? 'activity' }}" class="w-4 h-4"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-zinc-900 truncate">{{ $act['titulo'] }}</p>
                        <p class="text-xs text-zinc-500 mt-0.5 leading-relaxed line-clamp-1">{{ $act['descripcion'] }}</p>
                    </div>
                    <span class="text-[11px] font-medium text-zinc-400 shrink-0 hidden sm:inline">{{ $act['fecha'] ?: 'Reciente' }}</span>
                </div>
            @empty
                <p class="py-4 text-sm text-zinc-400">Consultando movimientos recientes en la base de datos...</p>
            @endforelse
        </div>
    </div>

    {{-- TABLA GUÍA DE USUARIOS ACTIVOS (12 cols) --}}
    @component('components.contenedor_tabla', [
        'contenedorClase' => 'col-span-full',
        'icono' => 'users',
        'titulo' => 'Guía de Usuarios Activos <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Cuentas consultadas directamente desde la base de datos',
        'mostrarRefrescar' => false,
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-inicio-usuarios',
                'anchoMenu' => 'w-56',
            ])
                <button
                    type="button"
                    id="btn-ver-usuarios"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-marca-50/70 rounded-lg transition-colors duration-140 cursor-pointer"
                >
                    <i data-lucide="users" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Ver todos</span>
                </button>
            @endcomponent
        @endslot
        <table class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-600">
                <tr>
                    <th class="px-5 sm:px-6 py-3.5 border-b border-marca-100">Usuario</th>
                    <th class="px-5 sm:px-6 py-3.5 border-b border-marca-100">Rol</th>
                    <th class="px-5 sm:px-6 py-3.5 border-b border-marca-100">Departamento</th>
                    <th class="px-5 sm:px-6 py-3.5 border-b border-marca-100">Estado</th>
                </tr>
            </thead>
            <tbody id="inicio-tabla-usuarios" class="divide-y divide-slate-100 text-zinc-700">
                @forelse ($usuarios_activos ?? [] as $usuarioItem)
                    <tr class="transition-colors duration-140 hover:bg-marca-50/45">
                        <td class="px-5 sm:px-6 py-3.5 whitespace-nowrap">
                            <div class="flex items-start gap-3 min-w-56">
                                @php
                                    $nombreUsr = trim((string) ($usuarioItem['nombre_mostrar'] ?? 'U'));
                                    $partesUsr = preg_split('/\s+/', $nombreUsr, -1, PREG_SPLIT_NO_EMPTY) ?: ['U'];
                                    $inicialesUsr = strtoupper(mb_substr($partesUsr[0], 0, 1) . (isset($partesUsr[1]) ? mb_substr($partesUsr[1], 0, 1) : mb_substr($partesUsr[0], 1, 1)));
                                @endphp
                                <span class="relative inline-flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-marca text-xs font-bold text-white shadow-atlas-card">
                                    <span aria-hidden="true">{{ $inicialesUsr !== '' ? $inicialesUsr : 'U' }}</span>
                                    @if (!empty($usuarioItem['foto_url']))
                                        <img
                                            src="{{ $usuarioItem['foto_url'] }}"
                                            alt="Foto de {{ $usuarioItem['nombre_mostrar'] }}"
                                            loading="lazy"
                                            decoding="async"
                                            onerror="this.remove();"
                                            class="absolute inset-0 h-full w-full rounded-full object-cover object-top"
                                        />
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <span class="block font-semibold text-zinc-900">{{ $usuarioItem['nombre_mostrar'] }}</span>
                                    @if (!empty($usuarioItem['cedula']))
                                        <span class="block text-xs text-zinc-500 whitespace-nowrap tabular-nums">{{ $usuarioItem['cedula'] }}</span>
                                    @endif
                                    @if (!empty($usuarioItem['nivel_academico']))
                                        <div class="mt-1">
                                            <span class="inline-flex items-center rounded-md bg-marca px-2.5 py-0.5 text-[11px] font-semibold text-white">{{ $usuarioItem['nivel_academico'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 sm:px-6 py-3.5 whitespace-nowrap">{{ $usuarioItem['rol'] }}</td>
                        <td class="px-5 sm:px-6 py-3.5 whitespace-nowrap text-zinc-600">{{ $usuarioItem['departamento'] }}</td>
                        <td class="px-5 sm:px-6 py-3.5 whitespace-nowrap">
                            @component('components.badge_estatus', [
                                'estatus' => !empty($usuarioItem['activo']) ? 'Activo' : 'Inactivo',
                                'estatusActual' => !empty($usuarioItem['activo']) ? 1 : 0,
                            ])
                            @endcomponent
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-sm text-zinc-400">Cargando usuarios desde la base de datos...</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endcomponent
</div>

@component('components.modal_detalle', [
    'id' => 'modal-inicio-detalle',
    'titulo' => 'Detalle de Inicio',
    'subtitulo' => 'Información en vivo desde PostgreSQL.',
    'tamano' => 'lg',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/inicio.js"></script>
@endpush
