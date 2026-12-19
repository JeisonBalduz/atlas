@extends('layouts.app')

@section('titulo', 'Mi Carga Familiar | Mi Portal')

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php $res = $resumen_fam_portal ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="col-span-full xl:col-span-4 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Mi Portal <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Mi Carga Familiar</h1>
            <p class="text-sm text-zinc-400">Consulta, registra y actualiza los datos de tus familiares beneficiarios.</p>
        </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="rounded-3xl border border-marca bg-marca p-5 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total Familiares</span>
            <p id="kpi-pf-total" class="mt-4 text-3xl font-bold">{{ $res['total'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Hijos / Hijas</span>
            <p id="kpi-pf-hijos" class="mt-4 text-3xl font-bold text-zinc-900">{{ $res['hijos'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Cónyuge / Padres</span>
            <p id="kpi-pf-padres" class="mt-4 text-3xl font-bold text-zinc-900">{{ $res['conyuge_padres'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Discapacidad</span>
            <p id="kpi-pf-disc" class="mt-4 text-3xl font-bold text-sky-800">{{ $res['con_discapacidad'] ?? 0 }}</p>
        </article>
    </div>

    @if (!empty($error_portal))
        <div class="col-span-full rounded-2xl border border-red-200 bg-red-50 p-5 text-sm font-medium text-red-800">{{ $error_portal }}</div>
    @else
        @component('components.contenedor_tabla', [
            'idTitulo' => 'titulo-portal-familiares',
            'icono' => 'users',
            'titulo' => 'Familiares Registrados',
            'subtitulo' => 'Filtra por parentesco, género y rango de fecha de nacimiento.',
            'tablaId' => 'tabla-portal-familiares',
        ])
            @slot('acciones')
                @component('components.dropdown_opciones', [
                    'id' => 'opciones-portal-fam',
                    'variante' => 'negro',
                ])
                    <button type="button" id="btn-nuevo-familiar-portal" role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 cursor-pointer">
                        <i data-lucide="user-plus" class="h-4 w-4 text-marca"></i><span>Registrar Familiar</span>
                    </button>
                @endcomponent
            @endslot

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                <div>
                    @component('components.select', [
                        'id' => 'filtro-pf-parentesco',
                        'name' => 'parentesco_id',
                        'label' => 'Parentesco',
                        'selected' => 'todos',
                        'options' => ['todos' => 'Todos'] + ($parentescos ?? []),
                    ]) @endcomponent
                </div>
                <div>
                    @component('components.select', [
                        'id' => 'filtro-pf-genero',
                        'name' => 'genero',
                        'label' => 'Género',
                        'selected' => 'todos',
                        'options' => ['todos' => 'Todos', 'Masculino' => 'Masculino', 'Femenino' => 'Femenino'],
                    ]) @endcomponent
                </div>
                <div class="space-y-1.5">
                    <label for="filtro-pf-inicio" class="block text-sm font-medium text-zinc-900">Nac. desde</label>
                    <div class="relative">
                        <input id="filtro-pf-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                        <input type="hidden" id="filtro-pf-inicio-iso" />
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label for="filtro-pf-fin" class="block text-sm font-medium text-zinc-900">Nac. hasta</label>
                    <div class="relative">
                        <input id="filtro-pf-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                        <input type="hidden" id="filtro-pf-fin-iso" />
                    </div>
                </div>
            </div>

            <table id="tabla-portal-familiares" class="w-full text-sm text-left">
                <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                    <tr>
                        <th>Familiar</th>
                        <th class="text-center">Parentesco</th>
                        <th class="text-center">Género</th>
                        <th>F. Nacimiento</th>
                        <th class="text-center">Tomo / Folio</th>
                        <th class="text-center">Discapacidad</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        @endcomponent
    @endif
</div>

@component('components.modal', [
    'id' => 'modal-familiar-portal',
    'titulo' => 'Registrar Familiar',
    'tamano' => 'lg',
    'mostrarPie' => false,
])
    <form id="form-familiar-portal" enctype="multipart/form-data" class="space-y-4" novalidate>
        @component('components.alerta_formulario') @endcomponent
        <input type="hidden" id="pf_familia_id" name="familia_id" value="">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @component('components.select', [
                'label' => 'Parentesco',
                'id' => 'pf_parentesco_id',
                'name' => 'parentesco_id',
                'required' => true,
                'options' => $parentescos ?? [],
            ]) @endcomponent
            @component('components.select', [
                'label' => 'Género',
                'id' => 'pf_genero',
                'name' => 'genero',
                'required' => true,
                'options' => $generos ?? ['Masculino' => 'Masculino', 'Femenino' => 'Femenino'],
            ]) @endcomponent
            @component('components.input', ['label' => 'Primer nombre', 'id' => 'pf_primer_nombre', 'name' => 'primer_nombre', 'required' => true]) @endcomponent
            @component('components.input', ['label' => 'Segundo nombre', 'id' => 'pf_segundo_nombre', 'name' => 'segundo_nombre']) @endcomponent
            @component('components.input', ['label' => 'Primer apellido', 'id' => 'pf_primer_apellido', 'name' => 'primer_apellido', 'required' => true]) @endcomponent
            @component('components.input', ['label' => 'Segundo apellido', 'id' => 'pf_segundo_apellido', 'name' => 'segundo_apellido']) @endcomponent
            @component('components.select', [
                'label' => 'Nacionalidad',
                'id' => 'pf_nacionalidad',
                'name' => 'nacionalidad',
                'selected' => 'V',
                'options' => ['V' => 'V - Venezolano', 'E' => 'E - Extranjero'],
            ]) @endcomponent
            @component('components.input', ['label' => 'Cédula (opcional si < 9 años)', 'id' => 'pf_cedula', 'name' => 'cedula', 'type' => 'number']) @endcomponent
            <div class="space-y-1.5">
                <label for="pf_fecha_nacimiento" class="block text-sm font-medium text-zinc-900">Fecha de nacimiento</label>
                <div class="relative">
                    <input id="pf_fecha_nacimiento" type="text" placeholder="dd-mm-yyyy" autocomplete="off" required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                    <input type="hidden" id="pf_fecha_nacimiento_iso" name="fecha_nacimiento" value="" />
                </div>
            </div>
            @component('components.select', [
                'label' => 'Estado Civil',
                'id' => 'pf_estado_civil_id',
                'name' => 'estado_civil_id',
                'options' => $estados_civiles ?? [],
            ]) @endcomponent
            @component('components.input', ['label' => 'Tomo (hijos)', 'id' => 'pf_tomo', 'name' => 'tomo', 'type' => 'number', 'value' => '1']) @endcomponent
            @component('components.input', ['label' => 'Folio (hijos)', 'id' => 'pf_folio', 'name' => 'folio', 'type' => 'number', 'value' => '1']) @endcomponent
        </div>

        @component('components.file', [
            'label' => 'Soporte documental (Cédula / Partida, opcional)',
            'id' => 'pf_archivo',
            'name' => 'archivo',
        ]) @endcomponent

        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200">
            @component('components.boton', ['tipo' => 'button', 'id' => 'btn-cancelar-pf', 'variante' => 'red', 'texto' => 'Cancelar']) @endcomponent
            @component('components.boton', ['tipo' => 'submit', 'id' => 'btn-guardar-pf', 'variante' => 'negro', 'icono' => 'save', 'texto' => 'Guardar Familiar']) @endcomponent
        </div>
    </form>
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/portal_empleado_familiares.js"></script>
@endpush
