@php
    $prefijoId = $prefijo ?? 'perfil';
    $ocultoInicial = !empty($oculto);
@endphp
<article
    id="{{ $prefijoId }}-tarjeta-trabajador"
    class="{{ $ocultoInicial ? 'hidden' : '' }} rounded-2xl bg-white p-5 sm:p-6 shadow-atlas-card {{ $claseExtra ?? '' }}"
>
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="relative inline-flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-marca text-lg font-bold text-white shadow-atlas-card">
            <span id="{{ $prefijoId }}-iniciales" aria-hidden="true">TR</span>
            <img
                id="{{ $prefijoId }}-foto"
                src=""
                alt="Foto del trabajador"
                class="hidden absolute inset-0 h-full w-full rounded-full object-cover object-top"
            />
        </div>

        <div class="min-w-0">
            <h3 id="{{ $prefijoId }}-nombre" class="text-xl font-bold text-zinc-900"></h3>
            <p id="{{ $prefijoId }}-cedula" class="text-sm font-medium text-marca-700"></p>
        </div>
    </div>

    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
        <div class="rounded-xl bg-slate-50 p-3">
            <dt class="text-xs font-medium text-zinc-500">Cargo</dt>
            <dd id="{{ $prefijoId }}-cargo" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <dt class="text-xs font-medium text-zinc-500">Estatus</dt>
            <dd id="{{ $prefijoId }}-estatus" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <dt class="text-xs font-medium text-zinc-500">Departamento</dt>
            <dd id="{{ $prefijoId }}-departamento" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
        <div class="rounded-xl bg-slate-50 p-3">
            <dt class="text-xs font-medium text-zinc-500">Dependencia</dt>
            <dd id="{{ $prefijoId }}-dependencia" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
    </dl>
</article>
