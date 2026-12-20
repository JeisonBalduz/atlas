@extends('layouts.app')

@section('titulo', 'Registro de Beneficios')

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

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de beneficios --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="gift" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Bienestar Social <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Registro de Beneficios</h1>
            <p class="text-sm text-slate-300">Asignación con validación de periodicidad contractual para entregas múltiples y control de recaudos obligatorios</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Catálogo real de beneficios --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="award" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Beneficios Activos</span>
        </div>
        <div class="mt-4">
            <p class="text-4xl font-bold tracking-tight text-white">{{ count($tipos_beneficio ?? []) }}</p>
            <p id="resumen-beneficios-otorgados" class="mt-2 text-xs font-medium text-marca-100">Modalidades socioeconómicas INCES</p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento Verde): Personas elegibles reales --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Beneficiarios Elegibles</span>
        </div>
        <div class="mt-4">
            <p class="text-4xl font-bold tracking-tight text-zinc-900">{{ $total_beneficiarios ?? count($personas ?? []) }}</p>
        </div>
    </div>
    </article>

    {{-- Bloque 1: Formulario de asignación de beneficio (DetalleBeneficioModel + Reglas Contrato Colectivo) --}}
    <section class="col-span-full lg:col-span-4 self-start h-fit rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 id="titulo-form-beneficio" class="text-lg font-semibold text-zinc-900">Asignar Beneficio</h2>
            <p class="text-sm text-zinc-500">Evalúa automáticamente la cláusula, periodicidad y soporte documental.</p>
        </header>

        <form id="formulario-beneficios"
            enctype="multipart/form-data"
            data-reglas="{{ json_encode($reglas_beneficios ?? [], JSON_UNESCAPED_UNICODE) }}"
            data-beneficios-meta="{{ json_encode($tipos_beneficio_meta ?? [], JSON_UNESCAPED_UNICODE) }}"
            class="space-y-4"
            novalidate>
            <input type="hidden" id="dtbeneficio_id" name="dtbeneficio_id" value="">

            @component('components.alerta_formulario')
            @endcomponent

            @component('components.select', [
                'label' => 'Empleado titular',
                'id' => 'persona_id',
                'name' => 'persona_id',
                'placeholder' => 'Buscar empleado por nombre o cédula...',
                'required' => true,
                'search' => true,
                'remoteUrl' => '/api/select/personas?solo_empleados=1',
                'options' => $personas ?? [],
            ])
            @endcomponent

            {{-- Control para asignar el beneficio a un familiar del empleado seleccionado --}}
            <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 cursor-pointer transition-colors hover:bg-slate-100">
                <div>
                    <span class="block text-sm font-medium text-zinc-900">¿Beneficio para un familiar?</span>
                    <span class="block text-xs text-zinc-500">Activa esta opción para seleccionar una carga familiar del empleado.</span>
                </div>
                <input
                    type="checkbox"
                    id="es_familiar"
                    name="es_familiar"
                    value="1"
                    class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-2 focus:ring-marca-500"
                />
            </label>

            <div id="bloque-familiar-beneficio" class="hidden space-y-2.5">
                <p id="aviso-sin-familiares" role="alert" class="hidden rounded-xl border border-yellow-200 bg-yellow-50 px-3.5 py-2.5 text-xs font-medium text-yellow-900">
                    Este empleado no tiene familiares registrados. Selecciona otro empleado o desmarca la opción de familiar para continuar.
                </p>

                @component('components.select', [
                    'label' => 'Familiar beneficiario',
                    'id' => 'familiar_persona_id',
                    'name' => 'familiar_persona_id',
                    'placeholder' => 'Seleccionar familiar...',
                    'search' => true,
                    'options' => [],
                ])
                @endcomponent
            </div>

            @component('components.select', [
                'label' => 'Tipo de beneficio',
                'id' => 'beneficio_id',
                'name' => 'beneficio_id',
                'placeholder' => 'Seleccionar beneficio...',
                'required' => true,
                'search' => true,
                'options' => $tipos_beneficio ?? [],
            ])
            @endcomponent

            {{-- Tarjeta informativa dinámica según Contrato Colectivo --}}
            <article id="panel-regla-beneficio" class="hidden rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span id="regla-clausula" class="inline-flex items-center rounded-full bg-marca px-2.5 py-0.5 text-xs font-semibold text-white"></span>
                    <span id="regla-badge-doc"></span>
                </div>
                <p id="regla-periodicidad" class="text-xs font-semibold text-zinc-900"></p>
                <p id="regla-nota" class="text-xs text-zinc-600"></p>

                {{-- Bloque condicional de documento obligatorio --}}
                <div id="bloque-documento-beneficio" class="hidden space-y-2.5 border-t border-slate-200 pt-3">
                    <div id="estado-doc-vigente" class="hidden rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-800"></div>
                    <div id="contenedor-select-tipo-doc"></div>
                    <div>
                        <label for="archivo_soporte" class="block text-xs font-semibold text-zinc-900 mb-1">
                            Soporte documental PDF, JPG o PNG máximo 5 MB
                        </label>
                        <input
                            id="archivo_soporte"
                            name="archivo_soporte"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-zinc-700 outline-none transition duration-200 focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2 file:mr-2.5 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-zinc-800 cursor-pointer"
                        />
                    </div>
                </div>
            </article>

            <div class="space-y-1.5">
                <label
                    for="fecha_solicitud"
                    class="block text-sm font-medium text-zinc-900">
                    Fecha de solicitud
                </label>
                <div class="relative">
                    <input
                        id="fecha_solicitud"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                    />
                    <input
                        type="hidden"
                        id="fecha_solicitud_iso"
                        name="fecha_solicitud"
                        value=""
                    />
                </div>
                <p id="fecha_solicitud-error"
                   class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                   role="alert">
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="fecha_aprobada"
                    class="block text-sm font-medium text-zinc-900">
                    Fecha de aprobación opcional
                </label>
                <div class="relative">
                    <input
                        id="fecha_aprobada"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                    />
                    <input
                        type="hidden"
                        id="fecha_aprobada_iso"
                        name="fecha_aprobada"
                        value=""
                    />
                </div>
                <p id="fecha_aprobada-error"
                   class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                   role="alert">
                </p>
            </div>

            @component('components.select', [
                'label' => 'Estatus del registro',
                'id' => 'estatus_beneficio',
                'name' => 'estatus',
                'selected' => '2',
                'options' => [
                    '1' => 'Aprobado',
                    '2' => 'Pendiente',
                    '3' => 'Negado',
                ],
            ])
            @endcomponent

            <div class="atlas-dock-bottom">
                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color] duration-220 ease-(--ease-atlas-tactile) hover:bg-marca-700 hover:-translate-y-0.5 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <span id="texto-btn-submit-beneficio">Registrar Beneficio</span>
                </button>

                <button
                    type="button"
                    id="btn-cancelar-edicion-beneficio"
                    class="hidden w-full items-center justify-center rounded-full bg-white px-5 py-2 text-sm font-medium text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-200 ease-(--ease-atlas-tactile) hover:bg-slate-100 hover:text-zinc-900 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    Cancelar edición
                </button>
            </div>
        </form>
</section>

    {{-- Bloque 2: Tabla de personal y beneficios asignados (DataTables 3.1.5) --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8',
        'idTitulo' => 'titulo-tabla-beneficios',
        'icono' => 'list-checks',
        'titulo' => 'Beneficios de los trabajadores <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Consulta beneficiarios, fechas de solicitud y aprobación.',
    ])
        @slot('acciones')
            <div id="contenedor-dropdown-opciones-beneficios" class="relative z-40 w-full sm:w-auto">
                <button
                    type="button"
                    id="btn-dropdown-opciones-beneficios"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="sliders-horizontal" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Opciones</span>
                    <i data-lucide="chevron-down" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                </button>

                <div
                    id="menu-dropdown-opciones-beneficios"
                    role="menu"
                    class="hidden absolute right-0 mt-2 w-72 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-50"
                >
                    <a
                        href="/beneficios/precarga"
                        id="btn-revisar-pendientes-beneficio"
                        role="menuitem"
                        class="flex w-full items-center justify-between gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                    >
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="clipboard-check" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                            <span>Pendientes</span>
                        </span>
                        <span id="badge-pendientes-beneficio" class="inline-flex h-5 min-w-5 items-center justify-center rounded-xl bg-zinc-900 px-1.5 text-xs font-bold leading-none text-white">{{ $total_pendientes ?? 0 }}</span>
                    </a>
                    <button
                        type="button"
                        id="btn-carga-masiva-beneficio"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="users" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                        <span>Carga masiva</span>
                    </button>
                    <button
                        type="button"
                        id="btn-abrir-consulta-elegibilidad"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors border-t border-slate-100 mt-1 pt-2 cursor-pointer"
                    >
                        <i data-lucide="search-check" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                        <span>Consultar Beneficios y Elegibilidad</span>
                    </button>
                </div>
            </div>
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-parentesco-beneficio',
                    'name' => 'filtro_parentesco_beneficio',
                    'placeholder' => 'Todos los parentescos',
                    'selected' => 'todos',
                    'options' => ['todos' => 'Todos los parentescos', 'titular' => 'Empleado Titular'] + ($tipos_parentesco ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-tipo-beneficio',
                    'name' => 'filtro_tipo_beneficio',
                    'placeholder' => 'Todos los beneficios',
                    'search' => true,
                    'selected' => 'todos',
                    'options' => ['todos' => 'Todos los beneficios'] + ($tipos_beneficio ?? []),
                ])
                @endcomponent
            </div>

            <div class="relative">
                <input
                    id="filtro-fecha-inicio-beneficio"
                    type="text"
                    placeholder="Fecha"
                    aria-label="Filtrar beneficios desde fecha"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-fecha-inicio-beneficio-iso" />
            </div>

            <div class="relative">
                <input
                    id="filtro-fecha-fin-beneficio"
                    type="text"
                    placeholder="Fecha"
                    aria-label="Filtrar beneficios hasta fecha"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-fecha-fin-beneficio-iso" />
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-estatus-beneficio',
                    'name' => 'filtro_estatus_beneficio',
                    'placeholder' => 'Todos los estatus',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los estatus',
                        'Aprobado' => 'Aprobado',
                        'Pendiente' => 'Pendiente',
                        'Negado' => 'Negado',
                    ],
                ])
                @endcomponent
            </div>
        </div>

        <div id="contenedor-filtro-rango-edad-beneficio" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 mb-4 items-end">
            <div>
                <label for="filtro-edad-min-beneficio" class="block text-xs font-medium text-zinc-600 mb-1">Edad mínima (años)</label>
                <input
                    id="filtro-edad-min-beneficio"
                    type="number"
                    min="0"
                    max="120"
                    step="1"
                    placeholder="Mín."
                    aria-label="Filtrar beneficios desde edad mínima"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 px-3 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
            </div>
            <div>
                <label for="filtro-edad-max-beneficio" class="block text-xs font-medium text-zinc-600 mb-1">Edad máxima (años)</label>
                <input
                    id="filtro-edad-max-beneficio"
                    type="number"
                    min="0"
                    max="120"
                    step="1"
                    placeholder="Máx."
                    aria-label="Filtrar beneficios hasta edad máxima"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 px-3 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
            </div>
            <p id="texto-rango-edad-beneficio" class="sm:col-span-2 text-xs text-zinc-500 pb-2.5"></p>
        </div>

        <table id="tabla-beneficios" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Cédula</th>
                    <th>Beneficiario</th>
                    <th>Parentesco</th>
                    <th>Beneficio</th>
                    <th>Solicitud</th>
                    <th>Aprobación</th>
                    <th class="text-center">Estatus</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal de detalle / aprobación del beneficio --}}
@component('components.modal', [
    'id' => 'modal-detalle-beneficio',
    'titulo' => 'Detalle del beneficio asignado',
    'subtitulo' => 'Consulta o aprueba la solicitud seleccionada.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cerrar',
    'textoConfirmar' => 'Aprobar solicitud',
    'varianteConfirmar' => 'green',
])
@endcomponent

@component('components.modal', [
    'id' => 'modal-carga-masiva-beneficio',
    'titulo' => 'Carga masiva de beneficio en precarga',
    'subtitulo' => 'Selecciona primero el destinatario y luego el beneficio aplicable.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Asignar beneficio',
    'varianteConfirmar' => 'green',
])
    <form id="form-carga-masiva-beneficio" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        <fieldset class="space-y-2">
            <legend class="mb-1.5 block text-sm font-medium text-zinc-900">1. Destinatario *</legend>
            <label class="flex items-center gap-2 text-sm text-zinc-700 cursor-pointer">
                <input type="checkbox" id="masivo_empleados" name="tipo_asignacion" value="empleado" class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
                <span>Asignar a empleados</span>
            </label>
            <label class="flex items-center gap-2 text-sm text-zinc-700 cursor-pointer">
                <input type="checkbox" id="masivo_familiares" name="tipo_asignacion" value="familiar" class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
                <span>Asignar a familiar</span>
            </label>
        </fieldset>

        @component('components.select', [
            'label' => '2. Tipo de beneficio *',
            'id' => 'masivo_beneficio_id',
            'name' => 'beneficio_id',
            'placeholder' => 'Selecciona primero un destinatario...',
            'required' => true,
            'search' => true,
            'disabled' => true,
            'options' => [],
        ])
        @endcomponent
    </form>
@endcomponent

{{-- Modal de confirmación para carga masiva de beneficios --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-carga-masiva',
    'titulo' => 'Confirmar carga masiva',
    'mensaje' => '¿Estás seguro de realizar esta carga masiva del personal activo del INCES o familiar del INCES?',
    'variante' => 'yellow',
    'varianteCancelar' => 'red',
    'textoCancelar' => 'Cancelar',
    'varianteAceptar' => 'green',
    'textoAceptar' => 'Aceptar',
])
@endcomponent

{{-- Modal Grande de Consulta Integral de Beneficios y Elegibilidad (Empleado + Carga Familiar) --}}
@component('components.modal_detalle', [
    'id' => 'modal-elegibilidad-beneficios',
    'titulo' => 'Consulta Integral de Beneficios y Elegibilidad',
    'subtitulo' => 'Evalúa los beneficios ya asignados y a los que optan el trabajador titular y cada uno de sus familiares según el Contrato Colectivo INCES.',
    'tamano' => 'xl',
    'textoCancelar' => 'Cerrar',
])
    <div class="space-y-5">
        <div>
            @component('components.select', [
                'id' => 'select-elegibilidad-empleado',
                'name' => 'select_elegibilidad_empleado',
                'label' => 'Buscar trabajador por cédula o nombre',
                'placeholder' => 'Escribe cédula o nombre completo...',
                'search' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => [],
            ])
            @endcomponent
        </div>

        <div id="elegibilidad-estado-vacio" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-marca-100 text-marca-800">
                <i data-lucide="user-search" class="h-6 w-6" aria-hidden="true"></i>
            </div>
            <p class="text-sm font-semibold text-zinc-900">Ningún trabajador seleccionado</p>
            <p class="mt-1 text-xs text-zinc-500">Selecciona un trabajador en el buscador superior para consultar sus beneficios asignados, los disponibles y los de su carga familiar.</p>
        </div>

        <div id="elegibilidad-cargando" class="hidden py-10 text-center text-sm text-zinc-500">
            Evaluando ficha laboral, carga familiar y reglas del Contrato Colectivo INCES...
        </div>

        <div id="elegibilidad-contenido" class="hidden space-y-5">
            {{-- Cabecera del Empleado --}}
            <article id="elegibilidad-cabecera-empleado" class="rounded-2xl border border-slate-200 bg-slate-50 p-4"></article>

            {{-- Bloque del Empleado Titular --}}
            <section id="elegibilidad-bloque-titular" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                    <h3 class="text-sm font-bold text-zinc-900">Beneficios del Trabajador Titular</h3>
                    <span class="text-xs text-zinc-500">Incluye beneficios exclusivos de empleado y beneficios mixtos</span>
                </header>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">
                            Ya asignados (<span id="elegibilidad-conteo-titular-asignados">0</span>)
                        </p>
                        <div id="elegibilidad-titular-asignados"></div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">
                            A los que opta / cumple requisitos (<span id="elegibilidad-conteo-titular-elegibles">0</span>)
                        </p>
                        <div id="elegibilidad-titular-elegibles"></div>
                    </div>
                </div>
            </section>

            {{-- Bloque de Carga Familiar --}}
            <section id="elegibilidad-bloque-familiares" class="space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-zinc-700">
                        Evaluación de Carga Familiar (<span id="elegibilidad-conteo-familiares">0</span>)
                    </h3>
                    <span class="text-xs text-zinc-500">Evaluación por parentesco, edad exacta, discapacidad certificada y beneficios mixtos</span>
                </header>

                <div id="elegibilidad-familiares-lista" class="space-y-3"></div>
            </section>
        </div>
    </div>
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/registro_beneficios.js"></script>
@endpush
