@php
    $textoNormalizado = strtolower(trim((string) ($estatus ?? '')));
    $estatusNumero = isset($estatusActual) && $estatusActual !== '' ? (int) $estatusActual : null;

    if (!empty($variante)) {
        $varianteResuelta = $variante;
    } elseif ($estatusNumero === 0) {
        $varianteResuelta = 'red';
    } elseif ($estatusNumero === 2) {
        $varianteResuelta = 'yellow';
    } elseif ($estatusNumero === 3) {
        $varianteResuelta = 'neutro';
    } elseif (str_contains($textoNormalizado, 'jubilad') || str_contains($textoNormalizado, 'reposo') || str_contains($textoNormalizado, 'permiso') || str_contains($textoNormalizado, 'suspendid')) {
        $varianteResuelta = 'sky';
    } elseif (str_contains($textoNormalizado, 'pendiente')) {
        $varianteResuelta = 'yellow';
    } elseif (str_contains($textoNormalizado, 'inactivo') || str_contains($textoNormalizado, 'negad') || str_contains($textoNormalizado, 'desactiv') || str_contains($textoNormalizado, 'egres')) {
        $varianteResuelta = 'red';
    } elseif (str_contains($textoNormalizado, 'sin contratar')) {
        $varianteResuelta = 'neutro';
    } elseif (str_contains($textoNormalizado, 'terminad')) {
        $varianteResuelta = 'marca';
    } else {
        $varianteResuelta = 'green';
    }

    $esSolido = $solido ?? true;
    $mapaClases = $esSolido
        ? [
            'green' => 'bg-green-600 border border-green-600 text-white font-semibold',
            'red' => 'bg-red-600 border border-red-600 text-white font-semibold',
            'yellow' => 'bg-yellow-400 border border-yellow-400 text-zinc-900 font-semibold',
            'sky' => 'bg-sky-600 border border-sky-600 text-white font-semibold',
            'marca' => 'bg-marca border border-marca text-white font-semibold',
            'neutro' => 'bg-zinc-700 border border-zinc-700 text-white font-semibold',
        ]
        : [
            'green' => 'bg-green-50 border border-green-200 text-green-800',
            'red' => 'bg-red-50 border border-red-200 text-red-800',
            'yellow' => 'bg-yellow-50 border border-yellow-200 text-yellow-800',
            'sky' => 'bg-sky-50 border border-sky-200 text-sky-800',
            'marca' => 'bg-marca-50 border border-marca-200 text-marca-800',
            'neutro' => 'bg-slate-50 border border-slate-200 text-zinc-800',
        ];
    $clasesVariante = $mapaClases[$varianteResuelta] ?? $mapaClases['neutro'];
@endphp
<span @if (!empty($id)) id="{{ $id }}" @endif
    class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium whitespace-nowrap {{ $clasesVariante }} {{ $claseExtra ?? '' }}">{{ $estatus ?: 'Sin definir' }}</span>
