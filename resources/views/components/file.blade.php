{{--
    Componente: File
    Descripción: Campo estilizado para la carga de archivos con selector de extensiones,
                 texto de ayuda y contenedor de mensaje de error.

    Parámetros:
    - label (string, opcional): Texto de la etiqueta superior.
    - id (string, requerido): Identificador único del input de archivo.
    - name (string, requerido): Nombre del campo para el formulario.
    - accept (string, opcional): Extensiones o tipos MIME permitidos (default: '.pdf,.jpg,.jpeg,.png').
    - hint (string, opcional): Texto de ayuda o instrucciones (ej: 'Máximo 5 MB').
    - required (bool, opcional): Indica si el archivo es obligatorio (default: false).
    - disabled (bool, opcional): Deshabilita el input de archivo (default: false).
--}}
<div class="space-y-1.5">
    @if (!empty($label))
        <label for="{{ $id }}" class="block text-sm font-medium text-zinc-900">
            {{ $label }}
        </label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="file"
        accept="{{ $accept ?? '.pdf,.jpg,.jpeg,.png' }}"
        class="
            w-full rounded-xl border border-slate-200/90 bg-slate-50/70 px-2.5 py-1.5
            text-xs text-zinc-700 outline-none transition-[background-color,border-color,box-shadow] duration-240 ease-(--ease-atlas-tactile)
            hover:border-slate-300
            focus:bg-white focus:border-marca-500 focus:ring-2 focus:ring-marca-500/20
            file:mr-2.5 file:rounded-lg file:border-0 file:bg-grafito-950 file:px-3
            file:py-1.5 file:text-xs file:font-semibold file:text-white file:transition-colors file:duration-200
            hover:file:bg-marca cursor-pointer {{ $claseExtra ?? '' }}"
        {{ $required ?? false ? 'required' : '' }}
        {{ $disabled ?? false ? 'disabled' : '' }}
    />

    @if (!empty($hint))
        <p class="text-xs text-zinc-500">{{ $hint }}</p>
    @endif

    <p id="{{ $id }}-error"
       class="input-error-msg hidden text-xs font-medium text-red-700 mt-1 transition-[opacity,transform] duration-240 ease-(--ease-atlas-out)"
       role="alert"></p>
</div>
