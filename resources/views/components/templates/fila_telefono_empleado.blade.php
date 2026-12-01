{{-- Plantilla HTML estática para filas dinámicas de teléfonos en edición de empleado --}}
<template id="tpl-fila-telefono-empleado">
    <div data-fila-telefono class="rounded-2xl border border-slate-200 bg-slate-50 p-3.5 space-y-2.5 transition-colors">
        <div class="flex items-start gap-2">
            <div class="grid grid-cols-[6.75rem_1fr] gap-2 flex-1">
                <div data-slot-select-operadora></div>
                <div class="relative">
                    <i data-lucide="phone" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input type="text"
                        name="telefonos_digitos[]"
                        maxlength="7"
                        inputmode="numeric"
                        placeholder="1234567"
                        class="input-telefono-digitos w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-zinc-900 outline-none transition focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-1" />
                    <input type="hidden" name="telefonos_numero[]" value="" data-hidden-telefono-completo />
                </div>
            </div>
            <button type="button"
                data-eliminar-telefono
                title="Eliminar teléfono"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-600 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-red-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 cursor-pointer">
                <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
            </button>
        </div>

        <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2 cursor-pointer select-none">
            <span class="text-xs font-medium text-zinc-700">Designar como único contacto de emergencia</span>
            <input type="hidden" name="telefonos_emergencia[]" value="0" data-hidden-emergencia />
            <input type="checkbox"
                data-check-emergencia
                class="h-4 w-4 rounded border-slate-300 text-marca accent-marca focus:ring-2 focus:ring-marca-500 cursor-pointer" />
        </label>
    </div>
</template>
