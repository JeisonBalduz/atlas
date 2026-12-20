@php
    $colSpanClase = $colSpan ?? 'col-span-full';
    $mostrarBotonRefrescar = $mostrarRefrescar ?? true;
    $idBotonRefrescar = $idRefrescar ?? (!empty($tablaId) ? 'btn-refrescar-' . $tablaId : null);
    $tieneAcciones = $mostrarBotonRefrescar || (!empty($acciones) && trim((string) $acciones) !== '');
@endphp

<section
    @if (!empty($idSeccion)) id="{{ $idSeccion }}" @endif
    @if (!empty($atributosSeccion)) {!! $atributosSeccion !!} @endif
    data-contenedor-tabla
    aria-labelledby="{{ $idTitulo ?? 'titulo-tabla' }}"
    class="{{ $colSpanClase }} rounded-2xl bg-white shadow-atlas-card"
>
    <header class="relative z-40 flex flex-col gap-3 rounded-t-2xl border-b border-slate-100 px-5 sm:px-6 pt-5 pb-4 sm:flex-row sm:items-start sm:justify-between {{ $tieneAcciones ? 'sm:pr-0 sm:pt-0' : '' }}">
        <div class="{{ $tieneAcciones ? 'sm:pt-5' : '' }}">
            <h2 id="{{ $idTitulo ?? 'titulo-tabla' }}" class="text-base sm:text-lg font-semibold leading-snug text-zinc-900">{!! $titulo !!}</h2>
            @if (!empty($subtitulo))
                <p class="text-xs sm:text-[13px] leading-relaxed text-zinc-500 mt-1">{{ $subtitulo }}</p>
            @endif
        </div>

        @if ($tieneAcciones)
            <div class="atlas-dock-tr shrink-0">
                @if ($mostrarBotonRefrescar)
                    @component('components.boton_refrescar_tabla', [
                        'id' => $idBotonRefrescar,
                        'tablaId' => $tablaId ?? null,
                        'tamano' => $tamanoRefrescar ?? 'normal',
                    ])
                    @endcomponent
                @endif
                {!! $acciones ?? '' !!}
            </div>
        @endif
    </header>

    <div @if (!empty($idEnvoltura)) id="{{ $idEnvoltura }}" @endif class="overflow-x-auto px-6 py-5">
        {!! $slot ?? '' !!}
    </div>
</section>
