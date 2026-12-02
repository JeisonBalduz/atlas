@php
    $colSpanClase = $colSpan ?? 'col-span-full';
    $iconoCaja = $iconoClase ?? 'rounded-xl bg-marca-100 text-marca-800';
    $mostrarBotonRefrescar = $mostrarRefrescar ?? true;
    $idBotonRefrescar = $idRefrescar ?? (!empty($tablaId) ? 'btn-refrescar-' . $tablaId : null);
@endphp

<section
    @if (!empty($idSeccion)) id="{{ $idSeccion }}" @endif
    @if (!empty($atributosSeccion)) {!! $atributosSeccion !!} @endif
    data-contenedor-tabla
    aria-labelledby="{{ $idTitulo ?? 'titulo-tabla' }}"
    class="{{ $colSpanClase }} rounded-3xl border border-slate-200 bg-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]"
>
    <header class="relative z-40 flex flex-col gap-3 rounded-t-3xl border-b border-slate-200 bg-slate-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center {{ $iconoCaja }}">
                <i data-lucide="{{ $icono ?? 'table' }}" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div>
                <h2 id="{{ $idTitulo ?? 'titulo-tabla' }}" class="text-base font-bold text-zinc-900">{!! $titulo !!}</h2>
                @if (!empty($subtitulo))
                    <p class="text-xs text-zinc-500">{{ $subtitulo }}</p>
                @endif
            </div>
        </div>

        @if ($mostrarBotonRefrescar || (!empty($acciones) && trim((string) $acciones) !== ''))
            <div class="flex flex-wrap items-center gap-2.5">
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
