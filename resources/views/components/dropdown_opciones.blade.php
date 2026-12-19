{{--
    Componente: Dropdown "Opciones" reutilizable
    Descripción: Agrupa acciones de cabecera o contenedor de tabla bajo un botón "Opciones"
                 consistente con la paleta marca y el estándar visual del proyecto.
                 Se vincula automáticamente vía /js/components/dropdown/dropdownOpciones.js.

    Parámetros:
    - id (string, opcional): Prefijo de identificador para contenedor, botón y menú.
    - etiqueta (string, opcional): Texto del botón disparador (default: 'Opciones').
    - variante (string, opcional): 'marca' | 'negro' (default: 'marca').
    - anchoMenu (string, opcional): Clase de ancho del menú desplegable (default: 'w-64 sm:w-72').
    - alineacion (string, opcional): 'right' | 'left' (default: 'right').
    - claseContenedor (string, opcional): Clases extra para el contenedor wrapper.
--}}
@php
    $prefijoId = $id ?? 'opciones';
    $textoBoton = $etiqueta ?? 'Opciones';
    $varianteBoton = $variante ?? 'marca';
    $clasesVariante = $varianteBoton === 'negro'
        ? 'bg-zinc-900 text-white hover:bg-zinc-800 focus:ring-zinc-900'
        : 'bg-marca text-white hover:bg-marca-700 focus:ring-marca-500';
    $claseAncho = $anchoMenu ?? 'w-64 sm:w-72';
    $claseAlineacion = ($alineacion ?? 'right') === 'left'
        ? 'left-0 origin-top-left'
        : 'right-0 origin-top-right';
@endphp

<div
    id="contenedor-dropdown-{{ $prefijoId }}"
    data-dropdown-opciones
    class="relative z-40 w-full sm:w-auto {{ $claseContenedor ?? '' }}"
>
    <button
        type="button"
        id="btn-dropdown-{{ $prefijoId }}"
        data-dropdown-trigger
        aria-haspopup="menu"
        aria-expanded="false"
        class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer {{ $clasesVariante }}"
    >
        <i data-lucide="sliders-horizontal" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
        <span>{{ $textoBoton }}</span>
        <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 transition-transform duration-150" data-dropdown-chevron aria-hidden="true"></i>
    </button>

    <div
        id="menu-dropdown-{{ $prefijoId }}"
        data-dropdown-menu
        data-dropdown-alineacion="{{ ($alineacion ?? 'right') === 'left' ? 'left' : 'right' }}"
        role="menu"
        class="hidden absolute {{ $claseAlineacion }} mt-2 {{ $claseAncho }} rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-[9999]"
    >
        {!! $slot ?? '' !!}
    </div>
</div>
