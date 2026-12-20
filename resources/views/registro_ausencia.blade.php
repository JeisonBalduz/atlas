@extends('layouts.app')

@section('titulo', 'Registro de Ausencias')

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

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de ausencias justificadas --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="clock" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Control de Ausencias <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Registro de Ausencias Justificadas</h1>
            <p class="text-sm text-slate-300">Gestiona permisos administrativos y reposos médicos con historial de prórrogas, soportes documentales y control vacacional</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Tipos de Permiso y conteo real en BD --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="clock" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Tipos de Permiso</span>
        </div>
        <div class="mt-4">
            <p class="text-4xl font-bold tracking-tight text-white">{{ count($tipos_permiso ?? []) }}</p>
            <p id="resumen-permisos-registrados" class="mt-2 text-xs font-medium text-marca-100">
                {{ $resumen_ausencias['permisos_total'] ?? 0 }} permisos registrados en BD
            </p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento): Reposos Médicos reales en BD --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
            <i data-lucide="stethoscope" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Reposos Médicos</span>
        </div>
        <div class="mt-4">
            <p id="resumen-reposos-registrados" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resumen_ausencias['reposos_total'] ?? 0 }}</p>
            <p id="resumen-reposos-vigentes" class="mt-2 text-xs font-medium text-zinc-500">
                {{ $resumen_ausencias['reposos_vigentes_hoy'] ?? 0 }} activos hoy · {{ count($tipos_reposo ?? []) }} tipos habilitados
            </p>
        </div>
    </div>
    </article>

    {{-- Bloque 1: Formulario dinámico Permiso / Reposo --}}
    <section class="col-span-full lg:col-span-5 xl:col-span-4 self-start h-fit rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Nueva Ausencia Justificada</h2>
            <p class="text-sm text-zinc-500">Los campos se adaptan según selecciones Permiso o Reposo.</p>
        </header>

        <form id="formulario-ausencia" class="space-y-5" enctype="multipart/form-data" novalidate>
            @component('components.alerta_formulario')
            @endcomponent

            <fieldset class="space-y-2">
                <legend class="text-sm font-medium text-zinc-900">Tipo de ausencia</legend>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-zinc-900 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 cursor-pointer">
                        <input type="radio" name="tipo_ausencia" value="1" checked class="text-marca focus:ring-marca-500" />
                        <span>Permiso</span>
                    </label>
                    <label class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-medium text-zinc-900 transition-[transform,background-color,border-color,color,opacity] hover:bg-slate-100 cursor-pointer">
                        <input type="radio" name="tipo_ausencia" value="2" class="text-marca focus:ring-marca-500" />
                        <span>Reposo</span>
                    </label>
                </div>
            </fieldset>

            @component('components.select', [
                'label' => 'Empleado',
                'id' => 'empleado_id',
                'name' => 'empleado_id',
                'placeholder' => 'Buscar empleado por nombre o cédula...',
                'required' => true,
                'search' => true,
                'remoteUrl' => '/api/select/empleados',
                'options' => $empleados ?? [],
            ])
            @endcomponent

            {{-- Alerta de bloqueo de permiso cuando el trabajador está de vacaciones --}}
            <article
                id="alerta-permiso-vacacion-vigente"
                role="alert"
                class="hidden rounded-xl border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800 shadow-[0_15px_30px_rgba(0,0,0,0.05)]"
            >
                <div class="flex items-start gap-3">
                    <i data-lucide="calendar-off" class="mt-0.5 h-5 w-5 shrink-0 text-yellow-700" aria-hidden="true"></i>
                    <div class="space-y-1">
                        <p class="font-semibold text-yellow-800">Permiso bloqueado por vacaciones vigentes</p>
                        <p id="texto-alerta-permiso-vacacion" class="text-xs leading-relaxed text-yellow-800"></p>
                    </div>
                </div>
            </article>

            {{-- Alerta de bloqueo cuando el trabajador alcanza el límite mensual de permisos --}}
            <article
                id="alerta-limite-permisos-mes"
                role="alert"
                class="hidden rounded-xl border border-red-700 bg-red-600 p-4 text-sm text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]"
            >
                <div class="flex items-start gap-3">
                    <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0 text-white" aria-hidden="true"></i>
                    <div class="space-y-1">
                        <p class="font-semibold text-white">culmino sus permisos del mes</p>
                        <p id="texto-alerta-limite-permisos" class="text-xs leading-relaxed text-white"></p>
                    </div>
                </div>
            </article>

            {{-- Asignación opcional a un familiar del trabajador --}}
            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                <label class="flex items-center justify-between gap-3 cursor-pointer">
                    <span class="text-sm font-medium text-zinc-900">¿Esta ausencia corresponde a un familiar?</span>
                    <input type="checkbox" id="es_por_familiar" class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
                </label>

                <div id="contenedor-familiar-ausencia" class="hidden space-y-1.5">
                    @component('components.select', [
                        'label' => 'Familiar vinculado',
                        'id' => 'familia_id',
                        'name' => 'familia_id',
                        'placeholder' => 'Selecciona primero un trabajador...',
                        'search' => true,
                        'disabled' => true,
                        'options' => [],
                    ])
                    @endcomponent
                    <p id="ayuda-familiar-ausencia" class="text-xs text-zinc-500">El documento de soporte se archivará automáticamente en la carpeta del familiar seleccionado.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label
                        for="fecha_inicio"
                        class="block text-sm font-medium text-zinc-900">
                        Fecha inicio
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

                <div class="space-y-1.5">
                    <label
                        for="fecha_fin"
                        class="block text-sm font-medium text-zinc-900">
                        Fecha fin
                    </label>
                    <div class="relative">
                        <input
                            id="fecha_fin"
                            type="text"
                            placeholder="Fecha"
                            autocomplete="off"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-black outline-none transition duration-200 focus:bg-white focus:ring-2 focus:ring-offset-2 focus:border-black focus:ring-black"
                        />
                        <input
                            type="hidden"
                            id="fecha_fin_iso"
                            name="fecha_fin"
                            value=""
                        />
                    </div>
                    <p id="fecha_fin-error"
                       class="input-error-msg hidden text-xs font-medium text-red-600 mt-1 transition-[transform,background-color,border-color,color,opacity] duration-200"
                       role="alert">
                    </p>
                </div>
            </div>

            @component('components.input', [
                'label' => 'Días de ausencia con cálculo automático',
                'id' => 'dias_ausencia',
                'name' => 'dias_ausencia',
                'type' => 'number',
                'placeholder' => '1',
                'readonly' => true,
                'required' => true,
            ])
            @endcomponent

            {{-- Campos específicos de DetallePermiso --}}
            <div id="bloque-campos-permiso" class="space-y-4 rounded-xl border border-sky-200 bg-sky-50 p-4">
                <h3 class="text-sm font-semibold text-zinc-900">Detalle del Permiso</h3>

                @component('components.select', [
                    'label' => 'Tipo de permiso',
                    'id' => 'tppermiso_id',
                    'name' => 'tppermiso_id',
                    'placeholder' => 'Seleccionar tipo de permiso...',
                    'search' => true,
                    'options' => $tipos_permiso ?? [],
                ])
                @endcomponent

                @component('components.input', [
                    'label' => 'Motivo del permiso',
                    'id' => 'motivo',
                    'name' => 'motivo',
                    'placeholder' => 'Motivo del permiso',
                    'maxlength' => 255,
                ])
                @endcomponent

                <label class="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 cursor-pointer">
                    <span class="text-sm font-medium text-zinc-900">Permiso remunerable</span>
                    <input type="checkbox" id="remunerable" name="remunerable" checked class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
                </label>

                @component('components.select', [
                    'label' => 'Tipo de documento soporte (opcional)',
                    'id' => 'tipo_documento_soporte_id',
                    'name' => 'tipo_documento_soporte_id',
                    'placeholder' => 'Seleccionar tipo de documento...',
                    'search' => true,
                    'options' => $tipos_documentos ?? [],
                    'selected' => 15,
                ])
                @endcomponent

                @component('components.file', [
                    'label' => 'Documento justificativo del permiso (opcional)',
                    'id' => 'documento_soporte',
                    'name' => 'documento_soporte',
                    'accept' => '.pdf,.jpg,.jpeg,.png,.webp',
                    'hint' => 'PDF o imagen (máx. 5 MB). Se archivará como soporte del permiso.',
                ])
                @endcomponent
            </div>

            {{-- Campos específicos de DetalleReposo --}}
            <div id="bloque-campos-reposo" class="hidden space-y-4 rounded-xl border border-yellow-200 bg-yellow-50 p-4">
                <h3 class="text-sm font-semibold text-zinc-900">Detalle del Reposo Médico</h3>

                @component('components.select', [
                    'label' => 'Tipo de reposo',
                    'id' => 'tpreposo_id',
                    'name' => 'tpreposo_id',
                    'placeholder' => 'Seleccionar tipo de reposo...',
                    'search' => true,
                    'options' => $tipos_reposo ?? [],
                ])
                @endcomponent

                @component('components.select', [
                    'label' => 'Institución emisora',
                    'id' => 'tipo_institucion_emisora_id',
                    'name' => 'tipo_institucion_emisora_id',
                    'placeholder' => 'Seleccionar institución...',
                    'search' => true,
                    'options' => $tipos_institucion ?? [],
                ])
                @endcomponent

                @component('components.input', [
                    'label' => 'Médico tratante',
                    'id' => 'doctor',
                    'name' => 'doctor',
                    'placeholder' => 'Nombre del médico tratante',
                    'maxlength' => 100,
                ])
                @endcomponent

                @component('components.input', [
                    'label' => 'Descripción médica',
                    'id' => 'descripcion',
                    'name' => 'descripcion',
                    'placeholder' => 'Diagnóstico o descripción médica',
                    'maxlength' => 255,
                ])
                @endcomponent

                @component('components.file', [
                    'label' => 'Constancia de Reposo Médico IVSS / MPPS (opcional)',
                    'id' => 'documento_ivss',
                    'name' => 'documento_ivss',
                    'accept' => '.pdf,.jpg,.jpeg,.png,.webp',
                    'hint' => 'Opcional. PDF o imagen (máx. 5 MB).',
                ])
                @endcomponent

                @component('components.file', [
                    'label' => 'Informe médico y tratamiento (opcional)',
                    'id' => 'documento_informe_medico',
                    'name' => 'documento_informe_medico',
                    'accept' => '.pdf,.jpg,.jpeg,.png,.webp',
                    'hint' => 'Soporte clínico adicional si aplica (máx. 5 MB).',
                ])
                @endcomponent
            </div>

            <div class="atlas-dock-bottom">
                <button
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                Registrar Ausencia
            </button>
            </div>
        </form>
</section>

    {{-- Bloque 2: Tabla unificada de ausencias justificadas (DataTables 3.1.5) --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-7 xl:col-span-8',
        'idTitulo' => 'titulo-tabla-ausencias',
        'icono' => 'calendar-clock',
        'titulo' => 'Ausencias Justificadas <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Filtra rápidamente entre permisos y reposos médicos.',
    ])
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 items-center mb-4">
            <div class="sm:col-span-2 inline-flex w-fit rounded-xl border border-slate-200 bg-slate-50 p-1" role="group" aria-label="Filtrar por tipo">
                <button type="button" data-filtro-tipo="todos" class="btn-filtro-ausencia rounded-lg bg-marca px-3 py-1.5 text-xs font-medium text-white transition-[transform,background-color,border-color,color,opacity] duration-200 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Todos</button>
                <button type="button" data-filtro-tipo="Permiso" class="btn-filtro-ausencia rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] duration-200 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Permiso</button>
                <button type="button" data-filtro-tipo="Reposo" class="btn-filtro-ausencia rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 transition-[transform,background-color,border-color,color,opacity] duration-200 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">Reposo</button>
            </div>

            <div class="relative">
                <input
                    id="filtro-aus-fecha-inicio"
                    type="text"
                    placeholder="Fecha"
                    aria-label="Filtrar ausencias desde fecha inicio"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-3 pr-9 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-aus-fecha-inicio-iso" />
            </div>

            <div class="relative">
                <input
                    id="filtro-aus-fecha-fin"
                    type="text"
                    placeholder="Fecha"
                    aria-label="Filtrar ausencias hasta fecha fin"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2 pl-3 pr-9 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                />
                <input type="hidden" id="filtro-aus-fecha-fin-iso" />
            </div>
        </div>

        <table id="tabla-ausencias" data-total-tipos-reposo="{{ count($tipos_reposo ?? []) }}" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Cédula</th>
                    <th>Empleado</th>
                    <th class="text-center">Tipo</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th class="text-center">Días</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal de detalle, historial y prórroga de ausencia --}}
@component('components.modal_detalle', [
    'id' => 'modal-detalle-ausencia',
    'titulo' => 'Detalle de ausencia justificada',
    'subtitulo' => 'Información registrada del permiso o reposo médico.',
    'tamano' => 'lg',
])
@endcomponent

{{-- Modal reutilizable para editar ausencias y confirmar interrupción de vacaciones --}}
@component('components.modal', [
    'id' => 'modal-accion-ausencia',
    'titulo' => 'Gestionar ausencia justificada',
    'subtitulo' => 'Edita los datos de la ausencia seleccionada.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar cambios',
    'varianteConfirmar' => 'green',
])
@endcomponent

{{-- Plantilla HTML reutilizable para editar un permiso o reposo --}}
<template id="tpl-form-editar-ausencia">
    <form id="form-editar-ausencia" class="space-y-4" novalidate>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="edit-aus-inicio" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha inicio *</label>
                <div class="relative">
                    <input
                        id="edit-aus-inicio"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="edit-aus-inicio-iso" name="fecha_inicio" />
                </div>
            </div>
            <div>
                <label for="edit-aus-fin" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha fin *</label>
                <div class="relative">
                    <input
                        id="edit-aus-fin"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="edit-aus-fin-iso" name="fecha_fin" />
                </div>
            </div>
        </div>
        <div>
            <label for="edit-aus-dias" class="block text-sm font-medium text-zinc-900 mb-1.5">Días calculados</label>
            <input
                id="edit-aus-dias"
                name="dias_ausencia"
                type="number"
                readonly
                class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-zinc-900 outline-none"
            />
        </div>

        <div data-bloque-permiso class="hidden space-y-4">
            <div data-slot-tppermiso></div>
            <div>
                <label for="edit-aus-motivo" class="block text-sm font-medium text-zinc-900 mb-1.5">Motivo *</label>
                <input
                    id="edit-aus-motivo"
                    name="motivo"
                    type="text"
                    maxlength="255"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
            </div>
            <label class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 cursor-pointer">
                <span class="text-sm font-medium text-zinc-900">Permiso remunerable</span>
                <input type="checkbox" name="remunerable" class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
            </label>
        </div>

        <div data-bloque-reposo class="hidden space-y-4">
            <div data-slot-tpreposo></div>
            <div>
                <label for="edit-aus-doctor" class="block text-sm font-medium text-zinc-900 mb-1.5">Médico tratante</label>
                <input
                    id="edit-aus-doctor"
                    name="doctor"
                    type="text"
                    maxlength="100"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
            </div>
            <div>
                <label for="edit-aus-descripcion" class="block text-sm font-medium text-zinc-900 mb-1.5">Descripción médica *</label>
                <input
                    id="edit-aus-descripcion"
                    name="descripcion"
                    type="text"
                    maxlength="255"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                />
            </div>
        </div>
    </form>
</template>
{{-- Modal de historial completo de ausencias por trabajador (con edición por registro) --}}
@component('components.modal_detalle', [
    'id' => 'modal-historial-ausencias-empleado',
    'titulo' => 'Historial de Ausencias del Trabajador',
    'subtitulo' => 'Consulta cronológica de permisos y reposos médicos; puedes editar cualquier registro histórico.',
    'tamano' => 'xl',
])
    <div class="space-y-5">
        @component('components.perfil_trabajador_card', [
            'prefijo' => 'hist-aus',
            'oculto' => true,
        ])
        @endcomponent

        <div id="hist-aus-estado-cargando" class="hidden py-8 text-center text-sm text-zinc-500">
            Consultando historial completo del trabajador...
        </div>

        <section id="hist-aus-contenido" class="hidden space-y-3">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-700">Permisos y Reposos Registrados</h4>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span id="hist-aus-resumen-conteo" class="text-xs font-medium text-zinc-500"></span>
                    @component('components.boton_refrescar_tabla', [
                        'id' => 'btn-refrescar-historial-ausencias',
                        'titulo' => 'Refrescar historial del trabajador',
                    ])
                    @endcomponent
                </div>
            </header>

            <ul id="lista-historial-ausencias-empleado" class="space-y-3 max-h-[55vh] overflow-y-auto pr-1"></ul>
        </section>
    </div>
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/registro_ausencia.js"></script>
@endpush
