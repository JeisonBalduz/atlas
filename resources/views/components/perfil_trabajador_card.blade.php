@php
    $prefijoId = $prefijo ?? 'perfil';
    $ocultoInicial = !empty($oculto);
@endphp
<article
    id="{{ $prefijoId }}-tarjeta-trabajador"
    class="{{ $ocultoInicial ? 'hidden' : '' }} rounded-3xl border border-marca-200 bg-linear-to-br from-marca-50 via-white to-marca-100 p-5 sm:p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] {{ $claseExtra ?? '' }}"
>
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <img
            id="{{ $prefijoId }}-foto"
            src="/assets/icons/usuarioPrueba.webp"
            alt="Foto del trabajador"
            class="h-16 w-16 rounded-full object-cover border border-slate-200 bg-white ring-4 ring-white shrink-0"
        />

        <div class="min-w-0">
            <h3 id="{{ $prefijoId }}-nombre" class="text-xl font-bold text-zinc-900"></h3>
            <p id="{{ $prefijoId }}-cedula" class="text-sm font-medium text-marca-700"></p>
        </div>
    </div>

    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
        <div class="rounded-xl border border-slate-200 bg-white p-3">
            <dt class="text-xs font-medium text-zinc-500">Cargo</dt>
            <dd id="{{ $prefijoId }}-cargo" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3">
            <dt class="text-xs font-medium text-zinc-500">Estatus</dt>
            <dd id="{{ $prefijoId }}-estatus" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3">
            <dt class="text-xs font-medium text-zinc-500">Departamento</dt>
            <dd id="{{ $prefijoId }}-departamento" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3">
            <dt class="text-xs font-medium text-zinc-500">Dependencia</dt>
            <dd id="{{ $prefijoId }}-dependencia" class="mt-1 font-semibold text-zinc-900">—</dd>
        </div>
    </dl>
</article>
