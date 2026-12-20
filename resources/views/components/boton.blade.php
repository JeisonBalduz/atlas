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
        'negro' => 'bg-zinc-900 text-white hover:bg-zinc-800 focus:ring-zinc-900',
        'oscuro' => 'bg-zinc-800 text-white hover:bg-zinc-700 focus:ring-zinc-500',
        'secundario' => 'bg-slate-200 text-zinc-900 hover:bg-slate-300 focus:ring-marca-500',
        'green' => 'bg-green-600 text-white hover:bg-green-700 focus:ring-green-500',
        'red' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
        'yellow' => 'bg-yellow-600 text-white hover:bg-yellow-700 focus:ring-yellow-600',
        'sky' => 'bg-sky-600 text-white hover:bg-sky-700 focus:ring-sky-500',
    ];

    $clasesBase = 'inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color] duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer';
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
