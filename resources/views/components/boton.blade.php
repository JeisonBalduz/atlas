{{--
    Componente: Botón / Enlace Sólido Estándar Atlas
    Descripción: Botón sólido reutilizable con hover unificado, sombra institucional y accesibilidad.
    Parámetros:
    - tipo (string, opcional): 'button' | 'submit' | 'reset' | 'link' (default: 'button').
    - href (string, opcional): URL cuando tipo es 'link'.
    - id (string, opcional): Atributo id.
    - variante (string, opcional): 'marca' | 'negro' | 'oscuro' | 'secundario' | 'green' | 'red' | 'yellow' | 'sky'.
    - icono (string, opcional): Nombre de icono Lucide.
    - texto (string, opcional): Texto del botón.
    - clasesExtra (string, opcional): Clases adicionales opcionales.
    - atributos (string, opcional): Atributos HTML adicionales seguros.
--}}
@php
    $tipoBoton = $tipo ?? 'button';
    $varianteBoton = $variante ?? 'marca';

    $mapaVariantes = [
        'marca' => 'bg-marca text-white hover:bg-marca-700 focus:ring-marca-500',
        'negro' => 'bg-grafito-950 text-white hover:bg-grafito-800 focus:ring-grafito-700',
        'oscuro' => 'bg-grafito-800 text-white hover:bg-grafito-700 focus:ring-grafito-700',
        'secundario' => 'bg-white border border-slate-200 text-zinc-700 hover:bg-slate-50 hover:text-zinc-900 focus:ring-marca-500',
        'green' => 'bg-green-600 text-white hover:bg-green-700 focus:ring-green-500',
        'red' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
        'yellow' => 'bg-yellow-600 text-white hover:bg-yellow-700 focus:ring-yellow-600',
        'sky' => 'bg-sky-600 text-white hover:bg-sky-700 focus:ring-sky-500',
    ];

    $clasesBase = 'inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium shadow-atlas-card transition-[transform,background-color,border-color,color] duration-150 ease-(--ease-atlas-tactile) hover:-translate-y-0.5 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer';
    $clasesColor = $mapaVariantes[$varianteBoton] ?? $mapaVariantes['marca'];
    $clasesFinales = trim($clasesBase . ' ' . $clasesColor . ' ' . ($clasesExtra ?? ''));
@endphp

@if ($tipoBoton === 'link')
    <a
        @if (!empty($id)) id="{{ $id }}" @endif
        href="{{ $href ?? '#' }}"
        class="{{ $clasesFinales }}"
        @if (!empty($atributos)) {!! $atributos !!} @endif
    >
        @if (!empty($icono))
            <i data-lucide="{{ $icono }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
        @endif
        @if (!empty($texto))
            <span>{{ $texto }}</span>
        @endif
        {!! $slot ?? '' !!}
    </a>
@else
    <button
        type="{{ $tipoBoton }}"
        @if (!empty($id)) id="{{ $id }}" @endif
        class="{{ $clasesFinales }}"
        @if (!empty($atributos)) {!! $atributos !!} @endif
    >
        @if (!empty($icono))
            <i data-lucide="{{ $icono }}" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
        @endif
        @if (!empty($texto))
            <span>{{ $texto }}</span>
        @endif
        {!! $slot ?? '' !!}
    </button>
@endif
