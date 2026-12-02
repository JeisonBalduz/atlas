{{--
    Plantilla compartida: Formulario de Discapacidad (CONAPDIS)
    Reutilizada por Empleados y Familiares mediante clonación de <template>.
--}}
<template id="tpl-form-discapacidad">
    <form id="form-asignar-discapacidad" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm" enctype="multipart/form-data">
        <div data-slot-tipo></div>
        <div data-slot-grado></div>

        <div>
            <label for="disc-carnet" class="block text-sm font-medium text-zinc-900 mb-1.5">N.° de Carnet CONAPDIS *</label>
            <input
                id="disc-carnet"
                name="numero_carnet"
                type="text"
                maxlength="30"
                required
                placeholder="Número de carnet CONAPDIS"
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
            />
        </div>

        <div>
            <label for="disc-entidad" class="block text-sm font-medium text-zinc-900 mb-1.5">Entidad emisora *</label>
            <input
                id="disc-entidad"
                name="entidad_emisora"
                type="text"
                maxlength="100"
                required
                value="CONAPDIS"
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
            />
        </div>

        <div>
            <label for="disc-emision" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha de emisión</label>
            <div class="relative">
                <input
                    id="disc-emision"
                    type="text"
                    placeholder="Fecha"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
                />
                <input type="hidden" id="disc-emision-iso" name="fecha_emision_carnet" />
            </div>
        </div>

        <div>
            <label for="disc-vencimiento" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha de vencimiento</label>
            <div class="relative">
                <input
                    id="disc-vencimiento"
                    type="text"
                    placeholder="Fecha"
                    autocomplete="off"
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
                />
                <input type="hidden" id="disc-vencimiento-iso" name="fecha_vencimiento_carnet" />
            </div>
        </div>

        <div class="md:col-span-2">
            <label for="disc-descripcion" class="block text-sm font-medium text-zinc-900 mb-1.5">Descripción / Observaciones</label>
            <textarea
                id="disc-descripcion"
                name="descripcion"
                rows="2"
                placeholder="Detalles médicos o indicaciones relevantes..."
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white focus:ring-2 focus:ring-black focus:ring-offset-2"
            ></textarea>
        </div>

        <div class="md:col-span-2">
            <div data-slot-documento class="hidden mb-2 items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-800">
                <span data-doc-nombre class="truncate font-medium"></span>
                <a
                    data-doc-enlace
                    href="#"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-semibold text-marca hover:underline whitespace-nowrap"
                >
                    <i data-lucide="external-link" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Ver</span>
                </a>
            </div>
            <label for="disc-archivo" class="block text-sm font-medium text-zinc-900 mb-1.5">Certificado CONAPDIS o Informe Médico IVSS en PDF o imagen opcional</label>
            <input
                id="disc-archivo"
                name="archivo"
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
                class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-zinc-700 outline-none transition duration-200 focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2 file:mr-2.5 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-zinc-800 cursor-pointer"
            />
        </div>
    </form>
</template>
