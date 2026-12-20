@extends('layouts.app')

@section('titulo', 'Perfil | Portal')

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php
    $p = $perfil ?? [];
    $dir = $p['direccion'] ?? [];
    $resRec = $p['resumen_recaudos'] ?? [];
    $val = static fn ($v): string => trim((string) ($v ?? '')) !== '' ? (string) $v : '—';
@endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 Negra: Ficha Institucional (solo lectura) --}}
    <header class="atlas-bento-card col-span-full lg:col-span-8 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-2xl bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-10 w-10 items-center justify-center rounded-xl bg-white text-marca shadow-atlas-card">
            <i data-lucide="user-circle" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Expediente Personal <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">{{ $val($p['nombre_completo'] ?? ($usuario->username ?? 'Empleado')) }}</h1>
            <p class="text-sm text-slate-300">{{ $val($p['cedula'] ?? '') }} · Código: {{ $val($p['codigo_empleado'] ?? '') }}</p>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs pt-2 border-t border-zinc-800">
            <div><p class="text-zinc-500">Cargo</p><p class="font-semibold text-white">{{ $val($p['cargo'] ?? '') }}</p></div>
            <div><p class="text-zinc-500">Estatus Laboral</p><p class="font-semibold text-white">{{ $val($p['estatus'] ?? '') }}</p></div>
            <div><p class="text-zinc-500">Departamento</p><p class="font-semibold text-white">{{ $val($p['departamento'] ?? '') }}</p></div>
            <div><p class="text-zinc-500">Sede / Centro</p><p class="font-semibold text-white">{{ $val($p['dependencia'] ?? '') }}</p></div>
        </div>
    </div>
    </header>

    {{-- Card 2 Marca: Resumen de Recaudos --}}
    <article class="atlas-bento-card col-span-full lg:col-span-4 rounded-2xl bg-marca p-6 text-white shadow-atlas-card flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Recaudos Vigentes</span>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-marca-700 text-white">
                <i data-lucide="file-check-2" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div class="mt-4">
            <p class="text-4xl font-bold tracking-tight text-white">{{ $resRec['obligatorios_cargados'] ?? 0 }} / {{ $resRec['obligatorios_total'] ?? 0 }}</p>
        </div>
    </article>

    @if (!empty($error_portal))
        <div class="col-span-full rounded-2xl border border-red-200 bg-red-50 p-5 text-sm font-medium text-red-800">{{ $error_portal }}</div>
    @else
        {{-- Columna Principal (solo lectura) --}}
        <div class="col-span-full lg:col-span-8 space-y-6">

            {{-- Información Personal --}}
            <section class="rounded-2xl bg-white p-6 shadow-atlas-card">
                <header class="mb-5 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-marca">
                        <i data-lucide="user" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-zinc-900">Información Personal</h2>
                        <p class="text-xs text-zinc-500">Datos de identificación y contacto registrados en tu expediente (solo lectura).</p>
                    </div>
                </header>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Nombre completo</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['nombre_completo'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Cédula de identidad</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['cedula'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Fecha de nacimiento</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ !empty($p['fecha_nacimiento']) ? date('d/m/Y', strtotime($p['fecha_nacimiento'])) : '—' }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Género</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['genero'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Estado civil</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['estado_civil'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Correo electrónico</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900 break-all">{{ $val($p['correo'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Teléfono principal</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['telefono_principal'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Teléfono de emergencia</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['telefono_emergencia'] ?? '') }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Información de Empleado --}}
            <section class="rounded-2xl bg-white p-6 shadow-atlas-card">
                <header class="mb-5 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-marca">
                        <i data-lucide="briefcase" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-zinc-900">Información de Empleado</h2>
                        <p class="text-xs text-zinc-500">Datos laborales y académicos administrados por Talento Humano.</p>
                    </div>
                </header>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Código de empleado</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['codigo_empleado'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Cargo</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['cargo'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Estatus laboral</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['estatus'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Departamento</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['departamento'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Sede / Centro</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['dependencia'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Nivel académico</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['nivel_academico'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 sm:col-span-2 lg:col-span-3">
                        <dt class="text-xs font-medium text-zinc-500">Carrera / Especialidad</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($p['carrera'] ?? '') }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Información de Vivienda --}}
            <section class="rounded-2xl bg-white p-6 shadow-atlas-card">
                <header class="mb-5 flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-marca">
                        <i data-lucide="home" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-zinc-900">Información de Vivienda</h2>
                        <p class="text-xs text-zinc-500">Dirección de habitación registrada en tu expediente.</p>
                    </div>
                </header>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Estado</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['estado'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Municipio</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['municipio'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Parroquia</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['parroquia'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Tipo de vivienda</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['vivienda'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Urbanización / Sector</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['nombre_urb'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Calle / Avenida</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['calle'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">Piso / Edificio</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['piso_edificio'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                        <dt class="text-xs font-medium text-zinc-500">N° de vivienda</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['numero_vivienda'] ?? '') }}</dd>
                    </div>
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 sm:col-span-2 lg:col-span-3">
                        <dt class="text-xs font-medium text-zinc-500">Referencia / Descripción</dt>
                        <dd class="mt-1 text-sm font-semibold text-zinc-900">{{ $val($dir['descripcion'] ?? '') }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        {{-- Recaudos en Expediente (solo consulta) --}}
        <section class="col-span-full lg:col-span-4 self-start rounded-2xl bg-white p-6 shadow-atlas-card space-y-3">
            <header>
                <div class="flex items-center gap-2.5"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-marca-50 text-marca"><i data-lucide="folder-check" class="h-4 w-4" aria-hidden="true"></i></span><h2 class="text-base font-bold text-zinc-900">Documentos en Expediente</h2></div>
                <p class="text-xs text-zinc-500">Estado actual de tus recaudos vigentes.</p>
            </header>
            <div class="space-y-2.5 max-h-[36rem] overflow-y-auto pr-1">
                @forelse (($p['recaudos'] ?? []) as $rec)
                    <article class="rounded-2xl border {{ !empty($rec['cargado']) ? 'border-green-200 bg-green-50' : (!empty($rec['obligatorio']) ? 'border-yellow-200 bg-yellow-50' : 'border-slate-200 bg-slate-50') }} p-3.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-zinc-900 truncate">{{ $rec['etiqueta'] }}</p>
                            <p class="text-[11px] text-zinc-500">{{ !empty($rec['cargado']) ? 'Vigente en expediente' : (!empty($rec['obligatorio']) ? 'Faltante (entregar en RRHH)' : 'Opcional') }}</p>
                        </div>
                        @if (!empty($rec['cargado']) && !empty($rec['url_descarga']))
                            <a href="{{ $rec['url_descarga'] }}" target="_blank" rel="noopener noreferrer" class="shrink-0 rounded-lg bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800">Ver</a>
                        @endif
                    </article>
                @empty
                    <p class="text-xs text-zinc-500">No hay recaudos configurados.</p>
                @endforelse
            </div>
        </section>
    @endif
</div>
@endsection
