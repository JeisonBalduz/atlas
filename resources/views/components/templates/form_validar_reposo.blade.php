{{-- Plantilla HTML estática del formulario de convalidación de reposos IVSS --}}
<template id="tpl-form-validar-reposo">
    <form id="form-validar-reposo" class="rounded-2xl border border-yellow-200 bg-yellow-50 p-4 space-y-3" novalidate>
        <p class="text-xs font-semibold uppercase tracking-wider text-yellow-900">Convalidar reposo médico IVSS</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <div class="space-y-1.5">
                    <label for="val-reposo-institucion" class="block text-sm font-medium text-zinc-900">Institución convalidadora *</label>
                    <select
                        id="val-reposo-institucion"
                        name="tpinstitucion_emisora_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black"
                    >
                        <option value="">Seleccionar institución...</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="val-reposo-codigo" class="block text-sm font-medium text-zinc-900 mb-1.5">Código de reposo *</label>
                <input id="val-reposo-codigo" name="codigo" type="text" maxlength="50" required placeholder="Ej. IVSS-2026-01" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
            </div>
            <div>
                <label for="val-reposo-aseg" class="block text-sm font-medium text-zinc-900 mb-1.5">N.° Aseguradora *</label>
                <input id="val-reposo-aseg" name="num_aseguradora" type="number" min="1" required placeholder="Ej. 10452" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
            </div>
            <div>
                <label for="val-reposo-clave" class="block text-sm font-medium text-zinc-900 mb-1.5">Clave *</label>
                <input id="val-reposo-clave" name="clave" type="number" min="1" required placeholder="Ej. 8812" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
            </div>
            <div>
                <label for="val-reposo-fecha" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha expedición *</label>
                <div class="relative">
                    <input id="val-reposo-fecha" type="text" placeholder="dd-mm-yyyy" autocomplete="off" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
                    <input type="hidden" id="val-reposo-fecha-iso" name="fecha_expide" />
                </div>
            </div>
            <div>
                <label for="val-reposo-medico" class="block text-sm font-medium text-zinc-900 mb-1.5">Médico aval *</label>
                <input id="val-reposo-medico" name="medico" type="text" maxlength="100" required placeholder="Nombre del médico" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
            </div>
        </div>
    </form>
</template>
