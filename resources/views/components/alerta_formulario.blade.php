{{--
    Componente: Alerta Inline de Formulario (Atlas)
    Diseño: Banner rectangular ligeramente redondeado, ancho completo, alto contraste y borde definido.
    Se muestra únicamente ante errores (junto con el toast) y permanece oculto cuando todo sale bien.
--}}
<div
    @if (!empty($id)) id="{{ $id }}" @endif
    data-alerta-formulario
    role="alert"
    aria-live="assertive"
    class="col-span-full hidden w-full rounded-xl bg-red-600 px-4 py-3.5 text-sm font-medium text-white shadow-atlas-card transition-[opacity,transform] duration-160 ease-(--ease-atlas-out) overflow-hidden"
>
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-2.5 min-w-0 flex-1">
            <i data-lucide="alert-circle" class="mt-0.5 h-5 w-5 shrink-0 text-white" aria-hidden="true"></i>
            <p data-alerta-texto class="leading-relaxed wrap-break-word"></p>
        </div>
        <div class="atlas-dock-alerta-tr shrink-0">
            <button
                type="button"
                data-alerta-cerrar
                aria-label="Cerrar alerta"
                class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-red-700/80 text-white transition-colors duration-140 hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-white cursor-pointer"
            >
                <i data-lucide="x" class="h-3.5 w-3.5" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</div>
