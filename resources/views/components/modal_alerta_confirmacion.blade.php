{{--
    Componente: Modal de Alerta de Confirmación (<dialog role="alertdialog">)
    Descripción: Diálogo único y reutilizable para confirmaciones críticas con banner 50/200/800
                 y botones de cancelación / aceptación accesibles.
--}}
@php
    $dialogId = $id ?? 'modal-alerta-confirmacion';
    $varianteAlerta = $variante ?? 'yellow';
    $clasesAlerta = $varianteAlerta === 'red'
        ? 'bg-red-50 border border-red-200 text-red-800'
        : 'bg-yellow-50 border border-yellow-200 text-yellow-900';

    $clasesCancelar = 'border border-slate-200 bg-white hover:bg-slate-100 hover:border-slate-300 text-zinc-700 hover:text-zinc-900 shadow-atlas-card focus:ring-marca-500';

    $varianteAceptar = $varianteAceptar ?? 'green';
    $clasesAceptar = $varianteAceptar === 'red'
        ? 'bg-red-600 hover:bg-red-700 text-white shadow-atlas-card focus:ring-red-500'
        : 'bg-green-600 hover:bg-green-700 text-white shadow-atlas-card focus:ring-green-500';
@endphp

<dialog
    id="{{ $dialogId }}"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="{{ $dialogId }}-titulo"
    aria-describedby="{{ $dialogId }}-descripcion"
    class="atlas-modal-animado m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 text-zinc-900 shadow-atlas-modal overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain"
>
    <section class="pt-6 space-y-4">
        <header class="flex items-center justify-between gap-3 px-6">
            <h2 id="{{ $dialogId }}-titulo" data-confirmar-titulo class="font-display text-zinc-900 font-bold text-base">
                {{ $titulo ?? 'Confirmar acción' }}
            </h2>
        </header>

        <div class="px-6">
            <div
                id="{{ $dialogId }}-descripcion"
                class="{{ $clasesAlerta }} rounded-xl p-4 text-sm leading-relaxed"
            >
                <p data-confirmar-mensaje>{{ $mensaje ?? '¿Estás seguro de continuar con esta acción?' }}</p>
                <p id="{{ $submensajeId ?? ($dialogId . '-submensaje') }}" data-confirmar-submensaje class="mt-1 font-semibold {{ empty($submensaje) ? 'hidden' : '' }}">
                    {{ $submensaje ?? '' }}
                </p>
            </div>
        </div>

        <div class="atlas-dock-br-wrap pt-2">
            <footer class="atlas-dock-br">
                <button
                    type="button"
                    @if (!empty($idCancelar)) id="{{ $idCancelar }}" @endif
                    data-confirmar-cancelar
                    class="w-full sm:w-auto rounded-xl px-4 py-2 text-sm font-medium transition-[transform,background-color,border-color,color] duration-150 ease-(--ease-atlas-tactile) active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer {{ $clasesCancelar }}"
                >
                    {{ $textoCancelar ?? 'Cancelar' }}
                </button>
                <button
                    type="button"
                    @if (!empty($idAceptar)) id="{{ $idAceptar }}" @endif
                    data-confirmar-aceptar
                    class="w-full sm:w-auto rounded-xl px-4 py-2 text-sm font-medium transition-[transform,background-color] duration-150 ease-(--ease-atlas-tactile) hover:-translate-y-0.5 active:scale-[0.975] focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer {{ $clasesAceptar }}"
                >
                    {{ $textoAceptar ?? 'Aceptar' }}
                </button>
            </footer>
        </div>
    </section>
</dialog>
