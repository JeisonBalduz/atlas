@extends('layouts.app') {{-- CARGAR PAGINA PRINCIPAL --}}

@section('titulo', 'Editar Familiar') {{-- TÍTULO DE LA PÁGINA --}}

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6') {{-- CSS DE LA ETIQUETA MAIN --}}

@section('menu_lateral'){{-- CARGAR HTML EN ESTE APARTADO --}}
    @include('layouts.menu_lateral'){{-- CARGAR menu_lateral  --}} 
@endsection

@section('header'){{-- CARGAR HTML EN ESTE APARTADO --}}
    @include('layouts.header'){{-- CARGAR HEADER  --}} 
@endsection

@section('contenido') {{-- CARGAR CONTENIDO PRINCIPAL --}}
@php
    $tieneDiscapacidad = isset($discapacidad) && $discapacidad !== null;
    $mostrarTomoFolio = $es_parentesco_hijo ?? true;
@endphp
<form id="formulario-editar-familiar"
    data-familia-id="{{ $familiar->familia_id ?? '' }}"
    data-recaudo-discapacidad="{{ htmlspecialchars(json_encode($recaudo_discapacidad ?? null, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}"
    enctype="multipart/form-data"
    class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada"
    novalidate>

    {{-- Card 1 (Bento Hero Oscura): Cabecera con retorno al listado de familiares --}}
    <header class="col-span-full rounded-2xl bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 p-6 sm:p-7 text-white shadow-atlas-card flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1.5">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Carga Familiar <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Editar Familiar</h1>
            <p class="text-sm text-slate-300">Modifica los datos personales, parentesco y registro de acta civil del familiar</p>
        </div>

        @component('components.dropdown_opciones', [
            'id' => 'opciones-editar-familiar',
        ])
            <a
                href="/empleado/registros/familiar"
                role="menuitem"
                class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
            >
                <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                <span>Volver a Familiares</span>
            </a>
        @endcomponent
    </header>

    @component('components.alerta_formulario')
    @endcomponent

    {{-- Card 2 (Bento Marca): Tarjeta resumen del empleado titular --}}
    <section class="col-span-full md:col-span-4 rounded-2xl bg-marca p-6 text-white shadow-atlas-card flex flex-col justify-between space-y-5">
        <header class="flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-marca-200">Vínculo Titular</p>
                <div class="flex items-center gap-2.5"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-marca-50 text-marca"><i data-lucide="layers" class="h-4 w-4" aria-hidden="true"></i></span><h2 class="mt-1 text-lg font-semibold text-white">Empleado Responsable</h2></div>
                <p class="mt-0.5 text-xs text-marca-100">Trabajador al que pertenece esta carga familiar.</p>
            </div>
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-marca-700 text-white">
                <i data-lucide="user-check" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </header>

        <article class="rounded-2xl border border-marca-600 bg-marca-700 p-4 space-y-2 text-sm">
            <p id="editar-titular-nombre" class="text-base font-bold text-white">{{ $titular->nombre ?? '' }}</p>
            <p id="editar-titular-cedula" class="text-xs font-medium text-marca-100">{{ $titular->cedula ?? '' }}</p>
            <p id="editar-titular-cargo" class="text-xs text-marca-200">{{ $titular->cargo ?? '' }}</p>
        </article>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-zinc-900 space-y-2">
            @component('components.select', [
                'label' => 'Reasignar trabajador titular',
                'id' => 'empleado_id',
                'name' => 'empleado_id',
                'placeholder' => 'Buscar otro empleado por nombre o cédula...',
                'required' => true,
                'search' => true,
                'remoteUrl' => '/api/select/empleados',
                'options' => $empleados_preseleccionados ?? [],
                'selected' => (string) ($familiar->empleado_id ?? ''),
            ])
            @endcomponent
            <p class="text-[11px] text-zinc-500">
                Si este familiar fue vinculado por error a otro trabajador, selecciona aquí al titular correcto.
            </p>
        </div>
    </section>

    {{-- Card 3 (Bento Blanca 8 Columnas): Formulario de datos del familiar --}}
    <section class="col-span-full md:col-span-8 rounded-2xl bg-white p-6 shadow-atlas-card space-y-5">
        <header>
            <div class="flex items-center gap-2.5"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-marca-50 text-marca"><i data-lucide="user" class="h-4 w-4" aria-hidden="true"></i></span><h2 class="text-lg font-semibold text-zinc-900">Datos del Familiar y Acta</h2></div>
            <p class="text-sm text-zinc-500">Información personal, parentesco y datos de filiación registrados.</p>
        </header>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @component('components.select', ['label' => 'Nacionalidad', 'id' => 'nacionalidad', 'name' => 'nacionalidad', 'required' => true, 'options' => ['V' => 'V', 'E' => 'E'], 'selected' => $persona->nacionalidad ?? '']) @endcomponent
            @component('components.input', ['label' => 'Cédula', 'id' => 'cedula', 'name' => 'cedula', 'value' => $persona->cedula ?? '', 'maxlength' => 9, 'leftIcon' => 'id-card', 'required' => true]) @endcomponent

            <p id="aviso-cedula-menor" class="hidden sm:col-span-2 rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-medium text-sky-800">
                Menor de 9 años: la cédula no es obligatoria. Si la dejas vacía, se generará automáticamente una cédula temporal única usando Tomo y Folio.
            </p>

            @component('components.input', ['label' => 'Primer nombre', 'id' => 'primer_nombre', 'name' => 'primer_nombre', 'value' => $persona->primer_nombre ?? '', 'maxlength' => 100, 'required' => true]) @endcomponent
            @component('components.input', ['label' => 'Segundo nombre', 'id' => 'segundo_nombre', 'name' => 'segundo_nombre', 'value' => $persona->segundo_nombre ?? '', 'maxlength' => 100, 'required' => true]) @endcomponent
            @component('components.input', ['label' => 'Primer apellido', 'id' => 'primer_apellido', 'name' => 'primer_apellido', 'value' => $persona->primer_apellido ?? '', 'maxlength' => 100, 'required' => true]) @endcomponent
            @component('components.input', ['label' => 'Segundo apellido', 'id' => 'segundo_apellido', 'name' => 'segundo_apellido', 'value' => $persona->segundo_apellido ?? '', 'maxlength' => 100, 'required' => true]) @endcomponent

            @php
                $fechaNacIso = isset($persona->fecha_nacimiento) ? $persona->fecha_nacimiento->format('Y-m-d') : '';
                $fechaNacVisual = isset($persona->fecha_nacimiento) ? $persona->fecha_nacimiento->format('d-m-Y') : '';
            @endphp
            <div class="space-y-1.5">
                <label
                    for="fecha_nacimiento"
                    class="block text-sm font-medium text-zinc-900">
                    Fecha de nacimiento
                </label>
                <div class="relative">
                    <input
                        id="fecha_nacimiento"
                        type="text"
                        value="{{ $fechaNacVisual }}"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                    />
                    <input
                        type="hidden"
                        id="fecha_nacimiento_iso"
                        name="fecha_nacimiento"
                        value="{{ $fechaNacIso }}"
                    />
                </div>
                <p id="fecha_nacimiento-error"
                   class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                   role="alert">
                </p>
            </div>
            <div class="space-y-1.5">
                <label
                    for="edad_visual"
                    class="block text-sm font-medium text-zinc-900">
                    Edad
                </label>
                <input
                    id="edad_visual"
                    type="text"
                    value="{{ $edadCalculada ?? '' }}"
                    readonly
                    placeholder="Calculada automáticamente"
                    aria-describedby="edad_visual_ayuda"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm font-medium text-zinc-900 outline-none cursor-not-allowed"
                />
                <p id="edad_visual_ayuda" class="text-xs text-zinc-500 mt-1">La edad se calcula con la fecha de nacimiento</p>
            </div>
            @component('components.select', ['label' => 'Género', 'id' => 'genero', 'name' => 'genero', 'required' => true, 'options' => $generos ?? ['Masculino' => 'Masculino', 'Femenino' => 'Femenino'], 'selected' => $genero_actual ?? ($persona->genero ?? '')]) @endcomponent

            @component('components.select', ['label' => 'Parentesco', 'id' => 'parentesco_id', 'name' => 'parentesco_id', 'required' => true, 'search' => true, 'options' => $parentescos ?? [], 'selected' => $familiar->parentesco_id ?? '']) @endcomponent
            <div data-bloque-tomo-folio class="sm:col-span-2 grid-cols-1 gap-4 sm:grid-cols-2 {{ $mostrarTomoFolio ? 'grid' : 'hidden' }}">
                @component('components.input', ['label' => 'Tomo', 'id' => 'tomo', 'name' => 'tomo', 'value' => ($familiar->tomo ?? 0) > 0 ? $familiar->tomo : '', 'maxlength' => 6, 'required' => $mostrarTomoFolio]) @endcomponent
                @component('components.input', ['label' => 'Folio', 'id' => 'folio', 'name' => 'folio', 'value' => ($familiar->folio ?? 0) > 0 ? $familiar->folio : '', 'maxlength' => 6, 'required' => $mostrarTomoFolio]) @endcomponent
            </div>
        </div>

        {{-- Apartado condicional de Discapacidad --}}
        <div class="border-t border-slate-200 pt-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-900">Discapacidad opcional</h3>
                    <p class="text-xs text-zinc-500">Gestiona la información de discapacidad solo cuando aplique al familiar.</p>
                </div>
                <button type="button"
                    id="btn-toggle-discapacidad-familiar"
                    class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl px-4 py-2 text-xs font-semibold shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer {{ $tieneDiscapacidad ? 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500' : 'bg-marca text-white hover:bg-marca-700 focus:ring-marca-500' }}">
                    <span data-texto-toggle-disc>{{ $tieneDiscapacidad ? 'Ocultar discapacidad' : 'Asignar discapacidad' }}</span>
                </button>
            </div>

            <input type="hidden" id="tiene_discapacidad" name="tiene_discapacidad" value="{{ $tieneDiscapacidad ? '1' : '0' }}" />
            <input type="hidden" id="dt_discapacidad_id" name="dt_discapacidad_id" value="{{ $discapacidad->dt_discapacidad_id ?? '' }}" />

            <div id="panel-discapacidad-familiar" class="{{ $tieneDiscapacidad ? 'grid' : 'hidden' }} rounded-2xl border border-slate-200 bg-slate-50 p-4 grid-cols-1 gap-4 sm:grid-cols-2">
                @component('components.select', [
                    'label' => 'Tipo de discapacidad',
                    'id' => 'tipo_discapacidad',
                    'name' => 'tipo_discapacidad',
                    'placeholder' => 'Seleccionar tipo...',
                    'options' => $tipos_discapacidad ?? [],
                    'selected' => $discapacidad->dirigido ?? '',
                ])
                @endcomponent
                @component('components.select', [
                    'label' => 'Grado de discapacidad',
                    'id' => 'grado_discapacidad_id',
                    'name' => 'grado_discapacidad_id',
                    'placeholder' => 'Seleccionar grado...',
                    'required' => $tieneDiscapacidad,
                    'options' => $grados_discapacidad ?? [],
                    'selected' => $discapacidad->grado_discapacidad_id ?? '',
                ])
                @endcomponent
                @component('components.input', [
                    'label' => 'N.° de Carnet CONAPDIS',
                    'id' => 'numero_carnet',
                    'name' => 'numero_carnet',
                    'value' => $discapacidad->numero_carnet ?? '',
                    'placeholder' => 'Número de carnet CONAPDIS',
                    'maxlength' => 30,
                    'required' => $tieneDiscapacidad,
                ])
                @endcomponent
                @component('components.input', [
                    'label' => 'Entidad emisora',
                    'id' => 'entidad_emisora',
                    'name' => 'entidad_emisora',
                    'value' => $discapacidad->entidad_emisora ?? 'CONAPDIS',
                    'maxlength' => 100,
                    'required' => $tieneDiscapacidad,
                ])
                @endcomponent
                @php
                    $fechaEmisionIso = isset($discapacidad->fecha_emision_carnet) ? $discapacidad->fecha_emision_carnet->format('Y-m-d') : '';
                    $fechaEmisionVisual = isset($discapacidad->fecha_emision_carnet) ? $discapacidad->fecha_emision_carnet->format('d-m-Y') : '';
                    $fechaVencIso = isset($discapacidad->fecha_vencimiento_carnet) ? $discapacidad->fecha_vencimiento_carnet->format('Y-m-d') : '';
                    $fechaVencVisual = isset($discapacidad->fecha_vencimiento_carnet) ? $discapacidad->fecha_vencimiento_carnet->format('d-m-Y') : '';
                @endphp
                <div class="space-y-1.5">
                    <label
                        for="fecha_emision_carnet"
                        class="block text-sm font-medium text-zinc-900">
                        Fecha de emisión
                    </label>
                    <div class="relative">
                        <input
                            id="fecha_emision_carnet"
                            type="text"
                            value="{{ $fechaEmisionVisual }}"
                            placeholder="Fecha"
                            autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <input
                            type="hidden"
                            id="fecha_emision_carnet_iso"
                            name="fecha_emision_carnet"
                            value="{{ $fechaEmisionIso }}"
                        />
                    </div>
                    <p id="fecha_emision_carnet-error"
                       class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                       role="alert">
                    </p>
                </div>
                <div class="space-y-1.5">
                    <label
                        for="fecha_vencimiento_carnet"
                        class="block text-sm font-medium text-zinc-900">
                        Fecha de vencimiento
                    </label>
                    <div class="relative">
                        <input
                            id="fecha_vencimiento_carnet"
                            type="text"
                            value="{{ $fechaVencVisual }}"
                            placeholder="Fecha"
                            autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <input
                            type="hidden"
                            id="fecha_vencimiento_carnet_iso"
                            name="fecha_vencimiento_carnet"
                            value="{{ $fechaVencIso }}"
                        />
                    </div>
                    <p id="fecha_vencimiento_carnet-error"
                       class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                       role="alert">
                    </p>
                </div>
                <div class="sm:col-span-2 space-y-1.5">
                    <label for="descripcion_discapacidad" class="block text-sm font-medium text-zinc-900">
                        Descripción / Observaciones
                    </label>
                    <textarea id="descripcion_discapacidad"
                        name="descripcion_discapacidad"
                        rows="2"
                        placeholder="Detalles médicos o indicaciones relevantes..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2">{{ $discapacidad->descripcion ?? '' }}</textarea>
                </div>
            </div>
        </div>
    </section>

    {{-- Card 4 (Bento Blanca 12 Columnas): Expediente Documental del Familiar --}}
    <section class="col-span-full rounded-2xl bg-white p-6 shadow-atlas-card space-y-5">
        <header class="border-b border-slate-200 pb-4">
            <div class="flex items-center gap-2.5"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-marca-50 text-marca"><i data-lucide="folder-check" class="h-4 w-4" aria-hidden="true"></i></span><h2 class="text-lg font-semibold text-zinc-900">Documentos del Familiar</h2></div>
            <p class="text-sm text-zinc-500">Consulta los documentos cargados para este familiar y adjunta los faltantes según el Contrato Colectivo.</p>
        </header>

        <div id="contenedor-recaudos-editar-familiar" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach(($recaudos ?? []) as $rec)
                @component('components.tarjeta_recaudo', [
                    'rec' => $rec,
                    'prefijoId' => 'doc-fam-edit',
                    'claseInput' => 'atlas-doc-fam-input',
                ])
                @endcomponent
            @endforeach
        </div>

        <div class="atlas-dock-br-wrap -mx-6 -mb-6 mt-6 pt-2">
            <footer class="atlas-dock-br">
            <a
                href="/empleado/registros/familiar"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-slate-200 px-5 py-2.5 text-sm font-medium text-zinc-900 shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2"
            >
                Cancelar
            </a>
            <button
                type="submit"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                Actualizar Familiar
            </button>
        </footer>
        </div>
    </section>
</form>
@endsection

@push('scripts') {{-- CARGAR SCRIPTS DE JS --}}
    <script type="module" src="/js/editar_familiar.js"></script>
@endpush
