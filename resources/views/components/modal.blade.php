{{--
    Componente: Modal Accesible (<dialog> nativo)
    Descripción: Ventana modal semántica con closedby="any", contención de scroll en backdrop y
                 pie configurable para botones de cancelación y confirmación.

    Parámetros:
    - id (string, requerido): Identificador único del <dialog>.
    - titulo (string, opcional): Título inicial del modal.
    - subtitulo (string, opcional): Subtítulo descriptivo inicial.
    - tamano (string, opcional): 'sm' | 'md' | 'lg' | 'xl' (default: 'md').
    - mostrarPie (bool, opcional): Muestra el pie con botones (default: true).
    - textoCancelar (string, opcional): Etiqueta del botón de cierre/cancelación (default: 'Cerrar').
    - textoConfirmar (string, opcional): Si se define, renderiza el botón de acción principal.
    - varianteConfirmar (string, opcional): 'green' | 'red' | 'marca' | 'negro' (default: 'green').
--}}
@php
    $modalId = $id ?? 'modal-sistema';
    $tamanos = [
        'sm' => 'max-w-md',
        'md' => 'max-w-xl',
        'lg' => 'max-w-3xl',
        'xl' => 'max-w-5xl',
        '2xl' => 'max-w-6xl',
    ];
    $claseTamano = $tamanos[$tamano ?? 'md'] ?? $tamanos['md'];

    $variantesConfirmar = [
        'marca' => 'bg-marca text-white hover:bg-marca-700 focus:ring-marca-500',
        'negro' => 'bg-grafito-950 text-white hover:bg-grafito-800 focus:ring-grafito-700',
        'red' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
        'green' => 'bg-green-600 text-white hover:bg-green-700 focus:ring-green-500',
    ];
    $claseConfirmar = $variantesConfirmar[$varianteConfirmar ?? 'green'] ?? $variantesConfirmar['green'];
    $mostrarPieModal = $mostrarPie ?? true;
@endphp

<dialog
    id="{{ $modalId }}"
    aria-labelledby="{{ $modalId }}-titulo"
    class="atlas-modal-animado m-auto w-[calc(100%-2rem)] {{ $claseTamano }} rounded-2xl bg-white p-0 text-zinc-900 shadow-atlas-modal overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain"
>
    {{-- Cabecera del modal --}}
    <header class="flex items-start justify-between gap-4 border-b border-slate-100 pl-6 pr-0 pt-0 pb-4 rounded-t-2xl">
        <div class="min-w-0 pt-5">
            <h2 id="{{ $modalId }}-titulo" data-modal-titulo class="font-display text-lg font-bold text-zinc-900">
                {{ $titulo ?? 'Detalle' }}
            </h2>
            <p id="{{ $modalId }}-subtitulo" data-modal-subtitulo class="mt-0.5 text-sm text-zinc-500 {{ empty($subtitulo) ? 'hidden' : '' }}">
                {{ $subtitulo ?? '' }}
            </p>
        </div>

        <div class="atlas-dock-tr shrink-0">
            <button
                type="button"
                data-modal-cerrar
                aria-label="Cerrar ventana"
                class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-zinc-500 shadow-atlas-card transition-[color,background-color,transform] duration-150 ease-(--ease-atlas-tactile) hover:bg-marca hover:text-white active:scale-95 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
            </button>
        </div>
    </header>

    {{-- Cuerpo principal del modal --}}
    <div data-modal-cuerpo class="max-h-[76vh] overflow-y-auto px-6 py-5">
        {!! $slot ?? '' !!}
    </div>

    {{-- Pie de acciones incrustado en la esquina inferior derecha del modal --}}
    @if ($mostrarPieModal)
        <div class="atlas-dock-br-wrap pt-2">
            <footer data-modal-pie class="atlas-dock-br">
                <button
                    type="button"
                    data-modal-cerrar
                    class="w-full sm:w-auto rounded-xl bg-white px-4 py-2 text-sm font-medium text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-150 ease-(--ease-atlas-tactile) hover:bg-slate-100 hover:text-zinc-900 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    {{ $textoCancelar ?? 'Cerrar' }}
                </button>

                @if (!empty($textoConfirmar))
                    <button
                        type="button"
                        data-modal-confirmar
                        class="w-full sm:w-auto rounded-xl px-4 py-2 text-sm font-medium shadow-atlas-card transition-[transform,background-color] duration-150 ease-(--ease-atlas-tactile) hover:-translate-y-0.5 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer {{ $claseConfirmar }}"
                    >
                        {{ $textoConfirmar }}
                    </button>
                @endif
            </footer>
        </div>
    @endif
</dialog>
