{{--
    Componente: Botón Refrescar Tabla
    Descripción: Botón reutilizable integrado en tablas principales y tablas dentro de modales
                 para limpiar filtros activos y regresar la tabla a su estado inicial sin recargar la página.

    Parámetros:
    - id (string, opcional): ID único del botón.
    - tablaId (string, opcional): Atributo data-tabla-objetivo para vinculación directa.
    - titulo (string, opcional): Texto accesible del tooltip (default: 'Refrescar tabla y limpiar filtros').
    - texto (string, opcional): Etiqueta visible del botón (default: 'Refrescar').
    - tamano (string, opcional): 'normal' para encabezados de tabla principales o 'compacto' para modales (default: 'compacto').
--}}
@php
    $esNormal = ($tamano ?? 'compacto') === 'normal';
    $clasesBoton = $esNormal
        ? 'inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-medium text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-150 ease-(--ease-atlas-tactile) hover:bg-marca-50 hover:text-marca hover:-translate-y-0.5 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-50 cursor-pointer'
        : 'inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-150 ease-(--ease-atlas-tactile) hover:bg-marca-50 hover:text-marca active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-50 cursor-pointer';
    $clasesIcono = $esNormal ? 'h-4 w-4 shrink-0' : 'h-3.5 w-3.5 shrink-0';
@endphp
<button
    type="button"
    @if (!empty($id)) id="{{ $id }}" @endif
    @if (!empty($tablaId)) data-tabla-objetivo="{{ $tablaId }}" @endif
    data-btn-refrescar-tabla
    title="{{ $titulo ?? 'Refrescar tabla y limpiar filtros' }}"
    class="{{ $clasesBoton }}"
>
    <i data-lucide="refresh-cw" data-icono-refrescar class="{{ $clasesIcono }}" aria-hidden="true"></i>
    <span>{{ $texto ?? 'Refrescar' }}</span>
</button>
