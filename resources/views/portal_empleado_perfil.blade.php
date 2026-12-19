@extends('layouts.app')

@section('titulo', 'Mi Perfil | Mi Portal')

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')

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
    $tallas = $p['tallas'] ?? [];
    $resRec = $p['resumen_recaudos'] ?? [];
@endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 Negra: Ficha Institucional (solo lectura) --}}
    <header class="col-span-full lg:col-span-5 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Mi Expediente <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">{{ $p['nombre_completo'] ?? ($usuario->username ?? 'Empleado') }}</h1>
            <p class="text-sm text-zinc-400">{{ $p['cedula'] ?? '—' }} · Código: {{ $p['codigo_empleado'] ?? '—' }}</p>
        </div>
        <div class="grid grid-cols-2 gap-3 text-xs pt-2 border-t border-zinc-800">
            <div><p class="text-zinc-500">Cargo</p><p class="font-semibold text-white">{{ $p['cargo'] ?? '—' }}</p></div>
            <div><p class="text-zinc-500">Estatus Laboral</p><p class="font-semibold text-white">{{ $p['estatus'] ?? '—' }}</p></div>
            <div><p class="text-zinc-500">Departamento</p><p class="font-semibold text-white">{{ $p['departamento'] ?? '—' }}</p></div>
            <div><p class="text-zinc-500">Sede / Centro</p><p class="font-semibold text-white">{{ $p['dependencia'] ?? '—' }}</p></div>
        </div>
    </header>

    {{-- Sub-grid Resumen --}}
    <div class="col-span-full lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <article class="rounded-3xl border border-marca bg-marca p-5 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Recaudos Vigentes</span>
            <p class="mt-4 text-3xl font-bold">{{ $resRec['obligatorios_cargados'] ?? 0 }} / {{ $resRec['obligatorios_total'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-marca-100">Obligatorios en expediente</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Nivel Académico</span>
            <p class="mt-4 text-lg font-bold text-zinc-900">{{ $p['nivel_academico'] ?? '—' }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $p['carrera'] ?: 'Sin carrera registrada' }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Fecha Nacimiento</span>
            <p class="mt-4 text-lg font-bold text-zinc-900">{{ !empty($p['fecha_nacimiento']) ? date('d/m/Y', strtotime($p['fecha_nacimiento'])) : '—' }}</p>
            <p class="mt-1 text-xs text-zinc-500">Género: {{ $p['genero'] ?? '—' }}</p>
        </article>
    </div>

    @if (!empty($error_portal))
        <div class="col-span-full rounded-2xl border border-red-200 bg-red-50 p-5 text-sm font-medium text-red-800">{{ $error_portal }}</div>
    @else
        {{-- Formulario Editable (solo campos permitidos) --}}
        <section class="col-span-full lg:col-span-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">
            <header class="mb-5">
                <h2 class="text-lg font-semibold text-zinc-900">Actualizar Mis Datos Permitidos</h2>
                <p class="text-xs text-zinc-500">Los datos institucionales (cargo, departamento, sede, cédula y estatus) solo pueden ser modificados por RRHH.</p>
            </header>

            <form id="form-portal-perfil" class="space-y-5" novalidate>
                @component('components.alerta_formulario') @endcomponent

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @component('components.input', [
                        'label' => 'Correo electrónico',
                        'id' => 'pp_correo',
                        'name' => 'correo',
                        'type' => 'email',
                        'value' => $p['correo'] ?? '',
                        'placeholder' => 'nombre@correo.com',
                    ]) @endcomponent

                    @component('components.select', [
                        'label' => 'Estado Civil',
                        'id' => 'pp_estado_civil_id',
                        'name' => 'estado_civil_id',
                        'selected' => $p['estado_civil_id'] ?? '',
                        'options' => $estados_civiles ?? [],
                    ]) @endcomponent

                    @component('components.input', [
                        'label' => 'Teléfono principal',
                        'id' => 'pp_tel_principal',
                        'name' => 'telefono_principal',
                        'value' => $p['telefono_principal'] ?? '',
                        'placeholder' => '04121234567',
                    ]) @endcomponent

                    @component('components.input', [
                        'label' => 'Teléfono de emergencia',
                        'id' => 'pp_tel_emergencia',
                        'name' => 'telefono_emergencia',
                        'value' => $p['telefono_emergencia'] ?? '',
                        'placeholder' => '04141234567',
                    ]) @endcomponent
                </div>

                <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-4">
                    <legend class="px-2 text-xs font-bold uppercase tracking-wider text-zinc-600">Tallas de Dotación</legend>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @component('components.input', ['label' => 'Camisa', 'id' => 'pp_talla_camisa', 'name' => 'talla_camisa', 'value' => $tallas['talla_camisa'] ?? '']) @endcomponent
                        @component('components.input', ['label' => 'Pantalón', 'id' => 'pp_talla_pantalon', 'name' => 'talla_pantalon', 'value' => $tallas['talla_pantalon'] ?? '']) @endcomponent
                        @component('components.input', ['label' => 'Calzado', 'id' => 'pp_talla_calzado', 'name' => 'talla_calzado', 'value' => $tallas['talla_calzado'] ?? '']) @endcomponent
                        @component('components.input', ['label' => 'Franela', 'id' => 'pp_talla_franela', 'name' => 'talla_franela', 'value' => $tallas['talla_franela'] ?? '']) @endcomponent
                    </div>
                </fieldset>

                <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-4">
                    <legend class="px-2 text-xs font-bold uppercase tracking-wider text-zinc-600">Dirección de Habitación</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @component('components.select', [
                            'label' => 'Estado',
                            'id' => 'pp_estado_id',
                            'name' => 'estado_id',
                            'search' => true,
                            'selected' => $dir['estado_id'] ?? '',
                            'options' => $estados ?? [],
                        ]) @endcomponent
                        @component('components.select', [
                            'label' => 'Municipio',
                            'id' => 'pp_municipio_id',
                            'name' => 'municipio_id',
                            'search' => true,
                            'selected' => $dir['municipio_id'] ?? '',
                            'options' => $municipios ?? [],
                        ]) @endcomponent
                        @component('components.select', [
                            'label' => 'Parroquia',
                            'id' => 'pp_parroquia_id',
                            'name' => 'parroquia_id',
                            'search' => true,
                            'selected' => $dir['parroquia_id'] ?? '',
                            'options' => $parroquias ?? [],
                        ]) @endcomponent
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @component('components.input', ['label' => 'Tipo vivienda', 'id' => 'pp_vivienda', 'name' => 'vivienda', 'value' => $dir['vivienda'] ?? 'Casa']) @endcomponent
                        @component('components.input', ['label' => 'Urbanización / Sector', 'id' => 'pp_nombre_urb', 'name' => 'nombre_urb', 'value' => $dir['nombre_urb'] ?? '']) @endcomponent
                        @component('components.input', ['label' => 'Calle / Avenida', 'id' => 'pp_calle', 'name' => 'calle', 'value' => $dir['calle'] ?? '']) @endcomponent
                        @component('components.input', ['label' => 'Piso / Edificio', 'id' => 'pp_piso_edificio', 'name' => 'piso_edificio', 'value' => $dir['piso_edificio'] ?? 'N/A']) @endcomponent
                        @component('components.input', ['label' => 'N° Vivienda', 'id' => 'pp_numero_vivienda', 'name' => 'numero_vivienda', 'value' => $dir['numero_vivienda'] ?? '']) @endcomponent
                        @component('components.input', ['label' => 'Referencia', 'id' => 'pp_descripcion', 'name' => 'descripcion', 'value' => $dir['descripcion'] ?? '']) @endcomponent
                    </div>
                </fieldset>

                <div class="flex justify-end">
                    @component('components.boton', [
                        'tipo' => 'submit',
                        'id' => 'btn-guardar-perfil',
                        'variante' => 'negro',
                        'icono' => 'save',
                        'texto' => 'Guardar Cambios',
                    ]) @endcomponent
                </div>
            </form>
        </section>

        {{-- Recaudos en Expediente (solo consulta) --}}
        <section class="col-span-full lg:col-span-4 self-start rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] space-y-3">
            <header>
                <h2 class="text-base font-bold text-zinc-900">Documentos en Mi Expediente</h2>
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

@push('scripts')
    <script type="module" src="/js/portal_empleado_perfil.js"></script>
@endpush
