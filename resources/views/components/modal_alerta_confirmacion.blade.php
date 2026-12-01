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

    $varianteCancelar = $varianteCancelar ?? 'red';
    $clasesCancelar = $varianteCancelar === 'neutro'
        ? 'bg-slate-200 text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] hover:bg-slate-300 focus:ring-marca-500'
        : 'bg-red-600 hover:bg-red-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] focus:ring-red-500';

    $varianteAceptar = $varianteAceptar ?? 'green';
    $clasesAceptar = $varianteAceptar === 'red'
        ? 'bg-red-600 hover:bg-red-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] focus:ring-red-500'
        : 'bg-green-600 hover:bg-green-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] focus:ring-green-500';
@endphp

<dialog
    id="{{ $dialogId }}"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="{{ $dialogId }}-titulo"
    aria-describedby="{{ $dialogId }}-descripcion"
    closedby="any"
    class="z-60 m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] overscroll-contain backdrop:bg-zinc-900/50 backdrop:backdrop-blur-xs backdrop:overflow-hidden backdrop:overscroll-contain"
>
    <section class="p-6 space-y-4">
        <header class="flex items-center justify-between gap-3">
            <h2 id="{{ $dialogId }}-titulo" data-confirmar-titulo class="text-zinc-900 font-semibold text-base">
                {{ $titulo ?? 'Confirmar acción' }}
            </h2>
        </header>

        <div
            id="{{ $dialogId }}-descripcion"
            class="{{ $clasesAlerta }} rounded-lg p-4 text-sm leading-relaxed"
        >
            <p data-confirmar-mensaje>{{ $mensaje ?? '¿Estás seguro de continuar con esta acción?' }}</p>
            <p id="{{ $submensajeId ?? ($dialogId . '-submensaje') }}" data-confirmar-submensaje class="mt-1 font-semibold {{ empty($submensaje) ? 'hidden' : '' }}">
                {{ $submensaje ?? '' }}
            </p>
        </div>

        <footer class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-1">
            <button
                type="button"
                @if (!empty($idCancelar)) id="{{ $idCancelar }}" @endif
                data-confirmar-cancelar
                class="w-full sm:w-auto rounded-lg px-4 py-2 text-sm font-medium transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer {{ $clasesCancelar }}"
            >
                {{ $textoCancelar ?? 'Cancelar' }}
            </button>
            <button
                type="button"
                @if (!empty($idAceptar)) id="{{ $idAceptar }}" @endif
                data-confirmar-aceptar
                class="w-full sm:w-auto rounded-lg px-4 py-2 text-sm font-medium transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer {{ $clasesAceptar }}"
            >
                {{ $textoAceptar ?? 'Aceptar' }}
            </button>
        </footer>
    </section>
</dialog>
