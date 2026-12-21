{{--
    Componente: Botón Refrescar Tabla (Solo ícono cuadrado redondeado)
    Descripción: Botón reutilizable integrado en tablas principales, paneles y modales
                 para limpiar filtros activos y regresar la vista a su estado inicial sin recargar la página.

    Parámetros:
    - id (string, opcional): ID único del botón.
    - tablaId (string, opcional): Atributo data-tabla-objetivo para vinculación directa.
    - titulo (string, opcional): Texto accesible del tooltip / aria-label (default: 'Refrescar tabla y limpiar filtros').
    - tamano (string, opcional): 'normal' para encabezados principales o 'compacto' para modales (default: 'compacto').
--}}
@php
    $esNormal = ($tamano ?? 'compacto') === 'normal';
    $etiquetaAccesible = $titulo ?? 'Refrescar tabla y limpiar filtros';
    $clasesBoton = $esNormal
        ? 'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-150 ease-(--ease-atlas-tactile) hover:bg-marca hover:text-white active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-50 cursor-pointer'
        : 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-150 ease-(--ease-atlas-tactile) hover:bg-marca hover:text-white active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-50 cursor-pointer';
    $clasesIcono = $esNormal ? 'h-4 w-4 shrink-0' : 'h-3.5 w-3.5 shrink-0';
@endphp
<button
    type="button"
    @if (!empty($id)) id="{{ $id }}" @endif
    @if (!empty($tablaId)) data-tabla-objetivo="{{ $tablaId }}" @endif
    data-btn-refrescar-tabla
    title="{{ $etiquetaAccesible }}"
    aria-label="{{ $etiquetaAccesible }}"
    class="{{ $clasesBoton }}"
>
    <i data-lucide="refresh-cw" data-icono-refrescar class="{{ $clasesIcono }}" aria-hidden="true"></i>
</button>
