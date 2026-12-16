@extends('layouts.app')

@section('titulo', 'Home')

@push('styles')
    {{-- ApexCharts --}}
    <script defer src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@endpush

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-4 sm:px-6 md:px-10 pb-12 pt-6 bg-slate-50')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')

{{-- BENTO GRID 12 COLUMNAS (ATLAS PATTERN) --}}
<div class="w-full max-w-none grid grid-cols-1 md:grid-cols-12 gap-4 sm:gap-6">
    {{-- CABECERA --}}
    <header class="col-span-full flex flex-col sm:flex-row sm:items-start justify-between gap-4 sm:gap-6 mb-2 sm:mb-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-zinc-900 cascade-enter">Panel Principal</h1>
            <p class="mt-1 text-sm font-medium text-zinc-500 cascade-enter" style="animation-delay: 0.1s;">
                Bienvenido, {{ $usuario->username ?? 'Usuario' }} · Resumen de Gestión Atlas INCES
            </p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto cascade-enter" style="animation-delay: 0.2s;">
            @component('components.dropdown_opciones', [
                'id' => 'opciones-inicio-header',
            ])
                <a
                    href="/empleado/registrar/familiar"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="users" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                    <span>Asignar Familiar</span>
                </a>
                <a
                    href="/empleado/registrar"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="user-plus" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Registrar Empleado</span>
                </a>
            @endcomponent
        </div>
    </header>

    {{-- SUB-GRID DE MÉTRICAS REALES DESDE POSTGRESQL (6 COLUMNAS) --}}
    @php
        $metricasInicio = $metricas ?? [];
        $activosLista = array_values(array_filter($usuarios_activos ?? [], static fn ($item) => !empty($item['activo'])));
    @endphp
    <div class="col-span-full lg:col-span-6 grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] border border-zinc-100 flex flex-col justify-between hover:-translate-y-1 transition-all duration-300 cascade-enter">
            <div class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 mb-3 rounded-full bg-slate-100 text-marca-800">
                <i data-lucide="palmtree" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </div>
            <div>
                <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-zinc-500">Vacaciones</p>
                <h4 id="metrica-vacaciones" class="text-2xl sm:text-3xl font-bold text-zinc-900">{{ $metricasInicio['vacaciones'] ?? 0 }}</h4>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] border border-zinc-100 flex flex-col justify-between hover:-translate-y-1 transition-all duration-300 cascade-enter">
            <div class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 mb-3 rounded-full bg-slate-100 text-marca-800">
                <i data-lucide="clock" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </div>
            <div>
                <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-zinc-500">Permisos</p>
                <h4 id="metrica-permisos" class="text-2xl sm:text-3xl font-bold text-zinc-900">{{ $metricasInicio['permisos'] ?? 0 }}</h4>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] border border-zinc-100 flex flex-col justify-between hover:-translate-y-1 transition-all duration-300 cascade-enter">
            <div class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 mb-3 rounded-full bg-slate-100 text-marca-800">
                <i data-lucide="stethoscope" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </div>
            <div>
                <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-zinc-500">Reposos</p>
                <h4 id="metrica-reposos" class="text-2xl sm:text-3xl font-bold text-zinc-900">{{ $metricasInicio['reposos'] ?? 0 }}</h4>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] border border-zinc-100 flex flex-col justify-between hover:-translate-y-1 transition-all duration-300 cascade-enter">
            <div class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 mb-3 rounded-full bg-slate-100 text-marca-800">
                <i data-lucide="gift" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </div>
            <div>
                <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-zinc-500">Beneficios</p>
                <h4 id="metrica-beneficios" class="text-2xl sm:text-3xl font-bold text-zinc-900">{{ $metricasInicio['beneficios'] ?? 0 }}</h4>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] border border-zinc-100 flex flex-col justify-between hover:-translate-y-1 transition-all duration-300 cascade-enter">
            <div class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 mb-3 rounded-full bg-slate-100 text-marca-800">
                <i data-lucide="folder-check" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </div>
            <div>
                <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-zinc-500">Expedientes</p>
                <h4 id="metrica-expedientes" class="text-2xl sm:text-3xl font-bold text-zinc-900">{{ $metricasInicio['expedientes'] ?? 0 }}</h4>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] border border-zinc-100 flex flex-col justify-between hover:-translate-y-1 transition-all duration-300 cascade-enter">
            <div class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 mb-3 rounded-full bg-slate-100 text-marca-800">
                <i data-lucide="heart-handshake" class="w-4 h-4 sm:w-5 sm:h-5"></i>
            </div>
            <div>
                <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-zinc-500">Familiares</p>
                <h4 id="metrica-familiares" class="text-2xl sm:text-3xl font-bold text-zinc-900">{{ $metricasInicio['familiares'] ?? 0 }}</h4>
            </div>
        </div>
    </div>

    {{-- GRÁFICO DE ARCHIVOS CARGADOS (6 COLUMNAS — HISTÓRICO REAL DE DOCUMENTOS) --}}
    <div class="col-span-full lg:col-span-6 bg-white rounded-3xl p-5 sm:p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] border border-zinc-100 flex flex-col justify-between hover:-translate-y-1 transition-all duration-300 cascade-enter relative overflow-hidden min-h-75">
        <div class="flex items-center justify-between w-full mb-4">
            <h3 class="text-base sm:text-lg font-bold tracking-tight text-zinc-900">Archivos Cargados</h3>
            <span class="text-xs font-medium text-zinc-500">Últimos 6 meses</span>
        </div>
        <div id="chart" data-serie="{{ htmlspecialchars(json_encode($serie_archivos ?? ['etiquetas' => [], 'valores' => []], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}" class="w-full z-10 overflow-hidden"></div>
    </div>

    {{-- BIENVENIDA (8 COLUMNAS) --}}
    <div id="welcome-card" style="animation-delay: 0.5s;" class="col-span-full lg:col-span-8 bg-zinc-950 rounded-3xl border border-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] relative overflow-hidden flex flex-col justify-center p-6 sm:p-8 lg:p-10 hover:-translate-y-1 transition-all duration-300 cascade-enter min-h-55">
        <div id="welcome-gradient" class="absolute inset-0 z-0 transition-colors duration-500 bg-linear-to-br from-black to-zinc-950"></div>
        <div id="welcome-img"
            class="hidden sm:block absolute right-0 top-0 w-[40%] h-full opacity-[0.15] z-0 pointer-events-none transition-opacity duration-500 bg-cover bg-center"
            style="background-image: url('https://images.unsplash.com/photo-1522071820081-009f0129c71c?q=80&w=2070&auto=format&fit=crop'); mask-image: linear-gradient(to left, black, transparent); -webkit-mask-image: linear-gradient(to left, black, transparent);">
        </div>
        <div class="relative z-10 max-w-2xl">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Talento Humano <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h2 id="welcome-title" class="mb-3 text-2xl sm:text-3xl md:text-4xl font-bold tracking-tight text-white transition-colors duration-300">
                Bienvenido al entorno Atlas, {{ $usuario->username ?? 'Usuario' }}
            </h2>
            <p id="welcome-text" class="text-sm md:text-base font-normal leading-relaxed text-zinc-400 transition-colors duration-300">
                Es un excelente día para impulsar, cuidar y acompañar a tu equipo, construyendo un entorno de bienestar
                donde cada persona se sienta valorada y tenga el apoyo necesario para crecer y dar lo mejor de sí
            </p>
        </div>
    </div>

    {{-- NÓMINA ACTIVA TOTAL (4 COLUMNAS — DATO REAL DE BD) --}}
    <div class="col-span-full sm:col-span-6 lg:col-span-4 rounded-3xl bg-marca text-white p-6 sm:p-8 border border-marca shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between hover:-translate-y-1 transition-transform duration-300 cascade-enter relative overflow-hidden"
        style="animation-delay: 0.6s;">
        <div class="absolute top-0 right-0 w-32 h-32 -translate-y-1/2 translate-x-1/4 rounded-full bg-white/10 blur-3xl pointer-events-none"></div>
        <div class="relative z-10">
            <div class="flex items-center justify-center w-12 h-12 mb-6 rounded-2xl bg-marca-700 text-white">
                <i data-lucide="users" class="w-6 h-6"></i>
            </div>
            <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-marca-200">Nómina Activa Total</p>
            <h3 id="metrica-nomina-activa" class="text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tight text-white">{{ $metricasInicio['nomina_activa'] ?? 0 }}</h3>
            <p class="mt-4 text-xs font-medium text-marca-100">Personal activo registrado</p>
        </div>
    </div>

    {{-- CUENTAS ACTIVAS (3 COLUMNAS — DATO REAL DE BD) --}}
    <div class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl bg-white border border-zinc-100 shadow-[0_15px_30px_rgba(0,0,0,0.05)] p-6 flex flex-col items-center justify-center text-center hover:-translate-y-1 transition-transform duration-300 cascade-enter">
        <p class="mb-2 text-xs font-semibold tracking-wider uppercase text-zinc-500">Cuentas Activas</p>
        <h3 id="metrica-usuarios-activos" class="mb-4 text-4xl sm:text-5xl font-bold tracking-tight text-zinc-900">{{ $metricasInicio['usuarios_activos'] ?? 0 }}</h3>
        <div id="inicio-avatares-usuarios" class="flex -space-x-2 sm:-space-x-3">
            @foreach (array_slice($activosLista, 0, 3) as $indiceUsuario => $usuarioActivo)
                @php
                    $coloresAvatar = ['bg-marca-50 text-marca', 'bg-sky-50 text-sky-800', 'bg-green-50 text-green-800'];
                @endphp
                <span class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 text-xs font-bold border-2 border-white rounded-full {{ $coloresAvatar[$indiceUsuario % 3] }}">
                    {{ strtoupper(substr($usuarioActivo['nombre_mostrar'] ?? 'U', 0, 2)) }}
                </span>
            @endforeach
            @if (($metricasInicio['usuarios_activos'] ?? 0) > 3)
                <div class="flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 text-xs font-bold border-2 border-white rounded-full bg-zinc-100 text-zinc-600">
                    +{{ ($metricasInicio['usuarios_activos'] ?? 0) - 3 }}
                </div>
            @endif
        </div>
    </div>

    {{-- ASISTENCIA DE HOY (3 COLUMNAS — DATO REAL DE BD) --}}
    <div class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl bg-marca text-white p-6 sm:p-8 border border-marca shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between hover:-translate-y-1 transition-transform duration-300 cascade-enter relative overflow-hidden"
        style="animation-delay: 0.8s;">
        <div class="relative z-10">
            <div class="flex items-center justify-center w-12 h-12 mb-6 rounded-2xl bg-marca-700 text-white">
                <i data-lucide="calendar-check-2" class="w-6 h-6"></i>
            </div>
            <p class="mb-1 text-xs font-semibold tracking-wider uppercase text-marca-200">Asistencia de Hoy</p>
            <h3 class="text-4xl sm:text-5xl font-bold tracking-tight text-white">
                <span id="metrica-asistencia-porcentaje">{{ $metricasInicio['porcentaje_asistencia_hoy'] ?? 0 }}</span><span class="text-2xl sm:text-3xl text-marca-200">%</span>
            </h3>
            <div class="pt-4 mt-4 border-t border-white/10">
                <p id="metrica-asistencia-detalle" class="mb-1 text-sm font-medium text-marca-100">{{ $metricasInicio['presentes_hoy'] ?? 0 }} / {{ $metricasInicio['nomina_activa'] ?? 0 }} presentes</p>
                <p id="metrica-ausencias-hoy" class="text-xs text-marca-200">{{ $metricasInicio['ausencias_hoy'] ?? 0 }} ausencias activas hoy</p>
            </div>
        </div>
    </div>

    {{-- ACTIVIDADES RECIENTES (6 COLUMNAS — CONECTADA A TABLAS REALES DE LA BD) --}}
    <div class="col-span-full lg:col-span-6 rounded-3xl bg-white border border-zinc-100 shadow-[0_15px_30px_rgba(0,0,0,0.05)] p-6 sm:p-8 hover:-translate-y-1 transition-transform duration-300 cascade-enter"
        style="animation-delay: 0.9s;">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base sm:text-lg font-bold tracking-tight text-zinc-900">Actividad Reciente</h3>
            <button type="button" id="btn-ver-bitacora" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-medium text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-300 hover:-translate-y-0.5 cursor-pointer focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2">
                Ver bitácora
            </button>
        </div>
        <div id="inicio-lista-actividad" class="space-y-5">
            @forelse ($actividades_recientes ?? [] as $act)
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-full bg-zinc-100 border border-zinc-200 flex items-center justify-center shrink-0 mt-0.5 text-zinc-700">
                        <i data-lucide="{{ $act['icono'] ?? 'activity' }}" class="w-4 h-4"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-zinc-900">{{ $act['titulo'] }}</p>
                        <p class="text-xs text-zinc-500 font-medium mt-0.5">{{ $act['descripcion'] }}</p>
                        <span class="text-[11px] font-semibold text-zinc-400 mt-1 block">{{ $act['fecha'] ?: 'Reciente' }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-zinc-400">Consultando movimientos recientes en la base de datos...</p>
            @endforelse
        </div>
    </div>

    {{-- TABLA GUÍA DE USUARIOS ACTIVOS (12 COLUMNAS — CONECTADA A public.vw_usuarios) --}}
    @component('components.contenedor_tabla', [
        'contenedorClase' => 'col-span-full',
        'icono' => 'users',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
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
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                >
                    <i data-lucide="users" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Ver todos</span>
                </button>
            @endcomponent
        @endslot
        <table class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="px-5 sm:px-6 py-3.5 sm:py-4">Usuario</th>
                    <th class="px-5 sm:px-6 py-3.5 sm:py-4">Rol</th>
                    <th class="px-5 sm:px-6 py-3.5 sm:py-4">Departamento</th>
                    <th class="px-5 sm:px-6 py-3.5 sm:py-4">Estado</th>
                </tr>
            </thead>
            <tbody id="inicio-tabla-usuarios" class="divide-y divide-slate-100 text-zinc-700">
                @forelse ($usuarios_activos ?? [] as $usuarioItem)
                    <tr class="transition-colors hover:bg-slate-50">
                        <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap">
                            <div class="flex items-start gap-3 min-w-56">
                                <img
                                    src="{{ $usuarioItem['foto_url'] ?? '/assets/icons/usuarioPrueba.webp' }}"
                                    alt="Foto de {{ $usuarioItem['nombre_mostrar'] }}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='/assets/icons/usuarioPrueba.webp';"
                                    class="h-9 w-9 rounded-full object-cover border border-slate-200 bg-slate-50 shrink-0"
                                />
                                <div class="min-w-0">
                                    <span class="block font-semibold text-zinc-900">{{ $usuarioItem['nombre_mostrar'] }}</span>
                                    @if (!empty($usuarioItem['cedula']))
                                        <span class="block text-sm text-zinc-700 whitespace-nowrap">{{ $usuarioItem['cedula'] }}</span>
                                    @endif
                                    @if (!empty($usuarioItem['nivel_academico']))
                                        <div class="mt-1">
                                            <span class="inline-flex items-center rounded-full bg-marca px-2.5 py-0.5 text-xs font-semibold text-white">{{ $usuarioItem['nivel_academico'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap">{{ $usuarioItem['rol'] }}</td>
                        <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap text-zinc-600">{{ $usuarioItem['departamento'] }}</td>
                        <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap">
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
